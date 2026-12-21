<?php

namespace App\Controller;

use App\Security\ListPermissions;

final class IdeaFormController
{
    public function prepare(array $idea, bool $editing, int|string $accountId): array
    {
        $data = $editing ? $idea : ['id' => '', 'is_buy' => false, 'buy_from' => null];

        return [
            'data' => $data,
            'isOwner' => ListPermissions::isOwner($idea['droit']),
            'reservedByOther' => isset($data['buy_from']) && $data['buy_from'] != $accountId,
            'reservedByMe' => isset($data['buy_from']) && $data['buy_from'] == $accountId,
        ];
    }
}
