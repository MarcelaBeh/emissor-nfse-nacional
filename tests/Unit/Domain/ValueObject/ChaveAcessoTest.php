<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Domain\ValueObject;

use MarcelaBeh\EmissorNfseNacional\Domain\Exception\InvalidChaveAcessoException;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\ChaveAcesso;
use PHPUnit\Framework\TestCase;

final class ChaveAcessoTest extends TestCase
{
    private const VALID_CHAVE = '35230511444777000161550010000012341000012345678901';

    public function test_valid_chave_acesso(): void
    {
        $chave = new ChaveAcesso(self::VALID_CHAVE);
        $this->assertSame(self::VALID_CHAVE, $chave->getChave());
    }

    public function test_invalid_length_throws_exception(): void
    {
        $this->expectException(InvalidChaveAcessoException::class);
        new ChaveAcesso('1234567890123456789012345678901234567890123456789');
    }

    public function test_short_chave_throws_exception(): void
    {
        $this->expectException(InvalidChaveAcessoException::class);
        new ChaveAcesso('1234567890');
    }

    public function test_formatada(): void
    {
        $chave = new ChaveAcesso('12345678901234567890123456789012345678901234567890');
        $this->assertSame('1234 5678 9012 3456 7890 1234 5678 9012 3456 7890 1234 5678 90', $chave->formatada());
    }

    public function test_to_string(): void
    {
        $chave = new ChaveAcesso(self::VALID_CHAVE);
        $this->assertSame(self::VALID_CHAVE, (string) $chave);
    }

    // ===== inscrição federal alfanumérica (NT 009, item 2.1) =====

    public function test_chave_com_cnpj_alfanumerico_nas_posicoes_10_a_23(): void
    {
        // município (7) + ambiente (1) + tipo de inscrição (1) + CNPJ (14) + 27 dígitos
        $valor = '3550308' . '2' . '2' . '12ABC34501DE35' . str_repeat('1', 27);

        $chave = new ChaveAcesso($valor);

        $this->assertSame($valor, $chave->getChave());
        $this->assertTrue(ChaveAcesso::isValida($valor));
    }

    public function test_formato_impresso_em_blocos_e_aceito(): void
    {
        $chave = new ChaveAcesso(self::VALID_CHAVE);

        $this->assertSame(self::VALID_CHAVE, (new ChaveAcesso($chave->formatada()))->getChave());
    }

    public function test_letras_minusculas_da_inscricao_federal_sao_normalizadas(): void
    {
        $valor = '3550308' . '2' . '2' . '12ABC34501DE35' . str_repeat('1', 27);

        $this->assertSame($valor, (new ChaveAcesso(strtolower($valor)))->getChave());
    }

    public function test_codigo_aleatorio_com_minusculas_e_aceito_e_preservado(): void
    {
        // A NT 009 v1.02 diz só "alfanumérico": o código aleatório não é convertido para maiúsculas.
        $chave = '3550308' . '2' . '2' . '12ABC34501DE35' . '0000000000123' . '2612' . '00001' . 'a9Z3' . '7';

        $this->assertSame($chave, (new ChaveAcesso($chave))->getChave());
        $this->assertTrue(ChaveAcesso::isValida($chave));
        $this->assertSame($chave, ChaveAcesso::doIdNfse('NFS' . $chave));
    }

    public function test_so_a_inscricao_federal_e_posta_em_maiusculas(): void
    {
        $informada = '3550308' . '2' . '2' . '12abc34501de35' . '0000000000123' . '2612' . '00001' . 'a9z3' . '7';
        $esperada = '3550308' . '2' . '2' . '12ABC34501DE35' . '0000000000123' . '2612' . '00001' . 'a9z3' . '7';

        $this->assertSame($esperada, (new ChaveAcesso($informada))->getChave());
    }

    public function test_letra_fora_da_inscricao_federal_lanca_excecao(): void
    {
        // Letra na posição 1 (município): só a inscrição federal e o código aleatório aceitam letras.
        $this->expectException(InvalidChaveAcessoException::class);
        $this->expectExceptionMessage('somente na inscrição federal (posições 10 a 23, A-Z) e no código aleatório (posições 46 a 49)');

        new ChaveAcesso('A' . substr(self::VALID_CHAVE, 1));
    }

    /**
     * Chave da NT 009 v1.02 (item 2.17): município, ambiente, tipo de inscrição, inscrição, nNFSe (13), ano/mês (4),
     * série da DPS (5), código aleatório alfanumérico (4) e DV.
     */
    private const CHAVE_V102 = '3550308' . '2' . '2' . '12ABC34501DE35' . '0000000000123' . '2612' . '00001' . 'A9Z3' . '7';

    public function test_chave_com_serie_e_codigo_aleatorio_alfanumerico_e_aceita(): void
    {
        $this->assertSame(50, strlen(self::CHAVE_V102));
        $this->assertSame(self::CHAVE_V102, (new ChaveAcesso(self::CHAVE_V102))->getChave());
        $this->assertSame(self::CHAVE_V102, ChaveAcesso::doIdNfse('NFS' . self::CHAVE_V102));
    }

    public function test_chave_no_formato_anterior_continua_aceita(): void
    {
        // Antes da NT 009 v1.02 o código aleatório tinha 9 dígitos: a chave só com dígitos nessas posições continua válida.
        $this->assertTrue(ChaveAcesso::isValida(self::VALID_CHAVE));
    }

    /** @return array<string, array{int}> */
    public static function posicoesQueSoAceitamDigitos(): array
    {
        return ['nNFSe' => [24], 'ano e mês' => [37], 'série da DPS' => [41], 'série da DPS (fim)' => [45], 'DV' => [50]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('posicoesQueSoAceitamDigitos')]
    public function test_letra_fora_da_inscricao_e_do_codigo_aleatorio_e_recusada(int $posicao): void
    {
        $chave = substr_replace(self::CHAVE_V102, 'X', $posicao - 1, 1);

        $this->assertFalse(ChaveAcesso::isValida($chave));
    }

    public function test_letra_depois_da_inscricao_federal_lanca_excecao(): void
    {
        $this->expectException(InvalidChaveAcessoException::class);

        new ChaveAcesso(substr(self::VALID_CHAVE, 0, 49) . 'X');
    }

    public function test_e_valida_rejeita_tamanho_errado(): void
    {
        $this->assertFalse(ChaveAcesso::isValida('123'));
        $this->assertFalse(ChaveAcesso::isValida(self::VALID_CHAVE . '1'));
    }

    public function test_do_id_nfse_extrai_a_chave_do_id(): void
    {
        $this->assertSame(self::VALID_CHAVE, ChaveAcesso::doIdNfse('NFS' . self::VALID_CHAVE));
    }

    public function test_do_id_nfse_aceita_inscricao_alfanumerica(): void
    {
        $chave = '355030821' . '12ABC34501DE35' . substr(self::VALID_CHAVE, 23);

        $this->assertSame($chave, ChaveAcesso::doIdNfse('NFS' . $chave));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function idsInvalidos(): array
    {
        return [
            'sem prefixo' => [self::VALID_CHAVE],
            'prefixo errado' => ['DPS' . self::VALID_CHAVE],
            'curto' => ['NFS' . substr(self::VALID_CHAVE, 1)],
            'longo' => ['NFS' . self::VALID_CHAVE . '1'],
            'letra fora da inscricao' => ['NFS' . 'A' . substr(self::VALID_CHAVE, 1)],
            'nulo' => [null],
            'nao e texto' => [123],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('idsInvalidos')]
    public function test_do_id_nfse_devolve_null_para_id_invalido(mixed $id): void
    {
        $this->assertNull(ChaveAcesso::doIdNfse($id));
    }

    public function test_pontuacao_nao_e_descartada_silenciosamente(): void
    {
        // Antes tudo que não fosse dígito era removido, mascarando chaves malformadas.
        $this->expectException(InvalidChaveAcessoException::class);

        new ChaveAcesso(substr(self::VALID_CHAVE, 0, 20) . '-' . substr(self::VALID_CHAVE, 21));
    }
}
