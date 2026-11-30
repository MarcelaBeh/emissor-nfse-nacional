<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Builder;

use MarcelaBeh\EmissorNfseNacional\Domain\Entity\DocAjusteBC;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Dps;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Endereco;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsCondominio;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsDest;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsFornecedor;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsImovel;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsInfo;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsUnidadeImobiliaria;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Intermediario;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Prestador;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Servico;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Substituicao;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Tomador;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoEmitente;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\ChaveAcesso;
use NFePHP\Common\DOMImproved as Dom;

class DpsXmlBuilder implements Contract\XmlBuilderInterface
{
    private Dom $dom;

    public function __construct()
    {
        $this->dom = new Dom('1.0', 'UTF-8');
        $this->dom->preserveWhiteSpace = false;
        $this->dom->formatOutput = false;
    }

    #[\Override]
    public function build(object $entity): string
    {
        if (!$entity instanceof Dps) {
            throw new \InvalidArgumentException('Entity must be an instance of Dps');
        }

        $this->reset();

        $dpsNode = $this->dom->createElement('DPS');
        $dpsNode->setAttribute('versao', $entity->getVersao()->value);
        $dpsNode->setAttribute('xmlns', 'http://www.sped.fazenda.gov.br/nfse');

        $infDpsNode = $this->dom->createElement('infDPS');
        $idDps = $entity->getIdDps();
        if ($idDps === null) {
            throw new \InvalidArgumentException('DPS must have an Id (call gerarIdDps() before building the XML)');
        }
        $infDpsNode->setAttribute('Id', $idDps);

        $this->addChild($infDpsNode, 'tpAmb', $entity->getTipoAmbiente()->value);
        $this->addChild($infDpsNode, 'dhEmi', $entity->getDataEmissao()->format('Y-m-d\TH:i:sP'));
        $this->addChild($infDpsNode, 'verAplic', $entity->getVersaoAplicacao());
        $this->addChild($infDpsNode, 'serie', sprintf('%05d', $entity->getSerie()));
        $this->addChild($infDpsNode, 'nDPS', $entity->getNumero());
        $this->addChild($infDpsNode, 'dCompet', $entity->getDataCompetencia()->format('Y-m-d'));
        $this->addChild($infDpsNode, 'tpEmit', $entity->getTipoEmitente()->value);

        if ($entity->getCMotivoEmisTI() !== null) {
            $this->addChild($infDpsNode, 'cMotivoEmisTI', (string) $entity->getCMotivoEmisTI()->value);
        }

        // NT 009: finNFSe passou de IBSCBS para infDPS e é obrigatório mesmo sem o grupo IBSCBS.
        $this->addChild($infDpsNode, 'finNFSe', $entity->getFinNFSe()->value);

        $this->addChild($infDpsNode, 'cLocEmi', $entity->getCodigoMunicipioEmissor()->getCodigo());

        if ($entity->getSubstituicao() !== null) {
            $this->buildSubstituicao($infDpsNode, $entity->getSubstituicao());
        }

        $prestadorEhEmitente = $entity->getTipoEmitente() === TipoEmitente::PRESTADOR;
        $this->buildPrestador($infDpsNode, $entity->getPrestador(), $prestadorEhEmitente);

        if ($entity->getTomador() !== null) {
            $this->buildPessoa($infDpsNode, $entity->getTomador(), 'toma');
        }

        $this->addChild($infDpsNode, 'indDest', $entity->getIndDest()->value, true);

        if ($entity->getDest() !== null) {
            $this->buildDest($infDpsNode, $entity->getDest());
        }

        if ($entity->getIntermediario() !== null) {
            $this->buildPessoa($infDpsNode, $entity->getIntermediario(), 'interm');
        }

        $this->buildServico($infDpsNode, $entity->getServico());

        $this->buildValores($infDpsNode, $entity->getServico());

        if ($entity->getIbsCbs() !== null) {
            $this->buildIbscbs($infDpsNode, $entity->getIbsCbs());
        }

        $dpsNode->appendChild($infDpsNode);
        $this->dom->appendChild($dpsNode);

        $xml = $this->dom->saveXML();
        if ($xml === false) {
            throw new \RuntimeException('Failed to generate XML');
        }

        return $xml;
    }

    private function reset(): void
    {
        $this->dom = new Dom('1.0', 'UTF-8');
        $this->dom->preserveWhiteSpace = false;
        $this->dom->formatOutput = false;
    }

    private function addChild(\DOMNode $parent, string $name, mixed $value, bool $required = true): ?\DOMElement
    {
        if (!$required && ($value === null || $value === '')) {
            return null;
        }

        $element = $this->dom->createElement($name, htmlspecialchars((string) $value));
        $parent->appendChild($element);

        return $element;
    }

    private function buildSubstituicao(\DOMNode $parent, Substituicao $substituicao): void
    {
        $substNode = $this->dom->createElement('subst');
        $parent->appendChild($substNode);

        $this->addChild($substNode, 'chSubstda', $substituicao->getChaveSubstituida()->getChave(), true);
        $this->addChild($substNode, 'cMotivo', $substituicao->getCodigoMotivo(), true);
        $this->addChild($substNode, 'xMotivo', $substituicao->getDescricaoMotivo(), false);
    }

    private function buildPrestador(\DOMNode $parent, Prestador $prestador, bool $prestadorEhEmitente): void
    {
        $prestNode = $this->dom->createElement('prest');
        $parent->appendChild($prestNode);

        // XSD TCInfoPrestador: choice CNPJ | CPF | NIF | cNaoNIF (exatamente um)
        if ($prestador->getCnpj()) {
            $this->addChild($prestNode, 'CNPJ', $prestador->getCnpj()->getNumero(), false);
        } elseif ($prestador->getCpf()) {
            $this->addChild($prestNode, 'CPF', $prestador->getCpf()->getNumero(), false);
        } elseif ($prestador->getNif()) {
            $this->addChild($prestNode, 'NIF', $prestador->getNif(), false);
        } elseif ($prestador->getCodigoNaoNif() !== null) {
            $this->addChild($prestNode, 'cNaoNIF', $prestador->getCodigoNaoNif(), false);
        }

        if ($prestador->getCaepf()) {
            $this->addChild($prestNode, 'CAEPF', $prestador->getCaepf(), false);
        }

        if ($prestador->getInscricaoMunicipal()) {
            $this->addChild($prestNode, 'IM', $prestador->getInscricaoMunicipal(), false);
        }


        if (!$prestadorEhEmitente) {
            $this->addChild($prestNode, 'xNome', $prestador->getRazaoSocial(), false);

            $endereco = $prestador->getEndereco();
            if ($endereco !== null) {
                $this->buildEndereco($prestNode, $endereco);
            }
        }

        if ($prestador->getTelefone()) {
            $this->addChild($prestNode, 'fone', $prestador->getTelefone()->getNumero(), false);
        }

        if ($prestador->getEmail()) {
            $this->addChild($prestNode, 'email', $prestador->getEmail()->getEmail(), false);
        }

        $regTrib = $this->dom->createElement('regTrib');
        $prestNode->appendChild($regTrib);
        $this->addChild($regTrib, 'opSimpNac', (string) $prestador->getRegimeTributario()->value, true);
        if ($prestador->getRegimeApuracaoSimplesNacional() !== null) {
            $this->addChild($regTrib, 'regApTribSN', (string) $prestador->getRegimeApuracaoSimplesNacional(), false);
        }
        $this->addChild($regTrib, 'regEspTrib', $prestador->getRegimeEspecialTributacao()->value, true);
    }

    private function buildPessoa(\DOMNode $parent, Tomador|Intermediario $pessoa, string $tagName): void
    {
        $node = $this->dom->createElement($tagName);
        $parent->appendChild($node);

        // XSD TCInfoPessoa: choice CNPJ | CPF | NIF | cNaoNIF (exatamente um)
        if ($pessoa->getNif() !== null) {
            $this->addChild($node, 'NIF', $pessoa->getNif(), false);
        } elseif ($pessoa->getCnpj() !== null) {
            $this->addChild($node, 'CNPJ', $pessoa->getCnpj()->getNumero(), false);
        } elseif ($pessoa->getCpf() !== null) {
            $this->addChild($node, 'CPF', $pessoa->getCpf()->getNumero(), false);
        } elseif ($pessoa->getCodigoNaoNif() !== null) {
            $this->addChild($node, 'cNaoNIF', $pessoa->getCodigoNaoNif(), false);
        }

        if ($pessoa->getCaepf() !== null) {
            $this->addChild($node, 'CAEPF', $pessoa->getCaepf(), false);
        }

        if ($pessoa->getInscricaoMunicipal() !== null) {
            $this->addChild($node, 'IM', $pessoa->getInscricaoMunicipal(), false);
        }

        // xNome é opcional (TCInfoPessoa/xNome, minOccurs=0): o emitente da DPS o omite (Anexo I, E0225 e E0295).
        $this->addChild($node, 'xNome', $pessoa->getRazaoSocial(), false);

        // <end> é opcional (TCInfoPessoa/end, minOccurs=0): omite quando não informado.
        if ($pessoa->getEndereco() !== null) {
            $this->buildEndereco($node, $pessoa->getEndereco());
        }

        if ($pessoa->getTelefone()) {
            $this->addChild($node, 'fone', $pessoa->getTelefone()->getNumero(), false);
        }

        if ($pessoa->getEmail()) {
            $this->addChild($node, 'email', $pessoa->getEmail()->getEmail(), false);
        }
    }

    private function buildEndereco(\DOMNode $parent, Endereco $endereco): void
    {
        $endNode = $this->dom->createElement('end');
        $parent->appendChild($endNode);

        if ($endereco->isExterior()) {
            $extNode = $this->dom->createElement('endExt');
            $endNode->appendChild($extNode);
            $this->addChild($extNode, 'cPais', $endereco->getCodigoPais(), true);
            $this->addChild($extNode, 'cEndPost', $endereco->getCodigoPostalExterior(), true);
            $this->addChild($extNode, 'xCidade', $endereco->getNomeCidadeExterior(), true);
            $this->addChild($extNode, 'xEstProvReg', $endereco->getEstadoProvinciaExterior(), true);
        } else {
            $cMun = $endereco->getCodigoMunicipio();
            $cep = $endereco->getCep();
            $nacNode = $this->dom->createElement('endNac');
            $endNode->appendChild($nacNode);
            $this->addChild($nacNode, 'cMun', $cMun?->getCodigo(), true);
            $this->addChild($nacNode, 'CEP', $cep?->getCep(), true);
        }

        $this->addChild($endNode, 'xLgr', $endereco->getLogradouro(), true);
        $this->addChild($endNode, 'nro', $endereco->getNumero(), true);

        if ($endereco->getComplemento()) {
            $this->addChild($endNode, 'xCpl', $endereco->getComplemento(), false);
        }

        $this->addChild($endNode, 'xBairro', $endereco->getBairro(), true);
    }

    private function buildServico(\DOMNode $parent, Servico $servico): void
    {
        $servNode = $this->dom->createElement('serv');
        $parent->appendChild($servNode);

        $locPrest = $this->dom->createElement('locPrest');
        $servNode->appendChild($locPrest);
        if ($servico->getCodigoPaisPrestacao() !== null) {
            $this->addChild($locPrest, 'cPaisPrestacao', $servico->getCodigoPaisPrestacao(), true);
        } elseif ($servico->getLocalPrestacao() !== null) {
            $this->addChild($locPrest, 'cLocPrestacao', $servico->getLocalPrestacao()->getCodigo(), true);
        }

        $cServ = $this->dom->createElement('cServ');
        $servNode->appendChild($cServ);
        $this->addChild($cServ, 'cTribNac', $servico->getCodigoTributacao(), true);
        if ($servico->getCodigoTributacaoMunicipal() !== null) {
            $this->addChild($cServ, 'cTribMun', $servico->getCodigoTributacaoMunicipal(), false);
        }
        if ($servico->getCodigoNbs()) {
            $this->addChild($cServ, 'cNBS', $servico->getCodigoNbs(), false);
        }
        if ($servico->getCodigoInternoContribuinte() !== null) {
            $this->addChild($cServ, 'cIntContrib', $servico->getCodigoInternoContribuinte(), false);
        }
        // NT 009: xDescServ passou a ser o último elemento de cServ (TCCServ).
        $this->addChild($cServ, 'xDescServ', $servico->getDiscriminacao(), true);

        if ($servico->getComExterior() !== null) {
            $this->buildComExterior($servNode, $servico->getComExterior());
        }

        if ($servico->getObra() !== null) {
            $this->buildObra($servNode, $servico->getObra());
        }

        if ($servico->getAtvEvento() !== null) {
            $this->buildAtvEvento($servNode, $servico->getAtvEvento());
        }

        if ($servico->getInfoCompl() !== null) {
            $this->buildInfoCompl($servNode, $servico->getInfoCompl());
        }
    }

    private function buildComExterior(\DOMNode $parent, \MarcelaBeh\EmissorNfseNacional\Domain\Entity\ComExterior $comExt): void
    {
        $node = $this->dom->createElement('comExt');
        $parent->appendChild($node);
        $this->addChild($node, 'mdPrestacao', (string) $comExt->getModoPrestacao(), true);
        $this->addChild($node, 'vincPrest', (string) $comExt->getVinculoPrestador(), true);
        $this->addChild($node, 'tpMoeda', $comExt->getCodigoMoeda(), true);
        if ($comExt->getNumeroFatura() !== null) {
            $this->addChild($node, 'nFatura', $comExt->getNumeroFatura(), false);
        }
        if ($comExt->getValorFatura() !== null) {
            $this->addChild($node, 'vFatura', number_format($comExt->getValorFatura(), 2, '.', ''), false);
        }
        $this->addChild($node, 'mecAFComexP', $comExt->getMecanismoApoioPrestador(), true);
        $this->addChild($node, 'mecAFComexT', $comExt->getMecanismoApoioTomador(), true);
        $this->addChild($node, 'movTempBens', $comExt->getMovimentacaoTemporaria(), true);
        if ($comExt->getNumeroDeclaracaoUnicaImportacao() !== null) {
            $this->addChild($node, 'nDUIMP', $comExt->getNumeroDeclaracaoUnicaImportacao(), false);
        }
        if ($comExt->getNumeroDeclaracaoUnicaExportacao() !== null) {
            $this->addChild($node, 'nDUE', $comExt->getNumeroDeclaracaoUnicaExportacao(), false);
        }
        $this->addChild($node, 'mdic', $comExt->getEnviarMDIC(), true);
        if ($comExt->getNumeroContratoCambio() !== null) {
            $this->addChild($node, 'nContCambio', $comExt->getNumeroContratoCambio(), false);
        }
    }

    private function buildAtvEvento(\DOMNode $parent, \MarcelaBeh\EmissorNfseNacional\Domain\Entity\AtvEvento $atv): void
    {
        $node = $this->dom->createElement('atvEvento');
        $parent->appendChild($node);
        $this->addChild($node, 'xNome', $atv->getDescricao(), true);
        $this->addChild($node, 'dtIni', $atv->getDataInicio()->format('Y-m-d'), true);
        $this->addChild($node, 'dtFim', $atv->getDataFim()->format('Y-m-d'), true);
        if ($atv->getCMun() !== null) {
            $this->addChild($node, 'cMun', $atv->getCMun()->getCodigo(), false);
        }
        if ($atv->getIdentificacaoEvento() !== null) {
            $this->addChild($node, 'idAtvEvt', $atv->getIdentificacaoEvento(), true);
        } elseif ($atv->getEndereco() !== null) {
            $this->buildAtvEventoEndereco($node, $atv->getEndereco());
        }
    }

    private function buildAtvEventoEndereco(\DOMNode $parent, \MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsEnderecoObra $end): void
    {
        $endNode = $this->dom->createElement('end');
        $parent->appendChild($endNode);

        if ($end->getCep() !== null) {
            $this->addChild($endNode, 'CEP', $end->getCep(), true);
        } elseif ($end->getEndExt() !== null) {
            $ext = $end->getEndExt();
            $extNode = $this->dom->createElement('endExt');
            $endNode->appendChild($extNode);
            $this->addChild($extNode, 'cEndPost', $ext->getCEndPost(), true);
            $this->addChild($extNode, 'xCidade', $ext->getXCidade(), true);
            $this->addChild($extNode, 'xEstProvReg', $ext->getXEstProvReg(), true);
        }

        $this->addChild($endNode, 'xLgr', $end->getXLgr(), true);
        $this->addChild($endNode, 'nro', $end->getNro(), true);
        $this->addChild($endNode, 'xCpl', $end->getXCpl(), false);
        $this->addChild($endNode, 'xBairro', $end->getXBairro(), true);
    }

    private function buildInfoCompl(\DOMNode $parent, \MarcelaBeh\EmissorNfseNacional\Domain\Entity\InfoCompl $info): void
    {
        $node = $this->dom->createElement('infoCompl');
        $parent->appendChild($node);
        if ($info->getIdDocTecnico() !== null) {
            $this->addChild($node, 'idDocTec', $info->getIdDocTecnico(), false);
        }
        if ($info->getDocReferencia() !== null) {
            $this->addChild($node, 'docRef', $info->getDocReferencia(), false);
        }
        if ($info->getNumeroPedido() !== null) {
            $this->addChild($node, 'xPed', $info->getNumeroPedido(), false);
        }
        if ($info->getItensPedido() !== null) {
            $gItem = $this->dom->createElement('gItemPed');
            $node->appendChild($gItem);
            foreach ($info->getItensPedido() as $item) {
                $this->addChild($gItem, 'xItemPed', $item, true);
            }
        }
        if ($info->getInfoComplementar() !== null) {
            $this->addChild($node, 'xInfComp', $info->getInfoComplementar(), false);
        }
    }

    private function buildObra(\DOMNode $parent, \MarcelaBeh\EmissorNfseNacional\Domain\Entity\Obra $obra): void
    {
        $node = $this->dom->createElement('obra');
        $parent->appendChild($node);

        $this->addChild($node, 'inscImobFisc', $obra->getInscImobFisc(), false);

        if ($obra->getCObra() !== null) {
            $this->addChild($node, 'cObra', $obra->getCObra(), true);
        } elseif ($obra->getCCIB() !== null) {
            $this->addChild($node, 'cCIB', $obra->getCCIB()->getCodigo(), true);
        } elseif ($obra->getEndereco() !== null) {
            $this->buildObraEndereco($node, $obra->getEndereco());
        }
    }

    private function buildObraEndereco(\DOMNode $parent, \MarcelaBeh\EmissorNfseNacional\Domain\Entity\IbsCbsEnderecoObra $end): void
    {
        $endNode = $this->dom->createElement('end');
        $parent->appendChild($endNode);

        if ($end->getCEp() !== null) {
            $this->addChild($endNode, 'CEP', $end->getCEp(), true);
        } elseif ($end->getEndExt() !== null) {
            $ext = $end->getEndExt();
            $extNode = $this->dom->createElement('endExt');
            $endNode->appendChild($extNode);
            $this->addChild($extNode, 'cEndPost', $ext->getCEndPost(), true);
            $this->addChild($extNode, 'xCidade', $ext->getXCidade(), true);
            $this->addChild($extNode, 'xEstProvReg', $ext->getXEstProvReg(), true);
        }

        $this->addChild($endNode, 'xLgr', $end->getXLgr(), true);
        $this->addChild($endNode, 'nro', $end->getNro(), true);
        $this->addChild($endNode, 'xCpl', $end->getXCpl(), false);
        $this->addChild($endNode, 'xBairro', $end->getXBairro(), true);
    }

    private function buildValores(\DOMNode $parent, Servico $servico): void
    {
        $valNode = $this->dom->createElement('valores');
        $parent->appendChild($valNode);

        $vServPrest = $this->dom->createElement('vServPrest');
        $valNode->appendChild($vServPrest);
        $this->addChild($vServPrest, 'vServ', number_format($servico->getValorServicos()->getValue(), 2, '.', ''), true);

        $descIncond = $servico->getDescontoIncondicionado();
        $descCond = $servico->getDescontoCondicionado();
        if (($descIncond !== null && $descIncond->isPositive()) || ($descCond !== null && $descCond->isPositive())) {
            $desc = $this->dom->createElement('vDescCondIncond');
            $valNode->appendChild($desc);
            // Os dois elementos são opcionais no XSD e a RN E0432 rejeita vDescCond igual a zero: emite só o que é positivo.
            if ($descIncond !== null && $descIncond->isPositive()) {
                $this->addChild($desc, 'vDescIncond', number_format($descIncond->getValue(), 2, '.', ''), false);
            }
            if ($descCond !== null && $descCond->isPositive()) {
                $this->addChild($desc, 'vDescCond', number_format($descCond->getValue(), 2, '.', ''), false);
            }
        }

        if ($servico->temAjusteBC()) {
            $this->buildAjusteBC($valNode, $servico);
        }

        $tribNode = $this->dom->createElement('trib');
        $valNode->appendChild($tribNode);

        $tribMun = $this->dom->createElement('tribMun');
        $tribNode->appendChild($tribMun);
        $this->addChild($tribMun, 'tribISSQN', $servico->getTribISSQN()->value, true);
        if ($servico->getCodigoPaisResultado() !== null) {
            $this->addChild($tribMun, 'cPaisResult', $servico->getCodigoPaisResultado(), false);
        }
        if ($servico->getTipoImunidade() !== null) {
            $this->addChild($tribMun, 'tpImunidade', (string) $servico->getTipoImunidade(), false);
        }
        if ($servico->getExigSusp() !== null) {
            $this->buildExigSusp($tribMun, $servico->getExigSusp());
        }
        if ($servico->getBeneficioMunicipal() !== null) {
            $bmNode = $this->dom->createElement('BM');
            $tribMun->appendChild($bmNode);
            $this->addChild($bmNode, 'nBM', $servico->getBeneficioMunicipal()->getNumeroBeneficio(), true);
            if ($servico->getBeneficioMunicipal()->getValorReducaoBC() !== null) {
                $this->addChild($bmNode, 'vRedBCBM', number_format($servico->getBeneficioMunicipal()->getValorReducaoBC(), 2, '.', ''), false);
            } elseif ($servico->getBeneficioMunicipal()->getPercentualReducaoBC() !== null) {
                $this->addChild($bmNode, 'pRedBCBM', number_format($servico->getBeneficioMunicipal()->getPercentualReducaoBC(), 2, '.', ''), false);
            }
        }
        $this->addChild($tribMun, 'tpRetISSQN', $servico->getTpRetISSQN()->value, true);
        if ($servico->getAliquotaIss() !== null) {
            $this->addChild($tribMun, 'pAliq', number_format($servico->getAliquotaIss(), 2, '.', ''), false);
        }

        if ($servico->getTribFederal() !== null) {
            $this->buildTribFederal($tribNode, $servico->getTribFederal());
        }

        $this->buildTotTrib($tribNode, $servico);
    }

    private function buildExigSusp(\DOMNode $parent, \MarcelaBeh\EmissorNfseNacional\Domain\Entity\ExigSusp $exigSusp): void
    {
        $node = $this->dom->createElement('exigSusp');
        $parent->appendChild($node);
        $this->addChild($node, 'tpSusp', (string) $exigSusp->getTipoSuspensao(), true);
        $this->addChild($node, 'nProcesso', $exigSusp->getNumeroProcesso(), true);
    }

    private function buildTribFederal(\DOMNode $parent, \MarcelaBeh\EmissorNfseNacional\Domain\Entity\TribFederal $tribFed): void
    {
        $node = $this->dom->createElement('tribFed');
        $parent->appendChild($node);

        if ($tribFed->getPisCofinsCst() !== null || $tribFed->getPisCofinsAliquotaPis() !== null) {
            $cst = $tribFed->getPisCofinsCst();
            if ($cst === null) {
                throw new \InvalidArgumentException(
                    'CST do PIS/COFINS é obrigatório quando o grupo piscofins é emitido (TCTribOutrosPisCofins)'
                );
            }
            $pisNode = $this->dom->createElement('piscofins');
            $node->appendChild($pisNode);
            $this->addChild($pisNode, 'CST', $cst, true);
            if ($tribFed->getPisCofinsBaseCalculo() !== null) {
                $this->addChild($pisNode, 'vBCPisCofins', number_format((float) $tribFed->getPisCofinsBaseCalculo(), 2, '.', ''), false);
            }
            if ($tribFed->getPisCofinsAliquotaPis() !== null) {
                $this->addChild($pisNode, 'pAliqPis', number_format($tribFed->getPisCofinsAliquotaPis(), 2, '.', ''), false);
            }
            if ($tribFed->getPisCofinsAliquotaCofins() !== null) {
                $this->addChild($pisNode, 'pAliqCofins', number_format($tribFed->getPisCofinsAliquotaCofins(), 2, '.', ''), false);
            }
            if ($tribFed->getValorPis() !== null) {
                $this->addChild($pisNode, 'vPis', number_format((float) $tribFed->getValorPis(), 2, '.', ''), false);
            }
            if ($tribFed->getValorCofins() !== null) {
                $this->addChild($pisNode, 'vCofins', number_format((float) $tribFed->getValorCofins(), 2, '.', ''), false);
            }
            if ($tribFed->getPisCofinsTipo() !== null) {
                $this->addChild($pisNode, 'tpRetPisCofins', $tribFed->getPisCofinsTipo(), true);
            }
        }

        if ($tribFed->getValorRetidoCP() !== null) {
            $this->addChild($node, 'vRetCP', $tribFed->getValorRetidoCP(), false);
        }
        if ($tribFed->getValorRetidoIRRF() !== null) {
            $this->addChild($node, 'vRetIRRF', $tribFed->getValorRetidoIRRF(), false);
        }
        if ($tribFed->getValorRetidoCSLL() !== null) {
            $this->addChild($node, 'vRetCSLL', $tribFed->getValorRetidoCSLL(), false);
        }
    }

    /**
     * Grupo `vAjusteBC` (TCInfoAjusteBC, NT 009 item 2.3): ajuste da base de cálculo por percentual
     * OU valor padrão do ISSQN (choice opcional), seguido dos documentos de ajuste (opcional).
     */
    private function buildAjusteBC(\DOMNode $parent, Servico $servico): void
    {
        $node = $this->dom->createElement('vAjusteBC');
        $parent->appendChild($node);

        if ($servico->getPercentualAjusteBcIssqn() !== null) {
            $this->addChild($node, 'pAjusteBCISSQN', number_format($servico->getPercentualAjusteBcIssqn(), 2, '.', ''), true);
        } elseif ($servico->getValorAjusteBcIssqn() !== null) {
            $this->addChild($node, 'vAjusteBCISSQN', number_format($servico->getValorAjusteBcIssqn(), 2, '.', ''), true);
        }

        if ($servico->getDocumentosAjusteBc() !== null) {
            $this->buildDocumentosAjusteBc($node, $servico->getDocumentosAjusteBc());
        }

        if ($servico->getValorAjusteBcIbsCbsComExt() !== null) {
            $this->addChild($node, 'vAjusteBCIBSCBSComExt', number_format($servico->getValorAjusteBcIbsCbsComExt(), 2, '.', ''), true);
        }
    }

    /** @param DocAjusteBC[] $docs */
    private function buildDocumentosAjusteBc(\DOMNode $parent, array $docs): void
    {
        $lista = $this->dom->createElement('documentos');
        $parent->appendChild($lista);

        foreach ($docs as $doc) {
            $docNode = $this->dom->createElement('docAjusteBC');
            $lista->appendChild($docNode);

            $this->addChild($docNode, 'tpAjusteBC', $doc->getTpAjusteBC()->value, true);
            $this->addChild($docNode, 'xTpAjusteBC', $doc->getXTpAjusteBC(), false);
            $this->addChild($docNode, 'vTotDoc', $doc->getVTotDoc(), true);
            $this->addChild($docNode, 'vAjusteAplic', $doc->getVAjusteAplic(), true);
            $this->addChild($docNode, 'dtEmiDoc', $doc->getDtEmiDoc()?->format('Y-m-d'), false);
            $this->addChild($docNode, 'dtCompDoc', $doc->getDtCompDoc()?->format('Y-m-d'), false);

            match ($doc->getTipoDocumento()) {
                DocAjusteBC::DOC_DFE_NACIONAL => $this->buildDocDFeNacional($docNode, $doc),
                DocAjusteBC::DOC_FISCAL_OUTRO => $this->buildDocFiscalOutro($docNode, $doc),
                DocAjusteBC::DOC_OUTRO => $this->buildDocOutro($docNode, $doc),
                default => throw new \InvalidArgumentException('Tipo de documento inválido: ' . $doc->getTipoDocumento()),
            };

            if ($doc->getFornec() !== null) {
                $this->buildDocFornec($docNode, $doc->getFornec());
            }
        }
    }

    private function buildDocDFeNacional(\DOMNode $parent, DocAjusteBC $doc): void
    {
        $node = $this->dom->createElement('dFeNacional');
        $parent->appendChild($node);
        $this->addChild($node, 'tipoChaveDFe', $doc->getTipoChaveDFe(), true);
        $this->addChild($node, 'xTipoChaveDFe', $doc->getXTipoChaveDFe(), false);
        $this->addChild($node, 'chaveDFe', $doc->getChaveDFe(), true);
    }

    private function buildDocFiscalOutro(\DOMNode $parent, DocAjusteBC $doc): void
    {
        $node = $this->dom->createElement('docFiscalOutro');
        $parent->appendChild($node);
        $this->addChild($node, 'cMunDocFiscal', $doc->getCMunDocFiscal(), true);
        $this->addChild($node, 'nDocFiscal', $doc->getNDocFiscal(), true);
        $this->addChild($node, 'xDocFiscal', $doc->getXDocFiscal(), true);
    }

    private function buildDocOutro(\DOMNode $parent, DocAjusteBC $doc): void
    {
        $node = $this->dom->createElement('docOutro');
        $parent->appendChild($node);
        $this->addChild($node, 'nDoc', $doc->getNDoc(), true);
        $this->addChild($node, 'xDoc', $doc->getXDoc(), true);
    }

    private function buildDocFornec(\DOMNode $parent, IbsCbsFornecedor $fornec): void
    {
        $node = $this->dom->createElement('fornec');
        $parent->appendChild($node);

        if ($fornec->getCnpj()) {
            $this->addChild($node, 'CNPJ', $fornec->getCnpj()->getNumero(), true);
        } elseif ($fornec->getCpf()) {
            $this->addChild($node, 'CPF', $fornec->getCpf()->getNumero(), true);
        } elseif ($fornec->getNif()) {
            $this->addChild($node, 'NIF', $fornec->getNif()->getNif(), true);
        } else {
            $this->addChild($node, 'cNaoNIF', $fornec->getCodigoNaoNif(), true);
        }

        $this->addChild($node, 'xNome', $fornec->getXNome(), true);
    }

    private function buildTotTrib(\DOMNode $parent, Servico $servico): void
    {
        $tt = $this->dom->createElement('totTrib');
        $parent->appendChild($tt);

        $tipo = $servico->getTotTribTipo();

        if ($tipo === 'pTotTribSN') {
            $sn = $this->requireFloat($servico->getPTotTribSN(), 'pTotTribSN');
            $this->addChild($tt, 'pTotTribSN', number_format($sn, 2, '.', ''), true);
        } elseif ($tipo === 'indTotTrib') {
            $ind = $servico->getIndTotTrib();
            if ($ind === null) {
                throw $this->faltaCampo('indTotTrib');
            }
            $this->addChild($tt, 'indTotTrib', $ind, true);
        } elseif ($tipo === 'pTotTrib') {
            $fed = $this->requireFloat($servico->getPTotTribFed(), 'pTotTribFed');
            $est = $this->requireFloat($servico->getPTotTribEst(), 'pTotTribEst');
            $mun = $this->requireFloat($servico->getPTotTribMun(), 'pTotTribMun');
            $pt = $this->dom->createElement('pTotTrib');
            $tt->appendChild($pt);
            $this->addChild($pt, 'pTotTribFed', number_format($fed, 2, '.', ''), true);
            $this->addChild($pt, 'pTotTribEst', number_format($est, 2, '.', ''), true);
            $this->addChild($pt, 'pTotTribMun', number_format($mun, 2, '.', ''), true);
        } elseif ($tipo === 'vTotTrib') {
            $fed = $this->requireFloat($servico->getVTotTribFed(), 'vTotTribFed');
            $est = $this->requireFloat($servico->getVTotTribEst(), 'vTotTribEst');
            $mun = $this->requireFloat($servico->getVTotTribMun(), 'vTotTribMun');
            $vt = $this->dom->createElement('vTotTrib');
            $tt->appendChild($vt);
            $this->addChild($vt, 'vTotTribFed', number_format($fed, 2, '.', ''), true);
            $this->addChild($vt, 'vTotTribEst', number_format($est, 2, '.', ''), true);
            $this->addChild($vt, 'vTotTribMun', number_format($mun, 2, '.', ''), true);
        } else {
            throw new \InvalidArgumentException(
                'totTribTipo é obrigatório e deve ser um de: vTotTrib, pTotTrib, indTotTrib, pTotTribSN - a biblioteca não presume valores de total de tributos'
            );
        }
    }

    private function requireFloat(?float $value, string $campo): float
    {
        if ($value === null) {
            throw $this->faltaCampo($campo);
        }

        return $value;
    }

    private function faltaCampo(string $campo): \InvalidArgumentException
    {
        return new \InvalidArgumentException(
            "{$campo} é obrigatório para o modo de total de tributos informado - a biblioteca não presume valores fiscais"
        );
    }

    private function buildIbscbs(\DOMNode $parent, IbsCbsInfo $ibscbs): void
    {
        $node = $this->dom->createElement('IBSCBS');
        $parent->appendChild($node);

        // finNFSe saiu deste grupo (NT 009): agora é emitido em infDPS.
        $this->addChild($node, 'indFinal', $ibscbs->getIndFinal()?->value, false);
        // cIndOp é opcional: vedado quando não há tributação IBS/CBS (RN E0859).
        $this->addChild($node, 'cIndOp', $ibscbs->getCIndOp()?->getCodigo(), false);
        $this->addChild($node, 'tpOper', $ibscbs->getTpOper()?->value, false);

        if ($ibscbs->hasRefNFSe()) {
            $this->buildGRefNFSe($node, $ibscbs->getRefNFSeList());
        }

        $this->addChild($node, 'tpEnteGov', $ibscbs->getTpEnteGov()?->value, false);

        if ($ibscbs->getImovel() !== null) {
            $this->buildIbscbsImovel($node, $ibscbs->getImovel());
        }

        foreach ($ibscbs->getBensMoveis() ?? [] as $bem) {
            $bemNode = $this->dom->createElement('bensMoveis');
            $node->appendChild($bemNode);
            $this->addChild($bemNode, 'cNCMBemMovel', $bem->getCNCMBemMovel(), true);
            $this->addChild($bemNode, 'xNCMBemMovel', $bem->getXNCMBemMovel(), true);
            $this->addChild($bemNode, 'qtdNCMBemMovel', $bem->getQtdNCMBemMovel(), true);
        }

        if ($ibscbs->getCondominios() !== null) {
            $this->buildIbscbsCondominios($node, $ibscbs->getCondominios());
        }

        $this->buildIbscbsValores($node, $ibscbs);
    }

    /** Grupo IBSCBS/condominios (TCRTCInfoCondominios): dVencOrig, gCobranca (1 a 20) e gDesconto (0 a 10). */
    private function buildIbscbsCondominios(\DOMNode $parent, IbsCbsCondominio $condominio): void
    {
        $node = $this->dom->createElement('condominios');
        $parent->appendChild($node);

        $this->addChild($node, 'dVencOrig', $condominio->getDVencOrig()->format('Y-m-d'), true);

        foreach ($condominio->getCobrancas() as $cobranca) {
            $cobNode = $this->dom->createElement('gCobranca');
            $node->appendChild($cobNode);
            $this->addChild($cobNode, 'tpCobranca', $cobranca->getTpCobranca()->value, true);
            $this->addChild($cobNode, 'xTpCobranca', $cobranca->getXTpCobranca(), false);
            $this->addChild($cobNode, 'vCobranca', $cobranca->getVCobranca(), true);

            foreach ($cobranca->getDetalhes() as $detalhe) {
                $detNode = $this->dom->createElement('gDetCobranca');
                $cobNode->appendChild($detNode);
                $this->addChild($detNode, 'tpDetCobranca', $detalhe->getTpDetCobranca()->value, true);
                $this->addChild($detNode, 'xTpDetCobranca', $detalhe->getXTpDetCobranca(), false);
                $this->addChild($detNode, 'vDetCobranca', $detalhe->getVDetCobranca(), true);
            }
        }

        foreach ($condominio->getDescontos() as $desconto) {
            $descNode = $this->dom->createElement('gDesconto');
            $node->appendChild($descNode);
            $this->addChild($descNode, 'tpDesconto', $desconto->getTpDesconto()->value, true);
            $this->addChild($descNode, 'vDesconto', $desconto->getVDesconto(), true);
            $this->addChild($descNode, 'xTpDesconto', $desconto->getXTpDesconto(), true);
        }
    }

    /**
     * @param ChaveAcesso[]|null $refList
     */
    private function buildGRefNFSe(\DOMNode $parent, ?array $refList): void
    {
        if ($refList === null) {
            return;
        }

        $gRefNode = $this->dom->createElement('gRefNFSe');
        $parent->appendChild($gRefNode);

        foreach ($refList as $ref) {
            $this->addChild($gRefNode, 'refNFSe', $ref->getChave(), true);
        }
    }

    private function buildDest(\DOMNode $parent, IbsCbsDest $dest): void
    {
        $destNode = $this->dom->createElement('dest');
        $parent->appendChild($destNode);

        // XSD TCRTCInfoDest: choice CNPJ | CPF | NIF | cNaoNIF (exatamente um).
        if ($dest->getCnpj()) {
            $this->addChild($destNode, 'CNPJ', $dest->getCnpj()->getNumero(), false);
        } elseif ($dest->getCpf()) {
            $this->addChild($destNode, 'CPF', $dest->getCpf()->getNumero(), false);
        } elseif ($dest->getNif()) {
            $this->addChild($destNode, 'NIF', $dest->getNif(), false);
        } elseif ($dest->getCodigoNaoNif() !== null) {
            $this->addChild($destNode, 'cNaoNIF', $dest->getCodigoNaoNif(), false);
        }

        $this->addChild($destNode, 'xNome', $dest->getXNome(), true);

        if ($dest->getEndereco() !== null) {
            $this->buildEndereco($destNode, $dest->getEndereco());
        }

        $this->addChild($destNode, 'fone', $dest->getFone(), false);
        $this->addChild($destNode, 'email', $dest->getEmail(), false);
    }

    private function buildIbscbsImovel(\DOMNode $parent, IbsCbsImovel $imovel): void
    {
        $node = $this->dom->createElement('imovel');
        $parent->appendChild($node);

        $this->addChild($node, 'cMun', $imovel->getCMun()->getCodigo(), true);

        $locacao = $imovel->getLocacao();
        if ($locacao !== null) {
            $gLoc = $this->dom->createElement('gLocacao');
            $node->appendChild($gLoc);
            $this->addChild($gLoc, 'pCopropriedade', $locacao->getPCopropriedade(), true);
            $this->addChild($gLoc, 'vTotOper', $locacao->getVTotOper(), true);
            $this->addChild($gLoc, 'vDescIncondTot', $locacao->getVDescIncondTot(), false);
            $this->addChild($gLoc, 'vDescCondTot', $locacao->getVDescCondTot(), false);
            $this->addChild($gLoc, 'dVencOrig', $locacao->getDVencOrig()?->format('Y-m-d'), false);
        }

        foreach ($imovel->getUnidades() as $unidade) {
            $this->buildUnidadeImobiliaria($node, $unidade);
        }
    }

    private function buildUnidadeImobiliaria(\DOMNode $parent, IbsCbsUnidadeImobiliaria $unidade): void
    {
        $node = $this->dom->createElement('gUnidImob');
        $parent->appendChild($node);

        $this->addChild($node, 'inscImobFisc', $unidade->getInscImobFisc(), false);

        // XSD TCRTCUnidadesImobiliarias: choice cCIB | end (exatamente um).
        if ($unidade->getCCIB() !== null) {
            $this->addChild($node, 'cCIB', $unidade->getCCIB()->getCodigo(), true);
        } elseif ($unidade->getEndereco() !== null) {
            $end = $unidade->getEndereco();
            $endNode = $this->dom->createElement('end');
            $node->appendChild($endNode);
            $this->addChild($endNode, 'CEP', $end->getCep(), true);
            $this->addChild($endNode, 'xLgr', $end->getXLgr(), true);
            $this->addChild($endNode, 'nro', $end->getNro(), true);
            $this->addChild($endNode, 'xCpl', $end->getXCpl(), false);
            $this->addChild($endNode, 'xBairro', $end->getXBairro(), false);
        }

        foreach ($unidade->getAjustes() as $ajuste) {
            $ajNode = $this->dom->createElement('gAjusteBCLocImoveis');
            $node->appendChild($ajNode);
            $this->addChild($ajNode, 'tpAjusteBCLocImoveis', $ajuste->getTpAjusteBCLocImoveis()->value, true);
            $this->addChild($ajNode, 'xTpAjusteBCLocImoveis', $ajuste->getXTpAjusteBCLocImoveis(), false);
            $this->addChild($ajNode, 'vAjusteBCLocImoveis', $ajuste->getVAjusteBCLocImoveis(), true);
        }
    }

    /**
     * `valores/trib` (TCRTCInfoTribIBSCBS): CST e cClassTrib sempre presentes; o grupo
     * `gIBSCBS` só é emitido quando há tributação IBS/CBS a declarar (NT 009, item 2.16).
     */
    private function buildIbscbsValores(\DOMNode $parent, IbsCbsInfo $ibscbs): void
    {
        $valNode = $this->dom->createElement('valores');
        $parent->appendChild($valNode);

        $tribNode = $this->dom->createElement('trib');
        $valNode->appendChild($tribNode);

        $this->addChild($tribNode, 'CST', $ibscbs->getCst()->getCodigo(), true);
        $this->addChild($tribNode, 'cClassTrib', $ibscbs->getCClassTrib()->getCodigo(), true);

        if (!$ibscbs->temGrupoTributacao()) {
            return;
        }

        $gIbscbs = $this->dom->createElement('gIBSCBS');
        $tribNode->appendChild($gIbscbs);
        $this->addChild($gIbscbs, 'cCredPres', $ibscbs->getCCredPres()?->getCodigo(), false);

        if ($ibscbs->getTribRegular() !== null) {
            $gReg = $this->dom->createElement('gTribRegular');
            $gIbscbs->appendChild($gReg);
            $this->addChild($gReg, 'CSTReg', $ibscbs->getTribRegular()->getCstReg()->getCodigo(), true);
            $this->addChild($gReg, 'cClassTribReg', $ibscbs->getTribRegular()->getCClassTribReg()->getCodigo(), true);
        }

        if ($ibscbs->getDiferimento() !== null) {
            $gDif = $this->dom->createElement('gDif');
            $gIbscbs->appendChild($gDif);
            $this->addChild($gDif, 'pDifUF', number_format($ibscbs->getDiferimento()->getPDifUF(), 2, '.', ''), true);
            $this->addChild($gDif, 'pDifMun', number_format($ibscbs->getDiferimento()->getPDifMun(), 2, '.', ''), true);
            $this->addChild($gDif, 'pDifCBS', number_format($ibscbs->getDiferimento()->getPDifCBS(), 2, '.', ''), true);
        }
    }
}
