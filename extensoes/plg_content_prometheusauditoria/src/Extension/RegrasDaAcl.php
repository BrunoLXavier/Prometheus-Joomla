<?php

namespace Prometheus\Plugin\Content\Auditoria\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As regras da ACL de um ativo como a trilha as guarda: uma entrada por ação e grupo ("core.manage/10" => 1 permitido
 * ou 0 negado), para o detalhe mostrar cada célula que mudou (RF-ACL-003).
 */
final class RegrasDaAcl
{
    /**
     * O ativo root.1 é o da Configuração Global; os outros começam pelo componente (com_x ou com_x.item.12).
     */
    public static function contexto(string $ativo): string
    {
        $componente = explode('.', $ativo)[0];

        return ($componente === 'root' ? 'com_config' : $componente) . '.permissao';
    }

    /**
     * @param   string  $regras  JSON das regras ({"core.manage": {"10": 1}}).
     *
     * @return  array<string, int>
     */
    public static function achatar(string $regras): array
    {
        $celulas = [];

        foreach ((array) json_decode($regras, true) as $acao => $grupos) {
            foreach ((array) $grupos as $grupo => $valor) {
                $celulas[$acao . '/' . $grupo] = (int) $valor;
            }
        }

        ksort($celulas);

        return $celulas;
    }
}
