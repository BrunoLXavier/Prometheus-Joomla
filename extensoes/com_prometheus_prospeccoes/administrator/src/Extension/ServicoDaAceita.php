<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseDriver;
use Prometheus\Biblioteca\Joomla\Instalacao\RegistroDaInstalacao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\ResponsavelNovo;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ContratoJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\HandoffsEmLote;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que a Aceita expõe (decisão 5C): a passagem à execução e o responsável pela execução, para a Delegação (RN-30,
 * RN-35); quem marca o handoff (RN-40); e o quadro e as marcas para a ficha.
 */
trait ServicoDaAceita
{
    public function passagemCompleta(int $id): bool
    {
        $status = (string) ($this->consulta()->prospeccao($id)['status'] ?? '');

        return $status === Etapas::ACEITA
            && (new ContratoJoomla($this->container->get(DatabaseDriver::class)))->passagem($id)?->completa() === true;
    }

    public function cargaDeExecucao(array $colaboradorIds): array
    {
        return (new ContratoJoomla($this->container->get(DatabaseDriver::class)))
            ->cargaDeExecucao($colaboradorIds, $this->estagios()->estagios([Etapas::ACEITA]));
    }

    public function responsavelPelaExecucao(int $id): ?array
    {
        $responsavel = (new ContratoJoomla($this->container->get(DatabaseDriver::class)))->responsavel($id);

        return $responsavel['colaborador'] === null || $responsavel['data'] === null ? null
            : ['colaboradorId' => $responsavel['colaborador'], 'data' => $responsavel['data']];
    }

    public function gravarResponsavelPelaExecucao(
        int $id,
        int $colaboradorId,
        string $data,
        string $motivoDaTroca = ''
    ): void {
        $this->comPosse($id, fn () => $this->casos()->gravarResponsavelPelaExecucao()
            ->executar($id, new ResponsavelNovo($colaboradorId, $data, $motivoDaTroca), $this->usuario()));
    }

    /**
     * Se quem está conectado marca e desmarca o handoff da prospecção (RN-40): prometheus.handoff e, se ela vem só
     * do grupo Líder Responsável (ou de um grupo abaixo dele), ser o Líder desta prospecção (nas suas). O PMO de PD&I
     * e o Administrador marcam em todas. Sem o grupo do Líder no registro da instalação, só o Administrador marca
     * (falha fechada para os outros), porque não há como separar o Líder dos outros.
     */
    public function podeHandoff(int $id): bool
    {
        $usuario = Factory::getApplication()->getIdentity();

        if ($usuario === null || !$usuario->authorise('prometheus.handoff', self::OPCAO)) {
            return false;
        }

        // O Administrador (core.admin no componente, como o pacote o concede) marca em todas, com ou sem o registro:
        // a regra "só nas suas" é só do Líder.
        if ($usuario->authorise('core.admin', self::OPCAO)) {
            return true;
        }

        $lider = (int) ((new RegistroDaInstalacao($this->container->get(DatabaseDriver::class), 'pkg_prometheus'))
            ->feito['grupos']['lider_responsavel'] ?? 0);

        if ($lider === 0) {
            self::semGrupoDoLiderNoLog();

            return false;
        }

        return $this->ehLider($id) || $this->handoffForaDoLider((int) $usuario->id, $lider);
    }

    /**
     * Uma linha por requisição: a ficha e a lista perguntam o podeHandoff mais de uma vez.
     */
    private static function semGrupoDoLiderNoLog(): void
    {
        static $registrado = false;

        if ($registrado) {
            return;
        }

        $registrado = true;
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add(
            PermissaoDoHandoff::ACAO . ': sem o grupo lider_responsavel no registro da instalação',
            Log::WARNING,
            'prometheus'
        );
    }

    /**
     * Se algum grupo da pessoa concede prometheus.handoff sem ser o do Líder nem estar abaixo dele: o checkGroup
     * herda a regra dos grupos de cima, e um subgrupo do Líder a receberia dele.
     */
    private function handoffForaDoLider(int $usuarioId, int $lider): bool
    {
        $grupos = UserGroupsHelper::getInstance();

        foreach (Access::getGroupsByUser($usuarioId) as $grupo) {
            $caminho = array_map('intval', $grupos->get((int) $grupo)->path ?? [(int) $grupo]);
            $doLider = \in_array($lider, $caminho, true);

            if (!$doLider && Access::checkGroup($grupo, 'prometheus.handoff', self::OPCAO)) {
                return true;
            }
        }

        return false;
    }

    public function aceitaNaTela(): AceitaNaTela
    {
        $this->carregarIdioma();

        return new AceitaNaTela($this->container->get(DatabaseDriver::class));
    }

    /**
     * @return  list<int>  As Aceitas com o handoff por concluir (RN-40), que continuam nas listas de trabalho.
     */
    public function aceitasSemHandoffConcluido(): array
    {
        return (new HandoffsEmLote($this->container->get(DatabaseDriver::class)))
            ->semHandoffConcluido($this->estagios()->estagios([Etapas::ACEITA]), self::CONTEXTO);
    }
}
