<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Application\Validator;

use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\AtvEventoRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\BeneficioMunicipalRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ComExteriorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\DpsRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ExigSuspRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsDestRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsDiferimentoRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsEnderecoObraRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsImovelRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsTribRegularRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ObraRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\PrestadorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ServicoRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\TomadorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\TribFederalRequest;
use MarcelaBeh\EmissorNfseNacional\Application\Exception\ValidationException;
use MarcelaBeh\EmissorNfseNacional\Application\Validator\DpsValidator;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeTributario;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Repository\InMemoryCstClassTribRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DpsValidatorTest extends TestCase
{
    private DpsValidator $validator;
    private DpsValidator $validatorWithRepo;

    protected function setUp(): void
    {
        $this->validator = new DpsValidator();
        $this->validatorWithRepo = new DpsValidator(
            new InMemoryCstClassTribRepository(),
        );
    }

    public function test_valid_basic_dps_passes(): void
    {
        $request = $this->createValidDpsRequest();

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_invalid_tipo_ambiente_throws(): void
    {
        $request = $this->createValidDpsRequest(tipoAmbiente: 3);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('tpAmb inválido');
        $this->validator->validate($request);
    }

    public function test_invalid_serie_throws(): void
    {
        $request = $this->createValidDpsRequest(serie: 100000);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('serie deve estar entre 1 e 89999');
        $this->validator->validate($request);
    }

    /** @return array<string, array{int, bool}> */
    public static function seriesProvider(): array
    {
        return [
            'minima' => [1, true],
            'ultima das faixas de 4 digitos' => [9999, true],
            'primeira de 5 digitos' => [10000, true],
            'maxima aceita pelo XSD' => [89999, true],
            'faixa 9xxxx nao aceita pelo XSD' => [90000, false],
            'limite superior do campo' => [99999, false],
            'zero' => [0, false],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('seriesProvider')]
    public function test_serie_segue_a_faixa_do_tsseriedps(int $serie, bool $valida): void
    {
        // TSSerieDPS (XSD NT 009): [0-9]{1,4}|[0-8][0-9]{4}. O builder emite sempre 5 posições com
        // zeros à esquerda, que cabem em [0-8][0-9]{4} para 1 a 89999.
        $request = $this->createValidDpsRequest(serie: $serie);

        if (!$valida) {
            $this->expectException(ValidationException::class);
            $this->expectExceptionMessage('serie deve estar entre 1 e 89999');
        }

        $this->validator->validate($request);
        $this->addToAssertionCount(1);
    }

    // ===== Tamanho de texto em caracteres, não em bytes (XSD maxLength conta caracteres) =====

    public function test_descricao_de_2000_caracteres_acentuados_e_aceita(): void
    {
        // 2000 "ç" = 2000 caracteres e 4000 bytes em UTF-8: dentro do TSDesc2000 do XSD.
        $descricao = str_repeat('ç', 2000);
        $this->assertSame(4000, strlen($descricao));

        $this->validator->validate($this->createValidDpsRequest(discriminacao: $descricao));
        $this->addToAssertionCount(1);
    }

    public function test_descricao_de_1500_caracteres_acentuados_e_aceita(): void
    {
        // Menos de 2000 caracteres, mas 3000 bytes: antes era recusada por contar bytes.
        $descricao = str_repeat('ã', 1500);

        $this->validator->validate($this->createValidDpsRequest(discriminacao: $descricao));
        $this->addToAssertionCount(1);
    }

    public function test_descricao_de_2001_caracteres_e_rejeitada(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('xDescServ deve ter no máximo 2000 caracteres');

        $this->validator->validate($this->createValidDpsRequest(discriminacao: str_repeat('ç', 2001)));
    }

    public function test_descricao_ascii_de_2001_caracteres_continua_rejeitada(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('xDescServ deve ter no máximo 2000 caracteres');

        $this->validator->validate($this->createValidDpsRequest(discriminacao: str_repeat('a', 2001)));
    }

    public function test_complemento_do_tomador_acentuado_e_medido_em_caracteres(): void
    {
        // xCpl admite 156 caracteres (TSComplementoEndereco): 156 "ã" são 312 bytes.
        $request = $this->createValidDpsRequest(
            tomador: new TomadorRequest(
                documento: '33444555000181',
                isCnpj: true,
                razaoSocial: 'Tomador Ltda',
                telefone: null,
                email: null,
                logradouro: 'Rua B',
                numero: '200',
                complemento: str_repeat('ã', 156),
                bairro: 'Centro',
                codigoMunicipio: '3550308',
                uf: 'SP',
                cep: '02002002',
            ),
        );

        $this->validator->validate($request);
        $this->addToAssertionCount(1);
    }

    public function test_invalid_numero_throws(): void
    {
        $request = $this->createValidDpsRequest(numero: 0);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('nDPS deve ser numérico de 1 a 15 dígitos');
        $this->validator->validate($request);
    }

    public function test_empty_versao_aplicacao_throws(): void
    {
        $request = $this->createValidDpsRequest(versaoAplicacao: '');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('verAplic é obrigatória');
        $this->validator->validate($request);
    }

    public function test_empty_prestador_razao_social_passes(): void
    {
        $request = $this->createValidDpsRequest(prestadorRazaoSocial: '');

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_empty_tomador_razao_social_throws(): void
    {
        $request = $this->createValidDpsRequest(tomadorRazaoSocial: '');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('xNome do tomador é obrigatória');
        $this->validator->validate($request);
    }

    public function test_empty_discriminacao_throws(): void
    {
        $request = $this->createValidDpsRequest(discriminacao: '');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('xDescServ é obrigatória');
        $this->validator->validate($request);
    }

    public function test_aliquota_iss_above_max_tsdec1v2_throws(): void
    {
        // pAliq é TSDec1V2 (máx 9.99): 10.00 tem 2 dígitos inteiros e é rejeitado pelo XSD.
        $request = $this->createValidDpsRequest(aliquotaIss: 10.0);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('pAliq deve estar entre 0 e 9.99 (TSDec1V2)');
        $this->validator->validate($request);
    }

    public function test_aliquota_iss_below_0_throws(): void
    {
        $request = $this->createValidDpsRequest(aliquotaIss: -1);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('pAliq deve estar entre 0 e 9.99 (TSDec1V2)');
        $this->validator->validate($request);
    }

    public function test_ptottribsn_acima_de_99_99_throws(): void
    {
        // pTotTribSN é TSDec2V2 (máx 99.99): 100 tem 3 dígitos inteiros e é rejeitado pelo XSD.
        $servico = new ServicoRequest(
            discriminacao: 'Serviço de teste',
            codigoTributacao: '010101',
            valorServicos: 1000.0,
            descontoIncondicionado: 0,
            descontoCondicionado: 0,
            aliquotaIss: 5.0,
            codigoNbs: '123456789',
            totTribTipo: 'pTotTribSN',
            pTotTribSN: 100.0,
        );
        $request = $this->createValidDpsRequest(servico: $servico);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('pTotTribSN deve estar entre 0 e 99.99 (TSDec2V2)');
        $this->validator->validate($request);
    }

    public function test_tomador_exterior_sem_campos_obrigatorios_throws(): void
    {
        // Tomador com codigoPais setado (exterior) exige cEndPost/xCidade/xEstProvReg (TCEnderExt).
        $request = $this->createValidDpsRequest();
        $request = new DpsRequest(
            tipoAmbiente: $request->tipoAmbiente,
            dataEmissao: $request->dataEmissao,
            versaoAplicacao: $request->versaoAplicacao,
            serie: $request->serie,
            numero: $request->numero,
            dataCompetencia: $request->dataCompetencia,
            tipoEmissao: $request->tipoEmissao,
            codigoMunicipioEmissor: $request->codigoMunicipioEmissor,
            prestador: $request->prestador,
            servico: $request->servico,
            indDest: $request->indDest,
            tomador: new TomadorRequest(
                documento: '33444555000181',
                isCnpj: true,
                razaoSocial: 'Tomador Exterior',
                telefone: null,
                email: null,
                logradouro: 'Main Street',
                numero: '200',
                complemento: null,
                bairro: 'Downtown',
                codigoMunicipio: '0000000',
                uf: 'SP',
                cep: '00000000',
                codigoPais: 'US',
                // cEndPost/xCidade/xEstProvReg ausentes de propósito
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('para endereço exterior');
        $this->validator->validate($request);
    }

    public function test_tomador_exterior_completo_passa(): void
    {
        $request = $this->createValidDpsRequest();
        $request = new DpsRequest(
            tipoAmbiente: $request->tipoAmbiente,
            dataEmissao: $request->dataEmissao,
            versaoAplicacao: $request->versaoAplicacao,
            serie: $request->serie,
            numero: $request->numero,
            dataCompetencia: $request->dataCompetencia,
            tipoEmissao: $request->tipoEmissao,
            codigoMunicipioEmissor: $request->codigoMunicipioEmissor,
            prestador: $request->prestador,
            servico: $request->servico,
            indDest: $request->indDest,
            tomador: new TomadorRequest(
                documento: '33444555000181',
                isCnpj: true,
                razaoSocial: 'Tomador Exterior',
                telefone: null,
                email: null,
                logradouro: 'Main Street',
                numero: '200',
                complemento: null,
                bairro: 'Downtown',
                codigoMunicipio: '0000000',
                uf: 'SP',
                cep: '00000000',
                codigoPais: 'US',
                codigoPostalExterior: '10001',
                nomeCidadeExterior: 'New York',
                estadoProvinciaExterior: 'NY',
            ),
        );

        $this->validator->validate($request);

        $this->assertTrue(true);
    }

    public function test_valor_servicos_zero_throws(): void
    {
        $request = $this->createValidDpsRequest(valorServicos: 0);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('vServ deve ser maior que zero');
        $this->validator->validate($request);
    }

    public function test_multiple_basic_errors(): void
    {
        $request = $this->createValidDpsRequest(
            tipoAmbiente: 3,
            serie: 0,
            numero: 0,
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('tpAmb inválido');
        $this->validator->validate($request);
    }

    // --- IBS/CBS validation tests ---

    public function test_valid_ibscbs_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs();

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_data_competencia_before_2026_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            dataCompetencia: '2025-06-01'
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0850');
        $this->validator->validate($request);
    }

    public function test_ibscbs_data_competencia_2026_01_01_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            dataCompetencia: '2026-01-01'
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_without_nbs_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(codigoNbs: null);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E1508');
        $this->validator->validate($request);
    }

    public function test_ibscbs_cindop_empty_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(cIndOp: '');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cIndOp');
        $this->validator->validate($request);
    }

    public function test_ibscbs_cindop_invalid_format_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(cIndOp: '12345');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cIndOp deve ter 6 dígitos numéricos');
        $this->validator->validate($request);
    }

    public function test_ibscbs_inddest_empty_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(indDest: '');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('indDest é obrigatório');
        $this->validator->validate($request);
    }

    public function test_ibscbs_cst_empty_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(cst: '');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('CST');
        $this->validator->validate($request);
    }

    public function test_ibscbs_cst_invalid_format_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(cst: '12');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('CST deve ter 3 dígitos numéricos');
        $this->validator->validate($request);
    }

    public function test_ibscbs_cclasstrib_empty_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(cClassTrib: '');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cClassTrib');
        $this->validator->validate($request);
    }

    public function test_ibscbs_cclasstrib_invalid_format_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(cClassTrib: '12345');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cClassTrib deve ter 6 dígitos numéricos');
        $this->validator->validate($request);
    }

    public function test_ibscbs_ccredpres_invalid_format_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(cCredPres: '123');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cCredPres deve ter 2 dígitos numéricos');
        $this->validator->validate($request);
    }

    public function test_ibscbs_ccredpres_valid_format_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(cCredPres: '01');

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    // E0959: cClassTrib first 3 digits must equal CST
    public function test_ibscbs_cclasstrib_mismatch_cst_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '100',
            cClassTrib: '200123'
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0959');
        $this->validator->validate($request);
    }

    public function test_ibscbs_cclasstrib_matches_cst_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '100',
            cClassTrib: '100123'
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    // E0970: cClassTribReg first 3 digits must equal CSTReg
    public function test_ibscbs_cclasstribreg_mismatch_cstreg_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '100',
            cClassTrib: '100123',
            tribRegular: new IbsCbsTribRegularRequest(
                cstReg: '200',
                cClassTribReg: '300456',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0970');
        $this->validator->validate($request);
    }

    public function test_ibscbs_cclasstribreg_matches_cstreg_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '100',
            cClassTrib: '100123',
            tribRegular: new IbsCbsTribRegularRequest(
                cstReg: '200',
                cClassTribReg: '200456',
            ),
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    // E0908: indDest=0, dest must be null
    public function test_ibscbs_inddest_zero_with_dest_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            indDest: '0',
            dest: new IbsCbsDestRequest(
                xNome: 'Destinatário Teste',
                cnpj: '11444777000161',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0908');
        $this->validator->validate($request);
    }

    // NT 009, item 2.11: indDest (1-1) e dest valem para toda DPS, mesmo sem o grupo IBSCBS.
    public function test_inddest_e_obrigatorio_mesmo_sem_ibscbs(): void
    {
        $request = $this->createValidDpsRequest(indDest: '');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('indDest é obrigatório');
        $this->validator->validate($request);
    }

    public function test_inddest_invalido_sem_ibscbs_throws(): void
    {
        $request = $this->createValidDpsRequest(indDest: '2');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('indDest inválido');
        $this->validator->validate($request);
    }

    public function test_inddest_um_com_dest_sem_ibscbs_passa(): void
    {
        $request = $this->createValidDpsRequest(
            indDest: '1',
            dest: new IbsCbsDestRequest(xNome: 'Destinatário Teste', cnpj: '11444777000161'),
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_inddest_um_sem_dest_sem_ibscbs_throws(): void
    {
        $request = $this->createValidDpsRequest(indDest: '1');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0910');
        $this->validator->validate($request);
    }

    // E0910: indDest=1, dest must be provided
    public function test_ibscbs_inddest_one_without_dest_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            indDest: '1',
            dest: null,
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0910');
        $this->validator->validate($request);
    }

    public function test_ibscbs_inddest_zero_without_dest_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            indDest: '0',
            dest: null,
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_inddest_one_with_dest_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            indDest: '1',
            dest: new IbsCbsDestRequest(
                xNome: 'Destinatário Teste',
                cnpj: '11444777000161',
            ),
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_dest_without_xnome_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            indDest: '1',
            dest: new IbsCbsDestRequest(
                xNome: '',
                cnpj: '11444777000161',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Nome do destinatário');
        $this->validator->validate($request);
    }

    public function test_ibscbs_dest_terceiro_exterior_completo_passa(): void
    {
        // Destinatário terceiro (indDest=1) no exterior: ramo endExt do TCEndereco.
        $request = $this->createValidDpsRequestWithIbscbs(
            indDest: '1',
            dest: new IbsCbsDestRequest(
                xNome: 'Acme Inc.',
                nif: 'US-987654',
                logradouro: '5th Avenue',
                numero: '100',
                bairro: 'Manhattan',
                codigoPais: 'US',
                codigoPostalExterior: '10001',
                nomeCidadeExterior: 'New York',
                estadoProvinciaExterior: 'NY',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_dest_terceiro_exterior_incompleto_throws(): void
    {
        // Exterior sem xCidade/xEstProvReg: antes escapava toda validação de endereço; agora falha.
        $request = $this->createValidDpsRequestWithIbscbs(
            indDest: '1',
            dest: new IbsCbsDestRequest(
                xNome: 'Acme Inc.',
                nif: 'US-987654',
                logradouro: '5th Avenue',
                numero: '100',
                bairro: 'Manhattan',
                codigoPais: 'US',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('endExt');
        $this->validator->validate($request);
    }

    public function test_ibscbs_dest_exterior_e_nacional_mutuamente_exclusivos_throws(): void
    {
        // codigoPais + cMun/CEP simultâneos violam o choice endNac|endExt do TCEndereco.
        $request = $this->createValidDpsRequestWithIbscbs(
            indDest: '1',
            dest: new IbsCbsDestRequest(
                xNome: 'Acme Inc.',
                nif: 'US-987654',
                logradouro: '5th Avenue',
                numero: '100',
                bairro: 'Manhattan',
                codigoMunicipio: '3550308',
                cep: '01310100',
                codigoPais: 'US',
                codigoPostalExterior: '10001',
                nomeCidadeExterior: 'New York',
                estadoProvinciaExterior: 'NY',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('mutuamente exclusivos');
        $this->validator->validate($request);
    }

    public function test_ibscbs_with_diferimento_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            diferimento: new IbsCbsDiferimentoRequest(
                pDifUF: 10.0,
                pDifMun: 5.0,
                pDifCBS: 8.0,
            ),
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_diferimento_todos_zero_throws(): void
    {
        // gDif com todos pDif* = 0 é semanticamente vazio: deve ser omitido, não enviado zerado.
        $request = $this->createValidDpsRequestWithIbscbs(
            diferimento: new IbsCbsDiferimentoRequest(
                pDifUF: 0.0,
                pDifMun: 0.0,
                pDifCBS: 0.0,
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('todos os percentuais');
        $this->validator->validate($request);
    }

    public function test_ibscbs_with_all_optional_fields_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            indDest: '1',
            indFinal: '1',
            tpOper: '1',
            tpEnteGov: '1',
            cCredPres: '01',
            dest: new IbsCbsDestRequest(
                xNome: 'Destinatário Teste',
                cnpj: '11444777000161',
                logradouro: 'Rua Teste',
                numero: '123',
                bairro: 'Centro',
                codigoMunicipio: '3550308',
                uf: 'SP',
                cep: '01001001',
                fone: '11999999999',
                email: 'teste@teste.com',
            ),
            tribRegular: new IbsCbsTribRegularRequest(
                cstReg: '100',
                cClassTribReg: '100456',
            ),
            diferimento: new IbsCbsDiferimentoRequest(
                pDifUF: 10.0,
                pDifMun: 5.0,
                pDifCBS: 8.0,
            ),
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_without_ibscbs_does_not_validate_ibscbs_rules(): void
    {
        $request = $this->createValidDpsRequest(ibscbs: null);

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    // --- cClassTrib repository validation tests ---

    public function test_ibscbs_cclasstrib_not_found_in_table_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cClassTrib: '999999',
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('não encontrado na tabela oficial');
        $this->validatorWithRepo->validate($request);
    }

    public function test_ibscbs_cclasstrib_not_valid_for_nfse_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '820',
            cClassTrib: '820007',
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('não é suportado para NFS-e');
        $this->validatorWithRepo->validate($request);
    }

    public function test_ibscbs_cclasstrib_with_diferimento_when_not_allowed_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cClassTrib: '000001',
            diferimento: new IbsCbsDiferimentoRequest(
                pDifUF: 10.0,
                pDifMun: 5.0,
                pDifCBS: 8.0,
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('não deve ser informado');
        $this->validatorWithRepo->validate($request);
    }

    public function test_ibscbs_cclasstrib_without_diferimento_when_required_throws(): void
    {
        $customRepo = new InMemoryCstClassTribRepository([
            '511001' => new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CstClassTribProperties(
                cClassTrib: '511001',
                cst: '511',
                descricao: 'Test diferimento required',
                validoParaNfse: true,
                permiteDiferimento: true,
                exigeGrupoTributacaoRegular: false,
            ),
        ]);

        $validator = new DpsValidator($customRepo);
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '511',
            cClassTrib: '511001',
            diferimento: null,
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('deve ser informado');
        $validator->validate($request);
    }

    public function test_ibscbs_cclasstrib_with_tribregular_when_not_required_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cClassTrib: '000001',
            tribRegular: new IbsCbsTribRegularRequest(
                cstReg: '100',
                cClassTribReg: '100001',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('não deve ser informado');
        $this->validatorWithRepo->validate($request);
    }

    public function test_ibscbs_cclasstrib_without_tribregular_when_required_throws(): void
    {
        $customRepo = new InMemoryCstClassTribRepository([
            '511002' => new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CstClassTribProperties(
                cClassTrib: '511002',
                cst: '511',
                descricao: 'Test trib regular required',
                validoParaNfse: true,
                permiteDiferimento: false,
                exigeGrupoTributacaoRegular: true,
            ),
        ]);

        $validator = new DpsValidator($customRepo);
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '511',
            cClassTrib: '511002',
            tribRegular: null,
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('deve ser informado');
        $validator->validate($request);
    }

    public function test_ibscbs_cclasstribreg_not_found_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cClassTrib: '000001',
            cst: '000',
            tribRegular: new IbsCbsTribRegularRequest(
                cstReg: '200',
                cClassTribReg: '999999',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('não encontrado na tabela oficial');
        $this->validatorWithRepo->validate($request);
    }

    public function test_ibscbs_with_repo_valid_data_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '000',
            cClassTrib: '000001',
        );

        $this->validatorWithRepo->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_with_repo_diferimento_and_tribregular_passes(): void
    {
        $customRepo = new InMemoryCstClassTribRepository([
            '555001' => new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CstClassTribProperties(
                cClassTrib: '555001',
                cst: '555',
                descricao: 'Test code with both flags',
                validoParaNfse: true,
                permiteDiferimento: true,
                exigeGrupoTributacaoRegular: true,
            ),
            '100001' => new \MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\CstClassTribProperties(
                cClassTrib: '100001',
                cst: '100',
                descricao: 'Regular test code',
                validoParaNfse: true,
                permiteDiferimento: false,
                exigeGrupoTributacaoRegular: false,
            ),
        ]);

        $validator = new DpsValidator($customRepo);
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '555',
            cClassTrib: '555001',
            diferimento: new IbsCbsDiferimentoRequest(
                pDifUF: 10.0,
                pDifMun: 5.0,
                pDifCBS: 8.0,
            ),
            tribRegular: new IbsCbsTribRegularRequest(
                cstReg: '100',
                cClassTribReg: '100001',
            ),
        );

        $validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_without_repo_still_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            cst: '999',
            cClassTrib: '999999',
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    // --- gRefNFSe tests ---

    public function test_ibscbs_ref_nfse_with_tpoper_2_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            tpOper: '2',
            refNFSeList: ['12345678901234567890123456789012345678901234567890'],
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_ref_nfse_with_tpoper_3_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            tpOper: '3',
            refNFSeList: ['12345678901234567890123456789012345678901234567890'],
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    public function test_ibscbs_ref_nfse_missing_when_tpoper_2_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            tpOper: '2',
            refNFSeList: null,
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('gRefNFSe deve ser informado');
        $this->validator->validate($request);
    }

    public function test_ibscbs_ref_nfse_present_when_tpoper_1_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            tpOper: '1',
            refNFSeList: ['12345678901234567890123456789012345678901234567890'],
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('não pode ser informado');
        $this->validator->validate($request);
    }

    public function test_ibscbs_ref_nfse_present_without_tpoper_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            tpOper: null,
            refNFSeList: ['12345678901234567890123456789012345678901234567890'],
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('não pode ser informado se tpOper não foi informado');
        $this->validator->validate($request);
    }

    public function test_ibscbs_ref_nfse_invalid_format_throws(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            tpOper: '2',
            refNFSeList: ['invalid'],
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0907');
        $this->validator->validate($request);
    }

    public function test_ibscbs_ref_nfse_multiple_valid_passes(): void
    {
        $request = $this->createValidDpsRequestWithIbscbs(
            tpOper: '3',
            refNFSeList: [
                '12345678901234567890123456789012345678901234567890',
                '22345678901234567890123456789012345678901234567890',
            ],
        );

        $this->validator->validate($request);

        $this->expectNotToPerformAssertions();
    }

    // --- Novos campos Servico validation tests ---

    private function createBaseServicoRequest(
        ?string $discriminacao = 'Serviço de teste',
        ?string $codigoTributacao = '010101',
        ?string $codigoMunicipioPrestacao = '3550308',
        ?float $valorServicos = 1000.0,
        ?string $codigoNbs = '123456789',
    ): ServicoRequest {
        return new ServicoRequest(
            discriminacao: $discriminacao ?? 'Serviço de teste',
            codigoTributacao: $codigoTributacao ?? '010101',
            codigoMunicipioPrestacao: $codigoMunicipioPrestacao ?? '3550308',
            valorServicos: $valorServicos ?? 1000.0,
            codigoNbs: $codigoNbs,
            tribISSQN: '1',
            tpRetISSQN: '1',
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
        );
    }

    private function createServicoWith(?array $overrides = []): ServicoRequest
    {
        $s = new ServicoRequest(
            discriminacao: 'Serviço de teste',
            codigoTributacao: '010101',
            codigoMunicipioPrestacao: '3550308',
            valorServicos: 1000.0,
            codigoNbs: '123456789',
            tribISSQN: '1',
            tpRetISSQN: '1',
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
        );

        foreach ($overrides as $key => $value) {
            $s->$key = $value;
        }

        return $s;
    }

    public function test_codigo_pais_prestacao_invalid_format_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                codigoPaisPrestacao: '12',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cPaisPrestacao');
        $this->validator->validate($request);
    }

    public function test_codigo_pais_prestacao_valid_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                codigoPaisPrestacao: 'US',
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_codigo_tributacao_municipal_invalid_format_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                codigoTributacaoMunicipal: '12',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cTribMun');
        $this->validator->validate($request);
    }

    public function test_codigo_tributacao_municipal_valid_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                codigoTributacaoMunicipal: '123',
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_codigo_interno_contribuinte_too_long_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                codigoInternoContribuinte: 'ABC-123',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cIntContrib');
        $this->validator->validate($request);
    }

    public function test_valor_recebido_zero_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                valorRecebido: 0,
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('vReceb');
        $this->validator->validate($request);
    }

    public function test_valor_recebido_positive_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                valorRecebido: 500.0,
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_com_exterior_valid_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                comExterior: new ComExteriorRequest(
                    modoPrestacao: 1,
                    vinculoPrestador: 2,
                    codigoMoeda: '840',
                    mecanismoApoioPrestador: '01',
                    mecanismoApoioTomador: '01',
                    movimentacaoTemporaria: '1',
                    enviarMDIC: '0',
                ),
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_com_exterior_without_modo_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                comExterior: new ComExteriorRequest(
                    vinculoPrestador: 2,
                ),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('mdPrestacao');
        $this->validator->validate($request);
    }

    public function test_docref_obrigatorio_quando_emitido_por_tomador_throws(): void
    {
        // docRef é obrigatório quando tpEmit=2 (Tomador) - XSD documenta a regra contextual.
        $request = $this->createValidDpsRequest(
            tipoEmissao: 2,
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('docRef é obrigatório');
        $this->validator->validate($request);
    }

    public function test_com_exterior_sem_mecanismos_obrigatorios_throws(): void
    {
        // mecAFComexP/mecAFComexT/movTempBens/mdic são obrigatórios no XSD (minOccurs=1).
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                comExterior: new ComExteriorRequest(
                    modoPrestacao: 1,
                    vinculoPrestador: 2,
                    codigoMoeda: '840',
                    // mecAFComexP/mecAFComexT/movTempBens/mdic ausentes
                ),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('mecAFComexP é obrigatório');
        $this->validator->validate($request);
    }

    public function test_com_exterior_invalid_moeda_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                comExterior: new ComExteriorRequest(
                    modoPrestacao: 1,
                    vinculoPrestador: 2,
                    codigoMoeda: 'US',
                ),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('tpMoeda');
        $this->validator->validate($request);
    }

    public function test_atv_evento_valid_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '120101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                atvEvento: new AtvEventoRequest(
                    descricao: 'Feira Tecnológica',
                    dataInicio: '2026-06-01',
                    dataFim: '2026-06-10',
                    identificacaoEvento: 'EVENTO12345678901234567890',
                ),
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_atv_evento_without_descricao_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                atvEvento: new AtvEventoRequest(
                    dataInicio: '2026-06-01',
                    dataFim: '2026-06-10',
                ),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('xNome');
        $this->validator->validate($request);
    }

    public function test_atv_evento_data_fim_before_inicio_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                atvEvento: new AtvEventoRequest(
                    descricao: 'Teste',
                    dataInicio: '2026-06-10',
                    dataFim: '2026-06-01',
                ),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('dtIni não pode ser posterior');
        $this->validator->validate($request);
    }

    public function test_info_compl_with_itens_pedido_too_long_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                infoCompl: new \MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\InfoComplRequest(
                    itensPedido: [str_repeat('x', 256)],
                ),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('xItemPed');
        $this->validator->validate($request);
    }

    public function test_info_compl_item_pedido_61_chars_viola_tsnumeroendereco(): void
    {
        // TSNumeroEndereco tem maxLength=60. 61 chars antes passava (limite errado de 255).
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                tribISSQN: '1',
                tpRetISSQN: '1',
                infoCompl: new \MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\InfoComplRequest(
                    itensPedido: [str_repeat('x', 61)],
                ),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('xItemPed #0 deve ter 1 a 60 caracteres');
        $this->validator->validate($request);
    }

    public function test_info_compl_mais_de_99_itens_pedido_viola_maxoccurs(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                tribISSQN: '1',
                tpRetISSQN: '1',
                infoCompl: new \MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\InfoComplRequest(
                    itensPedido: array_fill(0, 100, 'item'),
                ),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('no máximo 99 itens');
        $this->validator->validate($request);
    }

    public function test_desconto_incondicionado_negativo_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: -10.0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('vDescIncond não pode ser negativo');
        $this->validator->validate($request);
    }

    public function test_descontos_excedendo_valor_servico_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 600.0,
                descontoCondicionado: 400.0, // soma = 1000 = vServ, vTotal = 0 (não positivo)
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('deve ser menor que vServ');
        $this->validator->validate($request);
    }

    public function test_descontos_dentro_do_valor_servico_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                valorServicos: 1000.0,
                descontoIncondicionado: 300.0,
                descontoCondicionado: 200.0, // soma = 500 < 1000, vTotal = 500
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                codigoPaisPrestacao: 'US',
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_exig_susp_valid_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                exigSusp: new ExigSuspRequest(
                    tipoSuspensao: 1,
                    numeroProcesso: '123456789012345678901234567890',
                ),
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_exig_susp_invalid_tipo_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                exigSusp: new ExigSuspRequest(tipoSuspensao: 99),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('tpSusp');
        $this->validator->validate($request);
    }

    public function test_beneficio_municipal_valid_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                beneficioMunicipal: new BeneficioMunicipalRequest(
                    numeroBeneficio: '12345678901234',
                ),
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_beneficio_municipal_vred_excedendo_valor_servico_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                beneficioMunicipal: new BeneficioMunicipalRequest(
                    numeroBeneficio: '12345678901234',
                    valorReducaoBC: 1500.0, // benefício > serviço, BC negativa
                ),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('vRedBCBM não pode exceder vServ');
        $this->validator->validate($request);
    }

    public function test_beneficio_municipal_empty_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                beneficioMunicipal: new BeneficioMunicipalRequest(),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('nBM');
        $this->validator->validate($request);
    }

    public function test_trib_federal_valid_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                tribFederal: new TribFederalRequest(
                    pisCofinsCst: '01',
                    pisCofinsTipo: '1',
                    pisCofinsAliquotaPis: 1.65,
                    pisCofinsAliquotaCofins: 7.60,
                ),
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_trib_federal_invalid_cst_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                tribFederal: new TribFederalRequest(pisCofinsCst: 'X'),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('CST do PIS/COFINS');
        $this->validator->validate($request);
    }

    public function test_trib_federal_missing_tipo_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                tribFederal: new TribFederalRequest(pisCofinsCst: '01'),
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('tipo do PIS/COFINS é obrigatório');
        $this->validator->validate($request);
    }

    public function test_tot_trib_invalid_tipo_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                totTribTipo: 'invalid',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('totTribTipo');
        $this->validator->validate($request);
    }

    public function test_tot_trib_ausente_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                tribISSQN: '1',
                tpRetISSQN: '1',
                // totTribTipo ausente
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('totTribTipo é obrigatório');
        $this->validator->validate($request);
    }

    public function test_tot_trib_v_tot_trib_missing_fields_throws(): void
    {
        // vTotTrib exige vTotTribFed/Est/Mun (TCTribTotalMonet) - a lib não presume valores.
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                tribISSQN: '1',
                tpRetISSQN: '1',
                totTribTipo: 'vTotTrib',
                // vTotTribFed/Est/Mun ausentes
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('vTotTribFed é obrigatório');
        $this->validator->validate($request);
    }

    public function test_tot_trib_p_tot_trib_missing_fields_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                totTribTipo: 'pTotTrib',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('pTotTribFed');
        $this->validator->validate($request);
    }

    public function test_tot_trib_p_tot_trib_all_fields_passes(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                totTribTipo: 'pTotTrib',
                pTotTribFed: 10.0,
                pTotTribEst: 5.0,
                pTotTribMun: 3.0,
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_tot_trib_ind_tot_trib_without_value_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                totTribTipo: 'indTotTrib',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('indTotTrib é obrigatório');
        $this->validator->validate($request);
    }

    public function test_tot_trib_p_tot_trib_sn_without_value_throws(): void
    {
        $request = $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                totTribTipo: 'pTotTribSN',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('pTotTribSN é obrigatório');
        $this->validator->validate($request);
    }

    // ===== Regressão auditoria NT 004 (v2.2.3): conformidade IBS/CBS contra XSD v1.01 =====

    public function test_nt004_dest_endereco_sem_cep_throws(): void
    {
        // Bug 7: antes a lib fabricava CEP '00000000'. Agora exige CEP no endNac.
        $request = $this->createValidDpsRequestWithIbscbs(
            dest: new IbsCbsDestRequest(
                cnpj: '11444777000161',
                xNome: 'Destinatário Ltda',
                logradouro: 'Rua X',
                numero: '10',
                bairro: 'Centro',
                codigoMunicipio: '3550308',
                uf: 'SP',
                // cep ausente
            ),
        );
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('CEP do destinatário é obrigatório');
        $this->validator->validate($request);
    }

    public function test_nt004_dest_endereco_sem_numero_throws(): void
    {
        // Bug 8: antes gerava <nro></nro> vazio (viola TSNumeroEndereco minLength=1).
        $request = $this->createValidDpsRequestWithIbscbs(
            dest: new IbsCbsDestRequest(
                cnpj: '11444777000161',
                xNome: 'Destinatário Ltda',
                logradouro: 'Rua X',
                bairro: 'Centro',
                codigoMunicipio: '3550308',
                uf: 'SP',
                cep: '01001000',
                // numero ausente
            ),
        );
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('nro do destinatário é obrigatório');
        $this->validator->validate($request);
    }

    public function test_nt004_refnfse_acima_de_99_throws(): void
    {
        // XSD: refNFSe maxOccurs=99 (gRefNFSe). 100 chaves deve falhar.
        $chave = str_repeat('1', 50);
        $request = $this->createValidDpsRequestWithIbscbs(
            tpOper: '2',
            refNFSeList: array_fill(0, 100, $chave),
        );
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('no máximo 99 refNFSe');
        $this->validator->validate($request);
    }

    public function test_tomador_sem_endereco_passa(): void
    {
        $request = $this->createValidDpsRequest(
            tomador: new TomadorRequest(
                documento: '52998224725',
                isCnpj: false,
                razaoSocial: 'Consumidor Final',
                telefone: null,
                email: null,
                logradouro: null,
                numero: null,
                complemento: null,
                bairro: null,
                codigoMunicipio: null,
                uf: null,
                cep: null,
            ),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_tomador_com_endereco_parcial_sem_numero_falha(): void
    {
        $request = $this->createValidDpsRequest(
            tomador: new TomadorRequest(
                documento: '52998224725',
                isCnpj: false,
                razaoSocial: 'Tomador',
                telefone: null,
                email: null,
                logradouro: 'Rua B',
                numero: null,
                complemento: null,
                bairro: 'Centro',
                codigoMunicipio: '3550308',
                uf: 'SP',
                cep: '02002002',
            ),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('nro do tomador é obrigatório quando há endereço');
        $this->validator->validate($request);
    }

    public function test_cst_piscofins_invalido_falha(): void
    {
        $request = $this->createValidDpsRequest(
            servico: $this->servicoComCstPisCofins('57'),
        );

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('CST do PIS/COFINS inválido');
        $this->validator->validate($request);
    }

    public function test_cst_piscofins_valido_passa(): void
    {
        $request = $this->createValidDpsRequest(
            servico: $this->servicoComCstPisCofins('06'),
        );

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    private function servicoComCstPisCofins(string $cst): ServicoRequest
    {
        return new ServicoRequest(
            discriminacao: 'Serviço de teste',
            codigoTributacao: '010101',
            codigoMunicipioPrestacao: '3550308',
            valorServicos: 1000.0,
            descontoIncondicionado: 0,
            descontoCondicionado: 0,
            aliquotaIss: 5.0,
            codigoNbs: '123456789',
            totTribTipo: 'indTotTrib',
            indTotTrib: '0',
            tribISSQN: '1',
            tpRetISSQN: '1',
            tribFederal: new TribFederalRequest(
                pisCofinsCst: $cst,
                pisCofinsTipo: '0',
            ),
        );
    }

    private function createValidDpsRequest(
        int $tipoAmbiente = 1,
        string $dataEmissao = '2026-06-15T10:00:00-03:00',
        string $versaoAplicacao = '1.0.0',
        int $serie = 1,
        int $numero = 123,
        string $dataCompetencia = '2026-06-01',
        int $tipoEmissao = 1,
        string $codigoMunicipioEmissor = '3550308',
        string $prestadorRazaoSocial = 'Prestador Ltda',
        string $tomadorRazaoSocial = 'Tomador Ltda',
        string $discriminacao = 'Serviço de teste',
        float $aliquotaIss = 5.0,
        float $valorServicos = 1000.0,
        ?string $codigoNbs = '123456789',
        ?IbsCbsRequest $ibscbs = null,
        ?ObraRequest $obra = null,
        ?ServicoRequest $servico = null,
        ?TomadorRequest $tomador = null,
        string $finNFSe = '0',
        string $indDest = '0',
        ?IbsCbsDestRequest $dest = null,
    ): DpsRequest {
        return new DpsRequest(
            tipoAmbiente: $tipoAmbiente,
            dataEmissao: $dataEmissao,
            versaoAplicacao: $versaoAplicacao,
            serie: $serie,
            numero: $numero,
            dataCompetencia: $dataCompetencia,
            tipoEmissao: $tipoEmissao,
            codigoMunicipioEmissor: $codigoMunicipioEmissor,
            prestador: new PrestadorRequest(
                documento: '11444777000161',
                isCnpj: true,
                inscricaoMunicipal: '123456',
                razaoSocial: $prestadorRazaoSocial,
                telefone: null,
                email: null,
                logradouro: 'Rua A',
                numero: '100',
                complemento: null,
                bairro: 'Centro',
                codigoMunicipio: '3550308',
                uf: 'SP',
                cep: '01001001',
                regimeTributario: RegimeTributario::SIMPLES_NACIONAL->value,
            ),
            tomador: $tomador ?? new TomadorRequest(
                documento: '33444555000181',
                isCnpj: true,
                razaoSocial: $tomadorRazaoSocial,
                telefone: null,
                email: null,
                logradouro: 'Rua B',
                numero: '200',
                complemento: null,
                bairro: 'Centro',
                codigoMunicipio: '3550308',
                uf: 'SP',
                cep: '02002002',
            ),
            servico: $servico ?? new ServicoRequest(
                discriminacao: $discriminacao,
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: $valorServicos,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: $aliquotaIss,
                codigoNbs: $codigoNbs,
                obra: $obra,
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
            indDest: $indDest,
            dest: $dest,
            ibscbs: $ibscbs,
            finNFSe: $finNFSe,
        );
    }

    public function test_obra_with_cobra_passes(): void
    {
        $request = $this->createValidDpsRequest(
            obra: new ObraRequest(cObra: 'CNO123456789'),
        );
        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_obra_with_cib_passes(): void
    {
        $request = $this->createValidDpsRequest(
            obra: new ObraRequest(cCIB: '12345678'),
        );
        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_obra_with_endereco_passes(): void
    {
        $request = $this->createValidDpsRequest(
            obra: new ObraRequest(
                endereco: new IbsCbsEnderecoObraRequest(
                    cep: '01001001',
                    xLgr: 'Rua da Obra',
                    nro: '100',
                    xBairro: 'Industrial',
                ),
            ),
        );
        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_obra_without_any_choice_throws(): void
    {
        $request = $this->createValidDpsRequest(
            obra: new ObraRequest(),
        );
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cObra, cCIB ou end');
        $this->validator->validate($request);
    }

    public function test_obra_with_multiple_choices_throws(): void
    {
        $request = $this->createValidDpsRequest(
            obra: new ObraRequest(
                cObra: 'CNO123',
                cCIB: '12345678',
            ),
        );
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('mutuamente exclusivos');
        $this->validator->validate($request);
    }

    public function test_obra_invalid_cib_format_throws(): void
    {
        $request = $this->createValidDpsRequest(
            obra: new ObraRequest(cCIB: '1234567'),
        );
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('8 caracteres');
        $this->validator->validate($request);
    }

    // ===== NT 009 v1.01, item 2.12: comExt (nFatura, vFatura, nDUIMP, nDUE, nContCambio e mdPrestacao 5) =====

    /** @param array<string, mixed> $campos campos de ComExteriorRequest que substituem os do caso válido */
    private function requestComExterior(array $campos = []): DpsRequest
    {
        $base = [
            'modoPrestacao' => 1,
            'vinculoPrestador' => 2,
            'codigoMoeda' => '840',
            'mecanismoApoioPrestador' => '01',
            'mecanismoApoioTomador' => '01',
            'movimentacaoTemporaria' => '1',
            'enviarMDIC' => '0',
        ];

        return $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                comExterior: new ComExteriorRequest(...array_merge($base, $campos)),
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );
    }

    public function test_com_exterior_com_campos_novos_da_nt009_passa(): void
    {
        $request = $this->requestComExterior([
            'modoPrestacao' => 5,
            'numeroFatura' => '2026000123',
            'valorFatura' => 1500.50,
            'movimentacaoTemporaria' => '2',
            'numeroDeclaracaoUnicaImportacao' => '261234567890123',
            'numeroContratoCambio' => '9988776655',
        ]);

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    public function test_com_exterior_movimentacao_vinculada_a_importacao_exige_nduimp(): void
    {
        $request = $this->requestComExterior(['movimentacaoTemporaria' => '2']);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0352');
        $this->validator->validate($request);
    }

    public function test_com_exterior_movimentacao_vinculada_a_exportacao_exige_ndue(): void
    {
        $request = $this->requestComExterior(['movimentacaoTemporaria' => '3']);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0356');
        $this->validator->validate($request);
    }

    public function test_com_exterior_movimentacao_vinculada_a_exportacao_com_ndue_passa(): void
    {
        $request = $this->requestComExterior([
            'movimentacaoTemporaria' => '3',
            'numeroDeclaracaoUnicaExportacao' => '26BR0001234567',
        ]);

        $this->validator->validate($request);
        $this->expectNotToPerformAssertions();
    }

    /** @param array<string, string> $campos */
    #[DataProvider('declaracoesComMovimentacaoNao')]
    public function test_com_exterior_sem_movimentacao_nao_admite_declaracoes(array $campos): void
    {
        $request = $this->requestComExterior(['movimentacaoTemporaria' => '1', ...$campos]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0354');
        $this->validator->validate($request);
    }

    /** @return array<string, array{array<string, string>}> */
    public static function declaracoesComMovimentacaoNao(): array
    {
        return [
            'nDUIMP' => [['numeroDeclaracaoUnicaImportacao' => '261234567890123']],
            'nDUE' => [['numeroDeclaracaoUnicaExportacao' => '26BR0001234567']],
        ];
    }

    // ===== NT 009 v1.01, item 2.14: atvEvento obrigatório no item 12 e no subitem 17.10 (E0390 e E0392) =====

    private function requestAtvEvento(string $cTribNac, bool $comGrupo): DpsRequest
    {
        return $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: $cTribNac,
                codigoMunicipioPrestacao: '3550308',
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                atvEvento: $comGrupo ? new AtvEventoRequest(
                    descricao: 'Feira Tecnológica',
                    dataInicio: '2026-06-01',
                    dataFim: '2026-06-10',
                    identificacaoEvento: 'EVT-2026-001',
                ) : null,
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );
    }

    #[DataProvider('codigosQueExigemAtvEvento')]
    public function test_atv_evento_e_obrigatorio_no_item_12_e_no_subitem_17_10(string $cTribNac): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0390');
        $this->validator->validate($this->requestAtvEvento($cTribNac, comGrupo: false));
    }

    #[DataProvider('codigosQueExigemAtvEvento')]
    public function test_atv_evento_informado_no_item_12_e_no_subitem_17_10_passa(string $cTribNac): void
    {
        $this->validator->validate($this->requestAtvEvento($cTribNac, comGrupo: true));
        $this->expectNotToPerformAssertions();
    }

    /** @return array<string, array{string}> */
    public static function codigosQueExigemAtvEvento(): array
    {
        return ['12.01' => ['120101'], '12.13' => ['121301'], '17.10' => ['171001']];
    }

    public function test_atv_evento_nao_e_permitido_fora_do_item_12_e_do_subitem_17_10(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0392');
        $this->validator->validate($this->requestAtvEvento('010101', comGrupo: true));
    }

    public function test_atv_evento_e_permitido_no_codigo_99_01_01(): void
    {
        $this->validator->validate($this->requestAtvEvento('990101', comGrupo: true));
        $this->expectNotToPerformAssertions();
    }

    public function test_atv_evento_ausente_fora_do_item_12_passa(): void
    {
        $this->validator->validate($this->requestAtvEvento('010101', comGrupo: false));
        $this->expectNotToPerformAssertions();
    }

    public function test_com_exterior_modo_prestacao_6_e_invalido(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('mdPrestacao inválido');
        $this->validator->validate($this->requestComExterior(['modoPrestacao' => 6]));
    }

    public function test_com_exterior_numero_fatura_nao_numerico_throws(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('nFatura deve ter 1 a 20 dígitos numéricos');
        $this->validator->validate($this->requestComExterior(['numeroFatura' => 'FAT-001']));
    }

    public function test_com_exterior_valor_fatura_negativo_throws(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('vFatura');
        $this->validator->validate($this->requestComExterior(['valorFatura' => -1.0]));
    }

    public function test_com_exterior_contrato_cambio_com_mais_de_20_digitos_throws(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('nContCambio deve ter 1 a 20 dígitos numéricos');
        $this->validator->validate($this->requestComExterior(['numeroContratoCambio' => str_repeat('1', 21)]));
    }

    public function test_com_exterior_nduimp_exige_15_caracteres(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('nDUIMP deve ter 15 caracteres');
        $this->validator->validate($this->requestComExterior(['numeroDeclaracaoUnicaImportacao' => '123456789012']));
    }

    public function test_com_exterior_nduE_exige_14_caracteres(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('nDUE deve ter 14 caracteres');
        $this->validator->validate($this->requestComExterior(['numeroDeclaracaoUnicaExportacao' => '26BR000123456789']));
    }

    // ===== NT 009 v1.01, item 2.13: vAjusteBCIBSCBSComExt (RN E0500 e E0501) =====

    private function requestAjusteComExt(float $valor, string $tribIssqn = '3', float $vServ = 1000.0): DpsRequest
    {
        return $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: '010101',
                codigoMunicipioPrestacao: '3550308',
                valorServicos: $vServ,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: $tribIssqn,
                tpRetISSQN: '1',
                valorAjusteBcIbsCbsComExt: $valor,
            ),
        );
    }

    public function test_ajuste_bc_ibscbs_comext_positivo_na_exportacao_passa(): void
    {
        $this->validator->validate($this->requestAjusteComExt(150.25));
        $this->expectNotToPerformAssertions();
    }

    public function test_ajuste_bc_ibscbs_comext_negativo_dentro_de_vserv_passa(): void
    {
        $this->validator->validate($this->requestAjusteComExt(-1000.00));
        $this->expectNotToPerformAssertions();
    }

    public function test_ajuste_bc_ibscbs_comext_e0500_fora_de_importacao_ou_exportacao(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0500');
        $this->validator->validate($this->requestAjusteComExt(10.0, tribIssqn: '1'));
    }

    public function test_ajuste_bc_ibscbs_comext_e0501_negativo_maior_que_vserv(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0501');
        $this->validator->validate($this->requestAjusteComExt(-1000.01));
    }

    // ===== NT 009 v1.01, item 2.14: cMun do evento (RN E0393 e E0394) =====

    private function requestAtvEventoComMunicipio(string $cTribNac, string $cMunEvento, string $cLocPrestacao = '3550308'): DpsRequest
    {
        return $this->createValidDpsRequest(
            servico: new ServicoRequest(
                discriminacao: 'test',
                codigoTributacao: $cTribNac,
                codigoMunicipioPrestacao: $cLocPrestacao,
                valorServicos: 1000.0,
                descontoIncondicionado: 0,
                descontoCondicionado: 0,
                aliquotaIss: 5.0,
                codigoNbs: '123456789',
                atvEvento: new AtvEventoRequest(
                    descricao: 'Feira Tecnológica',
                    dataInicio: '2026-06-01',
                    dataFim: '2026-06-10',
                    codigoMunicipio: $cMunEvento,
                    identificacaoEvento: 'EVENTO12345678901234567890',
                ),
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
                tribISSQN: '1',
                tpRetISSQN: '1',
            ),
        );
    }

    public function test_atv_evento_cmun_nos_subitens_12_13_e_17_10_passa(): void
    {
        $this->validator->validate($this->requestAtvEventoComMunicipio('121301', '3304557'));
        $this->validator->validate($this->requestAtvEventoComMunicipio('171001', '3304557'));
        $this->expectNotToPerformAssertions();
    }

    public function test_atv_evento_cmun_e0393_fora_dos_subitens_12_13_e_17_10(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0393');
        $this->validator->validate($this->requestAtvEventoComMunicipio('010101', '3304557'));
    }

    public function test_atv_evento_cmun_e0394_igual_ao_local_da_prestacao(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('E0394');
        $this->validator->validate($this->requestAtvEventoComMunicipio('121301', '3550308'));
    }

    public function test_atv_evento_cmun_com_formato_invalido_throws(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cMun do evento deve ter 7 dígitos numéricos');
        $this->validator->validate($this->requestAtvEventoComMunicipio('121301', '33045'));
    }

    private function createValidDpsRequestWithIbscbs(
        string $dataCompetencia = '2026-06-01',
        ?string $codigoNbs = '123456789',
        ?string $cIndOp = '100001',
        string $indDest = '0',
        string $cst = '100',
        string $cClassTrib = '100123',
        ?string $indFinal = null,
        ?string $tpOper = null,
        ?string $tpEnteGov = null,
        ?string $cCredPres = null,
        ?IbsCbsDestRequest $dest = null,
        ?IbsCbsTribRegularRequest $tribRegular = null,
        ?IbsCbsDiferimentoRequest $diferimento = null,
        ?array $refNFSeList = null,
        ?IbsCbsImovelRequest $imovel = null,
        ?array $bensMoveis = null,
        ?bool $informarGIBSCBS = null,
        ?ServicoRequest $servico = null,
    ): DpsRequest {
        return $this->createValidDpsRequest(
            dataCompetencia: $dataCompetencia,
            codigoNbs: $codigoNbs,
            servico: $servico,
            indDest: $indDest,
            dest: $dest,
            ibscbs: new IbsCbsRequest(
                cst: $cst,
                cClassTrib: $cClassTrib,
                cIndOp: $cIndOp,
                indFinal: $indFinal,
                tpOper: $tpOper,
                tpEnteGov: $tpEnteGov,
                cCredPres: $cCredPres,
                tribRegular: $tribRegular,
                diferimento: $diferimento,
                refNFSeList: $refNFSeList,
                imovel: $imovel,
                bensMoveis: $bensMoveis,
                informarGIBSCBS: $informarGIBSCBS,
            ),
        );
    }
}
