<?php

namespace Prometheus\Plugin\Workflow\Prometheus\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Grava cada transição feita no histórico de status (RN-73) pelo serviço do com_prometheus_auditoria, nunca pela
 * tabela dele. A transição já aconteceu: se a gravação falhar, a falha vai para o log e quem agiu é avisado.
 */
final class HistoricoDoStatus
{
    private const AUDITORIA = 'com_prometheus_auditoria';

    public function __construct(private readonly CMSApplicationInterface $app)
    {
    }

    /**
     * Cada registro numa transação própria (a do serviço): a falha de um vai para o log com o id dele e não impede
     * a gravação dos outros.
     *
     * @param   string                $contexto   Contexto dos registros.
     * @param   object                $transicao  A transição do evento (id, to_stage_id).
     * @param   list<int>             $pks        Registros que mudaram.
     * @param   array<int, int|null>  $antes      Id => estágio antes, lido na conferência.
     */
    public function registrar(string $contexto, object $transicao, array $pks, array $antes): void
    {
        $usuario = (int) $this->app->getIdentity()?->id;
        $falhou  = false;

        try {
            $auditoria = $this->app->bootComponent(self::AUDITORIA);

            if (!$auditoria instanceof AuditoriaService) {
                throw new \RuntimeException('serviço indisponível');
            }
        } catch (\Throwable $erro) {
            LogDaRegra::registrar(self::AUDITORIA, $erro);
            $this->avisar();

            return;
        }

        foreach ($pks as $id) {
            try {
                $auditoria->registrarMudancaDeStatus(
                    (new MudancaDeStatus($contexto, $id, (int) $transicao->id, $usuario))
                        ->entre($antes[$id] ?? null, (int) $transicao->to_stage_id)
                );
            } catch (\Throwable $erro) {
                LogDaRegra::registrar(self::AUDITORIA . ': histórico de ' . $contexto . ' ' . $id, $erro);
                $falhou = true;
            }
        }

        if ($falhou) {
            $this->avisar();
        }
    }

    private function avisar(): void
    {
        $this->app->enqueueMessage(Text::_('PLG_WORKFLOW_PROMETHEUS_ERRO_HISTORICO'), 'warning');
    }
}
