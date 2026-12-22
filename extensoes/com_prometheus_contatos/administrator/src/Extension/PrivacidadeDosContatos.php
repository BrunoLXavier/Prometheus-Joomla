<?php

namespace Prometheus\Component\Contatos\Administrator\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A parte do serviço público dos Contatos (ContatosService) que atende aos pedidos de privacidade (LGPD): achar pelo
 * e-mail, exportar e anonimizar. Usa a consulta, o serviço e o idioma do ContatosComponent.
 */
trait PrivacidadeDosContatos
{
    public function porEmail(string $email): array
    {
        return $this->consulta()->porEmail($email);
    }

    public function exportar(array $ids): array
    {
        $this->carregarIdioma();

        return $this->servico()->exportar($ids);
    }

    public function anonimizar(array $ids, string $motivo): int
    {
        return $this->servico()->anonimizar($ids, $motivo);
    }

    public function impedimentoParaAnonimizar(array $ids): ?string
    {
        return $this->servico()->impedimentoParaAnonimizar($ids);
    }
}
