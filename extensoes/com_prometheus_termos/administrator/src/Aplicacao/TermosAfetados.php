<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao;

use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\ConferenciaDeSinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\Idioma;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

/**
 * Os outros termos ativos cujo termo ou definição já usam um sinônimo que um termo acaba de ganhar (PEN-189,
 * RF-I18N-006): a ficha os mostra como aviso, sem recusar a gravação. Eles viram pendência (RF-I18N-004).
 */
final class TermosAfetados
{
    public function __construct(private readonly Dicionario $dicionario)
    {
    }

    /**
     * @param   int        $id     O termo que ganhou os sinônimos.
     * @param   Sinonimos  $novos  Os sinônimos que ele ganhou (na reativação, todos os dele).
     *
     * @return  array<int, string>  Id => termo em pt-BR dos afetados.
     */
    public function por(int $id, Sinonimos $novos): array
    {
        if ($novos->vazio()) {
            return [];
        }

        $afetados = [];

        foreach ($this->dicionario->ativos() as $outroId => $termo) {
            if ($outroId !== $id && self::usaAlgum($termo, $novos)) {
                $afetados[$outroId] = $termo->termo(Idioma::PT_BR);
            }
        }

        return $afetados;
    }

    /**
     * Na reativação contam todos os sinônimos do termo.
     *
     * @return  array<int, string>  Id => termo em pt-BR dos afetados.
     */
    public function doReativado(int $id): array
    {
        return $this->por($id, $this->dicionario->sinonimosDe($id));
    }

    private static function usaAlgum(TermoDoDicionario $termo, Sinonimos $novos): bool
    {
        foreach ($novos->todos() as $idioma => $lista) {
            $textos = [$termo->termos[$idioma] ?? ''];

            if ($idioma === Idioma::PT_BR) {
                $textos[] = $termo->definicao();
            }

            foreach ($lista as $sinonimo) {
                foreach ($textos as $texto) {
                    if (ConferenciaDeSinonimos::usa($texto, $sinonimo)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
