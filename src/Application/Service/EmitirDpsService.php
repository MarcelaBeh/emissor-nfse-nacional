<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Application\Service;

use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\DpsRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Response\NfseResponse;
use MarcelaBeh\EmissorNfseNacional\Application\Exception\ServiceException;
use MarcelaBeh\EmissorNfseNacional\Application\Exception\ValidationException;
use MarcelaBeh\EmissorNfseNacional\Application\Validator\DpsValidator;
use MarcelaBeh\EmissorNfseNacional\Application\Validator\IbscbsResponseValidator;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\DocAjusteBC;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Dps;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Endereco;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsAjusteBCLocImoveis;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsBemMovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsCobrancaCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsDescontoCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsDest;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsDetCobrancaCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsDiferimento;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsEnderecoImovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsFornecedor;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsImovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsInfo;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsLocacaoImovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsTribRegular;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsUnidadeImobiliaria;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Intermediario;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Obra;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Prestador;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Servico;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Substituicao;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Tomador;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\FinalidadeNfse;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\IndicadorDestinacao;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\IndicadorFinal;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\MotivoEmissaoTI;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAjusteBC;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAjusteBCLocImoveis;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAmbiente;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoCobrancaCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoDescontoCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoDetalheCobrancaCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoEmitente;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoEnteGovernamental;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoOperacao;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoRetencaoIssqn;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TributacaoIssqn;
use MarcelaBeh\EmissorNfseNacional\Domain\Exception\DomainException;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Cep;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\ChaveAcesso;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Cnpj;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoCIB;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoClassificacaoTributaria;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoCreditoPresumido;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoIndicadorOperacao;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoMunicipio;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoSituacaoTributaria;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Cpf;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Money;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Config\ApiEndpoints;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Http\Contract\ApiConnectorInterface;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Http\Exception\HttpException;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Http\GzipBase64Decoder;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Http\RequestBuilder;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Security\Contract\XmlSignerInterface;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Builder\Contract\XmlBuilderInterface;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Parser\NfseXmlParser;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Validator\Contract\XsdValidatorInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class EmitirDpsService
{
    use SefinErrorMessageTrait;

    public function __construct(
        private ApiConnectorInterface $apiConnector,
        private XmlBuilderInterface $xmlBuilder,
        private XmlSignerInterface $xmlSigner,
        private XsdValidatorInterface $xsdValidator,
        private DpsValidator $validator,
        private RequestBuilder $requestBuilder,
        private NfseXmlParser $nfseXmlParser,
        private IbscbsResponseValidator $ibscbsResponseValidator,
        private ApiEndpoints $apiEndpoints,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    public function executar(DpsRequest $request): NfseResponse
    {
        try {
            $this->validator->validate($request);

            $dps = $this->criarDpsFromRequest($request);
            $dps->gerarIdDps();

            $xml = $this->xmlBuilder->build($dps);

            $this->xsdValidator->validate($xml, 'DPS');

            $xmlAssinado = $this->xmlSigner->sign($xml, 'infDPS', 'DPS');
            $xmlAssinado = '<?xml version="1.0" encoding="UTF-8"?>' . $xmlAssinado;

            $payload = $this->requestBuilder->buildDpsPayload($xmlAssinado);

            $response = $this->apiConnector->post($this->apiEndpoints->emitirNfse(), $payload);

            return $this->processarResposta($response, $dps);

        } catch (DomainException $e) {
            $this->logger->warning('Validação DPS falhou: {msg}', ['msg' => $e->getMessage()]);
            throw new ValidationException(
                "Dados inválidos: {$e->getMessage()}",
                0,
                $e
            );
        } catch (HttpException $e) {
            $this->logger->error('Falha HTTP ao emitir DPS: {msg}', ['msg' => $e->getMessage()]);
            throw new ServiceException(
                "Falha ao comunicar com API: {$e->getMessage()}",
                0,
                $e
            );
        }
    }

    public function executarPorDecisaoJudicial(string $nfseXml): NfseResponse
    {
        try {
            $this->xsdValidator->validate($nfseXml, 'NFSe');

            $xmlAssinado = $this->xmlSigner->sign($nfseXml, 'infNFSe', 'NFSe');
            $xmlAssinado = '<?xml version="1.0" encoding="UTF-8"?>' . $xmlAssinado;

            $gzipBase64 = $this->compactarXml($xmlAssinado);

            $payload = ['xmlGZipB64' => $gzipBase64];

            $endpoint = $this->apiEndpoints->decisaoJudicialNfse();
            $response = $this->apiConnector->post($endpoint, $payload);

            return $this->processarRespostaDecisaoJudicial($response);

        } catch (DomainException $e) {
            $this->logger->warning('Validação decisão judicial falhou: {msg}', ['msg' => $e->getMessage()]);
            throw new ValidationException(
                "Dados inválidos: {$e->getMessage()}",
                0,
                $e
            );
        } catch (HttpException $e) {
            $this->logger->error('Falha HTTP ao emitir por decisão judicial: {msg}', ['msg' => $e->getMessage()]);
            throw new ServiceException(
                "Falha ao comunicar com API: {$e->getMessage()}",
                0,
                $e
            );
        } catch (\RuntimeException $e) {
            $this->logger->error('Falha ao processar XML para decisão judicial: {msg}', ['msg' => $e->getMessage()]);
            throw new ServiceException(
                "Falha ao processar XML: {$e->getMessage()}",
                0,
                $e
            );
        }
    }

    private function compactarXml(string $xml): string
    {
        $compressed = gzencode($xml);
        if ($compressed === false) {
            throw new ServiceException('Falha ao compactar XML');
        }

        return base64_encode($compressed);
    }

    /**
     * @param array<string, mixed> $response
     */
    private function processarRespostaDecisaoJudicial(array $response): NfseResponse
    {
        if (!$response['success']) {
            return new NfseResponse(
                success: false,
                mensagem: $this->extrairMensagemErro($response['data'] ?? null, 'Falha na emissão por decisão judicial'),
                dados: is_array($response['data'] ?? null) ? $response['data'] : null,
                erros: $this->extrairErros($response['data'] ?? null),
            );
        }

        $data = $response['data'] ?? [];
        $nfseXmlGzip = $data['nfseXmlGZipB64'] ?? null;

        if ($nfseXmlGzip) {
            $xml = $this->descompactarXml($nfseXmlGzip);
            $parsed = $this->nfseXmlParser->parse($xml);

            return new NfseResponse(
                success: true,
                dados: $parsed[0] ?? null,
                xml: $xml,
            );
        }

        return new NfseResponse(
            success: true,
            dados: $data,
        );
    }

    private function descompactarXml(string $gzipBase64): string
    {
        try {
            return GzipBase64Decoder::decode($gzipBase64);
        } catch (\RuntimeException $e) {
            throw new ServiceException($e->getMessage(), 0, $e);
        }
    }

    private function criarDpsFromRequest(DpsRequest $request): Dps
    {
        $documentoPrestador = null;
        if ($request->prestador->documento !== null && $request->prestador->isCnpj !== null) {
            $documentoPrestador = $request->prestador->isCnpj
                ? new Cnpj($request->prestador->documento)
                : new Cpf($request->prestador->documento);
        }
        $enderecoPrestador = $this->criarEnderecoPessoa(
            $request->prestador->logradouro,
            $request->prestador->numero,
            $request->prestador->complemento,
            $request->prestador->bairro,
            $request->prestador->codigoMunicipio,
            $request->prestador->cep,
            $request->prestador->codigoPais,
            $request->prestador->codigoPostalExterior,
            $request->prestador->nomeCidadeExterior,
            $request->prestador->estadoProvinciaExterior,
        );

        $prestador = new Prestador(
            documento: $documentoPrestador,
            inscricaoMunicipal: $request->prestador->inscricaoMunicipal,
            razaoSocial: $request->prestador->razaoSocial,
            telefone: $request->prestador->telefone ? new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Telefone($request->prestador->telefone) : null,
            email: $request->prestador->email ? new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Email($request->prestador->email) : null,
            endereco: $enderecoPrestador,
            regimeTributario: \MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeTributario::from($request->prestador->regimeTributario),
            regimeEspecialTributacao: $request->prestador->regEspTrib !== null
                ? \MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeEspecialTributacao::from((string) $request->prestador->regEspTrib)
                : \MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeEspecialTributacao::NENHUM,
            nif: $request->prestador->nif,
            caepf: $request->prestador->caepf,
            codigoNaoNif: $request->prestador->codigoNaoNif,
            regimeApuracaoSimplesNacional: $request->prestador->regApTribSN,
        );

        $tomador = null;
        if ($request->tomador !== null) {
            $documentoTomador = null;
            if ($request->tomador->documento) {
                $documentoTomador = $request->tomador->isCnpj
                    ? new Cnpj($request->tomador->documento)
                    : new Cpf($request->tomador->documento);
            }

            $tomador = new Tomador(
                documento: $documentoTomador,
                razaoSocial: $request->tomador->razaoSocial,
                telefone: $request->tomador->telefone ? new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Telefone($request->tomador->telefone) : null,
                email: $request->tomador->email ? new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Email($request->tomador->email) : null,
                endereco: $this->criarEnderecoPessoa(
                    $request->tomador->logradouro,
                    $request->tomador->numero,
                    $request->tomador->complemento,
                    $request->tomador->bairro,
                    $request->tomador->codigoMunicipio,
                    $request->tomador->cep,
                    $request->tomador->codigoPais,
                    $request->tomador->codigoPostalExterior,
                    $request->tomador->nomeCidadeExterior,
                    $request->tomador->estadoProvinciaExterior,
                ),
                nif: $request->tomador->nif,
                inscricaoMunicipal: $request->tomador->inscricaoMunicipal,
                codigoNaoNif: $request->tomador->codigoNaoNif,
                caepf: $request->tomador->caepf,
            );
        }

        $intermediario = null;
        if ($request->intermediario !== null) {
            $i = $request->intermediario;
            $documentoIntermediario = null;
            if ($i->documento) {
                $documentoIntermediario = $i->isCnpj
                    ? new Cnpj($i->documento)
                    : new Cpf($i->documento);
            }

            $intermediario = new Intermediario(
                documento: $documentoIntermediario,
                razaoSocial: $i->razaoSocial,
                inscricaoMunicipal: $i->inscricaoMunicipal,
                telefone: $i->telefone ? new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Telefone($i->telefone) : null,
                email: $i->email ? new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Email($i->email) : null,
                endereco: $this->criarEnderecoPessoa(
                    $i->logradouro,
                    $i->numero,
                    $i->complemento,
                    $i->bairro,
                    $i->codigoMunicipio,
                    $i->cep,
                    $i->codigoPais,
                    $i->codigoPostalExterior,
                    $i->nomeCidadeExterior,
                    $i->estadoProvinciaExterior,
                ),
                nif: $i->nif,
                codigoNaoNif: $i->codigoNaoNif,
                caepf: $i->caepf,
            );
        }

        $obra = null;
        if ($request->servico->obra !== null) {
            $o = $request->servico->obra;
            $endObra = null;
            if ($o->endereco !== null) {
                $e = $o->endereco;
                $endExt = null;
                if ($e->endExt !== null) {
                    $endExt = new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsEnderecoExterior(
                        cEndPost: $e->endExt->cEndPost,
                        xCidade: $e->endExt->xCidade,
                        xEstProvReg: $e->endExt->xEstProvReg,
                    );
                }
                $endObra = new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsEnderecoObra(
                    cep: $e->cep,
                    endExt: $endExt,
                    xLgr: $e->xLgr,
                    nro: $e->nro,
                    xCpl: $e->xCpl,
                    xBairro: $e->xBairro,
                );
            }
            $obra = new Obra(
                inscImobFisc: $o->inscImobFisc,
                cObra: $o->cObra,
                cCIB: $o->cCIB !== null ? new CodigoCIB($o->cCIB) : null,
                endereco: $endObra,
            );
        }

        $servico = new Servico(
            discriminacao: $request->servico->discriminacao,
            codigoTributacao: $request->servico->codigoTributacao,
            valorServicos: new Money($request->servico->valorServicos),
            descontoIncondicionado: $request->servico->descontoIncondicionado !== null ? new Money($request->servico->descontoIncondicionado) : null,
            descontoCondicionado: $request->servico->descontoCondicionado !== null ? new Money($request->servico->descontoCondicionado) : null,
            aliquotaIss: $request->servico->aliquotaIss,
            localPrestacao: $request->servico->codigoMunicipioPrestacao !== null ? new CodigoMunicipio($request->servico->codigoMunicipioPrestacao) : null,
            codigoNbs: $request->servico->codigoNbs,
            obra: $obra,
            tribISSQN: $request->servico->tribISSQN !== null ? TributacaoIssqn::from($request->servico->tribISSQN) : TributacaoIssqn::OPERACAO_TRIBUTAVEL,
            tpRetISSQN: $request->servico->tpRetISSQN !== null ? TipoRetencaoIssqn::from($request->servico->tpRetISSQN) : TipoRetencaoIssqn::NAO_RETIDO,
            codigoPaisPrestacao: $request->servico->codigoPaisPrestacao,
            codigoPaisResultado: $request->servico->codigoPaisResultado,
            codigoTributacaoMunicipal: $request->servico->codigoTributacaoMunicipal,
            codigoInternoContribuinte: $request->servico->codigoInternoContribuinte,
            comExterior: $this->criarComExterior($request->servico->comExterior),
            atvEvento: $this->criarAtvEvento($request->servico->atvEvento),
            infoCompl: $this->criarInfoCompl($request->servico->infoCompl),
            documentosAjusteBc: $this->criarDocumentosAjusteBc($request->servico->documentosAjusteBc),
            percentualAjusteBcIssqn: $request->servico->percentualAjusteBcIssqn,
            valorAjusteBcIssqn: $request->servico->valorAjusteBcIssqn,
            valorAjusteBcIbsCbsComExt: $request->servico->valorAjusteBcIbsCbsComExt,
            tipoImunidade: $request->servico->tipoImunidade,
            exigSusp: $this->criarExigSusp($request->servico->exigSusp),
            beneficioMunicipal: $this->criarBeneficioMunicipal($request->servico->beneficioMunicipal),
            tribFederal: $this->criarTribFederal($request->servico->tribFederal),
            totTribTipo: $request->servico->totTribTipo,
            pTotTribFed: $request->servico->pTotTribFed,
            pTotTribEst: $request->servico->pTotTribEst,
            pTotTribMun: $request->servico->pTotTribMun,
            indTotTrib: $request->servico->indTotTrib,
            pTotTribSN: $request->servico->pTotTribSN,
            vTotTribFed: $request->servico->vTotTribFed,
            vTotTribEst: $request->servico->vTotTribEst,
            vTotTribMun: $request->servico->vTotTribMun,
        );

        $substituicao = null;
        if ($request->substituicao !== null) {
            $substituicao = new Substituicao(
                chaveSubstituida: new ChaveAcesso($request->substituicao->chaveSubstituida),
                codigoMotivo: $request->substituicao->codigoMotivo,
                descricaoMotivo: $request->substituicao->descricaoMotivo,
            );
        }

        $dest = null;
        if ($request->dest !== null) {
            $d = $request->dest;
            $docDest = null;
            if ($d->cnpj) {
                $docDest = new Cnpj($d->cnpj);
            } elseif ($d->cpf) {
                $docDest = new Cpf($d->cpf);
            }

            $endDest = $this->criarEnderecoPessoa(
                $d->logradouro,
                $d->numero,
                $d->complemento,
                $d->bairro,
                $d->codigoMunicipio,
                $d->cep,
                $d->codigoPais,
                $d->codigoPostalExterior,
                $d->nomeCidadeExterior,
                $d->estadoProvinciaExterior,
            );

            $dest = new IbsCbsDest(
                cnpj: $docDest instanceof Cnpj ? $docDest : null,
                cpf: $docDest instanceof Cpf ? $docDest : null,
                nif: $d->nif ? new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Nif($d->nif) : null,
                codigoNaoNif: $d->codigoNaoNif,
                xNome: $d->xNome,
                endereco: $endDest,
                fone: $d->fone,
                email: $d->email,
            );
        }

        $ibscbs = null;
        if ($request->ibscbs !== null) {
            $req = $request->ibscbs;

            $tribRegular = null;
            if ($req->tribRegular !== null) {
                $tribRegular = new IbsCbsTribRegular(
                    cstReg: new CodigoSituacaoTributaria($req->tribRegular->cstReg),
                    cClassTribReg: new CodigoClassificacaoTributaria($req->tribRegular->cClassTribReg),
                );
            }

            $diferimento = null;
            if ($req->diferimento !== null) {
                $diferimento = new IbsCbsDiferimento(
                    pDifUF: $req->diferimento->pDifUF,
                    pDifMun: $req->diferimento->pDifMun,
                    pDifCBS: $req->diferimento->pDifCBS,
                );
            }

            $refNFSeList = null;
            if ($req->refNFSeList !== null) {
                $refNFSeList = array_map(
                    fn (string $chave) => new ChaveAcesso($chave),
                    $req->refNFSeList,
                );
            }

            $imovel = $req->imovel !== null ? $this->criarImovel($req->imovel) : null;

            $bensMoveis = $req->bensMoveis !== null
                ? array_map(
                    fn ($b) => new IbsCbsBemMovel(
                        cNCMBemMovel: $b->cNCMBemMovel,
                        xNCMBemMovel: $b->xNCMBemMovel,
                        qtdNCMBemMovel: $b->qtdNCMBemMovel,
                    ),
                    $req->bensMoveis,
                )
                : null;

            $ibscbs = new IbsCbsInfo(
                cst: new CodigoSituacaoTributaria($req->cst),
                cClassTrib: new CodigoClassificacaoTributaria($req->cClassTrib),
                cIndOp: $req->cIndOp !== null ? new CodigoIndicadorOperacao($req->cIndOp) : null,
                indFinal: $req->indFinal !== null ? IndicadorFinal::from($req->indFinal) : null,
                tpOper: $req->tpOper !== null ? TipoOperacao::from($req->tpOper) : null,
                tpEnteGov: $req->tpEnteGov !== null ? TipoEnteGovernamental::from($req->tpEnteGov) : null,
                cCredPres: $req->cCredPres !== null ? new CodigoCreditoPresumido($req->cCredPres) : null,
                tribRegular: $tribRegular,
                diferimento: $diferimento,
                refNFSeList: $refNFSeList,
                imovel: $imovel,
                bensMoveis: $bensMoveis,
                informarGrupoTributacao: $req->informarGIBSCBS,
                condominios: $this->criarCondominios($req->condominios),
            );
        }

        return new Dps(
            tipoAmbiente: TipoAmbiente::from($request->tipoAmbiente),
            dataEmissao: new \DateTimeImmutable($request->dataEmissao),
            versaoAplicacao: $request->versaoAplicacao,
            serie: $request->serie,
            numero: $request->numero,
            dataCompetencia: new \DateTimeImmutable($request->dataCompetencia),
            tipoEmissao: TipoEmitente::from($request->tipoEmissao),
            codigoMunicipioEmissor: new CodigoMunicipio($request->codigoMunicipioEmissor),
            prestador: $prestador,
            tomador: $tomador,
            servico: $servico,
            indDest: IndicadorDestinacao::from($request->indDest),
            dest: $dest,
            intermediario: $intermediario,
            substituicao: $substituicao,
            ibscbs: $ibscbs,
            cMotivoEmisTI: $request->cMotivoEmisTI !== null ? MotivoEmissaoTI::from($request->cMotivoEmisTI) : null,
            finNFSe: FinalidadeNfse::from($request->finNFSe),
        );
    }

    private function criarCondominios(?\MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsCondominioRequest $req): ?IbsCbsCondominio
    {
        if ($req === null) {
            return null;
        }

        return new IbsCbsCondominio(
            dVencOrig: new \DateTimeImmutable($req->dVencOrig),
            cobrancas: array_map(
                fn ($c) => new IbsCbsCobrancaCondominio(
                    tpCobranca: TipoCobrancaCondominio::from($c->tpCobranca),
                    vCobranca: $c->vCobranca,
                    xTpCobranca: $c->xTpCobranca,
                    detalhes: array_map(
                        fn ($d) => new IbsCbsDetCobrancaCondominio(
                            tpDetCobranca: TipoDetalheCobrancaCondominio::from($d->tpDetCobranca),
                            vDetCobranca: $d->vDetCobranca,
                            xTpDetCobranca: $d->xTpDetCobranca,
                        ),
                        $c->detalhes,
                    ),
                ),
                $req->cobrancas,
            ),
            descontos: array_map(
                fn ($d) => new IbsCbsDescontoCondominio(
                    tpDesconto: TipoDescontoCondominio::from($d->tpDesconto),
                    vDesconto: $d->vDesconto,
                    xTpDesconto: $d->xTpDesconto,
                ),
                $req->descontos,
            ),
        );
    }

    private function criarImovel(\MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsImovelRequest $req): IbsCbsImovel
    {
        $locacao = null;
        if ($req->locacao !== null) {
            $l = $req->locacao;
            $locacao = new IbsCbsLocacaoImovel(
                pCopropriedade: $l->pCopropriedade,
                vTotOper: $l->vTotOper,
                vDescIncondTot: $l->vDescIncondTot,
                vDescCondTot: $l->vDescCondTot,
                dVencOrig: $l->dVencOrig !== null ? new \DateTimeImmutable($l->dVencOrig) : null,
            );
        }

        $unidades = array_map(
            fn ($u) => new IbsCbsUnidadeImobiliaria(
                inscImobFisc: $u->inscImobFisc,
                cCIB: $u->cCIB !== null ? new CodigoCIB($u->cCIB) : null,
                endereco: $u->endereco !== null
                    ? new IbsCbsEnderecoImovel(
                        cep: $u->endereco->cep,
                        xLgr: $u->endereco->xLgr,
                        nro: $u->endereco->nro,
                        xCpl: $u->endereco->xCpl,
                        xBairro: $u->endereco->xBairro,
                    )
                    : null,
                ajustes: array_map(
                    fn ($a) => new IbsCbsAjusteBCLocImoveis(
                        tpAjusteBCLocImoveis: TipoAjusteBCLocImoveis::from($a->tpAjusteBCLocImoveis),
                        vAjusteBCLocImoveis: $a->vAjusteBCLocImoveis,
                        xTpAjusteBCLocImoveis: $a->xTpAjusteBCLocImoveis,
                    ),
                    $u->ajustes,
                ),
            ),
            $req->unidades,
        );

        return new IbsCbsImovel(
            cMun: new CodigoMunicipio($req->cMun),
            locacao: $locacao,
            unidades: $unidades,
        );
    }

    private function criarComExterior(?\MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ComExteriorRequest $req): ?\MarcelaBeh\EmissorNfseNacional\Domain\Entity\ComExterior
    {
        if ($req === null) {
            return null;
        }

        return new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\ComExterior(
            modoPrestacao: $this->exigir($req->modoPrestacao, 'mdPrestacao'),
            vinculoPrestador: $this->exigir($req->vinculoPrestador, 'vincPrest'),
            codigoMoeda: $this->exigir($req->codigoMoeda, 'tpMoeda'),
            mecanismoApoioPrestador: $this->exigir($req->mecanismoApoioPrestador, 'mecAFComexP'),
            mecanismoApoioTomador: $this->exigir($req->mecanismoApoioTomador, 'mecAFComexT'),
            movimentacaoTemporaria: $this->exigir($req->movimentacaoTemporaria, 'movTempBens'),
            enviarMDIC: $this->exigir($req->enviarMDIC, 'mdic'),
            numeroFatura: $req->numeroFatura,
            valorFatura: $req->valorFatura,
            numeroDeclaracaoUnicaImportacao: $req->numeroDeclaracaoUnicaImportacao,
            numeroDeclaracaoUnicaExportacao: $req->numeroDeclaracaoUnicaExportacao,
            numeroContratoCambio: $req->numeroContratoCambio,
        );
    }

    /**
     * Garante que um campo obrigatório do XSD foi informado pelo cliente.
     * A biblioteca nunca presume valores fiscais - ausência é erro, não default.
     *
     * @template T
     * @param T|null $valor
     * @return T
     */
    private function exigir(mixed $valor, string $campo): mixed
    {
        if ($valor === null) {
            throw new \InvalidArgumentException(
                "{$campo} é obrigatório e não pode ser presumido pela biblioteca"
            );
        }

        return $valor;
    }

    private function criarAtvEvento(?\MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\AtvEventoRequest $req): ?\MarcelaBeh\EmissorNfseNacional\Domain\Entity\AtvEvento
    {
        if ($req === null) {
            return null;
        }

        // Campos obrigatórios do XSD (TCAtvEvento e TCEnderObraEvento): sem presunção.
        $endereco = null;
        if ($req->endereco !== null) {
            $endExt = null;
            if ($req->endereco->codigoPais !== null) {
                $endExt = new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsEnderecoExterior(
                    cEndPost: $this->exigir($req->endereco->codigoPostalExterior, 'cEndPost'),
                    xCidade: $this->exigir($req->endereco->nomeCidadeExterior, 'xCidade'),
                    xEstProvReg: $this->exigir($req->endereco->estadoProvinciaExterior, 'xEstProvReg'),
                );
            }
            $endereco = new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsEnderecoObra(
                cep: $req->endereco->codigoPais === null ? ($req->endereco->cep ?? null) : null,
                endExt: $endExt,
                xLgr: $this->exigir($req->endereco->logradouro, 'xLgr'),
                nro: $this->exigir($req->endereco->numero, 'nro'),
                xBairro: $this->exigir($req->endereco->bairro, 'xBairro'),
                xCpl: $req->endereco->complemento,
            );
        }

        if ($req->identificacaoEvento === null && $endereco === null) {
            throw new \InvalidArgumentException('Atividade/Evento deve informar identificacaoEvento ou endereco');
        }

        return new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\AtvEvento(
            descricao: $this->exigir($req->descricao, 'xNome (atvEvento)'),
            dataInicio: new \DateTimeImmutable($this->exigir($req->dataInicio, 'dtIni')),
            dataFim: new \DateTimeImmutable($this->exigir($req->dataFim, 'dtFim')),
            identificacaoEvento: $req->identificacaoEvento,
            endereco: $endereco,
            cMun: $req->codigoMunicipio !== null ? new CodigoMunicipio($req->codigoMunicipio) : null,
        );
    }

    private function criarInfoCompl(?\MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\InfoComplRequest $req): ?\MarcelaBeh\EmissorNfseNacional\Domain\Entity\InfoCompl
    {
        if ($req === null) {
            return null;
        }

        return new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\InfoCompl(
            idDocTecnico: $req->idDocTecnico,
            docReferencia: $req->docReferencia,
            numeroPedido: $req->numeroPedido,
            itensPedido: $req->itensPedido,
            infoComplementar: $req->infoComplementar,
        );
    }

    /**
     * @param \MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\DocAjusteBCRequest[]|null $reqs
     * @return array<int, DocAjusteBC>|null
     */
    private function criarDocumentosAjusteBc(?array $reqs): ?array
    {
        if ($reqs === null) {
            return null;
        }

        // Campos obrigatórios do XSD (TCDocAjusteBC): a lib não presume tipo de ajuste,
        // tipo de documento nem valores fiscais. O DpsValidator já rejeita ausências.
        return array_map(
            fn ($d) => new DocAjusteBC(
                tpAjusteBC: TipoAjusteBC::from($this->exigir($d->tpAjusteBC, 'tpAjusteBC')),
                vTotDoc: $this->exigir($d->vTotDoc, 'vTotDoc'),
                vAjusteAplic: $this->exigir($d->vAjusteAplic, 'vAjusteAplic'),
                tipoDocumento: $this->exigir($d->tipoDocumento, 'tipoDocumento (docAjusteBC)'),
                xTpAjusteBC: $d->xTpAjusteBC,
                dtEmiDoc: $d->dtEmiDoc !== null ? new \DateTimeImmutable($d->dtEmiDoc) : null,
                dtCompDoc: $d->dtCompDoc !== null ? new \DateTimeImmutable($d->dtCompDoc) : null,
                fornec: $d->fornec !== null
                    ? new IbsCbsFornecedor(
                        cnpj: $d->fornec->cnpj !== null ? new Cnpj($d->fornec->cnpj) : null,
                        cpf: $d->fornec->cpf !== null ? new Cpf($d->fornec->cpf) : null,
                        nif: $d->fornec->nif !== null ? new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Nif($d->fornec->nif) : null,
                        codigoNaoNif: $d->fornec->codigoNaoNif,
                        xNome: $d->fornec->xNome,
                    )
                    : null,
                tipoChaveDFe: $d->tipoChaveDFe,
                xTipoChaveDFe: $d->xTipoChaveDFe,
                chaveDFe: $d->chaveDFe,
                cMunDocFiscal: $d->cMunDocFiscal,
                nDocFiscal: $d->nDocFiscal,
                xDocFiscal: $d->xDocFiscal,
                nDoc: $d->nDoc,
                xDoc: $d->xDoc,
            ),
            $reqs,
        );
    }

    private function criarExigSusp(?\MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ExigSuspRequest $req): ?\MarcelaBeh\EmissorNfseNacional\Domain\Entity\ExigSusp
    {
        if ($req === null) {
            return null;
        }

        return new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\ExigSusp(
            tipoSuspensao: $req->tipoSuspensao,
            numeroProcesso: $req->numeroProcesso,
        );
    }

    private function criarBeneficioMunicipal(?\MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\BeneficioMunicipalRequest $req): ?\MarcelaBeh\EmissorNfseNacional\Domain\Entity\BeneficioMunicipal
    {
        if ($req === null) {
            return null;
        }

        return new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\BeneficioMunicipal(
            numeroBeneficio: $req->numeroBeneficio,
            valorReducaoBC: $req->valorReducaoBC,
            percentualReducaoBC: $req->percentualReducaoBC,
        );
    }

    private function criarTribFederal(?\MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\TribFederalRequest $req): ?\MarcelaBeh\EmissorNfseNacional\Domain\Entity\TribFederal
    {
        if ($req === null) {
            return null;
        }

        return new \MarcelaBeh\EmissorNfseNacional\Domain\Entity\TribFederal(
            pisCofinsCst: $req->pisCofinsCst,
            pisCofinsTipo: $req->pisCofinsTipo,
            pisCofinsAliquotaPis: $req->pisCofinsAliquotaPis,
            pisCofinsAliquotaCofins: $req->pisCofinsAliquotaCofins,
            valorRetidoCP: $req->valorRetidoCP,
            valorRetidoIRRF: $req->valorRetidoIRRF,
            valorRetidoCSLL: $req->valorRetidoCSLL,
            pisCofinsBaseCalculo: $req->pisCofinsBaseCalculo,
            valorPis: $req->valorPis,
            valorCofins: $req->valorCofins,
        );
    }

    /**
     * Constrói o Endereco de tomador/intermediário apenas quando algum dado de endereço
     * foi informado. O grupo <end> é opcional no XSD (TCInfoPessoa/end, minOccurs=0); na
     * ausência total de dados retorna null para que o builder omita o grupo.
     */
    private function criarEnderecoPessoa(
        ?string $logradouro,
        ?string $numero,
        ?string $complemento,
        ?string $bairro,
        ?string $codigoMunicipio,
        ?string $cep,
        ?string $codigoPais = null,
        ?string $codigoPostalExterior = null,
        ?string $nomeCidadeExterior = null,
        ?string $estadoProvinciaExterior = null,
    ): ?Endereco {
        $temEndereco = ($logradouro !== null && $logradouro !== '')
            || ($cep !== null && $cep !== '')
            || ($codigoPais !== null && $codigoPais !== '');

        if (!$temEndereco) {
            return null;
        }

        $ehExterior = $codigoPais !== null;

        return new Endereco(
            logradouro: $this->exigir($logradouro, 'xLgr'),
            numero: $this->exigir($numero, 'nro'),
            complemento: $complemento,
            bairro: $this->exigir($bairro, 'xBairro'),
            codigoMunicipio: $ehExterior ? null : new CodigoMunicipio($this->exigir($codigoMunicipio, 'cMun')),
            cep: $ehExterior ? null : new Cep($this->exigir($cep, 'CEP')),
            codigoPais: $codigoPais,
            codigoPostalExterior: $codigoPostalExterior,
            nomeCidadeExterior: $nomeCidadeExterior,
            estadoProvinciaExterior: $estadoProvinciaExterior,
        );
    }

    /**
     * @param array<string, mixed> $response
     */
    private function processarResposta(array $response, Dps $dps): NfseResponse
    {
        if (!$response['success']) {
            return new NfseResponse(
                success: false,
                mensagem: $this->extrairMensagemErro($response['data'] ?? null, 'Erro ao emitir DPS'),
                dados: is_array($response['data']) ? $response['data'] : null,
                erros: $this->extrairErros($response['data'] ?? null),
            );
        }

        $data = $response['data'];
        $xmlParsed = null;
        $divergencias = [];

        // A SEFIN já autorizou a NFS-e: nada do que se confere daqui em diante pode virar exceção, porque ela
        // esconderia uma nota que existe (e levaria o chamador a reenviar a DPS). Os problemas vão para `divergencias`.
        if (is_string($data) && $data !== '') {
            try {
                $parsedList = $this->nfseXmlParser->parse($data);
            } catch (\Throwable $e) {
                $parsedList = [];
                $divergencias[] = "A resposta da SEFIN não pôde ser lida: {$e->getMessage()}";
            }

            if (!empty($parsedList)) {
                $xmlParsed = $parsedList[0];
                array_push($divergencias, ...$this->conferirIbscbsDaResposta($dps, $xmlParsed));
            }
        }

        // Usa os dados REAIS da NFS-e autorizada (parseados da resposta da SEFIN): a chave de
        // acesso definitiva e o número da NFS-e (nNFSe). A chave só existe depois da autorização;
        // sem o XML da resposta ela permanece null, nunca é inventada a partir da DPS.
        $chaveReal = null;
        $numeroNfse = null;
        if (is_array($xmlParsed)) {
            // O atributo Id do infNFSe segue TSIdNFSe: "NFS" + 50 posições (53 no total), com
            // letras só na inscrição federal e no código aleatório (ChaveAcesso::FORMATO). Só extrai a chave quando o
            // formato confere; id malformado não vira chave inválida silenciosa.
            $chaveReal = ChaveAcesso::doIdNfse($xmlParsed['id'] ?? null);
            $numero = $xmlParsed['numero'] ?? null;
            $numeroNfse = is_string($numero) && $numero !== '' ? $numero : null;
        }

        return new NfseResponse(
            success: true,
            chaveAcesso: $chaveReal,
            numero: $numeroNfse,
            dados: is_array($data) ? $data : null,
            xml: is_string($data) ? $data : null,
            alertas: $this->extrairAlertas($response['alertas'] ?? null),
            divergencias: $divergencias,
        );
    }

    /**
     * Confere o grupo IBSCBS da NFS-e autorizada com a DPS enviada. Sem grupo de tributação IBS/CBS na DPS
     * (ind_gIBSCBS = 0) não há valores a conferir: as RNs vedam a maioria dos campos do grupo, então não se exige nem se
     * valida o grupo IBSCBS da resposta. Com grupo de tributação, a resposta deve trazer o grupo IBSCBS, e a ausência é
     * divergência, não silêncio.
     *
     * @param array<string, mixed> $xmlParsed
     * @return list<string>
     */
    private function conferirIbscbsDaResposta(Dps $dps, array $xmlParsed): array
    {
        $ibscbs = $dps->getIbscbs();
        if ($ibscbs === null || !$ibscbs->temGrupoTributacao()) {
            return [];
        }

        $respIbscbs = $xmlParsed['ibscbs'] ?? null;
        if (!is_array($respIbscbs)) {
            return ['A resposta da SEFIN não contém o grupo IBSCBS apesar de a DPS tê-lo enviado'];
        }

        try {
            return $this->ibscbsResponseValidator->divergencias($this->buildIbsDataFromDps($dps), $respIbscbs);
        } catch (\Throwable $e) {
            return ["A conferência do IBS/CBS da resposta da SEFIN falhou: {$e->getMessage()}"];
        }
    }

    /**
     * Normaliza os `alertas[]` da SEFIN (código, descrição e complemento). Aceita os nomes dos campos
     * em minúsculas (contrato OpenAPI) e capitalizados (`Codigo`/`Descricao`, como a SEFIN devolve
     * os erros na prática). Item sem descrição é ignorado: não há o que mostrar.
     *
     * @return list<array{codigo: string|null, descricao: string, complemento: string|null}>
     */
    private function extrairAlertas(mixed $alertas): array
    {
        if (!is_array($alertas)) {
            return [];
        }

        $resultado = [];
        foreach ($alertas as $alerta) {
            if (!is_array($alerta)) {
                continue;
            }
            $codigo = $alerta['codigo'] ?? $alerta['Codigo'] ?? null;
            $descricao = $alerta['descricao'] ?? $alerta['Descricao'] ?? null;
            $complemento = $alerta['complemento'] ?? $alerta['Complemento'] ?? null;
            if (is_string($descricao) && $descricao !== '') {
                $resultado[] = [
                    'codigo' => is_string($codigo) && $codigo !== '' ? $codigo : null,
                    'descricao' => $descricao,
                    'complemento' => is_string($complemento) && $complemento !== '' ? $complemento : null,
                ];
            }
        }

        return $resultado;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildIbsDataFromDps(Dps $dps): array
    {
        $ibscbs = $dps->getIbscbs();
        if ($ibscbs === null) {
            return [];
        }

        $data = [
            'tpEnteGov' => $ibscbs->getTpEnteGov()?->value,
            'cClassTrib' => $ibscbs->getCClassTrib()->getCodigo(),
            'cCredPres' => $ibscbs->getCCredPres()?->getCodigo(),
            'vServ' => (string) $dps->getServico()->getValorServicos()->getValue(),
        ];

        if ($ibscbs->getDiferimento() !== null) {
            $data['diferimento'] = [
                'pDifUF' => $ibscbs->getDiferimento()->getPDifUF(),
                'pDifMun' => $ibscbs->getDiferimento()->getPDifMun(),
                'pDifCBS' => $ibscbs->getDiferimento()->getPDifCBS(),
            ];
        }

        // Documentos de ajuste que repercutem no IBS/CBS (tpAjusteBC 101 a 105 e 199).
        $somaAjusteIbsCbs = 0.0;
        $temAjusteIbsCbs = false;
        foreach ($dps->getServico()->getDocumentosAjusteBc() ?? [] as $doc) {
            if ($doc->getTpAjusteBC()->ajustaBaseIbsCbs()) {
                $temAjusteIbsCbs = true;
                $somaAjusteIbsCbs += (float) $doc->getVAjusteAplic();
            }
        }
        $data['temAjusteIbsCbs'] = $temAjusteIbsCbs;
        $data['somaAjusteIbsCbs'] = round($somaAjusteIbsCbs, 2);

        // Ajustes da locação de imóveis: soma de gAjusteBCLocImoveis x percentual de copropriedade.
        $somaAjusteLocImoveis = 0.0;
        $temAjusteLocImoveis = false;
        $imovel = $ibscbs->getImovel();
        if ($imovel !== null) {
            $fator = $imovel->getLocacao() !== null ? (float) $imovel->getLocacao()->getPCopropriedade() / 100 : 0.0;
            foreach ($imovel->getUnidades() as $unidade) {
                foreach ($unidade->getAjustes() as $ajuste) {
                    $temAjusteLocImoveis = true;
                    $somaAjusteLocImoveis += (float) $ajuste->getVAjusteBCLocImoveis() * $fator;
                }
            }
        }
        $data['temAjusteLocImoveis'] = $temAjusteLocImoveis;
        $data['somaAjusteLocImoveis'] = round($somaAjusteLocImoveis, 2);

        return $data;
    }
}
