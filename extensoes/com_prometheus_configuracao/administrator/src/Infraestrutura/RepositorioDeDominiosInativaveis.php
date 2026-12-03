<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Prometheus\Biblioteca\ExclusaoDefinitiva\RepositorioExcluivel;
use Prometheus\Biblioteca\Inativacao\RepositorioInativavel;
use Prometheus\Biblioteca\Joomla\Adaptador\RepositorioInativavelJoomla;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Domínios que se inativam e excluem, com a trava da RD-19: domínio com valor protegido não sai, porque inativo ele
 * tira das listas também os valores de que o código depende.
 */
final class RepositorioDeDominiosInativaveis implements RepositorioInativavel, RepositorioExcluivel
{
    public function __construct(
        private readonly RepositorioInativavelJoomla $tabela,
        private readonly RepositorioDeDominiosJoomla $dominios
    ) {
    }

    public function situacao(int $id): Situacao
    {
        return $this->tabela->situacao($id);
    }

    public function protegido(int $id): bool
    {
        return $this->tabela->protegido($id) || $this->dominios->temValorProtegido($id);
    }

    public function mudarSituacao(int $id, Situacao $s, Motivo $m): void
    {
        $this->tabela->mudarSituacao($id, $s, $m);
    }

    public function dados(int $id): ?array
    {
        return $this->tabela->dados($id);
    }

    public function excluir(int $id): void
    {
        $this->tabela->excluir($id);
    }
}
