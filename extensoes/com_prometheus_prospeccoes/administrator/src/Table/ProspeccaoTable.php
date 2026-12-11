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
        'porta_entrada', 'temperatura', 'resultado_aderencia', 'situacao', 'created', 'created_by',
        'percepcoes_registradas_em', 'temperatura_soma', 'temperatura_fator', 'temperatura_pontos',
        'temperatura_corte', 'temperatura_avaliada_em', 'temperatura_momento'];

    /** Os textos longos, até 2000 caracteres. */
    private const TEXTOS = ['justificativa_aderencia', 'ambientes_visitados', 'percepcoes_oportunidades'];

    /** As respostas da avaliação de temperatura, de 0 a 2 pontos ou vazias. */
    private const RESPOSTAS = ['temperatura_q1', 'temperatura_q2', 'temperatura_q3', 'temperatura_q4',
        'temperatura_q5', 'temperatura_q6'];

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
            !$this->id || (int) $this->lider_id <= 0 || (int) $this->empresa_id <= 0 || !$this->secoesValidas()
            || ((string) $this->area !== '' && \in_array((string) $this->area, $apoio, true))
            || $agente === (int) $this->lider_id
        ) {
            $this->setError(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_CAMPOS'));

            return false;
        }

        return true;
    }

    /**
     * Os textos longos, as respostas da temperatura, os links e as datas; cada conferência normaliza o vazio em nulo.
     */
    private function secoesValidas(): bool
    {
        $textos    = $this->textosNoLimite();
        $respostas = $this->respostasValidas();
        $links     = $this->linksSeguros();
        $datas     = $this->datasValidas();

        return $textos && $respostas && $links && $datas;
    }

    private function textosNoLimite(): bool
    {
        foreach (self::TEXTOS as $campo) {
            if (mb_strlen((string) $this->$campo) > self::TEXTO) {
                return false;
            }
        }

        return true;
    }

    /**
     * A resposta sem escolha chega vazia e se grava nula (sem resposta).
     */
    private function respostasValidas(): bool
    {
        foreach (self::RESPOSTAS as $campo) {
            $valor        = $this->$campo;
            $this->$campo = $valor === null || $valor === '' ? null : $valor;

            if ($this->$campo !== null && !\in_array((string) $this->$campo, ['0', '1', '2'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * As datas da apresentação (C16) chegam do calendário como AAAA-MM-DD, com ou sem hora, e se gravam só com o dia;
     * vazias, nulas. Se não são futuras, o caso de uso confere.
     */
    private function datasValidas(): bool
    {
        foreach (['data_apresentacao', 'data_visita', 'data_resumo_cliente'] as $campo) {
            $data = trim((string) $this->$campo);

            if ($data !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T][\d:]+)?$/', $data)) {
                return false;
            }

            $this->$campo = $data === '' ? null : substr($data, 0, 10);
        }

        return true;
    }

    /**
     * Os links da pasta e do canal (C15), quando preenchidos, são endereços https.
     */
    private function linksSeguros(): bool
    {
        foreach (['link_pasta', 'link_canal'] as $campo) {
            $link = trim((string) $this->$campo);

            if ($link !== '' && !preg_match('#^https://[^\s/]+#i', $link)) {
                return false;
            }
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
