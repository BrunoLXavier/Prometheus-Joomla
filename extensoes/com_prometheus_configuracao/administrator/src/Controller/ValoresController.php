<?php

namespace Prometheus\Component\Configuracao\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas da lista dos valores (ver ListaDoCadastro) e o Reordenar, que arrasta as linhas.
 */
class ValoresController extends ListaDoCadastro
{
    protected const string LISTA = 'valores';

    protected const string CONTEXTO = ConfiguracaoComponent::CONTEXTO_VALOR;

    protected const string FICHA = 'Valor';

    protected const TAREFAS = ['checkin', 'inativar', 'reativar', 'excluirdefinitivamente', 'saveorderajax'];

    /**
     * Grava a ordem nova de cada valor como uma alteração dele: com o bloqueio de quem reordena (registro aberto por
     * outra pessoa fica como está) e pelo modelo da ficha, que dispara os eventos da auditoria. Responde "1" se todos
     * gravaram; senão, as mensagens de erro.
     *
     * @return  void
     */
    public function saveOrderAjax()
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.edit', $this->option)) {
            $this->negar();
        }

        $ids     = (array) $this->input->post->get('cid', [], 'int');
        $ordens  = (array) $this->input->post->get('order', [], 'int');
        $usuario = (int) $this->app->getIdentity()->id;
        /** @var AdminModel $modelo */
        $modelo  = $this->getModel();
        $erros   = [];

        foreach ($ids as $i => $id) {
            $ordem = (int) ($ordens[$i] ?? 0);

            $this->comPosse((int) $id, $usuario, function () use ($modelo, $id, $ordem, $usuario, &$erros): void {
                $tabela = $modelo->getTable();

                if (!$tabela->load($id) || (int) $tabela->checked_out !== $usuario) {
                    $erros[] = Text::sprintf('COM_PROMETHEUS_CONFIGURACAO_ERRO_ORDEM', $id);

                    return;
                }

                if (!$modelo->save(['id' => $id, 'ordem' => $ordem])) {
                    $erros[] = Text::sprintf('COM_PROMETHEUS_CONFIGURACAO_ERRO_ORDEM', $id);
                }
            });
        }

        echo $erros === [] ? '1' : implode("\n", $erros);

        $this->app->close();
    }
}
