<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;
use Prometheus\Component\Prospeccoes\Administrator\Extension\MinhasNaConsulta;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Extension\SolucaoTecnicaNaConsulta;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista Prospecções (RF-PRO-001, RN-04): identificação, empresa, etapa, Líder, temperatura, área, Valor, trilha
 * simplificada e atualizada em, com os filtros e a busca por identificação, empresa e Líder. O status é o estágio do
 * com_workflow; o Valor e a trilha se calculam na consulta, para ordenar e filtrar.
 */
class ProspeccoesModel extends ModeloDeLista
{
    protected const string OPCAO = ProspeccoesComponent::OPCAO;

    private const ORDENAVEIS = ['a.modified', 'a.codigo', 'a.empresa_id', 's.ordering', 'a.lider_id',
        'a.temperatura', 'a.area', 'valor_da_prospeccao', 'na_trilha'];

    private const TRILHAS = ['simplificada' => 1, 'completa' => 0];

    /** As colunas que mostram um nome ou um rótulo: ordenam pelo texto exibido, não pelo id ou pelo código. */
    private const PELO_TEXTO = ['a.empresa_id', 'a.lider_id', 'a.area', 'a.temperatura'];

    /** Situação => se a prospecção está num status final (null: todas). */
    private const SITUACOES = ['em_andamento' => false, 'encerradas' => true, 'todas' => null];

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
        $filtros = ['search', 'etapa', 'lider_id', 'area', 'temperatura', 'empresa_id', 'porta_entrada', 'situacao',
            'atualizada', 'trilha', 'minhas'];

        foreach ($filtros as $f) {
            $id .= ':' . $this->getState('filter.' . $f);
        }

        return parent::getStoreId($id);
    }

    protected function getListQuery()
    {
        $db        = $this->getDatabase();
        $contexto  = ProspeccoesComponent::CONTEXTO;
        $ativo     = 'ativo';
        $ordem     = (string) $this->getState('list.ordering');
        $ordem     = \in_array($ordem, self::ORDENAVEIS, true) ? $ordem : self::ORDENAVEIS[0];
        $direcao   = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $solucao   = new SolucaoTecnicaNaConsulta($db);

        // A inativação ainda não se oferece nas prospecções: a lista mostra as ativas.
        $consulta = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.codigo', 'a.numero_cliente', 'a.ano', 'a.empresa_id', 'a.lider_id']))
            ->select($db->quoteName(['a.area', 'a.temperatura', 'a.modified', 'a.situacao', 'a.checked_out']))
            ->select($db->quoteName('a.checked_out_time'))
            ->select($solucao->colunas())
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
            ->where($db->quoteName('a.situacao') . ' = :ativo')
            ->bind(':contexto', $contexto)
            ->bind(':ativo', $ativo)
            ->order($this->ordenacao($ordem) . ' ' . $direcao);

        $this->filtrar($consulta);
        $this->filtrarTrilha($consulta, $solucao->trilha());
        $this->filtrarSituacao($consulta);
        (new MinhasNaConsulta($this->getDatabase()))->filtrar($consulta, (string) $this->getState('filter.minhas'));
        $this->filtrarAtualizada($consulta);
        $this->buscar($consulta);

        return $consulta;
    }

    public function getItems()
    {
        $itens      = parent::getItems() ?: [];
        $componente = Factory::getApplication()->bootComponent(self::OPCAO);
        $tela       = $componente instanceof ProspeccoesComponent ? $componente->solucaoNaTela() : null;

        foreach ($itens as $item) {
            $item->solucao       = $tela?->daLinha($item) ?? ['valor' => '', 'trilha' => false];
            $item->status        = $componente instanceof ProspeccoesComponent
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
     * Simplificada ou Completa: a trilha calculada agora, pelos mesmos critérios da tela.
     */
    private function filtrarTrilha(QueryInterface $consulta, string $naTrilha): void
    {
        $trilha = (string) $this->getState('filter.trilha');

        if (\array_key_exists($trilha, self::TRILHAS)) {
            $consulta->where('(' . $naTrilha . ') = ' . self::TRILHAS[$trilha]);
        }
    }

    /** Atualizada desde o dia escolhido (no fuso do site): a última gravação é `modified`, que está em UTC. */
    private function filtrarAtualizada(QueryInterface $consulta): void
    {
        $data = DataNaTela::dia((string) $this->getState('filter.atualizada'), new \DateTimeZone(
            (string) Factory::getApplication()->get('offset', 'UTC') ?: 'UTC'
        ));

        if ($data === null) {
            return;
        }

        $db     = $this->getDatabase();
        $inicio = $data->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $consulta->where($db->quoteName('a.modified') . ' >= ' . $db->quote($inicio));
    }

    /**
     * Em andamento (o padrão) ou encerradas, pelo status: as encerradas estão num status final (Não aderente,
     * Desistência, Recusada ou Aceita), menos a Aceita com o handoff por concluir, que segue no trabalho (RN-40).
     */
    private function filtrarSituacao(QueryInterface $consulta): void
    {
        $situacao   = (string) $this->getState('filter.situacao', 'em_andamento');
        $encerradas = \array_key_exists($situacao, self::SITUACOES) ? self::SITUACOES[$situacao] : false;
        $componente = Factory::getApplication()->bootComponent(self::OPCAO);

        if ($encerradas === null || !$componente instanceof ProspeccoesComponent) {
            return;
        }

        $db      = $this->getDatabase();
        $finais  = implode(',', array_map('intval', $componente->estagiosFinais() ?: [0]));
        $abertas = implode(',', array_map('intval', $componente->aceitasSemHandoffConcluido() ?: [0]));
        $emCurso = '(' . $db->quoteName('w.stage_id') . ' NOT IN (' . $finais . ') OR ' . $db->quoteName('a.id')
            . ' IN (' . $abertas . '))';
        $consulta->where($encerradas ? 'NOT ' . $emCurso : $emCurso);
    }

    /**
     * A expressão do ORDER BY: a coluna, ou, na que mostra um nome ou um rótulo, a posição do valor na lista dos
     * valores usados ordenada pelo texto exibido (FIELD), sem ler as tabelas dos outros componentes.
     */
    private function ordenacao(string $ordem): string
    {
        $db = $this->getDatabase();

        if (!\in_array($ordem, self::PELO_TEXTO, true)) {
            return $db->quoteName($ordem);
        }

        $textos  = [];
        $usados  = $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . $db->quoteName($ordem))
                ->from($db->quoteName('#__prometheus_prospeccoes_prospeccao', 'a'))
        )->loadColumn();

        foreach ($usados as $valor) {
            $textos[(string) $valor] = $this->textoExibido($ordem, (string) $valor);
        }

        $colacao = class_exists(\Collator::class)
            ? new \Collator(str_replace('-', '_', Factory::getApplication()->getLanguage()->getTag())) : null;
        uasort($textos, fn (string $a, string $b) => $colacao ? (int) $colacao->compare($a, $b) : strcasecmp($a, $b));
        $valores = array_map(fn ($valor) => $db->quote((string) $valor), array_keys($textos));

        return $valores === [] ? $db->quoteName($ordem)
            : 'FIELD(' . $db->quoteName($ordem) . ', ' . implode(', ', $valores) . ')';
    }

    private function textoExibido(string $coluna, string $valor): string
    {
        if ($coluna === 'a.area' || $coluna === 'a.temperatura') {
            $fonte = Fontes::dosCampos();

            return $valor === '' || $fonte === null ? $valor : $fonte->rotulo(substr($coluna, 2), $valor);
        }

        $opcao   = $coluna === 'a.lider_id' ? 'com_prometheus_colaboradores' : 'com_prometheus_empresas';
        $servico = Factory::getApplication()->bootComponent($opcao);

        return (string) match (true) {
            $servico instanceof ColaboradoresService => $servico->colaborador((int) $valor)['nome'] ?? '',
            $servico instanceof EmpresasService      => $servico->empresa((int) $valor)['razaoSocial'] ?? '',
            default                                  => $valor,
        };
    }

    /**
     * Pela identificação (código, número ou a exibida inteira), pela empresa (razão social, sigla, CNPJ) e Líder.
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
        [$empresas, $lideres, $identificadas] = $this->achadosNaBusca($busca);

        foreach (['a.empresa_id' => $empresas, 'a.lider_id' => $lideres, 'a.id' => $identificadas] as $coluna => $ids) {
            if ($ids !== []) {
                $partes[] = $db->quoteName($coluna) . ' IN (' . implode(',', $ids) . ')';
            }
        }

        $consulta->where('(' . implode(' OR ', $partes) . ')');
    }

    /**
     * @return  array{0: list<int>, 1: list<int>, 2: list<int>}  Empresas, Líderes e as da identificação exibida.
     */
    private function achadosNaBusca(string $busca): array
    {
        $app           = Factory::getApplication();
        $empresas      = $app->bootComponent('com_prometheus_empresas');
        $colaboradores = $app->bootComponent('com_prometheus_colaboradores');
        $prospeccoes   = $app->bootComponent(self::OPCAO);

        return [
            $empresas instanceof EmpresasService
                ? array_map('intval', array_column($empresas->buscar($busca, self::ACHADOS_DA_BUSCA), 'id')) : [],
            $colaboradores instanceof ColaboradoresService
                ? array_map('intval', array_column($colaboradores->buscar($busca, self::ACHADOS_DA_BUSCA), 'id')) : [],
            $prospeccoes instanceof ProspeccoesComponent ? $prospeccoes->registrosDaBusca('prospeccao', $busca) : [],
        ];
    }
}
