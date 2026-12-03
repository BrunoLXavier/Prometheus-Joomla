<?php

namespace Prometheus\Component\Termos\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Termo do dicionário (RF-I18N-006): quem criou e alterou, quando (UTC), e o código único. Só integridade técnica: a
 * conferência dos sinônimos proibidos é do caso de uso ConferirTermo.
 */
class TermoTable extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        // checked_out aceita NULL, como nas tabelas do núcleo.
        $this->_supportNullValue = true;

        parent::__construct('#__prometheus_termos_termo', 'id', $db, $dispatcher);
    }

    /**
     * @return  bool
     */
    public function check()
    {
        if (!parent::check()) {
            return false;
        }

        $codigoValido = preg_match('/^[a-z][a-z0-9_]{0,99}$/', (string) $this->codigo) === 1;
        $erro         = match (true) {
            !$codigoValido                           => 'COM_PROMETHEUS_TERMOS_ERRO_CODIGO',
            trim((string) $this->termo_pt_br) === '' => 'COM_PROMETHEUS_TERMOS_ERRO_TERMO_VAZIO',
            $this->repetido()                        => 'COM_PROMETHEUS_TERMOS_ERRO_REPETIDO',
            default                                  => null,
        };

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

    private function repetido(): bool
    {
        $db     = $this->getDatabase();
        $id     = (int) $this->id;
        $codigo = (string) $this->codigo;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName($this->getTableName()))
                ->where($db->quoteName('id') . ' <> :id')
                ->where($db->quoteName('codigo') . ' = :codigo')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':codigo', $codigo)
        )->loadResult() > 0;
    }
}
