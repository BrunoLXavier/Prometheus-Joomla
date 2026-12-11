<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\DispensasDaEtapa;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\EmpresasDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\FluxoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RepositorioDeProspeccoes;

/**
 * As portas de que os casos de uso da prospecção precisam, juntas (objeto nomeado no lugar de muitos parâmetros).
 */
final class PortasDaProspeccao
{
    public function __construct(
        public readonly RepositorioDeProspeccoes $prospeccoes,
        public readonly FluxoDaProspeccao $fluxo,
        public readonly DispensasDaEtapa $dispensas,
        public readonly EmpresasDaProspeccao $empresas,
        public readonly Transacao $transacao,
        public readonly Auditoria $auditoria,
        public readonly Relogio $relogio,
        public readonly string $contexto
    ) {
    }
}
