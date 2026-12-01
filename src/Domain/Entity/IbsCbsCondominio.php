<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Entity;

/**
 * Grupo `IBSCBS/condominios` (TCRTCInfoCondominios, NT 009 v1.01, item 2.15): operações de condomínios, admitido
 * apenas no subitem 99.05 do código de tributação nacional.
 */
class IbsCbsCondominio
{
    public const MAX_COBRANCAS = 20;
    public const MAX_DESCONTOS = 10;

    /**
     * @param IbsCbsCobrancaCondominio[] $cobrancas
     * @param IbsCbsDescontoCondominio[] $descontos
     */
    public function __construct(
        private \DateTimeInterface $dVencOrig,
        private array $cobrancas,
        private array $descontos = [],
    ) {
        if ($cobrancas === [] || count($cobrancas) > self::MAX_COBRANCAS) {
            throw new \InvalidArgumentException('gCobranca deve ter de 1 a ' . self::MAX_COBRANCAS . ' ocorrências');
        }

        if (count($descontos) > self::MAX_DESCONTOS) {
            throw new \InvalidArgumentException('gDesconto aceita no máximo ' . self::MAX_DESCONTOS . ' ocorrências');
        }
    }

    /** Data de vencimento original das taxas e demais valores condominiais cobrados do condômino. */
    public function getDVencOrig(): \DateTimeInterface
    {
        return $this->dVencOrig;
    }

    /** @return IbsCbsCobrancaCondominio[] */
    public function getCobrancas(): array
    {
        return $this->cobrancas;
    }

    /** @return IbsCbsDescontoCondominio[] */
    public function getDescontos(): array
    {
        return $this->descontos;
    }
}
