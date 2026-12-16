<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\QualificacaoGravadaEvent;
use Prometheus\Biblioteca\Evento\RegistroMudouEvent;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\NovaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\PosseTemporaria;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\SolucaoTecnicaJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O serviço público (ProspeccoesService) da classe do componente: cada chamada age como quem está conectado, com o
 * bloqueio da prospecção pego e devolvido aqui, e as recusas traduzidas.
 */
trait ServicoDasProspeccoes
{
    public function criar(array $dados): int
    {
        $id = $this->traduzindo(fn () => $this->casos()->criarProspeccao()->executar(
            new NovaProspeccao(
                $dados['empresa_id'],
                $dados['porta_entrada'],
                $dados['lider_id'],
                (int) ($dados['demanda_id'] ?? 0)
            ),
            $this->usuario()
        ));

        // Na transação de quem chama (o registro da demanda): pessoa recusada desfaz também a prospecção.
        if (!empty($dados['pessoas'])) {
            $this->comPosse($id, fn () => $this->casos()->gravarLigacoes()->pessoas(
                $id,
                $dados['pessoas'],
                $this->usuario()
            ));
        }

        return $id;
    }

    public function daRaiz(int $empresaId): array
    {
        $this->carregarIdioma();

        return array_map(fn (array $p) => $p + [
            'nomeDoStatus' => Text::_(ChavesDosTextos::STATUS[$p['status']] ?? $p['status']),
            'encerrada'    => Etapas::final($p['status']),
        ], $this->consulta()->daRaiz($empresaId));
    }

    public function qualificar(int $id, array $resultado): void
    {
        $this->comPosse($id, fn () => $this->casos()->qualificar()->executar(
            $id,
            (new Qualificacao(
                (string) ($resultado['resultado_aderencia'] ?? ''),
                (string) ($resultado['area'] ?? ''),
                array_values(array_map('strval', (array) ($resultado['areas_apoio'] ?? []))),
                (string) ($resultado['natureza'] ?? '')
            ))->comTrlInicial(isset($resultado['trl_inicial']) ? (int) $resultado['trl_inicial'] : null),
            $this->usuario()
        ));

        // Só o questionário grava por aqui; quem ouve (o redirecionamento da Delegação) age depois da gravação.
        $evento = new QualificacaoGravadaEvent($id);
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);
    }

    /**
     * A área gravada à mão, na ficha: quem a acompanha (a Delegação fecha a sugestão de redirecionamento) age na mesma
     * transação, em nome de quem gravou; sem a resposta dele, a gravação volta.
     *
     * @throws  ProspeccaoRecusada  PONTE_INDISPONIVEL.
     */
    public function avisarMudanca(int $id): void
    {
        try {
            $evento = new RegistroMudouEvent(Contexto::PROSPECCOES_PROSPECCAO, [$id]);
            Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);
        } catch (\Throwable) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::PONTE_INDISPONIVEL);
        }
    }

    /**
     * Se a seção da ficha se edita no status gravado (RN-72, decisões 5C e 6C): na prospecção encerrada, só as
     * Observações; na Aceita, também o contrato, que só existe nela.
     */
    public function secaoEditavel(int $id, string $secao): bool
    {
        return $this->recusaDaSecao($id, $secao) === '';
    }

    /**
     * @return  string  O código da recusa de quem edita a seção no status gravado; '' quando edita.
     */
    public function recusaDaSecao(int $id, string $secao): string
    {
        $status = (string) ($this->consulta()->prospeccao($id)['status'] ?? '');

        return $status === '' ? '' : Etapas::recusaDaSecao($status, $secao);
    }

    /**
     * Se quem está conectado é o Líder da prospecção: o colaborador ligado à conta dele é o Líder gravado. Nem a
     * Coordenação nem o Administrador o são sem essa ligação (decisão 8C).
     */
    public function ehLider(int $id): bool
    {
        $lider         = (int) ($this->consulta()->prospeccao($id)['liderId'] ?? 0);
        $colaboradores = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');

        return $lider > 0 && $colaboradores instanceof ColaboradoresService
            && $colaboradores->doUsuario($this->usuario()) === $lider;
    }

    /**
     * Se a trilha simplificada dispensa agora a visita e os ambientes (RN-67): a prospecção atende os critérios,
     * calculados na leitura, e o requisito tem nas Regras a marca "dispensável pela trilha", como no quadro.
     */
    public function visitaDispensadaPelaTrilha(int $id): bool
    {
        if (!(new SolucaoTecnicaJoomla())->doId($id)?->trilha->atende()) {
            return false;
        }

        $transicao = $this->casos()->fluxo()->transicaoDoQuadro(Etapas::APRESENTACAO, Etapas::DEMANDAS_IDENTIFICADAS);

        return \in_array(
            RequisitosDaApresentacao::VISITA_E_AMBIENTES,
            RequisitosDasTransicoes::dispensaveisPelaTrilha($transicao ?? 0),
            true
        );
    }

    /**
     * O Valor e a trilha para a tela.
     */
    public function solucaoNaTela(): SolucaoTecnicaNaTela
    {
        $this->carregarIdioma();

        return new SolucaoTecnicaNaTela();
    }

    /**
     * Se o formato da apresentação pede a data da visita e os ambientes (decisão 4C): qualquer um diferente de
     * "on-line".
     */
    public function formatoPresencial(string $formato): bool
    {
        return RegistroDaApresentacao::formatoPresencial($formato);
    }

    /**
     * A decisão da Coordenação, na transação da gravação da seção Triagem (DecidirAderencia), com o bloqueio pego de
     * novo: o save() do núcleo já devolveu o da seção.
     *
     * @param   string  $antes  A decisão gravada antes da seção.
     *
     * @return  bool  Se a decisão encerrou a prospecção.
     *
     * @throws  ProspeccaoRecusada  A recusa do caso de uso, sem tradução: quem grava a seção a mostra na janela.
     */
    public function decidirAderencia(int $id, string $antes): bool
    {
        try {
            return $this->container->get(PosseTemporaria::class)->executar(
                $id,
                $this->usuario(),
                fn () => $this->casos()->decidirAderencia()->executar($id, $antes, $this->usuario())
            );
        } catch (SemBloqueio) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::EM_EDICAO);
        }
    }

    /**
     * O aceite ou o encerramento sem conversão, na transação da gravação da janela que grava e muda (Encerrar), com o
     * bloqueio pego de novo: o save() do núcleo já devolveu o da seção.
     *
     * @param   string  $para  O status final a que a janela leva.
     *
     * @throws  ProspeccaoRecusada  A recusa do caso de uso, sem tradução: quem grava a janela a mostra nela.
     */
    public function encerrar(int $id, string $para): void
    {
        try {
            $this->container->get(PosseTemporaria::class)->executar(
                $id,
                $this->usuario(),
                fn () => $this->casos()->encerrar()->executar($id, $para, $this->usuario())
            );
        } catch (SemBloqueio) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::EM_EDICAO);
        }
    }

    public function prospeccao(int $id): ?array
    {
        $prospeccao = $this->consulta()->prospeccao($id);

        return $prospeccao === null ? null : $prospeccao + [
            'encerrada'    => Etapas::final($prospeccao['status']),
            'nomeDoStatus' => Text::_(ChavesDosTextos::STATUS[$prospeccao['status']] ?? $prospeccao['status']),
        ];
    }

    public function nomeDoStatusEm(string $status, Language $idioma): string
    {
        $idioma->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);

        return $idioma->_(ChavesDosTextos::STATUS[$status] ?? $status);
    }

    public function trocarLider(int $id, int $colaboradorId): void
    {
        $this->comPosse($id, fn () => $this->casos()->trocarLider()->executar($id, $colaboradorId, $this->usuario()));
    }

    public function cargaDeConducao(array $colaboradorIds): array
    {
        return $this->consulta()->cargaDeConducao($colaboradorIds);
    }

    /**
     * Executa com o bloqueio da prospecção pego e devolvido (a mudança de status do quadro e o serviço).
     *
     * @throws  \DomainException  A recusa, traduzida.
     */
    public function comPosse(int $id, \Closure $acao): void
    {
        $this->traduzindo(fn () => $this->container->get(PosseTemporaria::class)->executar(
            $id,
            $this->usuario(),
            $acao
        ));
    }

    /**
     * @template  T
     *
     * @param   \Closure(): T  $acao
     *
     * @return  T
     *
     * @throws  \DomainException  A recusa do caso de uso, com a mensagem no idioma de quem está conectado.
     */
    private function traduzindo(\Closure $acao): mixed
    {
        try {
            return $acao();
        } catch (ProspeccaoRecusada $e) {
            $this->carregarIdioma();

            throw new \DomainException(Text::_(ChavesDosTextos::erro($e->codigo)), 0, $e);
        } catch (SemBloqueio $e) {
            $this->carregarIdioma();

            throw new \DomainException(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_EM_EDICAO'), 0, $e);
        }
    }

    /**
     * @return  list<int>  Os estágios dos status finais (a etapa Encerramento), para a lista separar as encerradas.
     */
    public function estagiosFinais(): array
    {
        return $this->estagios()->estagios(Etapas::FINAIS);
    }

    private function usuario(): int
    {
        return (int) Factory::getApplication()->getIdentity()?->id;
    }
}
