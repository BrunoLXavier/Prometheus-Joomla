<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\AvisosDoTicket;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RegistroDeFalhas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\AvisoDoTicket;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * O aviso à Coordenação da faixa máxima acima do ticket médio de referência (RN-11, RF-TEC-003, decisões 6B e 8B),
 * em dois passos: na transação da gravação da Solução técnica, só decide se a faixa pede o aviso; depois da gravação
 * confirmada, manda o e-mail a cada pessoa ativa da Coordenação que ainda não o recebeu desta faixa e marca quem o
 * recebeu, com o bloqueio de quem gravou. Com todas marcadas, grava a faixa como avisada e o aviso na trilha. Quem
 * ficou sem o e-mail não se marca: a próxima gravação da Solução técnica com a faixa ainda acima manda só a quem
 * faltou. O envio nunca fica dentro de uma transação, e a falha dele nunca desfaz a gravação da prospecção.
 */
final class AvisarTicket
{
    public function __construct(
        private readonly AvisosDoTicket $avisos,
        private readonly PortasDaProspeccao $portas,
        private readonly Bloqueio $bloqueio,
        private readonly RegistroDeFalhas $falhas
    ) {
    }

    /**
     * Na transação da gravação: não marca nada.
     *
     * @return  bool  Se a faixa pede o aviso (a máxima passa do ticket e falta alguém da Coordenação recebê-lo).
     */
    public function pedeAviso(int $id): bool
    {
        return $this->avisos->situacao($id)->avisar();
    }

    /**
     * Depois da gravação confirmada, com o bloqueio de quem gravou já pego (PosseTemporaria).
     *
     * @return  ?EnvioDoTicket  null: não havia o que mandar (outra gravação já avisou a todos, a faixa deixou de pedir
     *                          o aviso ou só faltava gravá-la como avisada); senão, para quantas pessoas não saiu
     *                          (sem a vez de mandar, sem saber para quantas). A marca que falhar depois do envio
     *                          (outra pessoa abriu a prospecção, o banco recusou) vai ao registro de falhas: a próxima
     *                          gravação manda de novo a essa pessoa.
     */
    public function enviar(int $id, int $usuarioId): ?EnvioDoTicket
    {
        if (!$this->avisos->situacao($id)->avisar()) {
            return null;
        }

        // Duas gravações ao mesmo tempo: a segunda espera a vez e relê as marcas, para não mandar de novo.
        if (!$this->avisos->tomarAVez($id)) {
            $this->falhas->registrar('aviso do ticket da prospecção ' . $id . ': outra gravação não liberou o envio');

            return EnvioDoTicket::semSaberParaQuantos();
        }

        try {
            return $this->enviarAQuemFalta($id, $usuarioId);
        } finally {
            $this->avisos->liberarAVez($id);
        }
    }

    private function enviarAQuemFalta(int $id, int $usuarioId): ?EnvioDoTicket
    {
        $aviso = $this->avisos->situacao($id);

        if (!$aviso->avisar()) {
            return null;
        }

        // Todas já receberam esta faixa (ela voltou a um valor avisado, ou a gravação dela falhou depois dos envios):
        // fecha a marca sem mandar de novo e sem linha na trilha, que só registra o aviso que saiu agora.
        if ($aviso->soFaltaFechar()) {
            $this->gravar($id, $usuarioId, 0, fn () => $this->avisos->marcar($id, (string) $aviso->maxima));

            return null;
        }

        if ($aviso->coordenacao() === []) {
            $this->falhas->registrar('aviso do ticket da prospecção ' . $id . ': nenhuma pessoa ativa na Coordenação');

            return EnvioDoTicket::semSaberParaQuantos();
        }

        $naoSaiu = $this->enviarUmAUm($id, $usuarioId, $aviso);

        if ($naoSaiu === 0) {
            $this->gravar($id, $usuarioId, 0, fn () => $this->avisadaATodos($id, $aviso));
        }

        return new EnvioDoTicket($naoSaiu, \count($aviso->coordenacao()));
    }

    /**
     * @return  int  Para quantas pessoas o e-mail não saiu; quem o recebeu fica marcado.
     */
    private function enviarUmAUm(int $id, int $usuarioId, AvisoDoTicket $aviso): int
    {
        $naoSaiu = 0;

        foreach ($aviso->faltam() as $pessoa) {
            if (!$this->avisos->enviarA($id, $aviso, $pessoa)) {
                $naoSaiu++;

                continue;
            }

            $this->gravar($id, $usuarioId, $pessoa, fn () => $this->avisos->marcarPessoa(
                $id,
                $pessoa,
                (string) $aviso->maxima
            ));
        }

        return $naoSaiu;
    }

    /**
     * Com todas as pessoas marcadas para a mesma faixa que saiu (outra gravação pode tê-la mudado no meio), grava a
     * faixa como avisada e o aviso na trilha, uma vez só por faixa.
     */
    private function avisadaATodos(int $id, AvisoDoTicket $enviado): void
    {
        $agora = $this->avisos->situacao($id);

        if (
            $agora->faltam() === [] && !$agora->avisadaATodos() && $agora->maxima !== null
            && bccomp($agora->maxima, (string) $enviado->maxima, 4) === 0
        ) {
            $this->avisos->marcar($id, $agora->maxima);
            $this->avisos->registrarEnvio($id, $agora);
        }
    }

    /**
     * Uma escrita na prospecção, numa transação com a prospecção travada e o bloqueio de quem gravou; a falha vai ao
     * registro de falhas.
     */
    private function gravar(int $id, int $usuarioId, int $pessoa, \Closure $escrita): void
    {
        try {
            $this->portas->trilha->transacao->executar(function () use ($id, $usuarioId, $escrita): void {
                $this->portas->prospeccoes->travar($id)
                    ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
                $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);
                $escrita();
            });
        } catch (\DomainException | \RuntimeException $erro) {
            $this->falhas->registrar('aviso do ticket da prospecção ' . $id
                . ($pessoa > 0 ? ' saiu a ' . $pessoa . ', mas não ficou marcado: ' : ' não ficou marcado na ficha: ')
                . $erro->getMessage());
        }
    }
}
