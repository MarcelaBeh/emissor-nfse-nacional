<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Integration;

use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Dps;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Endereco;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Intermediario;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Prestador;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Servico;
use MarcelaBeh\EmissorNfseNacional\Domain\Entity\Tomador;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\IndicadorDestinacao;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\MotivoEmissaoTI;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeTributario;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAmbiente;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoEmitente;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Cep;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Cnpj;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CodigoMunicipio;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\Money;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Builder\DpsXmlBuilder;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Xml\Validator\XsdValidator;
use PHPUnit\Framework\TestCase;

final class PrestadorEmitenteXmlTest extends TestCase
{
    private DpsXmlBuilder $builder;
    private XsdValidator $xsdValidator;

    protected function setUp(): void
    {
        $this->builder = new DpsXmlBuilder();
        $this->xsdValidator = new XsdValidator();
    }

    public function test_prestador_emitente_omite_xnome_e_endereco(): void
    {
        $dps = $this->createDps(TipoEmitente::PRESTADOR, comEnderecoPrestador: true);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        // A SEFAZ proíbe (E0121/E0128): o grupo <prest> não pode conter xNome nem <end>.
        $prest = $this->extrairPrest($xml);
        self::assertStringNotContainsString('<xNome>', $prest, 'tpEmit=1 não deve emitir xNome (E0121)');
        self::assertStringNotContainsString('<end>', $prest, 'tpEmit=1 não deve emitir <end> (E0128)');

        // E mesmo omitindo, deve continuar válido contra o XSD (campos minOccurs=0).
        $this->xsdValidator->validate($xml, 'DPS');
    }

    public function test_importacao_pelo_tomador_envia_prestador_estrangeiro_e_tomador_sem_nome(): void
    {
        $dps = $this->createDpsImportacao(TipoEmitente::TOMADOR);
        $id = $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        // O Id da DPS leva a inscrição do emitente (o tomador), não a do prestador estrangeiro.
        self::assertSame('DPS3550308233444555000181' . '00001' . '000000000000123', $id);

        $prest = $this->extrairPrest($xml);
        self::assertStringContainsString('<NIF>US123456789</NIF>', $prest);
        self::assertStringContainsString('<xNome>Acme Software Inc</xNome>', $prest, 'tpEmit 2 e 3 enviam o nome do prestador (E0122)');
        self::assertStringContainsString('<endExt><cPais>US</cPais><cEndPost>10118</cEndPost><xCidade>New York</xCidade><xEstProvReg>NY</xEstProvReg></endExt>', $prest);
        self::assertStringNotContainsString('<endNac>', $prest, 'tpEmit 2 e 3 não enviam endereço nacional do prestador (E0124)');

        // O tomador emitente só leva a inscrição federal: sem xNome (Anexo I, E0225) e sem endereço (E0236).
        self::assertSame(1, preg_match('#<toma>.*?</toma>#s', $xml, $toma));
        self::assertSame('<toma><CNPJ>33444555000181</CNPJ></toma>', $toma[0]);

        self::assertStringContainsString('<tpEmit>2</tpEmit><cMotivoEmisTI>1</cMotivoEmisTI>', $xml);

        $this->xsdValidator->validate($xml, 'DPS');
    }

    public function test_importacao_pelo_intermediario_usa_a_inscricao_do_intermediario_no_id(): void
    {
        $dps = $this->createDpsImportacao(TipoEmitente::INTERMEDIARIO);
        $id = $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        self::assertSame('DPS3550308222222222000191' . '00001' . '000000000000123', $id);

        self::assertSame(1, preg_match('#<interm>.*?</interm>#s', $xml, $interm));
        self::assertSame('<interm><CNPJ>22222222000191</CNPJ></interm>', $interm[0]);

        // O tomador é outra parte e mantém o nome.
        self::assertStringContainsString('<toma><CNPJ>33444555000181</CNPJ><xNome>Tomador Ltda</xNome>', $xml);

        $this->xsdValidator->validate($xml, 'DPS');
    }

    public function test_prestador_emitente_sem_endereco_valida_no_xsd(): void
    {
        // Caso real autorizado: prestador-emitente sem endereço informado.
        $dps = $this->createDps(TipoEmitente::PRESTADOR, comEnderecoPrestador: false);
        $dps->gerarIdDps();

        $xml = $this->builder->build($dps);

        $this->xsdValidator->validate($xml, 'DPS');

        $prest = $this->extrairPrest($xml);
        self::assertStringNotContainsString('<end>', $prest);
    }

    /**
     * Isola o trecho <prest>...</prest> para asserções localizadas (evita falso
     * positivo de <end>/<xNome> que existam no tomador).
     */
    private function extrairPrest(string $xml): string
    {
        self::assertSame(1, preg_match('#<prest>.*?</prest>#s', $xml, $m), 'Bloco <prest> não encontrado');

        return $m[0];
    }

    /** DPS de importação de serviço: prestador estrangeiro (NIF) e emitente o tomador ou o intermediário. */
    private function createDpsImportacao(TipoEmitente $tpEmit): Dps
    {
        $enderecoNacional = new Endereco(
            logradouro: 'Rua Teste',
            numero: '123',
            complemento: null,
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );
        $enderecoExterior = new Endereco(
            logradouro: '350 Fifth Avenue',
            numero: '34',
            complemento: null,
            bairro: 'Midtown',
            codigoMunicipio: null,
            cep: null,
            codigoPais: 'US',
            nomeCidadeExterior: 'New York',
            estadoProvinciaExterior: 'NY',
            codigoPostalExterior: '10118',
        );

        $tomadorEmitente = $tpEmit === TipoEmitente::TOMADOR;

        return new Dps(
            tipoAmbiente: TipoAmbiente::HOMOLOGACAO,
            dataEmissao: new \DateTimeImmutable('2026-06-15T10:00:00'),
            versaoAplicacao: '1.0.0',
            serie: 1,
            numero: 123,
            dataCompetencia: new \DateTimeImmutable('2026-06-01'),
            tipoEmissao: $tpEmit,
            cMotivoEmisTI: MotivoEmissaoTI::IMPORTACAO_SERVICO,
            codigoMunicipioEmissor: new CodigoMunicipio('3550308'),
            indDest: IndicadorDestinacao::TOMADOR,
            prestador: new Prestador(
                documento: null,
                inscricaoMunicipal: null,
                razaoSocial: 'Acme Software Inc',
                telefone: null,
                email: null,
                endereco: $enderecoExterior,
                regimeTributario: RegimeTributario::REGIME_NORMAL,
                nif: 'US123456789',
            ),
            tomador: new Tomador(
                documento: new Cnpj('33444555000181'),
                razaoSocial: $tomadorEmitente ? null : 'Tomador Ltda',
                telefone: null,
                email: null,
                endereco: $tomadorEmitente ? null : $enderecoNacional,
            ),
            intermediario: $tomadorEmitente ? null : new Intermediario(
                documento: new Cnpj('22222222000191'),
                razaoSocial: null,
                inscricaoMunicipal: null,
                telefone: null,
                email: null,
                endereco: null,
            ),
            servico: new Servico(
                discriminacao: 'Licença de software importada',
                codigoTributacao: '010101',
                localPrestacao: new CodigoMunicipio('3550308'),
                valorServicos: new Money(1000.00),
                descontoIncondicionado: new Money(0),
                descontoCondicionado: new Money(0),
                aliquotaIss: 5.0,
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                codigoNbs: '123456789',
            ),
        );
    }

    private function createDps(TipoEmitente $tpEmit, bool $comEnderecoPrestador): Dps
    {
        $endereco = new Endereco(
            logradouro: 'Rua Teste',
            numero: '123',
            complemento: null,
            bairro: 'Centro',
            codigoMunicipio: new CodigoMunicipio('3550308'),
            cep: new Cep('01001001'),
        );

        return new Dps(
            tipoAmbiente: TipoAmbiente::HOMOLOGACAO,
            dataEmissao: new \DateTimeImmutable('2026-06-15T10:00:00'),
            versaoAplicacao: '1.0.0',
            serie: 1,
            numero: 123,
            dataCompetencia: new \DateTimeImmutable('2026-06-01'),
            tipoEmissao: $tpEmit,
            // cMotivoEmisTI é obrigatório quando o emitente é Tomador/Intermediário (tpEmit≠1).
            cMotivoEmisTI: $tpEmit === TipoEmitente::PRESTADOR ? null : MotivoEmissaoTI::IMPORTACAO_SERVICO,
            codigoMunicipioEmissor: new CodigoMunicipio('3550308'),
            indDest: IndicadorDestinacao::TOMADOR,
            prestador: new Prestador(
                documento: new Cnpj('11444777000161'),
                inscricaoMunicipal: '123456',
                razaoSocial: 'Prestador Ltda',
                telefone: null,
                email: null,
                endereco: $comEnderecoPrestador ? $endereco : null,
                regimeTributario: RegimeTributario::SIMPLES_NACIONAL,
            ),
            tomador: new Tomador(
                documento: new Cnpj('33444555000181'),
                razaoSocial: 'Tomador Ltda',
                telefone: null,
                email: null,
                endereco: $endereco,
            ),
            servico: new Servico(
                discriminacao: 'Serviço de teste',
                codigoTributacao: '010101',
                localPrestacao: new CodigoMunicipio('3550308'),
                valorServicos: new Money(1000.00),
                descontoIncondicionado: new Money(0),
                descontoCondicionado: new Money(0),
                aliquotaIss: 5.0,
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                codigoNbs: '123456789',
            ),
        );
    }
}
