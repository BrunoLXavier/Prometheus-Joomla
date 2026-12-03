<?php

namespace Prometheus\Component\Auditoria\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A trilha de auditoria (RD-05, RS-08), do mais novo para o mais antigo, com os filtros por período, pessoa, ação e
 * componente; também a de um registro só, para a aba Histórico, e a exportação.
 */
class EventosModel extends ModeloDeLista
{
    protected const string OPCAO = AuditoriaComponent::OPCAO;

    public const TABELA = '#__prometheus_auditoria_evento';

    /**
     * Período do filtro => quantos dias antes de hoje (no fuso de quem consulta) a trilha começa.
     */
    private const PERIODOS = ['hoje' => 0, '7' => 6, '30' => 29, '90' => 89, '365' => 364];

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = ['a.criado'];
    }

    /**
     * Os eventos com os filtros do momento, um a um e sem paginar, para a exportação.
     *
     * @return  \Iterator<\stdClass>
     */
    public function paraExportar(): \Iterator
    {
        $this->getState();
        $db = $this->getDatabase();

        if (!$db instanceof DatabaseDriver) {
            throw new \LogicException(DatabaseDriver::class);
        }

        return $db->setQuery($this->getListQuery())->getIterator();
    }

    /**
     * @return  list<string>  Os componentes (começo do contexto) que aparecem na trilha, para o filtro.
     */
    public function componentes(): array
    {
        $db = $this->getDatabase();

        return $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT SUBSTRING_INDEX(' . $db->quoteName('contexto') . ", '.', 1)")
                ->from($db->quoteName(self::TABELA))
        )->loadColumn();
    }

    /**
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = 'a.criado', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);
    }

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        $filtros = ['search', 'periodo', 'usuario_id', 'acao', 'componente', 'contexto', 'registro_id'];

        foreach ($filtros as $filtro) {
            $id .= ':' . $this->getState('filter.' . $filtro);
        }

        return parent::getStoreId($id);
    }

    /**
     * @return  QueryInterface
     */
    protected function getListQuery()
    {
        $db      = $this->getDatabase();
        $direcao = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        $consulta = $db->createQuery()
            ->select($db->quoteName([
                'a.id', 'a.contexto', 'a.registro_id', 'a.acao', 'a.usuario_id', 'a.antes', 'a.depois', 'a.motivo',
                'a.criado',
            ]))
            ->select($db->quoteName('u.name', 'quem'))
            ->from($db->quoteName(self::TABELA, 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('a.usuario_id')
            )
            ->order($db->quoteName('a.criado') . ' ' . $direcao)
            ->order($db->quoteName('a.id') . ' ' . $direcao);

        $this->filtrarPorBusca($consulta);
        $this->filtrarPorPeriodo($consulta);
        $this->filtrarPorCampos($consulta);
        $this->filtrarPorComponente($consulta);

        return $consulta;
    }

    /**
     * Número procura o evento ou o registro; texto procura no contexto, no motivo e no nome de quem agiu.
     */
    private function filtrarPorBusca(QueryInterface $consulta): void
    {
        $busca = trim((string) $this->getState('filter.search'));
        $db    = $this->getDatabase();

        if ($busca === '') {
            return;
        }

        if (ctype_digit($busca)) {
            $numero  = (int) $busca;
            $numero2 = $numero;
            $consulta->where(
                '(' . $db->quoteName('a.id') . ' = :numero OR ' . $db->quoteName('a.registro_id') . ' = :numero2)'
            )
                ->bind(':numero', $numero, ParameterType::INTEGER)
                ->bind(':numero2', $numero2, ParameterType::INTEGER);

            return;
        }

        $termo = '%' . $db->escape($busca, true) . '%';
        $partes = [];

        foreach (['a.contexto', 'a.motivo', 'u.name'] as $i => $coluna) {
            $partes[] = $db->quoteName($coluna) . ' LIKE :busca' . $i;
            $consulta->bind(':busca' . $i, $termo);
        }

        $consulta->where('(' . implode(' OR ', $partes) . ')');
    }

    private function filtrarPorPeriodo(QueryInterface $consulta): void
    {
        $dias = self::PERIODOS[(string) $this->getState('filter.periodo')] ?? null;

        if ($dias === null) {
            return;
        }

        $fuso   = $this->getCurrentUser()->getParam('timezone', Factory::getApplication()->get('offset', 'UTC'));
        $inicio = (new \DateTimeImmutable('today', new \DateTimeZone((string) $fuso)))
            ->modify('-' . $dias . ' days')
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');

        $consulta->where($this->getDatabase()->quoteName('a.criado') . ' >= :inicio')->bind(':inicio', $inicio);
    }

    /**
     * Pessoa, ação e, na aba Histórico, o registro.
     */
    private function filtrarPorCampos(QueryInterface $consulta): void
    {
        $db       = $this->getDatabase();
        $usuario  = (string) $this->getState('filter.usuario_id');
        $acao     = (string) $this->getState('filter.acao');
        $contexto = (string) $this->getState('filter.contexto');
        $registro = (int) $this->getState('filter.registro_id');

        if (ctype_digit($usuario)) {
            $usuarioId = (int) $usuario;
            $consulta->where($db->quoteName('a.usuario_id') . ' = :usuario')
                ->bind(':usuario', $usuarioId, ParameterType::INTEGER);
        }

        if (\in_array($acao, AcaoAuditada::todas(), true)) {
            $consulta->where($db->quoteName('a.acao') . ' = :acao')->bind(':acao', $acao);
        }

        if ($contexto !== '') {
            $consulta->where($db->quoteName('a.contexto') . ' = :contexto')
                ->where($db->quoteName('a.registro_id') . ' = :registro')
                ->bind(':contexto', $contexto)
                ->bind(':registro', $registro, ParameterType::INTEGER);
        }
    }

    /**
     * O componente é o começo do contexto (com_prometheus_regras.parametro, com_users.group).
     */
    private function filtrarPorComponente(QueryInterface $consulta): void
    {
        $componente = (string) $this->getState('filter.componente');

        if (!preg_match('/^[a-z][a-z0-9_]*$/', $componente)) {
            return;
        }

        $db      = $this->getDatabase();
        $prefixo = $db->escape($componente, true) . '.%';
        $consulta->where($db->quoteName('a.contexto') . ' LIKE :componente')->bind(':componente', $prefixo);
    }
}
