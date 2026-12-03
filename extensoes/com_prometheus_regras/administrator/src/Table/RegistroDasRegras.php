<?php

namespace Prometheus\Component\Regras\Administrator\Table;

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
 * Base das tabelas das Regras: quem criou e alterou, quando (UTC), e o formato dos campos. Só integridade técnica:
 * regra de negócio fica no caso de uso.
 */
abstract class RegistroDasRegras extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    /**
     * @param   string                    $tabela      #__prometheus_regras_<entidade>.
     * @param   DatabaseInterface         $db          Banco.
     * @param   DispatcherInterface|null  $dispatcher  Despachante de eventos.
     */
    public function __construct(string $tabela, DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        // checked_out aceita NULL, como nas tabelas do núcleo.
        $this->_supportNullValue = true;

        parent::__construct($tabela, 'id', $db, $dispatcher);
    }

    /**
     * @return  bool
     */
    public function check()
    {
        if (!parent::check()) {
            return false;
        }

        $erro = $this->erroDeFormato();

        if ($erro !== null) {
            $this->setError(Text::_($erro));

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

    /**
     * @return  string|null  Chave de idioma do erro de formato dos campos; null se estão certos.
     */
    abstract protected function erroDeFormato(): ?string;
}
