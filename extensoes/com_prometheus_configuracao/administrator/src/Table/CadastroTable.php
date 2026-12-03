<?php

namespace Prometheus\Component\Configuracao\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das tabelas dos cadastros da Configuração: quem criou e alterou, quando (UTC), e a chave única do registro.
 * Só integridade técnica: regra de negócio fica no caso de uso.
 */
abstract class CadastroTable extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    /**
     * Colunas que juntas não se repetem (o banco também recusa, com o índice único).
     *
     * @var list<string>
     */
    protected const UNICAS = ['codigo'];

    /**
     * Mensagem de quando as colunas de UNICAS repetem as de outro registro.
     */
    protected const string ERRO_REPETIDO = 'COM_PROMETHEUS_CONFIGURACAO_ERRO_REPETIDO';

    /**
     * Se UNICAS vale só entre os registros ativos (o inativo não impede outro igual).
     */
    protected const bool UNICAS_SO_ENTRE_ATIVOS = false;

    /**
     * @param   string                    $tabela      #__prometheus_configuracao_<entidade>.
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

        $erro = $this->erroDeFormato() ?? ($this->repetido() ? static::ERRO_REPETIDO : null);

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

    /**
     * Outro registro com os mesmos valores nas colunas únicas.
     */
    private function repetido(): bool
    {
        $ativo = Situacao::Ativo->value;

        if (static::UNICAS_SO_ENTRE_ATIVOS && ($this->situacao ?: $ativo) !== $ativo) {
            return false;
        }

        $db       = $this->getDatabase();
        $id       = (int) $this->id;
        $consulta = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName($this->getTableName()))
            ->where($db->quoteName('id') . ' <> :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $valores  = [];

        if (static::UNICAS_SO_ENTRE_ATIVOS) {
            $consulta->where($db->quoteName('situacao') . ' = :ativo')->bind(':ativo', $ativo);
        }

        foreach (static::UNICAS as $i => $coluna) {
            $valores[$i] = (string) $this->$coluna;
            $consulta->where($db->quoteName($coluna) . ' = :unica' . $i)->bind(':unica' . $i, $valores[$i]);
        }

        return (int) $db->setQuery($consulta)->loadResult() > 0;
    }
}
