<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Application\DTO\Request;

/**
 * `condominios/gCobranca/gDetCobranca`. `tpDetCobranca` tem 3 dígitos (001 a 036 ou 999); `xTpDetCobranca` só é
 * informado quando `tpDetCobranca` é 999. Valores no formato TSDec15V2, por exemplo "150.00".
 */
final readonly class IbsCbsDetCobrancaCondominioRequest
{
    public function __construct(
        public string $tpDetCobranca,
        public string $vDetCobranca,
        public ?string $xTpDetCobranca = null,
    ) {
    }
}
