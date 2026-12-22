<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RegistroDeFalhas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Temperatura;

/**
 * Calcula e grava a temperatura da prospecção (RN-70, D-28) pelas respostas gravadas e pelos parâmetros que valem
 * agora, com a data e o momento do cálculo e a auditoria do que mudou. Roda na transação de quem chama, que já tem a
 * prospecção travada e a posse dela: ao gravar as respostas e a cada mudança de status, a começar pela ida da Triagem
 * à Apresentação, que fecha o registro da prospecção (atividade 1.7). A tela nunca envia a temperatura.
 */
final class AvaliarTemperatura
{
    /** O momento do cálculo quando as respostas são gravadas. */
    public const RESPOSTAS = 'respostas';

    public function __construct(
        private readonly PortasDaProspeccao $portas,
        private readonly RegistroDeFalhas $falhas
    ) {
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
     * Na mudança de status, na transação dela. Parâmetro fora do formato não segura a prospecção que se encerra nem a
     * exceção ao fluxo: a falha vai para o log e o status muda sem recalcular. Nas outras transições, recusa.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou parâmetro fora do formato numa transição comum.
     */
    public function naMudancaDeStatus(int $id, string $para, int $usuarioId, bool $foraDoQuadro): void
    {
        try {
            $this->executar($id, $para, $usuarioId);
        } catch (ProspeccaoRecusada $e) {
            if ($e->codigo !== ProspeccaoRecusada::REGUA_INVALIDA || !($foraDoQuadro || Etapas::final($para))) {
                throw $e;
            }

            $this->falhas->registrar(
                'temperatura: parâmetros fora do formato; a prospecção ' . $id . ' foi para ' . $para
                . ' sem recalcular'
            );
        }
    }

    /**
     * @param   string  $momento  RESPOSTAS ou o código do status a que a prospecção chegou.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou parâmetro fora do formato.
     */
    public function executar(int $id, string $momento, int $usuarioId): void
    {
        $dados     = $this->portas->prospeccoes->respostasDaTemperatura($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
        $regua     = (new ConsultaDaTemperatura($this->portas->vizinhos->temperatura))->regua();
        $agora     = $this->portas->trilha->relogio->agora();
        $avaliacao = Temperatura::avaliar($dados['respostas'], Temperatura::dias($dados['abertura'], $agora), $regua);
        // O momento ("Avaliada") só se grava na passagem de incompleto a completo (M28): responder de novo uma
        // avaliação completa não o muda. A mudança de status recalcula e grava sempre.
        $mantem    = $momento === self::RESPOSTAS && $avaliacao !== null && $dados['avaliada'];
        $antes     = $this->portas->prospeccoes->gravarTemperatura(
            $id,
            $avaliacao,
            $mantem ? null : $momento,
            $mantem ? null : $agora
        );
        $depois    = [
            'temperatura'        => $avaliacao?->temperatura(),
            'temperatura_pontos' => $avaliacao?->pontos,
        ];

        if (self::mudou($antes, $depois)) {
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria($this->portas->trilha->contexto, $id, self::acao($antes, $depois), $usuarioId))
                    ->comValores($antes, $depois)
            );
        }
    }

    /**
     * A mudança da temperatura vai ao Histórico da ficha, com a de antes e a de depois; o recálculo que muda só os
     * pontos fica só na trilha (decisão 4B).
     *
     * @param   array{temperatura: string|null, temperatura_pontos: string|null}  $antes   Como estava.
     * @param   array{temperatura: string|null, temperatura_pontos: string|null}  $depois  Como ficou.
     */
    private static function acao(array $antes, array $depois): string
    {
        return $antes['temperatura'] !== $depois['temperatura']
            ? AcaoAuditada::MUDANCA_DE_TEMPERATURA : AcaoAuditada::RECALCULO_DA_TEMPERATURA;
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
