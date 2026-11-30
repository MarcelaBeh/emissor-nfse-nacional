<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Entity;

class ComExterior
{
    public function __construct(
        private int $modoPrestacao,
        private int $vinculoPrestador,
        private string $codigoMoeda,
        private string $mecanismoApoioPrestador,
        private string $mecanismoApoioTomador,
        private string $movimentacaoTemporaria,
        private string $enviarMDIC,
        private ?string $numeroFatura = null,
        private ?float $valorFatura = null,
        private ?string $numeroDeclaracaoUnicaImportacao = null,
        private ?string $numeroDeclaracaoUnicaExportacao = null,
        private ?string $numeroContratoCambio = null,
    ) {
    }

    public function getModoPrestacao(): int
    {
        return $this->modoPrestacao;
    }

    public function getVinculoPrestador(): int
    {
        return $this->vinculoPrestador;
    }

    public function getCodigoMoeda(): string
    {
        return $this->codigoMoeda;
    }

    public function getNumeroFatura(): ?string
    {
        return $this->numeroFatura;
    }

    public function getValorFatura(): ?float
    {
        return $this->valorFatura;
    }

    public function getMecanismoApoioPrestador(): string
    {
        return $this->mecanismoApoioPrestador;
    }

    public function getMecanismoApoioTomador(): string
    {
        return $this->mecanismoApoioTomador;
    }

    public function getMovimentacaoTemporaria(): string
    {
        return $this->movimentacaoTemporaria;
    }

    public function getEnviarMDIC(): string
    {
        return $this->enviarMDIC;
    }

    public function getNumeroDeclaracaoUnicaImportacao(): ?string
    {
        return $this->numeroDeclaracaoUnicaImportacao;
    }

    public function getNumeroDeclaracaoUnicaExportacao(): ?string
    {
        return $this->numeroDeclaracaoUnicaExportacao;
    }

    public function getNumeroContratoCambio(): ?string
    {
        return $this->numeroContratoCambio;
    }
}
