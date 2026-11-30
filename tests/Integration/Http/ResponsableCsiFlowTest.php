<?php

declare(strict_types=1);

namespace App\Tests\Integration\Http;

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoInsightsRepository;
use App\Infrastructure\Persistence\PdoManagementRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class ResponsableCsiFlowTest extends TestCase
{
    public function testIncrementARegisterForOtherCombinedManageAndFilters(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $area = (int) $pdo->query('SELECT id FROM areas ORDER BY id LIMIT 1')->fetchColumn();
        $password = 'ResponsableCsiV1#2026';
        $ids = [];
        $emails = [];
        $codes = [];
        try {
            foreach (['worker', 'csi_manager', 'technician'] as $role) {
                $email = 'resp-a-' . bin2hex(random_bytes(8)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Resp A ' . $role, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $ids[] = (int) $insert->fetchColumn();
                $emails[] = $email;
            }
            [$manager, $managerCsrf] = $this->login($emails[1], $password);
            [$technician] = $this->login($emails[2], $password);
            [$worker] = $this->login($emails[0], $password);

            self::assertSame(403, $this->request('GET', '/csi/requests/new', '', $worker)[0]);
            self::assertSame(403, $this->request('GET', '/csi/requests/new', '', $technician)[0]);

            [$formStatus, $formHtml] = $this->request('GET', '/csi/requests/new', '', $manager);
            self::assertSame(200, $formStatus);
            preg_match('/name="_submission_token" value="([a-f0-9]+)"/', $formHtml, $subMatch);
            $subToken = $subMatch[1] ?? '';
            self::assertNotSame('', $subToken);

            $management = $container->get(PdoManagementRepository::class);
            $catId = $management->categories()[0]['id'];
            $priId = $management->priorities()[0]['id'];

            [$postStatus, , $postHeaders] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf,
                '_submission_token' => $subToken,
                'requester' => $ids[0],
                'area' => $area,
                'channel' => 'phone',
                'asset' => 'PAT-A-001',
                'title' => 'Falla combinada por teléfono',
                'description' => 'Equipo sin red registrado por el responsable CSI.',
                'type' => 'incident',
                'category' => $catId,
                'priority' => $priId,
                'technician' => $ids[2],
                'initial_note' => 'Priorizar revisión en oficina.',
            ]), $manager);
            self::assertSame(303, $postStatus);
            preg_match('~Location: /csi/requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $postHeaders), $createdMatch);
            $code = $createdMatch[1] ?? '';
            self::assertNotSame('', $code);
            $codes[] = $code;

            // Duplicate submission token must be rejected with 409
            [$dupStatus] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf,
                '_submission_token' => $subToken,
                'requester' => $ids[0],
                'area' => $area,
                'channel' => 'phone',
                'title' => 'Duplicado por reintento',
                'description' => 'No debe crear una segunda solicitud.',
            ]), $manager);
            self::assertSame(409, $dupStatus);

            // Expediente shows V2 fields and requester != registrar
            [$detailStatus, $detailHtml] = $this->request('GET', '/csi/requests/' . $code, '', $manager);
            self::assertSame(200, $detailStatus);
            self::assertStringContainsString('Resp A worker', $detailHtml);
            self::assertStringContainsString('Resp A csi_manager', $detailHtml);
            self::assertStringContainsString('PAT-A-001', $detailHtml);
            self::assertStringContainsString('Llamada', $detailHtml);

            // Register a second request without type/category/priority/assignment -> appears in attentionNeeded
            [$post2, , $headers2] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf,
                'requester' => $ids[0],
                'area' => $area,
                'channel' => 'whatsapp',
                'title' => 'Solicitud sin clasificar',
                'description' => 'Pendiente de decisión de tipo y categoría.',
            ]), $manager);
            self::assertSame(303, $post2);
            preg_match('~Location: /csi/requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $headers2), $created2);
            $code2 = $created2[1] ?? '';
            self::assertNotSame('', $code2);
            $codes[] = $code2;

            $attention = $container->get(PdoInsightsRepository::class)->attentionNeeded(50);
            self::assertContains($code2, array_column($attention, 'public_code'));

            // Filter by type & channel in /csi/requests
            [$fStatus, $fHtml] = $this->request('GET', '/csi/requests?type=incident&channel=phone&search=' . rawurlencode($code), '', $manager);
            self::assertSame(200, $fStatus);
            self::assertStringContainsString($code, $fHtml);
            self::assertStringNotContainsString($code2, $fHtml);

            // Combined manage endpoint
            [$manageStatus] = $this->request('POST', '/csi/requests/' . $code2 . '/manage', http_build_query([
                '_csrf' => $managerCsrf,
                'type' => 'service',
                'category' => $catId,
                'priority' => $priId,
                'technician' => $ids[2],
                'reason' => 'Asignación inicial tras revisión.',
            ]), $manager);
            self::assertSame(303, $manageStatus);
        } finally {
            foreach ($codes as $c) {
                $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $c]);
            }
            foreach ($ids as $id) {
                $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
            }
            foreach ($emails as $email) {
                $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]);
            }
        }
    }

    /** @return array{string,string} */
    private function login(string $email, string $password): array
    {
        [$status, $home, $headers] = $this->request('GET', '/');
        self::assertSame(200, $status);
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $home, $match);
        [$status, , $headers] = $this->request('POST', '/login', http_build_query(['_csrf' => $match[1] ?? '', 'email' => $email, 'password' => $password]), $this->cookie($headers));
        self::assertSame(303, $status);
        $cookie = $this->cookie($headers);
        [$status, $dashboard] = $this->request('GET', '/dashboard', '', $cookie);
        self::assertSame(200, $status);
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $dashboard, $match);
        return [$cookie, $match[1] ?? ''];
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

    /** @param list<string> $headers */
    private function cookie(array $headers): string
    {
        foreach ($headers as $line) { if (stripos($line, 'Set-Cookie:') === 0) { return explode(';', trim(substr($line, 11)))[0]; } }
        return '';
    }
}
