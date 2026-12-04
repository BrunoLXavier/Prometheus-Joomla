<?php

namespace Prometheus\Plugin\User\Grupos\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Grava na trilha o que o plugin audita. A gravação no núcleo já aconteceu quando a auditoria é chamada: se ela não
 * responde, a falha vai para o log e quem gravou é avisado.
 */
final class TrilhaDosGrupos
{
    private const AUDITORIA = 'com_prometheus_auditoria';

    public function __construct(private readonly CMSApplicationInterface $app)
    {
    }

    /**
     * @param   string  $contexto  O contexto e o registro, só para o log.
     */
    public function registrar(EventoDeAuditoria $evento, string $contexto): void
    {
        try {
            $auditoria = $this->app->bootComponent(self::AUDITORIA);

            if (!$auditoria instanceof AuditoriaService) {
                throw new \RuntimeException(self::AUDITORIA);
            }

            $auditoria->registrarMudanca($evento);
        } catch (\Throwable $erro) {
            $this->falhou($contexto, $erro);
        }
    }

    public function quemGrava(): int
    {
        return (int) $this->app->getIdentity()?->id;
    }

    private function falhou(string $contexto, \Throwable $erro): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add(
            'auditoria: ' . $contexto . ': ' . $erro::class . ': ' . $erro->getMessage(),
            Log::ERROR,
            'prometheus'
        );

        if ($this->app instanceof CMSWebApplicationInterface) {
            $this->app->enqueueMessage(Text::_('PLG_USER_PROMETHEUSGRUPOS_ERRO_AUDITORIA'), 'warning');
        }
    }
}
