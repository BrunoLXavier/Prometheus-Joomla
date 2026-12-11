<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Table;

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
 * A prospecção na edição por seção (ciclo AdminModel → Table). Os códigos, a empresa, a abertura e o Líder não
 * mudam por aqui (C01, C04, RN-02): só pelos casos de uso. A conferência vale para a prospecção inteira.
 */
class ProspeccaoTable extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    /** O que só os casos de uso gravam. */
    public const FIXOS = ['codigo', 'numero_cliente', 'ano', 'data_abertura', 'empresa_id', 'lider_id', 'demanda_id',
        'porta_entrada', 'temperatura', 'resultado_aderencia', 'situacao', 'created', 'created_by'];

    private const TEXTO = 2000;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        $this->_supportNullValue = true;

        parent::__construct('#__prometheus_prospeccoes_prospeccao', 'id', $db, $dispatcher);
    }

    /**
     * Listas (áreas de apoio, tags) chegam como array e se gravam como códigos separados por vírgula.
     *
     * @param   array<string, mixed>|object  $src     Dados.
     * @param   array<string>|string         $ignore  Campos ignorados.
     *
     * @return  bool
     */
    public function bind($src, $ignore = [])
    {
        if (\is_array($src)) {
            foreach (['areas_apoio', 'tags'] as $lista) {
                if (\array_key_exists($lista, $src) && \is_array($src[$lista])) {
                    $src[$lista] = implode(',', array_filter(array_map('strval', $src[$lista])));
                }
            }
        }

        return parent::bind($src, $ignore);
    }

    public function check()
    {
        if (!parent::check()) {
            return false;
        }

        $agente = $this->agenteOuNulo();
        $apoio = array_filter(explode(',', (string) $this->areas_apoio));

        if (
            !$this->id || (int) $this->lider_id <= 0 || (int) $this->empresa_id <= 0
            || mb_strlen((string) $this->justificativa_aderencia) > self::TEXTO
            || ((string) $this->area !== '' && \in_array((string) $this->area, $apoio, true))
            || $agente === (int) $this->lider_id
        ) {
            $this->setError(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_CAMPOS'));

            return false;
        }

        return true;
    }

    /**
     * A relação sem escolha chega vazia, e a coluna inteira só aceita nulo.
     *
     * @return  int  O Agente de negócios escolhido; 0 se nenhum.
     */
    private function agenteOuNulo(): int
    {
        $agente                   = (int) $this->agente_negocios_id;
        $this->agente_negocios_id = $agente > 0 ? $agente : null;

        return $agente;
    }

    public function store($updateNulls = true)
    {
        $this->modified    = Factory::getDate()->toSql();
        $this->modified_by = (int) $this->getCurrentUser()->id;

        return parent::store($updateNulls);
    }
}
