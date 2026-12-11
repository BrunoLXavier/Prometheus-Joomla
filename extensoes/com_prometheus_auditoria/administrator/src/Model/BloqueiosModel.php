<?php

namespace Prometheus\Component\Auditoria\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Bloqueios ativos (RF-BAS-005, 006): os registros dos componentes do Prometheus abertos para edição agora, pelo
 * check-out nativo das tabelas que cada componente publica (RegistrosComBloqueio), com o último sinal de vida quando a
 * tabela de sinais do plg_system_prometheusbloqueio existe (tarefa 1.8) e o prazo do parâmetro bloqueio.expira_minutos.
 */
class BloqueiosModel extends ModeloDeLista
{
    protected const string OPCAO = AuditoriaComponent::OPCAO;

    /** Campos por que a lista se ordena (em memória: os bloqueios vêm de várias tabelas); o primeiro é o padrão. */
    private const ORDENAVEIS = ['desde', 'nome', 'quem', 'ultimo_sinal'];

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
     * @param   AuditoriaComponent  $auditoria  Serviço que diz as tabelas com check-out.
     *
     * @return  list<\stdClass>  contexto, id, nome, chave ("contexto:id"), quem, usuario_id, desde, ultimo_sinal
     *                           (UTC; desde nulo se o check-out não tem hora), dos mais antigos para os mais novos.
     */
    public function itens(AuditoriaComponent $auditoria): array
    {
        $itens = [];

        foreach ($auditoria->tabelasBloqueaveis() as $contexto => $tabela) {
            foreach ($this->daTabela($tabela) as $linha) {
                $linha->contexto     = $contexto;
                $linha->chave        = $contexto . ':' . $linha->id;
                $linha->nome         = Rotulos::registro($contexto, (int) $linha->id)
                    . ($linha->codigo !== null ? ' (' . $linha->codigo . ')' : '');
                $linha->ultimo_sinal = $this->ultimoSinal($contexto, (int) $linha->id, (int) $linha->usuario_id);
                $itens[]             = $linha;
            }
        }

        // Na ordem por desde, sem a hora do check-out (desde nulo) vem primeiro: o caso mais antigo que se pode supor.
        $campo = (string) $this->getState('list.ordering');
        $campo = \in_array($campo, self::ORDENAVEIS, true) ? $campo : self::ORDENAVEIS[0];
        $sinal = strtoupper((string) $this->getState('list.direction')) === 'DESC' ? -1 : 1;
        usort($itens, static fn (\stdClass $a, \stdClass $b): int => $sinal
            * (strnatcasecmp((string) $a->{$campo}, (string) $b->{$campo})
                ?: strcmp((string) $a->desde, (string) $b->desde)));

        return $itens;
    }

    /**
     * Minutos sem sinal de vida até o bloqueio se encerrar (parâmetro bloqueio.expira_minutos, RF-BAS-005); null se as
     * Regras não respondem, e a tela fica sem o aviso de expiração.
     */
    public function expiraMinutos(): ?int
    {
        try {
            $regras = Factory::getApplication()->bootComponent('com_prometheus_regras');

            return $regras instanceof RegrasService ? (int) $regras->valor('bloqueio.expira_minutos') : null;
        } catch (\Throwable $erro) {
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add('bloqueio.expira_minutos: ' . $erro->getMessage(), Log::ERROR, 'prometheus');

            return null;
        }
    }

    /**
     * @return  list<\stdClass>
     */
    private function daTabela(string $tabela): array
    {
        $db     = $this->getDatabase();
        $codigo = \array_key_exists('codigo', $db->getTableColumns($tabela)) ? 'a.codigo' : 'NULL';

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(
                    ['a.id', 'a.checked_out', 'a.checked_out_time'],
                    ['id', 'usuario_id', 'desde']
                ))
                ->select($codigo . ' AS ' . $db->quoteName('codigo'))
                ->select($db->quoteName('u.name', 'quem'))
                ->from($db->quoteName($tabela, 'a'))
                ->join(
                    'LEFT',
                    $db->quoteName('#__users', 'u'),
                    $db->quoteName('u.id') . ' = ' . $db->quoteName('a.checked_out')
                )
                ->where($db->quoteName('a.checked_out') . ' > 0')
        )->loadObjectList();
    }

    private function ultimoSinal(string $contexto, int $id, int $usuario): ?string
    {
        $db = $this->getDatabase();

        if (!\in_array($db->replacePrefix(BloqueioJoomla::TABELA_DE_SINAIS), $db->getTableList(), true)) {
            return null;
        }

        $sinal = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('ultimo_sinal'))
                ->from($db->quoteName(BloqueioJoomla::TABELA_DE_SINAIS))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :id')
                ->where($db->quoteName('usuario_id') . ' = :usuario')
                ->bind(':contexto', $contexto)
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
        )->loadResult();

        return $sinal !== null ? (string) $sinal : null;
    }
}
