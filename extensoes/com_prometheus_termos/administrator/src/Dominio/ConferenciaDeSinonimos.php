<?php

namespace Prometheus\Component\Termos\Administrator\Dominio;

/**
 * Conferência dos sinônimos proibidos do dicionário em vigor num texto (RF-I18N-006): palavra inteira, sem diferença de
 * maiúsculas, no idioma do texto. Não contam os argumentos e marcadores (%s, %1$d) nem o nome do código entre crases.
 */
final class ConferenciaDeSinonimos
{
    private const CRASES     = '/`[^`]*`/u';
    private const MARCADORES = '/%(?:\d+\$)?[-+ 0#]*\d*(?:\.\d+)?[bcdeEfFgGosuxX]/u';

    /**
     * @param   array<int|string, TermoDoDicionario>  $dicionario  Os termos em vigor, pela chave de cada um.
     */
    public function __construct(private readonly array $dicionario)
    {
    }

    /**
     * @return  Achado|null  O primeiro sinônimo proibido que o texto usa, na ordem do dicionário; null se nenhum.
     */
    public function primeiroEm(string $texto, string $idioma): ?Achado
    {
        $texto = self::semMarcadores($texto);

        if (trim($texto) === '') {
            return null;
        }

        foreach ($this->dicionario as $chave => $termo) {
            foreach ($termo->sinonimos->de($idioma) as $sinonimo) {
                if (self::usa($texto, $sinonimo)) {
                    return new Achado($sinonimo, $termo->termo($idioma), $chave);
                }
            }
        }

        return null;
    }

    /**
     * @throws  TermoRecusado  O texto usa um sinônimo proibido: "Use <termo> em vez de <sinônimo>".
     */
    public function conferir(string $texto, string $idioma): void
    {
        $achado = $this->primeiroEm($texto, $idioma);

        if ($achado !== null) {
            throw new TermoRecusado(TermoRecusado::USA_SINONIMO, $idioma, $achado->sinonimo, $achado->termo);
        }
    }

    /**
     * Palavra inteira: nem letra, nem dígito, nem sublinhado colados antes ou depois.
     */
    public static function usa(string $texto, string $sinonimo): bool
    {
        $padrao = '/(?<![\p{L}\p{N}_])' . preg_quote($sinonimo, '/') . '(?![\p{L}\p{N}_])/iu';

        return preg_match($padrao, self::semMarcadores($texto)) === 1;
    }

    private static function semMarcadores(string $texto): string
    {
        return (string) preg_replace([self::CRASES, self::MARCADORES], ' ', $texto);
    }
}
