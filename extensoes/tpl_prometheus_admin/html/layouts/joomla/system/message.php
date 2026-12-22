<?php

// Override de layouts/joomla/system/message.php (Joomla 6.2.2). A área de mensagens está em toda página da
// administração, inclusive na janela (tmpl=component), e é montada antes do cabeçalho: aqui o template liga os scripts
// das peças comuns das telas (ADR 0016) e registra os textos deles. O resto é o original; cada mensagem já fecha no ×
// (o messages.js do núcleo as mostra com dismiss).

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/** Scripts do template (joomla.asset.json) e os textos que eles mostram. */
$pecasDasTelas = [
    'template.prometheus_admin.dica',
    'template.prometheus_admin.barra-de-preenchimento',
    'template.prometheus_admin.lista-de-erros',
    'template.prometheus_admin.blocos',
    'template.prometheus_admin.janela',
    'template.prometheus_admin.filtros',
    'template.prometheus_admin.mensagens',
    'template.prometheus_admin.links',
    'template.prometheus_admin.sessao',
];
$textosDasTelas = [
    'TPL_PROMETHEUS_ADMIN_BARRA_PREENCHIDOS', 'TPL_PROMETHEUS_ADMIN_BARRA_FALTAM', 'TPL_PROMETHEUS_ADMIN_BARRA_PRONTO',
    'TPL_PROMETHEUS_ADMIN_IR', 'TPL_PROMETHEUS_ADMIN_IR_PARA', 'TPL_PROMETHEUS_ADMIN_IR_PRIMEIRO',
    'TPL_PROMETHEUS_ADMIN_ERROS_CAMPOS', 'TPL_PROMETHEUS_ADMIN_BLOCO_EXPANDIR', 'TPL_PROMETHEUS_ADMIN_BLOCO_RETRAIR',
    'TPL_PROMETHEUS_ADMIN_JANELA_MINIMIZAR', 'TPL_PROMETHEUS_ADMIN_JANELA_RESTAURAR',
    'TPL_PROMETHEUS_ADMIN_JANELA_MAXIMIZAR', 'TPL_PROMETHEUS_ADMIN_JANELA_TAMANHO_NORMAL',
    'TPL_PROMETHEUS_ADMIN_JANELA_ABRIR_COMO_PAGINA', 'TPL_PROMETHEUS_ADMIN_JANELA_FECHAR',
    'TPL_PROMETHEUS_ADMIN_FILTROS', 'TPL_PROMETHEUS_ADMIN_FILTROS_ATIVOS', 'TPL_PROMETHEUS_ADMIN_FILTRO_TIRAR',
    'TPL_PROMETHEUS_ADMIN_ABRE_NOVA_ABA', 'TPL_PROMETHEUS_ADMIN_ABRE_JANELA',
    'TPL_PROMETHEUS_ADMIN_SESSAO_SEM_USO', 'TPL_PROMETHEUS_ADMIN_SESSAO_N_MINUTOS',
    'TPL_PROMETHEUS_ADMIN_SESSAO_1_MINUTO', 'TPL_PROMETHEUS_ADMIN_SESSAO_DIA', 'TPL_PROMETHEUS_ADMIN_SESSAO_DIA_1',
    'TPL_PROMETHEUS_ADMIN_SESSAO_DIA_AMANHA', 'TPL_PROMETHEUS_ADMIN_SESSAO_DIA_1_AMANHA',
    'TPL_PROMETHEUS_ADMIN_SESSAO_CONTINUAR', 'TPL_PROMETHEUS_ADMIN_SESSAO_PILULA',
    'TPL_PROMETHEUS_ADMIN_SESSAO_PILULA_USO', 'TPL_PROMETHEUS_ADMIN_SESSAO_PILULA_DIA',
    'TPL_PROMETHEUS_ADMIN_SESSAO_PILULA_DIA_AMANHA', 'TPL_PROMETHEUS_ADMIN_SESSAO_MENU_USO',
    'TPL_PROMETHEUS_ADMIN_SESSAO_MENU_DIA', 'TPL_PROMETHEUS_ADMIN_SESSAO_MENU_DIA_AMANHA',
    'TPL_PROMETHEUS_ADMIN_SESSAO_NAO_RENOVOU',
];

/** @var array{msgList: array<string, list<string>>|null} $displayData */
$msgList   = $displayData['msgList'];
$document  = Factory::getDocument();
$msgOutput = '';
$alert     = [
    CMSApplication::MSG_EMERGENCY => 'danger',
    CMSApplication::MSG_ALERT     => 'danger',
    CMSApplication::MSG_CRITICAL  => 'danger',
    CMSApplication::MSG_ERROR     => 'danger',
    CMSApplication::MSG_WARNING   => 'warning',
    CMSApplication::MSG_NOTICE    => 'info',
    CMSApplication::MSG_INFO      => 'info',
    CMSApplication::MSG_DEBUG     => 'info',
    CMSApplication::MSG_MESSAGE   => 'success'
];

// Load JavaScript message titles
Text::script('ERROR');
Text::script('MESSAGE');
Text::script('NOTICE');
Text::script('WARNING');
Text::script('SUCCESS');

// Load other Javascript message strings
Text::script('JCLOSE');
Text::script('JOK');
Text::script('JOPEN');

foreach ($textosDasTelas as $chave) {
    Text::script($chave);
}

foreach ($pecasDasTelas as $script) {
    $document->getWebAssetManager()->useScript($script);
}

// Alerts progressive enhancement
$document->getWebAssetManager()
    ->useStyle('webcomponent.joomla-alert')
    ->useScript('messages');

if (is_array($msgList) && !empty($msgList)) {
    $messages = [];

    foreach ($msgList as $type => $msgs) {
        // JS loaded messages
        $messages[] = [$alert[$type] ?? $type => $msgs];
        // Noscript fallback
        if (!empty($msgs)) {
            $msgOutput .= '<div class="alert alert-' . ($alert[$type] ?? $type) . '">';
            foreach ($msgs as $msg) :
                $msgOutput .= $msg;
            endforeach;
            $msgOutput .= '</div>';
        }
    }

    if ($msgOutput !== '') {
        $msgOutput = '<noscript>' . $msgOutput . '</noscript>';
    }

    $document->addScriptOptions('joomla.messages', $messages);
}
?>
<div id="system-message-container" aria-live="polite"><?php echo $msgOutput; ?></div>
