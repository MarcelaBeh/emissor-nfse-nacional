<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Domain\Entity;

use MarcelaBeh\EmissorNfseNacional\Domain\Entity\ComExterior;
use PHPUnit\Framework\TestCase;

final class ComExteriorTest extends TestCase
{
    public function test_create(): void
    {
        $ce = new ComExterior(
            modoPrestacao: 1,
            vinculoPrestador: 2,
            codigoMoeda: '840',
            mecanismoApoioPrestador: '01',
            mecanismoApoioTomador: '01',
            movimentacaoTemporaria: '1',
            enviarMDIC: '0',
        );

        $this->assertSame(1, $ce->getModoPrestacao());
        $this->assertSame(2, $ce->getVinculoPrestador());
        $this->assertSame('840', $ce->getCodigoMoeda());
        $this->assertSame('01', $ce->getMecanismoApoioPrestador());
        $this->assertSame('01', $ce->getMecanismoApoioTomador());
        $this->assertSame('1', $ce->getMovimentacaoTemporaria());
        $this->assertSame('0', $ce->getEnviarMDIC());
        $this->assertNull($ce->getNumeroFatura());
        $this->assertNull($ce->getValorFatura());
        $this->assertNull($ce->getNumeroDeclaracaoUnicaImportacao());
        $this->assertNull($ce->getNumeroDeclaracaoUnicaExportacao());
        $this->assertNull($ce->getNumeroContratoCambio());
    }

    public function test_create_with_optional_fields_of_nt009(): void
    {
        // NT 009 v1.01, item 2.12: nFatura, vFatura, nDUIMP, nDUE e nContCambio.
        $ce = new ComExterior(
            modoPrestacao: 5,
            vinculoPrestador: 3,
            codigoMoeda: '978',
            mecanismoApoioPrestador: '02',
            mecanismoApoioTomador: '02',
            movimentacaoTemporaria: '2',
            enviarMDIC: '1',
            numeroFatura: '2026000123',
            valorFatura: 3000.00,
            numeroDeclaracaoUnicaImportacao: '261234567890123',
            numeroDeclaracaoUnicaExportacao: '26BR0001234567',
            numeroContratoCambio: '9988776655',
        );

        $this->assertSame(5, $ce->getModoPrestacao());
        $this->assertSame('978', $ce->getCodigoMoeda());
        $this->assertSame('2026000123', $ce->getNumeroFatura());
        $this->assertSame(3000.00, $ce->getValorFatura());
        $this->assertSame('261234567890123', $ce->getNumeroDeclaracaoUnicaImportacao());
        $this->assertSame('26BR0001234567', $ce->getNumeroDeclaracaoUnicaExportacao());
        $this->assertSame('9988776655', $ce->getNumeroContratoCambio());
    }

    public function test_create_with_zero_valor_fatura(): void
    {
        $ce = new ComExterior(
            modoPrestacao: 1,
            vinculoPrestador: 1,
            codigoMoeda: '986',
            mecanismoApoioPrestador: '01',
            mecanismoApoioTomador: '01',
            movimentacaoTemporaria: '1',
            enviarMDIC: '0',
            valorFatura: 0.0,
        );

        $this->assertSame(0.0, $ce->getValorFatura());
    }
}
