<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\PrazoDoBloqueio;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\VigenciasAnuais;
use Prometheus\Component\Regras\Administrator\Dominio\RenovacaoAnual;

/**
 * A rotina diária da renovação anual (RN-11, decisão 7D): para cada parâmetro com a marca, a cópia da vigência que
 * terminou em 31/12 do ano anterior, quando nenhuma cobre o 01/01 de hoje (RenovacaoAnual). Cada parâmetro numa
 * transação, com a releitura travada; a cópia e a auditoria são do Sistema (usuário 0), que não abre a ficha. O
 * parâmetro aberto para edição por alguém, com o bloqueio ainda valendo (bloqueio.expira_minutos, sinal de vida), fica
 * para a rotina do dia seguinte, que copia do mesmo jeito, desde o 01/01. Idempotente: rodar de novo, ou com a
 * vigência do ano já criada, não muda nada.
 */
final class RenovarVigenciasAnuais
{
    private const SISTEMA = 0;

    private const COPIADA = 'copiada';

    private const PULADA = 'pulada';

    private const NADA = 'nada';

    public function __construct(
        private readonly VigenciasAnuais $parametros,
        private readonly PortasComuns $portas
    ) {
    }

    /**
     * @param   \DateTimeImmutable    $hoje    Agora.
     * @param   string                $motivo  O motivo da cópia, já com o ano anterior ("Cópia automática da
     *                                         vigência de 2026").
     * @param   PrazoDoBloqueio|null  $prazo   O prazo do bloqueio de agora; null se nenhuma posse vence.
     *
     * @return  array{copiadas: int, puladas: list<string>}  Quantas vigências copiou e os códigos dos parâmetros que
     *                                                       estavam abertos para edição.
     */
    public function executar(\DateTimeImmutable $hoje, string $motivo, ?PrazoDoBloqueio $prazo): array
    {
        $resultado = ['copiadas' => 0, 'puladas' => []];

        foreach ($this->parametros->codigos() as $codigo) {
            $desfecho = self::NADA;
            $this->portas->transacao->executar(function () use ($codigo, $hoje, $motivo, $prazo, &$desfecho): void {
                $desfecho = $this->renovar($codigo, $hoje, $motivo, $prazo);
            });

            if ($desfecho === self::COPIADA) {
                $resultado['copiadas']++;
            } elseif ($desfecho === self::PULADA) {
                $resultado['puladas'][] = $codigo;
            }
        }

        return $resultado;
    }

    /**
     * Dentro da transação: trava o parâmetro, confere o bloqueio de edição e copia a vigência que falta.
     *
     * @return  string  COPIADA, PULADA (aberto para edição por alguém) ou NADA.
     */
    private function renovar(string $codigo, \DateTimeImmutable $hoje, string $motivo, ?PrazoDoBloqueio $prazo): string
    {
        $id    = $this->parametros->travar($codigo);
        $posse = $this->portas->bloqueio->de($this->portas->contexto, $id);

        if ($posse !== null && !$prazo?->venceu($posse)) {
            return self::PULADA;
        }

        $copia = RenovacaoAnual::copia($this->parametros->parametro($codigo), $hoje, $motivo);

        if ($copia === null) {
            return self::NADA;
        }

        $this->parametros->acrescentarPeloSistema($id, $copia);
        $this->portas->auditoria->registrar(
            (new EventoDeAuditoria($this->portas->contexto, $id, AcaoAuditada::VIGENCIA, self::SISTEMA))
                ->comValores([], [
                    'valor'  => $copia->valor,
                    'inicio' => $copia->inicio->format(DATE_ATOM),
                    'fim'    => $copia->fim?->format(DATE_ATOM),
                ])
                ->comMotivo($motivo)
        );

        return self::COPIADA;
    }
}
