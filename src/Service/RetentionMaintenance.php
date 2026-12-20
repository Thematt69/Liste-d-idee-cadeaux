<?php

namespace App\Service;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOStatement;
use RuntimeException;

final class RetentionMaintenance
{
    public function __construct(private PDO $database)
    {
    }

    public function run(bool $apply = false, bool $expirationsOnly = false): array
    {
        return $this->transaction($apply, function () use ($apply, $expirationsOnly): array {
            $clock = $this->statement('SELECT UTC_TIMESTAMP() AS utc_now,
                CURRENT_TIMESTAMP - INTERVAL 30 DAY AS days30,
                CURRENT_TIMESTAMP - INTERVAL 90 DAY AS days90,
                CURRENT_TIMESTAMP - INTERVAL 180 DAY AS days180,
                CURRENT_TIMESTAMP - INTERVAL 6 MONTH AS months6,
                CURRENT_TIMESTAMP - INTERVAL 36 MONTH AS months36,
                CURRENT_TIMESTAMP - INTERVAL 7 DAY AS days7')->fetch(PDO::FETCH_ASSOC);
            $counts = [
                'jetons_expires' => $this->remove('lic_password_reset t WHERE t.expires_at <= ?', [$clock['utc_now']], $apply),
                'quotas_expires' => $this->remove('lic_auth_limit t WHERE t.expires_at <= ?', [$clock['utc_now']], $apply),
            ];
            if ($expirationsOnly) {
                return $counts;
            }

            // Les routes historiques écrivent deleted_to avec l'horloge PHP,
            // pas avec celle de MariaDB (les deux fuseaux peuvent diverger).
            $deletionCutoff = (new DateTimeImmutable($clock['utc_now'], new DateTimeZone('UTC')))
                ->setTimezone(new DateTimeZone(date_default_timezone_get()))
                ->modify('-30 days')->format('Y-m-d H:i:s');
            $oldDate = static fn (string $column): string => "$column BETWEEN '1000-01-01' AND ?";
            $oldIdea = '(' . $oldDate('t.deleted_to') . ' OR (t.deleted_to IS NULL AND ' . $oldDate('l.deleted_to') . '
                AND NOT EXISTS (SELECT 1 FROM lic_autorisation a WHERE a.id_liste=l.id)))';
            $counts['idees'] = $this->remove(
                'lic_idee t JOIN lic_liste l ON l.id=t.id_liste WHERE ' . $oldIdea,
                [$deletionCutoff, $deletionCutoff], $apply
            );
            // Une idée supprimée plus récemment garde sa propre échéance. Un droit
            // résiduel sur une liste supprimée nécessite un examen plutôt qu'une cascade.
            $counts['listes'] = $this->remove('lic_liste t WHERE ' . $oldDate('t.deleted_to') . '
                AND NOT EXISTS (SELECT 1 FROM lic_idee i WHERE i.id_liste=t.id
                    AND i.deleted_to IS NOT NULL AND NOT (' . $oldDate('i.deleted_to') . '))
                AND NOT EXISTS (SELECT 1 FROM lic_autorisation a WHERE a.id_liste=t.id)',
                [$deletionCutoff, $deletionCutoff], $apply);
            $counts['listes_a_revoir'] = $this->count('lic_liste t WHERE ' . $oldDate('t.deleted_to') . '
                AND EXISTS (SELECT 1 FROM lic_autorisation a WHERE a.id_liste=t.id)', [$deletionCutoff]);
            $counts['connexions'] = $this->remove('lic_connexion t WHERE ' . $oldDate('t.connected_to'), [$clock['months6']], $apply);
            $counts['notifications_lues'] = $this->remove("lic_notif t WHERE etat='lu' AND " . $oldDate('t.read_at'), [$clock['days90']], $apply);
            $counts['notifications_non_lues'] = $this->remove("lic_notif t WHERE etat='non-lu' AND " . $oldDate('t.created_to'), [$clock['days180']], $apply);
            $counts['lectures_non_datees'] = $this->count("lic_notif WHERE etat='lu' AND (read_at IS NULL OR read_at < '1000-01-01')");
            $counts['courriels_transmis'] = $this->remove("lic_mail_outbox t WHERE state='sent' AND " . $oldDate('t.sent_at'), [$clock['days30']], $apply);
            $counts['courriels_a_revoir'] = $this->count("lic_mail_outbox t WHERE state<>'sent' AND " . $oldDate('t.created_at'), [$clock['days7']]);
            $counts['cles_admin'] = $this->remove('lic_admin_submission t WHERE ' . $oldDate('t.created_at'), [$clock['days90']], $apply);
            $counts['comptes_a_revoir'] = $this->count('lic_compte t WHERE deleted_to IS NULL AND ' . $oldDate('t.last_activity_at'), [$clock['months36']]);
            $counts['activites_non_datees'] = $this->count("lic_compte WHERE deleted_to IS NULL AND
                (last_activity_at IS NULL OR last_activity_at < '1000-01-01')");
            return $counts;
        });
    }

    /** Après vérification humaine de l'identité, du périmètre et des copies dérivées. */
    public function eraseAccount(int $id, bool $apply = false): array
    {
        return $this->transaction($apply, function () use ($id, $apply): array {
            $lock = $apply ? ' FOR UPDATE' : '';
            $account = $this->statement('SELECT mail, fonction, deleted_to FROM lic_compte WHERE id=?' . $lock, [$id])->fetch();
            if (!$account) {
                return ['compte' => 0];
            }
            if ($account['fonction'] === 'admin' && $account['deleted_to'] === null &&
                $this->statement("SELECT id FROM lic_compte WHERE id<>? AND fonction='admin' AND deleted_to IS NULL LIMIT 1" . $lock, [$id])->fetchColumn() === false) {
                return ['dernier_administrateur' => 1];
            }

            // Verrouiller listes et titulaires actifs avant de retirer une relation.
            $owned = "lic_autorisation a JOIN lic_liste l ON l.id=a.id_liste
                WHERE a.id_compte=? AND a.type='proprietaire' AND l.deleted_to IS NULL";
            $ownedIds = $this->statement('SELECT l.id FROM ' . $owned . ' ORDER BY l.id' . $lock, [$id])->fetchAll(PDO::FETCH_COLUMN);
            foreach (array_unique($ownedIds) as $listId) {
                $remaining = $this->statement("SELECT c.id FROM lic_autorisation a
                    JOIN lic_compte c ON c.id=a.id_compte WHERE a.id_liste=? AND a.id_compte<>?
                    AND a.type='proprietaire' AND c.deleted_to IS NULL LIMIT 1" . $lock, [$listId, $id]);
                if ($remaining->fetchColumn() === false) {
                    return ['transfert_requis' => 1];
                }
            }

            $mail = 'lic_mail_outbox t WHERE (recipient_account_id=? OR
                (recipient_account_id IS NULL AND recipient IN (?,?)))';
            $mailParams = [$id, $account['mail'], html_entity_decode($account['mail'], ENT_QUOTES | ENT_HTML5, 'UTF-8')];
            // Même verrou que la prise en charge : le transport ne peut plus
            // réclamer un pending entre la vérification et sa suppression.
            $mailStates = $this->statement('SELECT state FROM ' . $mail . $lock, $mailParams)->fetchAll(PDO::FETCH_COLUMN);
            if (in_array('sending', $mailStates, true)) {
                return ['rapprochement_requis' => 1];
            }
            $counts = [
                'courriels' => $this->remove($mail, $mailParams, $apply),
                'jetons' => $this->remove('lic_password_reset t WHERE id_compte=?', [$id], $apply),
                'quota_compte' => $this->remove("lic_auth_limit t WHERE purpose='sharing-account' AND source=?", [pack('J', $id)], $apply),
                'permissions' => $this->remove('lic_autorisation t WHERE id_compte=?', [$id], $apply),
                'connexions' => $this->remove('lic_connexion t WHERE id_compte=?', [$id], $apply),
                'notifications' => $this->remove('lic_notif t WHERE id_compte=?', [$id], $apply),
                'reservations' => $apply
                    ? $this->statement('UPDATE lic_idee SET buy_from=NULL WHERE buy_from=?', [$id])->rowCount()
                    : $this->count('lic_idee WHERE buy_from=?', [$id]),
                'cles_admin_deliees' => $apply
                    ? $this->statement('UPDATE lic_admin_submission SET admin_id=NULL WHERE admin_id=?', [$id])->rowCount()
                    : $this->count('lic_admin_submission WHERE admin_id=?', [$id]),
            ];
            $counts['compte'] = $this->remove('lic_compte t WHERE id=?', [$id], $apply);
            return $counts;
        });
    }

    /** Base hors ligne, uniquement après rejeu contrôlé de toutes les écritures. */
    public function afterReplay(bool $apply = false): array
    {
        return $this->transaction($apply, function () use ($apply): array {
            $state = "state IN ('pending','sending')";
            return [
                'jetons_invalides' => $this->remove('lic_password_reset t', [], $apply),
                'courriels_isoles' => $apply
                    ? $this->statement("UPDATE lic_mail_outbox SET state='uncertain' WHERE $state")->rowCount()
                    : $this->count("lic_mail_outbox WHERE $state"),
            ];
        });
    }

    private function transaction(bool $apply, callable $operation): array
    {
        if ($this->database->inTransaction()) {
            throw new RuntimeException('La maintenance exige une connexion hors transaction.');
        }
        $name = "CONCAT('lic:maintenance:', DATABASE())";
        if ((int) $this->statement("SELECT GET_LOCK($name, 0)")->fetchColumn() !== 1) {
            throw new RuntimeException('Maintenance concurrente.');
        }
        try {
            $this->database->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->database->exec($apply ? 'START TRANSACTION' : 'START TRANSACTION READ ONLY');
            $counts = $operation();
            $this->database->commit();
            return $counts;
        } finally {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            $this->statement("SELECT RELEASE_LOCK($name)")->closeCursor();
        }
    }

    private function statement(string $sql, array $parameters = []): PDOStatement
    {
        $statement = $this->database->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }

    private function count(string $source, array $parameters = []): int
    {
        return (int) $this->statement("SELECT COUNT(*) FROM $source", $parameters)->fetchColumn();
    }

    private function remove(string $source, array $parameters, bool $apply): int
    {
        return $apply ? $this->statement("DELETE t FROM $source", $parameters)->rowCount()
            : $this->count($source, $parameters);
    }
}
