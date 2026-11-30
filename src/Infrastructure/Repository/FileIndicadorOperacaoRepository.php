<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Infrastructure\Repository;

use MarcelaBeh\EmissorNfseNacional\Domain\Contract\IndicadorOperacaoRepository;
use MarcelaBeh\EmissorNfseNacional\Domain\ValueObject\IndicadorOperacaoProperties;

/**
 * Lê a tabela oficial de cIndOp (storage/cIndOp.json, gerada do Anexo VII da NT 009).
 */
final class FileIndicadorOperacaoRepository implements IndicadorOperacaoRepository
{
    /** @var array<string, IndicadorOperacaoProperties>|null */
    private ?array $cache = null;

    public function __construct(
        private string $filePath,
    ) {
    }

    public function findByCode(string $cIndOp): ?IndicadorOperacaoProperties
    {
        $this->load();

        return $this->cache[$cIndOp] ?? null;
    }

    public function findValidosParaNfse(): array
    {
        $this->load();

        return array_values(
            array_filter(
                $this->cache ?? [],
                fn (IndicadorOperacaoProperties $p) => $p->isValidoParaNfse(),
            )
        );
    }

    private function load(): void
    {
        if ($this->cache !== null) {
            return;
        }

        $this->cache = [];

        $json = is_file($this->filePath) ? file_get_contents($this->filePath) : false;
        if ($json === false) {
            return;
        }

        $data = json_decode($json, true);
        if (!is_array($data)) {
            return;
        }

        foreach ($data as $row) {
            $code = $row['cIndOp'] ?? '';
            if ($code === '') {
                continue;
            }

            $this->cache[$code] = new IndicadorOperacaoProperties(
                cIndOp: $code,
                tipoOperacao: $row['tipoOperacao'] ?? '',
                caracteristica: $row['caracteristica'] ?? '',
                validoParaNfse: (bool) ($row['validoParaNfse'] ?? false),
                localIncidencia: $row['localIncidencia'] ?? null,
            );
        }
    }
}
