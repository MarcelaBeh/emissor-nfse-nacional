<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Application\DTO\Request;

/**
 * Grupo comExt (TCComExterior). Campos conforme o item 2.12 da NT 009 v1.01: o vServMoeda saiu do leiaute;
 * entraram nFatura, vFatura e nContCambio; nDI e nRE viraram nDUIMP e nDUE.
 */
final readonly class ComExteriorRequest
{
    public function __construct(
        public ?int $modoPrestacao = null,
        public ?int $vinculoPrestador = null,
        public ?string $codigoMoeda = null,
        /** nFatura: número da fatura de serviços ou do documento que comprove a transação (1 a 20 dígitos). */
        public ?string $numeroFatura = null,
        /** vFatura: valor total da fatura, na moeda de tpMoeda. */
        public ?float $valorFatura = null,
        public ?string $mecanismoApoioPrestador = null,
        public ?string $mecanismoApoioTomador = null,
        public ?string $movimentacaoTemporaria = null,
        public ?string $enviarMDIC = null,
        /** nDUIMP: Declaração Única de Importação (15 posições). */
        public ?string $numeroDeclaracaoUnicaImportacao = null,
        /** nDUE: Declaração Única de Exportação (14 posições). */
        public ?string $numeroDeclaracaoUnicaExportacao = null,
        /** nContCambio: número do contrato de câmbio ou do documento que comprove o pagamento (1 a 20 dígitos). */
        public ?string $numeroContratoCambio = null,
    ) {
    }
}
