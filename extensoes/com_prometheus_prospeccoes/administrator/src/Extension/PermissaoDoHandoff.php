<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Table\Asset;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Instalacao\PermissoesDoAtivo;
use Prometheus\Biblioteca\Joomla\Instalacao\RegistroDaInstalacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ação prometheus.handoff (RN-40) no componente já instalado: a ACL do pacote (AclDoPacote) só se aplica uma vez a
 * cada ativo, e a atualização não a refaz. Concede uma vez só ao Líder Responsável, ao PMO de PD&I e ao Administrador
 * e anota; o que o Administrador mudar depois fica. Na instalação limpa, os grupos ainda não estão no registro e a
 * ACL do pacote a concede; a instalação seguinte só anota.
 */
final class PermissaoDoHandoff
{
    public const ACAO   = 'prometheus.handoff';
    public const GRUPOS = ['lider_responsavel', 'pmo', 'administrador'];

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

        if ((new Rules((string) $ativo->rules))->getData()[self::ACAO] ?? null) {
            $marcas->marcar([self::MARCA]);

            return;
        }

        $grupos = (new RegistroDaInstalacao($db, 'pkg_prometheus'))->feito['grupos'];
        $ids    = array_values(array_filter(array_map(fn (string $c) => (int) ($grupos[$c] ?? 0), self::GRUPOS)));

        if (\count($ids) !== \count(self::GRUPOS)) {
            // Sem anotar: a instalação seguinte tenta de novo. Sem grupo nenhum é a instalação limpa (a ACL do pacote
            // concede); com parte deles, um perfil sumiu do registro.
            if ($ids !== []) {
                Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
                Log::add(
                    self::ACAO . ': perfil fora do registro da instalação, ação não concedida',
                    Log::WARNING,
                    'prometheus'
                );
            }

            return;
        }

        (new PermissoesDoAtivo($db))->conceder(ProspeccoesComponent::OPCAO, [self::ACAO => $ids]);
        $marcas->marcar([self::MARCA]);
    }
}
