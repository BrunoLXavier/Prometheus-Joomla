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
 * onPrometheusUsoDoValor: antes da exclusão definitiva de um valor de domínio ou de uma moeda, o
 * com_prometheus_configuracao pergunta aos componentes que guardam o código quantos registros o usam (RD-14,
 * RF-BAS-002). Quem está abaixo não lê a tabela de quem está acima: cada componente responde pelos seus registros.
 */
final class UsoDoValorEvent extends AbstractImmutableEvent implements ResultAwareInterface
{
    use ResultAware;

    public const NOME = 'onPrometheusUsoDoValor';

    /**
     * Domínio das moedas, pelo código ISO 4217. O código de um domínio de verdade não leva ponto, então não colide.
     */
    public const MOEDA = 'moeda.iso4217';

    /**
     * @param   string  $dominio  Código do domínio (ou MOEDA).
     * @param   string  $codigo   Código do valor (ou da moeda).
     */
    public function __construct(string $dominio, string $codigo)
    {
        parent::__construct(self::NOME, ['dominio' => $dominio, 'codigo' => $codigo]);
    }

    public function getDominio(): string
    {
        return $this->arguments['dominio'];
    }

    public function getCodigo(): string
    {
        return $this->arguments['codigo'];
    }

    /**
     * @return  list<Dependencia>  Os registros que usam o valor, um item por tipo de registro.
     */
    public function usos(): array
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
