<?php

namespace Prometheus\Component\Colaboradores\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A busca do campo de relação (task=colaborador.buscar&format=json, com token): os colaboradores ativos pelo nome (com
 * apto=conduzir, só os aptos a conduzir), para quem consulta colaboradores (todos os internos), como no Agente e nas
 * pessoas da prospecção.
 */
trait BuscaDoColaborador
{
    private const LIMITE_DA_BUSCA = 30;

    public function buscar(): void
    {
        $this->checkToken('get');

        if (!$this->app->getIdentity()->authorise('core.manage', $this->option)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $achados = $this->componente()->buscar(
            $this->input->getString('busca', ''),
            self::LIMITE_DA_BUSCA,
            $this->input->getCmd('apto', '') === 'conduzir'
        );

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo json_encode(
            array_map(fn (array $c) => ['value' => $c['id'], 'text' => $c['rotulo']], $achados),
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
        $this->app->close();
    }
}
