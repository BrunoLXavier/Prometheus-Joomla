<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\EmpresasAtivas;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LigacoesDosContatos;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;

/**
 * Antes de reativar um contato (especificação da entrega 2): o contato ligado só a empresas inativas não se reativa.
 * Contato sem empresa passa; o anonimizado o caso de uso comum recusa.
 */
final class ConferirReativacaoDoContato
{
    public function __construct(
        private readonly LigacoesDosContatos $ligacoes,
        private readonly EmpresasAtivas $empresas
    ) {
    }

    /**
     * @throws  ContatoRecusado  SO_EMPRESAS_INATIVAS.
     */
    public function executar(int $contatoId): void
    {
        $empresas = array_keys($this->ligacoes->empresasDe($contatoId)->cargos);

        if ($empresas === []) {
            return;
        }

        foreach ($empresas as $empresa) {
            if ($this->empresas->ativa($empresa)) {
                return;
            }
        }

        throw new ContatoRecusado(ContatoRecusado::SO_EMPRESAS_INATIVAS);
    }
}
