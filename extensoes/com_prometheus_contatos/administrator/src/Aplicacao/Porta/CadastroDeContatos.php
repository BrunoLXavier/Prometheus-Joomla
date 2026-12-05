<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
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
     * "Contato anonimizado nº <id>", sempre em pt-BR (decisão 7B). O caso de uso o pede antes da transação.
     *
     * @throws  ContatoRecusado  NOME_ANONIMIZADO, se o texto em pt-BR não carregar (nunca se grava a chave crua).
     */
    public function nomeAnonimizado(int $id): string;

    /**
     * Troca o nome pelo $nome (nomeAnonimizado()), apaga e-mail, telefone, observações, finalidade e o motivo da
     * inativação, põe a situação anonimizado e guarda quando, quem e por quê. O caso de uso chama dentro da transação
     * em que audita.
     */
    public function anonimizar(int $id, int $usuarioId, string $motivo, string $nome): void;
}
