<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Campo\ValoresDosDominios;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ParceirosDePdi;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os parceiros de PD&I no banco do Joomla: a tabela própria, com a empresa, o tipo e o repasse (valor
 * DECIMAL(20,4), moeda e, fora da moeda base, cotação e data da cotação; as quatro nulas sem repasse).
 */
final class ParceirosJoomla implements ParceirosDePdi
{
    public const DOMINIO = 'tipo_parceiro_pdi';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function ativos(int $id): array
    {
        $fonte     = Fontes::dosCampos();
        $parceiros = [];

        foreach ($this->linhas($id, true) as $linha) {
            $parceiros[(int) $linha->empresa_id] = [
                'tipo'    => (string) $linha->tipo,
                'repasse' => $fonte === null ? null : DinheiroGravado::daLinha($fonte, $linha, ''),
            ];
        }

        return $parceiros;
    }

    public function tipoAtivo(string $codigo): bool
    {
        return ValoresDosDominios::ativo(self::DOMINIO, $codigo);
    }

    public function dinheiro(array $partes): Dinheiro
    {
        return DinheiroGravado::dasPartes($partes);
    }

    public function gravar(int $id, array $parceiros): void
    {
        $gravados = array_column($this->linhas($id, false), 'id', 'empresa_id');

        foreach ($gravados as $empresa => $linhaId) {
            if (!isset($parceiros[$empresa])) {
                $linha = (object) ['id' => (int) $linhaId, 'ativo' => 0];
                $this->db->updateObject(Tabelas::PARCEIROS, $linha, 'id');
            }
        }

        foreach ($parceiros as $empresa => $parceiro) {
            $repasse = $parceiro['repasse'];
            $cotacao = $repasse?->cotacao();
            $linha   = (object) [
                'prospeccao_id' => $id,
                'empresa_id'    => $empresa,
                'tipo'          => $parceiro['tipo'],
                'valor'         => $repasse?->valor(),
                'moeda'         => $repasse?->moeda()->codigoIso,
                'cotacao'       => $cotacao?->valor,
                'data_cotacao'  => $cotacao?->data->format('Y-m-d'),
                'ativo'         => 1,
            ];

            if (isset($gravados[$empresa])) {
                $linha->id = (int) $gravados[$empresa];
                $this->db->updateObject(Tabelas::PARCEIROS, $linha, 'id', true);
            } else {
                $this->db->insertObject(Tabelas::PARCEIROS, $linha);
            }
        }
    }

    /**
     * @return  list<object>
     */
    private function linhas(int $id, bool $soAtivos): array
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'empresa_id', 'tipo', 'valor', 'moeda', 'cotacao', 'data_cotacao']))
            ->from($db->quoteName(Tabelas::PARCEIROS))
            ->where($db->quoteName('prospeccao_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->order($db->quoteName('id'));

        if ($soAtivos) {
            $query->where($db->quoteName('ativo') . ' = 1');
        }

        return $db->setQuery($query)->loadObjectList();
    }
}
