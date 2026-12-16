<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * A Solução técnica (RN-62, RN-65), depois da gravação da seção pelo ciclo AdminModel → Table e na mesma transação
 * (a posse foi conferida pelo controlador): recusa a faixa máxima abaixo da mínima, comparadas na moeda base pela
 * cotação gravada (RD-18), e a data da apresentação formal futura. A recusa desfaz a gravação.
 */
final class RegistrarEstimativa
{
    public function __construct(private readonly PortasDaProspeccao $portas)
    {
    }

    /**
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou encerrada, faixa invertida ou data futura.
     */
    public function executar(int $id): void
    {
        $prospeccoes = $this->portas->prospeccoes;
        $status      = $prospeccoes->travar($id) ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if (Etapas::final($status)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::JA_ENCERRADA);
        }

        $foto = $prospeccoes->foto($id) ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
        $foto->solucaoTecnica?->conferir($this->portas->trilha->relogio->agora());
    }
}
