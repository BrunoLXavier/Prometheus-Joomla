<?php

namespace Prometheus\Component\Termos\Administrator\Dominio;

/**
 * Um termo do dicionário (RF-I18N-006): o código estável, o termo em cada idioma, os sinônimos proibidos e os detalhes
 * que não entram na conferência (nome no código, fonte), como o cadastro e o dicionario.json os guardam.
 */
final class TermoDoDicionario
{
    /**
     * Detalhes do termo, além do código, dos termos e dos sinônimos.
     */
    public const DETALHES = ['definicao', 'nome_no_codigo', 'fonte'];

    /**
     * @param   string                 $codigo     Código estável (o nome no código), que não muda depois de criado.
     * @param   array<string, string>  $termos     Idioma => termo; o pt-BR é obrigatório.
     * @param   Sinonimos              $sinonimos  Sinônimos proibidos, por idioma.
     * @param   array<string, string>  $detalhes   definicao, nome_no_codigo e fonte.
     */
    public function __construct(
        public readonly string $codigo,
        public readonly array $termos,
        public readonly Sinonimos $sinonimos,
        public readonly array $detalhes = []
    ) {
        if ($codigo === '' || trim($termos[Idioma::PT_BR] ?? '') === '') {
            throw new \InvalidArgumentException('codigo');
        }
    }

    /**
     * @return  string  O termo no idioma; sem tradução, o do pt-BR (RF-I18N-003).
     */
    public function termo(string $idioma): string
    {
        $termo = trim($this->termos[$idioma] ?? '');

        return $termo !== '' ? $termo : trim($this->termos[Idioma::PT_BR]);
    }

    public function definicao(): string
    {
        return $this->detalhes['definicao'] ?? '';
    }

    /**
     * @return  array<string, string>  Os campos do termo como a ficha e a auditoria os nomeiam (codigo, termo_pt_br...,
     *                                 definicao, nome_no_codigo, fonte, sinonimos_pt_br...).
     */
    public function campos(): array
    {
        $campos = ['codigo' => $this->codigo];

        foreach (Idioma::TODOS as $idioma => $sufixo) {
            $campos['termo_' . $sufixo] = trim($this->termos[$idioma] ?? '');
        }

        foreach (self::DETALHES as $detalhe) {
            $campos[$detalhe] = $this->detalhes[$detalhe] ?? '';
        }

        return $campos + $this->sinonimos->campos();
    }

    /**
     * @return  array{codigo: string, termos: array<string, string>, sinonimos: array<string, list<string>>,
     *                detalhes: array<string, string>}  Para guardar entre a prévia e a aplicação da importação.
     */
    public function paraArray(): array
    {
        return [
            'codigo'    => $this->codigo,
            'termos'    => $this->termos,
            'sinonimos' => $this->sinonimos->todos(),
            'detalhes'  => $this->detalhes,
        ];
    }

    /**
     * @param   array<string, mixed>  $dados  O que paraArray() devolveu.
     *
     * @throws  \InvalidArgumentException|TermoRecusado  Dados que não formam um termo.
     */
    public static function deArray(array $dados): self
    {
        return new self(
            (string) ($dados['codigo'] ?? ''),
            array_map('strval', (array) ($dados['termos'] ?? [])),
            Sinonimos::deListas((array) ($dados['sinonimos'] ?? [])),
            array_map('strval', (array) ($dados['detalhes'] ?? []))
        );
    }

    public function comSinonimos(Sinonimos $sinonimos): self
    {
        return new self($this->codigo, $this->termos, $sinonimos, $this->detalhes);
    }
}
