<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Extension\PermissaoDoEncerrar;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As janelas que gravam e mudam para status final (o aceite e o encerramento sem conversão) pedem a ação "Encerrar a
 * prospecção" e a permissão da transição do status atual ao final, e não o core.edit das outras seções (decisão 10D,
 * RN-21, RN-77): no edit e no save, também pela URL direta e pelo POST forjado. O check-out e o bloqueio são os do
 * ciclo do núcleo.
 */
trait JanelasFinais
{
    /**
     * @param   array<string, mixed>  $data  O registro (o id).
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowEdit($data = [], $key = 'id')
    {
        $secao = $this->secaoPedida();

        if (!self::ehJanelaFinal($secao)) {
            return parent::allowEdit($data, $key);
        }

        return $this->encerra((int) ($data[$key] ?? 0), $secao);
    }

    private static function ehJanelaFinal(string $secao): bool
    {
        return $secao === 'aceite' || $secao === 'encerramento';
    }

    /**
     * Se quem pede abre e grava a janela final: Encerrar a prospecção, a transição no componente e a do status atual
     * da prospecção ao final da janela (a Aceita, ou a saída escolhida no quadro), como o com_workflow a concede.
     */
    private function encerra(int $id, string $secao): bool
    {
        $usuario = $this->app->getIdentity();

        if (
            !$usuario->authorise(PermissaoDoEncerrar::ACAO, $this->option)
            || !$usuario->authorise('core.execute.transition', $this->option)
        ) {
            return false;
        }

        $componente = $this->componente();
        $status     = (string) ($componente->prospeccao($id)['status'] ?? '');
        $fluxo      = $componente->casos()->fluxo();
        $transicao  = $fluxo->transicaoDoQuadro($status, $secao === 'aceite' ? Etapas::ACEITA : $this->paraPedido());

        return $transicao !== null && $fluxo->podeExecutar($transicao, (int) $usuario->id);
    }

    /**
     * Se a janela final se recusa a quem pede: a recusa volta à ficha (secaoRecusada()), sem a lista que o núcleo
     * abriria dentro da janela.
     */
    private function janelaFinalRecusada(int $id, string $secao): bool
    {
        return self::ehJanelaFinal($secao) && !$this->encerra($id, $secao);
    }

    /**
     * Sem Editar, o save() da biblioteca (PosseDaFicha) não retoma a posse vencida, porque o núcleo recusaria; na
     * janela final quem grava pode não ter Editar, e a posse se retoma antes (toda escrita exige o bloqueio).
     */
    private function retomaSemEditar(string $secao): bool
    {
        return self::ehJanelaFinal($secao) && !$this->app->getIdentity()->authorise('core.edit', $this->option);
    }
}
