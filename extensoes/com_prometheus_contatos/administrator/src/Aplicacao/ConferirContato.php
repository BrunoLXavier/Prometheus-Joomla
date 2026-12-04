<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\CadastroDeContatos;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\EmpresasAtivas;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LigacoesDosContatos;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Dominio\DadosDoContato;
use Prometheus\Component\Contatos\Administrator\Dominio\EmpresasDoContato;
use Prometheus\Component\Contatos\Administrator\Dominio\SituacaoDoContato;

/**
 * Antes de gravar um contato (RD-04, manual 7.4): o anonimizado não se edita; nome, finalidade e ao menos e-mail ou
 * telefone; a mesma empresa não se repete; ligação nova só com empresa ativa (a que já estava ligada fica, mesmo que a
 * empresa tenha sido inativada depois).
 */
final class ConferirContato
{
    public function __construct(
        private readonly CadastroDeContatos $contatos,
        private readonly LigacoesDosContatos $ligacoes,
        private readonly EmpresasAtivas $empresas
    ) {
    }

    /**
     * @return  EmpresasDoContato  As empresas do pedido, para gravar depois do contato.
     *
     * @throws  ContatoRecusado  ANONIMIZADO, SEM_NOME, SEM_FINALIDADE, SEM_EMAIL_NEM_TELEFONE, EMPRESA_REPETIDA ou
     *                           EMPRESA_INATIVA.
     */
    public function executar(PedidoDeContato $pedido): EmpresasDoContato
    {
        if ($pedido->id > 0 && $this->contatos->situacao($pedido->id) === SituacaoDoContato::Anonimizado) {
            throw new ContatoRecusado(ContatoRecusado::ANONIMIZADO);
        }

        DadosDoContato::de($pedido->campos);

        $empresas = EmpresasDoContato::de($pedido->empresas);
        $antes    = $pedido->id > 0 ? $this->ligacoes->empresasDe($pedido->id) : EmpresasDoContato::gravadas([]);

        foreach ($empresas->novasEmRelacaoA($antes) as $empresa) {
            if (!$this->empresas->ativa($empresa)) {
                throw new ContatoRecusado(ContatoRecusado::EMPRESA_INATIVA);
            }
        }

        return $empresas;
    }
}
