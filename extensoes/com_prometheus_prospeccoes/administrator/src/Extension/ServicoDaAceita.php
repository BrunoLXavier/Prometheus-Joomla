<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use Prometheus\Biblioteca\Joomla\Instalacao\RegistroDaInstalacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ContratoJoomla;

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

    public function gravarResponsavelPelaExecucao(int $id, int $colaboradorId, string $data): void
    {
        $this->comPosse($id, fn () => $this->casos()->gravarResponsavelPelaExecucao()
            ->executar($id, $colaboradorId, $data, $this->usuario()));
    }

    /**
     * Se quem está conectado marca e desmarca o handoff da prospecção (RN-40): prometheus.handoff e, se ela vem só
     * do grupo Líder Responsável, ser o Líder desta prospecção (nas suas). O PMO de PD&I e o Administrador marcam em
     * todas. Sem o grupo do Líder no registro da instalação, vale a ação.
     */
    public function podeHandoff(int $id): bool
    {
        $usuario = Factory::getApplication()->getIdentity();

        if ($usuario === null || !$usuario->authorise('prometheus.handoff', self::OPCAO)) {
            return false;
        }

        $lider = (int) ((new RegistroDaInstalacao($this->container->get(DatabaseDriver::class), 'pkg_prometheus'))
            ->feito['grupos']['lider_responsavel'] ?? 0);

        if ($lider === 0 || $usuario->authorise('core.admin') || $this->ehLider($id)) {
            return true;
        }

        foreach (Access::getGroupsByUser((int) $usuario->id) as $grupo) {
            if ($grupo !== $lider && Access::checkGroup($grupo, 'prometheus.handoff', self::OPCAO)) {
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
        return $this->aceitaNaTela()->semHandoffConcluido($this->estagios()->estagios([Etapas::ACEITA]));
    }
}
