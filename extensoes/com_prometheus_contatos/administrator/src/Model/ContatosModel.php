<?php

namespace Prometheus\Component\Contatos\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Campo\OrdemPorRotulo;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos contatos (RD-04, RS-20): por padrão os ativos e os anonimizados (o anonimizado fica na lista com o nome
 * neutro e sem e-mail, como no mockup); pelo filtro, os inativos, só os anonimizados ou todos. Busca por nome, e-mail
 * ou empresa (razão social, nome fantasia, CNPJ ou sigla, pelo serviço das Empresas); filtros de finalidade e de
 * empresa. Cada linha traz as empresas, com a sigla e o cargo.
 */
class ContatosModel extends ModeloDeLista
{
    protected const string OPCAO = ContatosComponent::OPCAO;

    private const ORDENAVEIS = ['a.nome', 'a.email', 'a.created', 'primeira_empresa', 'a.finalidade', 'a.situacao'];

    /** Situação do filtro => situações que a lista mostra. */
    private const SITUACOES = [
        'ativo'       => ['ativo', 'anonimizado'],
        'inativo'     => ['inativo'],
        'anonimizado' => ['anonimizado'],
        'todos'       => ['ativo', 'inativo', 'anonimizado'],
    ];

    /** Quantas empresas a busca por empresa considera. */
    private const EMPRESAS_DA_BUSCA = 50;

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
        foreach (['situacao', 'search', 'finalidade', 'empresa_id'] as $filtro) {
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

        $consulta = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.nome', 'a.email', 'a.finalidade', 'a.situacao', 'a.checked_out']))
            ->select($db->quoteName(['a.checked_out_time', 'u.name'], ['checked_out_time', 'editor']))
            ->from($db->quoteName('#__prometheus_contatos_contato', 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('a.checked_out')
            )
            ->whereIn($db->quoteName('a.situacao'), $situacoes, ParameterType::STRING)
            // O anonimizado vai para o fim: o nome neutro não é por que se ordenar.
            ->order($db->quoteName('a.situacao') . " = 'anonimizado'")
            ->order($this->expressaoDaOrdem($ordem) . ' ' . $direcao);

        $this->filtrar($consulta);
        $this->buscar($consulta);

        return $consulta;
    }

    /**
     * @return  list<\stdClass>
     */
    public function getItems()
    {
        $itens      = parent::getItems() ?: [];
        $componente = Factory::getApplication()->bootComponent(self::OPCAO);
        $ligacoes   = $componente instanceof ContatosComponent
            ? $componente->empresasDosContatos(array_map(fn (\stdClass $i) => (int) $i->id, $itens))
            : [];

        $fonte   = Fontes::dosCampos();
        $rotulos = [];

        foreach ($itens as $item) {
            $codigo                 = (string) $item->finalidade;
            $rotulos[$codigo]     ??= $codigo === '' || $fonte === null
                ? $codigo
                : $fonte->rotulo('finalidade_tratamento', $codigo);
            $item->finalidadeRotulo = $rotulos[$codigo];
            $item->empresas         = array_map(
                fn (array $l) => [
                    'id'      => (int) $l['empresa_id'],
                    'empresa' => $this->siglaDaEmpresa($l['empresa_id']),
                    'cargo'   => $l['cargo'],
                ],
                $ligacoes[(int) $item->id] ?? []
            );
        }

        return $itens;
    }

    /**
     * A empresa que a coluna Empresas mostra primeiro (a de menor id).
     */
    private function primeiraEmpresa(): string
    {
        $db = $this->getDatabase();

        return '(SELECT MIN(' . $db->quoteName('v.empresa_id') . ') FROM '
            . $db->quoteName('#__prometheus_contatos_contato_empresa', 'v') . ' WHERE '
            . $db->quoteName('v.contato_id') . ' = ' . $db->quoteName('a.id') . ')';
    }

    /**
     * A finalidade ordena pelo rótulo (M1) e as Empresas pela razão social da primeira empresa ligada (M3); a razão
     * social é das Empresas, que só se alcançam pelo serviço: ele ordena os ids e a consulta usa FIELD().
     */
    private function expressaoDaOrdem(string $ordem): string
    {
        $db = $this->getDatabase();

        return match ($ordem) {
            'a.finalidade'     => OrdemPorRotulo::expressao($ordem, 'finalidade_tratamento'),
            'primeira_empresa' => $this->ordemDasEmpresas(),
            default            => $db->quoteName($ordem),
        };
    }

    private function ordemDasEmpresas(): string
    {
        $db       = $this->getDatabase();
        $empresas = Factory::getApplication()->bootComponent('com_prometheus_empresas');
        $ligadas  = array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . $db->quoteName('empresa_id'))
                ->from($db->quoteName('#__prometheus_contatos_contato_empresa'))
        )->loadColumn());
        $ordem    = $empresas instanceof EmpresasService ? $empresas->ordemPelaRazaoSocial($ligadas) : [];

        return $ordem === []
            ? $db->quoteName('a.nome')
            : 'FIELD(' . $this->primeiraEmpresa() . ', ' . implode(', ', $ordem) . ')';
    }

    private function filtrar(QueryInterface $consulta): void
    {
        $db         = $this->getDatabase();
        $finalidade = (string) $this->getState('filter.finalidade');
        $empresa    = (int) $this->getState('filter.empresa_id');

        if ($finalidade !== '') {
            $consulta->where($db->quoteName('a.finalidade') . ' = :finalidade')->bind(':finalidade', $finalidade);
        }

        if ($empresa > 0) {
            $consulta->where($db->quoteName('a.id') . ' IN (SELECT ' . $db->quoteName('contato_id') . ' FROM '
                . $db->quoteName('#__prometheus_contatos_contato_empresa') . ' WHERE '
                . $db->quoteName('empresa_id') . ' = :empresa)')
                ->bind(':empresa', $empresa, ParameterType::INTEGER);
        }
    }

    /**
     * Nome ou e-mail com o texto; ou ligado a uma empresa ativa que a busca das Empresas acha pelo texto.
     */
    private function buscar(QueryInterface $consulta): void
    {
        $busca = trim((string) $this->getState('filter.search'));

        if ($busca === '') {
            return;
        }

        $db     = $this->getDatabase();
        $termo  = '%' . $db->escape($busca, true) . '%';
        $partes = [$db->quoteName('a.nome') . ' LIKE :nome', $db->quoteName('a.email') . ' LIKE :email'];
        $ids    = $this->ligadosAEmpresasDaBusca($busca);

        if ($ids !== []) {
            $partes[] = $db->quoteName('a.id') . ' IN (' . implode(',', $ids) . ')';
        }

        $consulta->where('(' . implode(' OR ', $partes) . ')')->bind(':nome', $termo)->bind(':email', $termo);
    }

    /**
     * @return  list<int>
     */
    private function ligadosAEmpresasDaBusca(string $busca): array
    {
        $app        = Factory::getApplication();
        $empresas   = $app->bootComponent('com_prometheus_empresas');
        $componente = $app->bootComponent(self::OPCAO);

        if (!$empresas instanceof EmpresasService || !$componente instanceof ContatosComponent) {
            return [];
        }

        $achadas = array_column($empresas->buscar($busca, self::EMPRESAS_DA_BUSCA), 'id');

        return array_map('intval', $componente->ligadosAs(array_map('intval', $achadas)));
    }

    private function siglaDaEmpresa(int $id): string
    {
        static $lidas = [];

        if (!isset($lidas[$id])) {
            $empresas   = Factory::getApplication()->bootComponent('com_prometheus_empresas');
            $empresa    = $empresas instanceof EmpresasService ? $empresas->empresa($id) : null;
            $lidas[$id] = $empresa === null ? '#' . $id : ($empresa['sigla'] ?: $empresa['razaoSocial']);
        }

        return $lidas[$id];
    }
}
