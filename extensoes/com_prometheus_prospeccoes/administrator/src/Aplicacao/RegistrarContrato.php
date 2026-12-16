<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ContratoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DataDaDecisao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * O contrato da prospecção Aceita (C29, RN-30), depois da gravação da seção pelo ciclo AdminModel → Table e na mesma
 * transação (a posse foi conferida pelo controlador): a data de assinatura não futura e a receita prevista por ano,
 * cada ano civil uma vez só, com o valor em dinheiro. A soma das receitas contra o valor final não se confere aqui: é
 * da passagem à execução, que o quadro mostra e a delegação da execução exige. A recusa desfaz a gravação.
 */
final class RegistrarContrato
{
    public function __construct(
        private readonly ContratoDaProspeccao $contrato,
        private readonly PortasDaProspeccao $portas
    ) {
    }

    /**
     * @param   array<array-key, mixed>  $linhas  As linhas do subformulário, filtradas: o ano e as partes do valor.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou fora da Aceita, data de assinatura futura, ano repetido
     *                              ou inválido, ou valor que não é dinheiro.
     */
    public function executar(int $id, array $linhas, int $usuarioId): void
    {
        $status = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if ($status !== Etapas::ACEITA) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::SO_NA_ACEITA);
        }

        $passagem = $this->contrato->passagem($id) ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
        DataDaDecisao::conferir($passagem->dataAssinatura, $this->portas->trilha->relogio->agora());

        $antes  = $this->contrato->receitas($id);
        $depois = [];

        foreach ($linhas as $linha) {
            $linha = \is_array($linha) ? $linha : [];
            $ano   = trim((string) ($linha['ano'] ?? ''));

            if (preg_match('/^[12]\d{3}$/', $ano) !== 1 || isset($depois[(int) $ano])) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::RECEITA_INVALIDA);
            }

            $depois[(int) $ano] = $this->dinheiro($linha['valor'] ?? null);
        }

        ksort($depois);
        $this->contrato->gravarReceitas($id, $depois);
        $this->auditar($id, $usuarioId, $antes, $depois);
    }

    /**
     * @throws  ProspeccaoRecusada  Sem valor, negativo ou com valor que não é dinheiro.
     */
    private function dinheiro(mixed $partes): Dinheiro
    {
        try {
            $valor = $this->contrato->dinheiro(\is_array($partes) ? array_map('strval', $partes) : []);
        } catch (\DomainException) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::RECEITA_INVALIDA);
        }

        if (bccomp($valor->valor(), '0', 4) < 0) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::RECEITA_INVALIDA);
        }

        return $valor;
    }

    /**
     * @param   array<int, Dinheiro>  $antes
     * @param   array<int, Dinheiro>  $depois
     */
    private function auditar(int $id, int $usuarioId, array $antes, array $depois): void
    {
        $texto = fn (array $receitas): string => (string) json_encode(array_map(
            fn (Dinheiro $d) => $d->moeda()->codigoIso . ' ' . $d->valor(),
            $receitas
        ), JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT);

        if ($texto($antes) === $texto($depois)) {
            return;
        }

        $this->portas->trilha->auditoria->registrar(
            (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                ->comValores(['receitas' => $texto($antes)], ['receitas' => $texto($depois)])
        );
    }
}
