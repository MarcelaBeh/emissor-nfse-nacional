<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Contract;

use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\IndicadorOperacaoProperties;

interface IndicadorOperacaoRepository
{
    public function findByCode(string $cIndOp): ?IndicadorOperacaoProperties;

    /**
     * Retorna apenas os códigos que podem ser usados em NFS-e (indNFSe = S). A tabela oficial traz também
     * códigos de outros documentos fiscais; use este método para listar opções aos clientes.
     *
     * @return array<int, IndicadorOperacaoProperties>
     */
    public function findValidosParaNfse(): array;
}
