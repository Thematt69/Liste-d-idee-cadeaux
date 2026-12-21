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

    /** @return array{status: int, accounts: array} */
    public function create(int|string $adminId, array $ids, bool $all, string $title, string $message, string $token): array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token) || !\App\Http\RequestValidation::adminNotification(['Comptes' => $all ? ['tous'] : $ids, 'Titre' => $title, 'Message' => $message])) {
            return ['status' => 400, 'accounts' => []];
        }
        // MariaDB annule entièrement la transaction victime (1213).
        // Rejouer avec le même jeton, jamais après une erreur de commit ambiguë.
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->createOnce($adminId, $ids, $all, $title, $message, $token);
            } catch (PDOException $error) {
                if ($attempt === 3 || ($error->errorInfo[0] ?? null) !== '40001'
                    || (int) ($error->errorInfo[1] ?? 0) !== 1213) {
                    throw $error;
                }
                usleep(random_int(10000, 50000));
            }
        }
    }

    private function createOnce(int|string $adminId, array $ids, bool $all, string $title, string $message, string $token): array
    {
        $this->database->beginTransaction();
        try {
            if (!$this->notifications->lockAdmin($adminId)) {
                $this->database->rollBack();
                return ['status' => 403, 'accounts' => []];
            }
            if ($token !== null) {
                $check = $this->database->prepare('SELECT admin_id FROM lic_admin_submission WHERE token=?');
                try {
                    $check->execute([$token]);
                    $prior = $check->fetchColumn();
                } finally {
                    $check->closeCursor();
                }
                if ($prior !== false) {
                    $this->database->rollBack();
                    return ['status' => (string) $prior === (string) $adminId ? 200 : 403, 'accounts' => [], 'mailIds' => []];
                }
            }
            $accounts = $this->notifications->lockRecipients($ids, $all);
            if (!$accounts || (!$all && count($accounts) !== count($ids))) {
                $this->database->rollBack();
                return ['status' => 400, 'accounts' => []];
            }
            $this->notifications->createNotifications($accounts, $title, $message);
            $mailIds = [];
            if ($token !== null) {
                $insert = $this->database->prepare('INSERT INTO lic_admin_submission (token,admin_id) VALUES (?,?)');
                try {
                    $insert->execute([$token, $adminId]);
                } finally {
                    $insert->closeCursor();
                }
                $outbox = new MailOutbox($this->database);
                foreach ($accounts as $account) {
                    if ($account['mail']) {
                        $mailIds[] = $outbox->enqueue('administrative', $account['mail'],
                            ['title' => $title, 'message' => $message], $account['id']);
                    }
                }
            }
            $this->database->commit();
            return ['status' => 200, 'accounts' => $accounts, 'mailIds' => $mailIds];
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }

}
