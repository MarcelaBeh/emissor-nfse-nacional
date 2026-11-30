<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Infrastructure\Repository;

use MarcelaBeh\EmissorNfseNacional\Infrastructure\Repository\FileCstClassTribRepository;
use PHPUnit\Framework\TestCase;

/**
 * Garante que a tabela oficial CST x cClassTrib (storage/cClassTrib.json) existe, é carregável
 * pelo caminho que a ServiceFactory usa, e contém dados. Sem isso, a validação de regras de
 * negócio do IBS/CBS (cClassTrib válido, diferimento, gTribRegular) fica inativa silenciosamente.
 */
final class CClassTribTabelaIntegridadeTest extends TestCase
{
    private const TABELA = __DIR__ . '/../../../../storage/cClassTrib.json';

    public function test_tabela_existe(): void
    {
        $this->assertFileExists(self::TABELA, 'A tabela cClassTrib.json deve existir para a validação do IBS/CBS funcionar');
    }

    public function test_tabela_carrega_e_tem_dados(): void
    {
        $repo = new FileCstClassTribRepository(self::TABELA);

        // Código tributado integralmente, presente na tabela oficial.
        $props = $repo->findByCode('000001');

        $this->assertNotNull($props, 'cClassTrib 000001 deve estar na tabela oficial');
        $this->assertTrue($props->isValidoParaNfse());
    }

    public function test_tabela_segue_o_it_2025_002_v171(): void
    {
        $repo = new FileCstClassTribRepository(self::TABELA);

        // Classes criadas na v1.70 para serviços de autônomo, válidas em NFS-e.
        foreach (['000006', '200055', '200056'] as $codigo) {
            $this->assertTrue($repo->findByCode($codigo)?->isValidoParaNfse(), "{$codigo} deve ser válido para NFS-e");
        }

        // Desativadas para NFS-e na v1.70 (indNFSe passou a 0), mas ainda constam da tabela.
        foreach (['410028', '410034'] as $codigo) {
            $props = $repo->findByCode($codigo);
            $this->assertNotNull($props, "{$codigo} deve constar da tabela");
            $this->assertFalse($props->isValidoParaNfse(), "{$codigo} não é mais válido para NFS-e");
        }

        // Exportação: CST 410, sem grupo de tributação.
        $this->assertTrue($repo->findByCode('410004')?->isValidoParaNfse());
    }

    public function test_codigo_inexistente_retorna_null(): void
    {
        $repo = new FileCstClassTribRepository(self::TABELA);

        $this->assertNull($repo->findByCode('999999'));
    }
}
