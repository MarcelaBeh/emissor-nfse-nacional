<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Entity;

use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoDescontoCondominio;

/**
 * Grupo `condominios/gDesconto` (TCRTCDescontoCondominio): desconto concedido pelo condomínio. Os valores por tipo
 * correspondem a `vDescIncond` e `vDescCond`.
 */
class IbsCbsDescontoCondominio
{
    public function __construct(
        private TipoDescontoCondominio $tpDesconto,
        private string $vDesconto,
        private string $xTpDesconto,
    ) {
    }

    public function getTpDesconto(): TipoDescontoCondominio
    {
        return $this->tpDesconto;
    }

    public function getVDesconto(): string
    {
        return $this->vDesconto;
    }

    public function getXTpDesconto(): string
    {
        return $this->xTpDesconto;
    }
}
