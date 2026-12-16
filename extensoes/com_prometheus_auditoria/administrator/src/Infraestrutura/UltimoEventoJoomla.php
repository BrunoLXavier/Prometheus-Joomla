<?php

namespace Prometheus\Component\Auditoria\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O evento mais novo de uma ação num registro, lido da trilha (#__prometheus_auditoria_evento).
 */
final class UltimoEventoJoomla
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  array{criado: string, depois: array<string, mixed>}|null  Quando (UTC) e os valores depois; null sem
     *          nenhum.
     */
    public function doRegistro(string $contexto, int $registroId, string $acao): ?array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['criado', 'depois']))
                ->from($db->quoteName(AuditoriaJoomla::TABELA))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :registro')
                ->where($db->quoteName('acao') . ' = :acao')
                ->bind(':contexto', $contexto)
                ->bind(':registro', $registroId, ParameterType::INTEGER)
                ->bind(':acao', $acao)
                ->order($db->quoteName('id') . ' DESC'),
            0,
            1
        )->loadObject();

        if (!$linha) {
            return null;
        }

        $depois = json_decode((string) $linha->depois, true);

        return ['criado' => (string) $linha->criado, 'depois' => \is_array($depois) ? $depois : []];
    }
}
