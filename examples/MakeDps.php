<?php

declare(strict_types=1);

// Configurações apenas para exemplo (remover em produção)
error_reporting(E_ALL);
ini_set('display_errors', 'On');
date_default_timezone_set('America/Manaus');

require __DIR__ . '/../vendor/autoload.php';

use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\DpsRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsCobrancaCondominioRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsCondominioRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsDescontoCondominioRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsDestRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsDetCobrancaCondominioRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsDiferimentoRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsAjusteBCLocImoveisRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsBemMovelRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsEnderecoImovelRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsImovelRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsLocacaoImovelRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsTribRegularRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsUnidadeImobiliariaRequest;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeTributario;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ObraRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\PrestadorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\AtvEventoRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\BeneficioMunicipalRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ComExteriorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\DocAjusteBCRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ExigSuspRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\InfoComplRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ServicoRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\TomadorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\TribFederalRequest;
use MarcelaBeh\EmissorNfseNacional\Application\Service\EmitirDpsService;
use MarcelaBeh\EmissorNfseNacional\Application\Validator\DpsValidator;
use MarcelaBeh\EmissorNfseNacional\Application\Validator\IbscbsResponseValidator;
use MarcelaBeh\EmissorNfseNacional\Domain\Contract\CstClassTribRepository;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Config\ApiEndpoints;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Config\Configuration;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Http\ApiConnector;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Http\Client\CurlHttpClient;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Http\RequestBuilder;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Repository\FileCstClassTribRepository;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Repository\FileIndicadorOperacaoRepository;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Security\CertificateManager;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Security\XmlSigner;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Builder\DpsXmlBuilder;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Parser\NfseXmlParser;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Validator\XsdValidator;

// 1. Config ───────────────────────────────────────────────────────────────
$config = new stdClass();
$config->tpamb = 2; // 1-Produção, 2-Homologação
$configJson = json_encode($config);

$certContent = file_get_contents('certificado.pfx');
$certPassword = 'senha_certificado';
$cert = \NFePHP\Common\Certificate::readPfx($certContent, $certPassword);

// 2. Infra ────────────────────────────────────────────────────────────────
$configuration = new Configuration([
    'tpAmb' => $config->tpamb,
]);

// O CertificateManager grava os PEM num diretório temporário (0700) e os remove ao encerrar.
// Não gere cert.pem/key.pem na pasta do projeto: a chave privada ficaria em texto puro no disco.
$certificateManager = new CertificateManager($cert);

$httpClient     = new CurlHttpClient(timeout: 60, connectTimeout: 10, certificateManager: $certificateManager, keyPassword: null);
$apiConnector   = new ApiConnector($configuration, $httpClient);
$apiEndpoints   = new ApiEndpoints($configuration);
$xmlSigner      = new XmlSigner($certificateManager->getCertificate());
$xsdValidator   = new XsdValidator();
$requestBuilder = new RequestBuilder();

// Tabela cClassTrib (baixada da URL oficial e convertida para o formato da biblioteca)
$repo = new FileCstClassTribRepository(__DIR__ . '/../storage/cClassTrib.json');

// 3. Request DTO ──────────────────────────────────────────────────────────

// 3a. IBS/CBS básico (obrigatório para contribuintes IBS/CBS)
$ibscbs = new IbsCbsRequest(
    cIndOp: '100301',
    cst: '000',
    cClassTrib: '000001',
    indFinal: '1',
    tpOper: '1',
    tpEnteGov: null,
    cCredPres: null,
    tribRegular: null,
    diferimento: null,
    refNFSeList: null,
    imovel: null,
);

// 3b. Destinatário terceiro (indDest = 1). Desde a NT 009 (item 2.11) o indDest e o grupo dest ficam na raiz da
// DPS (DpsRequest::$indDest e DpsRequest::$dest), fora do grupo IBS/CBS. Com indDest = 0 não se informa dest.
$destinatarioTerceiro = new IbsCbsDestRequest(
    cnpj: '11444777000161',
    xNome: 'Destinatário Terceiro Ltda',
    logradouro: 'Rua B',
    numero: '200',
    bairro: 'Jardim',
    codigoMunicipio: '3550308',
    uf: 'SP',
    cep: '02002002',
);

// 3c. Com gRefNFSe (tpOper=2 ou 3)
$ibscbsComRef = new IbsCbsRequest(
    cIndOp: '100301',
    cst: '000',
    cClassTrib: '000001',
    tpOper: '2',
    refNFSeList: [
        '12345678901234567890123456789012345678901234567890',
    ],
);

// 3d. Com gTribRegular e gDif
$ibscbsCompleto = new IbsCbsRequest(
    cIndOp: '100301',
    cst: '515',
    cClassTrib: '515001', // a tabela oficial só permite diferimento nesta classificação
    tribRegular: new IbsCbsTribRegularRequest(
        cstReg: '200',
        cClassTribReg: '200005',
    ),
    diferimento: new IbsCbsDiferimentoRequest(
        pDifUF: 10.0,
        pDifMun: 5.0,
        pDifCBS: 8.0,
    ),
);

// 3e. Com imóvel identificado pelo CIB (NT 009: cMun + unidades imobiliárias)
$ibscbsComImovel = new IbsCbsRequest(
    cIndOp: '020101',
    cst: '000',
    cClassTrib: '000001',
    imovel: new IbsCbsImovelRequest(
        cMun: '3550308',
        unidades: [
            new IbsCbsUnidadeImobiliariaRequest(inscImobFisc: '12345', cCIB: '12345678'),
        ],
    ),
);

// 3f. Locação de imóvel (cTribNac 99.03): gLocacao, endereço da unidade e ajustes da base de cálculo.
// Neste caso vServ = pCopropriedade x vTotOper (50% de 2000,00 = 1000,00).
$ibscbsLocacao = new IbsCbsRequest(
    cIndOp: '020101',
    cst: '000',
    cClassTrib: '000001',
    imovel: new IbsCbsImovelRequest(
        cMun: '3550308',
        locacao: new IbsCbsLocacaoImovelRequest(
            pCopropriedade: '50.00',
            vTotOper: '2000.00',
            dVencOrig: '2026-12-10',
        ),
        unidades: [
            new IbsCbsUnidadeImobiliariaRequest(
                endereco: new IbsCbsEnderecoImovelRequest(
                    cep: '01001001',
                    xLgr: 'Rua do Imóvel',
                    nro: '100',
                    xCpl: 'Apto 42',
                    xBairro: 'Centro',
                ),
                ajustes: [
                    new IbsCbsAjusteBCLocImoveisRequest(tpAjusteBCLocImoveis: '03', vAjusteBCLocImoveis: '300.00'),
                ],
            ),
        ],
    ),
);

// 3g. Locação de bens móveis (cTribNac 99.04.01): grupo bensMoveis
$ibscbsBensMoveis = new IbsCbsRequest(
    cIndOp: '100301',
    cst: '000',
    cClassTrib: '000001',
    bensMoveis: [
        new IbsCbsBemMovelRequest(cNCMBemMovel: '84713012', xNCMBemMovel: 'Notebook', qtdNCMBemMovel: '2'),
    ],
);

// 3i. CST sem grupo de tributação (ind_gIBSCBS = 0, como 400, 410 ou 820): sem cIndOp e sem gIBSCBS (NT 009, item 2.16)
$ibscbsIsento = new IbsCbsRequest(
    cst: '400',
    cClassTrib: '400001',
);

// 3j. Documentos de ajuste da base de cálculo (substituem vDedRed e gReeRepRes). O tipo 105 e os
// da faixa 101 a 199 repercutem também no IBS/CBS; os de 2 a 99 são exclusivos do ISSQN.
$documentosAjuste = [
    new DocAjusteBCRequest(
        tipoDocumento: 'dFeNacional',
        tpAjusteBC: '2',
        vTotDoc: '3000.00',
        vAjusteAplic: '3000.00',
        dtEmiDoc: '2026-05-15',
        tipoChaveDFe: '2',
        chaveDFe: '352605' . '11444777000161' . '550010000000123123456789', // NF-e: 6 + CNPJ (14) + 24 = 44
    ),
    new DocAjusteBCRequest(
        tipoDocumento: 'docOutro',
        tpAjusteBC: '99',
        xTpAjusteBC: 'Materiais de consumo',
        vTotDoc: '500.00',
        vAjusteAplic: '500.00',
        dtEmiDoc: '2026-05-20',
        nDoc: 'REC-2026-001',
        xDoc: 'Recibo de materiais',
    ),
];
// 4. DPS Request completo ─────────────────────────────────────────────────

$request = new DpsRequest(
    tipoAmbiente: 1,
    dataEmissao: (new DateTimeImmutable())->format('Y-m-d\TH:i:sP'),
    versaoAplicacao: 'SistemaERP_v2.0',
    serie: 1,
    numero: 1,
    dataCompetencia: (new DateTimeImmutable())->format('Y-m-d'),
    tipoEmissao: 1,
    codigoMunicipioEmissor: '3550308',
    indDest: '0', // 0 = o destinatário é o próprio tomador; 1 = outra pessoa (informe dest)
    prestador: new PrestadorRequest(
        documento: '11444777000161',
        isCnpj: true,
        inscricaoMunicipal: '123456',
        razaoSocial: 'Prestador Ltda',
        telefone: null,
        email: null,
        logradouro: 'Rua A',
        numero: '100',
        complemento: null,
        bairro: 'Centro',
        codigoMunicipio: '3550308',
        uf: 'SP',
        cep: '01001001',
        regimeTributario: RegimeTributario::SIMPLES_NACIONAL->value,
        nif: null,
        caepf: null,
    ),
    tomador: new TomadorRequest(
        documento: '33444555000181',
        isCnpj: true,
        razaoSocial: 'Tomador Ltda',
        telefone: null,
        email: null,
        logradouro: 'Rua B',
        numero: '200',
        complemento: null,
        bairro: 'Centro',
        codigoMunicipio: '3550308',
        uf: 'SP',
        cep: '02002002',
        nif: null,
        inscricaoMunicipal: null,
    ),
    servico: new ServicoRequest(
        discriminacao: 'Prestação de serviços de consultoria',
        codigoTributacao: '010101',
        codigoMunicipioPrestacao: '3550308',
        valorServicos: 1500.00,
        codigoNbs: '123456789',
        tribISSQN: '1',
        tpRetISSQN: '1',
        totTribTipo: 'indTotTrib',
        indTotTrib: '0',
    ),
    ibscbs: $ibscbs,
    substituicao: null,
);

// 5. DPS Request COM obra ─────────────────────────────────────────────────

$requestComObra = new DpsRequest(
    tipoAmbiente: 1,
    dataEmissao: (new DateTimeImmutable())->format('Y-m-d\TH:i:sP'),
    versaoAplicacao: 'SistemaERP_v2.0',
    serie: 2,
    numero: 1,
    dataCompetencia: (new DateTimeImmutable())->format('Y-m-d'),
    tipoEmissao: 1,
    codigoMunicipioEmissor: '3550308',
    indDest: '0', // 0 = o destinatário é o próprio tomador; 1 = outra pessoa (informe dest)
    prestador: new PrestadorRequest(
        documento: '11444777000161',
        isCnpj: true,
        inscricaoMunicipal: '123456',
        razaoSocial: 'Construtora Ltda',
        telefone: null,
        email: null,
        logradouro: 'Av. das Obras',
        numero: '500',
        complemento: null,
        bairro: 'Industrial',
        codigoMunicipio: '3550308',
        uf: 'SP',
        cep: '01001001',
        regimeTributario: RegimeTributario::SIMPLES_NACIONAL->value,
    ),
    tomador: new TomadorRequest(
        documento: '33444555000181',
        isCnpj: true,
        razaoSocial: 'Contratante Ltda',
        telefone: null,
        email: null,
        logradouro: 'Rua C',
        numero: '300',
        complemento: null,
        bairro: 'Centro',
        codigoMunicipio: '3550308',
        uf: 'SP',
        cep: '02002002',
    ),
    servico: new ServicoRequest(
        discriminacao: 'Execução de obra civil',
        codigoTributacao: '101010',
        codigoMunicipioPrestacao: '3550308',
        valorServicos: 50000.00,
        codigoNbs: '123456789',
        tribISSQN: '1',
        tpRetISSQN: '1',
        totTribTipo: 'indTotTrib',
        indTotTrib: '0',
        obra: new ObraRequest(
            inscImobFisc: '98765',
            cObra: 'CNO123456789012',
        ),
    ),
    ibscbs: $ibscbs,
);

// 3h. Com todos os novos campos do Servico (comExterior, atvEvento, infoCompl, ajuste de base, tributos)
$ibscbsAvancado = new IbsCbsRequest(
    cIndOp: '100301', // Anexo C: demais serviços, operação onerosa, adquirente no Brasil
    cst: '000',
    cClassTrib: '000001',
);

$requestCompleto = new DpsRequest(
    tipoAmbiente: 1,
    dataEmissao: (new DateTimeImmutable())->format('Y-m-d\TH:i:sP'),
    versaoAplicacao: 'SistemaERP_v3.0',
    serie: 3,
    numero: 1,
    dataCompetencia: (new DateTimeImmutable())->format('Y-m-d'),
    tipoEmissao: 1,
    codigoMunicipioEmissor: '3550308',
    indDest: '0', // 0 = o destinatário é o próprio tomador; 1 = outra pessoa (informe dest)
    prestador: new PrestadorRequest(
        documento: '11444777000161',
        isCnpj: true,
        inscricaoMunicipal: '123456',
        razaoSocial: 'Prestador Comércio Exterior Ltda',
        telefone: null,
        email: null,
        logradouro: 'Rua A',
        numero: '100',
        complemento: null,
        bairro: 'Centro',
        codigoMunicipio: '3550308',
        uf: 'SP',
        cep: '01001001',
        regimeTributario: RegimeTributario::SIMPLES_NACIONAL->value,
    ),
    tomador: new TomadorRequest(
        documento: null,
        isCnpj: false,
        razaoSocial: 'Tomador Exterior Corp',
        telefone: null,
        email: null,
        logradouro: 'Main Street',
        numero: '500',
        complemento: null,
        bairro: 'Downtown',
        codigoMunicipio: '3550308',
        uf: 'SP',
        cep: '00000000',
        codigoPais: 'US',
        codigoNaoNif: '1', // 1 = dispensado do NIF (tomador no exterior sem documento)
        codigoPostalExterior: '10001-123',
        nomeCidadeExterior: 'New York',
        estadoProvinciaExterior: 'NY',
    ),
    servico: new ServicoRequest(
        discriminacao: 'Produção de feira tecnológica internacional',
        codigoTributacao: '121301', // item 12: o grupo atvEvento é obrigatório (E0390)
        codigoMunicipioPrestacao: '3550308',
        valorServicos: 25000.00,
        tribISSQN: '1',
        tpRetISSQN: '1',
        codigoNbs: '123456789',
        codigoTributacaoMunicipal: '123',
        codigoInternoContribuinte: 'INT001',
        comExterior: new ComExteriorRequest(
            modoPrestacao: 1,
            vinculoPrestador: 2,
            codigoMoeda: '840',
            numeroFatura: '2026000123',
            valorFatura: 5000.00,
            mecanismoApoioPrestador: '01',
            mecanismoApoioTomador: '01',
            movimentacaoTemporaria: '0',
            enviarMDIC: '0',
            numeroDeclaracaoUnicaImportacao: '261234567890123',
        ),
        atvEvento: new AtvEventoRequest(
            descricao: 'Feira Tecnológica Internacional',
            dataInicio: '2026-06-01',
            dataFim: '2026-06-10',
            identificacaoEvento: 'EVT-2026-001',
        ),
        infoCompl: new InfoComplRequest(
            idDocTecnico: 'CONTR-2026-001',
            docReferencia: 'PROP-2026-001',
            numeroPedido: 'PED-2026-001',
            itensPedido: ['Item 1 - Consultoria', 'Item 2 - Suporte'],
            infoComplementar: 'Serviço prestado parcialmente no exterior',
        ),
        documentosAjusteBc: $documentosAjuste,
        tipoImunidade: null,
        exigSusp: new ExigSuspRequest(
            tipoSuspensao: 1,
            numeroProcesso: '000000000000000000000000012345', // 30 dígitos
        ),
        beneficioMunicipal: new BeneficioMunicipalRequest(
            numeroBeneficio: '35503080100001', // 14 dígitos: município (7) + tipo (2) + sequencial (5)
        ),
        tribFederal: new TribFederalRequest(
            pisCofinsCst: '01',
            pisCofinsTipo: '1',
            pisCofinsAliquotaPis: 1.65,
            pisCofinsAliquotaCofins: 7.60,
            valorRetidoCP: '250.00',
            valorRetidoIRRF: '150.00',
            valorRetidoCSLL: '100.00',
        ),
        totTribTipo: 'pTotTrib',
        pTotTribFed: 10.50,
        pTotTribEst: 5.25,
        pTotTribMun: 3.00,
    ),
    ibscbs: $ibscbsAvancado,
);

// 5.1 Importação de serviço, emitida pelo tomador (tpEmit = 2) ────────────
// O prestador é estrangeiro: NIF (ou cNaoNIF), nome e endereço no exterior. O tomador é o emitente: só o CNPJ ou CPF
// (e a IM, quando o CNC do município a exige), sem nome nem endereço. Com tpEmit 3 o intermediário ocupa o lugar do
// tomador e o ISSQN é retido por ele (tpRetISSQN 3). A operação é tributável (tribISSQN 1) e o ISSQN é retido pelo
// emitente (tpRetISSQN 2); comExt, NBS e docRef são obrigatórios.

$requestImportacao = new DpsRequest(
    tipoAmbiente: 2,
    dataEmissao: '2026-06-15T10:00:00-03:00',
    versaoAplicacao: '1.0.0',
    serie: 1,
    numero: 125,
    dataCompetencia: '2026-06-15',
    tipoEmissao: 2,
    cMotivoEmisTI: 1, // 1 = importação de serviço, o único valor admitido (E0031)
    codigoMunicipioEmissor: '3550308',
    prestador: new PrestadorRequest(
        documento: null,
        isCnpj: null,
        inscricaoMunicipal: null,
        razaoSocial: 'Acme Software Inc',
        telefone: null,
        email: null,
        logradouro: '350 Fifth Avenue',
        numero: '34',
        complemento: null,
        bairro: 'Midtown',
        codigoMunicipio: null,
        uf: null,
        cep: null,
        regimeTributario: RegimeTributario::REGIME_NORMAL->value,
        nif: 'US123456789',
        codigoPais: 'US',
        codigoPostalExterior: '10118',
        nomeCidadeExterior: 'New York',
        estadoProvinciaExterior: 'NY',
    ),
    indDest: '0',
    tomador: new TomadorRequest(
        documento: '11444777000161',
        isCnpj: true,
        razaoSocial: null,
        telefone: null,
        email: null,
        logradouro: null,
        numero: null,
        complemento: null,
        bairro: null,
        codigoMunicipio: null,
        uf: null,
        cep: null,
        inscricaoMunicipal: '123456',
    ),
    servico: new ServicoRequest(
        discriminacao: 'Licença de software importada',
        codigoTributacao: '010101',
        codigoMunicipioPrestacao: '3550308',
        valorServicos: 1000.00,
        aliquotaIss: 5.0,
        codigoNbs: '115022000',
        tribISSQN: '1',
        tpRetISSQN: '2',
        totTribTipo: 'indTotTrib',
        indTotTrib: '0',
        comExterior: new ComExteriorRequest(
            modoPrestacao: 1,
            vinculoPrestador: 0,
            codigoMoeda: '840',
            mecanismoApoioPrestador: '01',
            mecanismoApoioTomador: '01',
            movimentacaoTemporaria: '1',
            enviarMDIC: '0',
        ),
        infoCompl: new InfoComplRequest(docReferencia: 'Invoice 2026-001 da Acme Software Inc'),
    ),
);

// 5.2 Operações de condomínios (subitem 99.05, NT 009 v1.01, item 2.15) ─────
// O grupo condominios só vale para o 99.05, que também exige o grupo imovel. vServ é a soma dos vCobranca (200,00 + 100,00),
// e vDescIncond e vDescCond são as somas dos vDesconto de cada tipo (1 incondicionado, 2 condicionado). Com gDetCobranca,
// vCobranca é a soma dos vDetCobranca, e tpDetCobranca precisa ter relação com tpCobranca (01 admite 001 a 006, 018, 035,
// 036 e 999). xTpCobranca só com tpCobranca 99 e xTpDetCobranca só com tpDetCobranca 999. NBS, cIndOp e cClassTrib abaixo
// são os do 99.05.01 no Anexo VIII v1.02.00.

$requestCondominio = new DpsRequest(
    tipoAmbiente: 2,
    dataEmissao: '2026-06-15T10:00:00-03:00',
    versaoAplicacao: '1.0.0',
    serie: 1,
    numero: 126,
    dataCompetencia: '2026-06-15',
    tipoEmissao: 1,
    codigoMunicipioEmissor: '3550308',
    prestador: new PrestadorRequest(
        documento: '11444777000161',
        isCnpj: true,
        inscricaoMunicipal: '123456',
        razaoSocial: 'Condomínio Edifício Exemplo',
        telefone: null,
        email: null,
        logradouro: 'Rua A',
        numero: '100',
        complemento: null,
        bairro: 'Centro',
        codigoMunicipio: '3550308',
        uf: 'SP',
        cep: '01001001',
        regimeTributario: RegimeTributario::REGIME_NORMAL->value,
    ),
    indDest: '0',
    tomador: new TomadorRequest(
        documento: '33444555000181',
        isCnpj: true,
        razaoSocial: 'Condômino Exemplo Ltda',
        telefone: null,
        email: null,
        logradouro: 'Rua B',
        numero: '200',
        complemento: null,
        bairro: 'Centro',
        codigoMunicipio: '3550308',
        uf: 'SP',
        cep: '02002002',
    ),
    servico: new ServicoRequest(
        discriminacao: 'Taxas condominiais do mês de junho',
        codigoTributacao: '990501',
        codigoMunicipioPrestacao: '3550308',
        valorServicos: 300.00,
        descontoIncondicionado: 10.00,
        descontoCondicionado: 5.00,
        codigoNbs: '110019000',
        tribISSQN: '4',
        tpRetISSQN: '1',
        totTribTipo: 'indTotTrib',
        indTotTrib: '0',
    ),
    ibscbs: new IbsCbsRequest(
        cst: '200',
        cClassTrib: '200046',
        cIndOp: '020201',
        imovel: new IbsCbsImovelRequest(
            cMun: '3550308',
            unidades: [new IbsCbsUnidadeImobiliariaRequest(cCIB: 'AB12CD34')],
        ),
        condominios: new IbsCbsCondominioRequest(
            dVencOrig: '2026-06-25',
            cobrancas: [
                new IbsCbsCobrancaCondominioRequest(
                    tpCobranca: '01', // condomínio ordinário
                    vCobranca: '200.00',
                    detalhes: [
                        new IbsCbsDetCobrancaCondominioRequest('001', '120.00'), // cond. comum CRD
                        new IbsCbsDetCobrancaCondominioRequest('002', '80.00'), // cond. comum M2
                    ],
                ),
                new IbsCbsCobrancaCondominioRequest(tpCobranca: '04', vCobranca: '100.00'), // impostos e taxas
            ],
            descontos: [
                new IbsCbsDescontoCondominioRequest('1', '10.00', 'Desconto por pontualidade'),
                new IbsCbsDescontoCondominioRequest('2', '5.00', 'Desconto por pagamento antecipado'),
            ],
        ),
    ),
);

// 6. Executar ─────────────────────────────────────────────────────────────

$service = new EmitirDpsService(
    apiConnector: $apiConnector,
    xmlBuilder: new DpsXmlBuilder(),
    xmlSigner: $xmlSigner,
    xsdValidator: $xsdValidator,
    validator: new DpsValidator($repo, new FileIndicadorOperacaoRepository(__DIR__ . '/../storage/cIndOp.json')),
    requestBuilder: $requestBuilder,
    nfseXmlParser: new NfseXmlParser(),
    ibscbsResponseValidator: new IbscbsResponseValidator($repo),
    apiEndpoints: $apiEndpoints,
);

try {
    $response = $service->executar($request);
    echo 'Chave de Acesso: ' . ($response->chaveAcesso ?? '(não informada na resposta)') . PHP_EOL;
    echo 'Sucesso: ' . ($response->success ? 'Sim' : 'Não') . PHP_EOL;

    // Com a NFS-e emitida, a conferência da resposta não lança exceção: as diferenças vêm em divergencias.
    foreach ($response->divergencias as $divergencia) {
        echo 'Divergência na resposta: ' . $divergencia . PHP_EOL;
    }

    if ($response->xml !== null) {
        file_put_contents('nfse-retorno.xml', $response->xml);
        echo 'XML salvo em nfse-retorno.xml' . PHP_EOL;
    }
} catch (\Throwable $e) {
    echo 'ERRO: ' . $e->getMessage() . PHP_EOL;
}
