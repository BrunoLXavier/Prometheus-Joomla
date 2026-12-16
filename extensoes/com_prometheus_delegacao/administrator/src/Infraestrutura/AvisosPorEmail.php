<?php

namespace Prometheus\Component\Delegacao\Administrator\Infraestrutura;

use Joomla\Application\ApplicationEvents;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Email\EmailNoIdioma;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\AvisosDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os avisos por e-mail (decisão 3B) pelos modelos do com_mails, que o Administrador edita em Sistema › Modelos de
 * e-mail, no idioma de quem recebe. Só para contas do sistema. A falha (e-mail desligado, servidor fora do ar) vai
 * para o log prometheus.php e não desfaz nada (a delegação já está gravada).
 */
final class AvisosPorEmail implements AvisosDaDelegacao
{
    public const RECEBIDA  = 'com_prometheus_delegacao.recebida';
    public const RECUSADA  = 'com_prometheus_delegacao.recusada';
    public const CANCELADA = 'com_prometheus_delegacao.cancelada';
    public const CANCELADA_AUTOMATICA = 'com_prometheus_delegacao.cancelada_automatica';

    /** Tipo da delegação => o nome dele no meio da frase do e-mail ("a condução", "a execução"). */
    private const TIPOS = [
        Delegacao::CONDUCAO => 'COM_PROMETHEUS_DELEGACAO_EMAIL_TIPO_CONDUCAO',
        Delegacao::EXECUCAO => 'COM_PROMETHEUS_DELEGACAO_EMAIL_TIPO_EXECUCAO',
    ];

    /** Modelo => as marcas que o texto pode usar. */
    public const MARCAS = [
        self::RECEBIDA  => ['nome', 'quem', 'prospeccao', 'empresa', 'area', 'link', 'tipo'],
        self::RECUSADA  => ['nome', 'quem', 'prospeccao', 'empresa', 'area', 'motivo', 'link', 'tipo'],
        self::CANCELADA => ['nome', 'quem', 'prospeccao', 'empresa', 'area', 'motivo', 'link', 'tipo'],
        self::CANCELADA_AUTOMATICA => ['nome', 'prospeccao', 'empresa', 'area', 'motivo', 'link', 'tipo'],
    ];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function recebida(int $delegacaoId): void
    {
        $this->avisar($delegacaoId, function (\stdClass $d): void {
            $this->enviar(self::RECEBIDA, $d->designado, $this->marcas($d, $d->delegado_por, 'minhas'));
        });
    }

    public function recusada(int $delegacaoId): void
    {
        $this->avisar($delegacaoId, function (\stdClass $d): void {
            $this->enviar(self::RECUSADA, (int) $d->delegado_por, $this->marcas($d, $d->designado, 'ficha'));
        });
    }

    public function cancelada(int $delegacaoId, int $usuarioId): void
    {
        $this->avisar($delegacaoId, function (\stdClass $d) use ($usuarioId): void {
            foreach (array_unique([$d->designado, (int) $d->delegado_por]) as $para) {
                if ($para > 0 && $para !== $usuarioId) {
                    $this->enviar(self::CANCELADA, $para, $this->marcas($d, $usuarioId, 'ficha'));
                }
            }
        });
    }

    /**
     * O e-mail sai só ao designado, e só depois da resposta da requisição: o encerramento acontece dentro da transação
     * da mudança de status, que pode ser desfeita; na hora de enviar, a delegação tem de continuar cancelada.
     */
    public function canceladaAutomatica(int $delegacaoId): void
    {
        $enviado = false;
        $enviar  = function () use ($delegacaoId, &$enviado): void {
            if ($enviado) {
                return;
            }

            $enviado = true;
            $this->avisar($delegacaoId, function (\stdClass $d): void {
                if ($d->situacao === Delegacao::CANCELADA && $d->designado > 0) {
                    $this->enviar(self::CANCELADA_AUTOMATICA, $d->designado, $this->marcas($d, 0, 'ficha'));
                }
            });
        };
        $app     = Factory::getApplication();

        if (!$app instanceof CMSWebApplicationInterface) {
            $enviar();

            return;
        }

        // A página renderizada dispara onAfterRespond; o redirecionamento, o evento do Joomla\Application.
        foreach (['onAfterRespond', ApplicationEvents::AFTER_RESPOND] as $evento) {
            $app->getDispatcher()->addListener($evento, $enviar);
        }
    }

    public function motivoAutomatico(string $motivo, string $dado = ''): string
    {
        return (new MotivosAutomaticos())->texto($motivo, $dado);
    }

    /**
     * Lê a delegação e chama o envio; qualquer falha vai para o log.
     */
    private function avisar(int $delegacaoId, \Closure $envio): void
    {
        try {
            $dados = $this->dados($delegacaoId);

            if ($dados !== null) {
                $envio($dados);
            }
        } catch (\Throwable $erro) {
            $this->registrar($delegacaoId, $erro->getMessage());
        }
    }

    /**
     * @param   array<string, string>  $marcas
     */
    private function enviar(string $modelo, int $usuarioId, array $marcas): void
    {
        // A área e o tipo no idioma de quem recebe, como o resto do e-mail.
        $noIdioma = fn (string $idioma) => [
            'area' => Fontes::dosCampos()?->rotulo('area', $marcas['area'], $idioma) ?? $marcas['area'],
            'tipo' => $this->tipoEm($marcas['tipo'], $idioma),
        ] + $marcas;
        $saiu     = (new EmailNoIdioma($this->db))->enviar(DelegacaoComponent::OPCAO, $modelo, $usuarioId, $noIdioma);

        if ($saiu === false) {
            $this->registrar(0, $modelo . ': não enviado a ' . $usuarioId);
        }
    }

    /**
     * @return  array<string, string>
     */
    private function marcas(\stdClass $d, int $quem, string $destino): array
    {
        $prospeccoes = Factory::getApplication()->bootComponent('com_prometheus_prospeccoes');
        $empresas    = Factory::getApplication()->bootComponent('com_prometheus_empresas');
        $prospeccao  = $prospeccoes instanceof ProspeccoesService ? $prospeccoes->prospeccao($d->prospeccao_id) : null;
        $empresa     = $empresas instanceof EmpresasService && $prospeccao !== null
            ? $empresas->empresa($prospeccao['empresaId']) : null;
        $link        = $destino === 'minhas'
            ? 'index.php?option=com_prometheus_delegacao&view=minhas'
            : 'index.php?option=com_prometheus_prospeccoes&view=ficha&id=' . $d->prospeccao_id;

        return [
            'quem'       => (string) Factory::getContainer()->get(UserFactoryInterface::class)
                ->loadUserById($quem)->name,
            'prospeccao' => (string) ($prospeccao['identificacao'] ?? ''),
            'empresa'    => (string) ($empresa['razaoSocial'] ?? ''),
            'area'       => (string) $d->area,
            'motivo'     => (string) ($d->motivo ?? ''),
            'tipo'       => (string) $d->tipo,
            'link'       => Uri::root() . 'administrator/' . $link,
        ];
    }

    /**
     * @return  \stdClass|null  prospeccao_id, delegado_por, área, situação, tipo, designado (a conta do colaborador
     *                         designado) e o motivo.
     */
    private function dados(int $delegacaoId): ?\stdClass
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName([
                    'd.prospeccao_id', 'd.colaborador_id', 'd.delegado_por', 'd.area', 'd.situacao', 'd.tipo',
                    'r.motivo',
                ]))
                ->from($db->quoteName(Tabelas::DELEGACOES, 'd'))
                ->join('LEFT', $db->quoteName(Tabelas::RESPOSTAS, 'r'), $db->quoteName('r.delegacao_id') . ' = '
                    . $db->quoteName('d.id'))
                ->where($db->quoteName('d.id') . ' = :id')
                ->bind(':id', $delegacaoId, ParameterType::INTEGER)
        )->loadObject();

        if (!$linha instanceof \stdClass) {
            return null;
        }

        $colaboradores       = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');
        $linha->prospeccao_id = (int) $linha->prospeccao_id;
        $linha->designado     = (int) ($colaboradores instanceof ColaboradoresService
            ? ($colaboradores->colaborador((int) $linha->colaborador_id)['usuarioId'] ?? 0) : 0);

        return $linha;
    }

    /**
     * O tipo no idioma do e-mail; sem o arquivo desse idioma, cai para o pt-BR (AGENTS.md, seção 15).
     */
    private function tipoEm(string $tipo, string $tag): string
    {
        $chave = self::TIPOS[$tipo] ?? self::TIPOS[Delegacao::CONDUCAO];

        foreach ([$tag, 'pt-BR'] as $tentativa) {
            $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tentativa);
            $idioma->load(DelegacaoComponent::OPCAO, JPATH_ADMINISTRATOR . '/components/' . DelegacaoComponent::OPCAO);

            if ($idioma->hasKey($chave)) {
                return $idioma->_($chave);
            }
        }

        return $tipo;
    }

    private function registrar(int $delegacaoId, string $mensagem): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add(
            'com_prometheus_delegacao: e-mail da delegação ' . $delegacaoId . ': ' . $mensagem,
            Log::ERROR,
            'prometheus'
        );
    }
}
