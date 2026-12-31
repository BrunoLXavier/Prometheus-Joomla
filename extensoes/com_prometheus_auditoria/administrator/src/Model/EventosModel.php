<?php

namespace Prometheus\Component\Auditoria\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\AcaoExibida;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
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
     * Ações que ficam só na trilha, fora da aba Histórico da ficha: o recálculo que não muda a temperatura
     * (decisão 4B), também o gravado antes do 1.3.3 (pela ação exibida, decisão 6C).
     */
    public const FORA_DO_HISTORICO = [AcaoAuditada::RECALCULO_DA_TEMPERATURA];

    /** Colunas por que a lista se ordena; a primeira é a ordem padrão. O desempate é sempre o mais novo. */
    private const ORDENAVEIS = ['a.criado', 'quem', 'a.acao', 'a.contexto'];

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = self::ORDENAVEIS;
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
        $filtros = ['search', 'de', 'ate', 'usuario_id', 'acao', 'componente', 'contexto', 'registro_id', 'historico'];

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
        $ordem   = (string) $this->getState('list.ordering');
        $ordem   = \in_array($ordem, self::ORDENAVEIS, true) ? $ordem : self::ORDENAVEIS[0];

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
            ->order($db->quoteName($ordem) . ' ' . $direcao)
            ->order($db->quoteName('a.criado') . ' DESC')
            ->order($db->quoteName('a.id') . ' DESC');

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

    /**
     * "De" e "até" são dias inteiros no fuso de quem consulta: de 00:00 do primeiro dia até antes de 00:00 do dia
     * seguinte ao último, convertidos para UTC, como a trilha grava.
     */
    private function filtrarPorPeriodo(QueryInterface $consulta): void
    {
        $db = $this->getDatabase();
        $de = $this->inicioDoDia((string) $this->getState('filter.de'), 0);
        $ate = $this->inicioDoDia((string) $this->getState('filter.ate'), 1);

        if ($de !== null) {
            $consulta->where($db->quoteName('a.criado') . ' >= :de')->bind(':de', $de);
        }

        if ($ate !== null) {
            $consulta->where($db->quoteName('a.criado') . ' < :ate')->bind(':ate', $ate);
        }
    }

    /**
     * @return  string|null  00:00 do dia (mais $dias) no fuso de quem consulta, em UTC; null se a data não vale.
     */
    private function inicioDoDia(string $dia, int $dias): ?string
    {
        $fuso = new \DateTimeZone(
            (string) $this->getCurrentUser()->getParam('timezone', Factory::getApplication()->get('offset', 'UTC'))
        );
        $data = DataNaTela::dia($dia, $fuso);

        if ($data === null) {
            return null;
        }

        return $data->modify('+' . $dias . ' days')->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * Pessoa, ação e, na aba Histórico, o registro, sem as ações que ficam só na trilha.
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
            $consulta->where($this->acaoExibida($acao) . ' = :acao')->bind(':acao', $acao);
        }

        if ($contexto !== '') {
            $consulta->where($this->doRegistro($contexto, $registro))
                ->bind(':contexto', $contexto)
                ->bind(':registro', $registro, ParameterType::INTEGER);
        }

        if ($this->getState('filter.historico')) {
            $exibida = '(' . EventosAntigos::acao($db) . ')';
            $consulta->whereNotIn($exibida, self::FORA_DO_HISTORICO, ParameterType::STRING);
        }
    }

    /**
     * A coluna da ação, ou a ação exibida quando o filtro pode achar um evento antigo (decisão 6C): "Alteração" deixa
     * de achar os reclassificados, e as ações novas os acham.
     */
    private function acaoExibida(string $acao): string
    {
        $db = $this->getDatabase();

        return \in_array($acao, [AcaoAuditada::ALTERACAO, ...AcaoExibida::RECLASSIFICAVEIS], true)
            ? '(' . EventosAntigos::acao($db) . ')' : $db->quoteName('a.acao');
    }

    /**
     * Os eventos do registro; no Histórico da prospecção, também a exceção antiga da fila esgotada, que só se gravou
     * na criação da delegação.
     */
    private function doRegistro(string $contexto, int $registro): string
    {
        $db       = $this->getDatabase();
        $proprios = '(' . $db->quoteName('a.contexto') . ' = :contexto AND '
            . $db->quoteName('a.registro_id') . ' = :registro)';

        if (!$this->getState('filter.historico') || $contexto !== AcaoExibida::CONTEXTO_DA_PROSPECCAO) {
            return $proprios;
        }

        return '(' . $proprios . ' OR ' . EventosAntigos::excecaoDaProspeccao($db, $registro) . ')';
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
