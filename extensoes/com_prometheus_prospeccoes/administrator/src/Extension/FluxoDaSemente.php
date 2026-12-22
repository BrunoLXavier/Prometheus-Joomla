<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\Database\DatabaseDriver;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EstagiosDoFluxo;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\FluxoJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O fluxo "Prospecção" no com_workflow (RF-PRO-002): um estágio por status, as transições do quadro que saem de cada
 * um (Etapas::SAIDAS) e uma transição de exceção para cada status, de qualquer estágio (fora do quadro, RF-PRO-012),
 * menos Aceita, que pede o contrato. Grava o estágio de cada status (EstagiosDoFluxo), pelo id. Idempotente: com o
 * fluxo criado, só acrescenta a transição do quadro que falta entre dois estágios (as etapas 3 a 7 chegaram depois),
 * sem apagar nem renumerar nada; a que ele já tratou se anota, e a que o Administrador excluir não volta.
 */
final class FluxoDaSemente
{
    private MVCFactoryInterface $fabrica;

    public function __construct(
        private readonly DatabaseDriver $db,
        private readonly EstagiosDoFluxo $estagios,
        private readonly CodigosSemeadosJoomla $marcas
    ) {
        $fluxos = Factory::getApplication()->bootComponent('com_workflow');

        if (!$fluxos instanceof MVCFactoryServiceInterface) {
            throw new \RuntimeException('com_workflow');
        }

        $this->fabrica = $fluxos->getMVCFactory();
    }

    /**
     * Sem transação: a tabela das transições grava o ativo da ACL num conjunto aninhado, que trava a tabela dos
     * ativos (LOCK TABLES), e isso confirma a transação aberta. Se parar no meio, a próxima instalação completa.
     *
     * @return  array<string, int>  "de>para" => id de cada transição do quadro, e "*>para" => id da de exceção
     *                              (também do fluxo que já existia).
     *
     * @throws  \RuntimeException  Fluxo, estágio ou transição que não gravou.
     */
    public function semear(): array
    {
        $fluxo = $this->fabrica->createTable('Workflow', 'Administrator');
        $novo  = !$fluxo->load(['extension' => self::contexto()]);

        if ($novo) {
            $fluxoId = $this->criarFluxo();
        } else {
            $fluxoId = (int) $fluxo->id;
            $this->mapearPelosTitulos($fluxoId);
        }

        $this->acrescentarTransicoes($fluxoId);
        $this->ordenarEstagios();

        if ($novo) {
            foreach (array_diff(Etapas::STATUS, [Etapas::ACEITA]) as $para) {
                $this->transicao($fluxoId, [-1, $this->estagios->estagio($para)], ChavesDosTextos::EXCECOES[$para]);
            }
        }

        return $this->transicoesExistentes();
    }

    /**
     * @return  int  O id do fluxo novo, com os estágios gravados no mapa.
     */
    private function criarFluxo(): int
    {
        $fluxo = $this->fabrica->createTable('Workflow', 'Administrator');

        if (
            !$fluxo->save([
            'title'     => 'COM_PROMETHEUS_PROSPECCOES_FLUXO', 'description' => '', 'extension' => self::contexto(),
            'published' => 1, 'default' => 1,
            ])
        ) {
            throw new \RuntimeException('fluxo');
        }

        $this->estagios->gravar($this->criarEstagios((int) $fluxo->id));

        return (int) $fluxo->id;
    }

    /**
     * Cria cada transição do quadro que ainda não tem nenhuma (ligada ou desligada) entre os mesmos estágios e anota
     * as que tratou.
     */
    private function acrescentarTransicoes(int $fluxoId): void
    {
        $semeados   = $this->marcas->todos();
        $existentes = $this->paresDoQuadro($fluxoId);

        foreach (Etapas::SAIDAS as $de => $destinos) {
            foreach ($destinos as $para) {
                $chave    = $de . '>' . $para;
                $estagios = [$this->estagios->estagio($de), $this->estagios->estagio($para)];

                if (isset($semeados['transicao:' . $chave]) || \in_array(0, $estagios, true)) {
                    continue;
                }

                if (!\in_array($estagios, $existentes, true)) {
                    $this->transicao($fluxoId, $estagios, ChavesDosTextos::TRANSICOES[$chave]);
                }

                $this->marcas->marcar(['transicao:' . $chave]);
            }
        }
    }

    /**
     * A ordem dos estágios é a dos status (a coluna Status da lista ordena por ela). O fluxo criado antes dela tem
     * todos em 0: uma vez só, põe a ordem nos que ainda estão em 0, sem mexer no que o Administrador já ordenou.
     */
    private function ordenarEstagios(): void
    {
        if (isset($this->marcas->todos()['estagios:ordem'])) {
            return;
        }

        $db = $this->db;

        foreach (Etapas::STATUS as $posicao => $status) {
            $estagio = $this->estagios->estagio($status);

            if ($estagio > 0) {
                $db->setQuery(
                    $db->createQuery()
                        ->update($db->quoteName('#__workflow_stages'))
                        ->set($db->quoteName('ordering') . ' = ' . ($posicao + 1))
                        ->where($db->quoteName('id') . ' = ' . $estagio)
                        ->where($db->quoteName('ordering') . ' = 0')
                )->execute();
            }
        }

        $this->marcas->marcar(['estagios:ordem']);
    }

    /**
     * @return  list<array{0: int, 1: int}>  Os estágios de origem e de destino de cada transição do quadro do fluxo.
     */
    private function paresDoQuadro(int $fluxoId): array
    {
        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['from_stage_id', 'to_stage_id']))
                ->from($db->quoteName('#__workflow_transitions'))
                ->where($db->quoteName('workflow_id') . ' = ' . $fluxoId)
                ->where($db->quoteName('from_stage_id') . ' > 0')
        )->loadObjectList();

        return array_map(fn (object $l) => [(int) $l->from_stage_id, (int) $l->to_stage_id], $linhas);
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
                'workflow_id' => $fluxoId, 'title' => ChavesDosTextos::STATUS[$status],
                'description' => '', 'published' => 1, 'default' => $status === Etapas::TRIAGEM ? 1 : 0,
                'ordering'    => \count($ids) + 1,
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
    private function transicao(int $fluxoId, array $estagios, string $titulo): void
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

            if ($transicao !== null && ($transicao->excecao || $transicao->de !== null)) {
                $ids[($transicao->excecao ? '*' : $transicao->de) . '>' . $transicao->para] = $transicao->id;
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
            $status = array_search((string) $linha->title, ChavesDosTextos::STATUS, true);

            if (\is_string($status)) {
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
