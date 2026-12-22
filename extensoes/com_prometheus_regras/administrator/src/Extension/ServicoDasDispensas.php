<?php

namespace Prometheus\Component\Regras\Administrator\Extension;

use Joomla\CMS\Factory;
use Prometheus\Component\Regras\Administrator\Aplicacao\ConcederDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\EncerrarDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\EncerrarDispensasDaEtapa;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeDispensa;
use Prometheus\Component\Regras\Administrator\Controller\MensagemDaRegra;
use Prometheus\Component\Regras\Administrator\Dominio\RegistroDispensado;
use Prometheus\Component\Regras\Administrator\Infraestrutura\AcessoAsDispensas;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeRequisitosJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A parte do serviço público das Regras (RegrasService) que trata das dispensas de requisito (RN-71): quais estão
 * dispensados, conceder, quem vê e encerra. Usa o contêiner e o quemAge() do RegrasComponent.
 */
trait ServicoDasDispensas
{
    public function dispensados(int $transicaoId, string $contexto, int $registroId): array
    {
        return $this->container->get(RepositorioDeRequisitosJoomla::class)
            ->dispensados($transicaoId, $contexto, $registroId);
    }

    public function dispensar(int $requisitoId, string $contexto, int $registroId, string $motivo): void
    {
        $pedido = new PedidoDeDispensa(
            $requisitoId,
            new RegistroDispensado($contexto, $registroId),
            $this->quemAge(),
            $motivo
        );

        try {
            $this->container->get(ConcederDispensa::class)->executar($pedido);
        } catch (\DomainException $e) {
            // Quem chama é outro componente: o idioma das Regras pode não estar carregado (cai para o pt-BR).
            $idioma = Factory::getApplication()->getLanguage();
            $pasta  = JPATH_ADMINISTRATOR . '/components/' . self::OPCAO;
            $idioma->load(self::OPCAO, $pasta) || $idioma->load(self::OPCAO, $pasta, 'pt-BR');

            throw new \DomainException(MensagemDaRegra::de($e), 0, $e);
        }
    }

    public function podeDispensar(int $requisitoId): bool
    {
        return $this->container->get(ConcederDispensa::class)->pode($requisitoId, $this->quemAge());
    }

    public function podeVerAsDispensas(): bool
    {
        $usuario = Factory::getApplication()->getIdentity();

        return $usuario !== null && $this->container->get(AcessoAsDispensas::class)->abreALista($usuario, self::OPCAO);
    }

    /**
     * @return  bool  Se a lista Dispensas de quem está conectado se limita às que ele concedeu (entrou só por ter
     *                dispensa ativa).
     */
    public function soAsDispensasDele(): bool
    {
        $usuario = Factory::getApplication()->getIdentity();

        return $usuario !== null && $this->container->get(AcessoAsDispensas::class)->soAsDele($usuario, self::OPCAO);
    }

    /**
     * @return  bool  Se quem está conectado encerra qualquer dispensa (o Administrador); os outros, só as que
     *                concederam.
     */
    public function encerraQualquerDispensa(): bool
    {
        $usuario = Factory::getApplication()->getIdentity();

        return $usuario !== null && $this->container->get(AcessoAsDispensas::class)->encerraQualquer($usuario);
    }

    public function encerrarDaEtapa(string $contexto, int $registroId): void
    {
        $this->container->get(EncerrarDispensasDaEtapa::class)
            ->executar(new RegistroDispensado($contexto, $registroId), $this->quemAge());
    }

    public function encerrarDispensa(): EncerrarDispensa
    {
        return $this->container->get(EncerrarDispensa::class);
    }
}
