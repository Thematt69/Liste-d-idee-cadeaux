<?php

namespace App\Service;

use App\Repository\IdeaEditRepository;
use App\Security\ListPermissions;
use PDO;
use Throwable;

final class IdeaEditService
{
    public function __construct(private PDO $database, private IdeaEditRepository $ideas)
    {
    }

    /** @return array{idea: array, recipient: array|false|null}|false */
    public function process(
        int|string $accountId,
        int|string $target,
        bool $editing,
        bool $writing,
        bool $delete,
        array $fields
    ): array|false {
        if ($writing) {
            $this->database->beginTransaction();
        }
        try {
            $idea = $this->ideas->findAuthorized($accountId, $target, $editing, $writing);
            $owner = $idea && ListPermissions::isOwner($idea['droit']);
            if (!$idea || !ListPermissions::canEditIdeas($idea['droit']) || ($delete && !$owner)) {
                if ($writing) {
                    $this->database->rollBack();
                }
                return false;
            }
            $recipient = null;
            $mailId = null;
            if ($writing) {
                $this->ideas->save($idea, $accountId, $editing, $delete, $owner, $fields);
                if ($editing && $owner && ($delete || $fields['bought']) && $idea['buy_from'] !== null
                    && $idea['buy_from'] != $accountId) {
                    $recipient = $this->ideas->findReserver($idea['buy_from']);
                    if ($delete && $recipient) {
                        $this->ideas->notifyDeleted($idea['buy_from'], $idea['nom']);
                    }
                    if ($recipient && $recipient['mail']) {
                        $mailId = (new MailOutbox($this->database))->enqueue('reservation', $recipient['mail'], [
                            'name' => $delete ? $idea['nom'] : $fields['name'],
                            'link' => $idea['partage'], 'deleted' => $delete,
                        ], $idea['buy_from']);
                    }
                }
                $this->database->commit();
            }
            return ['idea' => $idea, 'recipient' => $recipient, 'mailId' => $mailId];
        } catch (Throwable $error) {
            if ($writing && $this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }
}
