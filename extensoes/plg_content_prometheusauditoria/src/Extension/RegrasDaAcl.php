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
     * Onde a mudança aparece na trilha. O ativo de um item (com_x.entidade.12) é o próprio registro
     * (com_x.entidade, 12), para entrar no Histórico dele; o de um componente (com_x) e o root.1, da Configuração
     * Global, são as permissões do componente (com_x.permissao, com_config.permissao), pelo número do ativo.
     *
     * @return  array{0: string, 1: int}  Contexto e número do registro.
     */
    public static function registro(string $ativo, int $idDoAtivo): array
    {
        if (preg_match('/^(com_[a-z0-9_]+\.[a-z0-9_]+)\.([1-9][0-9]*)$/', $ativo, $partes)) {
            return [$partes[1], (int) $partes[2]];
        }

        $componente = explode('.', $ativo)[0];

        return [($componente === 'root' ? 'com_config' : $componente) . '.permissao', $idDoAtivo];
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
