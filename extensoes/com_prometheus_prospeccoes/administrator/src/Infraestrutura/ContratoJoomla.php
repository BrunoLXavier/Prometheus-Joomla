<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ContratoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\PassagemAExecucao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O contrato no banco do Joomla: a data de assinatura, o número, o responsável e a data da delegação da execução nas
 * colunas da prospecção; a receita por ano na tabela própria (valor DECIMAL(20,4), moeda e, fora da moeda base,
 * cotação e data da cotação). A passagem junta o Comercial, o Valor e o valor final, como estão gravados.
 */
final class ContratoJoomla implements ContratoDaProspeccao
{
    private const DINHEIRO = ['valor', 'moeda', 'cotacao', 'data_cotacao'];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function passagem(int $id): ?PassagemAExecucao
    {
        $linha = $this->linha($id, ['*']);

        if ($linha === null) {
            return null;
        }

        return new PassagemAExecucao(
            [
                'dataAssinatura' => (string) $linha->data_assinatura,
                'numeroContrato' => (string) $linha->numero_contrato,
                'receitas'       => $this->receitas($id),
            ],
            (new ComercialJoomla($this->db))->daLinha($id, $linha),
            (new SolucaoTecnicaJoomla())->daLinha($linha)?->valor(),
            FechamentoJoomla::aceite($linha)->valorFinal
        );
    }

    public function receitas(int $id): array
    {
        $fonte = Fontes::dosCampos();

        if ($fonte === null) {
            return [];
        }

        $receitas = [];

        foreach ($this->linhasDasReceitas(['ano', ...self::DINHEIRO], $id, true) as $linha) {
            $valor = DinheiroGravado::daLinha($fonte, $linha, '');

            if ($valor !== null) {
                $receitas[(int) $linha->ano] = $valor;
            }
        }

        return $receitas;
    }

    public function dinheiro(array $partes): Dinheiro
    {
        return DinheiroGravado::dasPartes($partes);
    }

    public function gravarReceitas(int $id, array $receitas): void
    {
        $gravadas = array_column($this->linhasDasReceitas(['id', 'ano'], $id, false), 'id', 'ano');

        foreach ($gravadas as $ano => $linhaId) {
            if (!isset($receitas[(int) $ano])) {
                $linha = (object) ['id' => (int) $linhaId, 'ativo' => 0];
                $this->db->updateObject(Tabelas::RECEITAS, $linha, 'id');
            }
        }

        foreach ($receitas as $ano => $valor) {
            $cotacao = $valor->cotacao();
            $linha   = (object) [
                'prospeccao_id' => $id,
                'ano'           => $ano,
                'valor'         => $valor->valor(),
                'moeda'         => $valor->moeda()->codigoIso,
                'cotacao'       => $cotacao?->valor,
                'data_cotacao'  => $cotacao?->data->format('Y-m-d'),
                'ativo'         => 1,
            ];

            if (isset($gravadas[$ano])) {
                $linha->id = (int) $gravadas[$ano];
                $this->db->updateObject(Tabelas::RECEITAS, $linha, 'id', true);
            } else {
                $this->db->insertObject(Tabelas::RECEITAS, $linha);
            }
        }
    }

    public function responsavel(int $id): array
    {
        $linha = $this->linha($id, ['responsavel_execucao_id', 'data_delegacao_execucao']);

        $colaborador = $linha?->responsavel_execucao_id;
        $data        = $linha?->data_delegacao_execucao;

        return [
            'colaborador' => $colaborador === null ? null : (int) $colaborador,
            'data'        => $data === null ? null : (string) $data,
        ];
    }

    public function gravarResponsavel(int $id, int $colaboradorId, string $data): void
    {
        $linha = (object) [
            'id'                      => $id,
            'responsavel_execucao_id' => $colaboradorId,
            'data_delegacao_execucao' => $data,
        ];
        $this->db->updateObject(Tabelas::PROSPECCOES, $linha, 'id');
    }

    /**
     * @param   list<int>  $ids       Os colaboradores.
     * @param   list<int>  $estagios  Os estágios da Aceita no workflow.
     *
     * @return  array<int, int>  Colaborador => prospecções ativas na Aceita de que é o responsável pela execução
     *                           (RN-35; até haver o cadastro de projetos, cada uma conta como um projeto executado).
     */
    public function cargaDeExecucao(array $ids, array $estagios): array
    {
        $carga = array_fill_keys($ids, 0);

        if ($ids === [] || $estagios === []) {
            return $carga;
        }

        $db       = $this->db;
        $contexto = Contexto::PROSPECCOES_PROSPECCAO;
        $ativo    = Situacao::Ativo->value;
        $linhas   = $db->setQuery(
            $db->createQuery()
                ->select([$db->quoteName('p.responsavel_execucao_id'), 'COUNT(*) AS ' . $db->quoteName('quantas')])
                ->from($db->quoteName(Tabelas::PROSPECCOES, 'p'))
                ->join('INNER', $db->quoteName('#__workflow_associations', 'a'), $db->quoteName('a.item_id') . ' = '
                    . $db->quoteName('p.id') . ' AND ' . $db->quoteName('a.extension') . ' = :contexto')
                ->whereIn($db->quoteName('p.responsavel_execucao_id'), $ids)
                ->whereIn($db->quoteName('a.stage_id'), $estagios)
                ->where($db->quoteName('p.situacao') . ' = :ativo')
                ->bind(':contexto', $contexto)
                ->bind(':ativo', $ativo)
                ->group($db->quoteName('p.responsavel_execucao_id'))
        )->loadObjectList();

        foreach ($linhas as $linha) {
            $carga[(int) $linha->responsavel_execucao_id] = (int) $linha->quantas;
        }

        return $carga;
    }

    /**
     * @param   list<string>  $colunas
     */
    private function linha(int $id, array $colunas): ?object
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($colunas === ['*'] ? '*' : $db->quoteName($colunas))
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject() ?: null;
    }

    /**
     * @param   list<string>  $colunas
     *
     * @return  list<object>  Por ano.
     */
    private function linhasDasReceitas(array $colunas, int $id, bool $soAtivas): array
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->select($db->quoteName($colunas))
            ->from($db->quoteName(Tabelas::RECEITAS))
            ->where($db->quoteName('prospeccao_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->order($db->quoteName('ano'));

        if ($soAtivas) {
            $query->where($db->quoteName('ativo') . ' = 1');
        }

        return $db->setQuery($query)->loadObjectList();
    }
}
