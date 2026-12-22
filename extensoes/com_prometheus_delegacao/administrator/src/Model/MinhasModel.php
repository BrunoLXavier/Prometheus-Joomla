<?php

namespace Prometheus\Component\Delegacao\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Minhas delegações (RF-DEL-008): o que outros delegaram a quem vê, aguardando resposta, e o que ele já respondeu;
 * para quem delega, as pendentes, que pode cancelar. Montada em memória: a prospecção e a empresa vêm dos serviços
 * dos outros componentes; a busca, os filtros e a página se aplicam depois.
 */
class MinhasModel extends ModeloDeLista
{
    protected const string OPCAO = DelegacaoComponent::OPCAO;

    /** Toda coluna da lista ordena (RI-06); a primeira é o padrão. */
    public const ORDENAVEIS = ['desde', 'prospeccao', 'tipo', 'pessoa', 'situacao'];

    public const ABAS = ['aguardando', 'respondidas', 'delegadas'];

    private const TABELA     = '#__prometheus_delegacao_delegacao';
    private const RESPOSTAS  = '#__prometheus_delegacao_resposta';
    private const RESPONDIDAS = ['aceita', 'recusada', 'cancelada'];

    private int $total = 0;

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = [...self::ORDENAVEIS, 'tipo', 'delegou', 'desde'];
    }

    /**
     * @param   string|null  $ordering   Coluna.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        $aba = Factory::getApplication()->getInput()->getCmd('aba', 'aguardando');
        $this->setState('aba', \in_array($aba, self::ABAS, true) ? $aba : 'aguardando');

        parent::populateState($ordering ?? self::ORDENAVEIS[0], $direction ?? 'DESC');
    }

    /**
     * @return  list<\stdClass>  id, prospeccao_id, prospeccao, empresa, tipo, pessoa (quem delegou; na aba das
     *                           delegadas, o designado), desde, situacao e respondida_em: a página pedida, filtrada e
     *                           na ordem pedida.
     */
    public function itens(int $usuarioId): array
    {
        $aba   = (string) $this->state->get('aba');
        $itens = [];

        foreach ($this->linhas($aba, $this->colaborador($usuarioId)) as $linha) {
            $this->completar($linha, $aba);

            if ($this->passa($linha)) {
                $itens[] = $linha;
            }
        }

        $campo = (string) $this->state->get('list.ordering');
        $campo = \in_array($campo, self::ORDENAVEIS, true) ? $campo : self::ORDENAVEIS[0];
        $sinal = strtoupper((string) $this->state->get('list.direction')) === 'ASC' ? 1 : -1;
        usort($itens, static fn (\stdClass $a, \stdClass $b): int => $sinal
            * (strnatcasecmp((string) $a->{$campo}, (string) $b->{$campo}) ?: strcmp($a->desde, $b->desde)));
        $this->total = \count($itens);
        $limite      = (int) $this->state->get('list.limit');

        return \array_slice($itens, $this->getStart(), $limite > 0 ? $limite : null);
    }

    /**
     * Quantas a lista filtrada tem, para a paginação: a lista é montada em memória (itens()).
     *
     * @return  int
     */
    public function getTotal()
    {
        return $this->total;
    }

    /**
     * @return  array<int, string>  Conta => nome de quem delegou as linhas da aba, para o filtro "Delegada por".
     */
    public function quemDelegou(int $usuarioId): array
    {
        $contas = [];

        foreach ($this->linhas((string) $this->state->get('aba'), $this->colaborador($usuarioId)) as $linha) {
            $contas[(int) $linha->delegado_por] = (string) $linha->delegou;
        }

        asort($contas, SORT_NATURAL | SORT_FLAG_CASE);

        return $contas;
    }

    private function passa(\stdClass $linha): bool
    {
        $busca   = mb_strtolower(trim((string) $this->state->get('filter.search')));
        $tipo    = (string) $this->state->get('filter.tipo');
        $delegou = (int) $this->state->get('filter.delegou');
        $desde   = (string) $this->state->get('filter.desde');

        return ($busca === '' || str_contains(mb_strtolower($linha->prospeccao . ' ' . $linha->empresa), $busca))
            && ($tipo === '' || $linha->tipo === $tipo)
            && ($delegou === 0 || (int) $linha->delegado_por === $delegou)
            && ($desde === '' || (string) $linha->desde >= $this->inicioDoDia($desde));
    }

    /**
     * O dia escolhido começa à meia-noite no fuso do site; a data gravada está em UTC.
     */
    private function inicioDoDia(string $dia): string
    {
        $data = DataNaTela::dia($dia, new \DateTimeZone(
            (string) Factory::getApplication()->get('offset', 'UTC') ?: 'UTC'
        ));

        return $data === null ? '' : $data->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * @return  array<string, int>  Aba => quantas, sem a busca.
     */
    public function contagens(int $usuarioId): array
    {
        $colaborador = $this->colaborador($usuarioId);

        $contar = fn (string $aba) => \count($this->linhas($aba, $colaborador));

        return array_combine(self::ABAS, array_map($contar, self::ABAS));
    }

    /**
     * @return  list<\stdClass>
     */
    private function linhas(string $aba, int $colaborador): array
    {
        if ($aba !== 'delegadas' && $colaborador === 0) {
            return [];
        }

        $db       = $this->getDatabase();
        $consulta = $this->consulta();

        if ($aba === 'delegadas') {
            $consulta->where($db->quoteName('d.situacao') . " = 'pendente'");
        } else {
            $consulta->where($db->quoteName('d.colaborador_id') . ' = :colaborador')
                ->where($db->quoteName('d.origem') . " = 'delegacao'")
                ->bind(':colaborador', $colaborador, ParameterType::INTEGER);
            $aba === 'aguardando'
                ? $consulta->where($db->quoteName('d.situacao') . " = 'pendente'")
                : $consulta->whereIn($db->quoteName('d.situacao'), self::RESPONDIDAS, ParameterType::STRING);
        }

        return $db->setQuery($consulta)->loadObjectList();
    }

    private function consulta(): QueryInterface
    {
        $db = $this->getDatabase();

        return $db->createQuery()
            ->select($db->quoteName(
                ['d.id', 'd.prospeccao_id', 'd.colaborador_id', 'd.tipo', 'd.situacao', 'd.delegado_em', 'u.name'],
                ['id', 'prospeccao_id', 'colaborador_id', 'tipo', 'situacao', 'desde', 'delegou']
            ))
            ->select($db->quoteName(['d.delegado_por', 'r.respondida_em', 'r.motivo']))
            ->from($db->quoteName(self::TABELA, 'd'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('d.delegado_por')
            )
            ->join(
                'LEFT',
                $db->quoteName(self::RESPOSTAS, 'r'),
                $db->quoteName('r.delegacao_id') . ' = ' . $db->quoteName('d.id')
            );
    }

    private function completar(\stdClass $linha, string $aba): void
    {
        $app         = Factory::getApplication();
        $prospeccoes = $app->bootComponent('com_prometheus_prospeccoes');
        $empresas    = $app->bootComponent('com_prometheus_empresas');
        $prospeccao  = $prospeccoes instanceof ProspeccoesService
            ? $prospeccoes->prospeccao((int) $linha->prospeccao_id) : null;

        $linha->prospeccao = (string) ($prospeccao['identificacao'] ?? '');
        $linha->empresa    = $empresas instanceof EmpresasService && $prospeccao !== null
            ? (string) ($empresas->empresa($prospeccao['empresaId'])['razaoSocial'] ?? '') : '';
        $linha->pessoa     = $aba === 'delegadas'
            ? $this->nome((int) $linha->colaborador_id) : (string) $linha->delegou;
    }

    private function nome(int $colaborador): string
    {
        $servico = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');

        return $servico instanceof ColaboradoresService
            ? (string) ($servico->colaborador($colaborador)['nome'] ?? '') : '';
    }

    private function colaborador(int $usuarioId): int
    {
        $servico = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');

        return $servico instanceof ColaboradoresService && $usuarioId > 0 ? $servico->doUsuario($usuarioId) : 0;
    }
}
