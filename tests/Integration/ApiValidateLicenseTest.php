<?php
/**
 * Teste de integração opcional para o endpoint de validação de licença.
 * É ignorado se não houver configuração de banco (variável de ambiente ou .env).
 */

use PHPUnit\Framework\TestCase;

class ApiValidateLicenseTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        $env = dirname(__DIR__, 2) . '/.env';
        if (!file_exists($env)) {
            self::markTestSkipped('Arquivo .env não encontrado; teste de integração ignorado.');
        }
    }

    public function testHealthEndpointResponds(): void
    {
        $base = getenv('BASE_URL') ?: 'http://localhost/site/LicenseManager';
        $url = rtrim($base, '/') . '/api/health.php';
        $ctx = stream_context_create(['http' => ['timeout' => 3]]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            $this->markTestSkipped('API não acessível em ' . $url . ' (servidor local pode estar parado).');
        }
        $data = json_decode($body, true);
        $this->assertIsArray($data);
        $this->assertArrayHasKey('status', $data);
    }
}
