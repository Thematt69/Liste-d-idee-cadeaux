<?php

namespace App\Service;

use App\Repository\ProfileRepository;
use PDO;
use PDOException;
use Throwable;

final class ProfileService
{
    public function __construct(private PDO $database, private ProfileRepository $profiles)
    {
    }

    /** @return array{error: string|null, hash: string|null} */
    public function update(
        int|string $id,
        string $firstName,
        string $lastName,
        string $email,
        string $password,
        string $newPassword
    ): array {
        if ($newPassword !== '' && !\App\Support\Validation::newPassword($newPassword)) {
            return ['error' => 'Nouveau mot de passe invalide.', 'hash' => null];
        }
        $this->database->beginTransaction();
        try {
            $account = $this->profiles->lockAccount($id);
            $hash = null;
            if (!$account || !\App\Security\Password::verify($password, $account)) {
                $error = 'Mot de passe incorrect !';
            } elseif ($this->profiles->emailExistsForAnotherAccount($email, $id)) {
                $error = 'Cette adresse mail est déjà utilisée.';
            } else {
                $hash = $newPassword !== '' ? password_hash($newPassword, PASSWORD_DEFAULT) : null;
                if (!$this->profiles->update($id, $firstName, $lastName, $email, $hash)) {
                    $error = 'Aucune modification effectuée. Rechargez votre profil avant de réessayer.';
                } else {
                    $error = null;
                    if ($newPassword !== '' || $email !== $account['mail']) {
                        $this->profiles->invalidateResets($id);
                    }
                }
            }
            if ($error !== null) {
                $this->database->rollBack();
                return ['error' => $error, 'hash' => null];
            }
            $this->database->commit();
            return ['error' => null, 'hash' => $hash];
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            if (!($error instanceof PDOException) || ($error->errorInfo[1] ?? null) !== 1062) {
                throw $error;
            }
            return ['error' => 'Cette adresse mail est déjà utilisée.', 'hash' => null];
        }
    }
}
