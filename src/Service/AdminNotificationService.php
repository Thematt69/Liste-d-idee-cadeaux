<?php

namespace App\Service;

use App\Repository\AdminNotificationRepository;
use PDO;
use Throwable;

final class AdminNotificationService
{
    public function __construct(private PDO $database, private AdminNotificationRepository $notifications)
    {
    }

    /** @return array{status: int, accounts: array} */
    public function create(int|string $adminId, array $ids, bool $all, string $title, string $message): array
    {
        $this->database->beginTransaction();
        try {
            if (!$this->notifications->lockAdmin($adminId)) {
                $this->database->rollBack();
                return ['status' => 403, 'accounts' => []];
            }
            $accounts = $this->notifications->lockRecipients($ids, $all);
            if (!$accounts || (!$all && count($accounts) !== count($ids))) {
                $this->database->rollBack();
                return ['status' => 400, 'accounts' => []];
            }
            $this->notifications->createNotifications($accounts, $title, $message);
            $this->database->commit();
            return ['status' => 200, 'accounts' => $accounts];
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }

    public function sendEmails(array $accounts, string $title, string $message, NotificationMailer $mailer): bool
    {
        $success = true;
        foreach ($accounts as $account) {
            if (!$account['mail'] || !$mailer->administrative($account['mail'], $title, $message)) {
                $success = false;
            }
        }
        return $success;
    }
}
