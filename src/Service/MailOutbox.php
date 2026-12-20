<?php

namespace App\Service;

use PDO;
use Throwable;

/** Durable transport handoff. No delivery metadata is exposed to list owners. */
final class MailOutbox
{
    public function __construct(private PDO $database)
    {
    }

    /** Must be called inside the business transaction. */
    public function enqueue(string $kind, string $recipient, array $payload, int|string|null $accountId = null): int
    {
        if (!$this->database->inTransaction()) {
            throw new \LogicException('Une transaction métier est requise.');
        }
        $statement = $this->database->prepare('INSERT INTO lic_mail_outbox (kind,recipient,payload,recipient_account_id) VALUES (?,?,?,?)');
        try {
            $statement->execute([$kind, $recipient, json_encode($payload, JSON_THROW_ON_ERROR), $accountId]);
        } finally {
            $statement->closeCursor();
        }
        return (int) $this->database->lastInsertId();
    }

    public function deliver(int $id, NotificationMailer $mailer): bool
    {
        if ($this->database->inTransaction()) throw new \LogicException('Transport interdit dans une transaction.');
        // Commit claim BEFORE transport: another worker must never resend an ambiguous handoff.
        $claim = $this->database->prepare("UPDATE lic_mail_outbox SET state='sending', attempts=attempts+1
            WHERE id=? AND state='pending' AND created_at > CURRENT_TIMESTAMP - INTERVAL 7 DAY");
        try {
            $claim->execute([$id]);
            if ($claim->rowCount() !== 1) return false;
        } finally {
            $claim->closeCursor();
        }
        $read = $this->database->prepare('SELECT * FROM lic_mail_outbox WHERE id=?');
        try {
            $read->execute([$id]);
            $row = $read->fetch(PDO::FETCH_ASSOC);
        } finally {
            $read->closeCursor();
        }
        $state = 'uncertain';
        try {
            $data = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
            $ok = $row['kind'] === 'administrative'
                ? $mailer->administrative($row['recipient'], $data['title'], $data['message'])
                : $mailer->reservation($row['recipient'], $data['name'], $data['link'], $data['deleted']);
            $state = $ok ? 'sent' : 'pending';
        } catch (Throwable $error) {
            // Transport exception may follow acceptance: no automatic replay.
            error_log('Transport de notification interrompu ; rapprochement requis.');
        }
        $update = $this->database->prepare("UPDATE lic_mail_outbox SET state=?, sent_at=CASE WHEN ?='sent' THEN CURRENT_TIMESTAMP ELSE NULL END WHERE id=? AND state='sending'");
        try {
            $update->execute([$state, $state, $id]);
        } finally {
            $update->closeCursor();
        }
        return $state === 'sent';
    }

    public function retryPending(NotificationMailer $mailer, int $limit = 100): int
    {
        $read = $this->database->query("SELECT id FROM lic_mail_outbox
            WHERE state='pending' AND created_at > CURRENT_TIMESTAMP - INTERVAL 7 DAY
            ORDER BY id LIMIT " . max(1, min(1000, $limit)));
        $ids = $read->fetchAll(PDO::FETCH_COLUMN);
        $read->closeCursor();
        $sent = 0;
        foreach ($ids as $id) $sent += (int) $this->deliver((int) $id, $mailer);
        return $sent;
    }
}
