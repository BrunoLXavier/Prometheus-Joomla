<?php

namespace Prometheus\Component\Empresas\Administrator\Table;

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
 * Base das tabelas das Empresas: quem criou e alterou, quando (UTC), e a integridade técnica dos campos. Regra de
 * negócio (CNPJ único, número do contrato, data) fica nos casos de uso; o banco segura a corrida pelos índices únicos.
 */
abstract class RegistroDasEmpresas extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    /**
     * @param   string                    $tabela      #__prometheus_empresas_<entidade>.
     * @param   DatabaseInterface         $db          Banco.
     * @param   DispatcherInterface|null  $dispatcher  Despachante de eventos.
     */
    public function __construct(string $tabela, DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        // checked_out e cnae aceitam NULL.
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
