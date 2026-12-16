<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

/**
 * Sobe o servidor-ptax.php com o certificado de teste que o ferramentas/confiar-certificado-ptax.sh emitiu e pôs na
 * confiança do sistema do contêiner (o transporte do Joomla não aceita outro sem mexer no núcleo).
 */
trait ServidorDaPtax
{
    protected static int $porta = 0;

    /** @var resource|null */
    private static $processo = null;

    private static string $pasta = '';

    public static function setUpBeforeClass(): void
    {
        $certificado = (getenv('PASTA_CERTIFICADO') ?: '/var/www/prometheus-teste-ptax') . '/servidor.pem';

        if (!is_readable($certificado)) {
            self::fail("Sem o certificado de teste ({$certificado}): rode o ferramentas/confiar-certificado-ptax.sh "
                . 'no contêiner, como root.');
        }

        self::$pasta = sys_get_temp_dir() . '/prometheus-ptax-' . getmypid();
        @mkdir(self::$pasta, 0700);
        $porta          = self::$pasta . '/porta';
        self::$processo = proc_open(
            [PHP_BINARY, __DIR__ . '/servidor-ptax.php', $certificado, $porta, self::$pasta . '/pedido'],
            [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $tubos
        ) ?: null;

        for ($i = 0; $i < 50 && !is_file($porta); $i++) {
            usleep(100000);
        }

        self::$porta = (int) @file_get_contents($porta);
        self::assertGreaterThan(0, self::$porta, 'O servidor https falso não subiu.');
    }

    public static function tearDownAfterClass(): void
    {
        if (\is_resource(self::$processo)) {
            proc_terminate(self::$processo);
            proc_close(self::$processo);
        }

        array_map('unlink', glob(self::$pasta . '/*') ?: []);
        @rmdir(self::$pasta);
    }

    private function ultimoPedido(): string
    {
        return (string) file_get_contents(self::$pasta . '/pedido');
    }
}
