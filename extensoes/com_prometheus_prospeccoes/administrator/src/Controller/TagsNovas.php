<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\OutputFilter;
use Prometheus\Biblioteca\Joomla\Campo\DominioField;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A tag nova digitada no Enquadramento (RD-19): o texto igual ao de uma tag que já existe usa essa tag; senão vira um
 * valor novo do domínio tag, com o mesmo texto nos três idiomas (a tradução fica para as Traduções pendentes) e a
 * criação auditada. Só se chama dentro da transação da gravação que pode dar certo (ProspeccaoController::save).
 */
final class TagsNovas
{
    private const DOMINIO = 'tag';

    private const ACHADOS = 20;

    private const TAMANHO_DO_CODIGO = 60;

    /**
     * @param   array<array-key, mixed>  $tags  Os códigos escolhidos e os textos novos ("#new#<texto>").
     */
    public static function temNovas(array $tags): bool
    {
        foreach ($tags as $tag) {
            if (str_starts_with(trim((string) $tag), DominioField::PREFIXO_DO_NOVO)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param   array<array-key, mixed>  $tags  Os códigos escolhidos e os textos novos ("#new#<texto>").
     *
     * @return  list<string>  Só códigos.
     *
     * @throws  \RuntimeException  Sem a Configuração, ou valor que não gravou.
     */
    public static function emCodigos(array $tags): array
    {
        $codigos = [];

        foreach ($tags as $tag) {
            $tag = trim((string) $tag);

            if (str_starts_with($tag, DominioField::PREFIXO_DO_NOVO)) {
                $tag = self::codigoDoTexto(trim(substr($tag, \strlen(DominioField::PREFIXO_DO_NOVO))));
            }

            if ($tag !== '') {
                $codigos[] = $tag;
            }
        }

        return array_values(array_unique($codigos));
    }

    private static function codigoDoTexto(string $texto): string
    {
        if ($texto === '') {
            return '';
        }

        $configuracao = Factory::getApplication()->bootComponent('com_prometheus_configuracao');

        if (!$configuracao instanceof ConfiguracaoService) {
            throw new \RuntimeException('com_prometheus_configuracao');
        }

        foreach ($configuracao->buscarValores(self::DOMINIO, $texto, self::ACHADOS) as $codigo => $rotulo) {
            if (mb_strtolower(trim($rotulo)) === mb_strtolower($texto)) {
                return (string) $codigo;
            }
        }

        $codigo = substr(str_replace('-', '_', OutputFilter::stringURLSafe($texto)), 0, self::TAMANHO_DO_CODIGO);
        $codigo = $codigo === '' ? 'tag_' . substr(md5($texto), 0, 8) : $codigo;
        $configuracao->criarValor(
            self::DOMINIO,
            new ItemDaSemente($codigo, ['pt-BR' => $texto, 'en-US' => $texto, 'es-ES' => $texto])
        );

        return $codigo;
    }
}
