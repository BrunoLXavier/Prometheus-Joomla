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
        'porta_entrada', 'temperatura', 'resultado_aderencia', 'trl_inicial', 'situacao', 'created', 'created_by',
        'percepcoes_registradas_em', 'temperatura_soma', 'temperatura_fator', 'temperatura_pontos',
        'temperatura_corte', 'temperatura_avaliada_em', 'temperatura_momento', 'faixa_avisada',
        'responsavel_execucao_id', 'data_delegacao_execucao'];

    /** Os textos longos e o limite de caracteres de cada um. */
    private const TEXTOS = ['justificativa_aderencia' => 2000, 'ambientes_visitados' => 2000,
        'percepcoes_oportunidades' => 2000, 'observacoes' => 4000, 'justificativa_estrategica' => 2000,
        'clausula_pi' => 2000, 'evidencia_aceite' => 500, 'licoes_aprendidas' => 2000, 'numero_contrato' => 100];

    /** As respostas da avaliação de temperatura, de 0 a 2 pontos ou vazias. */
    private const RESPOSTAS = ['temperatura_q1', 'temperatura_q2', 'temperatura_q3', 'temperatura_q4',
        'temperatura_q5', 'temperatura_q6'];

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

        // A recusa cita o rótulo das Áreas de apoio: a lista de erros da tela põe nela o "→ Ir".
        if ((string) $this->area !== '' && \in_array((string) $this->area, $apoio, true)) {
            $this->setError(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_AREA_NO_APOIO'));

            return false;
        }

        if (
            !$this->id || (int) $this->lider_id <= 0 || (int) $this->empresa_id <= 0 || !$this->secoesValidas()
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
        $this->normalizarRespostas();
        $textos = $this->textosNoLimite();
        $links  = $this->linksSeguros();
        $datas  = $this->datasValidas();
        $numeros = $this->prazoValido() && $this->bolsistasValidos() && $this->potencialValido();

        return $textos && $links && $datas && $numeros;
    }

    private function textosNoLimite(): bool
    {
        foreach (self::TEXTOS as $campo => $limite) {
            if (mb_strlen((string) $this->$campo) > $limite) {
                return false;
            }
        }

        return true;
    }

    /**
     * A resposta sem escolha chega vazia e se grava nula (sem resposta); a escolhida é o código de um valor do domínio
     * das respostas da questão, que o modelo confere (ValoresDosDominios).
     */
    private function normalizarRespostas(): void
    {
        foreach (self::RESPOSTAS as $campo) {
            $valor        = $this->$campo;
            $this->$campo = $valor === null || $valor === '' ? null : (string) $valor;
        }
    }

    /**
     * As datas da apresentação (C16), a da apresentação formal e a da decisão chegam do calendário como AAAA-MM-DD,
     * com ou sem hora, e se gravam só com o dia; vazias, nulas. Se não são futuras, o caso de uso confere.
     */
    private function datasValidas(): bool
    {
        $campos = [
            'data_apresentacao', 'data_visita', 'data_resumo_cliente', 'data_apresentacao_formal', 'data_decisao',
            'data_assinatura',
        ];

        foreach ($campos as $campo) {
            $data = trim((string) $this->$campo);

            if ($data !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T][\d:]+)?$/', $data)) {
                return false;
            }

            $this->$campo = $data === '' ? null : substr($data, 0, 10);
        }

        return true;
    }

    /**
     * O prazo da estimativa rápida, em meses: inteiro positivo (o campo da tela é numérico); vazio, nulo.
     */
    private function prazoValido(): bool
    {
        $prazo = trim((string) $this->prazo_meses);

        if ($prazo !== '' && (!ctype_digit($prazo) || (int) $prazo < 1 || (int) $prazo > 65535)) {
            return false;
        }

        $this->prazo_meses = $prazo === '' ? null : (int) $prazo;

        return true;
    }

    /**
     * Os bolsistas previstos da Proposta: inteiro, zero vale; vazio, nulo.
     */
    private function bolsistasValidos(): bool
    {
        $bolsistas = trim((string) $this->bolsistas_previstos);

        if ($bolsistas !== '' && (!ctype_digit($bolsistas) || (int) $bolsistas > 65535)) {
            return false;
        }

        $this->bolsistas_previstos = $bolsistas === '' ? null : (int) $bolsistas;

        return true;
    }

    /**
     * O potencial de propriedade intelectual: 1 (Sim) ou 0 (Não); sem resposta, nulo.
     */
    private function potencialValido(): bool
    {
        $potencial = trim((string) $this->potencial_pi);

        if (!\in_array($potencial, ['', '0', '1'], true)) {
            return false;
        }

        $this->potencial_pi = $potencial === '' ? null : (int) $potencial;

        // A cláusula só vale com potencial de PI: o showon a esconde, mas o texto antigo ficaria gravado.
        if ($potencial === '0') {
            $this->clausula_pi = null;
        }

        return true;
    }

    /**
     * Os links da pasta e do canal (C15) e o do registro nos sistemas corporativos, quando preenchidos, são
     * endereços https.
     */
    private function linksSeguros(): bool
    {
        foreach (['link_pasta', 'link_canal', 'link_sistemas_corporativos'] as $campo) {
            $link = trim((string) $this->$campo);

            if ($link !== '' && !preg_match('#^https://[^\s/]+#i', $link)) {
                return false;
            }
        }

        return true;
    }

    /**
     * A relação sem escolha chega vazia, e a coluna inteira só aceita nulo; vale também para o Agente da DICAP.
     *
     * @return  int  O Agente de negócios escolhido; 0 se nenhum.
     */
    private function agenteOuNulo(): int
    {
        $dicap                 = (int) $this->agente_dicap_id;
        $this->agente_dicap_id = $dicap > 0 ? $dicap : null;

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
