<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Prometheus\Biblioteca\ExclusaoDefinitiva\RepositorioExcluivel;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Inativacao\RepositorioInativavel;
use Prometheus\Biblioteca\Joomla\Adaptador\RepositorioInativavelJoomla;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Moedas que se inativam e excluem, com a trava da RD-15: a moeda base não sai. Sem a moeda base definida (sem o
 * com_prometheus_regras), qualquer moeda pode ser ela, e todas ficam travadas.
 */
final class RepositorioDeMoedasInativaveis implements RepositorioInativavel, RepositorioExcluivel
{
    public function __construct(
        private readonly RepositorioInativavelJoomla $tabela,
        private readonly RepositorioDeMoedasJoomla $moedas,
        private readonly MoedaBaseJoomla $base
    ) {
    }

    public function situacao(int $id): Situacao
    {
        return $this->tabela->situacao($id);
    }

    public function protegido(int $id): bool
    {
        $codigo = $this->moedas->codigoDe($id) ?? throw new RegistroInexistente($id);
        $base   = $this->base->codigo();

        return $base === null || $base === $codigo;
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
