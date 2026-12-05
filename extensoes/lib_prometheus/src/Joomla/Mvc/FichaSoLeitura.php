<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\User\User;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ficha do registro que só se consulta (o inativo dos Cadastros, decisão 1B, manual 7.4, e qualquer registro para
 * quem só consulta): campos travados e a barra com "Mais ações" (as tarefas com motivo que quem vê pode, como o
 * Reativar e o Excluir definitivamente) e Fechar. O controlador a abre sem o bloqueio de edição
 * (ControladorDeFicha::abreSoParaLeitura()) e continua recusando toda gravação.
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
     * Tarefas da lista que a ficha do inativo oferece em "Mais ações" (manual 7.4), com o rótulo.
     */
    private const DO_INATIVO = [
        'reativar'               => 'LIB_PROMETHEUS_REATIVAR',
        'excluirDefinitivamente' => 'LIB_PROMETHEUS_EXCLUIR_DEFINITIVAMENTE',
    ];

    /**
     * O Reativar e o Excluir definitivamente de "Mais ações", cada um só para quem pode (PermissaoComMotivo, a mesma
     * conferência do controlador da lista): as tarefas da lista, com o diálogo do motivo (DialogoDeMotivo) e o cid[]
     * da ficha.
     *
     * @param   string                 $lista    Controlador da lista (a tarefa vai como <lista>.<tarefa>).
     * @param   User|null              $usuario  Quem vê a ficha.
     * @param   string                 $opcao    Componente onde a ação é conferida.
     * @param   array<string, string>  $acoes    Tarefa => ação da ACL, as do controlador da lista.
     *
     * @return  array<string, array{0: string, 1: string}>
     */
    public static function doInativo(
        string $lista,
        ?User $usuario,
        string $opcao,
        array $acoes = PermissaoComMotivo::ACOES
    ): array {
        $botoes = [];

        foreach (self::DO_INATIVO as $tarefa => $rotulo) {
            if (PermissaoComMotivo::pode($tarefa, $usuario, $opcao, $acoes)) {
                $botoes[$tarefa] = [$rotulo, $lista . '.' . $tarefa];
            }
        }

        return $botoes;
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
