<?php

namespace Prometheus\Component\Contatos\Administrator\Dominio;

/**
 * Os dados do contato que as regras exigem (RD-04, manual 7.4): nome, finalidade do tratamento e ao menos e-mail ou
 * telefone. O formato do e-mail o formulário confere.
 */
final class DadosDoContato
{
    /**
     * @param   string  $nome        Nome da pessoa.
     * @param   string  $email       E-mail; vazio se não há.
     * @param   string  $telefone    Telefone; vazio se não há.
     * @param   string  $finalidade  Código da finalidade (domínio finalidade_tratamento).
     *
     * @throws  ContatoRecusado  SEM_NOME, SEM_FINALIDADE ou SEM_EMAIL_NEM_TELEFONE.
     */
    public function __construct(
        public readonly string $nome,
        public readonly string $email,
        public readonly string $telefone,
        public readonly string $finalidade
    ) {
        if (trim($nome) === '') {
            throw new ContatoRecusado(ContatoRecusado::SEM_NOME);
        }

        if (trim($finalidade) === '') {
            throw new ContatoRecusado(ContatoRecusado::SEM_FINALIDADE);
        }

        if (trim($email) === '' && trim($telefone) === '') {
            throw new ContatoRecusado(ContatoRecusado::SEM_EMAIL_NEM_TELEFONE);
        }
    }

    /**
     * @param   array<string, mixed>  $campos  Os campos do formulário (nome, email, telefone, finalidade).
     *
     * @throws  ContatoRecusado
     */
    public static function de(array $campos): self
    {
        return new self(
            (string) ($campos['nome'] ?? ''),
            (string) ($campos['email'] ?? ''),
            (string) ($campos['telefone'] ?? ''),
            (string) ($campos['finalidade'] ?? '')
        );
    }
}
