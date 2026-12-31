<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Transliterate;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ordem e busca de uma coluna das Regras pelo nome que a tela mostra, no idioma de quem vê, e não pelo código gravado
 * (RI-06): o nome só existe no PHP, então a lista recebe os códigos já na ordem do nome, para o FIELD() do SQL, e os
 * códigos cujo nome contém o termo, para o IN () da busca. A paginação continua no servidor.
 */
final class OrdemPeloNome
{
    /**
     * @param   array<string, string>  $nomes  Código => nome traduzido.
     *
     * @return  list<string>  Os códigos na ordem do nome (Collator do intl no idioma de quem vê; sem o intl, strcoll);
     *                        nomes iguais, pelo código.
     */
    public static function codigos(array $nomes): array
    {
        $comparar = self::comparador();
        $codigos  = array_map('strval', array_keys($nomes));

        usort(
            $codigos,
            static fn (string $a, string $b): int => $comparar($nomes[$a], $nomes[$b]) ?: strcmp($a, $b)
        );

        return $codigos;
    }

    /**
     * @param   array<string, string>  $nomes  Código => nome traduzido.
     *
     * @return  list<string>  Os códigos cujo nome contém o termo, sem diferenciar maiúsculas nem acentos.
     */
    public static function contendo(array $nomes, string $termo): array
    {
        $termo   = self::simples($termo);
        $codigos = [];

        foreach ($nomes as $codigo => $nome) {
            if ($termo !== '' && str_contains(self::simples($nome), $termo)) {
                $codigos[] = (string) $codigo;
            }
        }

        return $codigos;
    }

    /**
     * @param   string        $expressao  A coluna (já com quoteName) ou a expressão que dá o código.
     * @param   list<string>  $codigos    Os códigos na ordem.
     *
     * @return  string  FIELD() para o ORDER BY (sem direção); sem códigos, a expressão crua.
     */
    public static function campo(DatabaseInterface $db, string $expressao, array $codigos): string
    {
        if ($codigos === []) {
            return $expressao;
        }

        return 'FIELD(' . $expressao . ', ' . implode(', ', array_map([$db, 'quote'], $codigos)) . ')';
    }

    /**
     * @return  \Closure(string, string): int
     */
    private static function comparador(): \Closure
    {
        $idioma = str_replace('-', '_', Factory::getApplication()->getLanguage()->getTag());
        $collator = class_exists(\Collator::class) ? \Collator::create($idioma) : null;

        if ($collator instanceof \Collator) {
            return static fn (string $a, string $b): int => (int) $collator->compare($a, $b);
        }

        return static fn (string $a, string $b): int => strcoll(self::simples($a), self::simples($b));
    }

    private static function simples(string $texto): string
    {
        return mb_strtolower(Transliterate::utf8_latin_to_ascii($texto), 'UTF-8');
    }
}
