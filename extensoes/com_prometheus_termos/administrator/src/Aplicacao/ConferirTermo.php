<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao;

use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\ConferenciaDeSinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\Idioma;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;
use Prometheus\Component\Termos\Administrator\Dominio\TermoRecusado;

/**
 * Antes de gravar um termo (RF-I18N-006): cada sinônimo tem ao menos uma letra, e o termo em cada idioma e a definição
 * (pt-BR) não usam um sinônimo proibido do dicionário como ele fica com a gravação (os outros termos ativos e os
 * sinônimos novos deste).
 */
final class ConferirTermo
{
    public function __construct(private readonly Dicionario $dicionario)
    {
    }

    /**
     * @return  Sinonimos  Os sinônimos do pedido, limpos, para gravar.
     *
     * @throws  TermoRecusado
     */
    public function executar(PedidoDeTermo $pedido): Sinonimos
    {
        $sinonimos  = Sinonimos::deTextos($pedido->sinonimos);
        $dicionario = $this->dicionario->ativos();
        unset($dicionario[$pedido->id]);

        if (trim($pedido->termos[Idioma::PT_BR] ?? '') !== '') {
            $dicionario['pedido'] = new TermoDoDicionario('pedido', $pedido->termos, $sinonimos);
        }

        $conferencia = new ConferenciaDeSinonimos($dicionario);

        foreach (array_keys(Idioma::TODOS) as $idioma) {
            $conferencia->conferir($pedido->termos[$idioma] ?? '', $idioma);
        }

        $conferencia->conferir($pedido->definicao, Idioma::PT_BR);

        return $sinonimos;
    }
}
