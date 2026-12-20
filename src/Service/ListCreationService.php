<?php

namespace App\Service;

use App\Repository\ListManagementRepository;
use App\Support\Validation;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class ListCreationService
{
    public function __construct(private PDO $database, private ListManagementRepository $lists)
    {
    }

    public function create(string $name, string $visibility, int|string $owner, ?string $coOwner): string|false
    {
        if (!Validation::text($name) || !Validation::visibility($visibility)
            || ($coOwner !== null && !Validation::email($coOwner))) {
            throw new InvalidArgumentException('Données de liste invalides.');
        }
        $link = bin2hex(random_bytes(16));
        $this->database->beginTransaction();
        try {
            $coAccount = $coOwner !== null ? $this->lists->lockAccountByEmail($coOwner) : null;
            if ($coOwner !== null && (!$coAccount || (string) $coAccount['id'] === (string) $owner)) {
                $this->database->rollBack();
                return false;
            }
            $listId = $this->lists->create($name, $visibility, $link);
            if (!Validation::id($listId)) {
                throw new RuntimeException('Impossible de récupérer l’identifiant de la liste créée.');
            }
            $this->lists->addOwner($owner, $listId);
            if ($coOwner !== null) {
                $this->lists->addCoOwner($coAccount['id'], $listId, $owner);
            }
            if ($visibility !== 'prive') {
                $this->lists->addAdministrators($listId);
            }
            $this->database->commit();
            return $link;
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }
}
