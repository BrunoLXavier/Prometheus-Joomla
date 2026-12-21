<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Access\Rule;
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
 * A ação prometheus.encerrar (as janelas do aceite e do encerramento, decisão 10D) no componente já instalado: a ACL
 * do pacote (AclDoPacote) só se aplica uma vez a cada ativo, e a atualização não a refaz. Concede uma vez só aos
 * grupos que hoje executam a transição no componente (o core.execute.transition permitido no ativo, com o que o
 * Administrador já mudou nele) e anota; o que o Administrador mudar depois fica. Na instalação limpa, o ativo ainda
 * não tem regras e a ACL do pacote a concede; a instalação seguinte só anota. Só concede a quem tem a transição
 * explícita no ativo do componente (onde a ACL do pacote a grava): quem a herda de um grupo pai ou do global não entra.
 * Desde a decisão 9B, a ação é só do Líder Responsável e da Coordenação: restringir() a tira dos outros grupos na
 * regra que o pacote 1.3.1 gravou.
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

        // Sem grupo nenhum é a instalação limpa (a ACL do pacote concede depois): sem anotar, a seguinte confere.
        if ($grupos === []) {
            return;
        }

        (new PermissoesDoAtivo($db))->conceder(ProspeccoesComponent::OPCAO, [self::ACAO => $grupos]);
        $marcas->marcar([self::MARCA]);
    }

    /**
     * Uma vez só, depois de conceder(): reduz a ação ao Líder Responsável e à Coordenação se a regra do ativo ainda é a
     * que o pacote 1.3.1 gravou, ou seja, os mesmos grupos que têm a transição permitida no ativo, todos permitidos e
     * nenhum negado (a ACL do pacote e o conceder() a gravaram assim). Com outra regra, o Administrador a mudou: fica
     * como está, com uma linha no log. Na instalação limpa a ACL do pacote já a deu só aos dois; a seguinte só anota.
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

        $dois = self::idsDosDoisGrupos($db);

        if (\count($dois) !== \count(self::GRUPOS)) {
            // Sem anotar: a instalação seguinte tenta de novo. Sem grupo nenhum é a instalação limpa (o registro só se
            // grava depois das sementes, e a ACL do pacote já deu a ação aos dois); com parte deles, um perfil sumiu.
            if ($dois !== []) {
                self::noLog(self::ACAO . ': perfil fora do registro da instalação, ação não restringida');
            }

            return;
        }

        $regras = (new Rules((string) $ativo->rules))->getData();
        $atual  = self::identidades($regras, self::ACAO);

        if ($atual !== $dois) {
            $transicao = array_filter(self::identidades($regras, 'core.execute.transition'));

            if ($transicao === [] || $atual !== $transicao) {
                self::noLog(self::ACAO . ': regra mudada pelo Administrador, ficou como está');
                $marcas->marcar([self::MARCA_DOS_DOIS]);

                return;
            }

            self::trocar($ativo, $regras, $dois);
        }

        $marcas->marcar([self::MARCA_DOS_DOIS]);
    }

    /**
     * @return  array<int, int>  Id => 1 dos dois grupos que estão no registro da instalação, em ordem de id.
     */
    private static function idsDosDoisGrupos(DatabaseInterface $db): array
    {
        $grupos = (new RegistroDaInstalacao($db, 'pkg_prometheus'))->feito['grupos'];
        $ids    = array_filter(array_map(fn (string $codigo) => (int) ($grupos[$codigo] ?? 0), self::GRUPOS));
        $dois   = array_fill_keys($ids, 1);
        ksort($dois);

        return $dois;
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
