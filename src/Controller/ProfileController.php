<?php

namespace App\Controller;

use App\Repository\ProfileRepository;

final class ProfileController
{
    public function __construct(private ProfileRepository $profiles)
    {
    }

    public function prepare(int|string $accountId): array
    {
        $profile = $this->profiles->findProfile($accountId);

        return [
            'profile' => $profile,
            'history' => $profile ? $this->profiles->connectionHistory($accountId) : [],
        ];
    }
}
