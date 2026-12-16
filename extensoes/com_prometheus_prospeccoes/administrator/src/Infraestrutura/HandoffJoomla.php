<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\Exception\ExecutionFailureException;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Dominio\ValorDeDominio;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\HandoffDaProspeccao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O checklist de handoff no banco do Joomla: os itens do domínio item_handoff, pela Configuração, e as marcas na
 * tabela própria, com o índice único da marca ativa por item (a coluna gerada marca_ativa, nula na inativada).
 */
final class HandoffJoomla implements HandoffDaProspeccao
{
    public const DOMINIO = 'item_handoff';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function itensAtivos(): array
    {
        $fonte = Fontes::dosCampos();

        return $fonte === null ? [] : array_map(
            fn (ValorDeDominio $valor) => $valor->codigo(),
            $fonte->valoresAtivos(self::DOMINIO)
        );
    }

    public function marcas(int $id): array
    {
        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['item', 'data', 'observacao', 'autor', 'instante']))
                ->from($db->quoteName(Tabelas::HANDOFF))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->where($db->quoteName('ativo') . ' = 1')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('id'))
        )->loadObjectList();
        $marcas = [];

        foreach ($linhas as $linha) {
            $marcas[(string) $linha->item] = [
                'data'       => (string) $linha->data,
                'observacao' => (string) $linha->observacao,
                'autor'      => (int) $linha->autor,
                'instante'   => (string) $linha->instante,
            ];
        }

        return $marcas;
    }

    public function marcar(int $id, string $item, array $marca): void
    {
        $linha = (object) (['prospeccao_id' => $id, 'item' => $item, 'ativo' => 1] + $marca);

        try {
            $this->db->insertObject(Tabelas::HANDOFF, $linha);
        } catch (ExecutionFailureException $e) {
            // 1062: a marca ativa do item, que outra gravação pôs antes (o índice único).
            if ($e->getCode() === 1062 || str_contains($e->getMessage(), 'Duplicate')) {
                throw new \DomainException('item_ja_marcado', 0, $e);
            }

            throw $e;
        }
    }

    public function desmarcar(int $id, string $item): void
    {
        $db = $this->db;
        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(Tabelas::HANDOFF))
                ->set($db->quoteName('ativo') . ' = 0')
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->where($db->quoteName('item') . ' = :item')
                ->where($db->quoteName('ativo') . ' = 1')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':item', $item)
        )->execute();
    }
}
