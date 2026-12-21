<?php

namespace App\Controller;

use App\Repository\AccessibleListRepository;
use App\Repository\IdeaViewRepository;
use App\Security\ListPermissions;

final class IdeaListController
{
    public function __construct(
        private AccessibleListRepository $lists,
        private IdeaViewRepository $ideas
    ) {
    }

    public function forList(array $list, int|string $accountId): array
    {
        $isOwner = ListPermissions::isOwner($list['droit']);
        $rows = [];
        foreach ($this->ideas->findForList($list['id'], $list['droit']) as $idea) {
            $reservedBy = $isOwner ? null : $idea['buy_from'];
            $reserver = !$idea['is_buy'] && $reservedBy ? $this->ideas->findReserver($reservedBy) : false;
            $rows[] = [
                'id' => $idea['id'],
                'nom' => $idea['nom'],
                'commentaire' => $idea['commentaire'],
                'lien' => $idea['lien'],
                'price' => $idea['price'],
                'is_buy' => $idea['is_buy'],
                'reserved' => (bool) $reservedBy,
                'reserver' => $reserver,
                'reservationDisabled' => $idea['is_buy'] || ($reservedBy !== null && $reservedBy != $accountId),
                'reservedByMe' => $reservedBy == $accountId,
            ];
        }

        return [
            'name' => $list['nom'],
            'sharing' => $list['partage'],
            'isOwner' => $isOwner,
            'canEdit' => ListPermissions::canEditIdeas($list['droit']),
            'owners' => array_map(static fn(array $owner): array => [
                'isCurrent' => $owner['id'] == $accountId,
                'name' => $owner['prenom'],
            ], $this->lists->findOwners($list['id'])),
            'ideas' => $rows,
        ];
    }
}
