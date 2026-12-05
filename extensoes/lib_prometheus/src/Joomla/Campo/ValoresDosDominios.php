<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Conferência no servidor dos campos de domínio (RD-19): o código gravado tem de ser um valor ativo do domínio, salvo
 * o que o registro já guarda (o valor inativado depois continua). A tela só oferece os ativos, mas um POST forjado
 * mandaria qualquer código. Vale para todo campo com o atributo dominio fora de <fields> (DominioField e os que buscam
 * no servidor, como a CNAE).
 */
final class ValoresDosDominios
{
    /**
     * @param   Form                  $form      Formulário da ficha.
     * @param   array<string, mixed>  $dados     Dados já filtrados e validados.
     * @param   object|null           $gravado   O registro como está no banco; null se é novo.
     *
     * @return  string|null  O rótulo do primeiro campo com código fora do domínio; null se todos conferem.
     */
    public static function foraDoDominio(Form $form, array $dados, ?object $gravado): ?string
    {
        $campos = $form->getXml()->xpath('//field[@dominio][not(ancestor::fields)]') ?: [];

        if ($campos === []) {
            return null;
        }

        foreach ($campos as $campo) {
            $codigo = self::codigoNovo($dados, (string) $campo['name'], $gravado);

            if ($codigo !== null && !self::ativo((string) $campo['dominio'], $codigo)) {
                return Text::_((string) $campo['label']);
            }
        }

        return null;
    }

    /**
     * @param   array<string, mixed>  $dados  Dados validados.
     *
     * @return  string|null  O código do campo, se mudou; null se vazio, igual ao gravado ou uma lista (campo
     *                       multiple: a lista não é coluna do registro; o caso de uso do componente confere cada
     *                       código).
     */
    private static function codigoNovo(array $dados, string $nome, ?object $gravado): ?string
    {
        $valor = $dados[$nome] ?? '';

        if (\is_array($valor)) {
            return null;
        }

        $antes = $gravado !== null && isset($gravado->$nome) ? (string) $gravado->$nome : '';

        return (string) $valor === '' || (string) $valor === $antes ? null : (string) $valor;
    }

    /**
     * Se o código é um valor ativo do domínio, com a grafia exata: a busca no banco não diferencia maiúsculas, e
     * "PESQUISA" acharia o "pesquisa" do domínio e gravaria outro código. Sem o com_prometheus_configuracao não há
     * como conferir: recusa.
     */
    public static function ativo(string $dominio, string $codigo): bool
    {
        $fonte = Fontes::dosCampos();

        if ($fonte === null) {
            return false;
        }

        try {
            $valor = $fonte->valor($dominio, $codigo);

            return $valor->codigo() === $codigo && $valor->ativo();
        } catch (\DomainException) {
            return false;
        }
    }
}
