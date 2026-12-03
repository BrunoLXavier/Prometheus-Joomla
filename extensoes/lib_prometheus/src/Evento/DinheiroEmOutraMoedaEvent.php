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
 * onPrometheusDinheiroEmOutraMoeda: antes de trocar a moeda base, o com_prometheus_regras pergunta aos componentes se
 * guardam valor em dinheiro numa moeda diferente da base vigente (trava da RD-15). Quem está abaixo não lê a tabela
 * de quem está acima: cada componente com campo de dinheiro responde pelos seus registros.
 */
final class DinheiroEmOutraMoedaEvent extends AbstractImmutableEvent implements ResultAwareInterface
{
    use ResultAware;

    public const NOME = 'onPrometheusDinheiroEmOutraMoeda';

    /**
     * @param   string  $moedaBase  Código ISO 4217 da moeda base vigente.
     */
    public function __construct(string $moedaBase)
    {
        parent::__construct(self::NOME, ['moedaBase' => $moedaBase]);
    }

    public function getMoedaBase(): string
    {
        return $this->arguments['moedaBase'];
    }

    /**
     * @return  list<Dependencia>  Os registros com dinheiro em outra moeda, um item por tipo de registro.
     */
    public function registros(): array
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
