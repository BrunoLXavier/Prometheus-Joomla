<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Access\Rule;
use Joomla\CMS\Access\Rules;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Table\Asset;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Instalacao\AclDoPacote;
use Prometheus\Biblioteca\Joomla\Instalacao\PermissoesDoAtivo;
use Prometheus\Biblioteca\Joomla\Instalacao\RegistroDaInstalacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ação prometheus.encerrar (as janelas do aceite e do encerramento, decisão 10D) no componente já instalado: a ACL do
 * pacote (AclDoPacote) só se aplica uma vez a cada ativo, e a atualização não a refaz. Concede uma vez só aos grupos
 * que hoje executam a transição no componente (o core.execute.transition permitido no ativo, com o que o Administrador
 * já mudou nele) e anota; o que o Administrador mudar depois fica. Na instalação limpa, a ACL do pacote se aplica antes
 * das sementes (PassosDaInstalacao) e já gravou a ação no ativo: só se anota. Só concede a quem tem a transição
 * explícita no ativo do componente (onde a ACL do pacote a grava): quem a herda de um grupo pai ou do global não entra.
 * Desde a decisão 9B, a ação é só do Líder Responsável e da Coordenação: restringir() a tira dos outros grupos na regra
 * que o pacote 1.3.1 gravou.
 */
final class PermissaoDoEncerrar
{
    public const ACAO = 'prometheus.encerrar';

    /** Os grupos que têm a ação desde a decisão 9B. */
    public const GRUPOS = ['lider_responsavel', 'coordenacao'];

    private const MARCA = 'acl:' . self::ACAO;

    private const MARCA_DOS_DOIS = self::MARCA . ':lider_e_coordenacao';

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

        // Sem grupo nenhum, a ACL do pacote não chegou a este ativo (falhou): sem anotar, a seguinte confere.
        if ($grupos === []) {
            return;
        }

        (new PermissoesDoAtivo($db))->conceder(ProspeccoesComponent::OPCAO, [self::ACAO => $grupos]);
        $marcas->marcar([self::MARCA]);
    }

    /**
     * Uma vez só, depois de conceder(): reduz a ação ao Líder Responsável e à Coordenação se a regra do ativo ainda é
     * exatamente a que o pacote 1.3.1 gravou: os grupos dos perfis AclDoPacote::INTERNOS_QUE_EDITAM (ids do registro da
     * instalação), todos permitidos e nenhum negado. Com outra regra, fica como está, com uma linha no log. Na
     * instalação limpa, o registro ainda não tem grupo nenhum (só se grava depois das sementes) e a ACL do pacote
     * acabou de dar a ação só aos dois: anota, para uma atualização futura não desfazer o que o Administrador conceder
     * depois.
     *
     * @param   array<string, true>  $semeados  O que a semente já fez.
     *
     * @throws  \RuntimeException  Regra que não gravou.
     */
    public static function restringir(DatabaseInterface $db, CodigosSemeadosJoomla $marcas, array $semeados): void
    {
        $ativo = new Asset($db);

        if (isset($semeados[self::MARCA_DOS_DOIS]) || !$ativo->loadByName(ProspeccoesComponent::OPCAO)) {
            return;
        }

        $grupos = (new RegistroDaInstalacao($db, 'pkg_prometheus'))->feito['grupos'];
        $dois   = self::permitidos($grupos, self::GRUPOS);

        if ($grupos === []) {
            $marcas->marcar([self::MARCA_DOS_DOIS]);

            return;
        }

        $doPacote = self::permitidos($grupos, AclDoPacote::INTERNOS_QUE_EDITAM);

        if (\count($dois) !== \count(self::GRUPOS) || \count($doPacote) !== \count(AclDoPacote::INTERNOS_QUE_EDITAM)) {
            // Sem anotar: um perfil sumiu do registro, e a instalação seguinte tenta de novo.
            self::noLog(self::ACAO . ': perfil fora do registro da instalação, ação não restringida');

            return;
        }

        $regras = (new Rules((string) $ativo->rules))->getData();
        $atual  = self::identidades($regras, self::ACAO);

        if ($atual === $doPacote) {
            self::trocar($ativo, $regras, $dois);
        } elseif ($atual !== $dois) {
            self::noLog(self::ACAO . ': regra diferente da que o pacote gravou, ficou como está');
        }

        $marcas->marcar([self::MARCA_DOS_DOIS]);
    }

    /**
     * @param   array<string, int>  $grupos   Código => id, do registro da instalação.
     * @param   list<string>        $codigos
     *
     * @return  array<int, int>  Id => 1 dos grupos que estão no registro, em ordem de id.
     */
    private static function permitidos(array $grupos, array $codigos): array
    {
        $ids       = array_filter(array_map(fn (string $codigo) => (int) ($grupos[$codigo] ?? 0), $codigos));
        $permitido = array_fill_keys($ids, 1);
        ksort($permitido);

        return $permitido;
    }

    /**
     * @param   array<string, Rule>  $regras
     *
     * @return  array<int, int>  Grupo => 1 (permitido) ou 0 (negado), em ordem de id.
     */
    private static function identidades(array $regras, string $acao): array
    {
        $dados = isset($regras[$acao]) ? $regras[$acao]->getData() : [];
        ksort($dados);

        return $dados;
    }

    /**
     * Troca só a regra da ação, sem somar à que já existe (o mergeAction do núcleo somaria).
     *
     * @param   array<string, Rule>  $regras
     * @param   array<int, int>      $dois
     *
     * @throws  \RuntimeException  Regra que não gravou.
     */
    private static function trocar(Asset $ativo, array $regras, array $dois): void
    {
        $dados             = array_map(fn (Rule $regra) => $regra->getData(), $regras);
        $dados[self::ACAO] = $dois;
        $ativo->rules      = (string) new Rules($dados);

        if (!$ativo->store()) {
            throw new \RuntimeException(ProspeccoesComponent::OPCAO);
        }
    }

    private static function noLog(string $linha): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add($linha, Log::WARNING, 'prometheus');
    }
}
