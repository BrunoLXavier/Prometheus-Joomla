<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\ValoresDosDominios;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\EncerramentoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Encerramento;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A causa principal, a data da decisão e as lições aprendidas nas colunas da prospecção.
 */
final class EncerramentoJoomla implements EncerramentoDaProspeccao
{
    private const DOMINIO = 'motivo_nao_conversao';

    private const COLUNAS = ['causa_nao_conversao', 'data_decisao', 'licoes_aprendidas'];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function causaAtiva(string $codigo): bool
    {
        return ValoresDosDominios::ativo(self::DOMINIO, $codigo);
    }

    public function gravar(int $id, Encerramento $encerramento, int $usuarioId): array
    {
        $db    = $this->db;
        $antes = (array) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(self::COLUNAS))
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadAssoc();
        $linha = (object) [
            'id'                  => $id,
            'causa_nao_conversao' => $encerramento->causa === '' ? null : $encerramento->causa,
            'data_decisao'        => $encerramento->dataDecisao === '' ? null : $encerramento->dataDecisao,
            'licoes_aprendidas'   => $encerramento->licoes === '' ? null : $encerramento->licoes,
            'modified'            => gmdate('Y-m-d H:i:s'),
            'modified_by'         => $usuarioId,
        ];

        $db->updateObject(Tabelas::PROSPECCOES, $linha, 'id', true);

        return $antes;
    }
}
