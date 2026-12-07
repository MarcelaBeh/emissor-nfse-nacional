<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Domain\ValueObject;

use MarcelaBeh\EmissorNfseNacional\Domain\Exception\InvalidChaveAcessoException;

/**
 * Chave de acesso da NFS-e (50 posições, sem o prefixo "NFS"), conforme o identificador da NFS-e:
 * município (7) + ambiente gerador (1) + tipo de inscrição (1) + inscrição federal (14, alfanumérica)
 * + número da NFS-e (13) + ano/mês (4) + série da DPS (5) + código aleatório (4, alfanumérico) + DV (1).
 *
 * A série da DPS e o código aleatório alfanumérico vêm da NT 009 v1.02 (item 2.17), que substituiu o código
 * aleatório de 9 dígitos. A chave no formato anterior, só com dígitos nessas posições, continua aceita.
 */
final readonly class ChaveAcesso
{
    /**
     * Formato de uma chave normalizada: 9 dígitos, inscrição (14, letras maiúsculas como no CNPJ alfanumérico), 22
     * dígitos, código aleatório (4) e DV. A NT só diz que o código aleatório é alfanumérico, sem definir maiúsculas ou
     * minúsculas, então ele aceita as duas e é preservado como veio.
     */
    public const PADRAO = '/^[0-9]{9}[0-9A-Z]{14}[0-9]{22}[0-9A-Za-z]{4}[0-9]$/';

    /** Descrição do formato, para mensagens de validação. */
    public const FORMATO = '50 posições, com letras somente na inscrição federal (posições 10 a 23, A-Z) e no código aleatório (posições 46 a 49)';

    private string $chave;

    public function __construct(string $chave)
    {
        $this->chave = $this->validate($chave);
    }

    /** Indica se a string, ignorados espaços, está no formato de uma chave de acesso. */
    public static function isValida(string $chave): bool
    {
        return preg_match(self::PADRAO, self::normalizar($chave)) === 1;
    }

    /**
     * Remove os espaços (forma impressa em blocos) e põe em maiúsculas só a inscrição federal (posições 10 a 23), que
     * segue o formato do CNPJ alfanumérico. As demais posições, inclusive o código aleatório, ficam como vieram.
     */
    private static function normalizar(string $chave): string
    {
        $chave = preg_replace('/\s+/', '', $chave) ?? '';

        if (strlen($chave) !== 50) {
            return $chave;
        }

        return substr($chave, 0, 9) . strtoupper(substr($chave, 9, 14)) . substr($chave, 23);
    }

    /**
     * Extrai a chave do atributo `Id` de uma NFS-e (TSIdNFSe: "NFS" + chave de 50 posições). Devolve null se o valor
     * não tiver esse formato, em vez de produzir uma chave inválida.
     */
    public static function doIdNfse(mixed $id): ?string
    {
        if (!is_string($id) || !str_starts_with($id, 'NFS')) {
            return null;
        }

        $chave = substr($id, 3);

        return preg_match(self::PADRAO, $chave) === 1 ? $chave : null;
    }

    private function validate(string $chave): string
    {
        // Aceita a forma impressa em blocos (formatada()).
        $chave = self::normalizar($chave);

        if (strlen($chave) !== 50) {
            throw new InvalidChaveAcessoException(
                'Chave de acesso deve ter 50 posições. Fornecido: ' . strlen($chave)
            );
        }
        if (preg_match(self::PADRAO, $chave) !== 1) {
            throw new InvalidChaveAcessoException(
                'Chave de acesso inválida: deve ter ' . self::FORMATO . '; as demais posições são dígitos'
            );
        }

        return $chave;
    }

    public function getChave(): string
    {
        return $this->chave;
    }

    public function formatada(): string
    {
        return implode(' ', str_split($this->chave, 4));
    }

    public function __toString(): string
    {
        return $this->chave;
    }
}
