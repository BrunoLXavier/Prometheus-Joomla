<?php

namespace Prometheus\Component\Auditoria\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\PedidoDeEncerramento;
use Prometheus\Component\Auditoria\Administrator\Dominio\BloqueioJaEncerrado;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Bloqueios ativos: só encerrar, com motivo, para quem tem prometheus.encerrar_bloqueio (o Administrador;
 * RF-BAS-006). Cada marcado vai como "contexto:id".
 */
class BloqueiosController extends ListaDaAuditoria
{
    protected const string LISTA = 'bloqueios';

    protected const string TAREFA = 'encerrar';

    protected const string ACAO = 'prometheus.encerrar_bloqueio';

    private const CHAVE = '/^(com_prometheus_[a-z0-9_]+\.[a-z0-9_]+):([1-9][0-9]*)$/';

    public function encerrar(): void
    {
        $this->conferir();
        $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=bloqueios', false));

        /** @var AuditoriaComponent $auditoria */
        $auditoria  = $this->app->bootComponent($this->option);
        $tabelas    = $auditoria->tabelasBloqueaveis();
        $motivo     = (string) $this->input->post->get('motivo', '', 'raw');
        $usuario    = (int) $this->app->getIdentity()->id;
        $encerrados = 0;

        foreach ((array) $this->input->post->get('cid', [], 'array') as $chave) {
            if (!preg_match(self::CHAVE, (string) $chave, $partes) || !isset($tabelas[$partes[1]])) {
                continue;
            }

            try {
                $auditoria->encerrarBloqueio()->executar(
                    new PedidoDeEncerramento($partes[1], (int) $partes[2], $usuario, $motivo)
                );
                $encerrados++;
            } catch (MotivoVazio) {
                $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_AUDITORIA_ERRO_MOTIVO_VAZIO'), 'error');

                return;
            } catch (BloqueioJaEncerrado) {
                $this->app->enqueueMessage(
                    Text::sprintf('COM_PROMETHEUS_AUDITORIA_ERRO_JA_ENCERRADO', $chave),
                    'warning'
                );
            }
        }

        $this->setMessage(Text::plural('COM_PROMETHEUS_AUDITORIA_N_ITEMS_ENCERRADOS', $encerrados));
    }
}
