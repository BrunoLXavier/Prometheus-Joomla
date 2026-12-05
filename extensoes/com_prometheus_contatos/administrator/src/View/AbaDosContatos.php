<?php

namespace Prometheus\Component\Contatos\Administrator\View;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A aba Contatos da ficha da empresa (RD-04, RF-ORG-005; mockup "Ficha: contatos"): os contatos ligados, com o cargo
 * nela, e, na empresa ativa, "Novo contato" e "Vincular contato existente" para quem cria ou edita contatos. Os links
 * saem pela tarefa empresa.sair, que devolve a ficha da empresa antes de abrir a do contato.
 */
final class AbaDosContatos
{
    /** Antes do Histórico (90), depois das abas próprias da empresa. */
    private const ORDEM = 50;

    /**
     * @param   int                                                                               $empresaId  A empresa.
     * @param   list<array{id: int, nome: string, cargo: string, email: string, situacao: string}>  $contatos   Os
     *                                                                                                        ligados.
     */
    public static function aba(int $empresaId, array $contatos): AbaDaFicha
    {
        $app      = Factory::getApplication();
        $usuario  = $app->getIdentity();
        $empresas = $app->bootComponent('com_prometheus_empresas');
        $ativa    = $empresas instanceof EmpresasService && $empresas->ativa($empresaId);
        $vincula  = $ativa && (bool) $usuario?->authorise('core.edit', ContatosComponent::OPCAO);

        $html = LayoutHelper::render(
            'aba-da-empresa',
            [
                'contatos' => $contatos,
                'abrir'    => fn (int $id) => self::saida(
                    $empresaId,
                    'index.php?option=' . ContatosComponent::OPCAO . '&task=contato.edit&id=' . $id
                ),
                'novo'     => $ativa && (bool) $usuario?->authorise('core.create', ContatosComponent::OPCAO)
                    ? self::saida(
                        $empresaId,
                        'index.php?option=' . ContatosComponent::OPCAO . '&task=contato.add&empresa_id=' . $empresaId
                    )
                    : '',
                'vincular' => $vincula ? self::vincular($empresaId) : null,
                // Quem consulta contatos abre a ficha (só leitura para quem não edita).
                'consulta' => (bool) $usuario?->authorise('core.manage', ContatosComponent::OPCAO),
            ],
            JPATH_ADMINISTRATOR . '/components/' . ContatosComponent::OPCAO . '/layouts'
        );

        return new AbaDaFicha(
            'contatos',
            Text::sprintf('COM_PROMETHEUS_CONTATOS_ABA_DA_EMPRESA', self::ativos($contatos)),
            self::ORDEM,
            $html
        );
    }

    /**
     * O link que devolve a ficha da empresa e abre a do contato (EmpresaController::sair, com o token na URL).
     */
    private static function saida(int $empresaId, string $destino): string
    {
        return Route::_(
            'index.php?option=com_prometheus_empresas&task=empresa.sair&id=' . $empresaId
                . '&destino=' . rawurlencode($destino) . '&' . Session::getFormToken() . '=1',
            false
        );
    }

    /**
     * @return  array{form: \Joomla\CMS\Form\Form, acao: string}  Os campos de "Vincular contato existente" e para onde
     *          o formulário da ficha da empresa vai quando se vincula; carrega o script do botão.
     */
    private static function vincular(int $empresaId): array
    {
        $app = Factory::getApplication();

        if ($app instanceof CMSWebApplicationInterface) {
            $ativos = $app->getDocument()->getWebAssetManager();
            $ativos->getRegistry()->addExtensionRegistryFile(ContatosComponent::OPCAO);
            $ativos->useScript('com_prometheus_contatos.vincular');
            Text::script('COM_PROMETHEUS_CONTATOS_SALVE_A_EMPRESA');
        }

        $form = Factory::getContainer()->get(FormFactoryInterface::class)
            ->createForm(ContatosComponent::OPCAO . '.vincular', ['control' => 'vincular']);
        $form->loadFile(JPATH_ADMINISTRATOR . '/components/' . ContatosComponent::OPCAO . '/forms/vincular.xml');

        return [
            'form' => $form,
            'acao' => Route::_('index.php?option=' . ContatosComponent::OPCAO . '&empresa_id=' . $empresaId, false),
        ];
    }

    /**
     * A contagem do título considera só os ativos (manual 7.4); a lista da aba mostra todos.
     *
     * @param   list<array{situacao: string}>  $contatos  Os contatos ligados.
     */
    private static function ativos(array $contatos): int
    {
        return \count(array_filter($contatos, fn (array $contato) => $contato['situacao'] === 'ativo'));
    }
}
