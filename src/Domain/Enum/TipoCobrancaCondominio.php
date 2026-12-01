<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Enum;

/**
 * Tipo da cobrança das taxas e demais valores condominiais (TSRTCTpCobranca, NT 009 v1.01, item 2.15).
 */
enum TipoCobrancaCondominio: string
{
    case CONDOMINIO_ORDINARIO = '01';
    case CONDOMINIO_PRIVATIVO = '02';
    case FUNDO_DE_PROMOCAO_E_PROPAGANDA = '03';
    case IMPOSTOS_E_TAXAS = '04';
    case FUNDO_DE_RESERVA = '05';
    case OUTRA_COBRANCA = '99';

    public function descricao(): string
    {
        return match ($this) {
            self::CONDOMINIO_ORDINARIO => 'Condomínio Ordinário',
            self::CONDOMINIO_PRIVATIVO => 'Condomínio Privativo',
            self::FUNDO_DE_PROMOCAO_E_PROPAGANDA => 'Fundo De Promoção E Propaganda (FPP)',
            self::IMPOSTOS_E_TAXAS => 'Impostos e Taxas',
            self::FUNDO_DE_RESERVA => 'Fundo de Reserva',
            self::OUTRA_COBRANCA => 'Outra Cobrança',
        };
    }

    /**
     * Tipos de detalhamento admitidos para este tipo de cobrança, conforme a correlação descrita no XSD
     * (TCRTCDetCobrancaCondominio/tpDetCobranca). Retorna null quando qualquer tipo é admitido (99 - Outra Cobrança).
     *
     * @return list<string>|null
     */
    public function detalhamentosAdmitidos(): ?array
    {
        return match ($this) {
            self::CONDOMINIO_ORDINARIO => ['001', '002', '003', '004', '005', '006', '018', '035', '036', '999'],
            self::CONDOMINIO_PRIVATIVO => ['007', '008', '009', '010', '011', '012', '013', '014', '017', '018', '019', '023', '025', '026', '027', '029', '031', '032', '033', '034', '999'],
            self::FUNDO_DE_PROMOCAO_E_PROPAGANDA => ['018', '028', '999'],
            self::IMPOSTOS_E_TAXAS => ['015', '016', '020', '021', '022', '024', '999'],
            self::FUNDO_DE_RESERVA => ['018', '030', '999'],
            self::OUTRA_COBRANCA => null,
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
