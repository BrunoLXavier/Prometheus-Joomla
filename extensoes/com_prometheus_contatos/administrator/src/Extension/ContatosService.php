<?php

namespace Prometheus\Component\Contatos\Administrator\Extension;

/**
 * Serviço público do com_prometheus_contatos para o plg_privacy_prometheus e para a entrega 3, que o alcançam por
 * bootComponent('com_prometheus_contatos') (ADR 0005), sem ler as tabelas. A classe Extension do componente o
 * implementa.
 */
interface ContatosService
{
    /**
     * @return  list<int>  Os contatos com o e-mail, sem diferença de maiúsculas, fora os anonimizados.
     */
    public function porEmail(string $email): array;

    /**
     * Os dados dos contatos, para a exportação do pedido de privacidade (RS-21).
     *
     * @param   list<int>  $ids  Contatos.
     *
     * @return  list<array{id: int, nome: string, email: string, telefone: string, finalidade: string,
     *                     empresas: list<array{empresa: string, cargo: string}>}>  Finalidade e empresa pelo rótulo
     *          no idioma de quem vê; contato que não existe fica de fora.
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
     * @return  list<array{id: int, nome: string, cargo: string, email: string, situacao: string}>  Os contatos ligados
     *          à empresa, com o cargo nela; o anonimizado vem com o nome "Contato anonimizado nº <id>".
     */
    public function ligadosAEmpresa(int $empresaId): array;
}
