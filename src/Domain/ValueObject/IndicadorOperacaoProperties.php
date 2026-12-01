<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\ValueObject;

/**
 * Linha da tabela oficial de códigos indicadores da operação (cIndOp, Anexo VII da NT 009).
 */
final readonly class IndicadorOperacaoProperties
{
    public function __construct(
        private string $cIndOp,
        private string $tipoOperacao,
        private string $caracteristica,
        private bool $validoParaNfse,
        private ?string $localIncidencia = null,
    ) {
    }

    public function getCIndOp(): string
    {
        return $this->cIndOp;
    }

    public function getTipoOperacao(): string
    {
        return $this->tipoOperacao;
    }

    public function getCaracteristica(): string
    {
        return $this->caracteristica;
    }

    /** O código pode ser usado em NFS-e (coluna indNFSe da tabela). */
    public function isValidoParaNfse(): bool
    {
        return $this->validoParaNfse;
    }

    /** Local de incidência do IBS/CBS na NFS-e (coluna NFSeLocIncidIBS), por exemplo "Local da Prestação". */
    public function getLocalIncidencia(): ?string
    {
        return $this->localIncidencia;
    }
}
