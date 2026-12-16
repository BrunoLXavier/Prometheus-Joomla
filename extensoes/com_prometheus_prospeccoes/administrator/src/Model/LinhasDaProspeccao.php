<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Model;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As linhas das tabelas próprias da prospecção (pessoas, empresas vinculadas, fontes de receita, parceiros de PD&I)
 * para os subformulários da edição, pela chave que eles usam (<campo><n>).
 */
final class LinhasDaProspeccao
{
    /**
     * @param   list<string>  $colunas
     *
     * @return  array<string, array<string, mixed>>  As linhas, na ordem em que entraram.
     */
    public static function de(DatabaseInterface $db, string $tabela, array $colunas, int $id): array
    {
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName($colunas))
                ->from($db->quoteName('#__prometheus_prospeccoes_prospeccao_' . $tabela))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('id'))
        )->loadAssocList();
        $chaves = [];

        foreach ($linhas as $i => $linha) {
            $chaves[$tabela . 's' . $i] = $linha;
        }

        return $chaves;
    }

    /**
     * @return  array<string, array{fonte: string, valor: array<string, string>}>  As fontes de receita ativas, com o
     *          valor nas partes do DinheiroField.
     */
    public static function fontes(DatabaseInterface $db, int $id): array
    {
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['fonte', 'valor', 'moeda', 'cotacao', 'data_cotacao']))
                ->from($db->quoteName('#__prometheus_prospeccoes_prospeccao_fonte_receita'))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->where($db->quoteName('ativo') . ' = 1')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('id'))
        )->loadAssocList();
        $fontes = [];

        foreach (array_values($linhas) as $i => $linha) {
            $fontes['fontes' . $i] = [
                'fonte' => (string) $linha['fonte'],
                'valor' => [
                    'moeda'        => (string) $linha['moeda'],
                    'valor'        => (string) $linha['valor'],
                    'cotacao'      => (string) $linha['cotacao'],
                    'data_cotacao' => (string) $linha['data_cotacao'],
                ],
            ];
        }

        return $fontes;
    }

    /**
     * @return  array<string, array{empresa_id: int, tipo: string, repasse: array<string, string>|string}>  Os
     *          parceiros de PD&I ativos, com o repasse nas partes do DinheiroField ('' sem repasse).
     */
    public static function parceiros(DatabaseInterface $db, int $id): array
    {
        $linhas    = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['empresa_id', 'tipo', 'valor', 'moeda', 'cotacao', 'data_cotacao']))
                ->from($db->quoteName('#__prometheus_prospeccoes_prospeccao_parceiro'))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->where($db->quoteName('ativo') . ' = 1')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('id'))
        )->loadAssocList();
        $parceiros = [];

        foreach (array_values($linhas) as $i => $linha) {
            $parceiros['parceiros' . $i] = [
                'empresa_id' => (int) $linha['empresa_id'],
                'tipo'       => (string) $linha['tipo'],
                'repasse'    => $linha['valor'] === null ? '' : [
                    'moeda'        => (string) $linha['moeda'],
                    'valor'        => (string) $linha['valor'],
                    'cotacao'      => (string) $linha['cotacao'],
                    'data_cotacao' => (string) $linha['data_cotacao'],
                ],
            ];
        }

        return $parceiros;
    }
}
