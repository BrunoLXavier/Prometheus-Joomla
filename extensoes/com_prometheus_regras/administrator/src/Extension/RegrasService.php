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
     * @return  list<array{codigo: string, componente: string, grupoDispensa: int}>  Os requisitos ativos dela, de
     *          componentes ligados: o código que o componente confere, o componente e o grupo que pode dispensar (0:
     *          ninguém).
     */
    public function requisitos(int $transicaoId): array;

    /**
     * @param   int     $transicaoId  Transição do com_workflow.
     * @param   string  $contexto     Contexto do registro (com_prometheus_<capacidade>.<entidade>).
     * @param   int     $registroId   Registro.
     *
     * @return  list<string>  Códigos dos requisitos ativos da transição que têm dispensa ativa para o registro (RN-71,
     *          RF-REG-002). Requisito sem grupo que possa dispensar não entra, mesmo com dispensa gravada.
     */
    public function dispensados(int $transicaoId, string $contexto, int $registroId): array;

    /**
     * Semente de um parâmetro que outro componente lê (RF-REG-005; cada componente semeia os seus), com vigência
     * desde agora. Idempotente pela vigência: parâmetro que já tem vigência fica como o Administrador o deixou.
     *
     * @param   string                                             $codigo   Código do parâmetro.
     * @param   array{0: string, 1: string, 2: string, 3: string}  $semente  Tipo (inteiro, minutos, texto...), valor
     *                                                                       como se grava, regra de origem e a chave
     *                                                                       do nome, do idioma de quem semeia
     *                                                                       (COM_PROMETHEUS_<CAPACIDADE>_...).
     *
     * @throws  \RuntimeException  Parâmetro que não gravou.
     */
    public function semearParametro(string $codigo, array $semente): void;
}
