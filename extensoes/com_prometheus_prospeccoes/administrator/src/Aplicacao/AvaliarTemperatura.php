<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ReguaDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Temperatura;

/**
 * Calcula e grava a temperatura da prospecção (RN-70, D-28) pelas respostas gravadas e pelos parâmetros que valem
 * agora, com a data e o momento do cálculo e a auditoria do que mudou. Roda na transação de quem chama, que já tem a
 * prospecção travada e a posse dela: ao gravar as respostas, ao completar o registro da apresentação e a cada
 * mudança de status. A tela nunca envia a temperatura.
 */
final class AvaliarTemperatura
{
    /** O momento do cálculo quando as respostas são gravadas. */
    public const RESPOSTAS = 'respostas';

    /** O momento do cálculo quando o registro da apresentação se completa. */
    public const REGISTRO = 'registro';

    public function __construct(private readonly PortasDaProspeccao $portas)
    {
    }

    /**
     * Depois da gravação das respostas, na transação dela (a posse foi conferida pelo controlador).
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente, encerrada ou parâmetro fora do formato.
     */
    public function depoisDasRespostas(int $id, int $usuarioId): void
    {
        $status = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if (Etapas::final($status)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::JA_ENCERRADA);
        }

        $this->executar($id, self::RESPOSTAS, $usuarioId);
    }

    /**
     * @param   string  $momento  RESPOSTAS, REGISTRO ou o código do status a que a prospecção chegou.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou parâmetro fora do formato.
     */
    public function executar(int $id, string $momento, int $usuarioId): void
    {
        $dados     = $this->portas->prospeccoes->respostasDaTemperatura($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
        $parametros = $this->portas->vizinhos->temperatura;
        $regua     = ReguaDaTemperatura::dosParametros([
            'minimoQuente'       => $parametros->minimoQuente(),
            'fatorDeTempo'       => $parametros->fatorDeTempo(),
            'pontosDasRespostas' => $parametros->pontosDasRespostas(),
        ]);
        $agora     = $this->portas->trilha->relogio->agora();
        $avaliacao = Temperatura::avaliar($dados['respostas'], Temperatura::dias($dados['abertura'], $agora), $regua);
        $antes     = $this->portas->prospeccoes->gravarTemperatura($id, $avaliacao, $momento, $agora);
        $depois    = [
            'temperatura'        => $avaliacao?->temperatura(),
            'temperatura_pontos' => $avaliacao?->pontos,
        ];

        if (self::mudou($antes, $depois)) {
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores($antes, $depois)
            );
        }
    }

    /**
     * Compara os pontos como número: o banco devolve "10.000" para o "10.000" calculado, mas também "8.000" para 8.
     *
     * @param   array{temperatura: string|null, temperatura_pontos: string|null}  $antes   Como estava.
     * @param   array{temperatura: string|null, temperatura_pontos: string|null}  $depois  Como ficou.
     */
    private static function mudou(array $antes, array $depois): bool
    {
        if ($antes['temperatura'] !== $depois['temperatura']) {
            return true;
        }

        $a = $antes['temperatura_pontos'];
        $d = $depois['temperatura_pontos'];

        return ($a === null) !== ($d === null) || ($a !== null && $d !== null && bccomp($a, $d, 3) !== 0);
    }
}
