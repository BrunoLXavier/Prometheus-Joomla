<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoRecusado;
use Prometheus\Component\Termos\Administrator\Dominio\ConferenciaDeSinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\PlanoDeImportacao;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

/**
 * Importação de um dicionario.json já lido (ArquivoDoDicionario), em dois passos (RF-I18N-005): a prévia diz o que
 * muda; aplicar refaz o plano sobre o cadastro de agora e grava tudo numa transação, com um evento de auditoria por
 * termo criado e por termo que ganhou sinônimos. Nunca apaga nem sobrescreve o que foi gravado na tela. Termo que
 * ganharia sinônimos e está aberto para edição por outra pessoa recusa a importação inteira (TermosEmEdicao); o que
 * está livre é aberto por quem importa só durante a gravação, como pede o bloqueio de edição.
 */
final class ImportarDicionario
{
    private readonly CriacaoDoArquivo $criacao;

    public function __construct(private readonly Dicionario $dicionario, private readonly PortasComuns $portas)
    {
        $this->criacao = new CriacaoDoArquivo($dicionario, $portas);
    }

    /**
     * @param   list<TermoDoDicionario>  $arquivo    Termos do arquivo.
     * @param   int                      $usuarioId  Quem importa.
     *
     * @throws  ArquivoRecusado  Um termo novo usa um sinônimo proibido.
     * @throws  TermosEmEdicao   Um termo que ganharia sinônimos está aberto por outra pessoa.
     */
    public function previa(array $arquivo, int $usuarioId): PlanoDeImportacao
    {
        $plano = PlanoDeImportacao::de($this->dicionario->porCodigo(), $arquivo);
        $plano->conferirNovos(new ConferenciaDeSinonimos($plano->dicionarioDepois($this->dicionario->ativos())));
        $emEdicao = [];

        foreach (array_keys($plano->acrescimos) as $codigo) {
            $posse = $this->portas->bloqueio->de($this->portas->contexto, (int) $this->dicionario->idDe($codigo));

            if ($posse !== null && $posse->usuarioId !== $usuarioId) {
                $emEdicao[$codigo] = $posse;
            }
        }

        if ($emEdicao !== []) {
            throw new TermosEmEdicao($emEdicao);
        }

        return $plano;
    }

    /**
     * @param   list<TermoDoDicionario>  $arquivo    Termos do arquivo.
     * @param   int                      $usuarioId  Quem importa.
     *
     * @throws  ArquivoRecusado
     * @throws  TermosEmEdicao
     */
    public function aplicar(array $arquivo, int $usuarioId): PlanoDeImportacao
    {
        $plano = $this->previa($arquivo, $usuarioId);

        $this->portas->transacao->executar(function () use ($plano, $usuarioId): void {
            foreach ($plano->novos as $termo) {
                $this->criacao->criar($termo, $usuarioId);
            }

            foreach ($plano->acrescimos as $codigo => $ganhos) {
                $this->acrescentarComPosse($codigo, $ganhos, $usuarioId);
            }
        });

        return $plano;
    }

    private function acrescentarComPosse(string $codigo, Sinonimos $ganhos, int $usuarioId): void
    {
        $id    = (int) $this->dicionario->idDe($codigo);
        $pegou = $this->dicionario->pegar($id, $usuarioId);

        try {
            $this->portas->bloqueio->exigir($this->portas->contexto, $id, $usuarioId);
            $this->acrescentar($id, $ganhos, $usuarioId);
        } catch (SemBloqueio $e) {
            throw new TermosEmEdicao([$codigo => $e->posse]);
        } finally {
            if ($pegou) {
                $this->dicionario->devolver($id, $usuarioId);
            }
        }
    }

    private function acrescentar(int $id, Sinonimos $ganhos, int $usuarioId): void
    {
        $antes  = $this->dicionario->sinonimosDe($id);
        $depois = $antes->somados($ganhos);
        $mudou  = array_diff_assoc($depois->campos(), $antes->campos());

        $this->dicionario->trocarSinonimos($id, $depois);
        $this->portas->auditoria->registrar(
            (new EventoDeAuditoria($this->portas->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                ->comValores(array_intersect_key($antes->campos(), $mudou), $mudou)
        );
    }
}
