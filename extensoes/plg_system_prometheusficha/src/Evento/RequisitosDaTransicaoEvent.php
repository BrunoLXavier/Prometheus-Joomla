<?php

namespace Prometheus\Plugin\System\Ficha\Evento;

use Joomla\CMS\Event\AbstractImmutableEvent;
use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * onPrometheusRequisitosDaTransicao: antes de uma transição, pergunta às outras extensões o que o registro precisa
 * cumprir.
 */
final class RequisitosDaTransicaoEvent extends AbstractImmutableEvent implements ResultAwareInterface
{
    use ResultAware;

    public const NOME = 'onPrometheusRequisitosDaTransicao';

    /**
     * @param   string  $contexto      Contexto do registro no com_workflow (por exemplo com_prometheus_poc.item).
     * @param   int     $idDoRegistro  Registro que vai mudar de estágio.
     * @param   int     $transicao     Transição pedida (#__workflow_transitions.id).
     */
    public function __construct(string $contexto, int $idDoRegistro, int $transicao)
    {
        parent::__construct(
            self::NOME,
            ['contexto' => $contexto, 'idDoRegistro' => $idDoRegistro, 'transicao' => $transicao]
        );
    }

    public function getContexto(): string
    {
        return $this->arguments['contexto'];
    }

    public function getIdDoRegistro(): int
    {
        return $this->arguments['idDoRegistro'];
    }

    public function getTransicao(): int
    {
        return $this->arguments['transicao'];
    }

    /**
     * @return  RequisitoDaTransicao[]  Os requisitos que o registro ainda não cumpre.
     */
    public function pendentes(): array
    {
        return array_values(
            array_filter(
                $this->arguments['result'] ?? [],
                fn (RequisitoDaTransicao $requisito) => !$requisito->cumprido
            )
        );
    }

    /**
     * @param   mixed  $data  Resultado de um ouvinte.
     *
     * @return  void
     */
    public function typeCheckResult($data): void
    {
        if (!$data instanceof RequisitoDaTransicao) {
            throw new \InvalidArgumentException(
                \sprintf('Event %s only accepts RequisitoDaTransicao results.', $this->getName())
            );
        }
    }
}
