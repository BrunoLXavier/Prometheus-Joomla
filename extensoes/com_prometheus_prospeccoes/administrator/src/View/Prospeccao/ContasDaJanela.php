<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao;

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As contas em dinheiro que as janelas das seções fazem ao digitar (conta.js, em inteiros): a moeda base e os
 * separadores do idioma, e as somas do Comercial e do Contrato.
 */
trait ContasDaJanela
{
    /** Seção => as chaves dos textos da soma ao digitar (somarAoDigitar). */
    private const TEXTOS_DAS_SOMAS = [
        'comercial' => [
            'soma'       => 'COM_PROMETHEUS_PROSPECCOES_SOMA_FONTES',
            'igual'      => 'COM_PROMETHEUS_PROSPECCOES_SOMA_IGUAL',
            'semValor'   => 'COM_PROMETHEUS_PROSPECCOES_SOMA_SEM_VALOR',
            'semCotacao' => 'COM_PROMETHEUS_PROSPECCOES_SOMA_SEM_COTACAO',
        ],
        'contrato'  => [
            'soma'       => 'COM_PROMETHEUS_PROSPECCOES_SOMA_RECEITAS',
            'igual'      => 'COM_PROMETHEUS_PROSPECCOES_SOMA_IGUAL_FINAL',
            'semValor'   => 'COM_PROMETHEUS_PROSPECCOES_SOMA_RECEITAS_SEM_FINAL',
            'semCotacao' => 'COM_PROMETHEUS_PROSPECCOES_SOMA_RECEITAS_SEM_COTACAO',
        ],
    ];

    /**
     * A soma ao digitar (ajuda da tela; quem confere é o servidor): no Comercial, a das fontes contra o Valor (RN-28);
     * no Contrato, a das receitas por ano contra o valor final (RN-30), com os anos sugeridos pelo prazo.
     */
    private function somarAoDigitar(): void
    {
        $comercial = $this->secao === 'comercial';
        $opcoes    = $comercial || $this->secao === 'contrato' ? $this->opcoesDaConta() : null;

        if ($opcoes === null) {
            return;
        }

        $id     = (int) ($this->item->id ?? 0);
        $textos = self::TEXTOS_DAS_SOMAS[$this->secao];
        $valor  = $comercial ? (string) ($this->componente()->solucaoNaTela()->doId($id)['decimal'] ?? '')
            : (string) $this->componente()->aceitaNaTela()->valorFinalNaBase($id);
        $this->getDocument()->addScriptOptions(
            $comercial ? 'prometheus.fontes' : 'prometheus.receitas',
            $opcoes + ['valor' => $valor, 'textos' => $textos]
        );

        $faltaOuSobra = ['COM_PROMETHEUS_PROSPECCOES_SOMA_FALTAM', 'COM_PROMETHEUS_PROSPECCOES_SOMA_SOBRAM'];

        foreach ([...array_values($textos), ...$faltaOuSobra] as $chave) {
            Text::script($chave);
        }

        $this->usarScript('com_prometheus_prospeccoes.comercial');

        if (!$comercial) {
            $prazo = (int) ($this->item->prazo_meses ?? 0);
            $this->getDocument()->addScriptOptions('prometheus.contrato', ['prazo' => $prazo]);
            $this->usarScript('com_prometheus_prospeccoes.contrato');
        }
    }

    /**
     * @return  array<string, int|string>|null  A moeda base e os separadores do idioma para a conta da tela; null
     *          sem a moeda base ou só para leitura.
     */
    private function opcoesDaConta(): ?array
    {
        $base = Fontes::moedaBase();

        if ($base === null || $this->soLeitura) {
            return null;
        }

        [$decimal, $milhar] = NumeroNoIdioma::separadores();

        return [
            'base'    => $base->codigoIso,
            'simbolo' => DinheiroNaTela::simbolo($base),
            'casas'   => $base->casas,
            'decimal' => $decimal,
            'milhar'  => $milhar,
        ];
    }
}
