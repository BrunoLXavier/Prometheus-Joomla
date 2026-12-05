<?php

namespace Prometheus\Component\Colaboradores\Administrator\Table;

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
 * Colaborador (RF-ORG-003): quem criou e alterou, quando (UTC), e a integridade técnica dos campos. Sem conta de
 * acesso, usuario_id fica NULL (a coluna é única). As regras (nome da conta, aptidão com conta, áreas) ficam no caso
 * de uso ConferirColaborador.
 */
class ColaboradorTable extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    private const FORMACAO = 2000;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        // usuario_id, trilha, formacao, motivo_inativacao e checked_out aceitam NULL.
        $this->_supportNullValue = true;

        parent::__construct('#__prometheus_colaboradores_colaborador', 'id', $db, $dispatcher);
    }

    /**
     * @return  bool
     */
    public function check()
    {
        if (!parent::check()) {
            return false;
        }

        $this->nome       = trim((string) $this->nome);
        $this->cargo      = trim((string) $this->cargo);
        $this->usuario_id = (int) $this->usuario_id > 0 ? (int) $this->usuario_id : null;
        $this->trilha     = (string) $this->trilha === '' ? null : (string) $this->trilha;

        if ($this->nome === '' || mb_strlen((string) $this->formacao) > self::FORMACAO) {
            $this->setError(Text::_('COM_PROMETHEUS_COLABORADORES_ERRO_CAMPOS'));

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
