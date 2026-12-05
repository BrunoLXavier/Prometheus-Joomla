<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CadastroDeColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\ValoresAtivos;
use Prometheus\Component\Colaboradores\Administrator\Dominio\AreasDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ColaboradorRecusado;
use Prometheus\Component\Colaboradores\Administrator\Dominio\DadosDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaReservada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ListaLivre;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PerfilDoColaborador;

/**
 * Antes de gravar um colaborador (RF-ORG-003, D-18, C34, decisão 2A): o inativo não se edita; só o Administrador muda
 * a conta de acesso, que existe e não é de outro colaborador; o nome vem da conta, ou é digitado sem ela; quem é apto
 * precisa da conta; uma área principal, sem repetir; área e setor novos só com valor ativo do domínio; e nenhuma fila
 * que a gravação mudaria está reservada por outra pessoa (ponto de atenção 5).
 */
final class ConferirColaborador
{
    public const DOMINIO_AREA  = 'area';
    public const DOMINIO_SETOR = 'segmento_cnae';

    /** Limites das listas: quantos itens e o tamanho de cada um. */
    private const COMPETENCIAS = [50, 100];
    private const SETORES      = [21, 100];

    public function __construct(
        private readonly CadastroDeColaboradores $cadastro,
        private readonly ValoresAtivos $valores,
        private readonly PortasDasFilas $filas
    ) {
    }

    /**
     * @throws  ColaboradorRecusado | FilaReservada
     */
    public function executar(PedidoDeColaborador $pedido, int $usuarioId): ColaboradorConferido
    {
        $situacao = $pedido->id > 0 ? $this->cadastro->situacao($pedido->id) : 'ativo';

        if ($situacao === 'inativo') {
            throw new ColaboradorRecusado(ColaboradorRecusado::INATIVO);
        }

        $conta = $this->conta($pedido);
        $nome  = $conta > 0 ? $this->cadastro->nomeDaConta($conta) : ($pedido->campos['nome'] ?? '');
        $dados = DadosDoColaborador::de([
            'nome'     => (string) $nome,
            'conta'    => $conta,
            'conduzir' => (int) ($pedido->campos['apto_conduzir'] ?? 0) === 1,
            'executar' => (int) ($pedido->campos['apto_executar'] ?? 0) === 1,
        ]);

        $conferido = new ColaboradorConferido(
            $dados,
            AreasDoColaborador::de((array) ($pedido->perfil['areas'] ?? [])),
            ListaLivre::de((array) ($pedido->perfil['competencias'] ?? []), ...self::COMPETENCIAS),
            ListaLivre::de((array) ($pedido->perfil['setores'] ?? []), ...self::SETORES)
        );

        $this->conferirDominios($pedido->id, $conferido);
        $this->conferirFilas($pedido->id, new PerfilDoColaborador(
            $situacao === 'ativo',
            $dados->aptoConduzir,
            $dados->aptoExecutar,
            $conferido->areas
        ), $usuarioId);

        return $conferido;
    }

    /**
     * A conta já gravada continua aceita, mesmo que tenha deixado de ser interna (bloqueada, por exemplo).
     *
     * @throws  ColaboradorRecusado  CONTA_SO_ADMINISTRADOR ou a recusa da conta nova (conferirContaNova()).
     */
    private function conta(PedidoDeColaborador $pedido): int
    {
        $antes = $pedido->id > 0 ? $this->cadastro->contaDe($pedido->id) : 0;
        $conta = \array_key_exists('usuario_id', $pedido->campos) ? (int) $pedido->campos['usuario_id'] : $antes;

        if ($conta === $antes) {
            return $conta;
        }

        if (!$pedido->podeLigarConta) {
            throw new ColaboradorRecusado(ColaboradorRecusado::CONTA_SO_ADMINISTRADOR);
        }

        if ($conta > 0) {
            $this->conferirContaNova($conta, $pedido->id);
        }

        return $conta;
    }

    /**
     * @throws  ColaboradorRecusado  CONTA_INEXISTENTE, CONTA_NAO_INTERNA ou CONTA_EM_USO.
     */
    private function conferirContaNova(int $conta, int $id): void
    {
        $recusa = match (true) {
            $this->cadastro->nomeDaConta($conta) === null => ColaboradorRecusado::CONTA_INEXISTENTE,
            !$this->cadastro->contaInterna($conta)        => ColaboradorRecusado::CONTA_NAO_INTERNA,
            $this->cadastro->contaEmUso($conta, $id)      => ColaboradorRecusado::CONTA_EM_USO,
            default                                       => null,
        };

        if ($recusa !== null) {
            throw new ColaboradorRecusado($recusa);
        }
    }

    /**
     * Área e setor que o colaborador já tinha continuam, mesmo que o valor tenha sido inativado depois.
     *
     * @throws  ColaboradorRecusado  AREA_FORA_DO_DOMINIO ou SETOR_FORA_DO_DOMINIO.
     */
    private function conferirDominios(int $id, ColaboradorConferido $conferido): void
    {
        $areas    = ListaLivre::gravada($conferido->areas->codigos());
        $antes    = ListaLivre::gravada($id > 0 ? $this->cadastro->areasDe($id)->codigos() : []);
        $setores  = $id > 0 ? $this->cadastro->setoresDe($id) : ListaLivre::gravada([]);
        $conferir = [
            ColaboradorRecusado::AREA_FORA_DO_DOMINIO  => [self::DOMINIO_AREA, $areas->novosEmRelacaoA($antes)],
            ColaboradorRecusado::SETOR_FORA_DO_DOMINIO => [
                self::DOMINIO_SETOR,
                $conferido->setores->novosEmRelacaoA($setores),
            ],
        ];

        foreach ($conferir as $recusa => [$dominio, $novos]) {
            foreach ($novos as $codigo) {
                if (!$this->valores->ativo($dominio, $codigo)) {
                    throw new ColaboradorRecusado($recusa);
                }
            }
        }
    }

    /**
     * @throws  FilaReservada
     */
    private function conferirFilas(int $id, PerfilDoColaborador $perfil, int $usuarioId): void
    {
        $esperadas = $perfil->filas();
        $atuais    = $id > 0 ? $this->filas->filas->filasDe($id) : [];

        foreach (array_diff_key($esperadas, $atuais) + array_diff_key($atuais, $esperadas) as $chave) {
            // A fila que ainda não existe (área nova) não tem reserva: só a gravação a cria, na transação.
            $fila = $this->filas->filas->existente($chave);

            if ($fila !== null) {
                $this->filas->reserva->conferirLivre($fila, $usuarioId);
            }
        }
    }
}
