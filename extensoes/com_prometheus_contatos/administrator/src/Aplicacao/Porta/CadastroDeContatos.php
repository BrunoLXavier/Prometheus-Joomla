<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

use Prometheus\Component\Contatos\Administrator\Dominio\SituacaoDoContato;

/**
 * Porta dos contatos gravados; o adaptador lê e grava o banco.
 */
interface CadastroDeContatos
{
    /**
     * @return  SituacaoDoContato|null  null se o contato não existe.
     */
    public function situacao(int $id): ?SituacaoDoContato;

    /**
     * @return  array<string, string|null>  Os campos que a anonimização apaga, com o valor de agora (nome, email,
     *                                      telefone, observacoes, finalidade, situacao), para o "antes" da trilha.
     */
    public function dadosPessoais(int $id): array;

    /**
     * Troca o nome por "Contato anonimizado nº <id>" (em pt-BR, decisão 7B), apaga e-mail, telefone, observações,
     * finalidade e o motivo da inativação, põe a situação anonimizado e guarda quando, quem e por quê. O caso de uso
     * chama dentro da transação em que audita.
     */
    public function anonimizar(int $id, int $usuarioId, string $motivo): void;
}
