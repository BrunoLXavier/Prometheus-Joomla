<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\Database\DatabaseDriver;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EstagiosDoFluxo;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\FluxoJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O fluxo "Prospecção" no com_workflow (RF-PRO-002): um estágio por status, as transições das etapas 1 e 2 e as de
 * encerramento delas, e uma transição de exceção para cada status, de qualquer estágio (fora do quadro, RF-PRO-012),
 * menos Aceita, que pede o contrato. Grava o estágio de cada status (EstagiosDoFluxo), pelo id. Idempotente: com o
 * fluxo criado, nada muda (o Administrador o mantém no com_workflow).
 */
final class FluxoDaSemente
{
    private const TRANSICOES = [
        [Etapas::TRIAGEM, Etapas::APRESENTACAO],
        [Etapas::TRIAGEM, Etapas::NAO_ADERENTE],
        [Etapas::TRIAGEM, Etapas::DESISTENCIA],
        [Etapas::APRESENTACAO, Etapas::DEMANDAS_IDENTIFICADAS],
        [Etapas::APRESENTACAO, Etapas::DESISTENCIA],
    ];

    private MVCFactoryInterface $fabrica;

    public function __construct(private readonly DatabaseDriver $db, private readonly EstagiosDoFluxo $estagios)
    {
        $fluxos = Factory::getApplication()->bootComponent('com_workflow');

        if (!$fluxos instanceof MVCFactoryServiceInterface) {
            throw new \RuntimeException('com_workflow');
        }

        $this->fabrica = $fluxos->getMVCFactory();
    }

    /**
     * @return  array<string, int>  "de>para" => id de cada transição do quadro; vazio se o fluxo já existia.
     *
     * @throws  \RuntimeException  Fluxo, estágio ou transição que não gravou.
     */
    public function semear(): array
    {
        $existente = $this->fabrica->createTable('Workflow', 'Administrator');

        if ($existente->load(['extension' => self::contexto()])) {
            $this->mapearPelosTitulos((int) $existente->id);

            return $this->transicoesExistentes();
        }

        $fluxo = $this->fabrica->createTable('Workflow', 'Administrator');

        if (
            !$fluxo->save([
            'title'     => 'COM_PROMETHEUS_PROSPECCOES_FLUXO', 'description' => '', 'extension' => self::contexto(),
            'published' => 1, 'default' => 1,
            ])
        ) {
            throw new \RuntimeException('fluxo');
        }

        $estagios = $this->criarEstagios((int) $fluxo->id);
        $this->estagios->gravar($estagios);
        $ids      = [];

        foreach (self::TRANSICOES as [$de, $para]) {
            $titulo                 = 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_' . strtoupper($de . '_' . $para);
            $ids[$de . '>' . $para] = $this->transicao((int) $fluxo->id, [$estagios[$de], $estagios[$para]], $titulo);
        }

        foreach (array_diff(Etapas::STATUS, [Etapas::ACEITA]) as $para) {
            $titulo = 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_EXCECAO_' . strtoupper($para);
            $this->transicao((int) $fluxo->id, [-1, $estagios[$para]], $titulo);
        }

        return $ids;
    }

    /**
     * @return  array<string, int>  Código => id do estágio.
     */
    private function criarEstagios(int $fluxoId): array
    {
        $ids = [];

        foreach (Etapas::STATUS as $status) {
            $estagio = $this->fabrica->createTable('Stage', 'Administrator');

            if (
                !$estagio->save([
                'workflow_id' => $fluxoId, 'title' => FluxoJoomla::PREFIXO_DO_STATUS . strtoupper($status),
                'description' => '', 'published' => 1, 'default' => $status === Etapas::TRIAGEM ? 1 : 0,
                ])
            ) {
                throw new \RuntimeException('estágio: ' . $status);
            }

            $ids[$status] = (int) $estagio->id;
        }

        return $ids;
    }

    /**
     * @param   array{0: int, 1: int}  $estagios  De (-1 na de exceção) e para.
     */
    private function transicao(int $fluxoId, array $estagios, string $titulo): int
    {
        [$de, $para] = $estagios;
        $transicao   = $this->fabrica->createTable('Transition', 'Administrator');
        $opcoes      = $de === -1 ? '{"' . FluxoJoomla::MARCA_DA_EXCECAO . '":1}' : '{}';

        if (
            !$transicao->save([
            'workflow_id' => $fluxoId, 'title' => $titulo, 'description' => '', 'from_stage_id' => $de,
            'to_stage_id' => $para, 'options' => $opcoes, 'published' => 1,
            ])
        ) {
            throw new \RuntimeException('transição: ' . $titulo);
        }

        return (int) $transicao->id;
    }

    /**
     * @return  array<string, int>
     */
    private function transicoesExistentes(): array
    {
        $db     = $this->db;
        $fluxo  = new FluxoJoomla($db, $this->estagios);
        $ids    = [];
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('t.id'))
                ->from($db->quoteName('#__workflow_transitions', 't'))
                ->join('INNER', $db->quoteName('#__workflows', 'w'), $db->quoteName('w.id') . ' = '
                    . $db->quoteName('t.workflow_id'))
                ->where($db->quoteName('w.extension') . ' = ' . $db->quote(self::contexto()))
        )->loadColumn();

        foreach ($linhas as $id) {
            $transicao = $fluxo->transicao((int) $id);

            if ($transicao !== null && !$transicao->excecao && $transicao->de !== null) {
                $ids[$transicao->de . '>' . $transicao->para] = $transicao->id;
            }
        }

        return $ids;
    }

    /**
     * O fluxo que já existia sem o mapa (criado antes dele): os estágios se reconhecem uma vez pelo título que a
     * semente gravou; daí em diante, pelo id.
     */
    private function mapearPelosTitulos(int $fluxoId): void
    {
        if ($this->estagios->mapa() !== []) {
            return;
        }

        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'title']))
                ->from($db->quoteName('#__workflow_stages'))
                ->where($db->quoteName('workflow_id') . ' = ' . $fluxoId)
        )->loadObjectList();
        $mapa   = [];

        foreach ($linhas as $linha) {
            $titulo = (string) $linha->title;
            $status = strtolower(substr($titulo, \strlen(FluxoJoomla::PREFIXO_DO_STATUS)));

            if (str_starts_with($titulo, FluxoJoomla::PREFIXO_DO_STATUS) && \in_array($status, Etapas::STATUS, true)) {
                $mapa[$status] = (int) $linha->id;
            }
        }

        $this->estagios->gravar($mapa);
    }

    private static function contexto(): string
    {
        return Contexto::PROSPECCOES_PROSPECCAO;
    }
}
