<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Contatos\Administrator\Dominio\ChaveDoEndereco;
use Prometheus\Component\Contatos\Administrator\Dominio\ConfirmacaoDoPedido;
use Prometheus\Component\Contatos\Administrator\Dominio\PedidoPendente;

/**
 * Confirmação do pedido de privacidade pelo titular sem conta no site (RS-21, RD-04): a página pública do
 * com_prometheus_contatos, aonde o link do e-mail do núcleo leva o visitante. Repete a conferência do núcleo
 * (ConfirmacaoDoPedido) com o e-mail digitado no lugar do da conta, e deixa o pedido como o núcleo o deixaria.
 *
 * Cada tentativa é gravada antes de qualquer conferência, por endereço IP (o IPv6 pelo prefixo /64, ChaveDoEndereco) e
 * pelo e-mail na forma da colação da busca (as grafias que a busca junta, com outro acento ou caixa, contam juntas, haja
 * ou não pedido), e só depois se conta: duas requisições ao mesmo tempo veem uma a outra, e a rajada não passa do
 * limite. A tentativa recusada pelo limite sai, para quem insiste não empurrar o prazo para a frente. Toda recusa é
 * igual para quem pede, também no tempo e no limite: as chaves não dependem de haver pedido, e as conferências do
 * código são sempre as mesmas em número.
 */
final class ConfirmarPedidoDePrivacidade
{
    /**
     * Conferências do código em toda tentativa: o núcleo deixa um pedido pendente por tipo (exportar e apagar), e o
     * tempo de resposta não pode dizer quantos o titular tem.
     */
    private const CONFERENCIAS = 2;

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
        // Sem os espaços das pontas, também os do Unicode (U+00A0, U+3000): o `=` da colação os ignora no fim, e a
        // forma não, e a mesma grafia contaria em outra chave.
        $email    = (string) preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $pedido->email);
        $forma    = $email === '' ? '' : $this->portas->pedidos->formaDoEmail($email);
        $liberaEm = $this->contarTentativa(['ip:' . ChaveDoEndereco::de($pedido->ip), 'email:' . $forma], $agora);

        if ($liberaEm !== null) {
            return ResultadoDaConfirmacao::noLimite($liberaEm);
        }

        $pendentes = $email === '' ? [] : $this->portas->pedidos->pendentesDoEmail($email);
        $achado    = $this->pedidoDoCodigo($pedido->codigo, $pendentes);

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
     * @param   list<string>  $chaves  As chaves da tentativa.
     *
     * @return  \DateTimeImmutable|null  null se a tentativa cabe no limite de todas as chaves; senão, quando a próxima
     *                                   cabe em todas.
     */
    private function contarTentativa(array $chaves, \DateTimeImmutable $agora): ?\DateTimeImmutable
    {
        $limite     = $this->portas->limite->em($agora);
        $inicio     = $limite->inicioDaJanela($agora);
        $tentativas = $this->portas->tentativas;
        $tentativas->apagarAntesDe($inicio);

        $ids = [];

        foreach ($chaves as $chave) {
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
     * O pedido pendente cujo hash confere com o código. Confere sempre o mesmo número de hashes, sem parar no primeiro
     * que confere: onde falta pedido, um hash qualquer (o hash vazio da porta).
     *
     * @param   list<PedidoPendente>  $pendentes  Os pedidos pendentes do e-mail.
     */
    private function pedidoDoCodigo(string $codigo, array $pendentes): ?PedidoPendente
    {
        $achado = null;

        for ($i = 0, $total = max(self::CONFERENCIAS, \count($pendentes)); $i < $total; $i++) {
            $pendente = $pendentes[$i] ?? null;
            $confere  = $this->portas->codigo->confere($codigo, $pendente->hash ?? '');
            $achado   = $confere && $achado === null ? $pendente : $achado;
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
