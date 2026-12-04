<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;

/**
 * Pílula da situação do contato nas listas, na aba da empresa e no quadro "Registro".
 *
 * @var array{situacao: string} $displayData
 */
$chaves = [
    'ativo'       => ['bg-success', 'COM_PROMETHEUS_CONTATOS_SITUACAO_ATIVO'],
    'inativo'     => ['bg-secondary', 'COM_PROMETHEUS_CONTATOS_SITUACAO_INATIVO'],
    'anonimizado' => ['bg-dark', 'COM_PROMETHEUS_CONTATOS_SITUACAO_ANONIMIZADO'],
];
[$cor, $chave] = $chaves[$displayData['situacao']] ?? $chaves['inativo'];
?>
<span class="badge <?php echo $cor; ?>"><?php echo Text::_($chave); ?></span>
