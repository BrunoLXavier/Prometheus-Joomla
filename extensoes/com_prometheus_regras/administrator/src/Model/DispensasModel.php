<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Form\Form;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dispensas concedidas (RN-71, decisão 5B): o registro, o requisito e a transição dele, quem concedeu e quando, o
 * motivo e a situação, com os filtros situação (as ativas, de início), requisito e quem concedeu. A dispensa se
 * concede na ficha do registro; aqui só se encerra.
 */
class DispensasModel extends ModeloDeLista
{
    protected const string OPCAO = RegrasComponent::OPCAO;

    private const TABELA = '#__prometheus_regras_dispensa';

    private const BUSCA = ['r.codigo', 'a.contexto', 'a.motivo'];

    /** Colunas (ou apelidos) por que a lista se ordena; a primeira é a ordem padrão. */
    private const ORDENAVEIS = ['a.concedida_em', 'a.contexto', 'r.codigo', 'quem', 'a.motivo', 'a.situacao'];

    /** Situação do filtro que mostra todas. */
    public const TODAS = '*';

    public const ATIVA = 'ativa';

    /** @var array<int, string>|null */
    private ?array $transicoes = null;

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = self::ORDENAVEIS;
    }

    /**
     * O filtro do requisito com os requisitos que têm dispensa, como "código · transição".
     *
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|null
     */
    public function getFilterForm($data = [], $loadData = true)
    {
        $form  = parent::getFilterForm($data, $loadData);
        $campo = $form?->getField('requisito', 'filter');

        if ($campo instanceof ListField) {
            foreach ($this->requisitosDispensados() as $id => $texto) {
                $campo->addOption($texto, ['value' => (string) $id]);
            }
        }

        return $form;
    }

    /**
     * @return  array<int, string>  Requisito => "nome · transição", dos que têm dispensa.
     */
    public function requisitosDispensados(): array
    {
        $db         = $this->getDatabase();
        $transicoes = $this->transicoes();
        $linhas     = $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . implode(', ', $db->quoteName(
                    ['r.id', 'r.codigo', 'r.componente', 'r.transicao_id']
                )))
                ->from($db->quoteName(self::TABELA, 'a'))
                ->join('INNER', $db->quoteName('#__prometheus_regras_requisito_transicao', 'r'), $db->quoteName('r.id')
                    . ' = ' . $db->quoteName('a.requisito_id'))
                ->order($db->quoteName('r.codigo'))
        )->loadObjectList();

        $requisitos = [];

        foreach ($linhas as $linha) {
            $requisitos[(int) $linha->id] = RotuloDoRequisito::de($linha, $transicoes);
        }

        return $requisitos;
    }

    /**
     * @return  array<int, string>  Transição => "Fluxo: transição", para a coluna do requisito.
     */
    public function transicoes(): array
    {
        return $this->transicoes ??= (new OrigensDosRequisitos($this->getDatabase()))->transicoes();
    }

    /**
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering ?? self::ORDENAVEIS[0], $direction ?? 'DESC');
    }

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        $filtros = ['situacao', 'search', 'requisito', 'concedida_por'];

        return parent::getStoreId(
            $id . ':' . implode(':', array_map(fn (string $f) => (string) $this->getState('filter.' . $f), $filtros))
        );
    }

    /**
     * @return  QueryInterface
     */
    protected function getListQuery()
    {
        $db      = $this->getDatabase();
        $ordem   = (string) $this->getState('list.ordering');
        $ordem   = \in_array($ordem, self::ORDENAVEIS, true) ? $ordem : self::ORDENAVEIS[0];
        $direcao = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        $consulta = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.contexto', 'a.registro_id', 'a.requisito_id', 'a.motivo']))
            ->select($db->quoteName(['a.situacao', 'a.concedida_por', 'a.concedida_em', 'a.encerrada_em']))
            ->select($db->quoteName(['a.motivo_encerramento', 'r.codigo', 'r.componente', 'r.transicao_id']))
            ->select($db->quoteName(['q.name', 'e.name'], ['quem', 'quem_encerrou']))
            ->from($db->quoteName(self::TABELA, 'a'))
            ->join('INNER', $db->quoteName('#__prometheus_regras_requisito_transicao', 'r'), $db->quoteName('r.id')
                . ' = ' . $db->quoteName('a.requisito_id'))
            ->join('LEFT', $db->quoteName('#__users', 'q'), $db->quoteName('q.id') . ' = '
                . $db->quoteName('a.concedida_por'))
            ->join('LEFT', $db->quoteName('#__users', 'e'), $db->quoteName('e.id') . ' = '
                . $db->quoteName('a.encerrada_por'))
            ->order($db->quoteName($ordem) . ' ' . $direcao)
            ->order($db->quoteName('a.id') . ' ' . $direcao);

        $this->filtrar($consulta);
        $this->buscar($consulta);

        return $consulta;
    }

    /**
     * Situação (as ativas, se o filtro nunca foi escolhido; "*", todas), requisito e quem concedeu.
     */
    private function filtrar(QueryInterface $consulta): void
    {
        $db        = $this->getDatabase();
        $situacao  = (string) ($this->getState('filter.situacao') ?? self::ATIVA);
        $requisito = (int) $this->getState('filter.requisito');
        $quem      = (int) $this->getState('filter.concedida_por');

        if ($situacao !== self::TODAS && $situacao !== '') {
            $consulta->where($db->quoteName('a.situacao') . ' = :situacao')->bind(':situacao', $situacao);
        }

        if ($requisito > 0) {
            $consulta->where($db->quoteName('a.requisito_id') . ' = :requisito')
                ->bind(':requisito', $requisito, ParameterType::INTEGER);
        }

        // Quem entrou só por ter dispensa ativa vê só as dele, qualquer que seja o filtro.
        $quem = $this->soAsDele() ? (int) $this->getCurrentUser()->id : $quem;

        if ($quem > 0) {
            $consulta->where($db->quoteName('a.concedida_por') . ' = :quem')
                ->bind(':quem', $quem, ParameterType::INTEGER);
        }
    }

    private function soAsDele(): bool
    {
        $regras = Factory::getApplication()->bootComponent(RegrasComponent::OPCAO);

        return $regras instanceof RegrasComponent && $regras->soAsDispensasDele();
    }

    private function buscar(QueryInterface $consulta): void
    {
        $busca = trim((string) $this->getState('filter.search'));

        if ($busca === '') {
            return;
        }

        $db     = $this->getDatabase();
        $termo  = '%' . $db->escape($busca, true) . '%';
        $partes = [];

        foreach (self::BUSCA as $i => $coluna) {
            $partes[] = $db->quoteName($coluna) . ' LIKE :busca' . $i;
            $consulta->bind(':busca' . $i, $termo);
        }

        $consulta->where('(' . implode(' OR ', [...$partes, ...$this->registrosDaBusca($busca)]) . ')');
    }

    /**
     * O registro dispensado pelo rótulo que a lista mostra (a identificação da prospecção): quem o guarda acha os
     * números pelo texto (BuscaDeRelacao), em cada contexto que tem dispensa.
     *
     * @return  list<string>  Uma condição por contexto com achados.
     */
    private function registrosDaBusca(string $busca): array
    {
        $db       = $this->getDatabase();
        $contexto = $db->setQuery(
            $db->createQuery()->select('DISTINCT ' . $db->quoteName('contexto'))->from($db->quoteName(self::TABELA))
        )->loadColumn();
        $partes   = [];

        foreach ($contexto as $um) {
            [$opcao, $entidade] = explode('.', (string) $um, 2) + ['', ''];
            $ids                = ComponentHelper::isEnabled($opcao)
                ? array_map('intval', Fontes::daBusca($opcao)?->registrosDaBusca($entidade, $busca) ?? []) : [];

            if ($ids !== []) {
                $partes[] = '(' . $db->quoteName('a.contexto') . ' = ' . $db->quote((string) $um) . ' AND '
                    . $db->quoteName('a.registro_id') . ' IN (' . implode(',', $ids) . '))';
            }
        }

        return $partes;
    }
}
