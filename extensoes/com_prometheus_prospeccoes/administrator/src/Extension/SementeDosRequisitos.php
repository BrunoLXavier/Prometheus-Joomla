<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaProposta;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaSolucaoTecnica as SolucaoTecnica;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaTriagem;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoAceite;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoComercial;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoEncerramento;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os requisitos das transições do quadro (RN-71) na semente das Prospecções, dispensáveis pela Coordenação (em toda
 * saída sem conversão, também na de exceção, a causa principal e a data da decisão, RN-21), menos a evidência do
 * aceite, que ninguém dispensa (RN-77, decisão 8B), e a marca dos que a trilha simplificada dispensa (RN-67, decisão
 * 8A). Cada requisito e cada marca vão uma vez (a anotação de semeado): o requisito novo chega ao fluxo já instalado,
 * e o que o Administrador mudou ou excluiu fica como ele deixou.
 */
final class SementeDosRequisitos
{
    /** Transição => requisitos. */
    private const REQUISITOS = [
        Etapas::TRIAGEM . '>' . Etapas::APRESENTACAO                   => RequisitosDaTriagem::SECOES,
        Etapas::APRESENTACAO . '>' . Etapas::DEMANDAS_IDENTIFICADAS    => RequisitosDaApresentacao::SECOES,
        Etapas::TRIAGEM . '>' . Etapas::NAO_ADERENTE                   => RequisitosDoEncerramento::SECOES,
        Etapas::DEMANDAS_IDENTIFICADAS . '>' . Etapas::DEFINIR_FOMENTO => SolucaoTecnica::SECOES,
        Etapas::DEFINIR_FOMENTO . '>' . Etapas::PROPOSTA_EM_ELABORACAO => RequisitosDoComercial::SECOES,
        Etapas::PROPOSTA_EM_ELABORACAO . '>' . Etapas::EM_AVALIACAO    => RequisitosDaProposta::SECOES,
        Etapas::EM_AVALIACAO . '>' . Etapas::ACEITA                    => RequisitosDoAceite::SECOES,
    ];

    /**
     * Requisito conferido de novo numa transição adiante (PEN-217): o valor por fonte, que se confere na saída de
     * Definir fomento, volta a valer na saída para Aceita, porque a Solução técnica pode mudar o Valor nas etapas 5 e
     * 6 e, na Aceita, o Comercial fica travado (sem ele a passagem à execução, RN-30, nunca completaria).
     */
    private const RECONFERIDOS = [
        Etapas::EM_AVALIACAO . '>' . Etapas::ACEITA => [RequisitosDoComercial::VALOR_POR_FONTE],
    ];

    /**
     * Transição => requisito => o componente que o confere: o Líder com delegação aceita (C14) é da Delegação, e não
     * soma enquanto ela não estiver instalada (decisão 8A).
     */
    private const REQUISITOS_DE_OUTROS = [
        Etapas::TRIAGEM . '>' . Etapas::APRESENTACAO => ['lider_com_delegacao_aceita' => 'com_prometheus_delegacao'],
    ];

    /**
     * Transição => os requisitos sem grupo de dispensa (decisão 8B). No fluxo já instalado, o grupo sai uma vez, só se
     * continua o que a semente gravou (a Coordenação).
     */
    private const SEM_DISPENSA = [
        Etapas::EM_AVALIACAO . '>' . Etapas::ACEITA => [RequisitosDoAceite::EVIDENCIA_DO_ACEITE],
    ];

    /** Transição => os requisitos que a trilha simplificada dispensa. */
    private const DISPENSAVEIS_PELA_TRILHA = [
        Etapas::APRESENTACAO . '>' . Etapas::DEMANDAS_IDENTIFICADAS
            => RequisitosDaApresentacao::DISPENSAVEIS_PELA_TRILHA,
        Etapas::DEMANDAS_IDENTIFICADAS . '>' . Etapas::DEFINIR_FOMENTO
            => SolucaoTecnica::DISPENSAVEIS_PELA_TRILHA,
    ];

    public function __construct(
        private readonly ConfiguracaoService $configuracao,
        private readonly RegrasService $regras,
        private readonly CodigosSemeadosJoomla $marcas
    ) {
    }

    /**
     * @param   array<string, true>  $semeados    Os códigos já semeados.
     * @param   array<string, int>   $transicoes  "de>para" => id da transição do quadro; "*>para", da de exceção.
     */
    public function semear(array $semeados, array $transicoes): void
    {
        foreach (array_merge_recursive(self::proprios(), self::REQUISITOS_DE_OUTROS) as $transicao => $requisitos) {
            $this->semearRequisitos($semeados, $transicoes[$transicao] ?? 0, $transicao, $requisitos);
        }

        foreach (self::DISPENSAVEIS_PELA_TRILHA as $transicao => $codigos) {
            $this->marcarDispensaveis($semeados, $transicoes[$transicao] ?? 0, $transicao, $codigos);
        }

        foreach (self::SEM_DISPENSA as $transicao => $codigos) {
            $this->tirarDispensa($semeados, $transicoes[$transicao] ?? 0, $transicao, $codigos);
        }
    }

    /**
     * @return  array<string, array<string, string>>  Transição => requisito => as Prospecções: os de cada etapa, os
     *                                                reconferidos adiante e os de toda saída sem conversão.
     */
    private static function proprios(): array
    {
        $proprios = array_map(
            fn (array $secoes) => array_fill_keys(array_keys($secoes), ProspeccoesComponent::OPCAO),
            self::REQUISITOS
        );

        foreach (self::RECONFERIDOS as $transicao => $requisitos) {
            $proprios[$transicao] = ($proprios[$transicao] ?? [])
                + array_fill_keys($requisitos, ProspeccoesComponent::OPCAO);
        }

        foreach (self::saidasSemConversao() as $transicao) {
            $proprios[$transicao] = ($proprios[$transicao] ?? [])
                + array_fill_keys(RequisitosDoEncerramento::DA_SAIDA_SEM_CONVERSAO, ProspeccoesComponent::OPCAO);
        }

        return $proprios;
    }

    /**
     * @return  list<string>  Toda saída para Recusada, Desistência ou Não aderente: as do quadro ("de>para") e as de
     *                        exceção ("*>para"), que pedem a causa principal e a data da decisão (RN-21, decisão 3A).
     */
    private static function saidasSemConversao(): array
    {
        $saidas = array_map(fn (string $para) => '*>' . $para, Etapas::SEM_CONVERSAO);

        foreach (Etapas::SAIDAS as $de => $destinos) {
            foreach (array_intersect($destinos, Etapas::SEM_CONVERSAO) as $para) {
                $saidas[] = $de . '>' . $para;
            }
        }

        return $saidas;
    }

    /**
     * @param   array<string, true>    $semeados
     * @param   array<string, string>  $requisitos  Código => componente que o confere.
     */
    private function semearRequisitos(array $semeados, int $transicaoId, string $transicao, array $requisitos): void
    {
        $coordenacao = $this->configuracao->gruposDosPerfis()['coordenacao'];

        foreach ($requisitos as $codigo => $componente) {
            $marca = 'requisito:' . $transicao . '.' . $codigo;

            if (!isset($semeados[$marca]) && $transicaoId > 0) {
                $grupo = \in_array($codigo, self::SEM_DISPENSA[$transicao] ?? [], true) ? 0 : $coordenacao;
                $this->regras->semearRequisito($transicaoId, $codigo, $componente, $grupo);
                $this->marcas->marcar([$marca]);
            }
        }
    }

    /**
     * A marca vai depois do requisito, no novo e no que já existia; daí em diante, fica como o Administrador a deixar.
     *
     * @param   array<string, true>  $semeados
     * @param   list<string>         $codigos
     */
    private function marcarDispensaveis(array $semeados, int $transicaoId, string $transicao, array $codigos): void
    {
        foreach ($codigos as $codigo) {
            $marca = 'trilha:' . $transicao . '.' . $codigo;

            if (!isset($semeados[$marca]) && $transicaoId > 0) {
                $this->regras->marcarDispensavelPelaTrilha($transicaoId, $codigo);
                $this->marcas->marcar([$marca]);
            }
        }
    }

    /**
     * O grupo de dispensa que a semente gravou sai do requisito (no novo, que já nasce sem, nada muda); o que o
     * Administrador mudou fica, e o serviço das Regras registra no log. Uma vez só.
     *
     * @param   array<string, true>  $semeados
     * @param   list<string>         $codigos
     */
    private function tirarDispensa(array $semeados, int $transicaoId, string $transicao, array $codigos): void
    {
        $coordenacao = $this->configuracao->gruposDosPerfis()['coordenacao'];

        foreach ($codigos as $codigo) {
            $marca = 'sem_dispensa:' . $transicao . '.' . $codigo;

            if (!isset($semeados[$marca]) && $transicaoId > 0) {
                $this->regras->tirarGrupoDeDispensa($transicaoId, $codigo, $coordenacao);
                $this->marcas->marcar([$marca]);
            }
        }
    }
}
