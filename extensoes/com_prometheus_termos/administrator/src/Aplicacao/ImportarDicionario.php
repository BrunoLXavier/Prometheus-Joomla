<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoRecusado;
use Prometheus\Component\Termos\Administrator\Dominio\ConferenciaDeSinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\PlanoDeImportacao;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

/**
 * Importação de um dicionario.json já lido (ArquivoDoDicionario), em dois passos (RF-I18N-005): a prévia diz o que
 * muda; aplicar refaz o plano sobre o cadastro de agora e grava tudo numa transação, com um evento de auditoria por
 * termo criado e por termo que ganhou sinônimos. Nunca apaga nem sobrescreve o que foi gravado na tela.
 */
final class ImportarDicionario
{
    public function __construct(
        private readonly Dicionario $dicionario,
        private readonly Auditoria $auditoria,
        private readonly Transacao $transacao,
        private readonly string $contexto
    ) {
    }

    /**
     * @param   list<TermoDoDicionario>  $arquivo  Termos do arquivo.
     *
     * @throws  ArquivoRecusado  Um termo novo usa um sinônimo proibido.
     */
    public function previa(array $arquivo): PlanoDeImportacao
    {
        $plano = PlanoDeImportacao::de($this->dicionario->porCodigo(), $arquivo);
        $plano->conferirNovos(new ConferenciaDeSinonimos($plano->dicionarioDepois($this->dicionario->ativos())));

        return $plano;
    }

    /**
     * @param   list<TermoDoDicionario>  $arquivo    Termos do arquivo.
     * @param   int                      $usuarioId  Quem importa.
     *
     * @throws  ArquivoRecusado
     */
    public function aplicar(array $arquivo, int $usuarioId): PlanoDeImportacao
    {
        $plano = $this->previa($arquivo);

        $this->transacao->executar(function () use ($plano, $usuarioId): void {
            foreach ($plano->novos as $termo) {
                $id = $this->dicionario->criarDoArquivo($termo);
                $this->auditoria->registrar(
                    (new EventoDeAuditoria($this->contexto, $id, AcaoAuditada::CRIACAO, $usuarioId))
                        ->comValores([], array_filter($termo->campos(), fn (string $v) => $v !== ''))
                );
            }

            foreach ($plano->acrescimos as $codigo => $ganhos) {
                $this->acrescentar((int) $this->dicionario->idDe($codigo), $ganhos, $usuarioId);
            }
        });

        return $plano;
    }

    private function acrescentar(int $id, Sinonimos $ganhos, int $usuarioId): void
    {
        $antes  = $this->dicionario->sinonimosDe($id);
        $depois = $antes->somados($ganhos);
        $mudou  = array_diff_assoc($depois->campos(), $antes->campos());

        $this->dicionario->trocarSinonimos($id, $depois);
        $this->auditoria->registrar(
            (new EventoDeAuditoria($this->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                ->comValores(array_intersect_key($antes->campos(), $mudou), $mudou)
        );
    }
}
