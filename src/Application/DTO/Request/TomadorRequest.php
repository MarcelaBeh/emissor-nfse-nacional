<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Application\DTO\Request;

final readonly class TomadorRequest
{
    /**
     * Quando o tomador é o emitente da DPS (`tpEmit` 2), ele é identificado só por CNPJ ou CPF e o nome
     * (`razaoSocial` nulo) e o endereço não são enviados (RN E0225 e E0236).
     */
    public function __construct(
        public ?string $documento,
        public bool $isCnpj,
        public ?string $razaoSocial,
        public ?string $telefone,
        public ?string $email,
        public ?string $logradouro,
        public ?string $numero,
        public ?string $complemento,
        public ?string $bairro,
        public ?string $codigoMunicipio,
        public ?string $uf,
        public ?string $cep,
        public ?string $nif = null,
        public ?string $inscricaoMunicipal = null,
        public ?string $codigoNaoNif = null,
        public ?string $caepf = null,
        public ?string $codigoPais = null,
        public ?string $codigoPostalExterior = null,
        public ?string $nomeCidadeExterior = null,
        public ?string $estadoProvinciaExterior = null,
    ) {
    }
}
