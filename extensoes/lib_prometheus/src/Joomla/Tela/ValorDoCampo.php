<?php

namespace Prometheus\Biblioteca\Joomla\Tela;

use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Config\CamposDoFormulario;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O valor gravado de um campo como a ficha o mostra, para quem o exibe fora do formulário (a recusa por falta de posse,
 * os campos alterados da trilha): o rótulo do valor de domínio, a data no formato da tela, Sim ou Não e o nome do
 * registro relacionado (pelo componente dono, atributos componente e entidade do campo, também num campo oculto).
 * O formato de data num campo oculto vem do atributo formato="data". Fora disso, ou se o dono não responde, null: quem
 * chama mostra o valor como está.
 */
final class ValorDoCampo
{
    public static function texto(string $contexto, string $nome, mixed $valor): ?string
    {
        $campo = CamposDoFormulario::campo($contexto, $nome);

        if ($campo === null || !\is_scalar($valor) || (string) $valor === '') {
            return null;
        }

        try {
            return self::formatado($campo, (string) $valor);
        } catch (\Throwable) {
            return null;
        }
    }

    private static function formatado(\SimpleXMLElement $campo, string $valor): ?string
    {
        $tipo       = strtolower((string) $campo['type']);
        $componente = (string) $campo['componente'];
        $dominio    = $tipo === 'dominio' ? (string) $campo['dominio'] : '';

        return match (true) {
            $dominio !== '' => self::rotulos($dominio, $valor),
            $tipo === 'data', (string) $campo['formato'] === 'data' => DataNaTela::paraTela($valor) ?: null,
            $tipo === 'simnao' => SimNao::texto($valor === '1'),
            $componente !== '' && ctype_digit($valor) => Fontes::daRelacao($componente)
                ?->rotulo((string) $campo['entidade'], (int) $valor),
            default => null,
        };
    }

    /**
     * O campo de domínio múltiplo grava os códigos separados por vírgula.
     */
    private static function rotulos(string $dominio, string $valor): ?string
    {
        $fonte = Fontes::dosCampos();

        return $fonte === null ? null : implode(', ', array_map(
            fn (string $codigo) => $fonte->rotulo($dominio, trim($codigo)),
            explode(',', $valor)
        ));
    }
}
