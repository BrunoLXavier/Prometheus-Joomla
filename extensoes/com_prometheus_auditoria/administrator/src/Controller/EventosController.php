<?php

namespace Prometheus\Component\Auditoria\Administrator\Controller;

use Joomla\CMS\Factory;
use Prometheus\Component\Auditoria\Administrator\Model\EventosModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Trilha de auditoria: só exportar (CSV), com os filtros que estão na tela, para quem pode consultar a trilha.
 */
class EventosController extends ListaDaAuditoria
{
    protected const string LISTA = 'eventos';

    protected const string TAREFA = 'exportar';

    protected const string ACAO = 'core.manage';

    /**
     * Exportar é um link, com os filtros que a lista guardou na sessão: um envio do formulário deixaria a tarefa no
     * campo oculto, e o filtro seguinte baixaria o arquivo de novo.
     */
    protected const string TOKEN = 'get';

    public function exportar(): void
    {
        $this->conferir();

        /** @var EventosModel $modelo */
        $modelo   = $this->getModel('Eventos', 'Administrator', ['ignore_request' => false]);
        $linhas   = $modelo->paraExportar();
        $arquivo  = 'trilha-de-auditoria-' . Factory::getDate()->format('Ymd-His') . '.csv';

        $this->app->setHeader('Content-Type', 'text/csv; charset=utf-8', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="' . $arquivo . '"', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();

        (new CsvDaTrilha(fopen('php://output', 'wb')))->escrever($linhas);

        $this->app->close();
    }
}
