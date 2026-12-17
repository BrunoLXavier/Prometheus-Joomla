<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Table\Asset;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Instalacao\PermissoesDoAtivo;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ação prometheus.encerrar (as janelas do aceite e do encerramento, decisão 10D) no componente já instalado: a ACL
 * do pacote (AclDoPacote) só se aplica uma vez a cada ativo, e a atualização não a refaz. Concede uma vez só aos
 * grupos que hoje executam a transição no componente (o core.execute.transition permitido no ativo, com o que o
 * Administrador já mudou nele) e anota; o que o Administrador mudar depois fica. Na instalação limpa, o ativo ainda
 * não tem regras e a ACL do pacote a concede; a instalação seguinte só anota. Só concede a quem tem a transição
 * explícita no ativo do componente (onde a ACL do pacote a grava): quem a herda de um grupo pai ou do global não entra.
 */
final class PermissaoDoEncerrar
{
    public const ACAO = 'prometheus.encerrar';

    private const MARCA = 'acl:' . self::ACAO;

    /**
     * @param   array<string, true>  $semeados  O que a semente já fez.
     *
     * @throws  \RuntimeException  Regra que não gravou.
     */
    public static function conceder(DatabaseInterface $db, CodigosSemeadosJoomla $marcas, array $semeados): void
    {
        $ativo = new Asset($db);

        if (isset($semeados[self::MARCA]) || !$ativo->loadByName(ProspeccoesComponent::OPCAO)) {
            return;
        }

        $regras = (new Rules((string) $ativo->rules))->getData();

        if ($regras[self::ACAO] ?? null) {
            $marcas->marcar([self::MARCA]);

            return;
        }

        $transicao = isset($regras['core.execute.transition']) ? $regras['core.execute.transition']->getData() : [];
        $grupos    = array_keys(array_filter($transicao, fn ($permite) => (int) $permite === 1));

        // Sem grupo nenhum é a instalação limpa (a ACL do pacote concede depois): sem anotar, a seguinte confere.
        if ($grupos === []) {
            return;
        }

        (new PermissoesDoAtivo($db))->conceder(ProspeccoesComponent::OPCAO, [self::ACAO => $grupos]);
        $marcas->marcar([self::MARCA]);
    }
}
