<?php

namespace Prometheus\Component\Auditoria\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeLista;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das listas da auditoria: cada uma aceita só a sua tarefa e confere a ação dela; toda tarefa herdada (publicar,
 * excluir, desbloquear, inativar) é recusada, porque a trilha não se edita nem se apaga (RD-05).
 */
abstract class ListaDaAuditoria extends ControladorDeLista
{
    protected const string OPCAO = AuditoriaComponent::OPCAO;

    /**
     * A tarefa da lista, em minúsculas (como o BaseController a registra).
     */
    protected const string TAREFA = '';

    /**
     * A ação da ACL que a tarefa exige.
     */
    protected const string ACAO = '';

    /**
     * Onde vem o token: post (formulário) ou get (link).
     */
    protected const string TOKEN = 'post';

    /**
     * @param   string  $task  Tarefa pedida.
     *
     * @return  mixed
     */
    public function execute($task)
    {
        if (strtolower((string) $task) !== static::TAREFA) {
            $this->negar();
        }

        return parent::execute($task);
    }

    /**
     * Token e permissão de quem pede.
     */
    protected function conferir(): void
    {
        $this->checkToken(static::TOKEN);

        if (!$this->app->getIdentity()->authorise(static::ACAO, $this->option)) {
            $this->negar();
        }
    }

    protected function negar(): never
    {
        throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }
}
