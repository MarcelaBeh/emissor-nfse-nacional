<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Integration;

use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Dps;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Endereco;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsCobrancaCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsDescontoCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsDetCobrancaCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsImovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsInfo;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsUnidadeImobiliaria;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Prestador;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Servico;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Tomador;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\IndicadorDestinacao;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeTributario;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAmbiente;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoCobrancaCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoDescontoCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoDetalheCobrancaCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoEmitente;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Cep;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Cnpj;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoCIB;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoClassificacaoTributaria;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoIndicadorOperacao;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoMunicipio;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoSituacaoTributaria;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Money;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Builder\DpsXmlBuilder;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Validator\XsdValidator;
use PHPUnit\Framework\TestCase;

/**
 * XML do grupo IBSCBS/condominios (NT 009 v1.01, item 2.15): estrutura, ordem dos elementos e validade contra o XSD.
 */
final class CondominiosXmlTest extends TestCase
{
    private function condominio(): IbsCbsCondominio
    {
        return new IbsCbsCondominio(
            dVencOrig: new \DateTimeImmutable('2026-12-10'),
            cobrancas: [
                new IbsCbsCobrancaCondominio(
                    tpCobranca: TipoCobrancaCondominio::CONDOMINIO_ORDINARIO,
                    vCobranca: '200.00',
                    detalhes: [
                        new IbsCbsDetCobrancaCondominio(TipoDetalheCobrancaCondominio::COND_COMUM_CRD, '120.00'),
                        new IbsCbsDetCobrancaCondominio(TipoDetalheCobrancaCondominio::OUTRO, '80.00', 'Rateio extraordinário'),
                    ],
                ),
                new IbsCbsCobrancaCondominio(TipoCobrancaCondominio::OUTRA_COBRANCA, '100.00', 'Taxa de mudança'),
            ],
            descontos: [
                new IbsCbsDescontoCondominio(TipoDescontoCondominio::INCONDICIONADO, '10.00', 'Desconto por pontualidade'),
                new IbsCbsDescontoCondominio(TipoDescontoCondominio::CONDICIONADO, '5.00', 'Desconto por pagamento antecipado'),
            ],
        );
    }

    private function dps(?IbsCbsCondominio $condominio): Dps
    {
        $endereco = new Endereco(
            logradouro: 'Rua Teste',
            numero: '123',
            complemento: null,
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );

        $dps = new Dps(
            tipoAmbiente: TipoAmbiente::HOMOLOGACAO,
            dataEmissao: new \DateTimeImmutable('2026-06-15T10:00:00'),
            versaoAplicacao: '1.0.0',
            serie: 1,
            numero: 123,
            dataCompetencia: new \DateTimeImmutable('2026-06-01'),
            tipoEmissao: TipoEmitente::PRESTADOR,
            codigoMunicipioEmissor: new CodigoMunicipio('3550308'),
            indDest: IndicadorDestinacao::TOMADOR,
            prestador: new Prestador(
                documento: new Cnpj('11444777000161'),
                inscricaoMunicipal: '123456',
                razaoSocial: 'Condomínio Teste',
                telefone: null,
                email: null,
                endereco: $endereco,
                regimeTributario: RegimeTributario::REGIME_NORMAL,
            ),
            tomador: new Tomador(
                documento: new Cnpj('33444555000181'),
                razaoSocial: 'Condômino Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
            ),
            servico: new Servico(
                discriminacao: 'Taxas condominiais',
                codigoTributacao: '990501',
                localPrestacao: new CodigoMunicipio('3550308'),
                valorServicos: new Money(300.00),
                descontoIncondicionado: new Money(10.00),
                descontoCondicionado: new Money(5.00),
                aliquotaIss: 5.0,
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                codigoNbs: '123456789',
            ),
            ibscbs: new IbsCbsInfo(
                cst: new CodigoSituacaoTributaria('000'),
                cClassTrib: new CodigoClassificacaoTributaria('000001'),
                cIndOp: new CodigoIndicadorOperacao('020101'),
                imovel: new IbsCbsImovel(
                    cMun: new CodigoMunicipio('3550308'),
                    unidades: [new IbsCbsUnidadeImobiliaria(cCIB: new CodigoCIB('AB12CD34'))],
                ),
                condominios: $condominio,
            ),
        );
        $dps->gerarIdDps();

        return $dps;
    }

    public function test_xml_do_condominio_valida_no_xsd(): void
    {
        $xml = (new DpsXmlBuilder())->build($this->dps($this->condominio()));

        (new XsdValidator())->validate($xml, 'DPS');
        $this->addToAssertionCount(1);
    }

    public function test_xml_do_condominio_segue_a_ordem_do_xsd(): void
    {
        $xml = (new DpsXmlBuilder())->build($this->dps($this->condominio()));

        self::assertSame(1, preg_match('#<condominios>.*?</condominios>#s', $xml, $m));
        self::assertSame(
            '<condominios><dVencOrig>2026-12-10</dVencOrig>'
            . '<gCobranca><tpCobranca>01</tpCobranca><vCobranca>200.00</vCobranca>'
            . '<gDetCobranca><tpDetCobranca>001</tpDetCobranca><vDetCobranca>120.00</vDetCobranca></gDetCobranca>'
            . '<gDetCobranca><tpDetCobranca>999</tpDetCobranca><xTpDetCobranca>Rateio extraordinário</xTpDetCobranca><vDetCobranca>80.00</vDetCobranca></gDetCobranca>'
            . '</gCobranca>'
            . '<gCobranca><tpCobranca>99</tpCobranca><xTpCobranca>Taxa de mudança</xTpCobranca><vCobranca>100.00</vCobranca></gCobranca>'
            . '<gDesconto><tpDesconto>1</tpDesconto><vDesconto>10.00</vDesconto><xTpDesconto>Desconto por pontualidade</xTpDesconto></gDesconto>'
            . '<gDesconto><tpDesconto>2</tpDesconto><vDesconto>5.00</vDesconto><xTpDesconto>Desconto por pagamento antecipado</xTpDesconto></gDesconto>'
            . '</condominios>',
            $m[0]
        );
    }

    public function test_condominios_ficam_depois_do_imovel_e_antes_de_valores(): void
    {
        $xml = (new DpsXmlBuilder())->build($this->dps($this->condominio()));

        $posImovel = strpos($xml, '<imovel>');
        $posCondominios = strpos($xml, '<condominios>');
        $posValores = strpos($xml, '</condominios><valores>');

        self::assertNotFalse($posImovel);
        self::assertNotFalse($posCondominios);
        self::assertNotFalse($posValores);
        self::assertLessThan($posCondominios, $posImovel);
    }

    public function test_sem_o_grupo_o_xml_nao_tem_condominios(): void
    {
        $xml = (new DpsXmlBuilder())->build($this->dps(null));

        self::assertStringNotContainsString('<condominios>', $xml);
    }

    public function test_entidade_limita_cobrancas_e_descontos(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new IbsCbsCondominio(
            dVencOrig: new \DateTimeImmutable('2026-12-10'),
            cobrancas: [],
        );
    }

    public function test_entidade_recusa_mais_de_10_descontos(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('gDesconto aceita no máximo 10');

        new IbsCbsCondominio(
            dVencOrig: new \DateTimeImmutable('2026-12-10'),
            cobrancas: [new IbsCbsCobrancaCondominio(TipoCobrancaCondominio::OUTRA_COBRANCA, '1.00', 'Outra')],
            descontos: array_fill(0, 11, new IbsCbsDescontoCondominio(TipoDescontoCondominio::INCONDICIONADO, '1.00', 'Desconto')),
        );
    }
}
