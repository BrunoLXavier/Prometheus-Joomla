<?php

namespace Prometheus\Biblioteca\Evento;

use Joomla\CMS\Event\AbstractImmutableEvent;
use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * onPrometheusProspeccoesAceitasDaRaiz: o com_prometheus_empresas pergunta quantas prospecções Aceitas a raiz do CNPJ
 * teve desde uma data (RN-25, empresa nova). Quem guarda as prospecções, acima dele, responde com o número; sem
 * resposta, a contagem é zero.
 */
final class ProspeccoesAceitasDaRaizEvent extends AbstractImmutableEvent implements ResultAwareInterface
{
    use ResultAware;

    public const NOME = 'onPrometheusProspeccoesAceitasDaRaiz';

    /**
     * @param   string              $raiz    Raiz do CNPJ, 8 posições.
     * @param   \DateTimeImmutable  $inicio  Primeiro dia do período.
     */
    public function __construct(string $raiz, \DateTimeImmutable $inicio)
    {
        parent::__construct(self::NOME, ['raiz' => $raiz, 'inicio' => $inicio]);
    }

    public function getRaiz(): string
    {
        return $this->arguments['raiz'];
    }

    public function getInicio(): \DateTimeImmutable
    {
        return $this->arguments['inicio'];
    }

    /**
     * Soma das respostas.
     */
    public function quantas(): int
    {
        return (int) array_sum($this->arguments['result'] ?? []);
    }

    /**
     * @param   mixed  $data  Resultado de um ouvinte: quantas.
     *
     * @return  void
     */
    public function typeCheckResult($data): void
    {
        if (!\is_int($data) || $data < 0) {
            throw new \InvalidArgumentException(\sprintf('Event %s only accepts counts.', $this->getName()));
        }
    }
}
