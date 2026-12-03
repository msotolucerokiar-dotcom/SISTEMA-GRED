<?php

declare(strict_types=1);

namespace App\Tests\Unit\Authorization;

use App\Application\Authorization\CanAccess;
use App\Domain\Authentication\User;
use PHPUnit\Framework\TestCase;

final class CanAccessTest extends TestCase
{
    public function testRequiresMatchingPermission(): void
    {
        $access = new CanAccess();
        $user = new User(1, 'worker@example.test', 'Worker', 'worker', 'Trabajador', ['request.create']);

        self::assertTrue($access->execute($user, 'request.create'));
        self::assertFalse($access->execute($user, 'request.view_all'));
        self::assertFalse($access->execute(null, 'request.create'));
    }

    public function testGlobalAssignmentAndReportPermissionsCannotEscalateTechnicianRole(): void
    {
        $access = new CanAccess();
        $legacyTechnician = new User(2, 'tech@example.test', 'Technician', 'technician', 'Técnico', ['request.assign', 'report.view', 'request.self_assign']);
        $manager = new User(3, 'manager@example.test', 'Manager', 'csi_manager', 'Responsable CSI', ['request.assign', 'report.view']);

        self::assertFalse($access->execute($legacyTechnician, 'request.assign'));
        self::assertFalse($access->execute($legacyTechnician, 'report.view'));
        self::assertTrue($access->execute($legacyTechnician, 'request.self_assign'));
        self::assertTrue($access->execute($manager, 'request.assign'));
        self::assertTrue($access->execute($manager, 'report.view'));
    }
}
