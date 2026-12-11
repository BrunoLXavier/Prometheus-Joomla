<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\LigacoesDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\GrupoDaPessoa;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * Grava as pessoas ou as empresas vinculadas, quando a seção editada é uma delas, na transação da gravação da seção
 * (o ciclo AdminModel → Table grava os campos da própria prospecção). Cada pessoa é um colaborador ou um contato,
 * uma vez só e nunca o Líder ou o Agente, com o grupo calculado (C02); cada empresa vinculada, uma vez só, nunca a
 * principal, ativa ao entrar e com papel (C10).
 */
final class GravarLigacoes
{
    public function __construct(
        private readonly LigacoesDaProspeccao $ligacoes,
        private readonly PortasDaProspeccao $portas
    ) {
    }

    /**
     * @param   array<array-key, array<string, mixed>>  $linhas  As linhas do subformulário.
     *
     * @throws  ProspeccaoRecusada  Pessoa ou empresa que não pode entrar.
     */
    public function pessoas(int $id, array $linhas, int $usuarioId): void
    {
        $cabeca   = $this->ligacoes->cabeca($id);
        $pessoas  = [];
        $vistas   = [];
        $contatos = array_values(array_filter(array_map(fn ($l) => (int) ($l['contato_id'] ?? 0), $linhas)));
        $deles    = $this->ligacoes->empresasDosContatos($contatos);
        $daProsp  = [$cabeca['empresa'], ...array_column($this->ligacoes->empresas($id), 'empresa')];

        foreach ($linhas as $linha) {
            $colaborador = (int) ($linha['colaborador_id'] ?? 0);
            $contato     = (int) ($linha['contato_id'] ?? 0);
            $chave       = $colaborador > 0 ? 'c' . $colaborador : 'p' . $contato;

            if (
                ($colaborador > 0) === ($contato > 0) || isset($vistas[$chave])
                || ($colaborador > 0 && \in_array($colaborador, [$cabeca['lider'], $cabeca['agente']], true))
            ) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::PESSOA_INVALIDA);
            }

            $vistas[$chave] = true;
            $pessoas[]      = [
                'colaborador' => $colaborador,
                'contato'     => $contato,
                'grupo'       => GrupoDaPessoa::de($colaborador > 0, $deles[$contato] ?? [], $daProsp),
                'pontoFocal'  => !empty($linha['ponto_focal']),
            ];
        }

        $antes = $this->ligacoes->pessoas($id);
        $this->ligacoes->gravarPessoas($id, $pessoas);
        $this->auditar($id, $usuarioId, 'pessoas', [$antes, $pessoas]);
    }

    /**
     * @param   array<array-key, array<string, mixed>>  $linhas  As linhas do subformulário.
     *
     * @throws  ProspeccaoRecusada  Empresa que não pode entrar.
     */
    public function empresas(int $id, array $linhas, int $usuarioId): void
    {
        $principal = $this->ligacoes->cabeca($id)['empresa'];
        $antes     = $this->ligacoes->empresas($id);
        $jaLigadas = array_column($antes, 'empresa');
        $empresas  = [];

        foreach ($linhas as $linha) {
            $empresa = (int) ($linha['empresa_id'] ?? 0);
            $papel   = trim((string) ($linha['papel'] ?? ''));
            $ativa   = \in_array($empresa, $jaLigadas, true)
                || ($this->portas->vizinhos->empresas->empresa($empresa)['ativa'] ?? false);

            if (
                $empresa <= 0 || $empresa === $principal || $papel === '' || !$ativa
                || \in_array($empresa, array_column($empresas, 'empresa'), true)
            ) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::EMPRESA_INVALIDA);
            }

            $empresas[] = ['empresa' => $empresa, 'papel' => $papel];
        }

        $this->ligacoes->gravarEmpresas($id, $empresas);
        $this->auditar($id, $usuarioId, 'empresas', [$antes, $empresas]);
    }

    /**
     * @param   array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}  $mudanca  Antes e depois.
     */
    private function auditar(int $id, int $usuarioId, string $campo, array $mudanca): void
    {
        [$antes, $depois] = $mudanca;

        if ($antes == $depois) {
            return;
        }

        $this->portas->trilha->auditoria->registrar(
            (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                ->comValores(
                    [$campo => json_encode($antes, JSON_UNESCAPED_UNICODE)],
                    [$campo => json_encode($depois, JSON_UNESCAPED_UNICODE)]
                )
        );
    }
}
