<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Application\DTO\Request;

final readonly class TomadorRequest
{
    /**
     * Quando o tomador é o emitente da DPS (`tpEmit` 2), ele é identificado só por CNPJ ou CPF, sem endereço (RN E0236)
     * e, conforme o Anexo I (E0225), sem nome: deixe `razaoSocial` nulo. A SEFIN aceita o nome, mas a lib não o exige.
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
