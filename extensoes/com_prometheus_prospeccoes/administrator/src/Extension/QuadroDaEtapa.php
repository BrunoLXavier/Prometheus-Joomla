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
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EmpresasJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EstagiosDoFluxo;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\RepositorioDeProspeccoesJoomla;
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
    public function __construct(
        private readonly DatabaseDriver $db,
        private readonly EstagiosDoFluxo $estagios,
        private readonly ?RegrasService $regras
    ) {
    }

    /**
     * @return  array{proximo: ?string, principal: int, aceite: bool, itens: list<array<string, mixed>>,
     *                outras: list<array{id: int, titulo: string, para: string, final: bool}>,
     *                semConferencia: list<string>}  Com o aceite, a principal abre a janela que grava e muda.
     */
    public function de(int $id, string $status): array
    {
        $transicoes = $this->transicoesDe($status);
        $proximo    = Etapas::principal($status);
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
            'aceite'         => $proximo === Etapas::ACEITA,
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

        $requisitos  = $this->semOcultos($id, $this->regras->requisitos($transicao));
        $dispensados = $this->regras->dispensados($transicao, Contexto::PROSPECCOES_PROSPECCAO, $id);
        $evento      = $this->perguntar($id, $transicao, $requisitos, $dispensados);
        $respostas   = [];

        foreach ($evento->getArgument('result', []) as $resposta) {
            $respostas[$resposta->codigo] = $resposta;
        }

        $itens  = [];
        $feitos = (new FeitosDoQuadro($this->db))->de($id);

        foreach ($requisitos as $r) {
            $resposta = $respostas[$r['codigo']] ?? null;
            $itens[]  = [
                'codigo'        => $r['codigo'],
                'requisito'     => $r['id'],
                'descricao'     => $resposta->descricao ?? self::semResposta(
                    $r['codigo'],
                    \in_array($r['codigo'], $dispensados, true)
                ),
                'explicacao'    => $resposta?->explicacao() ?? '',
                'feito'         => $feitos[$r['codigo']] ?? '',
                'cumprido'      => (bool) $resposta?->cumprido,
                'dispensado'    => \in_array($r['codigo'], $dispensados, true),
                'podeDispensar' => $this->regras->podeDispensar($r['id']),
                'secao'         => ProspeccoesComponent::SECOES_DOS_REQUISITOS[$r['codigo']] ?? '',
                'link'          => $resposta->link ?? '',
                'dica'          => $resposta?->dica() ?? '',
            ];
        }

        return [$itens, $evento->passouPelaPonte() ? $evento->semConferencia() : ['plg_system_prometheusficha']];
    }

    /**
     * Tira o requisito das Prospecções que não se aplica e só existe quando se aplica (a cláusula de propriedade
     * intelectual com o potencial fora de Sim, decisão 9D): não aparece nem conta no quadro. A conferência da
     * transição o conta como cumprido.
     *
     * @param   list<array{id: int, codigo: string, componente: string, grupoDispensa: int,
     *                dispensavelPelaTrilha: bool}>  $requisitos  Os requisitos da transição.
     *
     * @return  list<array{id: int, codigo: string, componente: string, grupoDispensa: int,
     *                dispensavelPelaTrilha: bool}>
     */
    private function semOcultos(int $id, array $requisitos): array
    {
        $ocultaveis = array_filter($requisitos, fn (array $r) => $r['componente'] === ProspeccoesComponent::OPCAO
            && \in_array($r['codigo'], RequisitosDasTransicoes::OCULTOS_QUANDO_NAO_SE_APLICAM, true));

        if ($ocultaveis === []) {
            return $requisitos;
        }

        $foto    = (new RepositorioDeProspeccoesJoomla($this->db, new EmpresasJoomla(), $this->estagios))->foto($id);
        $ocultos = RequisitosDasTransicoes::ocultos($foto);

        return array_values(array_filter($requisitos, fn (array $r) => $r['componente'] !== ProspeccoesComponent::OPCAO
            || !\in_array($r['codigo'], $ocultos, true)));
    }

    /**
     * O requisito que ninguém respondeu (ou que foi dispensado e não se perguntou): o rótulo dele, nunca o código
     * interno; sem rótulo, "um item desta etapa".
     */
    private static function semResposta(string $codigo, bool $dispensado): string
    {
        $chave  = ChavesDosTextos::REQUISITOS[$codigo] ?? '';
        $rotulo = $chave === '' ? Text::_('COM_PROMETHEUS_PROSPECCOES_QUADRO_ITEM_DA_ETAPA') : Text::_($chave);

        // O dispensado não se pergunta a ninguém: é só o nome, sem dizer que falta conferência.
        return $dispensado && $chave !== ''
            ? $rotulo : Text::sprintf('COM_PROMETHEUS_PROSPECCOES_QUADRO_SEM_RESPOSTA', $rotulo);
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
     * @return  list<array{id: int, titulo: string, para: string, final: bool}>  As transições do quadro que saem do
     *          status; final: leva a um status final, que pede confirmação.
     */
    private function transicoesDe(string $status): array
    {
        $db       = $this->db;
        $contexto = Contexto::PROSPECCOES_PROSPECCAO;
        $de       = $this->estagios->estagio($status);
        $ligada   = 1;
        $linhas   = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['t.id', 't.title', 't.to_stage_id']))
                ->from($db->quoteName('#__workflow_transitions', 't'))
                ->join('INNER', $db->quoteName('#__workflows', 'w'), $db->quoteName('w.id') . ' = '
                    . $db->quoteName('t.workflow_id'))
                ->where($db->quoteName('w.extension') . ' = :contexto')
                ->where($db->quoteName('t.from_stage_id') . ' = :de')
                ->where($db->quoteName('t.published') . ' = :ligada')
                ->bind(':contexto', $contexto)
                ->bind(':de', $de, ParameterType::INTEGER)
                ->bind(':ligada', $ligada, ParameterType::INTEGER)
                ->order($db->quoteName('t.ordering'))
        )->loadObjectList();

        return array_map(function (object $l): array {
            $para = (string) $this->estagios->status((int) $l->to_stage_id);

            return ['id' => (int) $l->id, 'titulo' => Text::_((string) $l->title), 'para' => $para,
                'final' => Etapas::final($para)];
        }, $linhas);
    }

    public static function comRegras(DatabaseDriver $db, EstagiosDoFluxo $estagios): self
    {
        $regras = ComponentHelper::isEnabled('com_prometheus_regras')
            ? Factory::getApplication()->bootComponent('com_prometheus_regras') : null;

        return new self($db, $estagios, $regras instanceof RegrasService ? $regras : null);
    }
}
