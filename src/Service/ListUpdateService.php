<?php

namespace App\Service;

use App\Repository\ListManagementRepository;
use App\Security\ListPermissions;
use App\Support\Validation;
use InvalidArgumentException;
use PDO;
use Throwable;

final class ListUpdateService
{
    public function __construct(private PDO $database, private ListManagementRepository $lists)
    {
    }

    public function delete(string $link, int|string $ownerId, int|string $listId): bool
    {
        $this->database->beginTransaction();
        try {
            if (!$this->lockedList($link, $ownerId, $listId)) {
                $this->database->rollBack();
                return false;
            }
            $this->lists->deleteRights($listId, false);
            $this->lists->softDelete($listId);
            $this->database->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }

    public function update(
        string $link,
        int|string $ownerId,
        int|string $listId,
        string $name,
        string $visibility
    ): bool {
        if (!Validation::text($name) || !Validation::visibility($visibility)) {
            throw new InvalidArgumentException('Données de liste invalides.');
        }
        $this->database->beginTransaction();
        try {
            $list = $this->lockedList($link, $ownerId, $listId);
            if (!$list) {
                $this->database->rollBack();
                return false;
            }
            if ($visibility === 'prive' && $list['partage'] !== 'prive') {
                $this->lists->deleteRights($listId, true);
            } elseif ($list['partage'] === 'prive' && $visibility !== 'prive') {
                $this->lists->addAdministrators($listId);
            }
            $this->lists->update($listId, $name, $visibility);
            $this->database->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }

    /** @return array{allowed: bool, redirect: bool, alert: string|null, info: string|null} */
    public function share(
        string $link,
        int|string $ownerId,
        int|string $listId,
        string $action,
        string $value,
        string $role = ''
    ): array {
        if (!in_array($action, ['add', 'remove', 'role'], true)) {
            throw new InvalidArgumentException('Action de partage invalide.');
        }
        if (($action === 'add' && !Validation::email($value))
            || ($action !== 'add' && !Validation::id($value))
            || ($action === 'role' && !ListPermissions::canShareAs($role))) {
            throw new InvalidArgumentException('Données de partage invalides.');
        }
        $this->database->beginTransaction();
        try {
            $list = $this->lockedList($link, $ownerId, $listId);
            if (!$list) {
                $this->database->rollBack();
                return ['allowed' => false, 'redirect' => true, 'alert' => null, 'info' => null];
            }
            if (!in_array($list['partage'], ['public', 'limite'], true)
                || ($action === 'add' && $list['partage'] !== 'limite')) {
                $this->database->rollBack();
                return ['allowed' => false, 'redirect' => false, 'alert' => null, 'info' => null];
            }
            $alert = null;
            $info = null;
            if ($action === 'add') {
                $account = $this->lists->lockAccountByEmail($value);
                if (!$account) {
                    $alert = "Aucun utilisateur ne correspond à l'adresse mail fournie !";
                } elseif ($this->lists->hasRight($account['id'], $listId)) {
                    $alert = "L'utilisateur est déjà autorisé à accéder à votre liste.";
                } else {
                    $this->lists->addReader($account['id'], $listId);
                    $info = "L'utilisateur a bien été ajouté.";
                }
            } elseif ($action === 'remove') {
                $this->lists->removeRight($value, $listId, $ownerId);
            } else {
                $this->lists->changeRight($value, $listId, $role);
            }
            $this->database->commit();
            return ['allowed' => true, 'redirect' => false, 'alert' => $alert, 'info' => $info];
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }

    private function lockedList(string $link, int|string $ownerId, int|string $listId): array|false
    {
        $list = $this->lists->findOwned($link, $ownerId, true);
        return $list && (string) $list['id'] === (string) $listId ? $list : false;
    }
}
