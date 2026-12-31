<?php

namespace Prometheus\Component\Contatos\Site\View\Confirmar;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A página pública que confirma o pedido de privacidade (RS-21): o e-mail e o código, que o link do e-mail já traz; o
 * aviso de pedido confirmado; ou, no limite de tentativas, o dia e a hora em que o botão volta. O estado vem do
 * controlador pelo estado do usuário e vale uma vez.
 */
class HtmlView extends BaseHtmlView
{
    public const NORMAL     = 'normal';
    public const CONFIRMADO = 'confirmado';
    public const NO_LIMITE  = 'no_limite';

    protected Form $form;

    protected string $situacao = self::NORMAL;

    /** O dia e a hora (no fuso do site) em que a próxima tentativa cabe no limite. */
    protected string $volta = '';

    public function display($tpl = null): void
    {
        $app    = Factory::getApplication();
        $estado = ContatosComponent::ESTADO_DA_CONFIRMACAO;

        if (!$app instanceof CMSWebApplicationInterface) {
            throw new \RuntimeException(ContatosComponent::OPCAO);
        }

        $confirmado = $app->getUserState($estado . '.confirmado') === true;
        $digitado   = $app->getUserState($estado . '.digitado');
        $liberaEm   = (string) $app->getUserState($estado . '.libera_em');
        $app->setUserState($estado . '.confirmado', null);
        $app->setUserState($estado . '.digitado', null);

        if ($liberaEm !== '' && $liberaEm > Factory::getDate()->toSql()) {
            $this->situacao = self::NO_LIMITE;
            $this->volta    = DataNaTela::comHora($liberaEm);
        } else {
            $app->setUserState($estado . '.libera_em', null);
        }

        $this->situacao = $confirmado ? self::CONFIRMADO : $this->situacao;
        $this->form     = $this->formulario(\is_array($digitado) ? $digitado : []);

        $documento = $this->getDocument();
        $documento->setTitle(Text::_('COM_PROMETHEUS_CONTATOS_CONFIRMAR_TITULO'));
        $documento->setMetaData('robots', 'noindex, nofollow');

        parent::display($tpl);
    }

    /**
     * O código vem sempre da URL (o link do e-mail, ou a volta da recusa); da sessão, só o e-mail digitado.
     *
     * @param   array<mixed>  $digitado  O e-mail da tentativa recusada.
     */
    private function formulario(array $digitado): Form
    {
        $form = Factory::getContainer()->get(FormFactoryInterface::class)
            ->createForm(ContatosComponent::OPCAO . '.confirmar', ['control' => 'jform']);
        $form->loadFile(JPATH_SITE . '/components/' . ContatosComponent::OPCAO . '/forms/confirmar.xml');

        $form->bind([
            'email'  => \is_string($digitado['email'] ?? null) ? $digitado['email'] : '',
            'codigo' => substr(Factory::getApplication()->getInput()->get->getAlnum('codigo', ''), 0, 64),
        ]);

        return $form;
    }
}
