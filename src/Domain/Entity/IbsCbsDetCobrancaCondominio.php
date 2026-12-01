<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Entity;

use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoDetalheCobrancaCondominio;

/**
 * Grupo `condominios/gCobranca/gDetCobranca` (TCRTCDetCobrancaCondominio): detalhamento de uma cobrança. A soma dos
 * `vDetCobranca` compõe o `vCobranca` da cobrança.
 */
class IbsCbsDetCobrancaCondominio
{
    public function __construct(
        private TipoDetalheCobrancaCondominio $tpDetCobranca,
        private string $vDetCobranca,
        private ?string $xTpDetCobranca = null,
    ) {
    }

    public function getTpDetCobranca(): TipoDetalheCobrancaCondominio
    {
        return $this->tpDetCobranca;
    }

    public function getVDetCobranca(): string
    {
        return $this->vDetCobranca;
    }

    /** Descrição do tipo de detalhamento; só é informada quando `tpDetCobranca` é 999 (Outro). */
    public function getXTpDetCobranca(): ?string
    {
        return $this->xTpDetCobranca;
    }
}
