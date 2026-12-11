<?php

namespace Prometheus\Component\Delegacao\Administrator\Extension;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Delegacao\Administrator\Dominio\Candidato;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O aviso do redirecionamento no alto da ficha (mockup "Redirecionamento na ficha"): a área da qualificação, o Líder
 * e os aptos da área com carga abaixo do limite; "Assumir a condução" só para quem está entre eles.
 */
final class AvisoDoRedirecionamento
{
    public function __construct(private readonly CasosDoComponente $casos)
    {
    }

    /**
     * @param   array<string, mixed>  $sugestao  A linha da sugestão aberta.
     */
    public function html(array $sugestao, ?User $usuario): string
    {
        $area       = (string) $sugestao['area'];
        $vizinhos   = $this->casos->vizinhos();
        $prospeccao = $vizinhos->prospeccao((int) $sugestao['prospeccao_id']);
        $lider      = $prospeccao === null ? null : $vizinhos->colaborador($prospeccao['liderId']);
        $aptos      = $this->aptos($area, (int) ($prospeccao['liderId'] ?? 0));
        $eu         = $usuario === null ? 0 : $vizinhos->doUsuario((int) $usuario->id);
        $assume     = $eu > 0 && isset($aptos[$eu])
            && $usuario->authorise('prometheus.responder', DelegacaoComponent::OPCAO);
        $chave      = $aptos === [] ? 'COM_PROMETHEUS_DELEGACAO_REDIRECIONAMENTO_SEM_APTOS'
            : 'COM_PROMETHEUS_DELEGACAO_REDIRECIONAMENTO';
        $texto      = Text::sprintf(
            $chave,
            htmlspecialchars($this->rotulo($area), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string) ($lider['nome'] ?? ''), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(implode(', ', $aptos), ENT_QUOTES, 'UTF-8')
        );

        return '<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2"'
            . ' role="status"><span>' . $texto . '</span>' . ($assume ? $this->botao((int) $sugestao['id']) : '')
            . '</div>';
    }

    /**
     * @return  array<int, string>  Colaborador => nome, dos aptos da fila da área com carga abaixo do limite.
     */
    private function aptos(string $area, int $liderId): array
    {
        try {
            $fila = $this->casos->filas()->de($area);
        } catch (DelegacaoRecusada) {
            return [];
        }

        $livres = array_filter(
            $fila->candidatos,
            fn (Candidato $c) => $c->colaboradorId !== $liderId && !$c->cheio($fila->limite)
        );

        return array_column(
            array_map(fn (Candidato $c) => [$c->colaboradorId, $fila->nomes[$c->colaboradorId] ?? ''], $livres),
            1,
            0
        );
    }

    private function botao(int $id): string
    {
        return '<form method="post" class="m-0" action="'
            . Route::_('index.php?option=' . DelegacaoComponent::OPCAO . '&task=delegacao.assumir') . '">'
            . '<input type="hidden" name="id" value="' . $id . '">'
            . HTMLHelper::_('form.token')
            . '<button type="submit" class="btn btn-primary">'
            . Text::_('COM_PROMETHEUS_DELEGACAO_ASSUMIR') . '</button></form>';
    }

    private function rotulo(string $area): string
    {
        $fonte = Fontes::dosCampos();

        return $fonte === null ? $area : $fonte->rotulo('area', $area);
    }
}
