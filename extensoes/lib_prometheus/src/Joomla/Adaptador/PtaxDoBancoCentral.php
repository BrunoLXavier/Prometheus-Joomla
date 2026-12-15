<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\CMS\Http\HttpFactory;
use Prometheus\Biblioteca\Cotacao\CotacaoExterna;
use Prometheus\Biblioteca\Cotacao\CotacaoExternaFalhou;
use Prometheus\Biblioteca\Cotacao\UltimoFechamentoDaPtax;
use Prometheus\Biblioteca\Parametro\UrlHttps;
use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Moeda;
use Prometheus\Biblioteca\Valor\ParDeMoedas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * PTAX de venda do serviço público Olinda do Banco Central (recurso CotacaoMoedaPeriodo): o último boletim de
 * fechamento até a data, em reais (RD-16). A chamada sai do servidor, só para o endereço do parâmetro cotacao.ptax_url
 * e só em https; redirecionamento não se segue, para a consulta não sair para outro endereço.
 */
final class PtaxDoBancoCentral implements CotacaoExterna
{
    /** Fonte gravada na cotação. */
    public const FONTE = 'PTAX';

    /** Segundos de espera pelo serviço: a tela não pode ficar pendurada num serviço lento. */
    public const ESPERA = 5;

    /** Dias antes da data em que se procura o boletim (sábado, domingo e feriado usam o anterior). */
    private const JANELA_EM_DIAS = 10;

    /**
     * @param   string  $urlBase  Endereço do serviço, até o /odata.
     */
    public function __construct(private readonly string $urlBase)
    {
    }

    public function venda(Moeda $moeda, \DateTimeImmutable $data): ?Cotacao
    {
        $itens = $this->consultar($this->endereco($moeda, $data));
        $ultimo = UltimoFechamentoDaPtax::de($itens);

        if ($ultimo === null) {
            return null;
        }

        return new Cotacao(
            new ParDeMoedas($moeda, new Moeda('BRL', 2)),
            $ultimo['valor'],
            new \DateTimeImmutable($ultimo['data']),
            self::FONTE
        );
    }

    /**
     * O serviço pede a data como MM-DD-AAAA entre aspas simples e os apelidos @nome sem codificação.
     */
    private function endereco(Moeda $moeda, \DateTimeImmutable $data): string
    {
        try {
            $base = UrlHttps::doTexto($this->urlBase);
        } catch (\DomainException) {
            throw new CotacaoExternaFalhou(CotacaoExternaFalhou::CONFIGURACAO, 'cotacao.ptax_url precisa ser https');
        }

        $inicio = $data->modify('-' . self::JANELA_EM_DIAS . ' days');

        return $base . '/CotacaoMoedaPeriodo(moeda=@moeda,dataInicial=@dataInicial,'
            . 'dataFinalCotacao=@dataFinalCotacao)?@moeda=\'' . $moeda->codigoIso . '\'&@dataInicial=\''
            . $inicio->format('m-d-Y') . '\'&@dataFinalCotacao=\'' . $data->format('m-d-Y') . '\'&$format=json';
    }

    /**
     * @return  list<mixed>
     *
     * @throws  CotacaoExternaFalhou
     */
    private function consultar(string $endereco): array
    {
        try {
            $resposta = HttpFactory::getHttp(['follow_location' => false, 'timeout' => self::ESPERA])
                ->get($endereco, ['Accept' => 'application/json'], self::ESPERA);
        } catch (\Throwable $erro) {
            $motivo = preg_match('/time[d ]?-?\s?out/i', $erro->getMessage()) === 1
                ? CotacaoExternaFalhou::TEMPO_ESGOTADO : CotacaoExternaFalhou::FORA_DO_AR;

            throw new CotacaoExternaFalhou($motivo, $erro->getMessage(), $erro);
        }

        if ($resposta->getStatusCode() !== 200) {
            throw new CotacaoExternaFalhou(CotacaoExternaFalhou::ERRO_HTTP, 'HTTP ' . $resposta->getStatusCode());
        }

        // A venda entra como texto: passar pelo ponto flutuante do PHP alteraria o decimal que o serviço entregou.
        $corpo = preg_replace('/("cotacaoVenda"\s*:\s*)(-?\d[0-9.eE+\-]*)/', '$1"$2"', (string) $resposta->getBody());
        $json  = json_decode((string) $corpo, true);
        $itens = \is_array($json) ? ($json['value'] ?? null) : null;

        if (!\is_array($itens)) {
            throw new CotacaoExternaFalhou(CotacaoExternaFalhou::RESPOSTA_INVALIDA);
        }

        return array_values($itens);
    }
}
