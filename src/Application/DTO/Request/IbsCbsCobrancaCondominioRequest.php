<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Application\DTO\Request;

/**
 * `condominios/gCobranca`. `tpCobranca`: 01 ordinário, 02 privativo, 03 FPP, 04 impostos e taxas, 05 fundo de reserva
 * ou 99 outra cobrança; `xTpCobranca` só é informado com 99. Valores no formato TSDec15V2, por exemplo "300.00".
 */
final readonly class IbsCbsCobrancaCondominioRequest
{
    /** @param IbsCbsDetCobrancaCondominioRequest[] $detalhes */
    public function __construct(
        public string $tpCobranca,
        public string $vCobranca,
        public ?string $xTpCobranca = null,
        public array $detalhes = [],
    ) {
    }
}
