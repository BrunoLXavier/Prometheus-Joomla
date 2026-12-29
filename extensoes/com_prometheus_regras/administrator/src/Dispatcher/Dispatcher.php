<?php

namespace Prometheus\Component\Regras\Administrator\Dispatcher;

use Joomla\CMS\Dispatcher\ComponentDispatcher;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As Regras exigem core.manage, como no núcleo, menos a lista Dispensas e as tarefas dela, que abrem também para quem
 * está no grupo de dispensa de algum requisito: quem concede encerra a própria. Cada encerramento confere de novo quem
 * concedeu (EncerrarDispensa).
 */
class Dispatcher extends ComponentDispatcher
{
    /** O Joomla deduziria com_regras do nome da classe. */
    protected $option = RegrasComponent::OPCAO;

    protected function checkAccess()
    {
        if ($this->ehDasDispensas()) {
            $regras = $this->app->bootComponent(RegrasComponent::OPCAO);

            if ($regras instanceof RegrasComponent && $regras->podeVerAsDispensas()) {
                return;
            }
        }

        parent::checkAccess();
    }

    /**
     * O mesmo controlador que o dispatch() vai escolher: o DispensasController (tarefa "dispensas.x") ou o de exibição
     * com a visão dispensas. A tarefa vazia, que o formulário da lista envia ao filtrar, é a exibição, como no núcleo.
     */
    private function ehDasDispensas(): bool
    {
        $tarefa = $this->input->getCmd('task', '') ?: 'display';

        if (str_contains($tarefa, '.')) {
            return strtolower(explode('.', $tarefa, 2)[0]) === 'dispensas';
        }

        return $this->input->getCmd('controller', 'display') === 'display' && $tarefa === 'display'
            && $this->input->getCmd('view', '') === 'dispensas';
    }
}
