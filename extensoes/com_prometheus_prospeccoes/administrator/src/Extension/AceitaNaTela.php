<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Handoff;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\PassagemAExecucao;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ContratoJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\HandoffJoomla;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A passagem à execução e o handoff para a ficha da Aceita (a visão não usa o domínio, decisão 5C): o quadro "Para
 * concluir a passagem à execução", com o contrato, as receitas, o valor por fonte, o responsável pela execução e um
 * item por valor ativo do domínio item_handoff (menos o do responsável); e as marcas, para a janela Handoff.
 */
final class AceitaNaTela
{
    public const CONTRATO    = 'contrato';
    public const RECEITAS    = 'receitas';
    public const FONTES      = 'valor_por_fonte';
    public const RESPONSAVEL = 'responsavel_execucao';

    /** Linha do quadro => chave do texto (a explicação é a chave com _EXPLICACAO; o ⓘ, com _DICA). */
    private const LINHAS = [
        self::CONTRATO    => 'COM_PROMETHEUS_PROSPECCOES_ACEITA_CONTRATO',
        self::RECEITAS    => 'COM_PROMETHEUS_PROSPECCOES_ACEITA_RECEITAS',
        self::FONTES      => 'COM_PROMETHEUS_PROSPECCOES_ACEITA_FONTES',
        self::RESPONSAVEL => 'COM_PROMETHEUS_PROSPECCOES_ACEITA_RESPONSAVEL',
    ];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function handoff(int $id): ?Handoff
    {
        $passagem = (new ContratoJoomla($this->db))->passagem($id);

        if ($passagem === null) {
            return null;
        }

        $responsavel = (new ContratoJoomla($this->db))->responsavel($id);
        $handoff     = new HandoffJoomla($this->db);

        return new Handoff(
            $responsavel['colaborador'] !== null && $responsavel['data'] !== null,
            $passagem,
            $handoff->itensAtivos(),
            array_map(fn (array $marca) => $marca['data'], $handoff->marcas($id))
        );
    }

    /**
     * @return  array{concluidoEm: string, itens: list<array{codigo: string, chave: string, descricao: string,
     *                explicacao: string, cumprido: bool, feito: string, acao: string}>}|null  O quadro; o feito vem
     *          escapado; a ação é a janela que cumpre a linha (contrato, handoff ou '', a de outra extensão). null
     *          sem a prospecção.
     */
    public function quadro(int $id): ?array
    {
        $handoff = $this->handoff($id);

        if ($handoff === null) {
            return null;
        }

        $passagem = $handoff->passagem;
        $marcas   = (new HandoffJoomla($this->db))->marcas($id);
        $itens    = [
            $this->linha(self::CONTRATO, $passagem->contratoRegistrado() ? Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_CONTRATO',
                $passagem->numeroContrato,
                self::data($passagem->dataAssinatura)
            ) : '', self::CONTRATO),
            $this->receitas($passagem),
            $this->linha(self::FONTES, $passagem->fontesIgualamOValor() && $passagem->valor?->valor !== null
                ? Text::sprintf(
                    'COM_PROMETHEUS_PROSPECCOES_FEITO_VALOR_POR_FONTE',
                    DinheiroNaTela::formatar($passagem->valor->valor, $passagem->valor->base)
                ) : '', ''),
            $this->linha(self::RESPONSAVEL, $handoff->execucaoAceita ? $this->responsavel($id) : '', ''),
        ];

        foreach ($handoff->itens as $item) {
            $itens[] = $this->doHandoff($item, $marcas[$item] ?? null);
        }

        $concluidoEm = $handoff->concluidoEm();

        return ['concluidoEm' => $concluidoEm === null ? '' : self::data($concluidoEm), 'itens' => $itens];
    }

    /**
     * @return  list<array{codigo: string, rotulo: string, data: string, por: string, observacao: string}>  Os itens
     *          da janela Handoff, na ordem do domínio; data e por vazios no pendente.
     */
    public function itensDaJanela(int $id): array
    {
        $handoff = $this->handoff($id);
        $marcas  = (new HandoffJoomla($this->db))->marcas($id);

        return array_map(fn (string $item) => [
            'codigo'     => $item,
            'rotulo'     => Rotulos::valor(HandoffJoomla::DOMINIO, $item),
            'data'       => isset($marcas[$item]) ? self::data($marcas[$item]['data']) : '',
            'por'        => isset($marcas[$item]) ? Rotulos::usuario($marcas[$item]['autor']) : '',
            'observacao' => $marcas[$item]['observacao'] ?? '',
        ], $handoff->itens ?? []);
    }

    /**
     * @param   list<int>  $estagios  Os estágios da Aceita.
     *
     * @return  list<int>  As prospecções Aceitas com o handoff por concluir, que continuam nas listas de trabalho.
     */
    public function semHandoffConcluido(array $estagios): array
    {
        $db       = $this->db;
        $contexto = ProspeccoesComponent::CONTEXTO;
        $aceitas  = $estagios === [] ? [] : $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('item_id'))
                ->from($db->quoteName('#__workflow_associations'))
                ->where($db->quoteName('extension') . ' = :contexto')
                ->whereIn($db->quoteName('stage_id'), $estagios)
                ->bind(':contexto', $contexto)
        )->loadColumn();

        return array_values(array_filter(
            array_map('intval', $aceitas),
            fn (int $id) => !($this->handoff($id)?->concluido() ?? true)
        ));
    }

    /**
     * @return  string|null  O valor final na moeda base, com ponto decimal, para a soma das receitas ao digitar.
     */
    public function valorFinalNaBase(int $id): ?string
    {
        return (new ContratoJoomla($this->db))->passagem($id)?->valorFinalNaBase();
    }

    /**
     * @return  array{codigo: string, chave: string, descricao: string, explicacao: string, cumprido: bool,
     *                feito: string, acao: string}
     */
    private function linha(string $codigo, string $feito, string $acao): array
    {
        $chave = self::LINHAS[$codigo];

        return [
            'codigo'     => $codigo,
            'chave'      => $chave,
            'descricao'  => Text::_($chave),
            'explicacao' => Text::_($chave . '_EXPLICACAO'),
            'cumprido'   => $feito !== '',
            'feito'      => htmlspecialchars($feito, ENT_QUOTES, 'UTF-8'),
            'acao'       => $acao,
        ];
    }

    /**
     * Com receitas cuja soma não bate, a explicação diz a soma e o valor final, para a pessoa achar a diferença.
     *
     * @return  array{codigo: string, chave: string, descricao: string, explicacao: string, cumprido: bool,
     *                feito: string, acao: string}
     */
    private function receitas(PassagemAExecucao $passagem): array
    {
        $soma  = $passagem->somaDasReceitas();
        $final = $passagem->valorFinalNaBase();
        $base  = $passagem->valor?->base;

        if ($soma === null || $final === null || $base === null) {
            return $this->linha(self::RECEITAS, '', self::CONTRATO);
        }

        if ($passagem->receitasIgualamOValorFinal()) {
            return $this->linha(self::RECEITAS, Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_RECEITAS',
                DinheiroNaTela::formatar($soma, $base)
            ), self::CONTRATO);
        }

        return ['explicacao' => Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_ACEITA_RECEITAS_SOMA',
            DinheiroNaTela::formatar($soma, $base),
            DinheiroNaTela::formatar($final, $base)
        )] + $this->linha(self::RECEITAS, '', self::CONTRATO);
    }

    private function responsavel(int $id): string
    {
        $responsavel = (new ContratoJoomla($this->db))->responsavel($id);

        return Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_FEITO_RESPONSAVEL_EXECUCAO',
            Rotulos::colaborador((int) $responsavel['colaborador']),
            self::data((string) $responsavel['data'])
        );
    }

    /**
     * @param   array{data: string, observacao: string, autor: int, instante: string}|null  $marca
     *
     * @return  array{codigo: string, chave: string, descricao: string, explicacao: string, cumprido: bool,
     *                feito: string, acao: string}
     */
    private function doHandoff(string $item, ?array $marca): array
    {
        // O item semeado tem a explicação no idioma (o nome dele, com _EXPLICACAO); o que o Administrador criou, não.
        $chave      = DominiosDaAceita::nome($item) . '_EXPLICACAO';
        $explicacao = Factory::getApplication()->getLanguage()->hasKey($chave) ? Text::_($chave) : '';
        $feito      = $marca === null ? '' : trim($explicacao . ' ' . Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_FEITO_HANDOFF',
            self::data($marca['data']),
            Rotulos::usuario($marca['autor'])
        ));

        return [
            'codigo'     => $item,
            'chave'      => '',
            'descricao'  => Rotulos::valor(HandoffJoomla::DOMINIO, $item),
            'explicacao' => $explicacao,
            'cumprido'   => $marca !== null,
            'feito'      => htmlspecialchars($feito, ENT_QUOTES, 'UTF-8'),
            'acao'       => 'handoff',
        ];
    }

    /**
     * Data sem hora (AAAA-MM-DD), sem fuso para converter.
     */
    private static function data(string $data): string
    {
        return $data === '' ? '' : HTMLHelper::_('date', $data, Text::_('DATE_FORMAT_LC4'), null);
    }
}
