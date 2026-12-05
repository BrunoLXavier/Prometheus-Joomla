<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CadastroDeColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\Fila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaReservada;

/**
 * Põe o colaborador nas filas em que o cadastro dele manda estar e o tira das outras (RN-37, manual 7.2.16, regra 4):
 * entra no fim, sai e as posições se recompactam. Cada fila mudada é auditada com a ordem antes e depois. Se uma das
 * filas a mudar está reservada por outra pessoa, nada muda (ponto de atenção 5). Quem chama abre a transação em que o
 * colaborador foi gravado: a recusa desfaz tudo.
 */
final class SincronizarFilas
{
    public function __construct(
        private readonly CadastroDeColaboradores $cadastro,
        private readonly PortasDasFilas $portas
    ) {
    }

    /**
     * @throws  FilaReservada
     */
    public function executar(int $colaboradorId, int $usuarioId): void
    {
        $this->aplicar($colaboradorId, $this->cadastro->perfil($colaboradorId)?->filas() ?? [], $usuarioId);
    }

    /**
     * Antes da exclusão definitiva: sai de todas as filas.
     *
     * @throws  FilaReservada
     */
    public function retirarDeTodas(int $colaboradorId, int $usuarioId): void
    {
        $this->aplicar($colaboradorId, [], $usuarioId);
    }

    /**
     * @param   array<string, ChaveDaFila>  $esperadas  As filas em que ele deve ficar.
     *
     * @throws  FilaReservada
     */
    private function aplicar(int $colaboradorId, array $esperadas, int $usuarioId): void
    {
        $atuais   = $this->portas->filas->filasDe($colaboradorId);
        $mudancas = [];

        foreach (array_diff_key($atuais, $esperadas) as $chave) {
            $mudancas[] = [$this->portas->filas->fila($chave), false];
        }

        foreach (array_diff_key($esperadas, $atuais) as $chave) {
            $mudancas[] = [$this->portas->filas->fila($chave), true];
        }

        // Todas conferidas antes de mudar a primeira.
        foreach ($mudancas as [$fila]) {
            $this->portas->reserva->conferirLivre($fila, $usuarioId);
        }

        foreach ($mudancas as [$fila, $entra]) {
            $nova = $entra
                ? $fila->comEntrada($colaboradorId, $this->portas->relogio->agora())
                : $fila->semSaida($colaboradorId);
            $this->portas->filas->gravar($nova);
            $acao = $entra ? AcaoAuditada::ENTRADA_NA_FILA : AcaoAuditada::SAIDA_DA_FILA;
            $this->auditar($fila, $nova, $acao, $usuarioId);
        }
    }

    private function auditar(Fila $antes, Fila $depois, string $acao, int $usuarioId): void
    {
        $ordem = new OrdemComoTexto($this->cadastro);

        $this->portas->auditoria->registrar(
            (new EventoDeAuditoria($this->portas->reserva->contexto, $antes->id, $acao, $usuarioId))
                ->comValores(['ordem' => $ordem->de($antes)], ['ordem' => $ordem->de($depois)])
        );
    }
}
