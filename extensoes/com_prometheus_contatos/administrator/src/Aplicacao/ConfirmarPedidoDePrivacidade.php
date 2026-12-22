<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Contatos\Administrator\Dominio\ConfirmacaoDoPedido;
use Prometheus\Component\Contatos\Administrator\Dominio\PedidoPendente;

/**
 * Confirmação do pedido de privacidade pelo titular sem conta no site (RS-21, RD-04): a página pública do
 * com_prometheus_contatos, aonde o link do e-mail do núcleo leva o visitante. Repete a conferência do núcleo
 * (ConfirmacaoDoPedido) com o e-mail digitado no lugar do da conta, e deixa o pedido como o núcleo o deixaria.
 *
 * Cada tentativa é gravada antes de qualquer conferência, por endereço IP e por e-mail, e só depois se conta: duas
 * requisições ao mesmo tempo veem uma a outra, e a rajada não passa do limite. A tentativa recusada pelo limite sai,
 * para quem insiste não empurrar o prazo para a frente. Toda recusa é igual para quem pede.
 */
final class ConfirmarPedidoDePrivacidade
{
    public function __construct(
        private readonly PortasDaConfirmacao $portas,
        private readonly EfeitosDaConfirmacao $efeitos,
        private readonly Relogio $relogio
    ) {
    }

    /**
     * @throws  \RuntimeException  Sem os parâmetros do limite, ou falha do banco: quem chama mostra a recusa.
     */
    public function executar(PedidoDeConfirmacao $pedido): ResultadoDaConfirmacao
    {
        $agora    = $this->relogio->agora();
        $liberaEm = $this->contarTentativa($pedido, $agora);

        if ($liberaEm !== null) {
            return ResultadoDaConfirmacao::noLimite($liberaEm);
        }

        $achado = $this->pedidoDoCodigo($pedido);

        if ($achado === null) {
            return ResultadoDaConfirmacao::recusado();
        }

        return match (ConfirmacaoDoPedido::decidir($achado, $agora)) {
            ConfirmacaoDoPedido::CONFIRMAR => $this->confirmar($achado, $pedido->usuarioId),
            ConfirmacaoDoPedido::VENCIDO   => $this->invalidar($achado),
            default                        => ResultadoDaConfirmacao::recusado(),
        };
    }

    /**
     * @return  \DateTimeImmutable|null  null se a tentativa cabe no limite das duas chaves; senão, quando a próxima
     *                                   cabe nas duas.
     */
    private function contarTentativa(PedidoDeConfirmacao $pedido, \DateTimeImmutable $agora): ?\DateTimeImmutable
    {
        $limite     = $this->portas->limite->em($agora);
        $inicio     = $limite->inicioDaJanela($agora);
        $tentativas = $this->portas->tentativas;
        $tentativas->apagarAntesDe($inicio);

        $ids = [];

        foreach (['ip:' . $pedido->ip, 'email:' . mb_strtolower(trim($pedido->email))] as $chave) {
            $ids[$chave] = $tentativas->registrar($chave, $agora);
        }

        $liberaEm = null;

        foreach ($ids as $chave => $id) {
            $quando   = $limite->liberaEm($tentativas->outrasDesde($chave, $id, $inicio));
            $liberaEm = $quando !== null && ($liberaEm === null || $quando > $liberaEm) ? $quando : $liberaEm;
        }

        if ($liberaEm !== null) {
            $tentativas->apagar(array_values($ids));
        }

        return $liberaEm;
    }

    /**
     * O pedido pendente do e-mail cujo hash confere com o código. Sem pedido pendente, confere contra um hash qualquer,
     * para o tempo de resposta ser o mesmo.
     */
    private function pedidoDoCodigo(PedidoDeConfirmacao $pedido): ?PedidoPendente
    {
        $email     = trim($pedido->email);
        $pendentes = $email === '' ? [] : $this->portas->pedidos->pendentesDoEmail($email);
        $achado    = null;

        if ($pendentes === []) {
            $this->portas->codigo->confere($pedido->codigo, '');
        }

        foreach ($pendentes as $pendente) {
            if ($this->portas->codigo->confere($pedido->codigo, $pendente->hash) && $achado === null) {
                $achado = $pendente;
            }
        }

        return $achado;
    }

    private function confirmar(PedidoPendente $pedido, int $usuarioId): ResultadoDaConfirmacao
    {
        $confirmou = false;

        $this->efeitos->transacao->executar(function () use ($pedido, $usuarioId, &$confirmou): void {
            $confirmou = $this->portas->pedidos->confirmar($pedido->id);

            if ($confirmou) {
                $this->efeitos->trilha->registrar($pedido->id, $usuarioId);
            }
        });

        if (!$confirmou) {
            return ResultadoDaConfirmacao::recusado();
        }

        $this->efeitos->aviso->avisar($pedido->id);

        return ResultadoDaConfirmacao::confirmado();
    }

    /**
     * O código confere mas venceu: o núcleo invalida o pedido, e o titular pede um novo a quem registrou.
     */
    private function invalidar(PedidoPendente $pedido): ResultadoDaConfirmacao
    {
        $this->portas->pedidos->invalidar($pedido->id);

        return ResultadoDaConfirmacao::recusado();
    }
}
