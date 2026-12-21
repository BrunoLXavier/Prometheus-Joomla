<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Language\Language;

/**
 * Serviço público das Prospecções (bootComponent('com_prometheus_prospeccoes')), para as Demandas e a Delegação.
 * Quem chama age como o usuário conectado; as recusas saem como \DomainException com a mensagem já traduzida.
 */
interface ProspeccoesService
{
    /**
     * Cria a prospecção em Triagem (RF-PRO-001, RN-04), com as pessoas, se vierem (C02, C09).
     *
     * @param   array{empresa_id: int, porta_entrada: string, lider_id: int, demanda_id?: int,
     *                pessoas?: list<array<string, mixed>>}  $dados  As pessoas como as linhas da seção Pessoas
     *                                                               (colaborador_id ou contato_id, ponto_focal).
     *
     * @return  int  O id da prospecção.
     *
     * @throws  \DomainException  Empresa inativa, sem Líder, sem porta ou pessoa que não pode entrar.
     */
    public function criar(array $dados): int;

    /**
     * Grava o resultado do questionário de qualificação (RF-DEM-014) e avisa quem ouve onPrometheusQualificacaoGravada
     * (o redirecionamento da condução, RF-DEL-009).
     *
     * @param   array<string, mixed>  $resultado  resultado_aderencia, area, areas_apoio (lista), natureza e
     *                                            trl_inicial (int ou null; só entra se a prospecção não tem).
     *
     * @throws  \DomainException  Prospecção encerrada ou aberta por outra pessoa.
     */
    public function qualificar(int $id, array $resultado): void;

    /**
     * @return  array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int, status: string,
     *                etapa: string, area: string, resultado: string, natureza: string, temperatura: string,
     *                abertura: string, situacao: string, encerrada: bool, nomeDoStatus: string}|null  encerrada: num
     *                status final; resultado (domínio resultado_aderencia) e natureza (natureza_servico) da
     *                qualificação; nomeDoStatus no idioma de quem vê.
     */
    public function prospeccao(int $id): ?array;

    /**
     * O nome do status no idioma dado, para o texto que outro componente grava como dado (o motivo automático da
     * Delegação), em vez do nomeDoStatus, que sai no idioma de quem age.
     */
    public function nomeDoStatusEm(string $status, Language $idioma): string;

    /**
     * As prospecções das empresas da mesma raiz do CNPJ da empresa dada (RF-DEM-007, C36), as mais novas primeiro.
     *
     * @return  list<array{id: int, identificacao: string, status: string, nomeDoStatus: string, encerrada: bool,
     *                abertura: string}>
     */
    public function daRaiz(int $empresaId): array;

    /**
     * Troca o Líder (o aceite da delegação, RN-02).
     *
     * @throws  \DomainException  Prospecção encerrada ou aberta por outra pessoa.
     */
    public function trocarLider(int $id, int $colaboradorId): void;

    /**
     * @param   list<int>  $colaboradorIds
     *
     * @return  array<int, int>  Colaborador => prospecções ativas em que é Líder, a partir da Apresentação (RN-78).
     */
    public function cargaDeConducao(array $colaboradorIds): array;

    /**
     * @param   list<int>  $colaboradorIds
     *
     * @return  array<int, int>  Colaborador => prospecções ativas na Aceita de que é o responsável pela execução
     *                           (RN-35), para a carga de execução da Delegação.
     */
    public function cargaDeExecucao(array $colaboradorIds): array;

    /**
     * Se a passagem à execução da prospecção está completa (RN-30): Aceita, com a data de assinatura, o valor por
     * fonte com a soma igual ao Valor e a receita por ano com a soma igual ao valor final. Lê o que está gravado;
     * dentro de uma transação, com o que ela já gravou.
     */
    public function passagemCompleta(int $id): bool;

    /**
     * @return  array{colaboradorId: int, data: string}|null  O responsável pela execução já aceita e a data da
     *          delegação (AAAA-MM-DD, C31); null sem execução aceita.
     */
    public function responsavelPelaExecucao(int $id): ?array;

    /**
     * Grava o responsável pela execução e a data da delegação (C31), com o bloqueio pego e devolvido e a auditoria
     * (o aceite da delegação da execução, RN-35, na transação dele). Na troca do responsável, a linha da trilha é da
     * ação própria, com quem saiu, quem entrou e o motivo (decisões 4C e 5B).
     *
     * @param   string  $data           A data da delegação, AAAA-MM-DD.
     * @param   string  $motivoDaTroca  O motivo da troca do responsável; vazio na primeira delegação.
     *
     * @throws  \DomainException  Prospecção fora da Aceita, passagem incompleta (a mensagem da RN-30), colaborador
     *                            inativo, data inválida ou prospecção aberta por outra pessoa; a mensagem vem
     *                            traduzida.
     */
    public function gravarResponsavelPelaExecucao(
        int $id,
        int $colaboradorId,
        string $data,
        string $motivoDaTroca = ''
    ): void;
}
