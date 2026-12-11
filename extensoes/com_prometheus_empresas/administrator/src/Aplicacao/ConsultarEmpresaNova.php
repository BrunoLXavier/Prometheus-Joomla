<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\AnosDeClienteNovo;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ContratosAnteriores;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ParametroSemVigencia;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ProspeccoesAceitasDaRaiz;
use Prometheus\Component\Empresas\Administrator\Dominio\DataDoContrato;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaNova;

/**
 * Empresa nova (RN-25), calculada na leitura pela raiz do CNPJ, com o período do parâmetro cliente.anos_cliente_novo.
 */
final class ConsultarEmpresaNova
{
    public function __construct(
        private readonly ContratosAnteriores $contratos,
        private readonly ProspeccoesAceitasDaRaiz $prospeccoes,
        private readonly AnosDeClienteNovo $parametro,
        private readonly Relogio $relogio
    ) {
    }

    /**
     * @param   string  $raiz  8 posições.
     *
     * @throws  ParametroSemVigencia  Parâmetro sem vigência.
     */
    public function executar(string $raiz): EmpresaNova
    {
        $anos   = $this->parametro->anos();
        $inicio = EmpresaNova::inicioDoPeriodo(DataDoContrato::hoje($this->relogio->agora()), $anos);

        return EmpresaNova::calcular(
            $this->contratos->datasAtivasDaRaiz($raiz),
            $this->prospeccoes->desde($raiz, $inicio),
            $inicio,
            $anos
        );
    }
}
