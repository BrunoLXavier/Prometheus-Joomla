<?php

namespace Prometheus\Component\Termos\Administrator\Dominio;

/**
 * Leitura do conteúdo de um dicionario.json, já decodificado, que é dado não confiável (RF-I18N-005): só aceita a lista
 * de termos no formato do arquivo versionado, com os campos conhecidos, textos dentro dos limites e códigos únicos.
 * Qualquer problema recusa o arquivo inteiro, com a lista dos problemas.
 */
final class ArquivoDoDicionario
{
    public const MAXIMO_DE_TERMOS = 2000;
    private const MAXIMO_TEXTO    = 255;
    private const MAXIMO_DEFINICAO = 5000;
    private const CODIGO          = '/^[a-z][a-z0-9_]{0,99}$/';

    /**
     * Campo do arquivo => detalhe do termo.
     */
    private const DETALHES = ['definicao' => 'definicao', 'nomeNoCodigo' => 'nome_no_codigo', 'fonte' => 'fonte'];

    private const CAMPOS = ['codigo', 'termo', 'sinonimosProibidos', 'definicao', 'nomeNoCodigo', 'fonte'];

    /**
     * @var list<array{0: string, 1: int, 2: string}>
     */
    private array $problemas = [];

    /**
     * @param   mixed  $conteudo  O JSON decodificado em arrays associativos.
     *
     * @return  list<TermoDoDicionario>  Na ordem do arquivo.
     *
     * @throws  ArquivoRecusado
     */
    public static function ler(mixed $conteudo): array
    {
        if (!\is_array($conteudo) || !array_is_list($conteudo)) {
            throw ArquivoRecusado::um(ArquivoRecusado::RAIZ);
        }

        if ($conteudo === []) {
            throw ArquivoRecusado::um(ArquivoRecusado::VAZIO);
        }

        if (\count($conteudo) > self::MAXIMO_DE_TERMOS) {
            throw ArquivoRecusado::um(ArquivoRecusado::DEMAIS_TERMOS, 0, (string) self::MAXIMO_DE_TERMOS);
        }

        return (new self())->termos($conteudo);
    }

    /**
     * @param   list<mixed>  $itens  Os itens da lista.
     *
     * @return  list<TermoDoDicionario>
     */
    private function termos(array $itens): array
    {
        $termos = [];

        foreach ($itens as $i => $item) {
            $termo = $this->termo($item, $i + 1);

            if ($termo !== null && isset($termos[$termo->codigo])) {
                $this->problema(ArquivoRecusado::CODIGO_REPETIDO, $i + 1, $termo->codigo);
            } elseif ($termo !== null) {
                $termos[$termo->codigo] = $termo;
            }

            if (\count($this->problemas) >= ArquivoRecusado::LIMITE) {
                break;
            }
        }

        if ($this->problemas !== []) {
            throw new ArquivoRecusado($this->problemas);
        }

        return array_values($termos);
    }

    private function termo(mixed $item, int $posicao): ?TermoDoDicionario
    {
        if (!\is_array($item) || array_is_list($item)) {
            $this->problema(ArquivoRecusado::ITEM, $posicao);

            return null;
        }

        foreach (array_diff(array_keys($item), self::CAMPOS) as $desconhecido) {
            $this->problema(ArquivoRecusado::CAMPO, $posicao, (string) $desconhecido);
        }

        $codigo = \is_string($item['codigo'] ?? null) ? $item['codigo'] : '';

        if (!preg_match(self::CODIGO, $codigo)) {
            $this->problema(ArquivoRecusado::CODIGO, $posicao);
        }

        $antes     = \count($this->problemas);
        $termos    = $this->textos($item['termo'] ?? null, $posicao, 'termo');
        $sinonimos = $this->sinonimos($item['sinonimosProibidos'] ?? [], $posicao);
        $detalhes  = $this->detalhes($item, $posicao);

        if ($antes !== \count($this->problemas) || !preg_match(self::CODIGO, $codigo)) {
            return null;
        }

        return new TermoDoDicionario($codigo, $termos, $sinonimos, $detalhes);
    }

    /**
     * @return  array<string, string>  Idioma => texto; o pt-BR não pode faltar.
     */
    private function textos(mixed $textos, int $posicao, string $campo): array
    {
        $lidos = [];

        if (!\is_array($textos) || array_diff(array_keys($textos), array_keys(Idioma::TODOS)) !== []) {
            $this->problema(ArquivoRecusado::CAMPO, $posicao, $campo);

            return $lidos;
        }

        foreach (array_keys(Idioma::TODOS) as $idioma) {
            $lidos[$idioma] = $this->texto($textos[$idioma] ?? '', $posicao, $campo . '.' . $idioma);
        }

        if (trim($lidos[Idioma::PT_BR]) === '') {
            $this->problema(ArquivoRecusado::CAMPO, $posicao, $campo . '.' . Idioma::PT_BR);
        }

        return $lidos;
    }

    private function sinonimos(mixed $listas, int $posicao): Sinonimos
    {
        $validas = \is_array($listas) && array_diff(array_keys($listas), array_keys(Idioma::TODOS)) === [];

        foreach ($validas ? $listas : [] as $lista) {
            $validas = $validas && \is_array($lista) && array_is_list($lista)
                && array_filter($lista, fn ($s) => !\is_string($s)) === [];
        }

        if (!$validas) {
            $this->problema(ArquivoRecusado::CAMPO, $posicao, 'sinonimosProibidos');

            return Sinonimos::vazios();
        }

        try {
            return Sinonimos::deListas($listas);
        } catch (TermoRecusado $e) {
            $this->problema(ArquivoRecusado::SINONIMO, $posicao, $e->idioma . ': ' . $e->palavra);

            return Sinonimos::vazios();
        }
    }

    /**
     * @param   array<string, mixed>  $item  O termo no arquivo.
     *
     * @return  array<string, string>
     */
    private function detalhes(array $item, int $posicao): array
    {
        $detalhes = [];

        foreach (self::DETALHES as $campo => $detalhe) {
            $maximo             = $campo === 'definicao' ? self::MAXIMO_DEFINICAO : self::MAXIMO_TEXTO;
            $detalhes[$detalhe] = $this->texto($item[$campo] ?? '', $posicao, $campo, $maximo);
        }

        return $detalhes;
    }

    private function texto(mixed $texto, int $posicao, string $campo, int $maximo = self::MAXIMO_TEXTO): string
    {
        // Sem caracteres de controle: o texto vai para a tela, para o banco e de volta ao arquivo versionado.
        if (!\is_string($texto) || mb_strlen($texto) > $maximo || preg_match('/[\x00-\x1F\x7F]/', $texto)) {
            $this->problema(ArquivoRecusado::CAMPO, $posicao, $campo);

            return '';
        }

        return trim($texto);
    }

    private function problema(string $codigo, int $posicao, string $detalhe = ''): void
    {
        if (\count($this->problemas) < ArquivoRecusado::LIMITE) {
            $this->problemas[] = [$codigo, $posicao, mb_substr($detalhe, 0, 60)];
        }
    }
}
