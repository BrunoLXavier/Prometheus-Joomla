<?php

namespace Prometheus\Component\Regras\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeEncerramentoDaDispensa;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista das dispensas: só encerrar, com o motivo do diálogo. O despachante já exige core.manage nas Regras ou o grupo
 * de dispensa de algum requisito; cada dispensa marcada só se encerra por quem a concedeu ou pelo Administrador
 * (EncerrarDispensa), e a recusa de uma não perde as outras.
 */
class DispensasController extends ListaDasRegras
{
    protected const string LISTA = 'dispensas';

    protected const TAREFAS = ['encerrardispensa'];

    public function encerrarDispensa(): void
    {
        $this->checkToken();
        Idioma::carregar();
        $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=dispensas', false));

        $motivo = (string) $this->input->post->get('motivo', '', 'raw');
        $ids    = array_values(array_unique(array_filter((array) $this->input->post->get('cid', [], 'int'))));
        $feitas = 0;

        if ($ids === []) {
            $this->app->enqueueMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return;
        }

        foreach ($ids as $id) {
            try {
                $feitas += $this->encerrarUma($id, $motivo) ? 1 : 0;
            } catch (MotivoVazio $e) {
                $this->app->enqueueMessage(MensagemDaRegra::de($e), 'error');

                return;
            }
        }

        if ($feitas > 0) {
            $this->setMessage(Text::plural('COM_PROMETHEUS_REGRAS_N_DISPENSAS_ENCERRADAS', $feitas));
            $this->sairSeSemAcesso();
        }
    }

    /**
     * Quem entrou só por ter dispensa ativa perde a tela ao encerrar a última: a volta vai ao painel, não a um 403.
     */
    private function sairSeSemAcesso(): void
    {
        /** @var RegrasComponent $regras */
        $regras = $this->app->bootComponent($this->option);

        if (!$regras->podeVerAsDispensas()) {
            $this->setRedirect(Route::_('index.php', false), $this->message);
        }
    }

    /**
     * @return  bool  Se encerrou; a recusa ou a falha vira uma mensagem de erro com o número da dispensa.
     *
     * @throws  MotivoVazio  Sem motivo: nenhuma se encerra.
     */
    private function encerrarUma(int $id, string $motivo): bool
    {
        /** @var RegrasComponent $regras */
        $regras = $this->app->bootComponent($this->option);
        $pedido = new PedidoDeEncerramentoDaDispensa($id, (int) $this->app->getIdentity()->id, $motivo);

        try {
            $regras->encerrarDispensa()->executar($pedido);

            return true;
        } catch (MotivoVazio $e) {
            throw $e;
        } catch (\DomainException $e) {
            $mensagem = MensagemDaRegra::de($e);
        } catch (\Exception $e) {
            // Falha técnica (banco, auditoria): a transação do caso de uso já desfez esta dispensa.
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add($e::class . ': ' . $e->getMessage(), Log::ERROR, 'prometheus');
            $mensagem = Text::_('COM_PROMETHEUS_REGRAS_ERRO_DISPENSA_INESPERADO');
        }

        $this->app->enqueueMessage(Text::sprintf('COM_PROMETHEUS_REGRAS_ERRO_NA_DISPENSA', $id, $mensagem), 'error');

        return false;
    }
}
