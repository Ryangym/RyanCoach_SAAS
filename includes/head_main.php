<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="assets/img/icones/favicon2.png">

<?php
// --- PROTEÇÃO CSRF (segurança dos formulários) ---
require_once __DIR__ . '/../helpers/csrf.php';
// --- NOME DA MARCA no ambiente atual (Ryan Coach / AtletaMacro) ---
require_once __DIR__ . '/../helpers/flags.php';
$__nome_app = nome_app();
$__nome_app_curto = nome_app_curto();
?>
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
<script>
    // Token CSRF disponível para todos os scripts da página
    window.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
</script>
<script src="assets/js/jquery_shim.js"></script>

<title><?= htmlspecialchars($__nome_app, ENT_QUOTES, 'UTF-8') ?> App | O Melhor Software de Gerenciamento de Treinos por Ryan Borges</title>

<meta name="description" content="Organize e potencialize seus resultados com o <?= htmlspecialchars($__nome_app, ENT_QUOTES, 'UTF-8') ?> App. O sistema definitivo criado por Ryan Borges para gestão de treinos, histórico, evolução.">

<!-- AJAX CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">


<!-- _____________________________FONTES____________________________________ -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Ms+Madi&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Copse&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Story+Script&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cherry+Cream+Soda&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Ms+Madi&family=Orbitron:wght@700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<!-- _____________________________ FIM FONTES____________________________________ -->

<!-- _____________________________ APP ____________________________________ -->
<?php
// Manifest de acordo com a marca do ambiente.
// O manifest novo mantém id/start_url/scope/ícones IDÊNTICOS ao antigo —
// só muda o nome que aparece embaixo do ícone na tela inicial.
$__manifest = usar_nome_novo() ? 'manifest-atletamacro.json' : 'manifest.json';
?>
<link rel="manifest" href="<?= htmlspecialchars($__manifest, ENT_QUOTES, 'UTF-8') ?>">
<meta name="theme-color" content="#FFBA42">

<meta name="mobile-web-app-capable" content="yes">

<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($__nome_app_curto, ENT_QUOTES, 'UTF-8') ?>">
<link rel="apple-touch-icon" href="assets/img/icones/apple-touch-icon.png">

<style>
    /* Oculta banners e botões de download do App quando o usuário já está dentro do App/PWA */
    html.is-ryan-app .hide-in-app {
        display: none !important;
    }
</style>

<script>
    (function () {
        const isApk = /RyanCoachApp/i.test(navigator.userAgent || '');
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        window.isRyanCoachApp = isApk || isStandalone;
        if (window.isRyanCoachApp) {
            document.documentElement.classList.add('is-ryan-app');
        }
    })();

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('service-worker.js')
                .then(reg => console.log('App pronto! Service Worker registrado.', reg))
                .catch(err => console.log('Erro ao registrar App:', err));
        });
    }
</script>
<!-- _____________________________ FIM APP ____________________________________ -->