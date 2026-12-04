<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

use Prometheus\Component\Contatos\Administrator\Dominio\EmpresasDoContato;

/**
 * Porta das ligações do contato com as empresas (tabela contato_empresa), com o cargo em cada uma.
 */
interface LigacoesDosContatos
{
    public function empresasDe(int $contatoId): EmpresasDoContato;

    /**
     * Troca as ligações do contato pelas dadas.
     */
    public function substituir(int $contatoId, EmpresasDoContato $empresas): void;

    /**
     * Apaga o cargo de todas as ligações do contato; as ligações ficam (anonimização, RD-04).
     */
    public function limparCargos(int $contatoId): void;
}
