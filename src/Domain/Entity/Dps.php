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

        // RN E0029 e E0031: o motivo só existe, e só pode ser a importação de serviço, quando o emitente
        // não é o prestador.
        if ($this->tipoEmissao === TipoEmitente::PRESTADOR && $this->cMotivoEmisTI !== null) {
            throw new \InvalidArgumentException('cMotivoEmisTI não pode ser informado quando o emitente é o Prestador');
        }

        if ($this->tipoEmissao !== TipoEmitente::PRESTADOR && $this->cMotivoEmisTI !== MotivoEmissaoTI::IMPORTACAO_SERVICO) {
            throw new \InvalidArgumentException('cMotivoEmisTI deve ser 1 (importação de serviço) quando o emitente é Tomador ou Intermediário');
        }

        // O emitente que não é o prestador é identificado pelo próprio grupo (RN E1282 e E1285).
        if ($this->tipoEmissao === TipoEmitente::TOMADOR && $this->tomador === null) {
            throw new \InvalidArgumentException('O tomador deve ser informado quando é o emitente da DPS');
        }

        if ($this->tipoEmissao === TipoEmitente::INTERMEDIARIO && $this->intermediario === null) {
            throw new \InvalidArgumentException('O intermediário deve ser informado quando é o emitente da DPS');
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

    public function getFinNFSe(): FinalidadeNfse
    {
        return $this->finNFSe;
    }
}
