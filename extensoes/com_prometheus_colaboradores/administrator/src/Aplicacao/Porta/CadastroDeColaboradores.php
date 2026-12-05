<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta;

use Prometheus\Component\Colaboradores\Administrator\Dominio\AreasDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ColaboradorRecusado;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ListaLivre;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PerfilDoColaborador;

/**
 * Porta do cadastro dos colaboradores e das contas de acesso (usuários do Joomla).
 */
interface CadastroDeColaboradores
{
    /**
     * @return  string|null  ativo ou inativo; null se o colaborador não existe.
     */
    public function situacao(int $id): ?string;

    /**
     * @return  int  A conta de acesso gravada (0: sem conta, ou colaborador novo).
     */
    public function contaDe(int $id): int;

    /**
     * @return  string|null  O nome do usuário do Joomla; null se a conta não existe.
     */
    public function nomeDaConta(int $usuarioId): ?string;

    /**
     * @return  bool  Se a conta é de uso interno: ativa, de grupo que entra na administração e fora do grupo Empresa /
     *                Parceiro convidado.
     */
    public function contaInterna(int $usuarioId): bool;

    /**
     * @return  bool  Se outro colaborador já está ligado a essa conta.
     */
    public function contaEmUso(int $usuarioId, int $outroQue): bool;

    /**
     * @return  PerfilDoColaborador|null  Situação, aptidões e áreas como estão gravadas; null se não existe.
     */
    public function perfil(int $id): ?PerfilDoColaborador;

    public function areasDe(int $id): AreasDoColaborador;

    public function competenciasDe(int $id): ListaLivre;

    public function setoresDe(int $id): ListaLivre;

    /**
     * Troca as áreas, as competências e os setores do colaborador pelos dados.
     *
     * @throws  ColaboradorRecusado  COMPETENCIA_REPETIDA: duas competências que o banco considera iguais.
     */
    public function substituirPerfil(
        int $id,
        AreasDoColaborador $areas,
        ListaLivre $competencias,
        ListaLivre $setores
    ): void;
}
