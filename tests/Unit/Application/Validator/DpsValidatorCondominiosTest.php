<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Application\Validator;

use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\DpsRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsCobrancaCondominioRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsCondominioRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsDescontoCondominioRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsDetCobrancaCondominioRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsImovelRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\IbsCbsUnidadeImobiliariaRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\PrestadorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\ServicoRequest;
use MarcelaBeh\EmissorNfseNacional\Application\DTO\Request\TomadorRequest;
use MarcelaBeh\EmissorNfseNacional\Application\Exception\ValidationException;
use MarcelaBeh\EmissorNfseNacional\Application\Validator\DpsValidator;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\RegimeTributario;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Grupo IBSCBS/condominios (NT 009 v1.01, item 2.15, subitem 99.05). A estrutura e os domínios vêm do XSD, as fórmulas
 * da NT e as demais regras do Anexo VI v1.04.01.
 */
final class DpsValidatorCondominiosTest extends TestCase
{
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

    /** Condomínio válido: 300,00 em duas cobranças (200,00 detalhada e 100,00), descontos de 10,00 e 5,00. */
    private function condominio(array $campos = []): IbsCbsCondominioRequest
    {
        return new IbsCbsCondominioRequest(...array_merge([
            'dVencOrig' => '2026-12-10',
            'cobrancas' => [
                new IbsCbsCobrancaCondominioRequest('01', '200.00', null, [
                    new IbsCbsDetCobrancaCondominioRequest('001', '120.00'),
                    new IbsCbsDetCobrancaCondominioRequest('002', '80.00'),
                ]),
                new IbsCbsCobrancaCondominioRequest('04', '100.00'),
            ],
            'descontos' => [
                new IbsCbsDescontoCondominioRequest('1', '10.00', 'Desconto por pontualidade'),
                new IbsCbsDescontoCondominioRequest('2', '5.00', 'Desconto por pagamento antecipado'),
            ],
        ], $campos));
    }

    private function imovel(): IbsCbsImovelRequest
    {
        return new IbsCbsImovelRequest(cMun: '3550308', unidades: [new IbsCbsUnidadeImobiliariaRequest(cCIB: 'AB12CD34')]);
    }

    private function dps(
        ?IbsCbsCondominioRequest $condominio = null,
        string $cTribNac = '990501',
        float $vServ = 300.00,
        float $descIncond = 10.00,
        float $descCond = 5.00,
        bool $comImovel = true,
        string $cIndOp = '020101',
    ): DpsRequest {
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
                razaoSocial: 'Condomínio Teste',
                telefone: null,
                email: null,
                logradouro: 'Rua A',
                numero: '100',
                complemento: null,
                bairro: 'Centro',
                codigoMunicipio: '3550308',
                uf: 'SP',
                cep: '01001001',
                regimeTributario: RegimeTributario::REGIME_NORMAL->value,
            ),
            servico: new ServicoRequest(
                discriminacao: 'Taxas condominiais',
                codigoTributacao: $cTribNac,
                valorServicos: $vServ,
                descontoIncondicionado: $descIncond,
                descontoCondicionado: $descCond,
                aliquotaIss: 5.0,
                codigoMunicipioPrestacao: '3550308',
                codigoNbs: '123456789',
                tribISSQN: '1',
                tpRetISSQN: '1',
                totTribTipo: 'indTotTrib',
                indTotTrib: '0',
            ),
            indDest: '0',
            tomador: new TomadorRequest(
                documento: '33444555000181',
                isCnpj: true,
                razaoSocial: 'Condômino Ltda',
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
            ibscbs: new IbsCbsRequest(
                cst: '000',
                cClassTrib: '000001',
                cIndOp: $cIndOp,
                imovel: $comImovel ? $this->imovel() : null,
                condominios: $condominio,
            ),
        );
    }

    // ===== caso válido e presença do grupo =====

    public function test_condominio_valido_passa(): void
    {
        $this->assertAceita($this->dps($this->condominio()));
    }

    public function test_grupo_e_obrigatorio_no_subitem_99_05(): void
    {
        $this->assertRejeita($this->dps(null), 'grupo condominios deve ser informado');
    }

    public function test_grupo_nao_e_admitido_fora_do_subitem_99_05(): void
    {
        $this->assertRejeita($this->dps($this->condominio(), cTribNac: '990301'), 'só pode ser informado para o subitem 99.05');
    }

    public function test_grupo_imovel_e_obrigatorio_no_subitem_99_05(): void
    {
        $this->assertRejeita($this->dps($this->condominio(), comImovel: false), 'grupo imovel deve ser informado para o subitem 99.05');
    }

    public function test_99_05_aceita_imovel_com_cindop_que_nao_e_de_imovel(): void
    {
        // O 99.05 exige o grupo imovel; a E0928 não se aplica a ele.
        $this->assertAceita($this->dps($this->condominio(), cIndOp: '100301'));
    }

    // ===== estrutura (XSD) =====

    #[DataProvider('datasInvalidas')]
    public function test_data_de_vencimento_invalida_e_rejeitada(string $data): void
    {
        $this->assertRejeita($this->dps($this->condominio(['dVencOrig' => $data])), 'dVencOrig');
    }

    /** @return array<string, array{string}> */
    public static function datasInvalidas(): array
    {
        return ['formato' => ['10/12/2026'], 'dia inexistente' => ['2026-02-30'], 'vazia' => ['']];
    }

    public function test_sem_cobranca_e_rejeitado(): void
    {
        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => []]), vServ: 0.01, descIncond: 0.0, descCond: 0.0), 'gCobranca deve ter de 1 a 20');
    }

    public function test_mais_de_20_cobrancas_e_rejeitado(): void
    {
        $cobrancas = array_fill(0, 21, new IbsCbsCobrancaCondominioRequest('99', '1.00', 'Outra'));

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas]), vServ: 21.00), 'gCobranca deve ter de 1 a 20');
    }

    public function test_mais_de_10_descontos_e_rejeitado(): void
    {
        $descontos = array_fill(0, 11, new IbsCbsDescontoCondominioRequest('1', '1.00', 'Desconto'));

        $this->assertRejeita($this->dps($this->condominio(['descontos' => $descontos])), 'gDesconto aceita no máximo 10');
    }

    public function test_mais_de_20_detalhes_e_rejeitado(): void
    {
        $detalhes = array_fill(0, 21, new IbsCbsDetCobrancaCondominioRequest('999', '1.00', 'Outro'));
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('99', '21.00', 'Outra', $detalhes)];

        $this->assertRejeita(
            $this->dps($this->condominio(['cobrancas' => $cobrancas, 'descontos' => []]), vServ: 21.00, descIncond: 0.0, descCond: 0.0),
            'gDetCobranca de gCobranca #0 aceita no máximo 20'
        );
    }

    public function test_tipo_de_cobranca_fora_do_dominio_e_rejeitado(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('06', '300.00')];

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas])), 'tpCobranca inválido');
    }

    public function test_tipo_de_detalhamento_fora_do_dominio_e_rejeitado(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('99', '300.00', 'Outra', [new IbsCbsDetCobrancaCondominioRequest('037', '300.00')])];

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas])), 'tpDetCobranca inválido');
    }

    public function test_tipo_de_desconto_fora_do_dominio_e_rejeitado(): void
    {
        $this->assertRejeita($this->dps($this->condominio(['descontos' => [new IbsCbsDescontoCondominioRequest('3', '10.00', 'Desconto')]])), 'tpDesconto inválido');
    }

    #[DataProvider('valoresInvalidos')]
    public function test_valor_fora_do_padrao_decimal_e_rejeitado(string $valor): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('99', $valor, 'Outra')];

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas])), 'vCobranca de gCobranca #0 deve seguir o padrão decimal');
    }

    /** @return array<string, array{string}> */
    public static function valoresInvalidos(): array
    {
        return ['uma casa' => ['300.0'], 'tres casas' => ['300.000'], 'virgula' => ['300,00'], 'negativo' => ['-300.00'], 'texto' => ['abc']];
    }

    // ===== tipos repetidos, descrições condicionais e correlação =====

    public function test_tipo_de_cobranca_repetido_e_rejeitado(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('01', '150.00'), new IbsCbsCobrancaCondominioRequest('01', '150.00')];

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas])), 'tpCobranca 01 já informado');
    }

    public function test_tipo_99_pode_se_repetir(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('99', '150.00', 'Taxa A'), new IbsCbsCobrancaCondominioRequest('99', '150.00', 'Taxa B')];

        $this->assertAceita($this->dps($this->condominio(['cobrancas' => $cobrancas])));
    }

    public function test_descricao_da_cobranca_e_obrigatoria_no_tipo_99(): void
    {
        $this->assertRejeita(
            $this->dps($this->condominio(['cobrancas' => [new IbsCbsCobrancaCondominioRequest('99', '300.00')]])),
            'xTpCobranca de gCobranca #0 deve ser informado quando tpCobranca = 99'
        );
    }

    public function test_descricao_da_cobranca_nao_e_admitida_fora_do_tipo_99(): void
    {
        $this->assertRejeita(
            $this->dps($this->condominio(['cobrancas' => [new IbsCbsCobrancaCondominioRequest('01', '300.00', 'Descrição indevida')]])),
            'xTpCobranca de gCobranca #0 só pode ser informado quando tpCobranca = 99'
        );
    }

    public function test_descricao_do_detalhamento_e_obrigatoria_no_tipo_999(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('01', '300.00', null, [new IbsCbsDetCobrancaCondominioRequest('999', '300.00')])];

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas])), 'xTpDetCobranca de gCobranca #0/gDetCobranca #0 deve ser informado quando tpDetCobranca = 999');
    }

    public function test_descricao_do_detalhamento_nao_e_admitida_fora_do_tipo_999(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('01', '300.00', null, [new IbsCbsDetCobrancaCondominioRequest('001', '300.00', 'Indevida')])];

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas])), 'só pode ser informado quando tpDetCobranca = 999');
    }

    public function test_descricao_com_mais_de_150_caracteres_e_rejeitada(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('99', '300.00', str_repeat('a', 151))];

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas])), 'no máximo 150 caracteres');
    }

    public function test_detalhamento_sem_relacao_com_o_tipo_de_cobranca_e_rejeitado(): void
    {
        // 007 (Energia Elétrica) pertence ao tipo 02 (Condomínio Privativo), não ao 01.
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('01', '300.00', null, [new IbsCbsDetCobrancaCondominioRequest('007', '300.00')])];

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas])), 'não tem relação com tpCobranca 01');
    }

    public function test_detalhamento_do_tipo_99_pode_ter_qualquer_valor(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('99', '300.00', 'Outra', [new IbsCbsDetCobrancaCondominioRequest('007', '300.00')])];

        $this->assertAceita($this->dps($this->condominio(['cobrancas' => $cobrancas])));
    }

    public function test_detalhamento_999_e_admitido_em_qualquer_tipo(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('05', '300.00', null, [new IbsCbsDetCobrancaCondominioRequest('999', '300.00', 'Rateio extraordinário')])];

        $this->assertAceita($this->dps($this->condominio(['cobrancas' => $cobrancas])));
    }

    // ===== somas e fórmulas =====

    public function test_cobranca_diferente_da_soma_dos_detalhes_e_rejeitada(): void
    {
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('01', '300.00', null, [
            new IbsCbsDetCobrancaCondominioRequest('001', '120.00'),
            new IbsCbsDetCobrancaCondominioRequest('002', '100.00'),
        ])];

        $this->assertRejeita($this->dps($this->condominio(['cobrancas' => $cobrancas])), 'vCobranca de gCobranca #0 deve ser igual à soma dos vDetCobranca');
    }

    public function test_vserv_diferente_da_soma_das_cobrancas_e_rejeitado(): void
    {
        $this->assertRejeita($this->dps($this->condominio(), vServ: 299.99), 'vServ deve ser igual à soma dos vCobranca');
    }

    public function test_vdescincond_diferente_da_soma_dos_descontos_do_tipo_1_e_rejeitado(): void
    {
        $this->assertRejeita($this->dps($this->condominio(), descIncond: 9.99), 'vDescIncond deve ser igual à soma dos vDesconto do tipo 1');
    }

    public function test_vdesccond_diferente_da_soma_dos_descontos_do_tipo_2_e_rejeitado(): void
    {
        $this->assertRejeita($this->dps($this->condominio(), descCond: 4.99), 'vDescCond deve ser igual à soma dos vDesconto do tipo 2');
    }

    public function test_descontos_do_mesmo_tipo_somam(): void
    {
        $descontos = [
            new IbsCbsDescontoCondominioRequest('1', '6.00', 'Pontualidade'),
            new IbsCbsDescontoCondominioRequest('1', '4.00', 'Convênio'),
        ];

        $this->assertAceita($this->dps($this->condominio(['descontos' => $descontos]), descIncond: 10.00, descCond: 0.0));
    }

    public function test_sem_descontos_vdesc_devem_ser_zero(): void
    {
        $this->assertAceita($this->dps($this->condominio(['descontos' => []]), descIncond: 0.0, descCond: 0.0));
        $this->assertRejeita($this->dps($this->condominio(['descontos' => []]), descIncond: 10.00, descCond: 0.0), 'vDescIncond deve ser igual');
    }

    public function test_descricao_do_desconto_e_obrigatoria(): void
    {
        $this->assertRejeita(
            $this->dps($this->condominio(['descontos' => [new IbsCbsDescontoCondominioRequest('1', '10.00', ' ')]]), descCond: 0.0),
            'xTpDesconto de gDesconto #0 é obrigatório'
        );
    }

    public function test_soma_em_centavos_nao_sofre_erro_de_ponto_flutuante(): void
    {
        // 0,10 + 0,20 em ponto flutuante dá 0,30000000000000004; a lib compara em centavos.
        $cobrancas = [new IbsCbsCobrancaCondominioRequest('99', '0.10', 'A'), new IbsCbsCobrancaCondominioRequest('99', '0.20', 'B')];

        $this->assertAceita($this->dps($this->condominio(['cobrancas' => $cobrancas, 'descontos' => []]), vServ: 0.30, descIncond: 0.0, descCond: 0.0));
    }
}
