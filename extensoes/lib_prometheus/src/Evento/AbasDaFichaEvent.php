<?php

namespace Prometheus\Biblioteca\Evento;

use Joomla\CMS\Event\AbstractImmutableEvent;
use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * onPrometheusAbasDaFicha: a ficha de um registro pergunta às outras extensões que abas elas acrescentam.
 */
final class AbasDaFichaEvent extends AbstractImmutableEvent implements ResultAwareInterface
{
    use ResultAware;

    public const NOME = 'onPrometheusAbasDaFicha';

    /**
     * @param   string  $contexto      Contexto do registro (por exemplo com_prometheus_poc.item).
     * @param   int     $idDoRegistro  Registro cuja ficha se monta.
     */
    public function __construct(string $contexto, int $idDoRegistro)
    {
        parent::__construct(self::NOME, ['contexto' => $contexto, 'idDoRegistro' => $idDoRegistro, 'falhas' => []]);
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
     * A ponte anota o componente que não pôde responder: a aba dele não sai, e a ficha avisa.
     */
    public function registrarFalha(string $componente): void
    {
        $this->arguments['falhas'][] = $componente;
    }

    /**
     * @return  list<string>  Os componentes que não puderam responder.
     */
    public function falhas(): array
    {
        return $this->arguments['falhas'];
    }

    /**
     * @return  AbaDaFicha[]  Abas em ordem crescente de "ordem".
     */
    public function abas(): array
    {
        $abas = $this->arguments['result'] ?? [];
        usort($abas, fn (AbaDaFicha $a, AbaDaFicha $b) => $a->ordem <=> $b->ordem);

        return $abas;
    }

    /**
     * @param   mixed  $data  Resultado de um ouvinte.
     *
     * @return  void
     */
    public function typeCheckResult($data): void
    {
        if (!$data instanceof AbaDaFicha) {
            throw new \InvalidArgumentException(
                \sprintf('Event %s only accepts AbaDaFicha results.', $this->getName())
            );
        }
    }
}
