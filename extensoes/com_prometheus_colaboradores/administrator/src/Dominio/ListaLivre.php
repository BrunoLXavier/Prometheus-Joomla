<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * Lista de textos ou códigos do colaborador (competências, setores): sem vazios nem repetidos (sem diferença de
 * maiúsculas nem de acentos: o repetido fica com a forma escrita primeiro), na ordem em que vieram, com limite de
 * itens e de tamanho de cada um.
 */
final class ListaLivre
{
    /** Letras que a colação utf8mb4_unicode_ci iguala a duas e que a decomposição não separa. */
    private const EXPANSOES = ['ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe'];

    /**
     * @param   list<string>  $itens  Os itens, já limpos.
     */
    private function __construct(public readonly array $itens)
    {
    }

    /**
     * @param   iterable<mixed>  $itens    Como vieram do formulário.
     * @param   int              $maximo   Quantos itens no máximo.
     * @param   int              $tamanho  Quantos caracteres cada item pode ter.
     *
     * @throws  ColaboradorRecusado  LISTA_LONGA.
     */
    public static function de(iterable $itens, int $maximo, int $tamanho): self
    {
        $lista = [];

        foreach ($itens as $item) {
            $texto = trim(preg_replace('/\s+/u', ' ', (string) $item) ?? '');

            if ($texto === '') {
                continue;
            }

            if (mb_strlen($texto) > $tamanho) {
                throw new ColaboradorRecusado(ColaboradorRecusado::LISTA_LONGA);
            }

            $lista[self::chave($texto)] ??= $texto;
        }

        if (\count($lista) > $maximo) {
            throw new ColaboradorRecusado(ColaboradorRecusado::LISTA_LONGA);
        }

        return new self(array_values($lista));
    }

    /**
     * @param   list<string>  $itens  Como estão gravados.
     */
    public static function gravada(array $itens): self
    {
        return new self($itens);
    }

    /**
     * @return  list<string>  Os itens desta lista que a outra não tem.
     */
    public function novosEmRelacaoA(self $antes): array
    {
        return array_values(array_diff($this->itens, $antes->itens));
    }

    public function igual(self $outra): bool
    {
        return $this->itens === $outra->itens;
    }

    /**
     * A chave que diz se dois itens são o mesmo: sem diferença de maiúsculas nem de acentos, como a colação
     * utf8mb4_unicode_ci da chave primária ("Análise" e "analise", "Straße" e "strasse" são um item só). O que a
     * colação iguala e esta chave não, o banco recusa na gravação (COMPETENCIA_REPETIDA).
     */
    public static function chave(string $texto): string
    {
        $decomposto = \Normalizer::normalize($texto, \Normalizer::FORM_D);
        $semAcento  = preg_replace('/\p{Mn}+/u', '', $decomposto === false ? $texto : $decomposto) ?? $texto;

        return strtr(mb_strtolower($semAcento), self::EXPANSOES);
    }
}
