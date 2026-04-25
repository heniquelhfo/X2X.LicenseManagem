<?php
/**
 * Testes unitários para LicenseService (com mock do repositório).
 */

use PHPUnit\Framework\TestCase;

class LicenseServiceTest extends TestCase
{
    private function createServiceWithMockedRepo(?array $findLicenseWithActivation, ?array $findLicenseByCode, ?array $findActiveActivation = null, int $countActive = 0): LicenseService
    {
        $repo = $this->getMockBuilder(LicenseRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['findLicenseWithActivationByCodeAndHwid', 'findLicenseByCode', 'findActiveActivation', 'countActiveActivations', 'createActivation', 'updateHeartbeat', 'markLicenseExpiredWithAssinatura', 'incrementActivationsAndSetStatus'])
            ->getMock();

        $repo->method('findLicenseWithActivationByCodeAndHwid')->willReturn($findLicenseWithActivation);
        $repo->method('findLicenseByCode')->willReturn($findLicenseByCode);
        $repo->method('findActiveActivation')->willReturn($findActiveActivation);
        $repo->method('countActiveActivations')->willReturn($countActive);
        $repo->expects($this->any())->method('createActivation');
        $repo->expects($this->any())->method('updateHeartbeat');
        $repo->expects($this->any())->method('markLicenseExpiredWithAssinatura');
        $repo->expects($this->any())->method('incrementActivationsAndSetStatus');

        return new LicenseService($repo);
    }

    public function testValidateAndActivateReturnsNotFoundWhenNoLicense(): void
    {
        $service = $this->createServiceWithMockedRepo(null, null);
        $result = $service->validateAndActivate('INVALID-KEY', 'HW-001', '127.0.0.1');
        $this->assertSame('error', $result['status']);
        $this->assertSame('not_found', $result['license_status']);
        $this->assertStringContainsString('não encontrada', $result['message']);
    }

    public function testValidateAndActivateReturnsRevokedForCanceledLicense(): void
    {
        $licenca = [
            'id' => 1,
            'codigo_licenca' => 'KEY-1',
            'status_licenca' => 'Cancelada',
            'produto_ativo' => 1,
            'nome_produto' => 'Produto',
            'tipo_licenca' => 'Anual',
            'data_termino_validade' => date('Y-m-d', strtotime('+1 year')),
            'numero_usuarios' => 1,
            'numero_ativacoes_permitidas' => 1,
        ];
        $service = $this->createServiceWithMockedRepo(null, $licenca);
        $result = $service->validateAndActivate('KEY-1', 'HW-001', '127.0.0.1');
        $this->assertSame('error', $result['status']);
        $this->assertSame('revoked', $result['license_status']);
    }

    public function testValidateAndActivateReturnsExpiredWhenPastValidity(): void
    {
        $licenca = [
            'id' => 1,
            'codigo_licenca' => 'KEY-1',
            'status_licenca' => 'Ativa',
            'produto_ativo' => 1,
            'nome_produto' => 'Produto',
            'tipo_licenca' => 'Anual',
            'data_termino_validade' => date('Y-m-d', strtotime('-1 day')),
            'numero_usuarios' => 1,
            'numero_ativacoes_permitidas' => 1,
        ];
        $repo = $this->getMockBuilder(LicenseRepository::class)->disableOriginalConstructor()->getMock();
        $repo->method('findLicenseWithActivationByCodeAndHwid')->willReturn(null);
        $repo->method('findLicenseByCode')->willReturn($licenca);
        $repo->method('findActiveActivation')->willReturn(null);
        $repo->method('countActiveActivations')->willReturn(0);
        $repo->expects($this->once())->method('markLicenseExpiredWithAssinatura')->with(1);
        $repo->expects($this->never())->method('createActivation');
        $service = new LicenseService($repo);
        $result = $service->validateAndActivate('KEY-1', 'HW-001', '127.0.0.1');
        $this->assertSame('error', $result['status']);
        $this->assertSame('expired', $result['license_status']);
    }

    public function testValidateAndActivateReturnsSuccessForExistingActivation(): void
    {
        $licenca = [
            'id' => 1,
            'codigo_licenca' => 'KEY-1',
            'status_licenca' => 'Ativa',
            'produto_ativo' => 1,
            'nome_produto' => 'Produto',
            'tipo_licenca' => 'Anual',
            'data_termino_validade' => date('Y-m-d', strtotime('+1 year')),
            'numero_usuarios' => 1,
            'numero_ativacoes_permitidas' => 1,
        ];
        $repo = $this->getMockBuilder(LicenseRepository::class)->disableOriginalConstructor()->getMock();
        $repo->method('findLicenseWithActivationByCodeAndHwid')->willReturn($licenca);
        $repo->method('findActiveActivation')->willReturn(['id' => 10]);
        $repo->expects($this->once())->method('updateHeartbeat')->with(10, 1);
        $repo->expects($this->never())->method('createActivation');
        $service = new LicenseService($repo);
        $result = $service->validateAndActivate('KEY-1', 'HW-001', '127.0.0.1');
        $this->assertSame('success', $result['status']);
        $this->assertSame('valid', $result['license_status']);
        $this->assertArrayHasKey('data', $result);
        $this->assertSame('Produto', $result['data']['produto_nome']);
    }
}
