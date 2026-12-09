<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Infrastructure\Config;

use Composer\InstalledVersions;
use MarcelaBeh\EmissorNfseNacional\Domain\Enum\TipoAmbiente;
use MarcelaBeh\EmissorNfseNacional\Infrastructure\Config\Exception\ConfigException;

class Configuration implements Contract\ConfigInterface
{
    private const PACKAGE_NAME = 'marcelabeh/emissor-nfse-nacional';

    /** @var array<string, mixed> */
    private array $config;
    /** @var array<string, string> */
    private array $urls;
    /** @var array<string, string> */
    private array $operations;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config)
    {
        $this->config = $this->validateConfig($config);
        $this->loadUrls();
        $this->loadOperations();
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function validateConfig(array $config): array
    {
        $required = ['tpAmb'];

        foreach ($required as $field) {
            if (!isset($config[$field])) {
                throw new ConfigException("Campo obrigatório não informado: {$field}");
            }
        }

        if (!in_array($config['tpAmb'], [1, 2, '1', '2'], true)) {
            throw new ConfigException('tpAmb deve ser 1 (Produção) ou 2 (Homologação)');
        }

        // Normaliza para int: TipoAmbiente é um enum int-backed e getTipoAmbiente() faz ::from().
        $config['tpAmb'] = (int) $config['tpAmb'];

        return $config;
    }

    private function loadUrls(): void
    {
        $this->urls = [
            'sefin_homologacao' => 'https://sefin.producaorestrita.nfse.gov.br/SefinNacional',
            // Endpoint v2 da produção, o único que recebe o leiaute 1.02 (NT 009). O anterior (/sefinnacional) segue
            // só com o leiaute da NT 004.
            'sefin_producao' => 'https://sefin.nfse.gov.br/v2',
        ];
    }

    private function loadOperations(): void
    {
        $this->operations = [
            'consultar_nfse' => 'nfse/{chave}',
            'consultar_dps' => 'dps/{id}',
            'consultar_eventos' => 'nfse/{chave}/eventos/{tipoEvento}/{nSequencial}',
            'emitir_nfse' => 'nfse',
            'cancelar_nfse' => 'nfse/{chave}/eventos',
            'verificar_dps' => 'dps/{id}',
            'decisao_judicial_nfse' => 'decisao-judicial/nfse',
        ];
    }

    #[\Override]
    public function getTipoAmbiente(): TipoAmbiente
    {
        return TipoAmbiente::from($this->config['tpAmb']);
    }

    #[\Override]
    public function getUrl(string $key): string
    {
        if (!isset($this->urls[$key])) {
            throw new ConfigException("URL não configurada: {$key}");
        }

        return $this->urls[$key];
    }

    #[\Override]
    public function getOperation(string $key): string
    {
        if (!isset($this->operations[$key])) {
            throw new ConfigException("Operação não configurada: {$key}");
        }

        return $this->operations[$key];
    }

    #[\Override]
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    #[\Override]
    public function getVersion(): string
    {
        $version = InstalledVersions::getPrettyVersion(self::PACKAGE_NAME);

        return $version ?? 'dev-unknown';
    }
}
