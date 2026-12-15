<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ordem de uma coluna de domínio pelo rótulo que a tela mostra, e não pelo código gravado (M1): a lista pede a
 * ordem dos códigos à Configuração e ordena por FIELD(), sem ler a tabela de outro componente.
 */
final class OrdemPorRotulo
{
    /**
     * @param   string  $coluna   Coluna ou apelido que guarda o código do valor.
     * @param   string  $dominio  Código do domínio.
     *
     * @return  string  A expressão para o ORDER BY (sem direção); sem a Configuração ou sem valores, a coluna crua.
     */
    public static function expressao(string $coluna, string $dominio): string
    {
        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $fonte   = Fontes::dosCampos();
        $codigos = $fonte === null ? [] : $fonte->ordemDosRotulos($dominio);

        if ($codigos === []) {
            return $db->quoteName($coluna);
        }

        return 'FIELD(' . $db->quoteName($coluna) . ', ' . implode(', ', array_map([$db, 'quote'], $codigos)) . ')';
    }
}
