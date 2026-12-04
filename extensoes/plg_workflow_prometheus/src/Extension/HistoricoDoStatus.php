<?php

namespace Prometheus\Plugin\Workflow\Prometheus\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Auditoria\HistoricoNaoGravado;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;
use Prometheus\Biblioteca\Joomla\Fluxo\TransicaoComHistorico;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Grava cada transição feita no histórico de status (RN-73) pelo serviço do com_prometheus_auditoria, nunca pela
 * tabela dele. Roda dentro da transação da TransicaoComHistorico: se não gravar, lança HistoricoNaoGravado e a
 * mudança de estágio é desfeita.
 */
final class HistoricoDoStatus
{
    private const AUDITORIA = 'com_prometheus_auditoria';

    public function __construct(private readonly CMSApplicationInterface $app)
    {
    }

    /**
     * @param   string                $contexto   Contexto dos registros.
     * @param   object                $transicao  A transição do evento (id, to_stage_id).
     * @param   list<int>             $pks        Registros que mudaram.
     * @param   array<int, int|null>  $antes      Id => estágio antes, lido na conferência.
     *
     * @throws  HistoricoNaoGravado
     */
    public function registrar(string $contexto, object $transicao, array $pks, array $antes): void
    {
        $usuario = (int) $this->app->getIdentity()?->id;

        try {
            $auditoria = $this->app->bootComponent(self::AUDITORIA);

            if (!$auditoria instanceof AuditoriaService) {
                throw new \RuntimeException('serviço indisponível');
            }

            foreach ($pks as $id) {
                $auditoria->registrarMudancaDeStatus(
                    (new MudancaDeStatus($contexto, $id, (int) $transicao->id, $usuario))
                        ->entre($antes[$id] ?? null, (int) $transicao->to_stage_id)
                );
            }
        } catch (\Throwable $erro) {
            LogDaRegra::registrar(self::AUDITORIA . ': histórico de ' . $contexto, $erro);
            $this->app->enqueueMessage(Text::_('PLG_WORKFLOW_PROMETHEUS_ERRO_HISTORICO'), 'error');
            TransicaoComHistorico::avisarRecusa();

            throw new HistoricoNaoGravado($erro->getMessage(), 0, $erro);
        }
    }
}
