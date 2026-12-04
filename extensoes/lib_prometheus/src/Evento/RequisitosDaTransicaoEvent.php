<?php

namespace Prometheus\Biblioteca\Evento;

use Joomla\CMS\Event\AbstractImmutableEvent;
use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * onPrometheusRequisitosDaTransicao: antes de uma transição, pergunta aos componentes que conferem os requisitos
 * cadastrados no com_prometheus_regras (RF-REG-002, RN-71) se o registro os cumpre. A ponte
 * (plg_system_prometheusficha) confirma que repassou o pedido e anota o componente que não pôde responder: sem a
 * ponte, ou com a falha de um componente, a transição é recusada (RF-TEM-003).
 */
final class RequisitosDaTransicaoEvent extends AbstractImmutableEvent implements ResultAwareInterface
{
    use ResultAware;

    public const NOME = 'onPrometheusRequisitosDaTransicao';

    /**
     * @param   string  $contexto      Contexto do registro no com_workflow (por exemplo com_prometheus_poc.item).
     * @param   int     $idDoRegistro  Registro que vai mudar de estágio.
     * @param   int     $transicao     Transição pedida (#__workflow_transitions.id).
     * @param   list<array{codigo: string, componente: string}>  $pedidos  Os requisitos da transição e quem confere
     *                                                                   cada um.
     */
    public function __construct(string $contexto, int $idDoRegistro, int $transicao, array $pedidos = [])
    {
        parent::__construct(
            self::NOME,
            [
                'contexto'     => $contexto,
                'idDoRegistro' => $idDoRegistro,
                'transicao'    => $transicao,
                'pedidos'      => $pedidos,
                'falhas'       => [],
                'ponte'        => false,
                'respondendo'  => '',
                'respostas'    => [],
            ]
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
     * @return  list<string>  Os componentes que conferem algum requisito pedido, sem repetição.
     */
    public function componentesPedidos(): array
    {
        return array_values(array_unique(array_column($this->arguments['pedidos'], 'componente')));
    }

    /**
     * @param   string  $componente  com_prometheus_<capacidade>.
     *
     * @return  list<string>  Os códigos que esse componente deve conferir.
     */
    public function codigosDe(string $componente): array
    {
        $codigos = [];

        foreach ($this->arguments['pedidos'] as $pedido) {
            if ($pedido['componente'] === $componente) {
                $codigos[] = $pedido['codigo'];
            }
        }

        return $codigos;
    }

    /**
     * @return  list<string>  Os componentes que deviam conferir um requisito e não responderam a ele: falharam ao
     *          iniciar, não ouvem o evento ou deixaram um código pedido a eles sem resposta.
     */
    public function semConferencia(): array
    {
        $faltam = $this->arguments['falhas'];

        foreach ($this->arguments['pedidos'] as $pedido) {
            if (!\in_array($pedido['componente'] . '/' . $pedido['codigo'], $this->arguments['respostas'], true)) {
                $faltam[] = $pedido['componente'];
            }
        }

        return array_values(array_unique($faltam));
    }

    /**
     * A ponte diz quem vai responder: a resposta só conta para o requisito pedido a esse componente. Vazio (a ponte
     * limpa depois de cada componente): a resposta não conta como conferência.
     */
    public function respondendo(string $componente): void
    {
        $this->arguments['respondendo'] = $componente;
    }

    /**
     * A ponte anota o componente que falhou; ele entra em semConferencia().
     */
    public function registrarFalha(string $componente): void
    {
        $this->arguments['falhas'][] = $componente;
    }

    /**
     * A ponte confirma que repassou o pedido; sem ela, ninguém conferiu nada.
     */
    public function confirmarPonte(): void
    {
        $this->arguments['ponte'] = true;
    }

    public function passouPelaPonte(): bool
    {
        return $this->arguments['ponte'];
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

        // O addResult() do núcleo chama esta conferência antes de guardar o resultado.
        if ($this->arguments['respondendo'] !== '') {
            $this->arguments['respostas'][] = $this->arguments['respondendo'] . '/' . $data->codigo;
        }
    }
}
