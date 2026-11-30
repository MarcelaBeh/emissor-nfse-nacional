<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Application\DTO\Request;

final readonly class PrestadorRequest
{
    /**
     * Quando o prestador é o emitente (`tpEmit` 1), o nome e o endereço não são enviados na DPS (RN E0121
     * e E0128). Quando o emitente é o tomador ou o intermediário (importação de serviço), o prestador é
     * identificado por `nif` ou `codigoNaoNif`, com nome e endereço no exterior (`codigoPais`,
     * `codigoPostalExterior`, `nomeCidadeExterior` e `estadoProvinciaExterior`), e `codigoMunicipio`, `uf`
     * e `cep` não se aplicam.
     */
    public function __construct(
        public ?string $documento,
        public ?bool $isCnpj,
        public ?string $inscricaoMunicipal,
        public string $razaoSocial,
        public ?string $telefone,
        public ?string $email,
        public ?string $logradouro,
        public ?string $numero,
        public ?string $complemento,
        public ?string $bairro,
        public ?string $codigoMunicipio,
        public ?string $uf,
        public ?string $cep,
        public int $regimeTributario,
        public ?string $nif = null,
        public ?string $caepf = null,
        public ?string $codigoNaoNif = null,
        public ?int $regEspTrib = null,
        public ?int $regApTribSN = null,
        public ?string $codigoPais = null,
        public ?string $codigoPostalExterior = null,
        public ?string $nomeCidadeExterior = null,
        public ?string $estadoProvinciaExterior = null,
    ) {
    }
}
