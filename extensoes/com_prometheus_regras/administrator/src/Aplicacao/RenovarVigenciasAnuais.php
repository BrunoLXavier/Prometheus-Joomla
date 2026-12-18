<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\VigenciasAnuais;
use Prometheus\Component\Regras\Administrator\Dominio\RenovacaoAnual;

/**
 * A rotina diária da renovação anual (RN-11, decisão 7D): para cada parâmetro com a marca, a cópia da vigência que
 * terminou em 31/12 do ano anterior, quando nenhuma cobre o 01/01 de hoje (RenovacaoAnual). Cada parâmetro numa
 * transação, com a releitura travada; a cópia e a auditoria são do Sistema (usuário 0), sem bloqueio de edição, porque
 * ninguém abre a ficha. Idempotente: rodar de novo, ou com a vigência do ano já criada, não muda nada.
 */
final class RenovarVigenciasAnuais
{
    private const SISTEMA = 0;

    public function __construct(
        private readonly VigenciasAnuais $parametros,
        private readonly PortasComuns $portas
    ) {
    }

    /**
     * @param   \DateTimeImmutable  $hoje    Agora.
     * @param   string              $motivo  O motivo da cópia, já com o ano anterior ("Cópia automática da vigência
     *                                       de 2026").
     *
     * @return  int  Quantas vigências copiou.
     */
    public function executar(\DateTimeImmutable $hoje, string $motivo): int
    {
        $copiadas = 0;

        foreach ($this->parametros->codigos() as $codigo) {
            $this->portas->transacao->executar(function () use ($codigo, $hoje, $motivo, &$copiadas): void {
                $id    = $this->parametros->travar($codigo);
                $copia = RenovacaoAnual::copia($this->parametros->parametro($codigo), $hoje, $motivo);

                if ($copia === null) {
                    return;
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
                $copiadas++;
            });
        }

        return $copiadas;
    }
}
