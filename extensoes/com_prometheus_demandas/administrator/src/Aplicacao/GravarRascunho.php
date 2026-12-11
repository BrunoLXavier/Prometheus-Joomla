<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;

/**
 * Grava as perguntas do rascunho (RF-DEM-008): só o rascunho muda, com o bloqueio de edição de quem grava; resultado
 * e papel precisam estar no domínio, e o papel aparece numa pergunta só. A auditoria guarda, antes e depois, cada
 * pergunta que mudou (enunciado, ajuda, papel e opções com os pontos).
 */
final class GravarRascunho
{
    public function __construct(private readonly PortasDaDemanda $portas)
    {
    }

    /**
     * @param   list<Pergunta>  $perguntas
     *
     * @throws  DemandaRecusada  Versão que não é rascunho, ou pergunta que o domínio recusa.
     */
    public function executar(int $id, array $perguntas, int $usuarioId): void
    {
        $trilha = $this->portas->trilha;
        $trilha->bloqueio->exigir(Contextos::VERSAO, $id, $usuarioId);

        $trilha->transacao->executar(function () use ($id, $perguntas, $usuarioId, $trilha): void {
            $antes = $this->rascunho($id);
            $regras = $this->portas->vizinhos->regras;
            $antes->comPerguntas($perguntas)->conferirRascunho(
                fn (string $dimensao, string $resultado) => $regras->aceitaResultado($dimensao, $resultado),
                fn (string $papel) => $regras->aceitaPapel($papel)
            );
            $this->portas->questionario->gravarPerguntas($id, $perguntas, $usuarioId, $trilha->relogio->agora());
            $trilha->auditoria->registrar(
                (new EventoDeAuditoria(Contextos::VERSAO, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores(...self::diferenca($antes->perguntas, $perguntas))
            );
        });
    }

    /**
     * Só as perguntas que mudaram, por posição ("pergunta_N"), antes e depois, cada uma com tudo o que tem; a que
     * saiu fica vazia depois, e a que entrou, vazia antes.
     *
     * @param   list<Pergunta>  $antes
     * @param   list<Pergunta>  $depois
     *
     * @return  array{0: array<string, string>, 1: array<string, string>}
     */
    private static function diferenca(array $antes, array $depois): array
    {
        $dado = fn (array $perguntas) => array_combine(
            array_map(fn (int $i) => 'pergunta_' . ($i + 1), array_keys($perguntas)),
            array_map(
                fn (Pergunta $p) => (string) json_encode($p->comoDado(), JSON_UNESCAPED_UNICODE),
                $perguntas
            )
        );
        $a      = $dado($antes);
        $d      = $dado($depois);
        $mudou  = array_filter(
            array_keys($a + $d),
            fn (string $chave) => ($a[$chave] ?? '') !== ($d[$chave] ?? '')
        );
        $vazias = array_fill_keys($mudou, '');

        return [
            array_intersect_key($a + $vazias, $vazias),
            array_intersect_key($d + $vazias, $vazias),
        ];
    }

    /**
     * @throws  DemandaRecusada  Versão inexistente ou que não é rascunho.
     */
    private function rascunho(int $id): Questionario
    {
        $situacao = $this->portas->questionario->travar($id)
            ?? throw new DemandaRecusada(DemandaRecusada::INEXISTENTE);

        if ($situacao !== Questionario::RASCUNHO) {
            throw new DemandaRecusada(DemandaRecusada::NAO_E_RASCUNHO);
        }

        return $this->portas->questionario->versao($id) ?? throw new DemandaRecusada(DemandaRecusada::INEXISTENTE);
    }
}
