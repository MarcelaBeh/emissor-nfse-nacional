<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Enum;

/**
 * TSModoPrestacao. A NT 009 v1.01 (item 2.12) trocou o significado dos valores 3 e 4 e incluiu o 5.
 */
enum ModoPrestacao: string
{
    case DESCONHECIDO = '0';
    case TRANSFRONTEIRICO = '1';
    case CONSUMO_BRASIL = '2';
    case MOVIMENTO_TEMPORARIO_PF = '3';
    case CONSUMO_EXTERIOR = '4';
    case CONSUMO_CONCOMITANTE = '5';

    public function descricao(): string
    {
        return match ($this) {
            self::DESCONHECIDO => 'Desconhecido (tipo não informado na nota de origem)',
            self::TRANSFRONTEIRICO => 'Transfronteiriço',
            self::CONSUMO_BRASIL => 'Consumo no Brasil',
            self::MOVIMENTO_TEMPORARIO_PF => 'Movimento Temporário de Pessoas Físicas',
            self::CONSUMO_EXTERIOR => 'Consumo no Exterior',
            self::CONSUMO_CONCOMITANTE => 'Consumo concomitante no território nacional e exterior',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
