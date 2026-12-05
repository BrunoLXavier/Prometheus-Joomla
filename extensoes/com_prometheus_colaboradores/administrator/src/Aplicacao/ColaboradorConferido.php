<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Component\Colaboradores\Administrator\Dominio\AreasDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\DadosDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ListaLivre;

/**
 * O colaborador conferido, pronto para gravar: os dados (com o nome da conta, se há conta) e o perfil.
 */
final class ColaboradorConferido
{
    public function __construct(
        public readonly DadosDoColaborador $dados,
        public readonly AreasDoColaborador $areas,
        public readonly ListaLivre $competencias,
        public readonly ListaLivre $setores
    ) {
    }
}
