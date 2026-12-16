<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroField;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Campo\ValoresDosDominios;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\FontesDeReceita;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Comercial;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O Comercial no banco do Joomla: a contratação e o papel da empresa principal nas colunas da prospecção, o papel das
 * vinculadas na tabela delas e o valor por fonte de receita na tabela própria (valor DECIMAL(20,4), moeda e, fora da
 * moeda base, cotação e data da cotação).
 */
final class ComercialJoomla implements FontesDeReceita
{
    private const DINHEIRO = ['valor', 'moeda', 'cotacao', 'data_cotacao'];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param   object  $linha  A linha da prospecção, com contratacao e papel_principal.
     */
    public function daLinha(int $id, object $linha): Comercial
    {
        $papeis = array_map(
            fn (object $e) => trim((string) $e->papel),
            $this->linhas(Tabelas::EMPRESAS, ['papel'], $id, false)
        );

        return new Comercial(
            (string) ($linha->contratacao ?? ''),
            [trim((string) ($linha->papel_principal ?? '')), ...$papeis],
            $this->ativas($id)
        );
    }

    public function ativas(int $id): array
    {
        $fonte = Fontes::dosCampos();

        if ($fonte === null) {
            return [];
        }

        $fontes = [];

        foreach ($this->linhas(Tabelas::FONTES, ['fonte', ...self::DINHEIRO], $id, true) as $linha) {
            $valor = DinheiroGravado::daLinha($fonte, $linha, '');

            if ($valor !== null) {
                $fontes[(string) $linha->fonte] = $valor;
            }
        }

        return $fontes;
    }

    public function fonteAtiva(string $codigo): bool
    {
        return ValoresDosDominios::ativo('fonte_receita', $codigo);
    }

    public function dinheiro(array $partes): Dinheiro
    {
        $partes = array_map(fn (string $parte) => trim((string) ($partes[$parte] ?? '')), array_combine(
            DinheiroField::PARTES,
            DinheiroField::PARTES
        ));

        try {
            return DinheiroField::dasPartes($partes);
        } catch (\Exception $e) {
            throw new \DomainException($e->getMessage(), 0, $e);
        }
    }

    public function gravar(int $id, array $fontes): void
    {
        $gravadas = array_column($this->linhas(Tabelas::FONTES, ['id', 'fonte'], $id, false), 'id', 'fonte');

        foreach ($gravadas as $codigo => $linhaId) {
            if (!isset($fontes[$codigo])) {
                $linha = (object) ['id' => (int) $linhaId, 'ativo' => 0];
                $this->db->updateObject(Tabelas::FONTES, $linha, 'id');
            }
        }

        foreach ($fontes as $codigo => $valor) {
            $cotacao = $valor->cotacao();
            $linha   = (object) [
                'prospeccao_id' => $id,
                'fonte'         => $codigo,
                'valor'         => $valor->valor(),
                'moeda'         => $valor->moeda()->codigoIso,
                'cotacao'       => $cotacao?->valor,
                'data_cotacao'  => $cotacao?->data->format('Y-m-d'),
                'ativo'         => 1,
            ];

            if (isset($gravadas[$codigo])) {
                $linha->id = (int) $gravadas[$codigo];
                $this->db->updateObject(Tabelas::FONTES, $linha, 'id', true);
            } else {
                $this->db->insertObject(Tabelas::FONTES, $linha);
            }
        }
    }

    /**
     * @param   list<string>  $colunas
     *
     * @return  list<object>
     */
    private function linhas(string $tabela, array $colunas, int $id, bool $soAtivas): array
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->select($db->quoteName($colunas))
            ->from($db->quoteName($tabela))
            ->where($db->quoteName('prospeccao_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->order($db->quoteName('id'));

        if ($soAtivas) {
            $query->where($db->quoteName('ativo') . ' = 1');
        }

        return $db->setQuery($query)->loadObjectList();
    }
}
