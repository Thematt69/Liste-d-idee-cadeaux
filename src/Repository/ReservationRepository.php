<?php

namespace App\Repository;

use App\Security\ListPermissions;
use PDO;
use RuntimeException;

final class ReservationRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function change(int|string $ideaId, string $link, int|string $accountId, bool $reserve): bool
    {
        $sql = 'UPDATE lic_idee
            INNER JOIN lic_liste ON lic_liste.id = lic_idee.id_liste
            INNER JOIN lic_autorisation ON lic_autorisation.id_liste = lic_liste.id
            INNER JOIN lic_compte ON lic_compte.id = lic_autorisation.id_compte
            LEFT JOIN lic_autorisation prioritaire ON prioritaire.id_liste = lic_liste.id
              AND prioritaire.id_compte = lic_compte.id AND prioritaire.type IN ' . ListPermissions::EDIT_ROLES_SQL . '
            SET lic_idee.buy_from = ?
            WHERE lic_idee.id = ? AND lic_idee.deleted_to IS NULL
              AND lic_liste.lien_partage = ? AND lic_liste.deleted_to IS NULL
              AND lic_compte.id = ? AND lic_compte.deleted_to IS NULL
              AND lic_autorisation.type = "lecteur" AND prioritaire.id IS NULL
              AND ' . ListPermissions::SHARED_LIST_SQL . '
              AND COALESCE(lic_idee.is_buy, 0) = 0
              AND ' . ($reserve ? 'lic_idee.buy_from IS NULL' : 'lic_idee.buy_from = ?');
        $params = [$reserve ? $accountId : null, $ideaId, $link, $accountId];
        if (!$reserve) {
            $params[] = $accountId;
        }
        $statement = $this->database->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Reservation indisponible.');
        }
        try {
            $statement->execute($params);
            return $statement->rowCount() === 1;
        } finally {
            $statement->closeCursor();
        }
    }
}
