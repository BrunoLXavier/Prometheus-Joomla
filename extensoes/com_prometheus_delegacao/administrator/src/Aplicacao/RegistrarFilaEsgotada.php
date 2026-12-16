<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * A fila esgotada sem designar (RN-38, RF-DEL-006), na condução ou na execução: com todos da fila com a carga cheia,
 * a gestão registra a decisão (postergar, buscar parceiro: domínio decisao_fila_esgotada) e a justificativa, como
 * exceção. Ninguém é designado e o Líder não muda.
 */
final class RegistrarFilaEsgotada
{
    public function __construct(private readonly PortasDaDelegacao $portas, private readonly FilaDaArea $filas)
    {
    }

    /**
     * @throws  DelegacaoRecusada
     */
    public function executar(
        PedidoDeDelegacao $pedido,
        string $decisao,
        int $usuarioId,
        string $tipo = Delegacao::CONDUCAO
    ): int {
        $prospeccao = ProspeccaoAberta::doTipo($this->portas->vizinhos->prospeccoes, $pedido->prospeccaoId, $tipo);
        $area       = $this->area($pedido, $prospeccao['area'], $tipo);
        $fila       = $this->filas->de($area, $tipo, $prospeccao['liderId']);

        if (!$fila->esgotada()) {
            throw new DelegacaoRecusada(DelegacaoRecusada::FILA_NAO_ESGOTADA);
        }

        if (!$this->portas->vizinhos->regras->decisaoValida($decisao)) {
            throw new DelegacaoRecusada(DelegacaoRecusada::DECISAO_INVALIDA);
        }

        $linha = [
            'prospeccao_id' => $prospeccao['id'],
            'tipo'          => $tipo,
            'area'          => $area,
            'situacao'      => Delegacao::EXCECAO,
            'origem'        => Delegacao::DELEGADA,
            'limite'        => $fila->limite,
            'fila_esgotada' => true,
            'decisao'       => $decisao,
            'justificativa' => Delegacao::texto($pedido->justificativa, DelegacaoRecusada::SEM_JUSTIFICATIVA),
        ];
        $id    = 0;

        $this->portas->trilha->transacao->executar(function () use (&$id, $linha, $usuarioId): void {
            $id = $this->portas->delegacoes->inserir($linha + ['delegado_por' => $usuarioId]);
            $this->portas->trilha->auditar($id, AcaoAuditada::CRIACAO, $usuarioId, [[], $linha]);
        });

        return $id;
    }

    /**
     * A área do pedido ou, sem ela, a da prospecção.
     *
     * @throws  DelegacaoRecusada  SEM_AREA: nenhuma das duas.
     */
    private function area(PedidoDeDelegacao $pedido, string $daProspeccao, string $tipo): string
    {
        $area = $pedido->area !== '' ? $pedido->area : $daProspeccao;

        return $area !== '' ? $area : throw new DelegacaoRecusada(DelegacaoRecusada::SEM_AREA, $tipo);
    }
}
