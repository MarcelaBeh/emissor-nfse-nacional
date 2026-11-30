<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Entity;

use MarcelaBeh\EmissorNfseNacional\Domain\Enum\FinalidadeNfse;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\IndicadorDestinacao;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\MotivoEmissaoTI;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAmbiente;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoEmitente;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\VersaoSchema;
use MarcelaBeh\EmissorNfseNacional\Domain\Service\DpsIdService;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\ChaveAcesso;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoMunicipio;

class Dps
{
    private ?string $idDps = null;

    public function __construct(
        private TipoAmbiente $tipoAmbiente,
        private \DateTimeImmutable $dataEmissao,
        private string $versaoAplicacao,
        private int $serie,
        private int $numero,
        private \DateTimeImmutable $dataCompetencia,
        private TipoEmitente $tipoEmissao,
        private CodigoMunicipio $codigoMunicipioEmissor,
        private Prestador $prestador,
        private Servico $servico,
        private IndicadorDestinacao $indDest,
        private ?Tomador $tomador = null,
        private ?IbsCbsDest $dest = null,
        private VersaoSchema $versao = VersaoSchema::V1_01,
        private ?Intermediario $intermediario = null,
        private ?Substituicao $substituicao = null,
        private ?IbsCbsInfo $ibscbs = null,
        private ?MotivoEmissaoTI $cMotivoEmisTI = null,
        private ?ChaveAcesso $chNFSeRej = null,
        private FinalidadeNfse $finNFSe = FinalidadeNfse::REGULAR,
    ) {
        $this->validate();
    }

    private function validate(): void
    {
        if ($this->numero <= 0) {
            throw new \InvalidArgumentException('Número da DPS deve ser maior que zero');
        }

        if ($this->serie <= 0) {
            throw new \InvalidArgumentException('Série da DPS deve ser maior que zero');
        }

        if ($this->serie > 89999) {
            throw new \InvalidArgumentException('Série da DPS deve ser no máximo 89999 (TSSerieDPS)');
        }

        if ($this->cMotivoEmisTI === null && $this->tipoEmissao !== TipoEmitente::PRESTADOR) {
            throw new \InvalidArgumentException('cMotivoEmisTI é obrigatório quando o emitente é Tomador ou Intermediário');
        }

        if ($this->chNFSeRej !== null && $this->cMotivoEmisTI !== MotivoEmissaoTI::REJEICAO_NFSE_PRESTADOR) {
            throw new \InvalidArgumentException('chNFSeRej só é permitido quando cMotivoEmisTI = 4 (rejeição de NFS-e do prestador)');
        }

        if ($this->chNFSeRej === null && $this->cMotivoEmisTI === MotivoEmissaoTI::REJEICAO_NFSE_PRESTADOR) {
            throw new \InvalidArgumentException('chNFSeRej é obrigatório quando cMotivoEmisTI = 4 (rejeição de NFS-e do prestador)');
        }
    }

    /**
     * Gera (uma única vez) o identificador `infDPS/@Id` conforme TSIdDPS: "DPS" + município (7)
     * + tipo de inscrição (1) + inscrição federal (14) + série (5) + número (15) = 45 posições.
     * Aceita CNPJ alfanumérico e completa o CPF com zeros à esquerda.
     */
    public function gerarIdDps(): string
    {
        return $this->idDps ??= (new DpsIdService())->generate($this);
    }

    /** Identificador da DPS, ou null enquanto gerarIdDps() não foi chamado. */
    public function getIdDps(): ?string
    {
        return $this->idDps;
    }

    public function getTipoAmbiente(): TipoAmbiente
    {
        return $this->tipoAmbiente;
    }

    public function getDataEmissao(): \DateTimeImmutable
    {
        return $this->dataEmissao;
    }

    public function getVersaoAplicacao(): string
    {
        return $this->versaoAplicacao;
    }

    public function getSerie(): int
    {
        return $this->serie;
    }

    public function getNumero(): int
    {
        return $this->numero;
    }

    public function getDataCompetencia(): \DateTimeImmutable
    {
        return $this->dataCompetencia;
    }

    public function getTipoEmitente(): TipoEmitente
    {
        return $this->tipoEmissao;
    }

    public function getCodigoMunicipioEmissor(): CodigoMunicipio
    {
        return $this->codigoMunicipioEmissor;
    }

    public function getPrestador(): Prestador
    {
        return $this->prestador;
    }

    public function getTomador(): ?Tomador
    {
        return $this->tomador;
    }

    public function getIndDest(): IndicadorDestinacao
    {
        return $this->indDest;
    }

    public function getDest(): ?IbsCbsDest
    {
        return $this->dest;
    }

    public function getServico(): Servico
    {
        return $this->servico;
    }

    public function getVersao(): VersaoSchema
    {
        return $this->versao;
    }

    public function getIntermediario(): ?Intermediario
    {
        return $this->intermediario;
    }

    public function getSubstituicao(): ?Substituicao
    {
        return $this->substituicao;
    }

    public function getIbsCbs(): ?IbsCbsInfo
    {
        return $this->ibscbs;
    }

    public function getCMotivoEmisTI(): ?MotivoEmissaoTI
    {
        return $this->cMotivoEmisTI;
    }

    public function getChNFSeRej(): ?ChaveAcesso
    {
        return $this->chNFSeRej;
    }

    public function getFinNFSe(): FinalidadeNfse
    {
        return $this->finNFSe;
    }
}
