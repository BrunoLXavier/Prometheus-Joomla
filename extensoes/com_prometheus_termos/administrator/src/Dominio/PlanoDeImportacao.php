<?php

namespace Prometheus\Component\Termos\Administrator\Dominio;

/**
 * O que a importação de um dicionario.json muda no cadastro (RF-I18N-005): os termos do arquivo que o cadastro não tem
 * entram, e os que ele já tem (de qualquer situação) ganham os sinônimos do arquivo que ainda não têm. Nada sai e nada
 * do que o Administrador gravou é sobrescrito: o que se grava no sistema vence o arquivo (RF-I18N-006).
 */
final class PlanoDeImportacao
{
    /**
     * @param   array<int, TermoDoDicionario>  $novos       Posição no arquivo (a partir de 0) => termo que entra.
     * @param   array<string, Sinonimos>       $acrescimos  Código do termo existente => sinônimos que ele ganha.
     * @param   int                            $mantidos    Termos do cadastro que o arquivo não traz e que ficam.
     */
    private function __construct(
        public readonly array $novos,
        public readonly array $acrescimos,
        public readonly int $mantidos
    ) {
    }

    /**
     * @param   array<string, TermoDoDicionario>  $existentes  Código => termo do cadastro, de qualquer situação.
     * @param   list<TermoDoDicionario>           $arquivo     Termos do arquivo.
     */
    public static function de(array $existentes, array $arquivo): self
    {
        $novos      = [];
        $acrescimos = [];
        $noArquivo  = [];

        foreach ($arquivo as $posicao => $termo) {
            $noArquivo[$termo->codigo] = true;
            $existente                 = $existentes[$termo->codigo] ?? null;

            if ($existente === null) {
                $novos[$posicao] = $termo;
                continue;
            }

            $ganha = $termo->sinonimos->alemDe($existente->sinonimos);

            if (!$ganha->vazio()) {
                $acrescimos[$termo->codigo] = $ganha;
            }
        }

        return new self($novos, $acrescimos, \count(array_diff_key($existentes, $noArquivo)));
    }

    public function vazio(): bool
    {
        return $this->novos === [] && $this->acrescimos === [];
    }

    public function quantosSinonimos(): int
    {
        $total = 0;

        foreach ($this->acrescimos as $sinonimos) {
            $total += \count(array_merge(...array_values($sinonimos->todos())));
        }

        return $total;
    }

    /**
     * O dicionário como fica depois da importação, para conferir os textos dos termos novos.
     *
     * @param   array<int|string, TermoDoDicionario>  $ativos  Os termos ativos do cadastro.
     *
     * @return  array<int|string, TermoDoDicionario>
     */
    public function dicionarioDepois(array $ativos): array
    {
        foreach ($ativos as $chave => $termo) {
            if (isset($this->acrescimos[$termo->codigo])) {
                $ativos[$chave] = $termo->comSinonimos($termo->sinonimos->somados($this->acrescimos[$termo->codigo]));
            }
        }

        foreach ($this->novos as $termo) {
            $ativos['novo:' . $termo->codigo] = $termo;
        }

        return $ativos;
    }

    /**
     * @throws  ArquivoRecusado  Um termo novo usa, no termo ou na definição, um sinônimo proibido do dicionário
     *                           como ele fica (RF-I18N-006).
     */
    public function conferirNovos(ConferenciaDeSinonimos $conferencia): void
    {
        $problemas = [];

        foreach ($this->novos as $posicao => $termo) {
            $achado = self::achadoEm($termo, $conferencia);

            if ($achado !== null && \count($problemas) < ArquivoRecusado::LIMITE) {
                $problemas[] = [ArquivoRecusado::USA_SINONIMO, $posicao + 1, $termo->codigo . ': ' . $achado];
            }
        }

        if ($problemas !== []) {
            throw new ArquivoRecusado($problemas);
        }
    }

    private static function achadoEm(TermoDoDicionario $termo, ConferenciaDeSinonimos $conferencia): ?string
    {
        $textos = array_map(fn (string $idioma) => [$termo->termos[$idioma] ?? '', $idioma], array_keys(Idioma::TODOS));

        foreach ([...$textos, [$termo->definicao(), Idioma::PT_BR]] as [$texto, $idioma]) {
            $achado = $conferencia->primeiroEm($texto, $idioma);

            if ($achado !== null) {
                return $achado->sinonimo;
            }
        }

        return null;
    }
}
