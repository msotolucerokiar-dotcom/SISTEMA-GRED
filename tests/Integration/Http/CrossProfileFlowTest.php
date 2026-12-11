<?php

declare(strict_types=1);

namespace App\Tests\Integration\Http;

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class CrossProfileFlowTest extends TestCase
{
    public function testWorkerManagerAndTechnicianCompleteOneRequestAcrossAuthenticatedSessions(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $areaId = (int) $container->get(PdoRequestRepository::class)->activeAreas()[0]['id'];
        $password = bin2hex(random_bytes(16));
        $users = [];
        $emails = [];
        $code = null;
        try {
            foreach (['worker', 'csi_manager', 'technician'] as $role) {
                $email = 'cross-profile-' . $role . '-' . bin2hex(random_bytes(6)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $areaId, 'email' => $email, 'name' => 'Synthetic ' . $role, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $users[$role] = (int) $insert->fetchColumn();
                $emails[$role] = $email;
            }

            $workerCookie = $this->login($emails['worker'], $password);
            [$status, $form] = $this->request('GET', '/requests/new', '', $workerCookie);
            self::assertSame(200, $status);
            preg_match('/name="submission_token" value="([a-f0-9]{64})"/', $form, $submissionMatch);
            $submissionToken = $submissionMatch[1] ?? '';
            self::assertNotSame('', $submissionToken);
            $workerCsrf = $this->csrf($form);
            $body = http_build_query([
                '_csrf' => $workerCsrf,
                'submission_token' => $submissionToken,
                'title' => 'Sin acceso a red de prueba',
                'description' => 'La estación sintética no conecta con la red de la oficina.',
                'area' => (string) $areaId,
                'work_impact' => 'yes',
            ]);
            [$status, , $headers] = $this->request('POST', '/requests/new', $body, $workerCookie);
            self::assertSame(303, $status);
            preg_match('~^/requests/(CSI-[0-9]{4}-[0-9]+)~', $this->header($headers, 'Location'), $codeMatch);
            $code = $codeMatch[1] ?? null;
            self::assertNotNull($code);

            $managerCookie = $this->login($emails['csi_manager'], $password);
            [$status, $managerDetail] = $this->request('GET', '/csi/requests/' . $code, '', $managerCookie);
            self::assertSame(200, $status);
            $managerCsrf = $this->csrf($managerDetail);
            $management = $container->get(PdoManagementRepository::class);
            $categoryId = (int) $management->categories()[0]['id'];
            $priorityId = (int) $management->priorities()[0]['id'];
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/classify-category', http_build_query(['_csrf' => $managerCsrf, 'category' => $categoryId]), $managerCookie)[0]);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/classify-priority', http_build_query(['_csrf' => $managerCsrf, 'priority' => $priorityId]), $managerCookie)[0]);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query(['_csrf' => $managerCsrf, 'technician' => $users['technician']]), $managerCookie)[0]);

            $technicianCookie = $this->login($emails['technician'], $password);
            [$status, $technicianDetail] = $this->request('GET', '/technician/requests/' . $code, '', $technicianCookie);
            self::assertSame(200, $status);
            $technicianCsrf = $this->csrf($technicianDetail);
            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/progress', http_build_query(['_csrf' => $technicianCsrf, 'status' => 'in_progress', 'observation' => 'Se verificó el enlace de red sintético.']), $technicianCookie)[0]);
            [$status, $workerDetail] = $this->request('GET', '/requests/' . $code, '', $workerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('Se verificó el enlace de red sintético.', $workerDetail);

            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/progress', http_build_query(['_csrf' => $technicianCsrf, 'status' => 'resolved', 'observation' => 'Prueba completada.', 'solution' => 'Se restableció la conexión de red sintética.']), $technicianCookie)[0]);
            [$status, $workerDetail] = $this->request('GET', '/requests/' . $code, '', $workerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('Se restableció la conexión de red sintética.', $workerDetail);
            self::assertStringContainsString('Prueba completada.', $workerDetail);
        } finally {
            if ($code !== null) {
                $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]);
            }
            foreach ($users as $id) {
                $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
            }
            foreach ($emails as $email) {
                $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]);
            }
        }
    }

    private function login(string $email, string $password): string
    {
        [$status, $home, $headers] = $this->request('GET', '/');
        self::assertSame(200, $status);
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $home, $match);
        [$status, , $headers] = $this->request('POST', '/login', http_build_query(['_csrf' => $match[1] ?? '', 'email' => $email, 'password' => $password]), $this->cookie($headers));
        self::assertSame(303, $status);
        return $this->cookie($headers);
    }

    /** @return array{int,string,list<string>} */
    private function request(string $method, string $path, string $body = '', string $cookie = ''): array
    {
        $headers = ['Content-Type: application/x-www-form-urlencoded'];
        if ($cookie !== '') { $headers[] = 'Cookie: ' . $cookie; }
        $context = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", $headers), 'content' => $body, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 15]]);
        $result = file_get_contents('http://web' . $path, false, $context);
        $responseHeaders = $http_response_header ?? [];
        preg_match('/HTTP\/\S+ ([0-9]{3})/', $responseHeaders[0] ?? '', $match);
        return [(int) ($match[1] ?? 0), $result === false ? '' : $result, $responseHeaders];
    }

    private function csrf(string $html): string
    {
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $match);
        return $match[1] ?? '';
    }

    /** @param list<string> $headers */
    private function cookie(array $headers): string
    {
        return $this->header($headers, 'Set-Cookie');
    }

    /** @param list<string> $headers */
    private function header(array $headers, string $name): string
    {
        foreach ($headers as $line) {
            if (stripos($line, $name . ':') === 0) { return explode(';', trim(substr($line, strlen($name) + 1)))[0]; }
        }
        return '';
    }
}
