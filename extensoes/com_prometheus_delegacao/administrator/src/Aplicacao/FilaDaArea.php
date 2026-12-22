<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Dominio\Candidato;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Delegacao\Administrator\Dominio\SugestaoDaFila;

/**
 * A fila de uma área com a carga de cada um, contra o limite vigente do tipo. Na condução (RN-34, RN-78), a fila de
 * condução, com as prospecções que cada um conduz a partir da Apresentação mais as delegações de condução pendentes;
 * só os ativos e aptos a conduzir. Na execução (RN-35, decisão 4A), o Líder primeiro e depois a fila de execução, com
 * as execuções aceitas mais as pendentes; só os ativos e aptos a executar.
 */
final class FilaDaArea
{
    public function __construct(private readonly PortasDaDelegacao $portas)
    {
    }

    /**
     * @param   int  $liderId        O Líder da prospecção, sugerido primeiro na execução; 0 sem ele.
     * @param   int  $responsavelId  O responsável pela execução já aceita, que a sugestão pula (decisão 7B); 0 sem
     *                               ele.
     *
     * @throws  DelegacaoRecusada  SEM_LIMITE: sem o parâmetro do limite.
     */
    public function de(
        string $area,
        string $tipo = Delegacao::CONDUCAO,
        int $liderId = 0,
        int $responsavelId = 0
    ): SugestaoDaFila {
        $vizinhos = $this->portas->vizinhos;
        $limite   = $vizinhos->regras->limite($tipo)
            ?? throw new DelegacaoRecusada(DelegacaoRecusada::SEM_LIMITE, $tipo);
        $ids      = $vizinhos->colaboradores->fila($area, $tipo);
        $execucao = $tipo === Delegacao::EXECUCAO && $liderId > 0;
        $cargas   = $this->cargas($execucao ? [$liderId, ...$ids] : $ids, false, $tipo);
        $contexto = ['area' => $area, 'tipo' => $tipo, 'cargas' => $cargas];
        $nomes    = [];
        $fila     = [];

        foreach ($ids as $indice => $id) {
            $candidato = $this->candidato($id, $indice + 1, $contexto, $nomes);

            if ($candidato !== null) {
                $fila[] = $candidato;
            }
        }

        if ($tipo !== Delegacao::EXECUCAO) {
            return new SugestaoDaFila($fila, $limite, $nomes);
        }

        $lider = $execucao ? $this->candidato($liderId, 0, $contexto, $nomes) : null;

        return SugestaoDaFila::daExecucao($lider, $fila, $limite, $nomes)->semSugerir($responsavelId);
    }

    /**
     * @return  int  O responsável pela execução já aceita da prospecção, que a sugestão pula (decisão 7B); 0 na
     *               condução ou sem execução aceita.
     */
    public function responsavelAtual(int $prospeccaoId, string $tipo): int
    {
        return $tipo === Delegacao::EXECUCAO
            ? ($this->portas->vizinhos->prospeccoes->responsavelPelaExecucao($prospeccaoId)['colaboradorId'] ?? 0) : 0;
    }

    /**
     * @param   list<int>  $ids     Os colaboradores.
     * @param   bool       $travar  Pendentes lidas travando as linhas (na transação da delegação).
     * @param   string     $tipo    Delegacao::TIPOS.
     *
     * @return  array<int, int>  Colaborador => a carga do tipo.
     */
    public function cargas(array $ids, bool $travar = false, string $tipo = Delegacao::CONDUCAO): array
    {
        if ($ids === []) {
            return [];
        }

        $prospeccoes = $this->portas->vizinhos->prospeccoes;
        $ativas      = $tipo === Delegacao::EXECUCAO
            ? $prospeccoes->cargaDeExecucao($ids) : $prospeccoes->cargaDeConducao($ids);
        $pendentes   = $this->portas->delegacoes->pendentesPara($ids, $travar, $tipo);
        $cargas      = [];

        foreach ($ids as $id) {
            $cargas[$id] = ($ativas[$id] ?? 0) + ($pendentes[$id] ?? 0);
        }

        return $cargas;
    }

    /**
     * @param   array{area: string, tipo: string, cargas: array<int, int>}  $contexto  A fila e as cargas.
     * @param   array<int, string>                                          $nomes     Recebe o nome de quem entra.
     *
     * @return  Candidato|null  O colaborador ativo e apto ao tipo; null fora disso.
     */
    private function candidato(int $id, int $posicao, array $contexto, array &$nomes): ?Candidato
    {
        $colaborador = $this->portas->vizinhos->colaboradores->colaborador($id);
        $apto        = $contexto['tipo'] === Delegacao::EXECUCAO ? 'aptoExecutar' : 'aptoConduzir';

        if ($colaborador === null || $colaborador['situacao'] !== 'ativo' || !$colaborador[$apto]) {
            return null;
        }

        $nomes[$id] = $colaborador['nome'];

        return new Candidato($id, $posicao, $contexto['cargas'][$id] ?? 0, $colaborador['area'] === $contexto['area']);
    }
}
