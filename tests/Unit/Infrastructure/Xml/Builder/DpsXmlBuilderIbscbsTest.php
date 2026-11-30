<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Infrastructure\Xml\Builder;

use MarcelaBeh\EmissorNfseNacional\Domain\Entity\AtvEvento;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\BeneficioMunicipal;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\ComExterior;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\DocAjusteBC;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Dps;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Endereco;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\ExigSusp;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsAjusteBCLocImoveis;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsBemMovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsDest;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsDiferimento;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsEnderecoImovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsEnderecoObra;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsImovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsInfo;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsLocacaoImovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsTribRegular;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsUnidadeImobiliaria;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\InfoCompl;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Intermediario;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Obra;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Prestador;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Servico;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Substituicao;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Tomador;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\TribFederal;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\IndicadorDestinacao;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\IndicadorFinal;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\MotivoEmissaoTI;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeTributario;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAjusteBC;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAjusteBCLocImoveis;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAmbiente;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoEmitente;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoEnteGovernamental;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoOperacao;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Cep;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\ChaveAcesso;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Cnpj;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoCIB;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoClassificacaoTributaria;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoCreditoPresumido;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoIndicadorOperacao;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoMunicipio;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoSituacaoTributaria;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Money;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Builder\DpsXmlBuilder;
use PHPUnit\Framework\TestCase;

final class DpsXmlBuilderIbscbsTest extends TestCase
{
    private DpsXmlBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new DpsXmlBuilder();
    }

    public function test_build_ibscbs_xml_contains_all_required_fields(): void
    {
        $ibscbs = $this->createIbscbs();
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'IBSCBS');
        $this->assertXmlContains($xml, 'finNFSe');
        $this->assertXmlContains($xml, 'cIndOp');
        $this->assertXmlContains($xml, 'indDest');
        $this->assertXmlContains($xml, 'CST');
        $this->assertXmlContains($xml, 'cClassTrib');
    }

    public function test_build_ibscbs_xml_without_ibscbs_does_not_contain_ibscbs(): void
    {
        $dps = $this->createDpsWithoutIbscbs();
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertStringNotContainsString('IBSCBS', $xml);
    }

    public function test_build_ibscbs_xml_with_dest(): void
    {
        $endereco = new Endereco(
            logradouro: 'Rua do Destinatário',
            numero: '456',
            complemento: null,
            bairro: 'Jardim',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );
        $dest = new IbsCbsDest(
            cnpj: new Cnpj('11444777000161'),
            xNome: 'Destinatário Teste',
            endereco: $endereco,
            fone: '11999999999',
            email: 'dest@teste.com',
        );
        $ibscbs = $this->createIbscbs();
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs, indDest: IndicadorDestinacao::TERCEIRO, dest: $dest);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'dest');
        $this->assertXmlContains($xml, 'Destinatário Teste');
        $this->assertXmlContains($xml, '11444777000161');
        $this->assertXmlContains($xml, '11999999999');
        $this->assertXmlContains($xml, 'dest@teste.com');
    }

    public function test_build_ibscbs_xml_with_trib_regular(): void
    {
        $tribRegular = new IbsCbsTribRegular(
            cstReg: new CodigoSituacaoTributaria('200'),
            cClassTribReg: new CodigoClassificacaoTributaria('200456'),
        );
        $ibscbs = $this->createIbscbs(tribRegular: $tribRegular);
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'gTribRegular');
        $this->assertXmlContains($xml, 'CSTReg');
        $this->assertXmlContains($xml, 'cClassTribReg');
        $this->assertXmlContains($xml, '200');
        $this->assertXmlContains($xml, '200456');
    }

    public function test_build_ibscbs_xml_with_diferimento(): void
    {
        $diferimento = new IbsCbsDiferimento(
            pDifUF: 10.5,
            pDifMun: 5.2,
            pDifCBS: 8.7,
        );
        $ibscbs = $this->createIbscbs(diferimento: $diferimento);
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'gDif');
        $this->assertXmlContains($xml, 'pDifUF');
        $this->assertXmlContains($xml, 'pDifMun');
        $this->assertXmlContains($xml, 'pDifCBS');
    }

    public function test_build_ibscbs_xml_with_indfinal(): void
    {
        $ibscbs = $this->createIbscbs(indFinal: IndicadorFinal::SIM);
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'indFinal');
    }

    public function test_build_ibscbs_xml_without_indfinal_omits_tag(): void
    {
        $ibscbs = $this->createIbscbs(indFinal: null);
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertStringNotContainsString('indFinal', $xml);
    }

    public function test_build_ibscbs_xml_with_tp_oper(): void
    {
        $ibscbs = $this->createIbscbs(tpOper: TipoOperacao::FORNECIMENTO_POSTERIOR);
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'tpOper');
    }

    public function test_build_ibscbs_xml_with_tp_ente_gov(): void
    {
        $ibscbs = $this->createIbscbs(tpEnteGov: TipoEnteGovernamental::MUNICIPIO);
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'tpEnteGov');
    }

    public function test_build_ibscbs_xml_with_g_ref_nfse(): void
    {
        $refs = [
            new ChaveAcesso('12345678901234567890123456789012345678901234567890'),
            new ChaveAcesso('22345678901234567890123456789012345678901234567890'),
        ];
        $ibscbs = $this->createIbscbs(
            tpOper: TipoOperacao::RECEBIMENTO_FORNECIMENTO_REALIZADO,
            refNFSeList: $refs,
        );
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'gRefNFSe');
        $this->assertXmlContains($xml, 'refNFSe');
        $this->assertXmlContains($xml, '12345678901234567890123456789012345678901234567890');
        $this->assertXmlContains($xml, '22345678901234567890123456789012345678901234567890');
    }

    public function test_build_ibscbs_xml_with_ccredpres(): void
    {
        $ibscbs = $this->createIbscbs(
            cCredPres: new CodigoCreditoPresumido('01'),
        );
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'cCredPres');
        $this->assertXmlContains($xml, '01');
    }

    public function test_build_ibscbs_xml_with_all_optional_fields(): void
    {
        $endereco = new Endereco(
            logradouro: 'Rua Completa',
            numero: '789',
            complemento: 'Sala 10',
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );
        $dest = new IbsCbsDest(
            cnpj: new Cnpj('11444777000161'),
            xNome: 'Destinatário Completo',
            endereco: $endereco,
            fone: '11988888888',
            email: 'completo@teste.com',
        );
        $tribRegular = new IbsCbsTribRegular(
            cstReg: new CodigoSituacaoTributaria('300'),
            cClassTribReg: new CodigoClassificacaoTributaria('300789'),
        );
        $diferimento = new IbsCbsDiferimento(
            pDifUF: 10.0,
            pDifMun: 5.0,
            pDifCBS: 8.0,
        );
        $ibscbs = new IbsCbsInfo(
            cIndOp: new CodigoIndicadorOperacao('100001'),
            cst: new CodigoSituacaoTributaria('100'),
            cClassTrib: new CodigoClassificacaoTributaria('100123'),
            indFinal: IndicadorFinal::SIM,
            tpOper: TipoOperacao::FORNECIMENTO_POSTERIOR,
            tpEnteGov: TipoEnteGovernamental::MUNICIPIO,
            cCredPres: new CodigoCreditoPresumido('01'),
            tribRegular: $tribRegular,
            diferimento: $diferimento,
        );
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs, indDest: IndicadorDestinacao::TERCEIRO, dest: $dest);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'IBSCBS');
        $this->assertXmlContains($xml, 'finNFSe');
        $this->assertXmlContains($xml, 'indFinal');
        $this->assertXmlContains($xml, 'cIndOp');
        $this->assertXmlContains($xml, 'tpOper');
        $this->assertXmlContains($xml, 'tpEnteGov');
        $this->assertXmlContains($xml, 'indDest');
        $this->assertXmlContains($xml, 'dest');
        $this->assertXmlContains($xml, 'CST');
        $this->assertXmlContains($xml, 'cClassTrib');
        $this->assertXmlContains($xml, 'cCredPres');
        $this->assertXmlContains($xml, 'gTribRegular');
        $this->assertXmlContains($xml, 'gDif');
        $this->assertXmlContains($xml, 'pDifUF');
        $this->assertXmlContains($xml, 'pDifMun');
        $this->assertXmlContains($xml, 'pDifCBS');
    }

    public function test_build_ibscbs_xml_validates_against_xsd_structure(): void
    {
        $ibscbs = $this->createIbscbs();
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $dom = new \DOMDocument();
        $dom->loadXML($xml);

        $ibscbsNodes = $dom->getElementsByTagName('IBSCBS');
        $this->assertSame(1, $ibscbsNodes->length);

        $ibscbsEl = $ibscbsNodes->item(0);
        $this->assertNotNull($ibscbsEl);

        $children = [];
        foreach ($ibscbsEl->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $children[] = $child->localName;
            }
        }

        // finNFSe, indDest e dest ficam em infDPS; o IBSCBS comeca em cIndOp (indFinal e tpOper sao opcionais).
        $expectedOrder = ['cIndOp', 'valores'];
        $this->assertSame($expectedOrder, $children);
    }

    public function test_build_ibscbs_xml_with_imovel_cib(): void
    {
        $imovel = new IbsCbsImovel(
            cMun: new CodigoMunicipio('3550308'),
            unidades: [new IbsCbsUnidadeImobiliaria(inscImobFisc: '12345', cCIB: new CodigoCIB('12345678'))],
        );
        $xml = $this->buildComIbscbs($this->createIbscbs(imovel: $imovel));

        $this->assertXmlContains($xml, '<imovel><cMun>3550308</cMun><gUnidImob>');
        $this->assertXmlContains($xml, '<inscImobFisc>12345</inscImobFisc>');
        $this->assertXmlContains($xml, '<cCIB>12345678</cCIB>');
    }

    public function test_build_ibscbs_xml_with_imovel_endereco(): void
    {
        $endereco = new IbsCbsEnderecoImovel(
            cep: '01001001',
            xLgr: 'Rua do Imóvel',
            nro: '100',
            xCpl: 'Bloco B',
            xBairro: 'Centro',
        );
        $imovel = new IbsCbsImovel(
            cMun: new CodigoMunicipio('3550308'),
            unidades: [new IbsCbsUnidadeImobiliaria(endereco: $endereco)],
        );
        $xml = $this->buildComIbscbs($this->createIbscbs(imovel: $imovel));

        // TCEnderImovel: CEP, xLgr, nro, xCpl, xBairro (nesta ordem).
        $this->assertXmlContains($xml, '<end><CEP>01001001</CEP><xLgr>Rua do Imóvel</xLgr><nro>100</nro><xCpl>Bloco B</xCpl><xBairro>Centro</xBairro></end>');
    }

    public function test_build_ibscbs_xml_endereco_do_imovel_omite_complemento_e_bairro_ausentes(): void
    {
        $imovel = new IbsCbsImovel(
            cMun: new CodigoMunicipio('3550308'),
            unidades: [new IbsCbsUnidadeImobiliaria(endereco: new IbsCbsEnderecoImovel('01001001', 'Rua A', '10'))],
        );
        $xml = $this->buildComIbscbs($this->createIbscbs(imovel: $imovel));

        $this->assertXmlContains($xml, '<end><CEP>01001001</CEP><xLgr>Rua A</xLgr><nro>10</nro></end>');
    }

    public function test_build_ibscbs_xml_with_locacao_e_ajustes_de_locacao(): void
    {
        $imovel = new IbsCbsImovel(
            cMun: new CodigoMunicipio('3550308'),
            locacao: new IbsCbsLocacaoImovel(
                pCopropriedade: '50.00',
                vTotOper: '2000.00',
                vDescIncondTot: '100.00',
                vDescCondTot: '20.00',
                dVencOrig: new \DateTimeImmutable('2026-12-10'),
            ),
            unidades: [
                new IbsCbsUnidadeImobiliaria(
                    cCIB: new CodigoCIB('12345678'),
                    ajustes: [
                        new IbsCbsAjusteBCLocImoveis(TipoAjusteBCLocImoveis::CONDOMINIO_INCLUSO, '300.00'),
                        new IbsCbsAjusteBCLocImoveis(TipoAjusteBCLocImoveis::OUTRAS_PARCELAS, '50.00', 'Taxa de limpeza'),
                    ],
                ),
            ],
        );
        $xml = $this->buildComIbscbs($this->createIbscbs(imovel: $imovel));

        $this->assertXmlContains($xml, '<gLocacao><pCopropriedade>50.00</pCopropriedade><vTotOper>2000.00</vTotOper><vDescIncondTot>100.00</vDescIncondTot><vDescCondTot>20.00</vDescCondTot><dVencOrig>2026-12-10</dVencOrig></gLocacao>');
        $this->assertXmlContains($xml, '<gAjusteBCLocImoveis><tpAjusteBCLocImoveis>03</tpAjusteBCLocImoveis><vAjusteBCLocImoveis>300.00</vAjusteBCLocImoveis></gAjusteBCLocImoveis>');
        $this->assertXmlContains($xml, '<gAjusteBCLocImoveis><tpAjusteBCLocImoveis>99</tpAjusteBCLocImoveis><xTpAjusteBCLocImoveis>Taxa de limpeza</xTpAjusteBCLocImoveis><vAjusteBCLocImoveis>50.00</vAjusteBCLocImoveis></gAjusteBCLocImoveis>');
    }

    public function test_build_ibscbs_xml_with_bens_moveis(): void
    {
        $bens = [
            new IbsCbsBemMovel('84713012', 'Notebook', '2'),
            new IbsCbsBemMovel('87032100', 'Veículo', '1'),
        ];
        $xml = $this->buildComIbscbs($this->createIbscbs(bensMoveis: $bens));

        $this->assertXmlContains($xml, '<bensMoveis><cNCMBemMovel>84713012</cNCMBemMovel><xNCMBemMovel>Notebook</xNCMBemMovel><qtdNCMBemMovel>2</qtdNCMBemMovel></bensMoveis>');
        $this->assertSame(2, substr_count($xml, '<bensMoveis>'));
    }

    public function test_build_ibscbs_xml_with_imovel_in_correct_position(): void
    {
        $imovel = new IbsCbsImovel(
            cMun: new CodigoMunicipio('3550308'),
            unidades: [new IbsCbsUnidadeImobiliaria(cCIB: new CodigoCIB('12345678'))],
        );
        $ibscbs = $this->createIbscbs(
            imovel: $imovel,
            bensMoveis: [new IbsCbsBemMovel('84713012', 'Notebook', '1')],
        );
        $xml = $this->buildComIbscbs($ibscbs);

        $dom = new \DOMDocument();
        $dom->loadXML($xml);
        $ibscbsEl = $dom->getElementsByTagName('IBSCBS')->item(0);

        $children = [];
        foreach ($ibscbsEl->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $children[] = $child->localName;
            }
        }

        // TCRTCInfoIBSCBS: ... tpEnteGov, imovel, bensMoveis, condominios, valores.
        $this->assertSame(['cIndOp', 'imovel', 'bensMoveis', 'valores'], $children);
    }

    public function test_ind_dest_e_dest_ficam_em_infdps_entre_toma_e_interm(): void
    {
        // NT 009, item 2.11: indDest e dest logo apos toma; TCInfDPS: ... toma, indDest, dest, interm, serv.
        $endereco = new Endereco(
            logradouro: 'Rua Intermediario',
            numero: '456',
            complemento: null,
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );
        $dps = $this->createDpsWithIbscbs(
            ibscbs: $this->createIbscbs(),
            intermediario: new Intermediario(
                documento: new Cnpj('11444777000161'),
                razaoSocial: 'Intermediario Ltda',
                inscricaoMunicipal: '78901',
                telefone: null,
                email: null,
                endereco: $endereco,
            ),
            indDest: IndicadorDestinacao::TERCEIRO,
            dest: new IbsCbsDest(cnpj: new Cnpj('11444777000161'), xNome: 'Destinatario Ltda'),
        );
        $dps->gerarIdDps();

        $dom = new \DOMDocument();
        $dom->loadXML($this->builder->build($dps));
        $infDps = $dom->getElementsByTagName('infDPS')->item(0);
        $this->assertNotNull($infDps);

        $filhos = [];
        foreach ($infDps->childNodes as $filho) {
            if ($filho instanceof \DOMElement) {
                $filhos[] = $filho->localName;
            }
        }

        $posicao = array_flip($filhos);
        $this->assertSame($posicao['toma'] + 1, $posicao['indDest']);
        $this->assertSame($posicao['indDest'] + 1, $posicao['dest']);
        $this->assertSame($posicao['dest'] + 1, $posicao['interm']);
        $this->assertSame($posicao['interm'] + 1, $posicao['serv']);
    }

    public function test_ind_dest_zero_sai_em_infdps_sem_grupo_dest(): void
    {
        $dps = $this->createDpsWithoutIbscbs();
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertStringContainsString('<indDest>0</indDest>', $xml);
        $this->assertStringNotContainsString('<dest>', $xml);
    }

    public function test_build_ibscbs_xml_with_documentos_de_ajuste_de_ibscbs(): void
    {
        $doc = new DocAjusteBC(
            tpAjusteBC: TipoAjusteBC::REPASSE_INTERMEDIACAO_IMOVEIS,
            vTotDoc: '1500.00',
            vAjusteAplic: '1200.00',
            tipoDocumento: DocAjusteBC::DOC_DFE_NACIONAL,
            dtEmiDoc: new \DateTimeImmutable('2026-01-15'),
            dtCompDoc: new \DateTimeImmutable('2026-01-10'),
            tipoChaveDFe: '1',
            chaveDFe: '35503082211444777000161123456789012345678901234567',
        );
        $servico = $this->createServicoComAjuste(docs: [$doc]);
        $xml = $this->buildComIbscbs($this->createIbscbs(), $servico);

        // Os documentos de reembolso/repasse agora ficam em valores/vAjusteBC (grupo unificado).
        $this->assertStringNotContainsString('gReeRepRes', $xml);
        $this->assertXmlContains($xml, '<vAjusteBC><documentos><docAjusteBC><tpAjusteBC>101</tpAjusteBC><vTotDoc>1500.00</vTotDoc><vAjusteAplic>1200.00</vAjusteAplic><dtEmiDoc>2026-01-15</dtEmiDoc><dtCompDoc>2026-01-10</dtCompDoc><dFeNacional><tipoChaveDFe>1</tipoChaveDFe><chaveDFe>35503082211444777000161123456789012345678901234567</chaveDFe></dFeNacional></docAjusteBC></documentos></vAjusteBC>');
    }

    public function test_build_xml_with_obra(): void
    {
        $obra = new Obra(
            cObra: 'CNO123456789',
            inscImobFisc: '99999',
        );
        $endereco = new Endereco(
            logradouro: 'Rua Teste',
            numero: '123',
            complemento: null,
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );
        $servico = new Servico(
            discriminacao: 'Serviço de obra',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(5000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            obra: $obra,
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
                razaoSocial: 'Prestador Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
                regimeTributario: RegimeTributario::SIMPLES_NACIONAL,
            ),
            tomador: new Tomador(
                documento: new Cnpj('33444555000181'),
                razaoSocial: 'Tomador Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
            ),
            servico: $servico,
        );
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'obra');
        $this->assertXmlContains($xml, 'cObra');
        $this->assertXmlContains($xml, 'CNO123456789');
        $this->assertXmlContains($xml, 'inscImobFisc');
        $this->assertXmlContains($xml, '99999');
    }

    public function test_build_xml_with_obra_endereco(): void
    {
        $endObra = new IbsCbsEnderecoObra(
            cep: '01001001',
            endExt: null,
            xLgr: 'Rua da Obra',
            nro: '500',
            xBairro: 'Industrial',
            xCpl: 'Galpão 2',
        );
        $obra = new Obra(endereco: $endObra);
        $endereco = new Endereco(
            logradouro: 'Rua Teste',
            numero: '123',
            complemento: null,
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );
        $servico = new Servico(
            discriminacao: 'Serviço de obra',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(5000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            obra: $obra,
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
                razaoSocial: 'Prestador Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
                regimeTributario: RegimeTributario::SIMPLES_NACIONAL,
            ),
            tomador: new Tomador(
                documento: new Cnpj('33444555000181'),
                razaoSocial: 'Tomador Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
            ),
            servico: $servico,
        );
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'obra');
        $this->assertXmlContains($xml, 'end');
        $this->assertXmlContains($xml, 'Rua da Obra');
        $this->assertXmlContains($xml, '500');
        $this->assertXmlContains($xml, 'Galpão 2');
        $this->assertXmlContains($xml, 'Industrial');
    }

    // --- Novos campos Servico/valores builder tests ---

    public function test_build_xml_with_codigo_pais_prestacao(): void
    {
        $servico = new Servico(
            discriminacao: 'Serviço no exterior',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            codigoPaisPrestacao: 'US',
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'cPaisPrestacao');
        $this->assertXmlContains($xml, 'US');
    }

    public function test_build_xml_with_codigo_tributacao_municipal(): void
    {
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            codigoTributacaoMunicipal: '123',
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'cTribMun');
        $this->assertXmlContains($xml, '123');
    }

    public function test_build_xml_with_codigo_interno_contribuinte(): void
    {
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            codigoInternoContribuinte: 'INT001',
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'cIntContrib');
        $this->assertXmlContains($xml, 'INT001');
    }

    public function test_build_xml_with_valor_recebido(): void
    {
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            valorRecebido: 800.00,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'vReceb');
        $this->assertXmlContains($xml, '800.00');
    }

    public function test_build_xml_with_com_exterior(): void
    {
        $comExterior = new ComExterior(
            modoPrestacao: 1,
            vinculoPrestador: 2,
            codigoMoeda: '840',
            mecanismoApoioPrestador: '01',
            mecanismoApoioTomador: '01',
            movimentacaoTemporaria: '0',
            enviarMDIC: '0',
            numeroFatura: '2026000123',
            valorFatura: 5000.00,
            numeroDeclaracaoUnicaImportacao: '261234567890123',
            numeroDeclaracaoUnicaExportacao: '26BR0001234567',
            numeroContratoCambio: '9988776655',
        );
        $servico = new Servico(
            discriminacao: 'Comércio exterior',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(25000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            comExterior: $comExterior,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'comExt');
        $this->assertXmlContains($xml, 'mdPrestacao');
        $this->assertXmlContains($xml, 'vincPrest');
        $this->assertXmlContains($xml, 'tpMoeda');
        $this->assertXmlContains($xml, '840');
        // TCComExterior na ordem do XSD (NT 009, item 2.12); vServMoeda, nDI e nRE saíram do leiaute.
        $this->assertXmlContains($xml, '<tpMoeda>840</tpMoeda><nFatura>2026000123</nFatura><vFatura>5000.00</vFatura><mecAFComexP>');
        $this->assertXmlContains($xml, '<movTempBens>0</movTempBens><nDUIMP>261234567890123</nDUIMP><nDUE>26BR0001234567</nDUE><mdic>0</mdic><nContCambio>9988776655</nContCambio>');
        $this->assertXmlNotContains($xml, 'vServMoeda');
        $this->assertXmlNotContains($xml, '<nDI>');
        $this->assertXmlNotContains($xml, '<nRE>');
    }

    public function test_build_xml_with_atv_evento(): void
    {
        $atvEvento = new AtvEvento(
            descricao: 'Feira Tecnológica',
            dataInicio: new \DateTimeImmutable('2026-06-01'),
            dataFim: new \DateTimeImmutable('2026-06-10'),
            identificacaoEvento: 'EVT-001',
        );
        $servico = new Servico(
            discriminacao: 'Evento',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(5000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            atvEvento: $atvEvento,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'atvEvento');
        $this->assertXmlContains($xml, 'Feira Tecnológica');
        $this->assertXmlContains($xml, '2026-06-01');
        $this->assertXmlContains($xml, '2026-06-10');
        $this->assertXmlContains($xml, 'EVT-001');
    }

    public function test_build_xml_with_info_compl(): void
    {
        $infoCompl = new InfoCompl(
            idDocTecnico: 'CONTR-001',
            docReferencia: 'PROP-001',
            numeroPedido: 'PED-001',
            itensPedido: ['Item 1', 'Item 2'],
            infoComplementar: 'Observações complementares',
        );
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            infoCompl: $infoCompl,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'infoCompl');
        $this->assertXmlContains($xml, 'idDocTec');
        $this->assertXmlContains($xml, 'CONTR-001');
        $this->assertXmlContains($xml, 'docRef');
        $this->assertXmlContains($xml, 'xPed');
        $this->assertXmlContains($xml, 'PED-001');
        $this->assertXmlContains($xml, 'gItemPed');
        $this->assertXmlContains($xml, 'xInfComp');
        $this->assertXmlContains($xml, 'Observações complementares');
    }

    public function test_build_xml_with_documentos_ajuste_bc(): void
    {
        $doc = new DocAjusteBC(
            tpAjusteBC: TipoAjusteBC::MATERIAIS,
            vTotDoc: '3000.00',
            vAjusteAplic: '3000.00',
            tipoDocumento: DocAjusteBC::DOC_OUTRO,
            dtEmiDoc: new \DateTimeImmutable('2026-05-15'),
            nDoc: 'REC-001',
            xDoc: 'Recibo de materiais',
        );
        $xml = $this->buildComIbscbs($this->createIbscbs(), $this->createServicoComAjuste(docs: [$doc]));

        $this->assertStringNotContainsString('vDedRed', $xml);
        $this->assertXmlContains($xml, '<vAjusteBC><documentos><docAjusteBC><tpAjusteBC>2</tpAjusteBC><vTotDoc>3000.00</vTotDoc><vAjusteAplic>3000.00</vAjusteAplic><dtEmiDoc>2026-05-15</dtEmiDoc><docOutro><nDoc>REC-001</nDoc><xDoc>Recibo de materiais</xDoc></docOutro></docAjusteBC></documentos></vAjusteBC>');
    }

    public function test_build_xml_with_ajuste_percentual_e_documentos(): void
    {
        $doc = new DocAjusteBC(
            tpAjusteBC: TipoAjusteBC::OUTROS_REEMBOLSOS,
            vTotDoc: '500.00',
            vAjusteAplic: '500.00',
            tipoDocumento: DocAjusteBC::DOC_FISCAL_OUTRO,
            xTpAjusteBC: 'Reembolso de despesas diversas',
            cMunDocFiscal: '3550308',
            nDocFiscal: '123',
            xDocFiscal: 'NFS municipal',
        );
        $xml = $this->buildComIbscbs($this->createIbscbs(), $this->createServicoComAjuste(docs: [$doc], pct: 10.0));

        // choice (pAjusteBCISSQN) vem antes de documentos; xTpAjusteBC logo após tpAjusteBC.
        $this->assertXmlContains($xml, '<vAjusteBC><pAjusteBCISSQN>10.00</pAjusteBCISSQN><documentos>');
        $this->assertXmlContains($xml, '<tpAjusteBC>199</tpAjusteBC><xTpAjusteBC>Reembolso de despesas diversas</xTpAjusteBC>');
        $this->assertXmlContains($xml, '<docFiscalOutro><cMunDocFiscal>3550308</cMunDocFiscal><nDocFiscal>123</nDocFiscal><xDocFiscal>NFS municipal</xDocFiscal></docFiscalOutro>');
    }

    public function test_build_xml_with_ajuste_por_valor_padrao(): void
    {
        $xml = $this->buildComIbscbs($this->createIbscbs(), $this->createServicoComAjuste(valor: 250.0));

        $this->assertXmlContains($xml, '<vAjusteBC><vAjusteBCISSQN>250.00</vAjusteBCISSQN></vAjusteBC>');
    }

    public function test_build_xml_sem_ajuste_nao_emite_vajustebc(): void
    {
        $xml = $this->buildComIbscbs($this->createIbscbs());

        $this->assertStringNotContainsString('vAjusteBC', $xml);
    }

    // ===== NT 009: posições e estrutura novas =====

    public function test_fin_nfse_e_emitida_em_infdps_mesmo_sem_ibscbs(): void
    {
        $dps = $this->createDpsWithoutIbscbs();
        $dps->gerarIdDps();
        $xml = $this->builder->build($dps);

        $this->assertStringNotContainsString('IBSCBS', $xml);
        $this->assertXmlContains($xml, '<finNFSe>0</finNFSe>');
    }

    public function test_infdps_segue_a_ordem_do_xsd_com_fin_nfse_antes_de_clocemi(): void
    {
        $dps = $this->createDpsWithoutIbscbs();
        $dps->gerarIdDps();
        $xml = $this->builder->build($dps);

        $dom = new \DOMDocument();
        $dom->loadXML($xml);
        $infDps = $dom->getElementsByTagName('infDPS')->item(0);

        $filhos = [];
        foreach ($infDps->childNodes as $filho) {
            if ($filho instanceof \DOMElement) {
                $filhos[] = $filho->localName;
            }
        }

        $this->assertSame(
            ['tpAmb', 'dhEmi', 'verAplic', 'serie', 'nDPS', 'dCompet', 'tpEmit', 'finNFSe', 'cLocEmi', 'prest', 'toma', 'indDest', 'serv', 'valores'],
            $filhos
        );
    }

    public function test_xdescserv_e_o_ultimo_elemento_de_cserv(): void
    {
        $dps = $this->createDpsWithoutIbscbs();
        $dps->gerarIdDps();
        $xml = $this->builder->build($dps);

        $dom = new \DOMDocument();
        $dom->loadXML($xml);
        $cServ = $dom->getElementsByTagName('cServ')->item(0);

        $filhos = [];
        foreach ($cServ->childNodes as $filho) {
            if ($filho instanceof \DOMElement) {
                $filhos[] = $filho->localName;
            }
        }

        $this->assertSame('xDescServ', end($filhos));
        $this->assertSame('cTribNac', $filhos[0]);
    }

    public function test_vserv_e_emitido_bruto_e_nao_liquido_de_descontos(): void
    {
        // Antes saía vServ=900.00 junto com vDescIncond=100.00 (desconto aplicado em dobro).
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(100.00),
            descontoCondicionado: new Money(0),
            aliquotaIss: 2.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
        );
        $xml = $this->buildComIbscbs($this->createIbscbs(), $servico);

        $this->assertXmlContains($xml, '<vServ>1000.00</vServ>');
        $this->assertXmlContains($xml, '<vDescIncond>100.00</vDescIncond>');
    }

    private function servicoComDescontos(float $incondicionado, float $condicionado): Servico
    {
        return new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money($incondicionado),
            descontoCondicionado: new Money($condicionado),
            aliquotaIss: 2.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
        );
    }

    public function test_so_desconto_incondicionado_nao_emite_vdesccond_zerado(): void
    {
        // Confirmado em produção restrita: vDescCond=0.00 era rejeitado pela RN E0432 (deve ser maior que zero).
        $xml = $this->buildComIbscbs($this->createIbscbs(), $this->servicoComDescontos(100.00, 0.0));

        $this->assertXmlContains($xml, '<vDescCondIncond><vDescIncond>100.00</vDescIncond></vDescCondIncond>');
        $this->assertStringNotContainsString('<vDescCond>', $xml);
    }

    public function test_so_desconto_condicionado_nao_emite_vdescincond_zerado(): void
    {
        $xml = $this->buildComIbscbs($this->createIbscbs(), $this->servicoComDescontos(0.0, 20.00));

        $this->assertXmlContains($xml, '<vDescCondIncond><vDescCond>20.00</vDescCond></vDescCondIncond>');
        $this->assertStringNotContainsString('<vDescIncond>', $xml);
    }

    public function test_os_dois_descontos_positivos_sao_emitidos_na_ordem_do_xsd(): void
    {
        $xml = $this->buildComIbscbs($this->createIbscbs(), $this->servicoComDescontos(100.00, 20.00));

        $this->assertXmlContains($xml, '<vDescCondIncond><vDescIncond>100.00</vDescIncond><vDescCond>20.00</vDescCond></vDescCondIncond>');
    }

    public function test_sem_desconto_nao_emite_o_grupo(): void
    {
        $xml = $this->buildComIbscbs($this->createIbscbs(), $this->servicoComDescontos(0.0, 0.0));

        $this->assertStringNotContainsString('vDescCondIncond', $xml);
    }

    public function test_trib_emite_cst_e_cclasstrib_antes_do_grupo_gibscbs(): void
    {
        $xml = $this->buildComIbscbs($this->createIbscbs(cCredPres: new CodigoCreditoPresumido('01')));

        $this->assertXmlContains($xml, '<valores><trib><CST>100</CST><cClassTrib>100123</cClassTrib><gIBSCBS><cCredPres>01</cCredPres></gIBSCBS></trib></valores>');
    }

    public function test_gibscbs_vazio_e_emitido_quando_ha_tributacao_sem_detalhes(): void
    {
        // ind_gIBSCBS = 1 sem cCredPres/gTribRegular/gDif: o grupo é obrigatório (NT 009, item 2.16), ainda que vazio.
        $xml = $this->buildComIbscbs($this->createIbscbs());

        $this->assertXmlContains($xml, '<trib><CST>100</CST><cClassTrib>100123</cClassTrib><gIBSCBS/></trib>');
    }

    public function test_gibscbs_e_cindop_sao_omitidos_para_cst_sem_tributacao(): void
    {
        $ibscbs = new IbsCbsInfo(
            cst: new CodigoSituacaoTributaria('400'),
            cClassTrib: new CodigoClassificacaoTributaria('400001'),
        );
        $xml = $this->buildComIbscbs($ibscbs);

        $this->assertXmlContains($xml, '<trib><CST>400</CST><cClassTrib>400001</cClassTrib></trib>');
        $this->assertStringNotContainsString('gIBSCBS', $xml);
        $this->assertStringNotContainsString('cIndOp', $xml);
    }

    public function test_informar_grupo_true_forca_gibscbs_em_cst_da_lista(): void
    {
        $ibscbs = new IbsCbsInfo(
            cst: new CodigoSituacaoTributaria('400'),
            cClassTrib: new CodigoClassificacaoTributaria('400001'),
            informarGrupoTributacao: true,
        );
        $xml = $this->buildComIbscbs($ibscbs);

        $this->assertXmlContains($xml, '<gIBSCBS/>');
    }

    public function test_build_xml_with_exig_susp(): void
    {
        $exigSusp = new ExigSusp(
            tipoSuspensao: 1,
            numeroProcesso: 'PROC-12345',
        );
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            exigSusp: $exigSusp,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'exigSusp');
        $this->assertXmlContains($xml, 'tpSusp');
        $this->assertXmlContains($xml, 'nProcesso');
        $this->assertXmlContains($xml, 'PROC-12345');
    }

    public function test_build_xml_with_beneficio_municipal(): void
    {
        $bm = new BeneficioMunicipal(numeroBeneficio: 'BM-001');
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            beneficioMunicipal: $bm,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'BM');
        $this->assertXmlContains($xml, 'nBM');
        $this->assertXmlContains($xml, 'BM-001');
    }

    public function test_build_xml_with_trib_federal(): void
    {
        $tribFed = new TribFederal(
            pisCofinsCst: '01',
            pisCofinsTipo: '1',
            pisCofinsAliquotaPis: 1.65,
            pisCofinsAliquotaCofins: 7.60,
            valorRetidoCP: '250.00',
            valorRetidoIRRF: '150.00',
            valorRetidoCSLL: '100.00',
        );
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            tribFederal: $tribFed,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'tribFed');
        $this->assertXmlContains($xml, 'piscofins');
        $this->assertXmlContains($xml, 'CST');
        $this->assertXmlContains($xml, 'pAliqPis');
        $this->assertXmlContains($xml, 'pAliqCofins');
        $this->assertXmlContains($xml, 'vRetCP');
        $this->assertXmlContains($xml, 'vRetIRRF');
        $this->assertXmlContains($xml, 'vRetCSLL');
    }

    public function test_build_xml_with_tot_trib_v_tot_trib(): void
    {
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            codigoNbs: '12345678',
            totTribTipo: 'vTotTrib',
            vTotTribFed: 100.00,
            vTotTribEst: 0.00,
            vTotTribMun: 50.00,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'totTrib');
        $this->assertXmlContains($xml, 'vTotTrib');
    }

    public function test_build_xml_with_tot_trib_p_tot_trib(): void
    {
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            codigoNbs: '12345678',
            totTribTipo: 'pTotTrib',
            pTotTribFed: 10.0,
            pTotTribEst: 5.0,
            pTotTribMun: 3.0,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'totTrib');
        $this->assertXmlContains($xml, 'pTotTrib');
        $this->assertXmlContains($xml, 'pTotTribFed');
        $this->assertXmlContains($xml, 'pTotTribEst');
        $this->assertXmlContains($xml, 'pTotTribMun');
    }

    public function test_build_xml_with_tot_trib_ind_tot_trib(): void
    {
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            codigoNbs: '12345678',
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'totTrib');
        $this->assertXmlContains($xml, 'indTotTrib');
    }

    public function test_build_xml_with_tot_trib_p_tot_trib_sn(): void
    {
        $servico = new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(1000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            codigoNbs: '12345678',
            totTribTipo: 'pTotTribSN',
            pTotTribSN: 15.0,
        );
        $dps = $this->createDpsWithIbscbs(servico: $servico);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, 'totTrib');
        $this->assertXmlContains($xml, 'pTotTribSN');
    }

    /** @param ChaveAcesso[]|null $refNFSeList */
    private function createIbscbs(
        ?IndicadorFinal $indFinal = null,
        ?TipoOperacao $tpOper = null,
        ?TipoEnteGovernamental $tpEnteGov = null,
        ?CodigoCreditoPresumido $cCredPres = null,
        ?IbsCbsTribRegular $tribRegular = null,
        ?IbsCbsDiferimento $diferimento = null,
        ?array $refNFSeList = null,
        ?IbsCbsImovel $imovel = null,
        ?array $bensMoveis = null,
    ): IbsCbsInfo {
        return new IbsCbsInfo(
            cIndOp: new CodigoIndicadorOperacao('100001'),
            cst: new CodigoSituacaoTributaria('100'),
            cClassTrib: new CodigoClassificacaoTributaria('100123'),
            indFinal: $indFinal,
            tpOper: $tpOper,
            tpEnteGov: $tpEnteGov,
            cCredPres: $cCredPres,
            tribRegular: $tribRegular,
            diferimento: $diferimento,
            refNFSeList: $refNFSeList,
            imovel: $imovel,
            bensMoveis: $bensMoveis,
        );
    }

    private function buildComIbscbs(IbsCbsInfo $ibscbs, ?Servico $servico = null): string
    {
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs, servico: $servico);
        $dps->gerarIdDps();

        return $this->builder->build($dps);
    }

    /** @param DocAjusteBC[]|null $docs */
    private function createServicoComAjuste(?array $docs = null, ?float $pct = null, ?float $valor = null): Servico
    {
        return new Servico(
            discriminacao: 'test',
            codigoTributacao: '010101',
            localPrestacao: new CodigoMunicipio('3550308'),
            valorServicos: new Money(5000.00),
            descontoIncondicionado: new Money(0),
            descontoCondicionado: new Money(0),
            aliquotaIss: 5.0,
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            codigoNbs: '12345678',
            documentosAjusteBc: $docs,
            percentualAjusteBcIssqn: $pct,
            valorAjusteBcIssqn: $valor,
        );
    }

    public function test_build_xml_with_intermediario(): void
    {
        $endereco = new Endereco(
            logradouro: 'Rua Intermediario',
            numero: '456',
            complemento: null,
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );
        $intermediario = new Intermediario(
            documento: new Cnpj('11444777000161'),
            razaoSocial: 'Intermediario Ltda',
            inscricaoMunicipal: '78901',
            telefone: null,
            email: null,
            endereco: $endereco,
        );
        $ibscbs = $this->createIbscbs();
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs, intermediario: $intermediario);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, '<interm>');
        $this->assertXmlContains($xml, 'Intermediario Ltda');
        $this->assertXmlContains($xml, '<IM>78901</IM>');
    }

    public function test_build_xml_with_substituicao(): void
    {
        $chave = new ChaveAcesso('12345678901234567890123456789012345678901234567890');
        $substituicao = new Substituicao(
            chaveSubstituida: $chave,
            codigoMotivo: '02',
        );
        $ibscbs = $this->createIbscbs();
        $dps = $this->createDpsWithIbscbs(ibscbs: $ibscbs, substituicao: $substituicao);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlContains($xml, '<subst>');
        $this->assertXmlContains($xml, '<cMotivo>02</cMotivo>');
        $this->assertXmlContains($xml, '<chSubstda');
    }

    public function test_build_xml_without_intermediario(): void
    {
        $dps = $this->createDpsWithIbscbs();
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->assertXmlNotContains($xml, '<interm>');
    }

    private function createDpsWithIbscbs(
        ?IbsCbsInfo $ibscbs = null,
        ?Servico $servico = null,
        ?Intermediario $intermediario = null,
        ?Substituicao $substituicao = null,
        ?MotivoEmissaoTI $cMotivoEmisTI = null,
        ?ChaveAcesso $chNFSeRej = null,
        IndicadorDestinacao $indDest = IndicadorDestinacao::TOMADOR,
        ?IbsCbsDest $dest = null,
    ): Dps {
        $cnpj = new Cnpj('11444777000161');
        $endereco = new Endereco(
            logradouro: 'Rua Teste',
            numero: '123',
            complemento: null,
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );

        return new Dps(
            tipoAmbiente: TipoAmbiente::HOMOLOGACAO,
            dataEmissao: new \DateTimeImmutable('2026-06-15T10:00:00'),
            versaoAplicacao: '1.0.0',
            serie: 1,
            numero: 123,
            dataCompetencia: new \DateTimeImmutable('2026-06-01'),
            tipoEmissao: TipoEmitente::PRESTADOR,
            codigoMunicipioEmissor: new CodigoMunicipio('3550308'),
            indDest: $indDest,
            dest: $dest,
            prestador: new Prestador(
                documento: $cnpj,
                inscricaoMunicipal: '123456',
                razaoSocial: 'Prestador Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
                regimeTributario: RegimeTributario::SIMPLES_NACIONAL,
            ),
            tomador: new Tomador(
                documento: new Cnpj('33444555000181'),
                razaoSocial: 'Tomador Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
            ),
            servico: $servico ?? new Servico(
                discriminacao: 'Serviço de teste',
                codigoTributacao: '010101',
                localPrestacao: new CodigoMunicipio('3550308'),
                valorServicos: new Money(1000.00),
                descontoIncondicionado: new Money(0),
                descontoCondicionado: new Money(0),
                aliquotaIss: 5.0,
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                codigoNbs: '12345678',
            ),
            ibscbs: $ibscbs,
            intermediario: $intermediario,
            substituicao: $substituicao,
            cMotivoEmisTI: $cMotivoEmisTI,
            chNFSeRej: $chNFSeRej,
        );
    }

    private function createDpsWithoutIbscbs(): Dps
    {
        $endereco = new Endereco(
            logradouro: 'Rua Teste',
            numero: '123',
            complemento: null,
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );

        return new Dps(
            tipoAmbiente: TipoAmbiente::HOMOLOGACAO,
            dataEmissao: new \DateTimeImmutable('2025-01-01'),
            versaoAplicacao: '1.0.0',
            serie: 1,
            numero: 123,
            dataCompetencia: new \DateTimeImmutable('2025-01-01'),
            tipoEmissao: TipoEmitente::PRESTADOR,
            codigoMunicipioEmissor: new CodigoMunicipio('3550308'),
            indDest: IndicadorDestinacao::TOMADOR,
            prestador: new Prestador(
                documento: new Cnpj('11444777000161'),
                inscricaoMunicipal: '123456',
                razaoSocial: 'Prestador Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
                regimeTributario: RegimeTributario::SIMPLES_NACIONAL,
            ),
            tomador: new Tomador(
                documento: new Cnpj('33444555000181'),
                razaoSocial: 'Tomador Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
            ),
            servico: new Servico(
                discriminacao: 'Serviço de teste',
                codigoTributacao: '010101',
                localPrestacao: new CodigoMunicipio('3550308'),
                valorServicos: new Money(1000.00),
                descontoIncondicionado: new Money(0),
                descontoCondicionado: new Money(0),
                aliquotaIss: 5.0,
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
            ),
        );
    }

    private function assertXmlContains(string $xml, string $expected): void
    {
        $this->assertStringContainsString(
            $expected,
            $xml,
            "XML deve conter '{$expected}'"
        );
    }

    private function assertXmlNotContains(string $xml, string $expected): void
    {
        $this->assertStringNotContainsString(
            $expected,
            $xml,
            "XML não deve conter '{$expected}'"
        );
    }
}
