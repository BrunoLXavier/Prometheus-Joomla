<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\DispensasDaEtapa;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\EmpresasDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ParametrosDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\PessoasAtivas;

/**
 * O que a prospecção pergunta a outros componentes: as dispensas dos requisitos e os parâmetros da temperatura
 * (Regras), a empresa (Empresas) e se colaboradores e contatos estão ativos (Colaboradores e Contatos).
 */
final class VizinhosDaProspeccao
{
    public function __construct(
        public readonly DispensasDaEtapa $dispensas,
        public readonly EmpresasDaProspeccao $empresas,
        public readonly PessoasAtivas $pessoas,
        public readonly ParametrosDaTemperatura $temperatura
    ) {
    }
}
