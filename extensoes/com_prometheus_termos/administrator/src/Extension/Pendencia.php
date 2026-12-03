<?php

namespace Prometheus\Component\Termos\Administrator\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Uma linha das Traduções pendentes (RF-I18N-004): o texto em pt-BR, de onde vem, o idioma, o que falta (a tradução ou
 * trocar um sinônimo proibido) e onde se traduz.
 */
final class Pendencia
{
    public const ARQUIVO = 'arquivo';
    public const VALOR   = 'valor';
    public const MOEDA   = 'moeda';
    public const EMAIL   = 'email';

    public const ORIGENS = [self::ARQUIVO, self::VALOR, self::MOEDA, self::EMAIL];

    /**
     * Idioma da pendência e, se é sinônimo proibido, a palavra e o termo a usar; sem palavra, falta a tradução.
     */
    public string $idioma = '';
    public string $sinonimo = '';
    public string $termo = '';

    /**
     * @param   string  $origem  Uma das ORIGENS.
     * @param   string  $onde    O arquivo, o domínio, a moeda ou o modelo de e-mail.
     * @param   string  $texto   O texto em pt-BR (ou a chave, se nem ele existe).
     * @param   string  $link    URL relativa de onde se traduz.
     */
    public function __construct(
        public readonly string $origem,
        public readonly string $onde,
        public readonly string $texto,
        public readonly string $link
    ) {
    }

    public function em(string $idioma, string $sinonimo = '', string $termo = ''): self
    {
        $copia           = clone $this;
        $copia->idioma   = $idioma;
        $copia->sinonimo = $sinonimo;
        $copia->termo    = $termo;

        return $copia;
    }
}
