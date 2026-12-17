<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Biblioteca\Parametro\VigenciaRecusada;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\ParametrosComVigencia;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;
use Prometheus\Component\Regras\Administrator\Dominio\ValorRecusado;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Parâmetros e vigências em #__prometheus_regras_parametro e _vigencia, datas em UTC. A vigência se identifica pelo
 * parâmetro e pelo início; a cancelada fica gravada (situação inativo, com o motivo) e não volta a ser lida.
 */
final class RepositorioDeParametrosJoomla implements ParametrosComVigencia
{
    public const PARAMETROS = '#__prometheus_regras_parametro';
    public const VIGENCIAS  = '#__prometheus_regras_vigencia';

    private const FORMATO = 'Y-m-d H:i:s';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @throws  VigenciaRecusada  Parâmetro que não existe não tem vigência (SEM_VIGENCIA).
     */
    public function porCodigo(string $codigo): Parametro
    {
        $id = $this->idDe($codigo) ?? throw new VigenciaRecusada(VigenciaRecusada::SEM_VIGENCIA);

        $vigencias = array_map(
            fn (object $linha): Vigencia => new Vigencia(
                (string) $linha->valor,
                $this->utc((string) $linha->inicio),
                $linha->fim === null ? null : $this->utc((string) $linha->fim),
                (string) $linha->motivo
            ),
            $this->linhasAtivas($id)
        );

        return new Parametro($codigo, $vigencias);
    }

    public function gravar(Parametro $p): void
    {
        $id     = $this->idDe($p->codigo) ?? throw new VigenciaRecusada(VigenciaRecusada::SEM_VIGENCIA);
        $gravadas = [];

        foreach ($this->linhasAtivas($id) as $linha) {
            $gravadas[(string) $linha->inicio] = $linha;
        }

        foreach ($p->vigencias() as $vigencia) {
            $inicio = $this->texto($vigencia->inicio);
            $fim    = $vigencia->fim === null ? null : $this->texto($vigencia->fim);

            if (!isset($gravadas[$inicio])) {
                $this->inserir($id, $vigencia, $this->usuario());
            } elseif ($gravadas[$inicio]->fim !== $fim) {
                $this->mudarFim((int) $gravadas[$inicio]->id, $fim);
            }
        }
    }

    public function codigoDe(int $parametroId): string
    {
        $codigo = $this->coluna('codigo', $parametroId);

        return $codigo === null ? throw new RegistroInexistente($parametroId) : (string) $codigo;
    }

    public function tipoDe(string $codigo): TipoDoParametro
    {
        $id = $this->idDe($codigo) ?? throw new VigenciaRecusada(VigenciaRecusada::SEM_VIGENCIA);

        return TipoDoParametro::from((string) $this->coluna('tipo', $id));
    }

    /**
     * Muda o tipo de um parâmetro já semeado (RegrasService::acertarTipo()), se as vigências que ainda valem ou vão
     * valer (as que não acabaram) cabem no tipo novo. Idempotente.
     *
     * @return  bool  Se o parâmetro ficou com o tipo; false se não existe ou se uma vigência não cabe nele.
     */
    public function acertarTipo(string $codigo, TipoDoParametro $tipo): bool
    {
        $id = $this->idDe($codigo);

        if ($id === null) {
            return false;
        }

        if ((string) $this->coluna('tipo', $id) === $tipo->value) {
            return true;
        }

        $agora = $this->texto(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

        foreach ($this->linhasAtivas($id) as $linha) {
            $vale = $linha->fim === null || (string) $linha->fim > $agora;

            if ($vale && !$this->cabe($tipo, (string) $linha->valor)) {
                return false;
            }
        }

        $db        = $this->db;
        $valorTipo = $tipo->value;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(self::PARAMETROS))
                ->set($db->quoteName('tipo') . ' = :tipo')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':tipo', $valorTipo)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();

        return true;
    }

    private function cabe(TipoDoParametro $tipo, string $valor): bool
    {
        try {
            $tipo->normalizar($valor);

            return true;
        } catch (ValorRecusado) {
            return false;
        }
    }

    public function moedaDe(string $codigo): ?string
    {
        $id    = $this->idDe($codigo) ?? throw new VigenciaRecusada(VigenciaRecusada::SEM_VIGENCIA);
        $moeda = $this->coluna('moeda', $id);

        return $moeda === null ? null : (string) $moeda;
    }

    public function renovacaoAnual(string $codigo): bool
    {
        $id = $this->idDe($codigo);

        return $id !== null && (int) $this->coluna('renovacao_anual', $id) === 1;
    }

    public function inicioDaVigencia(int $vigenciaId, int $parametroId): \DateTimeImmutable
    {
        $db    = $this->db;
        $ativo = Situacao::Ativo->value;

        $inicio = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('inicio'))
                ->from($db->quoteName(self::VIGENCIAS))
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('parametro_id') . ' = :parametro')
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':id', $vigenciaId, ParameterType::INTEGER)
                ->bind(':parametro', $parametroId, ParameterType::INTEGER)
                ->bind(':ativo', $ativo)
        )->loadResult();

        return $inicio === null ? throw new RegistroInexistente($vigenciaId) : $this->utc((string) $inicio);
    }

    public function cancelar(int $vigenciaId, string $motivo): void
    {
        $db       = $this->db;
        $inativo  = Situacao::Inativo->value;
        $agora    = Factory::getDate()->toSql();
        $usuario  = $this->usuario();

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(self::VIGENCIAS))
                ->set($db->quoteName('situacao') . ' = :inativo')
                ->set($db->quoteName('motivo_inativacao') . ' = :motivo')
                ->set($db->quoteName('modified') . ' = :agora')
                ->set($db->quoteName('modified_by') . ' = :usuario')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':inativo', $inativo)
                ->bind(':motivo', $motivo)
                ->bind(':agora', $agora)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
                ->bind(':id', $vigenciaId, ParameterType::INTEGER)
        )->execute();
    }

    /**
     * @return  list<object>  Vigências que valem (não canceladas), com id, valor, inicio, fim e motivo.
     */
    private function linhasAtivas(int $parametroId): array
    {
        $db    = $this->db;
        $ativo = Situacao::Ativo->value;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'valor', 'inicio', 'fim', 'motivo']))
                ->from($db->quoteName(self::VIGENCIAS))
                ->where($db->quoteName('parametro_id') . ' = :parametro')
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':parametro', $parametroId, ParameterType::INTEGER)
                ->bind(':ativo', $ativo)
                ->order($db->quoteName('inicio'))
        )->loadObjectList();
    }

    /**
     * Uma vigência nova, em nome de quem age (0: o Sistema), sem conferir as outras: quem chama já as conferiu.
     */
    public function inserir(int $parametroId, Vigencia $vigencia, int $usuario): void
    {
        $agora   = Factory::getDate()->toSql();
        $linha   = (object) [
            'parametro_id' => $parametroId,
            'valor'        => $vigencia->valor,
            'inicio'       => $this->texto($vigencia->inicio),
            'fim'          => $vigencia->fim === null ? null : $this->texto($vigencia->fim),
            'motivo'       => $vigencia->motivo,
            'situacao'     => Situacao::Ativo->value,
            'created'      => $agora,
            'created_by'   => $usuario,
            'modified'     => $agora,
            'modified_by'  => $usuario,
        ];

        $this->db->insertObject(self::VIGENCIAS, $linha);
    }

    private function mudarFim(int $vigenciaId, ?string $fim): void
    {
        $db = $this->db;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(self::VIGENCIAS))
                ->set($db->quoteName('fim') . ' = :fim')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':fim', $fim, $fim === null ? ParameterType::NULL : ParameterType::STRING)
                ->bind(':id', $vigenciaId, ParameterType::INTEGER)
        )->execute();
    }

    private function idDe(string $codigo): ?int
    {
        $db = $this->db;
        $id = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(self::PARAMETROS))
                ->where($db->quoteName('codigo') . ' = :codigo')
                ->bind(':codigo', $codigo)
        )->loadResult();

        return $id === null ? null : (int) $id;
    }

    private function coluna(string $coluna, int $id): mixed
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName($coluna))
                ->from($db->quoteName(self::PARAMETROS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();
    }

    private function usuario(): int
    {
        return (int) (Factory::getApplication()->getIdentity()->id ?? 0);
    }

    private function texto(\DateTimeImmutable $data): string
    {
        return $data->setTimezone(new \DateTimeZone('UTC'))->format(self::FORMATO);
    }

    private function utc(string $data): \DateTimeImmutable
    {
        return new \DateTimeImmutable($data, new \DateTimeZone('UTC'));
    }
}
