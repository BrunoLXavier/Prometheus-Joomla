<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

/**
 * Quem pode entrar na prospecção como Líder ou pessoa: os colaboradores e os contatos que existem e estão ativos,
 * lidos dos cadastros deles. O campo de relação só oferece ativos, mas o servidor não confia no que vem do POST.
 */
interface PessoasAtivas
{
    /**
     * @param   list<int>  $ids  Colaboradores.
     *
     * @return  list<int>  Os que existem e estão ativos.
     */
    public function colaboradores(array $ids): array;

    /**
     * @param   list<int>  $ids  Contatos.
     *
     * @return  list<int>  Os que existem e estão ativos (o anonimizado não está).
     */
    public function contatos(array $ids): array;
}
