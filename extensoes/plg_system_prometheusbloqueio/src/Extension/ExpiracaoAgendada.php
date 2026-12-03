<?php

namespace Prometheus\Plugin\System\Bloqueio\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\ExpiracaoDoBloqueio;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A tarefa agendada (RF-BAS-005): encerra, com auditoria, toda posse sem sinal de vida além de bloqueio.expira_minutos
 * nas tabelas com bloqueio dos componentes do Prometheus ligados (pelo serviço público do com_prometheus_auditoria) e
 * apaga os sinais de vida que não são mais de uma posse (dado técnico).
 */
final class ExpiracaoAgendada
{
    public const ROTINA = 'prometheus.bloqueio.expirar';

    public function __construct(
        private readonly CMSApplicationInterface $app,
        private readonly DatabaseInterface $db
    ) {
    }

    /**
     * @return  int  Quantas posses encerrou.
     */
    public function executar(): int
    {
        $auditoria  = $this->app->bootComponent('com_prometheus_auditoria');
        $tabelas    = $auditoria instanceof AuditoriaService ? $auditoria->tabelasBloqueaveis() : [];
        $expiracao  = new ExpiracaoDoBloqueio($this->db, $tabelas);
        $encerrados = 0;

        foreach ($tabelas as $contexto => $tabela) {
            foreach ($this->abertos($tabela) as $id) {
                $encerrados += (int) $expiracao->encerrarSeVencido($contexto, $id);
            }

            $this->apagarSinaisSemPosse($contexto, $tabela);
        }

        return $encerrados;
    }

    /**
     * @return  list<int>  Registros com check-out.
     */
    private function abertos(string $tabela): array
    {
        $db = $this->db;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName($tabela))
                ->where($db->quoteName('checked_out') . ' > 0')
        )->loadColumn());
    }

    private function apagarSinaisSemPosse(string $contexto, string $tabela): void
    {
        $db    = $this->db;
        $posse = $db->createQuery()
            ->select('1')
            ->from($db->quoteName($tabela, 't'))
            ->where($db->quoteName('t.id') . ' = ' . $db->quoteName(BloqueioJoomla::TABELA_DE_SINAIS . '.registro_id'))
            ->where($db->quoteName('t.checked_out') . ' = '
                . $db->quoteName(BloqueioJoomla::TABELA_DE_SINAIS . '.usuario_id'));

        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName(BloqueioJoomla::TABELA_DE_SINAIS))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where('NOT EXISTS (' . $posse . ')')
                ->bind(':contexto', $contexto, ParameterType::STRING)
        )->execute();
    }
}
