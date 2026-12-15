<?php

namespace Prometheus\Component\Delegacao\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\Database\Exception\ExecutionFailureException;
use Prometheus\Biblioteca\Joomla\Campo\ValoresDosDominios;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ColaboradoresDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ProspeccoesDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\RegrasDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesService;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As Prospecções, os Colaboradores e as Regras pelos serviços públicos deles (ADR 0005), nunca pelas tabelas.
 */
final class VizinhosJoomla implements ProspeccoesDaDelegacao, ColaboradoresDaDelegacao, RegrasDaDelegacao
{
    public const LIMITE   = 'conducao.limite_por_lider';
    public const DECISOES = 'decisao_fila_esgotada';
    private const TIPO    = 'conducao';

    /** Conflito de gravação simultânea: leitura desatualizada (MariaDB 11.6 ou mais) e impasse (mysqli e PDO). */
    private const CONFLITO = [1020, 1213, 40001];

    public function prospeccao(int $id): ?array
    {
        return $this->prospeccoes()->prospeccao($id);
    }

    public function trocarLider(int $id, int $colaboradorId): void
    {
        $this->prospeccoes()->trocarLider($id, $colaboradorId);
    }

    public function cargaDeConducao(array $colaboradorIds): array
    {
        return $this->prospeccoes()->cargaDeConducao($colaboradorIds);
    }

    public function colaborador(int $id): ?array
    {
        return $this->colaboradores()->colaborador($id);
    }

    public function doUsuario(int $usuarioId): int
    {
        return $this->colaboradores()->doUsuario($usuarioId);
    }

    public function fila(string $area): array
    {
        return $this->colaboradores()->fila($area, self::TIPO);
    }

    /**
     * @throws  DelegacaoRecusada  SIMULTANEA: outra delegação da fila gravou antes (o banco recusa a leitura
     *                             desatualizada, 1020, ou desfaz a transação que perdeu o impasse, 1213 e 40001).
     */
    public function designar(int $colaboradorId, string $area): void
    {
        try {
            $this->colaboradores()->designar($colaboradorId, $area, self::TIPO);
        } catch (ExecutionFailureException $erro) {
            throw \in_array($erro->getCode(), self::CONFLITO, true)
                ? new DelegacaoRecusada(DelegacaoRecusada::SIMULTANEA)
                : $erro;
        }
    }

    public function limite(): ?int
    {
        $regras = Factory::getApplication()->bootComponent('com_prometheus_regras');

        try {
            $valor = $regras instanceof RegrasService ? trim($regras->valor(self::LIMITE)) : '';
        } catch (\DomainException) {
            return null;
        }

        return ctype_digit($valor) ? (int) $valor : null;
    }

    public function decisaoValida(string $codigo): bool
    {
        return ValoresDosDominios::ativo(self::DECISOES, $codigo);
    }

    /**
     * @throws  \RuntimeException  Sem as Prospecções.
     */
    private function prospeccoes(): ProspeccoesService
    {
        $servico = Factory::getApplication()->bootComponent('com_prometheus_prospeccoes');

        return $servico instanceof ProspeccoesService ? $servico
            : throw new \RuntimeException('com_prometheus_delegacao: as Prospecções não estão instaladas');
    }

    /**
     * @throws  \RuntimeException  Sem os Colaboradores.
     */
    private function colaboradores(): ColaboradoresService
    {
        $servico = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');

        return $servico instanceof ColaboradoresService ? $servico
            : throw new \RuntimeException('com_prometheus_delegacao: os Colaboradores não estão instalados');
    }
}
