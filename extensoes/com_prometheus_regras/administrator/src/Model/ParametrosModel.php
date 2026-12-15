<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos parâmetros (RF-ADM-002, RF-REG-001, RD-07): o valor que vale agora, desde quando, e a próxima vigência
 * agendada, se houver.
 */
class ParametrosModel extends ListaDasRegras
{
    protected const string TABELA = '#__prometheus_regras_parametro';

    protected const BUSCA = ['a.codigo', 'a.regra'];

    protected const ORDENAVEIS = ['a.codigo', 'a.regra', 'valor', 'desde', 'proximo_inicio'];

    private const VIGENCIAS = '#__prometheus_regras_vigencia';

    protected function ampliar(QueryInterface $consulta): void
    {
        // Os marcadores repetem o mesmo valor, que não muda até a consulta rodar.
        $db    = $this->getDatabase();
        $agora = Factory::getDate()->toSql();
        $ativo = Situacao::Ativo->value;

        $consulta->select($db->quoteName(['a.codigo', 'a.nome', 'a.regra', 'a.tipo', 'a.moeda']))
            ->select($db->quoteName(['v.valor', 'v.inicio'], ['valor', 'desde']))
            ->select($db->quoteName(['p.valor', 'p.inicio'], ['proximo_valor', 'proximo_inicio']))
            ->join(
                'LEFT',
                $db->quoteName(self::VIGENCIAS, 'v'),
                $db->quoteName('v.parametro_id') . ' = ' . $db->quoteName('a.id')
                . ' AND ' . $db->quoteName('v.situacao') . ' = :ativo'
                . ' AND ' . $db->quoteName('v.inicio') . ' <= :agora'
                . ' AND (' . $db->quoteName('v.fim') . ' IS NULL OR ' . $db->quoteName('v.fim') . ' > :agoraFim)'
            )
            ->join(
                'LEFT',
                '(' . $this->inicioDaProxima() . ') AS ' . $db->quoteName('f'),
                $db->quoteName('f.parametro_id') . ' = ' . $db->quoteName('a.id')
            )
            ->join(
                'LEFT',
                $db->quoteName(self::VIGENCIAS, 'p'),
                $db->quoteName('p.parametro_id') . ' = ' . $db->quoteName('a.id')
                . ' AND ' . $db->quoteName('p.inicio') . ' = ' . $db->quoteName('f.inicio')
                . ' AND ' . $db->quoteName('p.situacao') . ' = :ativoProxima'
            )
            ->bind(':ativo', $ativo)
            ->bind(':agora', $agora)
            ->bind(':agoraFim', $agora)
            ->bind(':ativoFutura', $ativo)
            ->bind(':agoraFutura', $agora)
            ->bind(':ativoProxima', $ativo);
    }

    /**
     * O valor ordena os numéricos primeiro, por número, e os outros depois, como texto (M2): "9" vem antes de "10".
     *
     * @return  list<string>
     */
    protected function termosDaOrdem(string $ordem, string $direcao): array
    {
        if ($ordem !== 'valor') {
            return parent::termosDaOrdem($ordem, $direcao);
        }

        $valor    = $this->getDatabase()->quoteName('v.valor');
        $numerico = $valor . " REGEXP '^-?[0-9]+([.][0-9]+)?$'";

        return [
            $numerico . ' DESC',
            'CASE WHEN ' . $numerico . ' THEN CAST(' . $valor . ' AS DECIMAL(40,10)) END ' . $direcao,
            $valor . ' ' . $direcao,
        ];
    }

    /**
     * O início da primeira vigência futura de cada parâmetro; os marcadores são ligados em ampliar().
     */
    private function inicioDaProxima(): QueryInterface
    {
        $db = $this->getDatabase();

        return $db->createQuery()
            ->select($db->quoteName('parametro_id'))
            ->select('MIN(' . $db->quoteName('inicio') . ') AS ' . $db->quoteName('inicio'))
            ->from($db->quoteName(self::VIGENCIAS))
            ->where($db->quoteName('situacao') . ' = :ativoFutura')
            ->where($db->quoteName('inicio') . ' > :agoraFutura')
            ->group($db->quoteName('parametro_id'));
    }
}
