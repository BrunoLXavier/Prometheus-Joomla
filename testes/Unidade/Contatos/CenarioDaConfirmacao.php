<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Contatos;

use Prometheus\Component\Contatos\Administrator\Aplicacao\ApagarTentativasVencidas;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ConfirmarPedidoDePrivacidade;
use Prometheus\Component\Contatos\Administrator\Aplicacao\EfeitosDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\PedidoDeConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\PortasDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ResultadoDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Dominio\LimiteDeTentativas;
use Prometheus\Testes\Unidade\Dubles\EfeitosEmMemoria;
use Prometheus\Testes\Unidade\Dubles\LimiteFixo;
use Prometheus\Testes\Unidade\Dubles\PrivacidadeEmMemoria;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;
use Prometheus\Testes\Unidade\Dubles\TentativasEmMemoria;
use Prometheus\Testes\Unidade\Dubles\TransacaoEmMemoria;

/**
 * A confirmação do pedido de privacidade ligada aos dublês. O pedido 7, do e-mail EMAIL, tem o código ABC123, gerado
 * em 22/12/2026 às 10:00 (UTC); o limite é de 5 tentativas a cada 15 minutos, como a semente.
 */
final class CenarioDaConfirmacao
{
    public const EMAIL = 'titular@exemplo.invalid';

    public const IP = '192.0.2.10';

    public readonly TentativasEmMemoria $tentativas;

    public readonly PrivacidadeEmMemoria $privacidade;

    public readonly EfeitosEmMemoria $efeitos;

    public readonly TransacaoEmMemoria $transacao;

    public ?LimiteDeTentativas $limite;

    /** Quem pede; 0 para o visitante sem conta. */
    public int $usuarioId = 0;

    public function __construct()
    {
        $this->tentativas  = new TentativasEmMemoria();
        $this->privacidade = new PrivacidadeEmMemoria($this->tentativas);
        $this->efeitos     = new EfeitosEmMemoria();
        $this->transacao   = new TransacaoEmMemoria();
        $this->limite      = new LimiteDeTentativas(5, 15);
        $this->transacao->participar($this->privacidade, $this->efeitos);
        $this->privacidade->pedido(7, self::EMAIL, 'ABC123', '2026-12-22 10:00:00');
    }

    /**
     * @param   string  $quando  A hora do dia 22/12/2026 (12:00 ou 12:00:01) ou o instante inteiro, em UTC.
     */
    public function tentar(
        string $email,
        string $codigo,
        string $quando,
        string $ip = self::IP
    ): ResultadoDaConfirmacao {
        $portas = new PortasDaConfirmacao(
            $this->privacidade,
            $this->tentativas,
            $this->privacidade,
            new LimiteFixo($this->limite)
        );
        $caso   = new ConfirmarPedidoDePrivacidade(
            $portas,
            new EfeitosDaConfirmacao($this->transacao, $this->efeitos, $this->efeitos),
            new RelogioParado(self::instanteDe($quando))
        );

        return $caso->executar(new PedidoDeConfirmacao($email, $codigo, $ip, $this->usuarioId));
    }

    public function apagarVencidas(string $quando): int
    {
        $apagar = new ApagarTentativasVencidas(
            $this->tentativas,
            new LimiteFixo($this->limite),
            new RelogioParado(self::instanteDe($quando))
        );

        return $apagar->executar();
    }

    public static function instante(string $quando): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::instanteDe($quando), new \DateTimeZone('UTC'));
    }

    private static function instanteDe(string $quando): string
    {
        return \strlen($quando) > 8 ? $quando : '2026-12-22 ' . $quando . (\strlen($quando) === 5 ? ':00' : '');
    }
}
