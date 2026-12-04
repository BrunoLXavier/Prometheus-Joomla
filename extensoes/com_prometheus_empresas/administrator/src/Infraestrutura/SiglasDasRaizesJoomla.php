<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\Exception\ExecutionFailureException;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\SiglasDasRaizes;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Siglas em #__prometheus_empresas_sigla_raiz: a raiz é a chave e a sigla tem índice único sem diferença de
 * maiúsculas (a colação da tabela).
 */
final class SiglasDasRaizesJoomla implements SiglasDasRaizes
{
    /**
     * Código de erro do MySQL e do MariaDB para chave repetida.
     */
    private const CHAVE_REPETIDA = 1062;

    public function __construct(private readonly DatabaseInterface $db, private readonly int $usuarioId)
    {
    }

    public function daRaiz(string $raiz): ?string
    {
        $db    = $this->db;
        $sigla = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('sigla'))
                ->from($db->quoteName(Tabelas::SIGLAS))
                ->where($db->quoteName('raiz') . ' = :raiz')
                ->bind(':raiz', $raiz)
        )->loadResult();

        return $sigla === null ? null : (string) $sigla;
    }

    public function reservar(string $raiz, string $sigla): bool
    {
        $linha = (object) [
            'raiz'       => $raiz,
            'sigla'      => mb_strtoupper($sigla),
            'created'    => Factory::getDate()->toSql(),
            'created_by' => $this->usuarioId,
        ];

        try {
            $this->db->insertObject(Tabelas::SIGLAS, $linha);
        } catch (ExecutionFailureException $e) {
            // Só a chave repetida é a corrida que o caso de uso resolve; o resto é falha de verdade.
            if ((int) $e->getCode() !== self::CHAVE_REPETIDA) {
                throw $e;
            }

            return false;
        }

        return true;
    }
}
