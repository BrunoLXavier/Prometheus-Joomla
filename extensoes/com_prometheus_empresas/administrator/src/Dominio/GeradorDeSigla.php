<?php

namespace Prometheus\Component\Empresas\Administrator\Dominio;

/**
 * Sigla da raiz do CNPJ (RF-ORG-006, decisão 6B; especificação da entrega 2, "Escolhas do agente"): as iniciais das
 * palavras da razão social, sem acento, sem as palavras de ligação e sem as da forma jurídica, de 2 a 4 letras; com
 * uma palavra só, as 3 primeiras letras dela. Repetida, ganha 2, 3 e assim por diante. A sigla tem de 2 a 10
 * caracteres, letras maiúsculas e algarismos, e começa por letra.
 */
final class GeradorDeSigla
{
    /** Palavras de ligação e da forma jurídica, já sem acento e em maiúsculas. */
    private const IGNORADAS = ['DE', 'DA', 'DO', 'DOS', 'DAS', 'E', 'LTDA', 'SA', 'ME', 'EPP', 'EIRELI'];

    private const MINIMO = 2;
    private const MAXIMO = 4;
    private const UMA_PALAVRA = 3;

    /** Tentativas de algarismo antes de desistir: nenhuma raiz real chega perto. */
    private const TENTATIVAS = 99;

    private const ACENTOS = [
        'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ç' => 'C', 'Ñ' => 'N',
    ];

    /**
     * @return  \Generator<int, string>  A sigla base e, depois, as com algarismo, na ordem em que se tentam.
     *
     * @throws  EmpresaRecusada  SEM_SIGLA: a razão social não tem letra de que sair a sigla.
     */
    public static function candidatas(string $razaoSocial): \Generator
    {
        $base = self::base($razaoSocial);

        yield $base;

        for ($n = 2; $n <= self::TENTATIVAS; $n++) {
            yield $base . $n;
        }
    }

    /**
     * @throws  EmpresaRecusada  SEM_SIGLA.
     */
    public static function base(string $razaoSocial): string
    {
        $palavras = self::palavras($razaoSocial);

        // Começa por letra: os algarismos do começo da primeira palavra saem ("3M do Brasil" dá "MB"; "3M" sozinha
        // fica com uma letra e não dá sigla), e a palavra que só tem algarismos sai inteira.
        if ($palavras !== []) {
            $palavras[0] = ltrim($palavras[0], '0..9');
            $palavras    = array_values(array_filter($palavras, fn (string $p): bool => $p !== ''));
        }

        $sigla = \count($palavras) === 1
            ? substr($palavras[0], 0, self::UMA_PALAVRA)
            : implode('', array_map(fn (string $p): string => $p[0], \array_slice($palavras, 0, self::MAXIMO)));

        return preg_match('/^[A-Z][A-Z0-9]{' . (self::MINIMO - 1) . ',' . (self::MAXIMO - 1) . '}$/', $sigla)
            ? $sigla
            : throw new EmpresaRecusada(EmpresaRecusada::SEM_SIGLA);
    }

    /**
     * @return  list<string>  As palavras que contam, em maiúsculas, sem acento nem pontuação.
     */
    private static function palavras(string $razaoSocial): array
    {
        $texto = strtr(mb_strtoupper($razaoSocial, 'UTF-8'), self::ACENTOS);
        // "S.A." e "S/A" viram uma palavra só antes de a pontuação separar as letras.
        $texto = (string) preg_replace('/\bS\s*[.\/]\s*A\b\.?/', ' SA ', $texto);
        $todas = preg_split('/[^A-Z0-9]+/', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter($todas, fn (string $p): bool => !\in_array($p, self::IGNORADAS, true)));
    }
}
