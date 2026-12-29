<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Toolbar\Toolbar;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Botões Inativar, Reativar e Excluir definitivamente da lista e o diálogo que pede o motivo antes de enviar a tarefa
 * (RF-BAS-001, 002); o mesmo diálogo serve à tarefa encerrar dos Bloqueios ativos (RF-BAS-006). Cada botão aparece só
 * para quem pode a tarefa (PermissaoComMotivo, a mesma conferência dela).
 */
final class DialogoDeMotivo
{
    /**
     * Tarefa => rótulo, ícone e a situação da lista em que aparece (null: nas duas, como no mockup).
     */
    private const BOTOES = [
        'inativar'               => ['LIB_PROMETHEUS_INATIVAR', 'unpublish', Situacao::Ativo],
        'reativar'               => ['LIB_PROMETHEUS_REATIVAR', 'publish', Situacao::Inativo],
        'excluirDefinitivamente' => ['LIB_PROMETHEUS_EXCLUIR_DEFINITIVAMENTE', 'delete', null],
    ];

    /**
     * Textos que o diálogo monta no navegador.
     */
    private const TEXTOS = [
        'LIB_PROMETHEUS_INATIVAR', 'LIB_PROMETHEUS_INATIVAR_TITULO', 'LIB_PROMETHEUS_INATIVAR_TITULO_VARIOS',
        'LIB_PROMETHEUS_INATIVAR_EXPLICACAO', 'LIB_PROMETHEUS_REATIVAR', 'LIB_PROMETHEUS_REATIVAR_TITULO',
        'LIB_PROMETHEUS_REATIVAR_TITULO_VARIOS', 'LIB_PROMETHEUS_REATIVAR_EXPLICACAO',
        'LIB_PROMETHEUS_EXCLUIR_DEFINITIVAMENTE', 'LIB_PROMETHEUS_EXCLUIR_DEFINITIVAMENTE_TITULO',
        'LIB_PROMETHEUS_EXCLUIR_DEFINITIVAMENTE_TITULO_VARIOS', 'LIB_PROMETHEUS_EXCLUIR_DEFINITIVAMENTE_EXPLICACAO',
        'LIB_PROMETHEUS_ENCERRAR', 'LIB_PROMETHEUS_ENCERRAR_TITULO', 'LIB_PROMETHEUS_ENCERRAR_TITULO_VARIOS',
        'LIB_PROMETHEUS_ENCERRAR_EXPLICACAO', 'LIB_PROMETHEUS_ERRO_MOTIVO_VAZIO',
    ];

    /**
     * A ação é conferida no componente da requisição, o mesmo da lista e do controlador que recebe a tarefa.
     *
     * @param   Toolbar                $barra     Barra da lista.
     * @param   string                 $lista     Controlador da lista (a tarefa vai como <lista>.<tarefa>).
     * @param   Situacao               $situacao  Situação que o filtro da lista mostra: ativos têm Inativar,
     *                                            inativos Reativar.
     * @param   array<string, string>  $acoes     Tarefa => ação da ACL, as mesmas que o controlador da lista confere.
     */
    public static function botoes(
        Toolbar $barra,
        string $lista,
        Situacao $situacao,
        array $acoes = PermissaoComMotivo::ACOES
    ): void {
        Idioma::carregar();

        $app     = Factory::getApplication();
        $usuario = $app->getIdentity();
        $opcao   = $app->getInput()->getCmd('option', '');

        foreach (self::BOTOES as $tarefa => [$rotulo, $icone, $onde]) {
            $naLista = $onde === null || $onde === $situacao;

            if ($naLista && PermissaoComMotivo::pode($tarefa, $usuario, $opcao, $acoes)) {
                $barra->standardButton($tarefa, $rotulo, $lista . '.' . $tarefa)
                    ->icon('icon-' . $icone)
                    ->listCheck(true);
            }
        }
    }

    /**
     * O diálogo, para a tela da lista imprimir dentro do formulário adminForm, ou a ficha logo depois dele (o motivo
     * vai junto com a tarefa pelo atributo form). O script o leva ao body ao carregar a página, para o motivo vazio e
     * obrigatório não barrar a busca e os filtros da lista.
     * A linha da tabela pode levar data-prometheus-nome com o nome do registro, para o título do diálogo.
     *
     * @param   array<string, string>  $tarefas  Tarefa com motivo própria do componente => prefixo das chaves de idioma
     *                                           dela (o rótulo; _TITULO, _TITULO_VARIOS, _EXPLICACAO e, se houver,
     *                                           _ALERTA, que sai em destaque), como o anonimizar dos Contatos.
     * @param   string                 $aviso    Texto já traduzido que o diálogo mostra em toda tarefa da tela (por
     *                                           exemplo, que o motivo não deve conter dado pessoal); vazio, nenhum.
     */
    public static function html(array $tarefas = [], string $aviso = ''): string
    {
        Idioma::carregar();

        $app = Factory::getApplication();

        if (!$app instanceof CMSWebApplicationInterface) {
            return '';
        }

        $documento = $app->getDocument();
        $documento->getWebAssetManager()->getRegistry()->addExtensionRegistryFile('lib_prometheus');
        $documento->getWebAssetManager()->useScript('lib_prometheus.motivo');

        foreach (self::TEXTOS as $chave) {
            Text::script($chave);
        }

        self::tarefasProprias($app, $tarefas);

        $formulario = Factory::getContainer()->get(FormFactoryInterface::class)
            ->createForm('lib_prometheus.motivo', ['control' => '']);
        $formulario->loadFile(JPATH_LIBRARIES . '/prometheus/forms/motivo.xml');

        return LayoutHelper::render(
            'motivo',
            ['form' => $formulario, 'aviso' => $aviso],
            JPATH_LIBRARIES . '/prometheus/layouts'
        );
    }

    /**
     * @param   array<string, string>  $tarefas  Tarefa => prefixo das chaves de idioma.
     */
    private static function tarefasProprias(CMSWebApplicationInterface $app, array $tarefas): void
    {
        if ($tarefas === []) {
            return;
        }

        foreach ($tarefas as $chave) {
            foreach (['', '_TITULO', '_TITULO_VARIOS', '_EXPLICACAO', '_ALERTA'] as $sufixo) {
                if ($app->getLanguage()->hasKey($chave . $sufixo)) {
                    Text::script($chave . $sufixo);
                }
            }
        }

        $app->getDocument()->addScriptOptions('prometheus.motivo', ['tarefas' => $tarefas]);
    }
}
