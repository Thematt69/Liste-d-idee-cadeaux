<?php

namespace App\Controller;

use App\Repository\ListManagementRepository;
use App\Security\ListPermissions;

final class ListFormController
{
    public function __construct(private ListManagementRepository $lists)
    {
    }

    public function prepare(?string $link, bool $duo, int|string $accountId): array
    {
        $data = $link === null
            ? ['droit' => null, 'id' => '', 'partage' => 'prive', 'nom' => '']
            : $this->lists->findEditable($link, $accountId);
        $canEdit = $link === null || ($data && ListPermissions::isOwner($data['droit']));
        $candidates = $canEdit && $duo ? $this->lists->coOwnerCandidates($accountId) : [];
        $showRights = $data && ListPermissions::isOwner($data['droit']) && $data['partage'] != 'prive';
        $rights = $showRights ? $this->lists->listRights($data['id']) : [];
        foreach ($rights as &$right) {
            $right['isAdmin'] = \is_administrator($right['fonction']);
            $right['isOwner'] = ListPermissions::isOwner($right['droit']);
            $right['disableRole'] = $right['isAdmin'] || $right['isOwner'];
            $right['disableRemoval'] = $right['isOwner'] || $right['compteId'] == $accountId;
        }
        unset($right);

        return [
            'data' => $data,
            'canEdit' => $canEdit,
            'showRights' => $showRights,
            'candidates' => $candidates,
            'rights' => $rights,
        ];
    }
}
