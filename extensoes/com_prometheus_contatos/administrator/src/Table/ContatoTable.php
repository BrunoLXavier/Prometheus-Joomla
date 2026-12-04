<?php

namespace Prometheus\Component\Contatos\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Contato (RD-04): quem criou e alterou, quando (UTC), e a integridade técnica dos campos. As regras (finalidade,
 * e-mail ou telefone, empresa ativa) ficam no caso de uso ConferirContato.
 */
class ContatoTable extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    private const OBSERVACOES = 2000;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        // checked_out, finalidade e observacoes aceitam NULL.
        $this->_supportNullValue = true;

        parent::__construct('#__prometheus_contatos_contato', 'id', $db, $dispatcher);
    }

    /**
     * @return  bool
     */
    public function check()
    {
        if (!parent::check()) {
            return false;
        }

        $this->nome     = trim((string) $this->nome);
        $this->email    = trim((string) $this->email);
        $this->telefone = trim((string) $this->telefone);

        if ($this->nome === '' || mb_strlen((string) $this->observacoes) > self::OBSERVACOES) {
            $this->setError(Text::_('COM_PROMETHEUS_CONTATOS_ERRO_CAMPOS'));

            return false;
        }

        return true;
    }

    /**
     * @param   bool  $updateNulls  Grava também os nulos.
     *
     * @return  bool
     */
    public function store($updateNulls = true)
    {
        $agora   = Factory::getDate()->toSql();
        $usuario = (int) $this->getCurrentUser()->id;

        if (!$this->id) {
            $this->created    = $agora;
            $this->created_by = $usuario;
        }

        $this->modified    = $agora;
        $this->modified_by = $usuario;

        return parent::store($updateNulls);
    }
}
