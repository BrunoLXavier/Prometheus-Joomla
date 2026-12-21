<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\ParametrosComVigencia;
use Prometheus\Component\Regras\Administrator\Dominio\Cancelamento;
use Prometheus\Component\Regras\Administrator\Dominio\RenovacaoAnual;

/**
 * Cancela uma vigência agendada antes de ela começar (especificação da entrega 1, Regras): exige o bloqueio de quem
 * cancela e motivo; a vigência fica gravada como cancelada, a anterior volta a valer no lugar dela, e a mudança é
 * auditada. A que já começou não se cancela (Cancelamento). No parâmetro que vale por ano civil, a anterior volta só
 * até 31/12 (decisão 2B), e a cópia automática de 01/01 cobre o ano seguinte.
 */
final class CancelarVigencia
{
    public function __construct(
        private readonly ParametrosComVigencia $parametros,
        private readonly Relogio $relogio,
        private readonly PortasComuns $portas
    ) {
    }

    /**
     * @return  CancelamentoAnual|null  No parâmetro anual, a anterior que vale até 31/12; null nos outros, ou se
     *                                   nenhuma anterior termina em 31/12.
     *
     * @throws  \DomainException  RegistroInexistente, SemBloqueio, MotivoVazio, CancelamentoRecusado.
     */
    public function executar(PedidoDeCancelamento $pedido): ?CancelamentoAnual
    {
        $motivo = new Motivo($pedido->motivo);
        $codigo = $this->parametros->codigoDe($pedido->parametroId);

        $this->portas->bloqueio->exigir($this->portas->contexto, $pedido->parametroId, $pedido->usuarioId);

        $inicio = $this->parametros->inicioDaVigencia($pedido->vigenciaId, $pedido->parametroId);
        $antes  = $this->parametros->porCodigo($codigo);
        $anual  = $this->parametros->renovacaoAnual($codigo);
        $depois = Cancelamento::aplicar($antes, $inicio, AgoraEmSegundos::de($this->relogio), $anual);

        $evento = (new EventoDeAuditoria(
            $this->portas->contexto,
            $pedido->parametroId,
            AcaoAuditada::VIGENCIA,
            $pedido->usuarioId
        ))
            ->comValores(['valor' => $antes->valorEm($inicio), 'inicio' => $inicio->format(DATE_ATOM)], [])
            ->comMotivo($motivo->texto);

        $this->portas->transacao->executar(function () use ($pedido, $motivo, $depois, $evento): void {
            $this->parametros->cancelar($pedido->vigenciaId, $motivo->texto);
            $this->parametros->gravar($depois);
            $this->portas->auditoria->registrar($evento);
        });

        return $anual ? self::anteriorAteOFimDoAno($depois, $inicio) : null;
    }

    private static function anteriorAteOFimDoAno(Parametro $depois, \DateTimeImmutable $inicio): ?CancelamentoAnual
    {
        foreach ($depois->vigencias() as $vigencia) {
            // As vigências não se sobrepõem: a única que começa antes da cancelada e chega ao início dela é a anterior.
            $chega = $vigencia->fim !== null && $vigencia->inicio < $inicio && $vigencia->fim >= $inicio;

            if ($chega && RenovacaoAnual::terminaNoFimDoAno($vigencia)) {
                return new CancelamentoAnual($inicio, $vigencia);
            }
        }

        return null;
    }
}
