<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\FontesDeReceita;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * O valor por fonte de receita do Comercial (C23, RN-28), depois da gravação da seção pelo ciclo AdminModel → Table e
 * na mesma transação (a posse foi conferida pelo controlador): cada fonte uma vez só, do domínio fonte_receita (a que
 * entra agora, ativa; a que já estava fica, mesmo inativada depois), com o valor em dinheiro. A soma não se confere
 * aqui: é requisito da saída da etapa 4. A recusa desfaz a gravação.
 */
final class RegistrarComercial
{
    public function __construct(
        private readonly FontesDeReceita $fontes,
        private readonly PortasDaProspeccao $portas
    ) {
    }

    /**
     * @param   array<array-key, mixed>  $linhas  As linhas do subformulário, filtradas: fonte e as partes do valor.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou encerrada, ou fonte repetida, fora do domínio ou sem
     *                              valor válido.
     */
    public function executar(int $id, array $linhas, int $usuarioId): void
    {
        $status = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if (Etapas::final($status)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::JA_ENCERRADA);
        }

        $antes  = $this->fontes->ativas($id);
        $depois = [];

        foreach ($linhas as $linha) {
            $linha = \is_array($linha) ? $linha : [];
            $fonte = trim((string) ($linha['fonte'] ?? ''));

            if (
                $fonte === '' || isset($depois[$fonte])
                || (!isset($antes[$fonte]) && !$this->fontes->fonteAtiva($fonte))
            ) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::FONTE_INVALIDA);
            }

            $depois[$fonte] = $this->dinheiro($linha['valor'] ?? null);
        }

        $this->fontes->gravar($id, $depois);
        $this->auditar($id, $usuarioId, $antes, $depois);
    }

    /**
     * @throws  ProspeccaoRecusada  Sem valor ou com valor que não é dinheiro.
     */
    private function dinheiro(mixed $partes): Dinheiro
    {
        try {
            return $this->fontes->dinheiro(\is_array($partes) ? array_map('strval', $partes) : []);
        } catch (\DomainException) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::FONTE_INVALIDA);
        }
    }

    /**
     * @param   array<string, Dinheiro>  $antes
     * @param   array<string, Dinheiro>  $depois
     */
    private function auditar(int $id, int $usuarioId, array $antes, array $depois): void
    {
        $texto = function (array $fontes): string {
            ksort($fontes);

            return (string) json_encode(array_map(
                fn (Dinheiro $d) => $d->moeda()->codigoIso . ' ' . $d->valor(),
                $fontes
            ), JSON_UNESCAPED_UNICODE);
        };

        if ($texto($antes) === $texto($depois)) {
            return;
        }

        $this->portas->trilha->auditoria->registrar(
            (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                ->comValores(['fontes' => $texto($antes)], ['fontes' => $texto($depois)])
        );
    }
}
