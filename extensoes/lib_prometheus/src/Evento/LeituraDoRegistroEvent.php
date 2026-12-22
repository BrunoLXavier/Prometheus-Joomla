<?php

namespace Prometheus\Biblioteca\Evento;

use Joomla\CMS\Event\AbstractImmutableEvent;
use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\User\User;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * onPrometheusLeituraDoRegistro: a Auditoria pergunta ao componente dono do registro se a pessoa abre a ficha dele, com
 * a mesma regra do controlador do dono, antes de mostrar o Histórico ou o detalhe de um evento (RD-12). Só o dono do
 * contexto responde; sem resposta, a resposta é não.
 */
final class LeituraDoRegistroEvent extends AbstractImmutableEvent implements ResultAwareInterface
{
    use ResultAware;

    public const NOME = 'onPrometheusLeituraDoRegistro';

    /**
     * @param   string  $contexto      Contexto do registro (com_prometheus_prospeccoes.prospeccao).
     * @param   int     $idDoRegistro  Registro cuja ficha se quer abrir.
     * @param   User    $usuario       Quem pede.
     */
    public function __construct(string $contexto, int $idDoRegistro, User $usuario)
    {
        parent::__construct(
            self::NOME,
            ['contexto' => $contexto, 'idDoRegistro' => $idDoRegistro, 'usuario' => $usuario]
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

    public function getUsuario(): User
    {
        return $this->arguments['usuario'];
    }

    /**
     * Se a pessoa abre a ficha: ao menos um dono respondeu, e todos disseram sim.
     */
    public function permitida(): bool
    {
        $respostas = $this->arguments['result'] ?? [];

        return $respostas !== [] && !\in_array(false, $respostas, true);
    }

    /**
     * @param   mixed  $data  Resultado de um ouvinte.
     *
     * @return  void
     */
    public function typeCheckResult($data): void
    {
        if (!\is_bool($data)) {
            throw new \InvalidArgumentException(\sprintf('Event %s only accepts bool results.', $this->getName()));
        }
    }
}
