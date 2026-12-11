<?php

namespace Prometheus\Component\Demandas\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\RegrasDoQuestionario;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os domínios do questionário, da Configuração, e o parâmetro questionario.minimo_apoio, das Regras.
 */
final class RegrasDoQuestionarioJoomla implements RegrasDoQuestionario
{
    public const MINIMO_APOIO = 'questionario.minimo_apoio';

    public const PAPEL = 'papel_da_pergunta';

    /** @var array<string, list<string>> */
    private array $ativos = [];

    /**
     * @throws  \DomainException  Parâmetro sem vigência ou sem as Regras.
     */
    public function minimoApoio(): int
    {
        $regras = Factory::getApplication()->bootComponent('com_prometheus_regras');

        if (!$regras instanceof RegrasService) {
            throw new \DomainException(self::MINIMO_APOIO);
        }

        return (int) $regras->valor(self::MINIMO_APOIO);
    }

    public function ordens(): array
    {
        $ordens = [];

        foreach (Ponto::DOMINIOS as $dimensao => $dominio) {
            $ordens[$dimensao] = $this->ativos($dominio);
        }

        return $ordens;
    }

    public function aceitaResultado(string $dimensao, string $resultado): bool
    {
        return isset(Ponto::DOMINIOS[$dimensao])
            && \in_array($resultado, $this->ativos(Ponto::DOMINIOS[$dimensao]), true);
    }

    public function aceitaPapel(string $papel): bool
    {
        return \in_array($papel, $this->ativos(self::PAPEL), true);
    }

    /**
     * @return  list<string>  Os códigos ativos do domínio, na ordem.
     */
    private function ativos(string $dominio): array
    {
        if (!isset($this->ativos[$dominio])) {
            $fonte                  = Fontes::dosCampos();
            $this->ativos[$dominio] = $fonte === null ? [] : array_map(
                fn ($valor) => $valor->codigo(),
                $fonte->valoresAtivos($dominio)
            );
        }

        return $this->ativos[$dominio];
    }
}
