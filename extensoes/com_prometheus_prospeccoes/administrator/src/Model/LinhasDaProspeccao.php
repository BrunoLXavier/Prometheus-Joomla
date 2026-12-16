<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Model;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As linhas das tabelas próprias da prospecção (pessoas, empresas vinculadas, fontes de receita, parceiros de PD&I,
 * receitas por ano) para os subformulários da edição, pela chave que eles usam (<campo><n>).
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
        $fontes = [];

        foreach (self::ativas($db, 'fonte_receita', ['fonte'], $id) as $i => $linha) {
            $fontes['fontes' . $i] = ['fonte' => (string) $linha['fonte'], 'valor' => self::partes($linha)];
        }

        return $fontes;
    }

    /**
     * @return  array<string, array{empresa_id: int, tipo: string, repasse: array<string, string>|string}>  Os
     *          parceiros de PD&I ativos, com o repasse nas partes do DinheiroField ('' sem repasse).
     */
    public static function parceiros(DatabaseInterface $db, int $id): array
    {
        $parceiros = [];

        foreach (self::ativas($db, 'parceiro', ['empresa_id', 'tipo'], $id) as $i => $linha) {
            $parceiros['parceiros' . $i] = [
                'empresa_id' => (int) $linha['empresa_id'],
                'tipo'       => (string) $linha['tipo'],
                'repasse'    => $linha['valor'] === null ? '' : self::partes($linha),
            ];
        }

        return $parceiros;
    }

    /**
     * @return  array<string, array{ano: string, valor: array<string, string>}>  As receitas por ano ativas, por ano,
     *          com o valor nas partes do DinheiroField.
     */
    public static function receitas(DatabaseInterface $db, int $id): array
    {
        $linhas = self::ativas($db, 'receita_ano', ['ano'], $id);
        usort($linhas, fn (array $a, array $b) => (int) $a['ano'] <=> (int) $b['ano']);
        $receitas = [];

        foreach ($linhas as $i => $linha) {
            $receitas['receitas' . $i] = ['ano' => (string) $linha['ano'], 'valor' => self::partes($linha)];
        }

        return $receitas;
    }

    /**
     * @param   list<string>  $colunas  As colunas além das do dinheiro.
     *
     * @return  list<array<string, mixed>>  As linhas ativas da tabela, com as colunas do dinheiro, na ordem em que
     *                                      entraram.
     */
    private static function ativas(DatabaseInterface $db, string $tabela, array $colunas, int $id): array
    {
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName([...$colunas, 'valor', 'moeda', 'cotacao', 'data_cotacao']))
                ->from($db->quoteName('#__prometheus_prospeccoes_prospeccao_' . $tabela))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->where($db->quoteName('ativo') . ' = 1')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('id'))
        )->loadAssocList();

        return array_values($linhas);
    }

    /**
     * @param   array<string, mixed>  $linha
     *
     * @return  array<string, string>  O valor nas partes do DinheiroField.
     */
    private static function partes(array $linha): array
    {
        return [
            'moeda'        => (string) $linha['moeda'],
            'valor'        => (string) $linha['valor'],
            'cotacao'      => (string) $linha['cotacao'],
            'data_cotacao' => (string) $linha['data_cotacao'],
        ];
    }
}
