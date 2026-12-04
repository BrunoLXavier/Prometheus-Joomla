<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Prometheus\Biblioteca\ExclusaoDefinitiva\RepositorioExcluivel;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Inativacao\RepositorioInativavel;
use Prometheus\Biblioteca\Joomla\Adaptador\RepositorioInativavelJoomla;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Dominio\SituacaoDoContato;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O repositório genérico da biblioteca, com a terceira situação do contato: o anonimizado não se inativa nem se reativa
 * (RD-04); a recusa chega à tela pela mensagem do controlador.
 */
final class RepositorioDeContatosJoomla implements RepositorioInativavel, RepositorioExcluivel
{
    public function __construct(
        private readonly RepositorioInativavelJoomla $base,
        private readonly CadastroDeContatosJoomla $contatos
    ) {
    }

    public function situacao(int $id): Situacao
    {
        $situacao = $this->contatos->situacao($id) ?? throw new RegistroInexistente($id);

        return $situacao === SituacaoDoContato::Anonimizado
            ? throw new ContatoRecusado(ContatoRecusado::ANONIMIZADO)
            : Situacao::from($situacao->value);
    }

    public function protegido(int $id): bool
    {
        return $this->base->protegido($id);
    }

    public function mudarSituacao(int $id, Situacao $s, Motivo $m): void
    {
        $this->base->mudarSituacao($id, $s, $m);
    }

    public function dados(int $id): ?array
    {
        return $this->base->dados($id);
    }

    public function excluir(int $id): void
    {
        $this->base->excluir($id);
    }
}
