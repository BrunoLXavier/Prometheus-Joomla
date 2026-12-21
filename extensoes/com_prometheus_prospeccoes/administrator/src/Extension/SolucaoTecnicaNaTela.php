<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\AvisoDoTicket;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaSolucaoTecnica as Requisitos;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\SolucaoTecnica;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\TrilhaSimplificada as Trilha;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\AvisosDoTicketJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\SolucaoTecnicaJoomla;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O Valor da prospecção e a trilha simplificada para a tela (a visão não usa o domínio): o dinheiro na moeda base,
 * no formato único da biblioteca (DinheiroNaTela), e os critérios da trilha com o valor na prospecção e o limite.
 */
final class SolucaoTecnicaNaTela
{
    public function __construct(private readonly SolucaoTecnicaJoomla $leitor = new SolucaoTecnicaJoomla())
    {
    }

    /**
     * @return  array{valor: string, decimal: string, minima: string, maxima: string, base: string, trilha: bool,
     *                criterios: array<string, array{naProspeccao: string, limite: string, atende: bool}>}|null
     *          O Valor ('' a calcular; em decimal, para o script da tela) e as faixas na moeda base, e a trilha;
     *          null sem a moeda base.
     */
    public function doId(int $id): ?array
    {
        $solucao = $this->leitor->doId($id);

        return $solucao === null ? null : $this->daSolucao($solucao);
    }

    /**
     * @param   object  $linha  A linha da lista, com as colunas da SolucaoTecnicaJoomla.
     *
     * @return  array{valor: string, trilha: bool}  O Valor ('' a calcular) e se está na trilha.
     */
    public function daLinha(object $linha): array
    {
        $solucao = $this->leitor->daLinha($linha);
        $valor   = $solucao?->valor();

        return [
            'valor'  => $valor === null ? '' : DinheiroNaTela::formatar($valor->valor, $valor->base),
            'trilha' => (bool) $solucao?->trilha->atende(),
        ];
    }

    /**
     * @return  array<string, string>  Requisito feito => o dado que o cumpriu, escapado: a faixa e o prazo, o Valor,
     *          a data da apresentação formal e a justificativa registrada (só quando ela é pedida).
     */
    public function feitos(int $id): array
    {
        $solucao = $this->leitor->doId($id);

        if ($solucao === null) {
            return [];
        }

        $feitos = $this->daEstimativa($solucao);

        if ($solucao->dataFormal !== '') {
            $feitos[Requisitos::DATA_APRESENTACAO_FORMAL] = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_DATA_APRESENTACAO_FORMAL',
                HTMLHelper::_('date', $solucao->dataFormal, Text::_('DATE_FORMAT_LC4'), null)
            );
        }

        if ($solucao->justificativa !== '' && $solucao->pedeJustificativa()) {
            $feitos[Requisitos::JUSTIFICATIVA_ESTRATEGICA] = Text::_(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_JUSTIFICATIVA_ESTRATEGICA'
            );
        }

        return array_map(fn (string $texto) => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'), $feitos);
    }

    /**
     * @return  array<string, string>  A faixa e o prazo, e o Valor calculado deles, sem escapar.
     */
    private function daEstimativa(SolucaoTecnica $solucao): array
    {
        $feitos = [];
        $faixa  = $solucao->valor();

        if ($solucao->estimativa->completa() && $faixa->minima !== null && $faixa->maxima !== null) {
            $feitos[Requisitos::ESTIMATIVA_RAPIDA] = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_ESTIMATIVA_RAPIDA',
                DinheiroNaTela::formatar($faixa->minima, $faixa->base),
                DinheiroNaTela::formatar($faixa->maxima, $faixa->base),
                $solucao->estimativa->prazoMeses
            );
        }

        if ($faixa->calculado()) {
            $feitos[Requisitos::VALOR_DA_PROSPECCAO] = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_VALOR_DA_PROSPECCAO',
                DinheiroNaTela::formatar($faixa->valor, $faixa->base)
            );
        }

        return $feitos;
    }

    /**
     * O ticket médio de referência que vale agora, em decimal na moeda base (RN-11); '' sem vigência.
     */
    public function ticket(): string
    {
        return (string) $this->leitor->parametro(SolucaoTecnicaJoomla::TICKET);
    }

    /**
     * @return  array{maxima: string, ticket: string}|null  A faixa máxima gravada e o ticket, no formato da tela,
     *          quando a faixa passa do ticket (RN-11); null quando não passa ou falta um dos dois.
     */
    public function acimaDoTicket(int $id): ?array
    {
        $valor  = $this->leitor->doId($id)?->valor();
        $ticket = $this->ticket();

        if ($valor === null || !(new AvisoDoTicket($valor->maxima, $ticket ?: null, null))->acima()) {
            return null;
        }

        return [
            'maxima' => DinheiroNaTela::formatar($valor->maxima, $valor->base),
            'ticket' => DinheiroNaTela::formatar($ticket, $valor->base),
        ];
    }

    /**
     * Na área de mensagens da ficha, o aviso que fica enquanto a faixa máxima gravada passa do ticket (RN-11), com
     * quando a Coordenação foi avisada desta faixa, se o e-mail saiu a todos (a trilha da prospecção); se a
     * gravação que acabou de voltar não o mandou a todos, para quantas pessoas não saiu, e que será tentado de novo
     * para elas na próxima gravação da Solução técnica (decisões 6B e 8B).
     */
    public function avisarNaFicha(int $id): void
    {
        $acima = $this->acimaDoTicket($id);

        if ($acima === null) {
            return;
        }

        $avisos = new AvisosDoTicketJoomla(Factory::getContainer()->get(DatabaseInterface::class), $this->leitor);
        $em     = $avisos->enviadoEm($id, (string) $this->leitor->doId($id)?->valor()->maxima);
        $falha  = $this->tentativaFalhou($id);
        $texto  = match (true) {
            // A ordem dos números: quantas pessoas estão na Coordenação (o plural) e para quantas não saiu.
            $falha !== null && $falha['coordenacao'] > 0 => Text::plural(
                'COM_PROMETHEUS_PROSPECCOES_TICKET_AVISO_FICHA_FALTARAM',
                $falha['coordenacao'],
                $falha['naoSaiu'],
                $acima['maxima'],
                $acima['ticket']
            ),
            $falha !== null || $em === null => Text::sprintf(
                $falha !== null ? 'COM_PROMETHEUS_PROSPECCOES_TICKET_AVISO_FICHA_TENTAR'
                    : 'COM_PROMETHEUS_PROSPECCOES_TICKET_AVISO_FICHA',
                $acima['maxima'],
                $acima['ticket']
            ),
            default => Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_TICKET_AVISO_FICHA_AVISADA',
                $acima['maxima'],
                $acima['ticket'],
                HTMLHelper::_('date', $em, Text::_('DATE_FORMAT_LC4')),
                HTMLHelper::_('date', $em, 'H:i')
            ),
        };

        Factory::getApplication()->enqueueMessage($texto, 'warning');
    }

    /**
     * Se a gravação que acabou de voltar tentou mandar o aviso e o envio falhou (a marca vale uma vez só): para
     * quantas das pessoas da Coordenação não saiu (sem ninguém nela, zero de zero).
     *
     * @return  array{naoSaiu: int, coordenacao: int}|null
     */
    private function tentativaFalhou(int $id): ?array
    {
        $aplicacao = Factory::getApplication();

        if (!$aplicacao instanceof CMSApplication) {
            return null;
        }

        $chave  = 'com_prometheus_prospeccoes.ticket_falhou.' . $id;
        $falhou = $aplicacao->getUserState($chave);

        if (!\is_array($falhou)) {
            return null;
        }

        $aplicacao->setUserState($chave, null);

        return ['naoSaiu' => (int) ($falhou['naoSaiu'] ?? 0), 'coordenacao' => (int) ($falhou['coordenacao'] ?? 0)];
    }

    /**
     * @return  array{valor: string, decimal: string, minima: string, maxima: string, base: string, trilha: bool,
     *                criterios: array<string, array{naProspeccao: string, limite: string, atende: bool}>}
     */
    private function daSolucao(SolucaoTecnica $solucao): array
    {
        $valor  = $solucao->valor();
        $trilha = $solucao->trilha;
        $na     = $this->naProspeccao($trilha);
        $limite = $this->limites($trilha);

        $criterios = [];

        foreach ($trilha->criterios() as $codigo => $atende) {
            $criterios[$codigo] = ['naProspeccao' => $na[$codigo], 'limite' => $limite[$codigo], 'atende' => $atende];
        }

        return [
            'valor'     => DinheiroNaTela::formatar($valor->valor, $valor->base),
            'decimal'   => (string) $valor->valor,
            'minima'    => DinheiroNaTela::formatar($valor->minima, $valor->base),
            'maxima'    => DinheiroNaTela::formatar($valor->maxima, $valor->base),
            'base'      => $valor->base->codigoIso,
            'trilha'    => $trilha->atende(),
            'criterios' => $criterios,
        ];
    }

    /**
     * @return  array<string, string>  Critério => o dado da prospecção; "ainda sem" antes de existir.
     */
    private function naProspeccao(Trilha $trilha): array
    {
        $semDado = Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SEM_DADO');
        $valor   = $trilha->valor;
        $temPi   = $trilha->potencialPi === null ? '' : (string) (int) $trilha->potencialPi;
        $pi      = [
            '' => $semDado,
            '1' => Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_COM_PI'),
            '0' => Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SEM_PI'),
        ];

        return [
            Trilha::VALOR                   => $valor->valor === null || $valor->maxima === null ? $semDado
                : Text::sprintf(
                    'COM_PROMETHEUS_PROSPECCOES_TRILHA_VALOR_E_FAIXA',
                    DinheiroNaTela::formatar($valor->valor, $valor->base),
                    DinheiroNaTela::formatar($valor->maxima, $valor->base)
                ),
            Trilha::CONTRATACAO             => $trilha->contratacao === '' ? $semDado
                : (Rotulos::valor('modelo_contratacao', $trilha->contratacao) ?: $trilha->contratacao),
            Trilha::PROPRIEDADE_INTELECTUAL => $pi[$temPi],
            Trilha::PRAZO                   => $trilha->prazoMeses === null ? $semDado
                : Text::sprintf('COM_PROMETHEUS_PROSPECCOES_TRILHA_MESES', $trilha->prazoMeses),
        ];
    }

    /**
     * @return  array<string, string>  Critério => o limite; "sem parâmetro vigente" sem ele.
     */
    private function limites(Trilha $trilha): array
    {
        $semLimite = Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SEM_LIMITE');

        return [
            Trilha::VALOR                   => $trilha->valorMaximo === null ? $semLimite : Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_TRILHA_ABAIXO_DE',
                DinheiroNaTela::formatar($trilha->valorMaximo, $trilha->valor->base)
            ),
            Trilha::CONTRATACAO             => Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_CONTRATACAO_DIRETA'),
            Trilha::PROPRIEDADE_INTELECTUAL => Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SEM_PI'),
            Trilha::PRAZO                   => $trilha->prazoMaximoMeses === null ? $semLimite
                : Text::sprintf('COM_PROMETHEUS_PROSPECCOES_TRILHA_ATE_MESES', $trilha->prazoMaximoMeses),
        ];
    }
}
