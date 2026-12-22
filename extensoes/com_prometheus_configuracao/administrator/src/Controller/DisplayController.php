<?php

namespace Prometheus\Component\Configuracao\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: exibe as listas e as fichas. O despachante já exige core.manage; domínios, valores e moedas
 * exigem também core.create (quem mantém o cadastro), porque Coordenação e Financeiro têm core.manage só para as
 * Cotações (prometheus.cotacao_criar, RD-17).
 */
class DisplayController extends BaseController
{
    /**
     * Ver ConfiguracaoComponent::OPCAO.
     *
     * @var string
     */
    protected $option = ConfiguracaoComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'cotacoes';

    /**
     * Ficha => lista, para as visões que só abrem pela tarefa <ficha>.edit (que faz o check-out).
     */
    private const FICHAS = [
        'dominio' => 'dominios', 'valor' => 'valores', 'moeda' => 'moedas', 'cotacao' => 'cotacoes',
    ];

    /**
     * Visões abertas a quem tem só core.manage.
     */
    private const DAS_COTACOES = ['cotacoes', 'cotacao'];

    /**
     * @param   bool                   $cachable   Pode ir para o cache.
     * @param   array<string, string>  $urlparams  Parâmetros seguros da URL.
     *
     * @return  static|false
     */
    public function display($cachable = false, $urlparams = [])
    {
        $view = strtolower((string) $this->input->get('view', $this->default_view));
        $id   = $this->input->getInt('id');
        $this->input->set('view', $view);

        if (!self::abreAVisao($this->app->getIdentity(), $view)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        if (isset(self::FICHAS[$view]) && !$this->checkEditId($this->option . '.edit.' . $view, $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . self::FICHAS[$view], false));

            return false;
        }

        return parent::display($cachable, $urlparams);
    }

    /**
     * A visão das Cotações abre com core.manage (o despachante); as outras exigem também core.create. A ficha
     * (FichaDoCadastro::abreAFicha()) usa a mesma regra.
     */
    public static function abreAVisao(?User $usuario, string $view): bool
    {
        return \in_array($view, self::DAS_COTACOES, true)
            || ($usuario !== null && $usuario->authorise('core.create', ConfiguracaoComponent::OPCAO));
    }
}
