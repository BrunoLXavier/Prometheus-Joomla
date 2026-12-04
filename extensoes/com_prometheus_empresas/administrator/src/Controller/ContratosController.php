<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\PermissaoComMotivo;
use Prometheus\Component\Empresas\Administrator\Dominio\ContratoRecusado;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas da lista dos contratos anteriores (ver ListaDoCadastro), com a ação de quem mantém contratos. O contrato de
 * empresa inativa não se reativa (RF-ORG-004): sai do lote com a mensagem, e os outros seguem.
 */
class ContratosController extends ListaDoCadastro
{
    protected const string LISTA = 'contratos';

    protected const string CONTEXTO = EmpresasComponent::CONTEXTO_CONTRATO;

    protected const string FICHA = 'Contrato';

    protected const string ACAO_DE_EDITAR = EmpresasComponent::ACAO_DO_CONTRATO;

    public function reativar(): void
    {
        $this->checkToken();

        if (!PermissaoComMotivo::pode('reativar', $this->app->getIdentity(), $this->option, $this->acoesComMotivo())) {
            parent::reativar();

            return;
        }

        $casos  = $this->componente()->casos()->conferirReativacaoDoContrato();
        $livres = [];

        foreach ((array) $this->input->get('cid', [], 'int') as $id) {
            try {
                $casos->executar((int) $id);
                $livres[] = (int) $id;
            } catch (ContratoRecusado) {
                $this->app->enqueueMessage(
                    Text::sprintf('COM_PROMETHEUS_EMPRESAS_ERRO_REATIVAR_CONTRATO', (int) $id),
                    'error'
                );
            }
        }

        if ($livres === []) {
            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));

            return;
        }

        $this->input->set('cid', $livres);
        parent::reativar();
    }

    /**
     * @return  array<string, string>
     */
    protected function acoesComMotivo(): array
    {
        return EmpresasComponent::ACOES_DO_CONTRATO;
    }

    private function componente(): EmpresasComponent
    {
        /** @var EmpresasComponent */
        return $this->app->bootComponent($this->option);
    }
}
