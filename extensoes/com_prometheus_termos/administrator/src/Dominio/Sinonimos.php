<?php

namespace Prometheus\Component\Termos\Administrator\Dominio;

/**
 * Os sinônimos proibidos de um termo, por idioma (RF-I18N-006): as palavras que não podem aparecer na interface com o
 * sentido do termo. Cada um tem ao menos uma letra; a repetição sem diferença de maiúsculas conta uma vez.
 */
final class Sinonimos
{
    public const MAXIMO = 255;

    /**
     * @param   array<string, list<string>>  $porIdioma  Idioma => sinônimos, nos três idiomas.
     */
    private function __construct(private readonly array $porIdioma)
    {
    }

    public static function vazios(): self
    {
        return new self(array_fill_keys(array_keys(Idioma::TODOS), []));
    }

    /**
     * @param   array<string, string>  $textos  Idioma => sinônimos separados por vírgula, como a ficha os recebe.
     *
     * @throws  TermoRecusado  Sinônimo sem letra ou longo demais.
     */
    public static function deTextos(array $textos): self
    {
        return self::deListas(array_map(fn (string $texto) => explode(',', $texto), $textos));
    }

    /**
     * @param   array<string, array<string>>  $listas  Idioma => sinônimos; idioma fora dos três é ignorado.
     *
     * @throws  TermoRecusado  Sinônimo sem letra ou longo demais.
     */
    public static function deListas(array $listas): self
    {
        $porIdioma = [];

        foreach (array_keys(Idioma::TODOS) as $idioma) {
            $porIdioma[$idioma] = self::limpos($idioma, $listas[$idioma] ?? []);
        }

        return new self($porIdioma);
    }

    /**
     * @return  list<string>
     */
    public function de(string $idioma): array
    {
        return $this->porIdioma[$idioma] ?? [];
    }

    /**
     * @return  array<string, list<string>>  Idioma => sinônimos.
     */
    public function todos(): array
    {
        return $this->porIdioma;
    }

    public function texto(string $idioma): string
    {
        return implode(', ', $this->de($idioma));
    }

    /**
     * @return  self  Os que este tem e o outro não, por idioma.
     */
    public function alemDe(self $outros): self
    {
        $novos = [];

        foreach ($this->porIdioma as $idioma => $lista) {
            $antes          = array_map([self::class, 'chave'], $outros->de($idioma));
            $novos[$idioma] = array_values(array_filter(
                $lista,
                fn (string $s) => !\in_array(self::chave($s), $antes, true)
            ));
        }

        return new self($novos);
    }

    /**
     * @return  self  Os deste mais os do outro que ainda não estão aqui.
     */
    public function somados(self $outros): self
    {
        $soma = [];

        foreach ($this->porIdioma as $idioma => $lista) {
            $soma[$idioma] = array_merge($lista, $outros->alemDe($this)->de($idioma));
        }

        return new self($soma);
    }

    public function vazio(): bool
    {
        return array_merge(...array_values($this->porIdioma)) === [];
    }

    public function igual(self $outros): bool
    {
        return $this->alemDe($outros)->vazio() && $outros->alemDe($this)->vazio();
    }

    /**
     * @return  array<string, string>  sinonimos_pt_br... => sinônimos separados por vírgula, como a ficha e a auditoria
     *                                 os mostram.
     */
    public function campos(): array
    {
        $campos = [];

        foreach (Idioma::TODOS as $idioma => $sufixo) {
            $campos['sinonimos_' . $sufixo] = $this->texto($idioma);
        }

        return $campos;
    }

    /**
     * @param   array<mixed>  $lista  Sinônimos de um idioma.
     *
     * @return  list<string>
     *
     * @throws  TermoRecusado
     */
    private static function limpos(string $idioma, array $lista): array
    {
        $limpos = [];

        foreach ($lista as $sinonimo) {
            $sinonimo = trim((string) preg_replace('/\s+/u', ' ', (string) $sinonimo));

            if ($sinonimo === '' || isset($limpos[self::chave($sinonimo)])) {
                continue;
            }

            if (!preg_match('/\p{L}/u', $sinonimo)) {
                throw new TermoRecusado(TermoRecusado::SINONIMO_SEM_LETRA, $idioma, $sinonimo);
            }

            if (mb_strlen($sinonimo) > self::MAXIMO) {
                throw new TermoRecusado(TermoRecusado::SINONIMO_LONGO, $idioma, mb_substr($sinonimo, 0, 40));
            }

            $limpos[self::chave($sinonimo)] = $sinonimo;
        }

        return array_values($limpos);
    }

    private static function chave(string $sinonimo): string
    {
        return mb_strtolower($sinonimo);
    }
}
