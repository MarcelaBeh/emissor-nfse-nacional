<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Domain\Enum;

use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoCobrancaCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoDescontoCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoDetalheCobrancaCondominio;
use PHPUnit\Framework\TestCase;

/**
 * Os enums do grupo de condomínios (NT 009 v1.01, item 2.15) devem espelhar o XSD: os domínios dos tipos simples e a
 * correlação entre tpCobranca e tpDetCobranca, descrita na documentação do elemento tpDetCobranca.
 */
final class CondominioEnumsConformidadeXsdTest extends TestCase
{
    private const XSD_SIMPLES = __DIR__ . '/../../../../storage/schemes/tiposSimples_v1.02.xsd';
    private const XSD_COMPLEXOS = __DIR__ . '/../../../../storage/schemes/tiposComplexos_v1.02.xsd';

    /** @return list<string> */
    private function enumeracoes(string $tipoSimples): array
    {
        $dom = new \DOMDocument();
        $dom->load(self::XSD_SIMPLES);
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('xs', 'http://www.w3.org/2001/XMLSchema');

        $valores = [];
        foreach ($xpath->query("//xs:simpleType[@name='{$tipoSimples}']//xs:enumeration/@value") ?: [] as $attr) {
            $valores[] = $attr->nodeValue;
        }

        return $valores;
    }

    public function test_tipo_de_cobranca_espelha_o_xsd(): void
    {
        $this->assertSame($this->enumeracoes('TSRTCTpCobranca'), TipoCobrancaCondominio::valores());
    }

    public function test_tipo_de_detalhamento_espelha_o_xsd(): void
    {
        $this->assertSame($this->enumeracoes('TSRTCTpDetCobranca'), TipoDetalheCobrancaCondominio::valores());
    }

    public function test_tipo_de_desconto_espelha_o_xsd(): void
    {
        $this->assertSame($this->enumeracoes('TSRTCTpDesconto'), TipoDescontoCondominio::valores());
    }

    public function test_correlacao_entre_cobranca_e_detalhamento_espelha_o_xsd(): void
    {
        $dom = new \DOMDocument();
        $dom->load(self::XSD_COMPLEXOS);
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('xs', 'http://www.w3.org/2001/XMLSchema');

        $doc = $xpath->query(
            "//xs:complexType[@name='TCRTCDetCobrancaCondominio']//xs:element[@name='tpDetCobranca']//xs:documentation"
        )?->item(0)?->textContent ?? '';
        $this->assertNotSame('', $doc);

        // "Se tpCobranca = 01 então tpDetCobranca = (001, 002, ... ou 999);"
        $this->assertSame(
            5,
            preg_match_all('/Se tpCobranca = (\d{2}) então tpDetCobranca = \(([^)]*)\)/u', $doc, $linhas, PREG_SET_ORDER)
        );

        foreach ($linhas as [, $tpCobranca, $lista]) {
            $esperado = preg_split('/\s*(?:,|ou)\s*/', trim($lista)) ?: [];
            $this->assertSame(
                $esperado,
                TipoCobrancaCondominio::from($tpCobranca)->detalhamentosAdmitidos(),
                "Correlação do tpCobranca {$tpCobranca} difere do XSD"
            );
        }

        // "Se tpCobranca = 99 então tpDetCobranca pode ter qualquer valor"
        $this->assertStringContainsString('Se tpCobranca = 99 então tpDetCobranca pode ter qualquer valor', $doc);
        $this->assertNull(TipoCobrancaCondominio::OUTRA_COBRANCA->detalhamentosAdmitidos());
    }

    public function test_detalhamentos_admitidos_existem_no_dominio(): void
    {
        foreach (TipoCobrancaCondominio::cases() as $tipo) {
            foreach ($tipo->detalhamentosAdmitidos() ?? [] as $codigo) {
                $this->assertNotNull(TipoDetalheCobrancaCondominio::tryFrom($codigo), "{$codigo} fora do domínio");
            }
        }
    }

    public function test_todos_os_tipos_tem_descricao(): void
    {
        foreach (TipoDetalheCobrancaCondominio::cases() as $tipo) {
            $this->assertNotSame('', $tipo->descricao());
        }
        foreach (TipoCobrancaCondominio::cases() as $tipo) {
            $this->assertNotSame('', $tipo->descricao());
        }
        foreach (TipoDescontoCondominio::cases() as $tipo) {
            $this->assertNotSame('', $tipo->descricao());
        }
    }
}
