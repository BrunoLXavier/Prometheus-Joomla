<?php

namespace Prometheus\Component\Contatos\Administrator\Dominio;

/**
 * A conferência do núcleo para confirmar um pedido de privacidade (o ConfirmModel do com_privacy), feita sem a conta
 * do titular: o pedido está pendente, tem código, o código digitado confere com o hash guardado e foi gerado há menos
 * de 24 horas. O prazo é o do núcleo, não uma regra do Prometheus, por isso não é parâmetro.
 */
final class ConfirmacaoDoPedido
{
    /** O pedido pode passar a confirmado. */
    public const CONFIRMAR = 'confirmar';

    /** O código confere, mas venceu: o núcleo invalida o pedido. */
    public const VENCIDO = 'vencido';

    /** O pedido não tem código. */
    public const RECUSAR = 'recusar';

    /** Validade do código no ConfirmModel do núcleo. */
    private const PRAZO = 'P1D';

    /**
     * @param   PedidoPendente      $pedido  O pedido pendente do e-mail digitado cujo hash conferiu com o código.
     * @param   \DateTimeImmutable  $agora   Agora.
     *
     * @return  string  Uma das constantes desta classe.
     */
    public static function decidir(PedidoPendente $pedido, \DateTimeImmutable $agora): string
    {
        if ($pedido->hash === '' || $pedido->codigoGeradoEm === null) {
            return self::RECUSAR;
        }

        return $agora > $pedido->codigoGeradoEm->add(new \DateInterval(self::PRAZO)) ? self::VENCIDO : self::CONFIRMAR;
    }
}
