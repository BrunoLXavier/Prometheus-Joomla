<?php

namespace Prometheus\Component\Colaboradores\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Campo\OrdemPorRotulo;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos colaboradores (RF-ORG-003, D-18): por padrão os ativos; pelo filtro, os inativos ou todos. Busca por nome
 * (o da conta, se há conta) ou competência; filtros de área (principal ou de apoio), aptidão, trilha e setor. Cada
 * linha traz o cargo, o usuário da conta e as áreas, a principal primeiro.
 */
class ColaboradoresModel extends ModeloDeLista
{
    protected const string OPCAO = ColaboradoresComponent::OPCAO;

    private const ORDENAVEIS = ['nome', 'a.created', 'area_principal', 'aptidao', 'a.situacao'];

    /** Situação do filtro => situações que a lista mostra. */
    private const SITUACOES = [
        'ativo'   => ['ativo'],
        'inativo' => ['inativo'],
        'todos'   => ['ativo', 'inativo'],
    ];

    /** Filtro de aptidão => coluna. */
    private const APTIDOES = ['conduzir' => 'a.apto_conduzir', 'executar' => 'a.apto_executar'];

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = self::ORDENAVEIS;
    }

    /**
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering ?? self::ORDENAVEIS[0], $direction ?? 'ASC');
    }

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        foreach (['situacao', 'search', 'area', 'apto', 'trilha', 'setor'] as $filtro) {
            $id .= ':' . $this->getState('filter.' . $filtro);
        }

        return parent::getStoreId($id);
    }

    /**
     * @return  QueryInterface
     */
    protected function getListQuery()
    {
        $db        = $this->getDatabase();
        $situacoes = self::SITUACOES[(string) $this->getState('filter.situacao')] ?? self::SITUACOES['ativo'];
        $ordem     = (string) $this->getState('list.ordering');
        $ordem     = \in_array($ordem, self::ORDENAVEIS, true) ? $ordem : self::ORDENAVEIS[0];
        $direcao   = strtoupper((string) $this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $nome      = 'COALESCE(' . $db->quoteName('u.name') . ', ' . $db->quoteName('a.nome') . ')';

        $consulta = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.cargo', 'a.usuario_id', 'a.apto_conduzir', 'a.apto_executar']))
            ->select($db->quoteName(['a.situacao', 'a.checked_out', 'a.checked_out_time']))
            ->select($db->quoteName(['u.username', 'e.name'], ['usuario', 'editor']))
            ->select($nome . ' AS ' . $db->quoteName('nome'))
            // A área principal pelo código e a aptidão como número (conduzir vale 2, executar 1), para ordenar.
            ->select('(SELECT MIN(' . $db->quoteName('p.area') . ') FROM '
                . $db->quoteName('#__prometheus_colaboradores_colaborador_area', 'p') . ' WHERE '
                . $db->quoteName('p.colaborador_id') . ' = ' . $db->quoteName('a.id') . ' AND '
                . $db->quoteName('p.principal') . ' = 1) AS ' . $db->quoteName('area_principal'))
            ->select('(2 * ' . $db->quoteName('a.apto_conduzir') . ' + ' . $db->quoteName('a.apto_executar') . ') AS '
                . $db->quoteName('aptidao'))
            ->from($db->quoteName('#__prometheus_colaboradores_colaborador', 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('a.usuario_id')
            )
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'e'),
                $db->quoteName('e.id') . ' = ' . $db->quoteName('a.checked_out')
            )
            ->whereIn($db->quoteName('a.situacao'), $situacoes, ParameterType::STRING)
            ->order($this->expressaoDaOrdem($ordem, $nome) . ' ' . $direcao);

        $this->filtrar($consulta);
        $this->buscar($consulta, $nome);

        return $consulta;
    }

    /**
     * @return  list<\stdClass>
     */
    public function getItems()
    {
        $itens      = parent::getItems() ?: [];
        $componente = Factory::getApplication()->bootComponent(self::OPCAO);
        $ids        = array_map(fn (\stdClass $i) => (int) $i->id, $itens);
        $comum      = $componente instanceof ColaboradoresComponent;
        $areas      = $comum ? $componente->consulta()->areasDos($ids) : [];
        $cargas     = $comum ? $componente->cargas($ids) : [];
        $fonte      = Fontes::dosCampos();

        foreach ($itens as $item) {
            $item->carga = $cargas[(int) $item->id] ?? [];
            $item->areas = array_map(fn (array $a) => [
                'rotulo'    => $fonte === null ? $a['area'] : $fonte->rotulo('area', $a['area']),
                'principal' => $a['principal'],
            ], $areas[(int) $item->id] ?? []);
        }

        return $itens;
    }

    /**
     * A área principal ordena pelo rótulo que a tela mostra (M1); o nome, pelo da conta quando há.
     */
    private function expressaoDaOrdem(string $ordem, string $nome): string
    {
        return match ($ordem) {
            'nome'           => $nome,
            'area_principal' => OrdemPorRotulo::expressao($ordem, 'area'),
            default          => $this->getDatabase()->quoteName($ordem),
        };
    }

    private function filtrar(QueryInterface $consulta): void
    {
        $db     = $this->getDatabase();
        $apto   = self::APTIDOES[(string) $this->getState('filter.apto')] ?? null;
        $trilha = (string) $this->getState('filter.trilha');

        if ($apto !== null) {
            $consulta->where($db->quoteName($apto) . ' = 1');
        }

        if ($trilha !== '') {
            $consulta->where($db->quoteName('a.trilha') . ' = :trilha')->bind(':trilha', $trilha);
        }

        foreach (['area' => ['area', 'colaborador_area'], 'setor' => ['setor', 'colaborador_setor']] as $f => $onde) {
            $valor = (string) $this->getState('filter.' . $f);

            if ($valor !== '') {
                $consulta->where($db->quoteName('a.id') . ' IN (SELECT ' . $db->quoteName('colaborador_id')
                    . ' FROM ' . $db->quoteName('#__prometheus_colaboradores_' . $onde[1]) . ' WHERE '
                    . $db->quoteName($onde[0]) . ' = :' . $f . ')')->bind(':' . $f, $valor);
            }
        }
    }

    /**
     * Nome (o da conta, se há conta) ou uma competência com o texto.
     */
    private function buscar(QueryInterface $consulta, string $nome): void
    {
        $busca = trim((string) $this->getState('filter.search'));

        if ($busca === '') {
            return;
        }

        $db    = $this->getDatabase();
        $termo = '%' . $db->escape($busca, true) . '%';

        $consulta->where('(' . $nome . ' LIKE :nome OR ' . $db->quoteName('a.id') . ' IN (SELECT '
            . $db->quoteName('colaborador_id') . ' FROM '
            . $db->quoteName('#__prometheus_colaboradores_colaborador_competencia') . ' WHERE '
            . $db->quoteName('competencia') . ' LIKE :competencia))')
            ->bind(':nome', $termo)
            ->bind(':competencia', $termo);
    }
}
