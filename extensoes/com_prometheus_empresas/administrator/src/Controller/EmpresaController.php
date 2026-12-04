<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Empresas\Administrator\Aplicacao\AvisoDoCnpj;
use Prometheus\Component\Empresas\Administrator\Aplicacao\PedidoDeSigla;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;
use Prometheus\Component\Empresas\Administrator\Extension\Cnae;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da empresa (RF-ORG-001, 002, 005 a 007). A empresa nova tem o CNPJ conferido e normalizado antes de gravar,
 * e grava com a sigla da raiz numa transação só; "Nova unidade desta matriz" (add&matriz=) só de matriz ativa. Os
 * pedidos JSON da ficha: o aviso do CNPJ, a busca da empresa (campo de relação dos outros componentes) e a da CNAE,
 * com o segmento.
 */
class EmpresaController extends FichaDoCadastro
{
    protected const string LISTA = 'empresas';

    /** Quantas opções as buscas devolvem. */
    private const LIMITE_DA_BUSCA = 30;

    /** Os campos da matriz que a unidade nova recebe (RF-ORG-002); faltam os 6 dígitos do CNPJ e a UF. */
    private const DA_MATRIZ = ['razao_social', 'tipo', 'porte', 'fonte_porte', 'cnae'];

    /**
     * @return  bool
     */
    public function add()
    {
        $matrizId = (int) $this->input->getInt('matriz');

        try {
            $conferir = $this->componente()->casos()->conferirMatrizDaUnidade();
            $matriz   = $matrizId > 0 ? $conferir->executar($matrizId) : null;
        } catch (EmpresaRecusada $e) {
            $this->setMessage($this->mensagem($e), 'error');
            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));

            return false;
        }

        if (!parent::add()) {
            return false;
        }

        if ($matriz !== null) {
            $tabela = $this->getModel()->getTable();
            $tabela->load($matrizId);
            $dados = ['cnpj' => Cnpj::mascararRaiz($matriz['raiz']) . '/'];

            foreach (self::DA_MATRIZ as $campo) {
                $dados[$campo] = $tabela->$campo;
            }

            $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', $dados);
        }

        return true;
    }

    /**
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function save($key = null, $urlVar = null)
    {
        $this->checkToken();

        if ((int) $this->input->getInt('id') > 0) {
            return parent::save($key, $urlVar);
        }

        $dados = (array) $this->input->post->get('jform', [], 'array');

        try {
            $cnpj = $this->componente()->casos()->conferirCnpjNovo()->executar((string) ($dados['cnpj'] ?? ''));
        } catch (EmpresaRecusada $e) {
            return $this->recusar($this->mensagem($e), $dados, 0);
        }

        $this->input->post->set('jform', ['cnpj' => $cnpj->digitos, 'raiz' => $cnpj->raiz(), 'ordem' => $cnpj->ordem()]
            + $dados);
        $gravou = false;

        try {
            $this->componente()->casos()->transacao()->executar(
                function () use (&$gravou, $key, $urlVar): void {
                    $gravou = parent::save($key, $urlVar);
                }
            );
        } catch (EmpresaRecusada $e) {
            return $this->recusar($this->mensagem($e), $dados, 0);
        }

        return $gravou;
    }

    /**
     * A sigla da raiz nasce com a primeira empresa dela, na transação da gravação (RF-ORG-006).
     *
     * @param   BaseDatabaseModel     $model      Modelo da ficha.
     * @param   array<string, mixed>  $validData  Dados validados.
     *
     * @return  void
     */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        if ((int) ($validData['id'] ?? 0) > 0) {
            return;
        }

        $this->componente()->casos()->gerarSiglaDaRaiz((int) $this->app->getIdentity()->id)->executar(new PedidoDeSigla(
            (string) $validData['raiz'],
            (string) $validData['razao_social'],
            (int) $model->getState($model->getName() . '.id'),
            (int) $this->app->getIdentity()->id
        ));
    }

    /**
     * "Nova unidade desta matriz": devolve a ficha da matriz e abre a empresa nova com os dados dela.
     */
    public function novaUnidade(): bool
    {
        return $this->sairPara('index.php?option=' . $this->option . '&task=empresa.add&matriz=');
    }

    /**
     * "Novo contrato anterior": devolve a ficha e abre o contrato novo desta empresa.
     */
    public function novoContrato(): bool
    {
        return $this->sairPara('index.php?option=' . $this->option . '&task=contrato.add&empresa_id=');
    }

    /**
     * O aviso do CNPJ completo e válido (RF-ORG-001, 005): matriz encontrada ou já cadastrada, com o link.
     */
    public function aviso(): void
    {
        $this->conferirPedidoJson();
        $aviso   = $this->componente()->casos()->consultarAvisoDoCnpj()->executar($this->input->getString('cnpj', ''));
        $empresa = $aviso->tipo === AvisoDoCnpj::NENHUM ? null : $this->componente()->empresa($aviso->empresaId);

        if ($empresa === null) {
            $this->responderJson(['tipo' => AvisoDoCnpj::NENHUM, 'html' => '']);

            return;
        }

        $link  = '<a href="' . $this->escapar($this->linkDaFicha($empresa['id'])) . '">'
            . $this->escapar($empresa['razaoSocial']) . '</a>';
        $html  = $aviso->tipo === AvisoDoCnpj::MATRIZ_ENCONTRADA
            ? Text::sprintf('COM_PROMETHEUS_EMPRESAS_AVISO_MATRIZ_ENCONTRADA', $link, $this->escapar($empresa['sigla']))
            : Text::sprintf('COM_PROMETHEUS_EMPRESAS_AVISO_JA_CADASTRADA', $link);

        $this->responderJson(['tipo' => $aviso->tipo, 'html' => $html]);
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
     * Busca das subclasses da CNAE pelo código, com ou sem máscara, ou por parte da descrição: [{value, text}].
     */
    public function cnae(): void
    {
        $this->conferirPedidoJson();
        $achadas = $this->configuracao()->buscarValores(
            Cnae::DOMINIO,
            $this->input->getString('busca', ''),
            self::LIMITE_DA_BUSCA
        );
        $opcoes  = [];

        foreach ($achadas as $codigo => $descricao) {
            $opcoes[] = ['value' => (string) $codigo, 'text' => Cnae::mascarar((string) $codigo) . ' ' . $descricao];
        }

        $this->responderJson($opcoes);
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

    private function mensagem(EmpresaRecusada $e): string
    {
        if ($e->codigo === EmpresaRecusada::CNPJ_REPETIDO) {
            $link = '<a href="' . $this->escapar($this->linkDaFicha($e->empresaId)) . '">'
                . Text::_('COM_PROMETHEUS_EMPRESAS_ABRIR_EMPRESA') . '</a>';

            return Text::sprintf('COM_PROMETHEUS_EMPRESAS_ERRO_CNPJ_REPETIDO', $link);
        }

        return Text::_(match ($e->codigo) {
            EmpresaRecusada::CNPJ_INVALIDO  => 'COM_PROMETHEUS_EMPRESAS_ERRO_CNPJ_INVALIDO',
            EmpresaRecusada::MATRIZ_INATIVA => 'COM_PROMETHEUS_EMPRESAS_ERRO_MATRIZ_INATIVA',
            EmpresaRecusada::NAO_E_MATRIZ   => 'COM_PROMETHEUS_EMPRESAS_ERRO_NAO_E_MATRIZ',
            default                         => 'COM_PROMETHEUS_EMPRESAS_ERRO_SEM_SIGLA',
        });
    }

    private function sairPara(string $destino): bool
    {
        $this->checkToken();

        $id = (int) $this->input->getInt('id');
        $this->attemptCheckin($this->getModel(), $id, 'id');
        $this->releaseEditId($this->option . '.edit.' . $this->context, $id);
        $this->setRedirect(Route::_($destino . $id, false));

        return true;
    }

    private function linkDaFicha(int $id): string
    {
        return Route::_('index.php?option=' . $this->option . '&task=empresa.edit&id=' . $id, false);
    }

    private function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }

    private function componente(): EmpresasComponent
    {
        /** @var EmpresasComponent */
        return $this->app->bootComponent($this->option);
    }

    private function configuracao(): ConfiguracaoService
    {
        /** @var ConfiguracaoService */
        return $this->app->bootComponent('com_prometheus_configuracao');
    }
}
