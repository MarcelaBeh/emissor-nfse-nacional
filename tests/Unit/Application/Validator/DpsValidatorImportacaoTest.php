<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Application\Validator;

use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ComExteriorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\DpsRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\InfoComplRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IntermediarioRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\PrestadorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ServicoRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\SubstituicaoRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\TomadorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\Exception\ValidationException;
use MarcelaBeh\EmissorNfseNacional\Application\Validator\DpsValidator;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeTributario;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * DPS emitida pelo tomador (tpEmit = 2) ou pelo intermediário (tpEmit = 3): importação de serviço. As mensagens
 * com código (E0xxx) são as do Anexo I de 24/11/2026 (RN DPS_NFS-e).
 */
final class DpsValidatorImportacaoTest extends TestCase
{
    private const CNPJ_EMITENTE = '33444555000181';

    private DpsValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new DpsValidator();
    }

    private function assertRejeita(DpsRequest $request, string $trecho): void
    {
        try {
            $this->validator->validate($request);
        } catch (ValidationException $e) {
            $this->assertStringContainsString($trecho, $e->getMessage());

            return;
        }

        $this->fail("Era esperada ValidationException contendo: {$trecho}");
    }

    private function assertAceita(DpsRequest $request): void
    {
        $this->validator->validate($request);
        $this->addToAssertionCount(1);
    }

    /** Prestador estrangeiro identificado por NIF, com endereço no exterior. */
    private function prestadorExterior(array $campos = []): PrestadorRequest
    {
        return new PrestadorRequest(...array_merge([
            'documento' => null,
            'isCnpj' => null,
            'inscricaoMunicipal' => null,
            'razaoSocial' => 'Acme Software Inc',
            'telefone' => null,
            'email' => null,
            'logradouro' => '350 Fifth Avenue',
            'numero' => '34',
            'complemento' => null,
            'bairro' => 'Midtown',
            'codigoMunicipio' => null,
            'uf' => null,
            'cep' => null,
            'regimeTributario' => RegimeTributario::REGIME_NORMAL->value,
            'nif' => 'US123456789',
            'codigoPais' => 'US',
            'codigoPostalExterior' => '10118',
            'nomeCidadeExterior' => 'New York',
            'estadoProvinciaExterior' => 'NY',
        ], $campos));
    }

    private function emitenteTomador(array $campos = []): TomadorRequest
    {
        return new TomadorRequest(...array_merge([
            'documento' => self::CNPJ_EMITENTE,
            'isCnpj' => true,
            'razaoSocial' => null,
            'telefone' => null,
            'email' => null,
            'logradouro' => null,
            'numero' => null,
            'complemento' => null,
            'bairro' => null,
            'codigoMunicipio' => null,
            'uf' => null,
            'cep' => null,
        ], $campos));
    }

    private function emitenteIntermediario(array $campos = []): IntermediarioRequest
    {
        return new IntermediarioRequest(...array_merge([
            'documento' => self::CNPJ_EMITENTE,
            'isCnpj' => true,
            'razaoSocial' => null,
            'telefone' => null,
            'email' => null,
            'logradouro' => null,
            'numero' => null,
            'complemento' => null,
            'bairro' => null,
            'codigoMunicipio' => null,
            'uf' => null,
            'cep' => null,
        ], $campos));
    }

    private function servico(array $campos = []): ServicoRequest
    {
        return new ServicoRequest(...array_merge([
            'discriminacao' => 'Licença de software importada',
            'codigoTributacao' => '010101',
            'valorServicos' => 1000.0,
            'aliquotaIss' => 5.0,
            'codigoMunicipioPrestacao' => '3550308',
            'codigoNbs' => '123456789',
            'tribISSQN' => '1',
            'tpRetISSQN' => '2',
            'comExterior' => new ComExteriorRequest(
                modoPrestacao: 1,
                vinculoPrestador: 0,
                codigoMoeda: '840',
                mecanismoApoioPrestador: '00',
                mecanismoApoioTomador: '00',
                movimentacaoTemporaria: '1',
                enviarMDIC: '0',
            ),
            'infoCompl' => new InfoComplRequest(docReferencia: 'Invoice 2026-001'),
            'totTribTipo' => 'indTotTrib',
            'indTotTrib' => '0',
        ], $campos));
    }

    /** DPS de importação emitida pelo tomador (tpEmit = 2), válida. */
    private function dpsDoTomador(array $campos = []): DpsRequest
    {
        return new DpsRequest(...array_merge([
            'tipoAmbiente' => 2,
            'dataEmissao' => '2026-06-15T10:00:00-03:00',
            'versaoAplicacao' => '1.0.0',
            'serie' => 1,
            'numero' => 123,
            'dataCompetencia' => '2026-06-01',
            'tipoEmissao' => 2,
            'codigoMunicipioEmissor' => '3550308',
            'prestador' => $this->prestadorExterior(),
            'servico' => $this->servico(),
            'indDest' => '0',
            'tomador' => $this->emitenteTomador(),
            'cMotivoEmisTI' => 1,
        ], $campos));
    }

    /** DPS de importação emitida pelo intermediário (tpEmit = 3), válida. */
    private function dpsDoIntermediario(array $campos = []): DpsRequest
    {
        return $this->dpsDoTomador(array_merge([
            'tipoEmissao' => 3,
            'tomador' => new TomadorRequest(
                documento: '11444777000161',
                isCnpj: true,
                razaoSocial: 'Tomador Ltda',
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
            'intermediario' => $this->emitenteIntermediario(),
            'servico' => $this->servico(['tpRetISSQN' => '3']),
        ], $campos));
    }

    // ===== casos válidos =====

    public function test_importacao_emitida_pelo_tomador_passa(): void
    {
        $this->assertAceita($this->dpsDoTomador());
    }

    public function test_importacao_emitida_pelo_intermediario_passa(): void
    {
        $this->assertAceita($this->dpsDoIntermediario());
    }

    public function test_prestador_estrangeiro_pode_ser_identificado_por_cnaonif(): void
    {
        $this->assertAceita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior(['nif' => null, 'codigoNaoNif' => '1']),
        ]));
    }

    // ===== motivo da emissão (E0029 e E0031) =====

    public function test_motivo_da_emissao_nao_pode_ser_informado_pelo_prestador(): void
    {
        $this->assertRejeita($this->dpsDoPrestadorComMotivo(), 'E0029');
    }

    public function test_motivo_da_emissao_e_obrigatorio_para_tomador(): void
    {
        $this->assertRejeita($this->dpsDoTomador(['cMotivoEmisTI' => null]), 'E0031');
    }

    #[DataProvider('motivosQueNaoSaoImportacao')]
    public function test_motivo_da_emissao_so_pode_ser_importacao(int $motivo): void
    {
        $this->assertRejeita($this->dpsDoTomador(['cMotivoEmisTI' => $motivo]), 'E0031');
    }

    /** @return array<string, array{int}> */
    public static function motivosQueNaoSaoImportacao(): array
    {
        return ['obrigado pelo municipio' => [2], 'recusa do prestador' => [3], 'rejeicao' => [4]];
    }

    private function dpsDoPrestadorComMotivo(): DpsRequest
    {
        return new DpsRequest(
            tipoAmbiente: 2,
            dataEmissao: '2026-06-15T10:00:00-03:00',
            versaoAplicacao: '1.0.0',
            serie: 1,
            numero: 123,
            dataCompetencia: '2026-06-01',
            tipoEmissao: 1,
            codigoMunicipioEmissor: '3550308',
            prestador: new PrestadorRequest(
                documento: '11444777000161',
                isCnpj: true,
                inscricaoMunicipal: '123456',
                razaoSocial: 'Prestador Ltda',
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
            servico: $this->servico(['tribISSQN' => '1', 'tpRetISSQN' => '1', 'comExterior' => null]),
            indDest: '0',
            cMotivoEmisTI: 1,
        );
    }

    // ===== prestador na importação (E0086, E0109, E0122, E0124, E0129, E0142, E0179) =====

    public function test_cnpj_do_prestador_nao_e_aceito_na_importacao(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior(['documento' => '11444777000161', 'isCnpj' => true, 'nif' => null]),
        ]), 'E0086');
    }

    public function test_cpf_do_prestador_nao_e_aceito_na_importacao(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior(['documento' => '12345678909', 'isCnpj' => false, 'nif' => null]),
        ]), 'E0109');
    }

    public function test_prestador_da_importacao_exige_nif_ou_cnaonif(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior(['nif' => null]),
        ]), 'NIF ou cNaoNIF');
    }

    public function test_nome_do_prestador_e_obrigatorio_na_importacao(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior(['razaoSocial' => '']),
        ]), 'E0122');
    }

    public function test_endereco_nacional_do_prestador_e_proibido_na_importacao(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior(['codigoMunicipio' => '3550308', 'uf' => 'SP', 'cep' => '01001001']),
        ]), 'E0124');
    }

    public function test_endereco_exterior_do_prestador_e_obrigatorio_na_importacao(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior([
                'codigoPais' => null,
                'codigoPostalExterior' => null,
                'nomeCidadeExterior' => null,
                'estadoProvinciaExterior' => null,
            ]),
        ]), 'E0129 e E0142');
    }

    #[DataProvider('camposDoEnderecoExterior')]
    public function test_endereco_exterior_do_prestador_exige_todos_os_campos(string $campo, string $trecho): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior([$campo => null]),
        ]), $trecho);
    }

    /** @return array<string, array{string, string}> */
    public static function camposDoEnderecoExterior(): array
    {
        return [
            'cEndPost' => ['codigoPostalExterior', 'cEndPost do prestador'],
            'xCidade' => ['nomeCidadeExterior', 'xCidade do prestador'],
            'xEstProvReg' => ['estadoProvinciaExterior', 'xEstProvReg do prestador'],
            'xLgr' => ['logradouro', 'xLgr do prestador'],
            'nro' => ['numero', 'nro do prestador'],
            'xBairro' => ['bairro', 'xBairro do prestador'],
        ];
    }

    public function test_pais_do_prestador_deve_ter_duas_letras_maiusculas(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior(['codigoPais' => 'us']),
        ]), 'cPais do prestador');
    }

    public function test_regime_especial_deve_ser_nenhum_na_importacao(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior(['regEspTrib' => 3]),
        ]), 'E0179');
    }

    public function test_regime_especial_nenhum_e_aceito_na_importacao(): void
    {
        $this->assertAceita($this->dpsDoTomador([
            'prestador' => $this->prestadorExterior(['regEspTrib' => 0]),
        ]));
    }

    // ===== prestador como emitente (E0112 e E0114) =====

    public function test_prestador_emitente_nao_pode_ser_identificado_por_nif(): void
    {
        $request = $this->dpsDoPrestadorComMotivo();
        $request = new DpsRequest(
            tipoAmbiente: $request->tipoAmbiente,
            dataEmissao: $request->dataEmissao,
            versaoAplicacao: $request->versaoAplicacao,
            serie: $request->serie,
            numero: $request->numero,
            dataCompetencia: $request->dataCompetencia,
            tipoEmissao: 1,
            codigoMunicipioEmissor: $request->codigoMunicipioEmissor,
            prestador: $this->prestadorExterior(['codigoMunicipio' => '3550308']),
            servico: $request->servico,
            indDest: '0',
        );

        $this->assertRejeita($request, 'E0112');
    }

    public function test_prestador_emitente_nao_pode_ser_identificado_por_cnaonif(): void
    {
        $request = new DpsRequest(
            tipoAmbiente: 2,
            dataEmissao: '2026-06-15T10:00:00-03:00',
            versaoAplicacao: '1.0.0',
            serie: 1,
            numero: 123,
            dataCompetencia: '2026-06-01',
            tipoEmissao: 1,
            codigoMunicipioEmissor: '3550308',
            prestador: $this->prestadorExterior(['nif' => null, 'codigoNaoNif' => '1', 'codigoMunicipio' => '3550308']),
            servico: $this->servico(['tpRetISSQN' => '1', 'comExterior' => null]),
            indDest: '0',
        );

        $this->assertRejeita($request, 'E0114');
    }

    // ===== tomador emitente (E0222, E0224, E0236) e ausência do grupo =====

    public function test_tomador_deve_ser_informado_quando_e_o_emitente(): void
    {
        $this->assertRejeita($this->dpsDoTomador(['tomador' => null]), 'E1282 e E1285');
    }

    public function test_nome_do_tomador_emitente_e_aceito(): void
    {
        // A E0225 do Anexo I manda omitir o nome, mas a SEFIN não a aplica: a produção restrita autorizou a NFS-e 303
        // com o nome informado. A lib não pode ser mais rígida que a SEFIN.
        $this->assertAceita($this->dpsDoTomador([
            'tomador' => $this->emitenteTomador(['razaoSocial' => 'Tomador Ltda']),
        ]));
    }

    public function test_tomador_emitente_nao_informa_o_endereco(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'tomador' => $this->emitenteTomador([
                'logradouro' => 'Rua B',
                'numero' => '200',
                'bairro' => 'Centro',
                'codigoMunicipio' => '3550308',
                'uf' => 'SP',
                'cep' => '02002002',
            ]),
        ]), 'E0236');
    }

    public function test_tomador_emitente_nao_e_identificado_por_nif(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'tomador' => $this->emitenteTomador(['documento' => null, 'nif' => 'US123']),
        ]), 'E0222');
    }

    public function test_tomador_emitente_nao_e_identificado_por_cnaonif(): void
    {
        $this->assertRejeita($this->dpsDoTomador([
            'tomador' => $this->emitenteTomador(['documento' => null, 'codigoNaoNif' => '1']),
        ]), 'E0224');
    }

    public function test_tomador_emitente_pode_ser_pessoa_fisica(): void
    {
        $this->assertAceita($this->dpsDoTomador([
            'tomador' => $this->emitenteTomador(['documento' => '12345678909', 'isCnpj' => false]),
        ]));
    }

    public function test_nome_do_tomador_continua_obrigatorio_quando_nao_e_o_emitente(): void
    {
        $this->assertRejeita($this->dpsDoIntermediario([
            'tomador' => new TomadorRequest(
                documento: '11444777000161',
                isCnpj: true,
                razaoSocial: null,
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
        ]), 'xNome do tomador é obrigatória');
    }

    // ===== intermediário emitente (E0280, E0284, E0291) =====

    public function test_intermediario_deve_ser_informado_quando_e_o_emitente(): void
    {
        $this->assertRejeita($this->dpsDoIntermediario(['intermediario' => null]), 'E1282 e E1285');
    }

    public function test_nome_do_intermediario_emitente_e_aceito(): void
    {
        // A E0295 do Anexo I manda omitir o nome, mas a SEFIN não a aplica: a produção restrita autorizou a NFS-e 304
        // com o nome informado.
        $this->assertAceita($this->dpsDoIntermediario([
            'intermediario' => $this->emitenteIntermediario(['razaoSocial' => 'Intermediário Ltda']),
        ]));
    }

    public function test_intermediario_emitente_nao_informa_o_endereco(): void
    {
        $this->assertRejeita($this->dpsDoIntermediario([
            'intermediario' => $this->emitenteIntermediario(['cep' => '02002002', 'codigoMunicipio' => '3550308']),
        ]), 'E0291');
    }

    public function test_intermediario_emitente_nao_e_identificado_por_nif(): void
    {
        $this->assertRejeita($this->dpsDoIntermediario([
            'intermediario' => $this->emitenteIntermediario(['documento' => null, 'nif' => 'US123']),
        ]), 'E0280');
    }

    public function test_intermediario_emitente_nao_e_identificado_por_cnaonif(): void
    {
        $this->assertRejeita($this->dpsDoIntermediario([
            'intermediario' => $this->emitenteIntermediario(['documento' => null, 'codigoNaoNif' => '0']),
        ]), 'E0284');
    }

    // ===== serviço na importação (E0531, E0650, E0652, E0331, E0320) =====

    #[DataProvider('tributacoesQueNaoSaoTributaveis')]
    public function test_importacao_exige_operacao_tributavel(string $tribISSQN): void
    {
        $this->assertRejeita($this->dpsDoTomador(['servico' => $this->servico(['tribISSQN' => $tribISSQN])]), 'E0531');
    }

    /** @return array<string, array{string}> */
    public static function tributacoesQueNaoSaoTributaveis(): array
    {
        return ['imunidade' => ['2'], 'exportacao' => ['3'], 'nao incidencia' => ['4']];
    }

    public function test_tomador_emitente_retem_o_issqn(): void
    {
        $this->assertRejeita($this->dpsDoTomador(['servico' => $this->servico(['tpRetISSQN' => '1'])]), 'E0650');
        $this->assertRejeita($this->dpsDoTomador(['servico' => $this->servico(['tpRetISSQN' => '3'])]), 'E0650');
    }

    public function test_intermediario_emitente_retem_o_issqn(): void
    {
        $this->assertRejeita($this->dpsDoIntermediario(['servico' => $this->servico(['tpRetISSQN' => '1'])]), 'E0652');
        $this->assertRejeita($this->dpsDoIntermediario(['servico' => $this->servico(['tpRetISSQN' => '2'])]), 'E0652');
    }

    public function test_importacao_exige_o_grupo_de_comercio_exterior(): void
    {
        $this->assertRejeita($this->dpsDoTomador(['servico' => $this->servico(['comExterior' => null])]), 'E0331');
    }

    public function test_importacao_exige_a_nbs(): void
    {
        $this->assertRejeita($this->dpsDoTomador(['servico' => $this->servico(['codigoNbs' => null])]), 'E0320');
    }

    public function test_importacao_exige_documento_de_referencia(): void
    {
        $this->assertRejeita($this->dpsDoTomador(['servico' => $this->servico(['infoCompl' => null])]), 'docRef');
    }

    // ===== a chave substituída é a do emitente (E0042) =====

    public function test_chave_substituida_deve_ser_do_emitente_da_dps(): void
    {
        // Inscrição da chave: CNPJ do prestador de outra emissão, não o do tomador emitente.
        $chaveDeOutroCnpj = '3550308' . '2' . '2' . '11444777000161' . str_repeat('0', 27);
        $this->assertSame(50, strlen($chaveDeOutroCnpj));

        $this->assertRejeita($this->dpsDoTomador([
            'substituicao' => new SubstituicaoRequest(chaveSubstituida: $chaveDeOutroCnpj, codigoMotivo: '99', descricaoMotivo: 'Substituicao por erro de digitacao'),
        ]), 'E0042');
    }

    public function test_chave_substituida_do_proprio_emitente_passa(): void
    {
        $chaveDoEmitente = '3550308' . '2' . '2' . self::CNPJ_EMITENTE . str_repeat('0', 27);

        $this->assertAceita($this->dpsDoTomador([
            'substituicao' => new SubstituicaoRequest(chaveSubstituida: $chaveDoEmitente, codigoMotivo: '99', descricaoMotivo: 'Substituicao por erro de digitacao'),
        ]));
    }
}
