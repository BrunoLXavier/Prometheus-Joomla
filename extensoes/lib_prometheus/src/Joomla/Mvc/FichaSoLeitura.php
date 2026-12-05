<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Toolbar\Toolbar;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ficha do registro que só se consulta (o inativo dos Cadastros, decisão 1B, manual 7.4): campos travados e a barra
 * com "Mais ações" (as tarefas com motivo que quem vê pode, como o Reativar) e Fechar. O controlador a abre sem o
 * bloqueio de edição (ControladorDeFicha::abreSoParaLeitura()) e continua recusando toda gravação.
 */
final class FichaSoLeitura
{
    /**
     * Todo campo só para leitura, como a ficha que outra pessoa edita (plg_system_prometheusbloqueio): direto no XML
     * do formulário, que a Form lê ao montar cada campo, também dentro de grupo e de subformulário.
     */
    public static function travar(Form $formulario): void
    {
        foreach ($formulario->getXml()->xpath('//field') ?: [] as $campo) {
            $campo['readonly'] = 'true';
        }
    }

    /**
     * O Reativar de "Mais ações": a tarefa da lista, com o diálogo do motivo (DialogoDeMotivo) e o cid[] da ficha.
     *
     * @param   string  $lista  Controlador da lista (a tarefa vai como <lista>.reativar).
     *
     * @return  array{reativar: array{0: string, 1: string}}
     */
    public static function reativar(string $lista): array
    {
        return ['reativar' => ['LIB_PROMETHEUS_REATIVAR', $lista . '.reativar']];
    }

    /**
     * Esvazia a barra e põe "Mais ações", só se houver alguma tarefa, e Fechar.
     *
     * @param   Toolbar                                    $barra   Barra da ficha.
     * @param   array<string, array{0: string, 1: string}>  $acoes   Nome do botão => rótulo e tarefa completa
     *                                                               (<controlador>.<tarefa>), já conferidas.
     * @param   string                                     $fechar  Tarefa do Fechar (<ficha>.cancel).
     */
    public static function barra(Toolbar $barra, array $acoes, string $fechar): void
    {
        Idioma::carregar();
        $barra->setItems([]);

        if ($acoes !== []) {
            $mais = $barra->dropdownButton('mais-acoes', 'LIB_PROMETHEUS_MAIS_ACOES');
            $mais->toggleSplit(false)->icon('icon-ellipsis-h')->buttonClass('btn btn-action');
            $filha = $mais->getChildToolbar();

            foreach ($acoes as $nome => [$rotulo, $tarefa]) {
                $filha->standardButton($nome, $rotulo, $tarefa);
            }
        }

        $barra->cancel($fechar, 'JTOOLBAR_CLOSE');
    }
}
