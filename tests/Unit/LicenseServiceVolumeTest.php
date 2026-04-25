<?php
/**
 * Testes unitários — modo volume e consumo (mocks).
 */

use PHPUnit\Framework\TestCase;

class LicenseServiceVolumeTest extends TestCase
{
    /** @return array<string, mixed> */
    private function licencaBaseVolume(): array
    {
        return [
            'id' => 99,
            'codigo_licenca' => 'KEY-VOL-TEST',
            'status_licenca' => 'Ativa',
            'produto_ativo' => 1,
            'nome_produto' => 'Produto Vol',
            'tipo_licenca' => 'Anual',
            'data_termino_validade' => date('Y-m-d', strtotime('+1 year')),
            'vitalicia' => 0,
            'numero_usuarios' => null,
            'numero_ativacoes_permitidas' => 1,
            'produto_modo_controle_licenca' => 'volume',
            'modo_controle_licenca' => null,
            'status_assinatura' => 'ativa',
            'limite_processos_demo' => null,
            'uso_processos_demo' => 0,
        ];
    }

    public function testValidateReturnsVolumeNotConfiguredWhenNoPeriod(): void
    {
        $lic = $this->licencaBaseVolume();
        $repo = $this->getMockBuilder(LicenseRepository::class)->disableOriginalConstructor()->getMock();
        $repo->method('findLicenseWithActivationByCodeAndHwid')->willReturn(null);
        $repo->method('findLicenseByCode')->willReturn($lic);
        $repo->method('findActiveVolumePeriod')->with(99)->willReturn(null);

        $service = new LicenseService($repo);
        $result = $service->validateAndActivate('KEY-VOL-TEST', 'HW-001', '127.0.0.1');

        $this->assertSame('error', $result['status']);
        $this->assertSame('volume_not_configured', $result['license_status']);
    }

    public function testValidateReturnsVolumeExhaustedWhenRemainingZero(): void
    {
        $lic = $this->licencaBaseVolume();
        $period = [
            'id' => 1,
            'licenca_id' => 99,
            'full_count' => 100,
            'consumed_count' => 100,
            'periodo_inicio' => date('Y-m-d', strtotime('-7 days')),
            'periodo_fim' => null,
            'data_renovacao' => null,
            'unidade' => 'pages',
            'ativo' => 1,
        ];
        $repo = $this->getMockBuilder(LicenseRepository::class)->disableOriginalConstructor()->getMock();
        $repo->method('findLicenseWithActivationByCodeAndHwid')->willReturn(null);
        $repo->method('findLicenseByCode')->willReturn($lic);
        $repo->method('findActiveVolumePeriod')->with(99)->willReturn($period);

        $service = new LicenseService($repo);
        $result = $service->validateAndActivate('KEY-VOL-TEST', 'HW-001', '127.0.0.1');

        $this->assertSame('error', $result['status']);
        $this->assertSame('volume_exhausted', $result['license_status']);
    }

    public function testValidateVolumeExhaustedWhenAllModulePoolsEmpty(): void
    {
        $lic = $this->licencaBaseVolume();
        $period = [
            'id' => 5,
            'licenca_id' => 99,
            'full_count' => 999,
            'consumed_count' => 0,
            'periodo_inicio' => date('Y-m-d', strtotime('-7 days')),
            'periodo_fim' => null,
            'data_renovacao' => null,
            'unidade' => 'pages',
            'ativo' => 1,
        ];
        $repo = $this->getMockBuilder(LicenseRepository::class)->disableOriginalConstructor()->getMock();
        $repo->method('findLicenseWithActivationByCodeAndHwid')->willReturn(null);
        $repo->method('findLicenseByCode')->willReturn($lic);
        $repo->method('findActiveVolumePeriod')->with(99)->willReturn($period);
        $repo->method('countVolumeModulosWithQuotaForPeriod')->with(5)->willReturn(2);
        $repo->method('listVolumeModulosByPeriodId')->with(5)->willReturn([
            ['id' => 1, 'modulo_id' => 1, 'full_count' => 100, 'consumed_count' => 100, 'codigo' => 'A', 'nome' => 'A'],
            ['id' => 2, 'modulo_id' => 2, 'full_count' => 50, 'consumed_count' => 50, 'codigo' => 'B', 'nome' => 'B'],
        ]);

        $service = new LicenseService($repo);
        $result = $service->validateAndActivate('KEY-VOL-TEST', 'HW-001', '127.0.0.1');

        $this->assertSame('error', $result['status']);
        $this->assertSame('volume_exhausted', $result['license_status']);
    }

    public function testReportVolumeConsumptionFailsWithoutActivation(): void
    {
        $lic = $this->licencaBaseVolume();
        $repo = $this->getMockBuilder(LicenseRepository::class)->disableOriginalConstructor()->getMock();
        $repo->method('findLicenseByCode')->willReturn($lic);
        $repo->method('hasActiveActivationForLicenseAndHw')->willReturn(false);

        $service = new LicenseService($repo);
        $result = $service->reportVolumeConsumption('KEY-VOL-TEST', 'HW-X', 5);

        $this->assertSame('error', $result['status']);
        $this->assertFalse($result['volume_consumed']);
    }

    public function testReportVolumeConsumptionSuccess(): void
    {
        $lic = $this->licencaBaseVolume();
        $period = [
            'id' => 10,
            'licenca_id' => 99,
            'full_count' => 1000,
            'consumed_count' => 0,
            'periodo_inicio' => date('Y-m-d', strtotime('-1 day')),
            'periodo_fim' => null,
            'unidade' => 'pages',
            'ativo' => 1,
        ];
        $after = array_merge($period, ['consumed_count' => 5]);

        $repo = $this->getMockBuilder(LicenseRepository::class)->disableOriginalConstructor()->getMock();
        $repo->method('findLicenseByCode')->willReturn($lic);
        $repo->method('hasActiveActivationForLicenseAndHw')->willReturn(true);
        $repo->method('findActiveVolumePeriod')->willReturnOnConsecutiveCalls($period, $after);
        $repo->method('tryConsumeVolume')->with(10, 5)->willReturn(true);

        $service = new LicenseService($repo);
        $result = $service->reportVolumeConsumption('KEY-VOL-TEST', 'HW-OK', 5);

        $this->assertSame('success', $result['status']);
        $this->assertTrue($result['volume_consumed']);
        $this->assertSame(995, $result['remaining']);
    }

    public function testReportVolumeConsumptionRejectsLegacyUnitsWhenPerModuleConfigured(): void
    {
        $lic = $this->licencaBaseVolume();
        $period = [
            'id' => 10,
            'licenca_id' => 99,
            'full_count' => 1000,
            'consumed_count' => 0,
            'periodo_inicio' => date('Y-m-d', strtotime('-1 day')),
            'periodo_fim' => null,
            'unidade' => 'pages',
            'ativo' => 1,
        ];
        $repo = $this->getMockBuilder(LicenseRepository::class)->disableOriginalConstructor()->getMock();
        $repo->method('findLicenseByCode')->willReturn($lic);
        $repo->method('hasActiveActivationForLicenseAndHw')->willReturn(true);
        $repo->method('findActiveVolumePeriod')->willReturn($period);
        $repo->method('countVolumeModulosWithQuotaForPeriod')->with(10)->willReturn(1);

        $service = new LicenseService($repo);
        $result = $service->reportVolumeConsumption('KEY-VOL-TEST', 'HW-OK', 5, null);

        $this->assertSame('error', $result['status']);
        $this->assertFalse($result['volume_consumed']);
        $this->assertStringContainsString('volume_por_modulo', $result['message']);
    }

    public function testReportVolumeConsumptionByModule(): void
    {
        $lic = $this->licencaBaseVolume();
        $period = [
            'id' => 10,
            'licenca_id' => 99,
            'full_count' => 0,
            'consumed_count' => 0,
            'periodo_inicio' => date('Y-m-d', strtotime('-1 day')),
            'periodo_fim' => null,
            'unidade' => 'pages',
            'ativo' => 1,
        ];
        $afterRows = [
            [
                'id' => 1,
                'modulo_id' => 2,
                'full_count' => 100,
                'consumed_count' => 5,
                'codigo' => 'OCR',
                'nome' => 'OCR',
            ],
        ];
        $repo = $this->getMockBuilder(LicenseRepository::class)->disableOriginalConstructor()->getMock();
        $repo->method('findLicenseByCode')->willReturn($lic);
        $repo->method('hasActiveActivationForLicenseAndHw')->willReturn(true);
        $repo->method('findActiveVolumePeriod')->willReturn($period);
        $repo->method('countVolumeModulosWithQuotaForPeriod')->with(10)->willReturn(1);
        $repo->method('mapVolumeModuloRowIdsByCodigoForActivePeriod')->with(99)->willReturn(['ocr' => 77]);
        $repo->expects($this->once())->method('tryConsumeVolumeModulo')->with(77, 5)->willReturn(true);
        $repo->method('listVolumeModulosByPeriodId')->with(10)->willReturn($afterRows);

        $service = new LicenseService($repo);
        $result = $service->reportVolumeConsumption('KEY-VOL-TEST', 'HW-OK', 0, ['OCR' => 5]);

        $this->assertSame('success', $result['status']);
        $this->assertTrue($result['volume_consumed']);
        $this->assertSame(95, $result['remaining']);
        $this->assertSame(['OCR' => 95], $result['remaining_by_module']);
    }
}
