<?php

namespace Prometheus\Component\Configuracao\Administrator\Extension;

/**
 * Um domínio ou um valor que outro componente semeia pelo serviço público (ConfiguracaoService::semearDominio() e
 * semearValores()): o código estável e o texto em cada idioma da interface, já traduzido por quem semeia.
 */
final class ItemDaSemente
{
    /**
     * @param   string                 $codigo     Código estável.
     * @param   array<string, string>  $textos     Idioma (pt-BR, en-US, es-ES) => nome do domínio ou rótulo do valor;
     *                                             o pt-BR é obrigatório, o que faltar cai para ele na tela.
     * @param   bool                   $protegido  Valor de que o código depende (RD-19).
     * @param   int                    $ordem      Posição do valor no domínio.
     */
    public function __construct(
        public readonly string $codigo,
        public readonly array $textos,
        public readonly bool $protegido = false,
        public readonly int $ordem = 0
    ) {
        if ($codigo === '' || trim($textos['pt-BR'] ?? '') === '') {
            throw new \InvalidArgumentException('semente: ' . $codigo);
        }
    }

    /**
     * @param   string  $prefixo  nome ou rotulo.
     *
     * @return  array<string, string>  As colunas do texto nos três idiomas (nome_pt_br...).
     */
    public function colunas(string $prefixo): array
    {
        $colunas = [];

        foreach (ColunaDoIdioma::IDIOMAS as $tag => $sufixo) {
            $colunas[$prefixo . '_' . $sufixo] = (string) ($this->textos[$tag] ?? '');
        }

        return $colunas;
    }
}
