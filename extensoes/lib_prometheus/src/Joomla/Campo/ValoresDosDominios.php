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

        $fonte = Fontes::dosCampos();

        foreach ($campos as $campo) {
            $nome   = (string) $campo['name'];
            $codigo = (string) ($dados[$nome] ?? '');
            $antes  = $gravado !== null && isset($gravado->$nome) ? (string) $gravado->$nome : '';

            if ($codigo === '' || $codigo === $antes) {
                continue;
            }

            // Sem o com_prometheus_configuracao não há como conferir: recusa.
            if ($fonte === null || !self::ativo($fonte, (string) $campo['dominio'], $codigo)) {
                return Text::_((string) $campo['label']);
            }
        }

        return null;
    }

    private static function ativo(FonteDosCampos $fonte, string $dominio, string $codigo): bool
    {
        try {
            return $fonte->valor($dominio, $codigo)->ativo();
        } catch (\DomainException) {
            return false;
        }
    }
}
