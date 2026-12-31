<?php

namespace Prometheus\Component\Regras\Administrator\Extension;

/**
 * Serviço público do com_prometheus_regras para a biblioteca, os plugins e os outros componentes, que o alcançam por
 * bootComponent('com_prometheus_regras') (ADR 0005): o valor de hoje de um parâmetro (RD-07, RF-REG-005) e os
 * requisitos de uma transição e as dispensas deles (RF-REG-002, RN-71). A classe Extension do componente o
 * implementa, e também a porta RepositorioDeParametros da biblioteca.
 */
interface RegrasService
{
    /**
     * @param   string  $codigo  Código do parâmetro (por exemplo bloqueio.expira_minutos).
     *
     * @return  string  O valor que vale agora, como gravado (inteiro sem separadores, decimal com ponto).
     *
     * @throws  \DomainException  Parâmetro sem vigência agora (ou que não existe).
     */
    public function valor(string $codigo): string;

    /**
     * @param   int  $transicaoId  Transição do com_workflow (#__workflow_transitions.id).
     *
     * @return  list<array{id: int, codigo: string, componente: string, grupoDispensa: int,
     *                dispensavelPelaTrilha: bool}>  Os requisitos ativos dela, de componentes ligados: o número do
     *          requisito (para dispensar()), o código que o componente confere, o componente, o grupo que pode
     *          dispensar (0: ninguém) e se a trilha simplificada o dispensa (RN-67; quem confere decide se a
     *          prospecção está na trilha).
     */
    public function requisitos(int $transicaoId): array;

    /**
     * @param   int     $transicaoId  Transição do com_workflow.
     * @param   string  $contexto     Contexto do registro (com_prometheus_<capacidade>.<entidade>).
     * @param   int     $registroId   Registro.
     *
     * @return  list<string>  Códigos dos requisitos ativos da transição que têm dispensa ativa para o registro (RN-71,
     *          RF-REG-002). A dispensa vale até encerrar, mesmo que o grupo de dispensa do requisito mude depois.
     */
    public function dispensados(int $transicaoId, string $contexto, int $registroId): array;

    /**
     * Dispensa o requisito para o registro, em nome de quem está conectado (decisão 5B): só quem está no grupo de
     * dispensa do requisito, com motivo, e uma dispensa ativa por registro e requisito. Vale até encerrarDaEtapa().
     *
     * @param   int     $requisitoId  Requisito da transição (o id de requisitos()).
     * @param   string  $contexto     Contexto do registro (com_prometheus_<capacidade>.<entidade>).
     * @param   int     $registroId   Registro.
     * @param   string  $motivo       Por que dispensa.
     *
     * @throws  \DomainException  Recusa (motivo vazio, requisito que não se dispensa, quem não está no grupo,
     *                            dispensa já ativa), com a mensagem já traduzida para a tela.
     */
    public function dispensar(int $requisitoId, string $contexto, int $registroId, string $motivo): void;

    /**
     * @return  bool  Se quem está conectado pode dispensar o requisito: ele está ativo, tem grupo de dispensa e a
     *                pessoa está nesse grupo (para mostrar "Dispensar" só a ela; dispensar() confere de novo).
     */
    public function podeDispensar(int $requisitoId): bool;

    /**
     * @return  bool  Se quem está conectado abre a lista Dispensas: tem core.manage nas Regras ou está no grupo de
     *                dispensa de algum requisito ativo (para o item do menu; o despachante confere de novo).
     */
    public function podeVerAsDispensas(): bool;

    /**
     * Encerra as dispensas ativas do registro, que sai da etapa (decisão 5B), em nome de quem está conectado e com a
     * trilha de cada uma. A transição do componente do registro chama dentro da transação dela.
     *
     * @param   string  $contexto    Contexto do registro.
     * @param   int     $registroId  Registro.
     */
    public function encerrarDaEtapa(string $contexto, int $registroId): void;

    /**
     * Semente de um parâmetro que outro componente lê (RF-REG-005; cada componente semeia os seus), com vigência
     * desde agora. Idempotente pela vigência: parâmetro que já tem vigência fica como o Administrador o deixou. A
     * semente traz o tipo (inteiro, minutos, texto...), o valor como se grava, a regra de origem, a chave do nome, do
     * idioma de quem semeia (COM_PROMETHEUS_<CAPACIDADE>_...), e, no parâmetro de tempo, a unidade (acertarUnidade()).
     *
     * @param   string                                                         $codigo   Código do parâmetro.
     * @param   array{0: string, 1: string, 2: string, 3: string, 4?: string}  $semente  Tipo, valor, regra, nome e
     *                                                                                   unidade.
     *
     * @throws  \RuntimeException  Parâmetro que não gravou.
     */
    public function semearParametro(string $codigo, array $semente): void;

    /**
     * Semente de um requisito de transição que outro componente confere (RN-71; cada componente semeia os seus).
     * Idempotente pelo código na transição: o que já existe, de qualquer situação, fica como o Administrador o deixou.
     *
     * @param   int     $transicaoId    Transição do com_workflow.
     * @param   string  $codigo         Código do requisito no componente.
     * @param   string  $componente     com_prometheus_<capacidade> que confere.
     * @param   int     $grupoDispensa  Grupo que pode dispensar; 0 para nenhum.
     */
    public function semearRequisito(int $transicaoId, string $codigo, string $componente, int $grupoDispensa): void;

    /**
     * Marca o requisito já semeado como dispensável pela trilha simplificada (RN-67, decisão 8A): a semente não muda o
     * que já gravou. Idempotente; chamado uma vez pela semente do componente que confere o requisito, que anota a
     * marca para não refazê-la depois que o Administrador a tirar.
     *
     * @param   int     $transicaoId  Transição do com_workflow.
     * @param   string  $codigo       Código do requisito na transição.
     */
    public function marcarDispensavelPelaTrilha(int $transicaoId, string $codigo): void;

    /**
     * Tira o grupo de dispensa de um requisito já semeado (ninguém mais o dispensa), só se ele continua o que a
     * semente gravou; o grupo que o Administrador mudou fica, com uma linha no log. Idempotente; a dispensa já
     * concedida vale até encerrar. Chamado pelo script do componente que confere o requisito, na atualização.
     *
     * @param   int     $transicaoId   Transição do com_workflow.
     * @param   string  $codigo        Código do requisito na transição.
     * @param   int     $grupoSemeado  O grupo que a semente gravou.
     */
    public function tirarGrupoDeDispensa(int $transicaoId, string $codigo, int $grupoSemeado): void;

    /**
     * Muda o tipo de um parâmetro já semeado (a semente não muda o tipo de quem tem vigência), se as vigências que
     * ainda valem cabem no tipo novo; senão registra no log e deixa como está. Idempotente; as vigências e os valores
     * não mudam. Chamado pelo script do componente dono do parâmetro, na atualização.
     *
     * @param   string  $codigo  Código do parâmetro.
     * @param   string  $tipo    Tipo novo (TipoDoParametro: por exemplo url_https ou limitado).
     */
    public function acertarTipo(string $codigo, string $tipo): void;

    /**
     * Grava a unidade de um parâmetro de tempo (RD-07, decisão 8A), que a tela mostra junto do valor; a semente não
     * muda o que já gravou, por isso o parâmetro já semeado a recebe por aqui. Idempotente e sem auditoria; a unidade
     * que não existe, ou o parâmetro que não existe, vai ao log. Chamado a cada instalação pela semente do componente
     * dono do parâmetro.
     *
     * @param   string  $codigo   Código do parâmetro.
     * @param   string  $unidade  minutos, horas, dias, meses ou anos (UnidadeDoParametro).
     */
    public function acertarUnidade(string $codigo, string $unidade): void;

    /**
     * Marca o parâmetro como de vigência por ano civil, copiada para o ano seguinte pela rotina diária (RN-11, decisão
     * 7D); a tela a mostra só para leitura. Idempotente; chamado pelo script do componente dono do parâmetro.
     *
     * @param   string  $codigo  Código do parâmetro.
     */
    public function marcarRenovacaoAnual(string $codigo): void;

    /**
     * Faz a vigência aberta do parâmetro terminar em 31/12 do ano de hoje (America/Sao_Paulo), só se ela continua como
     * a semente a gravou (o valor semeado, o motivo da semente e sem fim); a que alguém mudou fica, com uma linha no
     * log. Idempotente; chamado pelo script do componente dono do parâmetro, na atualização.
     *
     * @param   string  $codigo  Código do parâmetro.
     * @param   string  $valor   O valor que a semente gravou, como se grava.
     */
    public function encerrarVigenciaDaSemente(string $codigo, string $valor): void;

    /**
     * A rotina diária (o agendador do Joomla, pelo plg_system_prometheusficha): para cada parâmetro com a marca de
     * renovação anual, se nenhuma vigência cobre o 01/01 do ano de $hoje e uma terminou em 31/12 do ano anterior, cria
     * a do ano (01/01 a 31/12, ou até a que alguém já agendou) com o mesmo valor, do Sistema, com o motivo e a
     * auditoria. Idempotente; duas execuções simultâneas não criam duas vigências.
     *
     * @param   \DateTimeImmutable  $hoje  Agora.
     *
     * @return  int  Quantas vigências copiou.
     */
    public function renovarVigenciasAnuais(\DateTimeImmutable $hoje): int;
}
