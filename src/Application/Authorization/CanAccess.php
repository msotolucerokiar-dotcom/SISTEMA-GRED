<?php

declare(strict_types=1);

namespace App\Application\Authorization;

use App\Domain\Authentication\User;

final class CanAccess
{
    public function execute(?User $user, string $permission): bool
    {
        if ($user !== null && in_array($permission, ['request.assign', 'report.view'], true) && $user->roleCode !== 'csi_manager') {
            return false;
        }
        return $user !== null && $user->can($permission);
    }
}
