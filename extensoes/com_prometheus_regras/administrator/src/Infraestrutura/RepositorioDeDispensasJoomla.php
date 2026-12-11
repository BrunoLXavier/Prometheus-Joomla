<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\Exception\ExecutionFailureException;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\RepositorioDeDispensas;
use Prometheus\Component\Regras\Administrator\Dominio\Dispensa;
use Prometheus\Component\Regras\Administrator\Dominio\DispensaRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\Encerramento;
use Prometheus\Component\Regras\Administrator\Dominio\RegistroDispensado;
use Prometheus\Component\Regras\Administrator\Dominio\SituacaoDaDispensa;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As dispensas em #__prometheus_regras_dispensa e o grupo de dispensa do requisito em _requisito_transicao. O índice
 * único (requisito, contexto, registro, ativa) recusa a segunda dispensa ativa gravada ao mesmo tempo.
 */
final class RepositorioDeDispensasJoomla implements RepositorioDeDispensas
{
    private const COLUNAS = ['id', 'concedida_por', 'situacao'];

    private const CHAVE_REPETIDA = 1062;

    private const INDICE_DA_ATIVA = 'idx_requisito_registro_ativa';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function grupoDoRequisito(int $requisitoId): ?int
    {
        $db    = $this->db;
        $ativo = Situacao::Ativo->value;
        $grupo = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('grupo_dispensa'))
                ->from($db->quoteName(RepositorioDeRequisitosJoomla::REQUISITOS))
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':id', $requisitoId, ParameterType::INTEGER)
                ->bind(':ativo', $ativo)
        )->loadResult();

        return $grupo === null ? null : (int) $grupo;
    }

    public function temAtiva(int $requisitoId, RegistroDispensado $registro): bool
    {
        $db       = $this->db;
        $consulta = $this->doRegistro($registro)
            ->select('COUNT(*)')
            ->where($db->quoteName('requisito_id') . ' = :requisito')
            ->bind(':requisito', $requisitoId, ParameterType::INTEGER);

        return (int) $db->setQuery($consulta)->loadResult() > 0;
    }

    public function conceder(PedidoDeDispensa $pedido, string $motivo, \DateTimeImmutable $quando): int
    {
        $hora  = $quando->format('Y-m-d H:i:s');
        $linha = (object) [
            'requisito_id'  => $pedido->requisitoId,
            'contexto'      => $pedido->registro->contexto,
            'registro_id'   => $pedido->registro->id,
            'motivo'        => $motivo,
            'situacao'      => SituacaoDaDispensa::Ativa->value,
            'concedida_por' => $pedido->usuarioId,
            'concedida_em'  => $hora,
            'created'       => $hora,
            'created_by'    => $pedido->usuarioId,
            'modified'      => $hora,
            'modified_by'   => $pedido->usuarioId,
        ];

        try {
            $this->db->insertObject(RepositorioDeRequisitosJoomla::DISPENSAS, $linha, 'id');
        } catch (ExecutionFailureException $e) {
            // A corrida que a conferência prévia não pega: o índice único da ativa recusa a segunda, e ela vira a
            // mesma recusa de negócio. Qualquer outra falha do banco sobe como está.
            if ((int) $e->getCode() === self::CHAVE_REPETIDA && str_contains($e->getMessage(), self::INDICE_DA_ATIVA)) {
                throw new DispensaRecusada(DispensaRecusada::JA_DISPENSADO);
            }

            throw $e;
        }

        return (int) $linha->id;
    }

    public function porId(int $id): ?Dispensa
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(self::COLUNAS))
                ->from($db->quoteName(RepositorioDeRequisitosJoomla::DISPENSAS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return $linha === null ? null : self::dispensa($linha);
    }

    public function ativasDoRegistro(RegistroDispensado $registro): array
    {
        $consulta = $this->doRegistro($registro)
            ->select($this->db->quoteName(self::COLUNAS))
            ->order($this->db->quoteName('id'));

        return array_map(self::dispensa(...), $this->db->setQuery($consulta)->loadObjectList());
    }

    public function encerrar(int $dispensaId, Encerramento $encerramento): bool
    {
        $db        = $this->db;
        $hora      = $encerramento->quando->format('Y-m-d H:i:s');
        $usuario   = $encerramento->usuarioId;
        $ativa     = SituacaoDaDispensa::Ativa->value;
        $encerrada = SituacaoDaDispensa::Encerrada->value;
        $motivo    = $encerramento->motivo;
        $consulta  = $db->createQuery()
            ->update($db->quoteName(RepositorioDeRequisitosJoomla::DISPENSAS))
            ->set($db->quoteName('situacao') . ' = :encerrada')
            ->set($db->quoteName('encerrada_por') . ' = :usuario')
            ->set($db->quoteName('encerrada_em') . ' = :hora')
            ->set($db->quoteName('motivo_encerramento') . ' = :motivo')
            ->set($db->quoteName('modified') . ' = :hora2')
            ->set($db->quoteName('modified_by') . ' = :usuario2')
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('situacao') . ' = :ativa')
            ->bind(':encerrada', $encerrada)
            ->bind([':usuario', ':usuario2'], $usuario, ParameterType::INTEGER)
            ->bind([':hora', ':hora2'], $hora)
            ->bind(':motivo', $motivo, $motivo === null ? ParameterType::NULL : ParameterType::STRING)
            ->bind(':id', $dispensaId, ParameterType::INTEGER)
            ->bind(':ativa', $ativa);

        $db->setQuery($consulta)->execute();

        return $db->getAffectedRows() > 0;
    }

    /**
     * Consulta das dispensas ativas do registro, sem as colunas.
     */
    private function doRegistro(RegistroDispensado $registro): \Joomla\Database\QueryInterface
    {
        $db       = $this->db;
        $contexto = $registro->contexto;
        $id       = $registro->id;
        $ativa    = SituacaoDaDispensa::Ativa->value;

        return $db->createQuery()
            ->from($db->quoteName(RepositorioDeRequisitosJoomla::DISPENSAS))
            ->where($db->quoteName('contexto') . ' = :contexto')
            ->where($db->quoteName('registro_id') . ' = :registro')
            ->where($db->quoteName('situacao') . ' = :ativa')
            ->bind(':contexto', $contexto)
            ->bind(':registro', $id, ParameterType::INTEGER)
            ->bind(':ativa', $ativa);
    }

    private static function dispensa(object $linha): Dispensa
    {
        return new Dispensa(
            (int) $linha->id,
            (int) $linha->concedida_por,
            SituacaoDaDispensa::from((string) $linha->situacao)
        );
    }
}
