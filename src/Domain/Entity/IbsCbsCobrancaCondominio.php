<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Entity;

use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoCobrancaCondominio;

/**
 * Grupo `condominios/gCobranca` (TCRTCCobrancaCondominio): uma cobrança de taxa ou de outro valor condominial.
 * A soma dos `vCobranca` resulta no `vServ` da NFS-e.
 */
class IbsCbsCobrancaCondominio
{
    public const MAX_DETALHES = 20;

    /** @param IbsCbsDetCobrancaCondominio[] $detalhes */
    public function __construct(
        private TipoCobrancaCondominio $tpCobranca,
        private string $vCobranca,
        private ?string $xTpCobranca = null,
        private array $detalhes = [],
    ) {
        if (count($detalhes) > self::MAX_DETALHES) {
            throw new \InvalidArgumentException('gDetCobranca aceita no máximo ' . self::MAX_DETALHES . ' ocorrências');
        }
    }

    public function getTpCobranca(): TipoCobrancaCondominio
    {
        return $this->tpCobranca;
    }

    public function getVCobranca(): string
    {
        return $this->vCobranca;
    }

    /** Descrição do tipo da cobrança; só é informada quando `tpCobranca` é 99 (Outra Cobrança). */
    public function getXTpCobranca(): ?string
    {
        return $this->xTpCobranca;
    }

    /** @return IbsCbsDetCobrancaCondominio[] */
    public function getDetalhes(): array
    {
        return $this->detalhes;
    }
}
