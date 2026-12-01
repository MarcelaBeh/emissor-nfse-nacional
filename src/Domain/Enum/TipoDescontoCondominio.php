<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Enum;

/**
 * Tipo do desconto aplicado pelo condomínio (TSRTCTpDesconto, NT 009 v1.01, item 2.15).
 */
enum TipoDescontoCondominio: string
{
    case INCONDICIONADO = '1';
    case CONDICIONADO = '2';

    public function descricao(): string
    {
        return match ($this) {
            self::INCONDICIONADO => 'Desconto Incondicionado',
            self::CONDICIONADO => 'Desconto Condicionado',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
