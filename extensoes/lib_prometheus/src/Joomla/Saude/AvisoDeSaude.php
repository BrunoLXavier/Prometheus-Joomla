<?php

namespace Prometheus\Biblioteca\Joomla\Saude;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Aviso de saúde no painel da administração (RF-TEM-003): a regra das transições depende de dois plugins que o
 * Administrador pode desligar pela tela de Plugins, onde a marca "protegido" não vale. Cada plugin de sistema do
 * Prometheus o chama, para que o aviso saia também quando a própria ponte está desligada; sai uma vez por requisição.
 */
final class AvisoDeSaude
{
    /**
     * Grupo, elemento e a chave do aviso de cada plugin de que a regra depende.
     */
    private const PLUGINS = [
        ['system', 'prometheusficha', 'LIB_PROMETHEUS_SAUDE_FICHA_DESLIGADA'],
        ['workflow', 'prometheus', 'LIB_PROMETHEUS_SAUDE_WORKFLOW_DESLIGADO'],
    ];

    private static bool $conferido = false;

    public function __construct(
        private readonly CMSApplicationInterface $app,
        private readonly DatabaseInterface $db
    ) {
    }

    /**
     * No painel (com_cpanel), para quem pode ligar plugins: um aviso por plugin desligado ou ausente. Uma falha ao
     * conferir vai para o log e não derruba o painel (roda dentro de plugin de sistema).
     */
    public function mostrar(): void
    {
        if (self::$conferido || !$this->noPainel()) {
            return;
        }

        self::$conferido = true;

        try {
            $this->avisarDesligados($this->ligados());
        } catch (\Throwable $erro) {
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add('aviso de saúde: ' . $erro::class . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');
        }
    }

    /**
     * @param   list<string>  $ligados  "grupo/elemento" dos plugins ligados.
     */
    private function avisarDesligados(array $ligados): void
    {
        foreach (self::PLUGINS as [$grupo, $elemento, $chave]) {
            if (!\in_array($grupo . '/' . $elemento, $ligados, true)) {
                Idioma::carregar();
                $this->app->enqueueMessage(Text::_($chave), CMSApplicationInterface::MSG_WARNING);
            }
        }
    }

    /**
     * Sem option na URL, a administração abre o painel, mas só o põe na entrada ao despachar, depois do onAfterRoute.
     */
    private function noPainel(): bool
    {
        $app = $this->app;

        return $app instanceof CMSWebApplicationInterface
            && $app->isClient('administrator')
            && \in_array($app->getInput()->getCmd('option', ''), ['', 'com_cpanel'], true)
            && (bool) $app->getIdentity()?->authorise('core.manage', 'com_plugins');
    }

    /**
     * @return  list<string>  "grupo/elemento" dos plugins da lista que estão ligados.
     */
    private function ligados(): array
    {
        $db       = $this->db;
        $tipo     = 'plugin';
        $ligado   = 1;
        $consulta = $db->createQuery()
            ->select($db->quoteName(['folder', 'element']))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = :tipo')
            ->where($db->quoteName('enabled') . ' = :ligado')
            ->whereIn($db->quoteName('element'), array_column(self::PLUGINS, 1), ParameterType::STRING)
            ->bind(':tipo', $tipo)
            ->bind(':ligado', $ligado, ParameterType::INTEGER);

        return array_map(
            fn (object $linha) => $linha->folder . '/' . $linha->element,
            $db->setQuery($consulta)->loadObjectList()
        );
    }
}
