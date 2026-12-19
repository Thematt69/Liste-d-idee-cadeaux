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

    public function create(string $name, string $visibility, int|string $owner, int|string|null $coOwner): string
    {
        if (!Validation::text($name) || !Validation::visibility($visibility)
            || ($coOwner !== null && !Validation::id($coOwner))) {
            throw new InvalidArgumentException('Données de liste invalides.');
        }
        $link = bin2hex(random_bytes(16));
        $this->database->beginTransaction();
        try {
            $listId = $this->lists->create($name, $visibility, $link);
            if (!Validation::id($listId)) {
                throw new RuntimeException('Impossible de récupérer l’identifiant de la liste créée.');
            }
            $this->lists->addOwner($owner, $listId);
            if ($coOwner !== null) {
                $this->lists->addCoOwner($coOwner, $listId, $owner);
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
