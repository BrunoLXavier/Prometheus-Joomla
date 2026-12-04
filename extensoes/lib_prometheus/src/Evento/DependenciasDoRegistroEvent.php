<?php

namespace Prometheus\Biblioteca\Evento;

use Joomla\CMS\Event\AbstractImmutableEvent;
use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * onPrometheusDependenciasDoRegistro: antes da exclusão definitiva de um registro (por exemplo, uma empresa), o
 * componente dono pergunta aos outros quantos registros deles o citam (RD-14, RF-BAS-002). Quem cita responde pelos
 * seus registros, sem que o dono leia a tabela alheia nem dependa do componente de quem cita (ADR 0005).
 */
final class DependenciasDoRegistroEvent extends AbstractImmutableEvent implements ResultAwareInterface
{
    use ResultAware;

    public const NOME = 'onPrometheusDependenciasDoRegistro';

    /**
     * @param   string  $contexto      Contexto do registro (com_prometheus_<capacidade>.<entidade>).
     * @param   int     $idDoRegistro  Registro que se quer excluir.
     */
    public function __construct(string $contexto, int $idDoRegistro)
    {
        parent::__construct(self::NOME, ['contexto' => $contexto, 'idDoRegistro' => $idDoRegistro]);
    }

    public function getContexto(): string
    {
        return $this->arguments['contexto'];
    }

    public function getIdDoRegistro(): int
    {
        return $this->arguments['idDoRegistro'];
    }

    /**
     * @return  list<Dependencia>  Os registros que citam o pedido, um item por tipo de registro.
     */
    public function dependencias(): array
    {
        return array_values($this->arguments['result'] ?? []);
    }

    /**
     * @param   mixed  $data  Resultado de um ouvinte.
     *
     * @return  void
     */
    public function typeCheckResult($data): void
    {
        if (!$data instanceof Dependencia) {
            throw new \InvalidArgumentException(
                \sprintf('Event %s only accepts Dependencia results.', $this->getName())
            );
        }
    }
}
