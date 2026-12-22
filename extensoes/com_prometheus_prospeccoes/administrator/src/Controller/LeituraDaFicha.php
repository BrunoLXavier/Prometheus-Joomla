<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ficha da prospecção (view=ficha, só leitura) abre para quem tem core.manage, que o despachante confere, e só para o
 * registro que existe (a visão dá 404 ao que não existe). Editar uma seção é outra regra (allowEdit()).
 */
trait LeituraDaFicha
{
    public function abreAFicha(int $id): bool
    {
        return $id > 0 && (bool) $this->app->getIdentity()?->authorise('core.manage', $this->option)
            && $this->getModel()->getTable()->load($id);
    }
}
