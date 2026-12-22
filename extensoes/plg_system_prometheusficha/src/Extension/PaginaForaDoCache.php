<?php

namespace Prometheus\Plugin\System\Ficha\Extension;

use Joomla\CMS\Event\PageCache\IsExcludedEvent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O cache de página do núcleo (plg_system_cache), se ligado, guardaria a página pública dos Contatos (a confirmação do
 * pedido de privacidade, RS-21) com o token do formulário da sessão de quem a abriu primeiro e o código do e-mail, e a
 * serviria ao visitante seguinte. Ela fica fora dele.
 */
trait PaginaForaDoCache
{
    public function foraDoCache(IsExcludedEvent $event): void
    {
        if ($this->getApplication()->getInput()->getCmd('option', '') === 'com_prometheus_contatos') {
            $event->addResult(true);
        }
    }
}
