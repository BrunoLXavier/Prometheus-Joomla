<?php

namespace Prometheus\Component\Contatos\Site\Dispatcher;

use Joomla\CMS\Dispatcher\ComponentDispatcher;
use Prometheus\Biblioteca\Joomla\Mvc\NaoEncontrado;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O site dos Contatos é só a página pública que confirma o pedido de privacidade sem conta (RS-21): a visão confirmar,
 * em HTML, e a tarefa confirmacao.confirmar, por POST. Qualquer outro pedido (outra visão, layout, formato, controlador
 * ou tarefa) é 404, antes de chegar a um controlador.
 */
class Dispatcher extends ComponentDispatcher
{
    /** O Joomla deduziria com_contatos do nome da classe. */
    protected $option = ContatosComponent::OPCAO;

    /** Uma chave do .ini do site: sem ela, o idioma do site não tem arquivo dos Contatos e cai para o pt-BR. */
    private const CHAVE_DO_SITE = 'COM_PROMETHEUS_CONTATOS_CONFIRMAR_TITULO';

    protected function checkAccess()
    {
        parent::checkAccess();

        if (!$this->pedidoDoSite()) {
            throw NaoEncontrado::excecao();
        }

        $idioma = $this->app->getLanguage();

        if (!$idioma->hasKey(self::CHAVE_DO_SITE)) {
            $idioma->load($this->option, JPATH_SITE . '/components/' . $this->option, 'pt-BR');
        }
    }

    private function pedidoDoSite(): bool
    {
        $input = $this->input;

        if (
            $input->getWord('format', 'html') !== 'html' || $input->getCmd('layout', 'default') !== 'default'
            || $input->getCmd('controller', '') !== ''
        ) {
            return false;
        }

        $tarefa = $input->getCmd('task', '');

        if ($tarefa !== '') {
            return $tarefa === ContatosComponent::TAREFA_DA_CONFIRMACAO && $input->getMethod() === 'POST';
        }

        $visao = ContatosComponent::VISAO_DA_CONFIRMACAO;

        return $input->getCmd('view', $visao) === $visao;
    }
}
