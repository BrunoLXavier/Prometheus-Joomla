<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

/**
 * Cria um termo vindo do dicionario.json, pela semente ou pela importação, com o evento de criação na auditoria. Quem
 * chama abre a transação.
 */
final class CriacaoDoArquivo
{
    public function __construct(private readonly Dicionario $dicionario, private readonly PortasComuns $portas)
    {
    }

    /**
     * @param   TermoDoDicionario  $termo      O termo do arquivo.
     * @param   int                $usuarioId  Quem importa; 0 na semente (aparece como "Sistema").
     *
     * @return  int  O id criado.
     */
    public function criar(TermoDoDicionario $termo, int $usuarioId): int
    {
        $id = $this->dicionario->criarDoArquivo($termo);

        $this->portas->auditoria->registrar(
            (new EventoDeAuditoria($this->portas->contexto, $id, AcaoAuditada::CRIACAO, $usuarioId))
                ->comValores([], array_filter($termo->campos(), fn (string $v) => $v !== ''))
        );

        return $id;
    }
}
