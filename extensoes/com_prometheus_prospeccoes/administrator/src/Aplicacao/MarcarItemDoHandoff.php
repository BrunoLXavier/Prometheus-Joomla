<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\HandoffDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DataDaDecisao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Handoff;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * Marca um item do checklist de handoff (RN-40, D-15, C31): só na Aceita, um item ativo do domínio item_handoff que
 * ainda não tem marca ativa (o do responsável pela execução não se marca à mão: a delegação aceita o cumpre), com a
 * data (não futura) e uma observação curta, resumo ou link, nunca o documento (RN-51). Quem marcou e quando ficam na
 * marca e na auditoria. A permissão (prometheus.handoff, o Líder só nas suas) o controlador confere; aqui, o
 * bloqueio de quem grava.
 */
final class MarcarItemDoHandoff
{
    /** O tamanho da observação (C31). */
    public const OBSERVACAO_MAXIMA = 2000;

    public function __construct(
        private readonly HandoffDaProspeccao $handoff,
        private readonly PortasDaProspeccao $portas,
        private readonly Bloqueio $bloqueio
    ) {
    }

    /**
     * @param   array{data: string, observacao: string}  $marca  A data, AAAA-MM-DD, e a observação.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou fora da Aceita, item fora do checklist ou já marcado,
     *                              data inválida ou futura, observação longa demais.
     */
    public function executar(int $id, string $item, array $marca, int $usuarioId): void
    {
        $data       = self::data($marca['data']);
        $observacao = trim($marca['observacao']);
        $agora      = $this->portas->trilha->relogio->agora();

        if (mb_strlen($observacao) > self::OBSERVACAO_MAXIMA) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::OBSERVACAO_LONGA);
        }

        if ($item === Handoff::RESPONSAVEL_DELEGADO || !\in_array($item, $this->handoff->itensAtivos(), true)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::ITEM_INVALIDO);
        }

        DataDaDecisao::conferir($data, $agora);
        $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);

        $linha = [
            'data'       => $data,
            'observacao' => $observacao,
            'autor'      => $usuarioId,
            'instante'   => $agora->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ];

        $this->portas->trilha->transacao->executar(fn () => $this->gravar($id, $item, $linha));
    }

    /**
     * @param   array{data: string, observacao: string, autor: int, instante: string}  $linha
     *
     * @throws  ProspeccaoRecusada  Fora da Aceita ou item já marcado.
     */
    private function gravar(int $id, string $item, array $linha): void
    {
        $this->naAceita($id);

        if (isset($this->handoff->marcas($id)[$item])) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::ITEM_JA_MARCADO);
        }

        try {
            $this->handoff->marcar($id, $item, $linha);
        } catch (\DomainException) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::ITEM_JA_MARCADO);
        }

        $this->portas->trilha->auditoria->registrar(
            (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $linha['autor']))
                ->comValores(
                    ['handoff_item' => null, 'handoff_data' => null, 'handoff_observacao' => null],
                    ['handoff_item' => $item, 'handoff_data' => $linha['data'],
                        'handoff_observacao' => $linha['observacao']]
                )
        );
    }

    /**
     * Trava a prospecção e confere que está Aceita (RN-72: o handoff só existe nela).
     *
     * @throws  ProspeccaoRecusada  Inexistente ou fora da Aceita.
     */
    public function naAceita(int $id): void
    {
        $status = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if ($status !== Etapas::ACEITA) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::SO_NA_ACEITA);
        }
    }

    /**
     * @throws  ProspeccaoRecusada  Fora do formato AAAA-MM-DD ou data que não existe.
     */
    private static function data(string $data): string
    {
        $lida = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($data));

        if ($lida === false || $lida->format('Y-m-d') !== trim($data)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::DATA_INVALIDA);
        }

        return $lida->format('Y-m-d');
    }
}
