<?php

namespace Prometheus\Component\Configuracao\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Configuracao\Administrator\Model\ValorModel;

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
     * Renumera os valores ativos do domínio: primeiro os enviados, na ordem em que vieram; depois os outros, na ordem
     * relativa. O draggable.js do núcleo não envia a última linha (laço até rows.length - 1), e ela fica no fim. Cada
     * ordem nova é uma alteração do valor: com o bloqueio de quem reordena (registro aberto por outra pessoa fica como
     * está) e pelo modelo da ficha, que dispara os eventos da auditoria. Valor inativo não se reordena. Responde "1"
     * se todos gravaram; senão, as mensagens de erro.
     *
     * @return  void
     */
    public function saveOrderAjax()
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.edit', $this->option)) {
            $this->negar();
        }

        $recebidos = array_values(array_filter((array) $this->input->post->get('cid', [], 'int')));
        /** @var ValorModel $modelo */
        $modelo    = $this->getModel();
        $tabela    = $modelo->getTable();
        $dominio   = $recebidos !== [] && $tabela->load($recebidos[0]) ? (int) $tabela->dominio_id : 0;
        $erros     = [];

        foreach (self::novaOrdem($modelo->idsAtivosNaOrdem($dominio), $recebidos) as $posicao => $id) {
            $this->gravarOrdem($modelo, $id, $posicao + 1, $erros);
        }

        echo $erros === [] ? '1' : implode("\n", $erros);

        $this->app->close();
    }

    /**
     * @param   list<int>  $ativos     Os ativos do domínio, na ordem gravada.
     * @param   list<int>  $recebidos  Os ids enviados, na ordem nova.
     *
     * @return  list<int>
     */
    private static function novaOrdem(array $ativos, array $recebidos): array
    {
        $primeiros = array_values(array_unique(array_intersect($recebidos, $ativos)));

        return array_merge($primeiros, array_values(array_diff($ativos, $primeiros)));
    }

    /**
     * @param   list<string>  $erros  Recebe a mensagem se não gravou.
     */
    private function gravarOrdem(ValorModel $modelo, int $id, int $ordem, array &$erros): void
    {
        $tabela  = $modelo->getTable();
        $usuario = (int) $this->app->getIdentity()->id;

        if ($tabela->load($id) && (int) $tabela->ordem === $ordem) {
            return;
        }

        $this->comPosse($id, $usuario, function () use ($modelo, $tabela, $id, $ordem, $usuario, &$erros): void {
            $gravou = $tabela->load($id) && (int) $tabela->checked_out === $usuario
                && $modelo->save(['id' => $id, 'ordem' => $ordem]);

            if (!$gravou) {
                $erros[] = Text::sprintf('COM_PROMETHEUS_CONFIGURACAO_ERRO_ORDEM', $id);
            }
        });
    }
}
