<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\DispensasDaEtapa;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\EmpresasDaProspeccao;

/**
 * O que a prospecção pergunta a outros componentes: as dispensas dos requisitos (Regras) e a empresa (Empresas).
 */
final class VizinhosDaProspeccao
{
    public function __construct(
        public readonly DispensasDaEtapa $dispensas,
        public readonly EmpresasDaProspeccao $empresas
    ) {
    }
}
