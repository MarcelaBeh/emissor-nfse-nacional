<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Application\DTO\Request;

/**
 * Grupo `IBSCBS/condominios` (NT 009 v1.01, item 2.15), só para o subitem 99.05 do código de tributação nacional.
 * Nesse subitem `vServ` é a soma dos `vCobranca`, o grupo `imovel` é obrigatório e `dVencOrig` é a data de vencimento
 * original das cobranças (AAAA-MM-DD).
 */
final readonly class IbsCbsCondominioRequest
{
    /**
     * @param IbsCbsCobrancaCondominioRequest[] $cobrancas de 1 a 20
     * @param IbsCbsDescontoCondominioRequest[] $descontos até 10
     */
    public function __construct(
        public string $dVencOrig,
        public array $cobrancas,
        public array $descontos = [],
    ) {
    }
}
