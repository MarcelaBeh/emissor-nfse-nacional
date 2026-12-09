<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Enum;

/**
 * Versão do leiaute da DPS, da NFS-e e do pedido de evento (atributo `versao`, `TVerNFSe` do XSD).
 *
 * O pacote de esquemas v1.02 (NT 009 v1.02) só admite `1.02`.
 */
enum VersaoSchema: string
{
    case V1_02 = '1.02';

    public function descricao(): string
    {
        return "v{$this->value}";
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
