<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\RequisitosDaTransicaoEvent;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\FluxoJoomla;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O quadro da etapa atual (RF-PRO-014, RF-PRO-007): os requisitos da transição para a próxima etapa, cumpridos,
 * pendentes ou dispensados, perguntados a todos os componentes pelo mesmo evento da conferência (RN-71), e as
 * transições que saem do status atual.
 */
final class QuadroDaEtapa
{
    public function __construct(private readonly DatabaseDriver $db, private readonly ?RegrasService $regras)
    {
    }

    /**
     * @return  array{proximo: ?string, principal: int, itens: list<array<string, mixed>>, outras: list<array{id: int,
     *                titulo: string, para: string}>, semConferencia: list<string>}
     */
    public function de(int $id, string $status): array
    {
        $transicoes = $this->transicoesDe($status);
        $proximo    = Etapas::proximo($status);
        $principal  = 0;
        $outras     = [];

        foreach ($transicoes as $transicao) {
            if ($transicao['para'] === $proximo) {
                $principal = $transicao['id'];
            } else {
                $outras[] = $transicao;
            }
        }

        [$itens, $semConferencia] = $principal > 0 ? $this->itens($id, $principal) : [[], []];

        return [
            'proximo'        => $proximo,
            'principal'      => $principal,
            'itens'          => $itens,
            'outras'         => $outras,
            'semConferencia' => $semConferencia,
        ];
    }

    /**
     * @return  array{0: list<array<string, mixed>>, 1: list<string>}  Os itens e os componentes sem conferência.
     */
    private function itens(int $id, int $transicao): array
    {
        if ($this->regras === null) {
            return [[], ['com_prometheus_regras']];
        }

        $requisitos  = $this->regras->requisitos($transicao);
        $dispensados = $this->regras->dispensados($transicao, Contexto::PROSPECCOES_PROSPECCAO, $id);
        $evento      = $this->perguntar($id, $transicao, $requisitos, $dispensados);
        $respostas   = [];

        foreach ($evento->getArgument('result', []) as $resposta) {
            $respostas[$resposta->codigo] = $resposta;
        }

        $itens = [];

        foreach ($requisitos as $r) {
            $resposta = $respostas[$r['codigo']] ?? null;
            $itens[]  = [
                'codigo'        => $r['codigo'],
                'requisito'     => $r['id'],
                'descricao'     => $resposta->descricao ?? Text::sprintf(
                    'COM_PROMETHEUS_PROSPECCOES_QUADRO_SEM_RESPOSTA',
                    $r['codigo']
                ),
                'cumprido'      => (bool) $resposta?->cumprido,
                'dispensado'    => \in_array($r['codigo'], $dispensados, true),
                'podeDispensar' => $this->regras->podeDispensar($r['id']),
                'secao'         => ProspeccoesComponent::SECOES_DOS_REQUISITOS[$r['codigo']] ?? '',
                'link'          => $resposta->link ?? '',
            ];
        }

        return [$itens, $evento->passouPelaPonte() ? $evento->semConferencia() : ['plg_system_prometheusficha']];
    }

    /**
     * Pergunta aos componentes os requisitos que não foram dispensados.
     *
     * @param   list<array{id: int, codigo: string, componente: string}>  $requisitos   Os requisitos da transição.
     * @param   list<string>                                              $dispensados  Os códigos dispensados.
     */
    private function perguntar(
        int $id,
        int $transicao,
        array $requisitos,
        array $dispensados
    ): RequisitosDaTransicaoEvent {
        $pedidos = array_map(
            fn (array $r) => ['codigo' => $r['codigo'], 'componente' => $r['componente']],
            array_filter($requisitos, fn (array $r) => !\in_array($r['codigo'], $dispensados, true))
        );
        $evento  = new RequisitosDaTransicaoEvent(
            Contexto::PROSPECCOES_PROSPECCAO,
            $id,
            $transicao,
            array_values($pedidos)
        );
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento;
    }

    /**
     * @return  list<array{id: int, titulo: string, para: string}>  As transições do quadro que saem do status.
     */
    private function transicoesDe(string $status): array
    {
        $db       = $this->db;
        $contexto = Contexto::PROSPECCOES_PROSPECCAO;
        $titulo   = FluxoJoomla::PREFIXO_DO_STATUS . strtoupper($status);
        $ligada   = 1;
        $linhas   = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['t.id', 't.title']))
                ->select($db->quoteName('para.title', 'para'))
                ->from($db->quoteName('#__workflow_transitions', 't'))
                ->join('INNER', $db->quoteName('#__workflows', 'w'), $db->quoteName('w.id') . ' = '
                    . $db->quoteName('t.workflow_id'))
                ->join('INNER', $db->quoteName('#__workflow_stages', 'de'), $db->quoteName('de.id') . ' = '
                    . $db->quoteName('t.from_stage_id'))
                ->join('INNER', $db->quoteName('#__workflow_stages', 'para'), $db->quoteName('para.id') . ' = '
                    . $db->quoteName('t.to_stage_id'))
                ->where($db->quoteName('w.extension') . ' = :contexto')
                ->where($db->quoteName('de.title') . ' = :titulo')
                ->where($db->quoteName('t.published') . ' = :ligada')
                ->bind(':contexto', $contexto)
                ->bind(':titulo', $titulo)
                ->bind(':ligada', $ligada, ParameterType::INTEGER)
                ->order($db->quoteName('t.ordering'))
        )->loadObjectList();

        return array_map(fn (object $l) => [
            'id'     => (int) $l->id,
            'titulo' => Text::_((string) $l->title),
            'para'   => (string) FluxoJoomla::statusDoTitulo((string) $l->para),
        ], $linhas);
    }

    public static function comRegras(DatabaseDriver $db): self
    {
        $regras = ComponentHelper::isEnabled('com_prometheus_regras')
            ? Factory::getApplication()->bootComponent('com_prometheus_regras') : null;

        return new self($db, $regras instanceof RegrasService ? $regras : null);
    }
}
