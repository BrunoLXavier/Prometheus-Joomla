<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Dominio\Candidato;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Delegacao\Administrator\Dominio\SugestaoDaFila;

/**
 * A fila de condução de uma área com a carga de cada um (RN-34, RN-78): as prospecções que ele conduz a partir da
 * Apresentação, mais as delegações pendentes para ele, contra o limite vigente. Só os ativos e aptos a conduzir.
 */
final class FilaDaArea
{
    public function __construct(private readonly PortasDaDelegacao $portas)
    {
    }

    /**
     * @throws  DelegacaoRecusada  SEM_LIMITE: sem o parâmetro do limite.
     */
    public function de(string $area): SugestaoDaFila
    {
        $vizinhos   = $this->portas->vizinhos;
        $limite     = $vizinhos->regras->limite() ?? throw new DelegacaoRecusada(DelegacaoRecusada::SEM_LIMITE);
        $ids        = $vizinhos->colaboradores->fila($area);
        $cargas     = $this->cargas($ids);
        $candidatos = [];
        $nomes      = [];

        foreach ($ids as $indice => $id) {
            $colaborador = $vizinhos->colaboradores->colaborador($id);

            if ($colaborador !== null && $colaborador['situacao'] === 'ativo' && $colaborador['aptoConduzir']) {
                $nomes[$id]   = $colaborador['nome'];
                $candidatos[] = new Candidato(
                    $id,
                    $indice + 1,
                    $cargas[$id] ?? 0,
                    $colaborador['area'] === $area
                );
            }
        }

        return new SugestaoDaFila($candidatos, $limite, $nomes);
    }

    /**
     * @param   list<int>  $ids     Os colaboradores.
     * @param   bool       $travar  Pendentes lidas travando as linhas (na transação da delegação).
     *
     * @return  array<int, int>  Colaborador => a carga de condução.
     */
    public function cargas(array $ids, bool $travar = false): array
    {
        if ($ids === []) {
            return [];
        }

        $conducao  = $this->portas->vizinhos->prospeccoes->cargaDeConducao($ids);
        $pendentes = $this->portas->delegacoes->pendentesPara($ids, $travar);
        $cargas    = [];

        foreach ($ids as $id) {
            $cargas[$id] = ($conducao[$id] ?? 0) + ($pendentes[$id] ?? 0);
        }

        return $cargas;
    }
}
