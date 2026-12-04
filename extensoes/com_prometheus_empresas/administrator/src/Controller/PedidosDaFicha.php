<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Empresas\Administrator\Aplicacao\AvisoDoCnpj;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;
use Prometheus\Component\Empresas\Administrator\Extension\Cnae;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os pedidos JSON da ficha da empresa (token na URL, quem consulta empresas): o aviso do CNPJ, a busca da empresa
 * (campo de relação dos outros componentes) e a da CNAE, agrupada pela seção, com o segmento.
 */
trait PedidosDaFicha
{
    /** Quantas opções as buscas devolvem. */
    private const LIMITE_DA_BUSCA = 30;

    /**
     * O aviso do CNPJ completo e válido (RF-ORG-001, 005): matriz encontrada ou já cadastrada, com o link.
     */
    public function aviso(): void
    {
        $this->conferirPedidoJson();
        $texto   = $this->input->getString('cnpj', '');
        $aviso   = $this->componente()->casos()->consultarAvisoDoCnpj()->executar($texto);
        $empresa = $aviso->tipo === AvisoDoCnpj::NENHUM ? null : $this->componente()->empresa($aviso->empresaId);
        $cnpj    = Cnpj::talvez($texto);

        $this->responderJson([
            'tipo' => $empresa === null ? AvisoDoCnpj::NENHUM : $aviso->tipo,
            'html' => $empresa === null || $cnpj === null ? '' : $this->htmlDoAviso($aviso->tipo, $empresa, $cnpj),
            'raiz' => $cnpj === null ? null : $this->raizDoAviso($cnpj),
        ]);
    }

    /**
     * Busca das empresas ativas para o campo de relação (RelacaoField): [{value, text}].
     */
    public function buscar(): void
    {
        $this->conferirPedidoJson();
        $achadas = $this->componente()->buscar($this->input->getString('busca', ''), self::LIMITE_DA_BUSCA);

        $this->responderJson(array_map(fn (array $e) => ['value' => $e['id'], 'text' => $e['rotulo']], $achadas));
    }

    /**
     * Busca das subclasses da CNAE pelo código, com ou sem máscara, ou por parte da descrição, agrupada pela seção
     * (o segmento), no formato dos grupos do Choices.js: [{value, label, choices: [{value, label}]}].
     */
    public function cnae(): void
    {
        $this->conferirPedidoJson();
        $busca   = Cnae::paraBusca($this->input->getString('busca', ''));
        $achadas = $this->configuracao()->buscarValores(Cnae::DOMINIO, $busca, self::LIMITE_DA_BUSCA);
        $grupos  = [];

        foreach ($achadas as $codigo => $descricao) {
            $secao            = (string) $this->componente()->segmento((string) $codigo);
            $grupos[$secao] ??= ['value' => 'secao-' . $secao, 'label' => $this->rotuloDaSecao($secao)];
            $grupos[$secao]['choices'][] = [
                'value' => (string) $codigo,
                'label' => Cnae::mascarar((string) $codigo) . ' ' . $descricao,
            ];
        }

        ksort($grupos);
        $this->responderJson(array_values($grupos));
    }

    /**
     * O segmento da CNAE escolhida (RF-ORG-007), para a ficha mostrar antes de gravar.
     */
    public function segmento(): void
    {
        $this->conferirPedidoJson();
        $codigo = $this->componente()->segmento($this->input->getCmd('cnae', '') ?: null);

        $texto  = $codigo === null ? '' : $this->configuracao()->rotulo(Cnae::SEGMENTO, $codigo);

        $this->responderJson(['texto' => $texto]);
    }

    /**
     * @param   array{id: int, razaoSocial: string, sigla: string}  $empresa  A matriz da raiz ou a empresa do CNPJ.
     */
    private function htmlDoAviso(string $tipo, array $empresa, Cnpj $cnpj): string
    {
        $link = '<a href="' . $this->escapar($this->linkDaFicha($empresa['id'])) . '">'
            . $this->escapar($empresa['razaoSocial']) . '</a>';

        if ($tipo !== AvisoDoCnpj::MATRIZ_ENCONTRADA) {
            return Text::sprintf('COM_PROMETHEUS_EMPRESAS_AVISO_JA_CADASTRADA', $link);
        }

        // "Copiar os dados da matriz": abre a empresa nova de novo, com este CNPJ e os dados da matriz (add&matriz=).
        $copiar = Route::_(
            'index.php?option=' . $this->option . '&task=empresa.add&matriz=' . $empresa['id']
                . '&cnpj=' . $cnpj->numero,
            false
        );
        $aviso  = Text::sprintf(
            'COM_PROMETHEUS_EMPRESAS_AVISO_MATRIZ_ENCONTRADA',
            $link,
            $this->escapar($empresa['sigla'])
        );

        return $aviso . ' <a href="' . $this->escapar($copiar) . '">'
            . Text::_('COM_PROMETHEUS_EMPRESAS_COPIAR_DADOS_DA_MATRIZ') . '</a>';
    }

    /**
     * @return  array{raiz: string, sigla: string, matriz: string, unidades: string}  Os textos do quadro.
     */
    private function raizDoAviso(Cnpj $cnpj): array
    {
        $resumo = $this->componente()->resumoDaRaiz($cnpj->raiz());

        return [
            'raiz'     => Cnpj::mascararRaiz($cnpj->raiz()),
            'sigla'    => $resumo['sigla'] === null
                ? Text::_('COM_PROMETHEUS_EMPRESAS_SIGLA_AO_SALVAR')
                : Text::sprintf('COM_PROMETHEUS_EMPRESAS_SIGLA_HERDADA', $resumo['sigla']),
            'matriz'   => $resumo['matriz'] ?? Text::_('COM_PROMETHEUS_EMPRESAS_SEM_VALOR'),
            'unidades' => (string) $resumo['unidades'],
        ];
    }

    private function rotuloDaSecao(string $secao): string
    {
        return $secao === ''
            ? Text::_('COM_PROMETHEUS_EMPRESAS_SEM_VALOR')
            : strtoupper($secao) . ' · ' . $this->configuracao()->rotulo(Cnae::SEGMENTO, $secao);
    }

    private function configuracao(): ConfiguracaoService
    {
        /** @var ConfiguracaoService */
        return $this->app->bootComponent('com_prometheus_configuracao');
    }
}
