<?php

namespace Prometheus\Component\Contatos\Administrator\Extension;

/**
 * Serviço público do com_prometheus_contatos para o plg_privacy_prometheus e para a entrega 3, que o alcançam por
 * bootComponent('com_prometheus_contatos') (ADR 0005), sem ler as tabelas. A classe Extension do componente o
 * implementa.
 */
interface ContatosService
{
    /** A conferência prévia de anonimizar: quem age não é o Administrador. */
    public const IMPEDIMENTO_SEM_PERMISSAO = 'sem_permissao';

    /** A conferência prévia de anonimizar: um contato está aberto para edição por outra pessoa. */
    public const IMPEDIMENTO_EM_EDICAO = 'em_edicao';

    /**
     * @return  list<int>  Os contatos com o e-mail, sem diferença de maiúsculas, fora os anonimizados.
     */
    public function porEmail(string $email): array;

    /**
     * Os dados dos contatos, para a exportação do pedido de privacidade (RS-21).
     *
     * @param   list<int>  $ids  Contatos.
     *
     * @return  list<array{id: int, nome: string, email: string, telefone: string, observacoes: string,
     *                     finalidade: string, empresas: list<array{empresa: string, cargo: string}>}>
     *          Finalidade e empresa pelo rótulo no idioma de quem vê; contato que não existe fica de fora.
     */
    public function exportar(array $ids): array;

    /**
     * Anonimiza os contatos (RD-04), como a ação "Anonimizar": só o Administrador; cada um com o bloqueio de quem age,
     * pego e devolvido aqui. O já anonimizado é pulado.
     *
     * @param   list<int>  $ids     Contatos.
     * @param   string     $motivo  Por quê (por exemplo, o número do pedido de privacidade).
     *
     * @return  int  Quantos foram anonimizados agora.
     *
     * @throws  \DomainException   Recusa de um contato (motivo vazio, aberto por outra pessoa, inexistente); os
     *                             anteriores do lote ficam anonimizados.
     * @throws  \RuntimeException  Quem age não é o Administrador.
     */
    public function anonimizar(array $ids, string $motivo): int;

    /**
     * Se anonimizar agora seria recusado, antes de qualquer contato ser tocado (o pedido de remoção da privacidade
     * avisa o Administrador em vez de falhar no meio).
     *
     * @param   list<int>  $ids  Contatos.
     *
     * @return  string|null  IMPEDIMENTO_SEM_PERMISSAO, IMPEDIMENTO_EM_EDICAO ou null se nada impede.
     */
    public function impedimentoParaAnonimizar(array $ids): ?string;

    /**
     * @return  list<array{id: int, nome: string, cargo: string, email: string, situacao: string}>  Os contatos ligados
     *          à empresa, com o cargo nela; o anonimizado vem com o nome "Contato anonimizado nº <id>".
     */
    public function ligadosAEmpresa(int $empresaId): array;

    /**
     * @param   list<int>  $ids  Contatos.
     *
     * @return  array<int, list<array{empresa_id: int, cargo: string}>>  Contato => as empresas dele, com o cargo.
     */
    public function empresasDosContatos(array $ids): array;

    /**
     * @param   list<int>  $ids  Contatos.
     *
     * @return  list<int>  Os que existem e estão ativos (o inativo e o anonimizado ficam de fora).
     */
    public function ativos(array $ids): array;

    /**
     * A retenção das tentativas de confirmar um pedido de privacidade pela página do site (RS-21): apaga as que saíram
     * da janela do limite. Para a rotina diária do plg_system_prometheusficha.
     *
     * @return  int  Quantas apagou.
     *
     * @throws  \RuntimeException  Sem os parâmetros do limite, ou falha do banco.
     */
    public function apagarTentativasVencidas(): int;
}
