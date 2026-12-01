<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Application\DTO\Request;

/**
 * `condominios/gDesconto`. `tpDesconto`: 1 incondicionado ou 2 condicionado. A soma dos descontos de cada tipo deve
 * corresponder a `vDescIncond` e a `vDescCond` do serviço. Valores no formato TSDec15V2.
 */
final readonly class IbsCbsDescontoCondominioRequest
{
    public function __construct(
        public string $tpDesconto,
        public string $vDesconto,
        public string $xTpDesconto,
    ) {
    }
}
