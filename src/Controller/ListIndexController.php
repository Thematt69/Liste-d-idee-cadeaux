<?php

namespace App\Controller;

use App\Repository\AccessibleListRepository;

final class ListIndexController
{
    public function __construct(private AccessibleListRepository $lists)
    {
    }

    public function cardsForAccount(int|string $accountId): array
    {
        $cards = [];
        foreach ($this->lists->findForAccount($accountId) as $list) {
            $owners = $this->lists->findOwners($list['id']);
            $remaining = 0;
            if (count($owners) > 2) {
                // The compact label prefers the current owner, even when not first.
                $remaining = count($owners) - 1;
                $shown = $owners[0];
                foreach ($owners as $owner) {
                    if ($owner['id'] == $accountId) {
                        $shown = $owner;
                        break;
                    }
                }
                $owners = [$shown];
            }

            $cards[] = [
                'name' => $list['nom'],
                'shareLink' => $list['lien_partage'],
                'owners' => array_map(static fn(array $owner): array => [
                    'isCurrent' => $owner['id'] == $accountId,
                    'name' => $owner['prenom'],
                ], $owners),
                'remainingOwners' => $remaining,
            ];
        }
        return $cards;
    }
}
