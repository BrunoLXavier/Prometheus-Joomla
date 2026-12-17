<?php

namespace Prometheus\Component\Delegacao\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\Database\Exception\ExecutionFailureException;
use Prometheus\Biblioteca\Joomla\Campo\ValoresDosDominios;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ColaboradoresDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ProspeccoesDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\RegrasDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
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
    /** Tipo da delegação => o parâmetro do limite da carga (RN-34, RN-35). */
    public const LIMITES  = [
        Delegacao::CONDUCAO => 'conducao.limite_por_lider',
        Delegacao::EXECUCAO => 'execucao.limite_por_responsavel',
    ];
    public const DECISOES = 'decisao_fila_esgotada';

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

    public function cargaDeExecucao(array $colaboradorIds): array
    {
        return $this->prospeccoes()->cargaDeExecucao($colaboradorIds);
    }

    public function passagemCompleta(int $id): bool
    {
        return $this->prospeccoes()->passagemCompleta($id);
    }

    public function responsavelPelaExecucao(int $id): ?array
    {
        return $this->prospeccoes()->responsavelPelaExecucao($id);
    }

    /**
     * A data do aceite no fuso do site (America/Sao_Paulo), como as outras datas da ficha.
     */
    public function gravarResponsavelPelaExecucao(
        int $id,
        int $colaboradorId,
        \DateTimeImmutable $quando,
        string $motivoDaTroca = ''
    ): void {
        $fuso = (string) Factory::getApplication()->get('offset', 'UTC') ?: 'UTC';

        $this->prospeccoes()->gravarResponsavelPelaExecucao(
            $id,
            $colaboradorId,
            $quando->setTimezone(new \DateTimeZone($fuso))->format('Y-m-d'),
            $motivoDaTroca
        );
    }

    public function colaborador(int $id): ?array
    {
        return $this->colaboradores()->colaborador($id);
    }

    public function doUsuario(int $usuarioId): int
    {
        return $this->colaboradores()->doUsuario($usuarioId);
    }

    public function fila(string $area, string $tipo = Delegacao::CONDUCAO): array
    {
        return $this->colaboradores()->fila($area, $tipo);
    }

    /**
     * @throws  DelegacaoRecusada  SIMULTANEA: outra delegação da fila gravou antes (o banco recusa a leitura
     *                             desatualizada, 1020, ou desfaz a transação que perdeu o impasse, 1213 e 40001).
     */
    public function designar(int $colaboradorId, string $area, string $tipo = Delegacao::CONDUCAO): void
    {
        try {
            $this->colaboradores()->designar($colaboradorId, $area, $tipo);
        } catch (ExecutionFailureException $erro) {
            throw ConflitoDeGravacao::de($erro) ?? $erro;
        }
    }

    public function limite(string $tipo = Delegacao::CONDUCAO): ?int
    {
        $regras = Factory::getApplication()->bootComponent('com_prometheus_regras');

        try {
            $valor = $regras instanceof RegrasService ? trim($regras->valor(self::LIMITES[$tipo] ?? '')) : '';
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
