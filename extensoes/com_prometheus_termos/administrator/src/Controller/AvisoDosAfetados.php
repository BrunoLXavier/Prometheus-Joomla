<?php

namespace Prometheus\Component\Termos\Administrator\Controller;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O aviso, depois de gravar ou reativar um termo, dos outros termos ativos que já usam um sinônimo dele (PEN-189): com
 * o link para cada um; a gravação não é recusada.
 */
final class AvisoDosAfetados
{
    /**
     * @param   array<int, string>  $afetados  Id => termo em pt-BR.
     */
    public static function enfileirar(CMSApplicationInterface $app, array $afetados): void
    {
        if ($afetados === []) {
            return;
        }

        $links = [];

        foreach ($afetados as $id => $termo) {
            $url     = Route::_('index.php?option=com_prometheus_termos&task=termo.edit&id=' . (int) $id);
            $links[] = '<a href="' . $url . '">' . htmlspecialchars($termo, ENT_QUOTES, 'UTF-8') . '</a>';
        }

        $app->enqueueMessage(Text::sprintf('COM_PROMETHEUS_TERMOS_AVISO_AFETADOS', implode(', ', $links)), 'warning');
    }
}
