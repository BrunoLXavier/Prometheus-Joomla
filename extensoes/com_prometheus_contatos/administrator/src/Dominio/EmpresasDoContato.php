<?php

namespace Prometheus\Component\Contatos\Administrator\Dominio;

/**
 * As empresas a que o contato se liga, com o cargo em cada uma (manual 7.4): a mesma empresa não se repete.
 */
final class EmpresasDoContato
{
    /**
     * @param   array<int, string>  $cargos  Empresa => cargo nela (vazio se não informado).
     */
    private function __construct(public readonly array $cargos)
    {
    }

    /**
     * @param   iterable<mixed>  $linhas  As linhas do formulário, cada uma com empresa_id e cargo; a linha sem empresa
     *                                    é ignorada.
     *
     * @throws  ContatoRecusado  EMPRESA_REPETIDA.
     */
    public static function de(iterable $linhas): self
    {
        $cargos = [];

        foreach ($linhas as $linha) {
            $empresa = (int) (\is_array($linha) ? ($linha['empresa_id'] ?? 0) : 0);

            if ($empresa <= 0) {
                continue;
            }

            if (isset($cargos[$empresa])) {
                throw new ContatoRecusado(ContatoRecusado::EMPRESA_REPETIDA);
            }

            $cargos[$empresa] = trim((string) ($linha['cargo'] ?? ''));
        }

        return new self($cargos);
    }

    /**
     * @param   array<int, string>  $cargos  Empresa => cargo, como gravado.
     */
    public static function gravadas(array $cargos): self
    {
        return new self($cargos);
    }

    /**
     * @return  list<int>  As empresas desta lista que a outra não tem.
     */
    public function novasEmRelacaoA(self $antes): array
    {
        return array_keys(array_diff_key($this->cargos, $antes->cargos));
    }

    public function igual(self $outra): bool
    {
        $a = $this->cargos;
        $b = $outra->cargos;
        ksort($a);
        ksort($b);

        return $a === $b;
    }

    /**
     * Para a trilha: "empresa:cargo" de cada ligação, na ordem do id da empresa.
     */
    public function comoTexto(): string
    {
        $cargos = $this->cargos;
        ksort($cargos);

        return implode('; ', array_map(
            fn (int $empresa, string $cargo) => $empresa . ':' . $cargo,
            array_keys($cargos),
            $cargos
        ));
    }
}
