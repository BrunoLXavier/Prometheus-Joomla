<?php

namespace Prometheus\Biblioteca\Evento;

use Joomla\CMS\Event\AbstractImmutableEvent;
use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * onPrometheusCargaDoColaborador: o com_prometheus_colaboradores pergunta a carga de cada colaborador (RN-34, RN-35,
 * D-18) a quem guarda as prospecções e os projetos, que estão acima dele. Cada ouvinte responde com o que conta
 * (conducao, as prospecções em que é Líder; execucao, os projetos de que é Responsável); sem resposta, não há dado.
 */
final class CargaDoColaboradorEvent extends AbstractImmutableEvent implements ResultAwareInterface
{
    use ResultAware;

    public const NOME = 'onPrometheusCargaDoColaborador';

    /** O que se conta: o tipo da fila a que a carga corresponde. */
    public const TIPOS = ['conducao', 'execucao'];

    /**
     * @param   list<int>  $ids  Os colaboradores.
     */
    public function __construct(array $ids)
    {
        parent::__construct(self::NOME, ['ids' => $ids]);
    }

    /**
     * @return  list<int>
     */
    public function getIds(): array
    {
        return $this->arguments['ids'];
    }

    /**
     * @return  array<int, array<string, int|null>>  Colaborador => tipo => quantos; null no que ninguém contou.
     */
    public function cargas(): array
    {
        $cargas = array_fill_keys($this->getIds(), array_fill_keys(self::TIPOS, null));

        foreach ($this->arguments['result'] ?? [] as $resposta) {
            foreach ($resposta as $id => $contagem) {
                foreach (array_intersect_key($contagem, array_flip(self::TIPOS)) as $tipo => $quantos) {
                    if (isset($cargas[$id])) {
                        $cargas[$id][$tipo] = (int) $quantos;
                    }
                }
            }
        }

        return $cargas;
    }

    /**
     * @param   mixed  $data  Resultado de um ouvinte: colaborador => tipo => quantos.
     *
     * @return  void
     */
    public function typeCheckResult($data): void
    {
        if (!\is_array($data) || array_filter($data, fn ($contagem) => !\is_array($contagem)) !== []) {
            throw new \InvalidArgumentException(
                \sprintf('Event %s only accepts arrays of counts per collaborator.', $this->getName())
            );
        }
    }
}
