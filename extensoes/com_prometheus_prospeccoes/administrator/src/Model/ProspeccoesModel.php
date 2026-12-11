<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista Prospecções (RF-PRO-001, RN-04): identificação, empresa, etapa, Líder, temperatura, área e atualizada em, com
 * os filtros e a busca por identificação, empresa e Líder. O status é o estágio do com_workflow.
 */
class ProspeccoesModel extends ModeloDeLista
{
    protected const string OPCAO = ProspeccoesComponent::OPCAO;

    private const ORDENAVEIS = ['a.modified', 'a.codigo', 'a.empresa_id', 's.ordering', 'a.lider_id',
        'a.temperatura', 'a.area'];

    private const SITUACOES = ['ativo' => ['ativo'], 'inativo' => ['inativo'], 'todos' => ['ativo', 'inativo']];

    private const ACHADOS_DA_BUSCA = 50;

    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = self::ORDENAVEIS;
    }

    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering ?? 'a.modified', $direction ?? 'DESC');
    }

    protected function getStoreId($id = '')
    {
        $filtros = ['search', 'etapa', 'lider_id', 'area', 'temperatura', 'empresa_id', 'porta_entrada', 'situacao'];

        foreach ($filtros as $f) {
            $id .= ':' . $this->getState('filter.' . $f);
        }

        return parent::getStoreId($id);
    }

    protected function getListQuery()
    {
        $db        = $this->getDatabase();
        $contexto  = ProspeccoesComponent::CONTEXTO;
        $situacoes = self::SITUACOES[(string) $this->getState('filter.situacao')] ?? self::SITUACOES['ativo'];
        $ordem     = (string) $this->getState('list.ordering');
        $ordem     = \in_array($ordem, self::ORDENAVEIS, true) ? $ordem : self::ORDENAVEIS[0];
        $direcao   = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        $consulta = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.codigo', 'a.numero_cliente', 'a.ano', 'a.empresa_id', 'a.lider_id']))
            ->select($db->quoteName(['a.area', 'a.temperatura', 'a.modified', 'a.situacao', 'a.checked_out']))
            ->select($db->quoteName('a.checked_out_time'))
            ->select(
                $db->quoteName(['w.stage_id', 'u.name'], ['estagio', 'editor'])
            )
            ->from($db->quoteName('#__prometheus_prospeccoes_prospeccao', 'a'))
            ->join('LEFT', $db->quoteName('#__workflow_associations', 'w'), $db->quoteName('w.item_id') . ' = '
                . $db->quoteName('a.id') . ' AND ' . $db->quoteName('w.extension') . ' = :contexto')
            ->join('LEFT', $db->quoteName('#__workflow_stages', 's'), $db->quoteName('s.id') . ' = '
                . $db->quoteName('w.stage_id'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = '
                . $db->quoteName('a.checked_out'))
            ->whereIn($db->quoteName('a.situacao'), $situacoes, ParameterType::STRING)
            ->bind(':contexto', $contexto)
            ->order($db->quoteName($ordem) . ' ' . $direcao);

        $this->filtrar($consulta);
        $this->buscar($consulta);

        return $consulta;
    }

    public function getItems()
    {
        $itens      = parent::getItems() ?: [];
        $componente = Factory::getApplication()->bootComponent(self::OPCAO);

        foreach ($itens as $item) {
            $item->status = $componente instanceof ProspeccoesComponent
                ? (string) $componente->statusDoEstagio((int) $item->estagio) : '';
            $item->identificacao = $componente instanceof ProspeccoesComponent
                ? $componente->consulta()->identificacao($item) : (string) $item->codigo;
        }

        return $itens;
    }

    private function filtrar(QueryInterface $consulta): void
    {
        $db = $this->getDatabase();

        foreach (['area', 'temperatura', 'porta_entrada'] as $campo) {
            $valor = (string) $this->getState('filter.' . $campo);

            if ($valor !== '') {
                $consulta->where($db->quoteName('a.' . $campo) . ' = ' . $db->quote($valor));
            }
        }

        foreach (['lider_id', 'empresa_id'] as $campo) {
            $valor = (int) $this->getState('filter.' . $campo);

            if ($valor > 0) {
                $consulta->where($db->quoteName('a.' . $campo) . ' = ' . $valor);
            }
        }

        $etapa      = (string) $this->getState('filter.etapa');
        $componente = Factory::getApplication()->bootComponent(self::OPCAO);

        if ($etapa !== '' && $componente instanceof ProspeccoesComponent) {
            $consulta->whereIn($db->quoteName('w.stage_id'), $componente->estagiosDaEtapa($etapa) ?: [0]);
        }
    }

    /**
     * Pela identificação (código interno ou número), pela empresa (razão social, sigla ou CNPJ) e pelo Líder.
     */
    private function buscar(QueryInterface $consulta): void
    {
        $busca = trim((string) $this->getState('filter.search'));

        if ($busca === '') {
            return;
        }

        $db     = $this->getDatabase();
        $termo  = '%' . $db->escape($busca, true) . '%';
        $partes = [
            $db->quoteName('a.codigo') . ' LIKE ' . $db->quote($termo),
            'CONCAT(LPAD(' . $db->quoteName('a.numero_cliente') . ', 3, 0), ' . $db->quote('/') . ', '
                . $db->quoteName('a.ano') . ') LIKE ' . $db->quote($termo),
        ];
        [$empresas, $lideres] = $this->achadosNaBusca($busca);

        if ($empresas !== []) {
            $partes[] = $db->quoteName('a.empresa_id') . ' IN (' . implode(',', $empresas) . ')';
        }

        if ($lideres !== []) {
            $partes[] = $db->quoteName('a.lider_id') . ' IN (' . implode(',', $lideres) . ')';
        }

        $consulta->where('(' . implode(' OR ', $partes) . ')');
    }

    /**
     * @return  array{0: list<int>, 1: list<int>}  As empresas e os colaboradores achados pelos serviços deles.
     */
    private function achadosNaBusca(string $busca): array
    {
        $app           = Factory::getApplication();
        $empresas      = $app->bootComponent('com_prometheus_empresas');
        $colaboradores = $app->bootComponent('com_prometheus_colaboradores');

        return [
            $empresas instanceof EmpresasService
                ? array_map('intval', array_column($empresas->buscar($busca, self::ACHADOS_DA_BUSCA), 'id')) : [],
            $colaboradores instanceof ColaboradoresService
                ? array_map('intval', array_column($colaboradores->buscar($busca, self::ACHADOS_DA_BUSCA), 'id')) : [],
        ];
    }
}
