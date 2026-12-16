<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Comercial;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Handoff;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\PassagemAExecucao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O handoff de várias Aceitas de uma vez, para o filtro da lista: o banco descarta a que não tem o responsável e a
 * data da delegação da execução nem a data de assinatura (nunca concluída), e o resto se lê numa consulta por tabela
 * (a prospecção, as fontes, as receitas e as marcas), sem uma leitura por prospecção.
 */
final class HandoffsEmLote
{
    private const DINHEIRO = ['valor', 'moeda', 'cotacao', 'data_cotacao'];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param   list<int>  $estagios  Os estágios da Aceita.
     *
     * @return  list<int>  As prospecções nesses estágios com o handoff por concluir.
     */
    public function semHandoffConcluido(array $estagios, string $contexto): array
    {
        if ($estagios === []) {
            return [];
        }

        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select('p.*')
                ->select($db->quoteName('a.item_id', 'aceita_id'))
                ->from($db->quoteName('#__workflow_associations', 'a'))
                ->join(
                    'LEFT',
                    $db->quoteName(Tabelas::PROSPECCOES, 'p'),
                    $db->quoteName('p.id') . ' = ' . $db->quoteName('a.item_id')
                        . ' AND ' . $db->quoteName('p.responsavel_execucao_id') . ' IS NOT NULL'
                        . ' AND ' . $db->quoteName('p.data_delegacao_execucao') . ' IS NOT NULL'
                        . ' AND ' . $db->quoteName('p.data_assinatura') . ' IS NOT NULL'
                )
                ->where($db->quoteName('a.extension') . ' = :contexto')
                ->whereIn($db->quoteName('a.stage_id'), $estagios)
                ->bind(':contexto', $contexto)
        )->loadObjectList();

        $candidatas = array_filter($linhas, fn (object $linha) => $linha->id !== null);
        $concluidas = $this->concluidas(array_column($candidatas, null, 'id'));

        return array_values(array_diff(array_map(fn (object $l) => (int) $l->aceita_id, $linhas), $concluidas));
    }

    /**
     * @param   array<int|string, object>  $linhas  Id => a linha da prospecção.
     *
     * @return  list<int>  As de handoff concluído.
     */
    private function concluidas(array $linhas): array
    {
        if ($linhas === []) {
            return [];
        }

        $ids      = array_map('intval', array_keys($linhas));
        $fontes   = $this->dinheiros(Tabelas::FONTES, 'fonte', $ids);
        $receitas = $this->dinheiros(Tabelas::RECEITAS, 'ano', $ids);
        $marcas   = $this->marcas($ids);
        $itens    = (new HandoffJoomla($this->db))->itensAtivos();
        $feitas   = [];

        foreach ($ids as $id) {
            $linha    = $linhas[$id];
            $passagem = new PassagemAExecucao(
                [
                    'dataAssinatura' => (string) $linha->data_assinatura,
                    'numeroContrato' => (string) $linha->numero_contrato,
                    'receitas'       => $receitas[$id] ?? [],
                ],
                // O papel das empresas não conta na passagem: só as fontes.
                new Comercial((string) ($linha->contratacao ?? ''), [], $fontes[$id] ?? []),
                (new SolucaoTecnicaJoomla())->daLinha($linha)?->valor(),
                FechamentoJoomla::aceite($linha)->valorFinal
            );

            if ((new Handoff(true, $passagem, $itens, $marcas[$id] ?? []))->concluido()) {
                $feitas[] = $id;
            }
        }

        return $feitas;
    }

    /**
     * @param   list<int>  $ids
     *
     * @return  array<int, array<int|string, Dinheiro>>  Prospecção => chave => valor.
     */
    private function dinheiros(string $tabela, string $chave, array $ids): array
    {
        $fonte = Fontes::dosCampos();

        if ($fonte === null) {
            return [];
        }

        $porProspeccao = [];

        foreach ($this->ativas($tabela, ['prospeccao_id', $chave, ...self::DINHEIRO], $ids) as $linha) {
            $valor = DinheiroGravado::daLinha($fonte, $linha, '');

            if ($valor !== null) {
                $porProspeccao[(int) $linha->prospeccao_id][$linha->$chave] = $valor;
            }
        }

        return $porProspeccao;
    }

    /**
     * @param   list<int>  $ids
     *
     * @return  array<int, array<string, string>>  Prospecção => item => data da marca ativa.
     */
    private function marcas(array $ids): array
    {
        $marcas = [];

        foreach ($this->ativas(Tabelas::HANDOFF, ['prospeccao_id', 'item', 'data'], $ids) as $linha) {
            $marcas[(int) $linha->prospeccao_id][(string) $linha->item] = (string) $linha->data;
        }

        return $marcas;
    }

    /**
     * @param   list<string>  $colunas
     * @param   list<int>     $ids
     *
     * @return  list<object>
     */
    private function ativas(string $tabela, array $colunas, array $ids): array
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName($colunas))
                ->from($db->quoteName($tabela))
                ->whereIn($db->quoteName('prospeccao_id'), $ids)
                ->where($db->quoteName('ativo') . ' = 1')
                ->order($db->quoteName('id'))
        )->loadObjectList();
    }
}
