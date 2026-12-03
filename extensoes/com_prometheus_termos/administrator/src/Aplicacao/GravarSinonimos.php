<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;

/**
 * Grava os sinônimos proibidos de um termo que a ficha acaba de gravar, já conferidos (ConferirTermo). Os campos do
 * termo passam pelo ciclo nativo, que a auditoria acompanha; os sinônimos ficam noutra tabela, então este caso de uso
 * audita a mudança deles, só dos idiomas que mudaram, como alteração do termo (RD-12).
 */
final class GravarSinonimos
{
    public function __construct(
        private readonly Dicionario $dicionario,
        private readonly Auditoria $auditoria,
        private readonly Transacao $transacao,
        private readonly string $contexto
    ) {
    }

    /**
     * @return  Sinonimos  Os que o termo ganhou, para o aviso dos termos afetados.
     */
    public function executar(int $id, Sinonimos $novos, int $usuarioId): Sinonimos
    {
        $antes = $this->dicionario->sinonimosDe($id);

        if ($novos->igual($antes)) {
            return Sinonimos::vazios();
        }

        $camposAntes  = $antes->campos();
        $camposDepois = array_diff_assoc($novos->campos(), $camposAntes);
        $evento       = (new EventoDeAuditoria($this->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
            ->comValores(array_intersect_key($camposAntes, $camposDepois), $camposDepois);

        $this->transacao->executar(function () use ($id, $novos, $evento): void {
            $this->dicionario->trocarSinonimos($id, $novos);
            $this->auditoria->registrar($evento);
        });

        return $novos->alemDe($antes);
    }
}
