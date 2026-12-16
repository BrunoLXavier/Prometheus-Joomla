<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Model;

use Joomla\CMS\Form\Form;
use Joomla\CMS\User\User;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Campo cuja ação o usuário não tem fica só para leitura e não se grava (filter unset). A área, as áreas de apoio e a
 * natureza dependem de prometheus.enquadrar (RN-26, RN-33); a decisão da Coordenação, de prometheus.decidir_aderencia
 * (RN-60), e fica fixa fora da Triagem (decisão 3C): depois dela, é história. O encerramento que a decisão registra
 * (causa, data e lições, RN-21) segue a decisão.
 */
final class CamposTravados
{
    /** Campo => ação de que depende. */
    private const CAMPOS_COM_ACAO = [
        'area'              => 'prometheus.enquadrar',
        'areas_apoio'       => 'prometheus.enquadrar',
        'natureza'          => 'prometheus.enquadrar',
        'decisao_aderencia' => 'prometheus.decidir_aderencia',
    ];

    /** Os campos do encerramento na seção da Triagem. */
    public const DO_ENCERRAMENTO = ['causa_nao_conversao', 'data_decisao', 'licoes_aprendidas'];

    public static function aplicar(Form $form, User $usuario, string $opcao, bool $triagem): void
    {
        foreach (self::CAMPOS_COM_ACAO as $campo => $acao) {
            $fixo = $campo === 'decisao_aderencia' && !$triagem;

            if ($form->getField($campo) && ($fixo || !$usuario->authorise($acao, $opcao))) {
                self::travar($form, $campo === 'decisao_aderencia' ? [$campo, ...self::DO_ENCERRAMENTO] : [$campo]);
            }
        }
    }

    /**
     * @param   list<string>  $campos
     */
    private static function travar(Form $form, array $campos): void
    {
        foreach ($campos as $campo) {
            if ($form->getField($campo)) {
                $form->setFieldAttribute($campo, 'readonly', 'true');
                $form->setFieldAttribute($campo, 'filter', 'unset');
            }
        }
    }
}
