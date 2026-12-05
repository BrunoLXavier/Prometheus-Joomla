<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * As áreas de enquadramento do colaborador (D-18, RF-ORG-003): uma principal e nenhuma ou mais de apoio, sem repetir.
 */
final class AreasDoColaborador
{
    /**
     * @param   string        $principal  Código da área principal.
     * @param   list<string>  $apoio      Códigos das áreas de apoio, na ordem.
     */
    private function __construct(public readonly string $principal, public readonly array $apoio)
    {
    }

    /**
     * @param   iterable<mixed>  $linhas  As linhas do formulário, cada uma com area e principal; linha sem área não
     *                                    conta.
     *
     * @throws  ColaboradorRecusado  AREA_REPETIDA, SEM_AREA_PRINCIPAL ou MAIS_DE_UMA_PRINCIPAL.
     */
    public static function de(iterable $linhas): self
    {
        $principais = [];
        $todas      = [];

        foreach ($linhas as $linha) {
            $area = trim((string) (((array) $linha)['area'] ?? ''));

            if ($area === '') {
                continue;
            }

            if (isset($todas[$area])) {
                throw new ColaboradorRecusado(ColaboradorRecusado::AREA_REPETIDA);
            }

            $todas[$area] = true;

            if ((int) (((array) $linha)['principal'] ?? 0) === 1) {
                $principais[] = $area;
            }
        }

        if (\count($principais) > 1) {
            throw new ColaboradorRecusado(ColaboradorRecusado::MAIS_DE_UMA_PRINCIPAL);
        }

        if ($principais === []) {
            throw new ColaboradorRecusado(ColaboradorRecusado::SEM_AREA_PRINCIPAL);
        }

        return new self($principais[0], array_values(array_diff(array_keys($todas), $principais)));
    }

    /**
     * As áreas como estão gravadas (sem conferir de novo); vazio quando o colaborador ainda não tem área.
     *
     * @param   string        $principal  Código da principal; vazio se não há.
     * @param   list<string>  $apoio      Códigos das de apoio.
     */
    public static function gravadas(string $principal, array $apoio): self
    {
        return new self($principal, $apoio);
    }

    /**
     * @return  list<string>  A principal primeiro, depois as de apoio.
     */
    public function codigos(): array
    {
        return $this->principal === '' ? $this->apoio : [$this->principal, ...$this->apoio];
    }

    /**
     * @return  list<string>  Os códigos, a principal com "*" ("iac*", "ms"), para a auditoria: só códigos, sem
     *                        texto de interface.
     */
    public function comoLista(): array
    {
        return $this->principal === '' ? $this->apoio : [$this->principal . '*', ...$this->apoio];
    }
}
