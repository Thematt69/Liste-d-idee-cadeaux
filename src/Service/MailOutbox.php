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
        $read = $this->database->prepare('SELECT kind, recipient, payload, recipient_account_id
            FROM lic_mail_outbox WHERE id=? AND state=\'sending\'');
        try {
            $read->execute([$id]);
            $row = $read->fetch(PDO::FETCH_ASSOC);
        } finally {
            $read->closeCursor();
        }
        if (!$row) {
            return false;
        }

        // Le claim durable n'est jamais annulé par un échec après remise au transport.
        // Un verrou partagé sur le compte sérialise la remise avec son changement
        // d'adresse ou sa suppression, sans bloquer les contrôles de clés étrangères.
        $this->database->beginTransaction();
        try {
            $state = $this->recipientIsCurrent($row) ? $this->handoff($row, $mailer) : 'uncertain';
            $update = $this->database->prepare("UPDATE lic_mail_outbox SET state=?, sent_at=CASE WHEN ?='sent' THEN CURRENT_TIMESTAMP ELSE NULL END WHERE id=? AND state='sending'");
            try {
                $update->execute([$state, $state, $id]);
            } finally {
                $update->closeCursor();
            }
            $this->database->commit();
            return $state === 'sent';
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }

    private function recipientIsCurrent(array $row): bool
    {
        if ($row['recipient_account_id'] === null) {
            return false; // Ne pas rattacher les anciennes entrées par adresse.
        }
        $read = $this->database->prepare('SELECT mail FROM lic_compte
            WHERE id=? AND deleted_to IS NULL LOCK IN SHARE MODE');
        try {
            $read->execute([$row['recipient_account_id']]);
            $current = $read->fetchColumn();
        } finally {
            $read->closeCursor();
        }
        $queued = html_entity_decode($row['recipient'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return is_string($current) && filter_var($queued, FILTER_VALIDATE_EMAIL) !== false
            && html_entity_decode($current, ENT_QUOTES | ENT_HTML5, 'UTF-8') === $queued;
    }

    private function handoff(array $row, NotificationMailer $mailer): string
    {
        try {
            $data = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
            $ok = match ($row['kind']) {
                'administrative' => $mailer->administrative($row['recipient'], $data['title'], $data['message']),
                'reservation' => $mailer->reservation($row['recipient'], $data['name'], $data['link'], $data['deleted']),
                default => throw new \UnexpectedValueException('Type de notification inconnu.'),
            };
            return $ok ? 'sent' : 'pending';
        } catch (Throwable) {
            // Transport exception may follow acceptance: no automatic replay.
            error_log('Transport de notification interrompu ; rapprochement requis.');
            return 'uncertain';
        }
    }

    public function retryPending(NotificationMailer $mailer, int $limit = 100): int
    {
        $read = $this->database->query("SELECT id FROM lic_mail_outbox
            WHERE state='pending' AND created_at > CURRENT_TIMESTAMP - INTERVAL 7 DAY
            ORDER BY attempts, id LIMIT " . max(1, min(1000, $limit)));
        $ids = $read->fetchAll(PDO::FETCH_COLUMN);
        $read->closeCursor();
        $sent = 0;
        foreach ($ids as $id) $sent += (int) $this->deliver((int) $id, $mailer);
        return $sent;
    }
}
