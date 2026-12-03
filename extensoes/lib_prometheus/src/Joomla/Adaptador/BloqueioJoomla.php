<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Bloqueio sobre o check-out nativo (checked_out e checked_out_time da tabela do registro) e o último sinal de vida em
 * #__prometheus_bloqueio_sinal, que o plg_system_prometheusbloqueio cria (tarefa 1.8) com as colunas contexto,
 * registro_id, usuario_id e ultimo_sinal (DATETIME em UTC). Enquanto essa tabela não existe, a posse vem sem sinal.
 * A expiração por bloqueio.expira_minutos é do plugin: aqui vale o check-out como está no banco. O critério é o da
 * tela Bloqueios ativos: checked_out > 0 é posse, mesmo sem checked_out_time (então "desde" fica desconhecido).
 */
final class BloqueioJoomla implements Bloqueio
{
    public const TABELA_DE_SINAIS = '#__prometheus_bloqueio_sinal';

    private ?bool $temSinais = null;

    /**
     * @param   DatabaseInterface      $db       Banco do Joomla.
     * @param   array<string, string>  $tabelas  Tabela de cada contexto (com_prometheus_x.entidade => #__tabela).
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly array $tabelas
    ) {
    }

    public function de(string $contexto, int $id): ?Posse
    {
        $tabela = $this->tabelas[$contexto] ?? throw new \InvalidArgumentException('contexto: ' . $contexto);
        $db     = $this->db;

        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['checked_out', 'checked_out_time']))
                ->from($db->quoteName($tabela))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        if (!$linha || (int) $linha->checked_out <= 0) {
            return null;
        }

        $usuario = (int) $linha->checked_out;

        $desde   = $linha->checked_out_time ? $this->utc((string) $linha->checked_out_time) : null;

        return new Posse($usuario, $desde, $this->ultimoSinal($contexto, $id, $usuario));
    }

    public function exigir(string $contexto, int $id, int $usuarioId): void
    {
        $posse = $this->de($contexto, $id);

        if ($posse === null || $posse->usuarioId !== $usuarioId) {
            throw new SemBloqueio($posse);
        }
    }

    private function ultimoSinal(string $contexto, int $id, int $usuario): ?\DateTimeImmutable
    {
        if (!$this->temSinais()) {
            return null;
        }

        $db    = $this->db;
        $sinal = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('ultimo_sinal'))
                ->from($db->quoteName(self::TABELA_DE_SINAIS))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :id')
                ->where($db->quoteName('usuario_id') . ' = :usuario')
                ->bind(':contexto', $contexto)
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
        )->loadResult();

        return $sinal ? $this->utc((string) $sinal) : null;
    }

    private function temSinais(): bool
    {
        $this->temSinais ??= \in_array(
            $this->db->replacePrefix(self::TABELA_DE_SINAIS),
            $this->db->getTableList(),
            true
        );

        return $this->temSinais;
    }

    private function utc(string $data): \DateTimeImmutable
    {
        return new \DateTimeImmutable($data, new \DateTimeZone('UTC'));
    }
}
