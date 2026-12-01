<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\Enum;

/**
 * Tipo de detalhamento da cobrança das taxas e demais valores condominiais (TSRTCTpDetCobranca, NT 009 v1.01,
 * item 2.15). As descrições são as do XSD.
 */
enum TipoDetalheCobrancaCondominio: string
{
    case COND_COMUM_CRD = '001';
    case COND_COMUM_M2 = '002';
    case COND_COMUM_FIXO = '003';
    case COND_COMUM_FRACAO = '004';
    case COND_COMUM_PERCENTUAL = '005';
    case CONDOMINIO_CMM = '006';
    case ENERGIA_ELETRICA = '007';
    case AGUA = '008';
    case AR_CONDICIONADO = '009';
    case TELEFONE = '010';
    case INTERNET = '011';
    case CONTROLE_DE_PRAGAS = '012';
    case EXAUSTAO = '013';
    case GAS = '014';
    case IPTU = '015';
    case TAXA_AREA = '016';
    case MANUTENCAO = '017';
    case MULTA = '018';
    case SEGURO = '019';
    case TAXA_BOMBEIRO = '020';
    case TAXA_ADMINISTRACAO = '021';
    case TAXA_FORO = '022';
    case LIMPEZA = '023';
    case TAXA_DE_LIXO = '024';
    case TAPUME = '025';
    case INSTALACAO_ALARME = '026';
    case SEGURANCA = '027';
    case FUNDO_DE_PROMOCAO_E_PROPAGANDA = '028';
    case ANALISE_DE_PROJETO = '029';
    case FUNDO_DE_RESERVA = '030';
    case LAUDOS_E_VISTORIAS = '031';
    case DETECCAO_DE_FUMACA = '032';
    case REANALISE_DE_PROJETO = '033';
    case TAXA_EXTRA = '034';
    case AREA_VAGA = '035';
    case CONDOMINIO_IRRECUPERAVEL = '036';
    case OUTRO = '999';

    public function descricao(): string
    {
        return match ($this) {
            self::COND_COMUM_CRD => 'Cond. Comum CRD',
            self::COND_COMUM_M2 => 'Cond. Comum M2',
            self::COND_COMUM_FIXO => 'Cond. Comum Fixo',
            self::COND_COMUM_FRACAO => 'Cond. Comum Fração',
            self::COND_COMUM_PERCENTUAL => 'Cond. Comum Percentual',
            self::CONDOMINIO_CMM => 'Condomínio CMM',
            self::ENERGIA_ELETRICA => 'Energia Elétrica',
            self::AGUA => 'Água',
            self::AR_CONDICIONADO => 'Ar Condicionado',
            self::TELEFONE => 'Telefone',
            self::INTERNET => 'Internet',
            self::CONTROLE_DE_PRAGAS => 'Controle de Pragas',
            self::EXAUSTAO => 'Exaustão',
            self::GAS => 'Gás',
            self::IPTU => 'IPTU',
            self::TAXA_AREA => 'Taxa Área',
            self::MANUTENCAO => 'Manutenção',
            self::MULTA => 'Multa',
            self::SEGURO => 'Seguro',
            self::TAXA_BOMBEIRO => 'Taxa Bombeiro',
            self::TAXA_ADMINISTRACAO => 'Taxa Administração',
            self::TAXA_FORO => 'Taxa Foro',
            self::LIMPEZA => 'Limpeza',
            self::TAXA_DE_LIXO => 'Taxa de Lixo',
            self::TAPUME => 'Tapume',
            self::INSTALACAO_ALARME => 'Instalação Alarme',
            self::SEGURANCA => 'Segurança',
            self::FUNDO_DE_PROMOCAO_E_PROPAGANDA => 'Fundo de Promoção e Propaganda',
            self::ANALISE_DE_PROJETO => 'Análise de Projeto',
            self::FUNDO_DE_RESERVA => 'Fundo de Reserva',
            self::LAUDOS_E_VISTORIAS => 'Laudos e Vistorias',
            self::DETECCAO_DE_FUMACA => 'Detecção de Fumaça',
            self::REANALISE_DE_PROJETO => 'Reanálise de Projeto',
            self::TAXA_EXTRA => 'Taxa Extra',
            self::AREA_VAGA => 'Área Vaga',
            self::CONDOMINIO_IRRECUPERAVEL => 'Condomínio Irrecuperável',
            self::OUTRO => 'Outro',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
