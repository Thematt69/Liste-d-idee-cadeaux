<?php

namespace App\Service;

use App\Repository\AdminNotificationRepository;
use PDO;
use PDOException;
use Throwable;

final class AdminNotificationService
{
    public function __construct(private PDO $database, private AdminNotificationRepository $notifications)
    {
    }

    /** @return array{status: int, mailCount?: int} */
    public function create(int|string $adminId, array $ids, bool $all, string $title, string $message, string $token): array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token) || !\App\Http\RequestValidation::adminNotification(['Comptes' => $all ? ['tous'] : $ids, 'Titre' => $title, 'Message' => $message])) {
            return ['status' => 400];
        }
        $recipients = $all ? [] : array_map('strval', $ids);
        sort($recipients, SORT_STRING);
        $fingerprint = hash('sha256', json_encode(
            [$all ? 'all' : 'individual', $recipients, $title, $message],
            JSON_THROW_ON_ERROR
        ), true);
        // MariaDB annule entièrement la transaction victime (1213).
        // Rejouer avec le même jeton, jamais après une erreur de commit ambiguë.
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->createOnce($adminId, $recipients, $all, $title, $message, $token, $fingerprint);
            } catch (PDOException $error) {
                if ($attempt === 3 || ($error->errorInfo[0] ?? null) !== '40001'
                    || (int) ($error->errorInfo[1] ?? 0) !== 1213) {
                    throw $error;
                }
                usleep(random_int(10000, 50000));
            }
        }
    }

    /** @return array{status: int, mailCount?: int} */
    private function createOnce(int|string $adminId, array $ids, bool $all, string $title, string $message, string $token, string $fingerprint): array
    {
        $this->database->beginTransaction();
        try {
            if (!$this->notifications->lockAdmin($adminId)) {
                $this->database->rollBack();
                return ['status' => 403];
            }
            $check = $this->database->prepare('SELECT admin_id, payload_fingerprint FROM lic_admin_submission WHERE token=?');
            try {
                $check->execute([$token]);
                $prior = $check->fetch(PDO::FETCH_ASSOC);
            } finally {
                $check->closeCursor();
            }
            if ($prior !== false) {
                $this->database->rollBack();
                if ((string) $prior['admin_id'] !== (string) $adminId) {
                    return ['status' => 403];
                }
                return ['status' => $prior['payload_fingerprint'] === $fingerprint ? 200 : 409];
            }
            $accounts = $this->notifications->lockRecipients($ids, $all);
            if (!$accounts || (!$all && count($accounts) !== count($ids))) {
                $this->database->rollBack();
                return ['status' => 400];
            }
            $insert = $this->database->prepare('INSERT INTO lic_admin_submission (token,admin_id,payload_fingerprint) VALUES (?,?,?)');
            try {
                $insert->execute([$token, $adminId, $fingerprint]);
            } catch (PDOException $error) {
                if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                    throw $error;
                }
                // Même admin sérialisé par lockAdmin ; seule une autre identité a pu prendre la clé.
                $this->database->rollBack();
                return ['status' => 403];
            } finally {
                $insert->closeCursor();
            }
            $this->notifications->createNotifications($accounts, $title, $message);
            $mailCount = 0;
            $outbox = new MailOutbox($this->database);
            foreach ($accounts as $account) {
                if ($account['mail']) {
                    $outbox->enqueue('administrative', $account['mail'],
                        ['title' => $title, 'message' => $message], $account['id']);
                    $mailCount++;
                }
            }
            $this->database->commit();
            return ['status' => 200, 'mailCount' => $mailCount];
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }

}
