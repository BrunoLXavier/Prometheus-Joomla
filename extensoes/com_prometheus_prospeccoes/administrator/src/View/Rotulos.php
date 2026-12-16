<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\UserFactoryInterface;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ChavesDosTextos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os nomes que as telas da prospecção mostram, pelos serviços dos cadastros e pelos domínios (no idioma de quem vê),
 * lidos uma vez por página.
 */
final class Rotulos
{
    /** @var array<int, string> */
    private static array $colaboradores = [];

    /** @var array<int, array<string, mixed>|null> */
    private static array $empresas = [];

    public static function colaborador(int $id): string
    {
        if ($id <= 0) {
            return '';
        }

        if (!isset(self::$colaboradores[$id])) {
            $servico                   = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');
            self::$colaboradores[$id]  = $servico instanceof ColaboradoresService
                ? (string) ($servico->colaborador($id)['nome'] ?? '') : '';
        }

        return self::$colaboradores[$id];
    }

    /**
     * @return  string  O nome da conta; "Sistema" só para o usuário 0 (o que o próprio sistema faz); a conta que não
     *                  existe mais, pelo número, como o Histórico da Auditoria.
     */
    public static function usuario(int $id): string
    {
        if ($id === 0) {
            return Text::_('COM_PROMETHEUS_PROSPECCOES_SISTEMA');
        }

        $nome = (string) Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($id)->name;

        return $nome === '' ? Text::sprintf('COM_PROMETHEUS_PROSPECCOES_USUARIO_N', $id) : $nome;
    }

    /**
     * @return  array<string, mixed>|null  A empresa como o serviço das Empresas a devolve.
     */
    public static function empresa(int $id): ?array
    {
        if (!\array_key_exists($id, self::$empresas)) {
            $servico               = Factory::getApplication()->bootComponent('com_prometheus_empresas');
            self::$empresas[$id]   = $servico instanceof EmpresasService && $id > 0 ? $servico->empresa($id) : null;
        }

        return self::$empresas[$id];
    }

    public static function nomeDaEmpresa(int $id): string
    {
        return (string) (self::empresa($id)['razaoSocial'] ?? '');
    }

    /**
     * @return  string  O rótulo do valor do domínio; vazio sem valor.
     */
    public static function valor(string $dominio, string $codigo): string
    {
        $fonte = Fontes::dosCampos();

        return $codigo === '' ? '' : ($fonte === null ? $codigo : $fonte->rotulo($dominio, $codigo));
    }

    /**
     * @param   array<array-key, mixed>|string  $lista  Códigos separados por vírgula, ou lista.
     *
     * @return  list<string>
     */
    public static function valores(string $dominio, array|string $lista): array
    {
        $codigos = \is_array($lista) ? $lista : explode(',', $lista);

        return array_values(array_filter(array_map(
            fn ($codigo) => self::valor($dominio, trim((string) $codigo)),
            $codigos
        )));
    }

    public static function status(string $status): string
    {
        return $status === '' ? '' : Text::_(ChavesDosTextos::STATUS[$status] ?? $status);
    }

    public static function etapa(string $etapa): string
    {
        return self::valor('etapa_prospeccao', $etapa);
    }
}
