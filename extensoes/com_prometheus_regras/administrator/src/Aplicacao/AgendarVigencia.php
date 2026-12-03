<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Biblioteca\Parametro\VigenciaRecusada;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\ParametrosComVigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\ValoresForaDaMoedaBase;
use Prometheus\Component\Regras\Administrator\Dominio\TrocaDaMoedaBase;

/**
 * Nova vigência de um parâmetro (RD-07, RF-REG-001, RF-REG-003): exige o bloqueio de quem agenda, confere o valor pelo
 * tipo do parâmetro e agenda de hoje em diante (Parametro::agendar). O valor de hoje só muda se a vigência começa
 * hoje; a de outro dia fica agendada. A troca da moeda base passa pela trava da RD-15 (TrocaDaMoedaBase). Grava e
 * audita numa só transação.
 */
final class AgendarVigencia
{
    public function __construct(
        private readonly ParametrosComVigencia $parametros,
        private readonly ValoresForaDaMoedaBase $valores,
        private readonly Relogio $relogio,
        private readonly PortasComuns $portas
    ) {
    }

    /**
     * @throws  \DomainException  RegistroInexistente, SemBloqueio, ValorRecusado, VigenciaRecusada,
     *                             TrocaDaMoedaBaseRecusada.
     */
    public function executar(PedidoDeVigencia $pedido): void
    {
        $codigo = $this->parametros->codigoDe($pedido->parametroId);

        $this->portas->bloqueio->exigir($this->portas->contexto, $pedido->parametroId, $pedido->usuarioId);

        $pedida = $pedido->vigencia;
        $valor  = $this->parametros->tipoDe($codigo)->normalizar($pedida->valor);
        $agora  = AgoraEmSegundos::de($this->relogio);
        $antes  = $this->parametros->porCodigo($codigo);
        $this->conferirTrocaDaMoedaBase($codigo, self::valorEm($antes, $agora)['valor'] ?? null, $valor, $pedida);
        $depois = $antes->agendar(new Vigencia($valor, $pedida->inicio, null, $pedida->motivo), $agora);
        $inicio = max($pedida->inicio, $agora);

        $evento = (new EventoDeAuditoria(
            $this->portas->contexto,
            $pedido->parametroId,
            AcaoAuditada::VIGENCIA,
            $pedido->usuarioId
        ))
            ->comValores(self::valorEm($antes, $inicio), ['valor' => $valor, 'inicio' => $inicio->format(DATE_ATOM)])
            ->comMotivo($pedida->motivo);

        $this->portas->transacao->executar(function () use ($depois, $evento): void {
            $this->parametros->gravar($depois);
            $this->portas->auditoria->registrar($evento);
        });
    }

    private function conferirTrocaDaMoedaBase(string $codigo, ?string $vigente, string $nova, Vigencia $pedida): void
    {
        if (!TrocaDaMoedaBase::eTroca($codigo, $vigente, $nova)) {
            return;
        }

        TrocaDaMoedaBase::exigirInicioHoje($pedida->inicio, AgoraEmSegundos::de($this->relogio));
        TrocaDaMoedaBase::exigirSemValores($this->valores->existem((string) $vigente));
    }

    /**
     * @return  array<string, string>  O valor que valeria no início da nova, para o "antes" da auditoria.
     */
    private static function valorEm(Parametro $parametro, \DateTimeImmutable $instante): array
    {
        try {
            return ['valor' => $parametro->valorEm($instante)];
        } catch (VigenciaRecusada) {
            return [];
        }
    }
}
