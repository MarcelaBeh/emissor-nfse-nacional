<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Infrastructure\Repository;

use MarcelaBeh\EmissorNfseNacional\Infrastructure\Repository\FileIndicadorOperacaoRepository;
use PHPUnit\Framework\TestCase;

/**
 * Garante que a tabela oficial de cIndOp (storage/cIndOp.json, Anexo VII v1.03.00 da NT 009) existe, carrega e
 * reflete o anexo. Sem ela, a validação do cIndOp fica reduzida ao formato.
 */
final class IndicadorOperacaoTabelaIntegridadeTest extends TestCase
{
    private const TABELA = __DIR__ . '/../../../../storage/cIndOp.json';

    public function test_tabela_existe(): void
    {
        $this->assertFileExists(self::TABELA);
    }

    public function test_tabela_segue_o_anexo_vii_v103(): void
    {
        $repo = new FileIndicadorOperacaoRepository(self::TABELA);

        $validos = $repo->findValidosParaNfse();

        // O anexo traz 40 códigos, dos quais 28 valem em NFS-e (coluna indNFSe).
        $this->assertCount(28, $validos);
        $this->assertSame(
            '100301',
            $repo->findByCode('100301')?->getCIndOp(),
        );
    }

    public function test_codigo_de_nfse_e_aceito_com_o_local_de_incidencia(): void
    {
        $props = (new FileIndicadorOperacaoRepository(self::TABELA))->findByCode('100301');

        $this->assertNotNull($props);
        $this->assertTrue($props->isValidoParaNfse());
        $this->assertSame('Endereço do Tomador/Adquirente', $props->getLocalIncidencia());
    }

    public function test_locacao_de_imovel_incide_na_localidade_do_imovel(): void
    {
        $props = (new FileIndicadorOperacaoRepository(self::TABELA))->findByCode('020101');

        $this->assertSame('Localidade do Imóvel', $props?->getLocalIncidencia());
    }

    public function test_codigo_que_nao_vale_em_nfse_consta_da_tabela_mas_nao_e_valido(): void
    {
        $props = (new FileIndicadorOperacaoRepository(self::TABELA))->findByCode('010104');

        $this->assertNotNull($props);
        $this->assertFalse($props->isValidoParaNfse());
    }

    public function test_codigo_inexistente_retorna_null(): void
    {
        // O 100001 constava dos exemplos antigos da lib e a calculadora da SEFIN o recusou (E1000).
        $this->assertNull((new FileIndicadorOperacaoRepository(self::TABELA))->findByCode('100001'));
    }

    public function test_arquivo_ausente_resulta_em_tabela_vazia(): void
    {
        $repo = new FileIndicadorOperacaoRepository(__DIR__ . '/nao-existe.json');

        $this->assertNull($repo->findByCode('100301'));
        $this->assertSame([], $repo->findValidosParaNfse());
    }
}
