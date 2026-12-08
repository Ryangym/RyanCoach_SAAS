<?php
require_once __DIR__ . '/includes/session.php';

$apk_path = __DIR__ . '/downloads/ryan-coach.apk';
$apk_disponivel = file_exists($apk_path) && is_readable($apk_path);
$apk_tamanho = '';
$apk_atualizado = '';

if ($apk_disponivel) {
    $bytes = filesize($apk_path);
    $apk_tamanho = $bytes >= 1048576
        ? number_format($bytes / 1048576, 1, ',', '.') . ' MB'
        : number_format($bytes / 1024, 0, ',', '.') . ' KB';
    $apk_atualizado = date('d/m/Y', filemtime($apk_path));
}

$status_msg = $_GET['status'] ?? '';

// --- NOME DA MARCA neste ambiente (Ryan Coach / AtletaMacro) ---
require_once __DIR__ . '/helpers/flags.php';
$nome_app   = nome_app();
$nome_app_h = htmlspecialchars($nome_app, ENT_QUOTES, 'UTF-8');
$url_instalacao = url_instalacao();

// Nome do arquivo .apk no download.
// Fica separado do nome da marca: enquanto o APK instalado for o Ryan Coach,
// o botão tem de dizer "RyanCoach.apk", mesmo que a marca do site seja outra.
$nome_arquivo_apk = (string) (app_config()['apk']['nome_download'] ?? 'RyanCoach.apk');
$nome_arquivo_apk = htmlspecialchars($nome_arquivo_apk, ENT_QUOTES, 'UTF-8');
$url_instalacao_h = htmlspecialchars($url_instalacao, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <?php require_once __DIR__ . '/includes/head_main.php'; ?>
    <title>Baixar App Android | <?= $nome_app_h ?></title>
    <meta name="description" content="Baixe o aplicativo oficial do <?= $nome_app_h ?> para Android (.APK). Mesmo login, treinos, dietas e gráficos sincronizados em tempo real.">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/menu.css">
    <style>
        .app-page {
            min-height: 100vh;
            padding: 30px 20px 90px;
            background:
                radial-gradient(circle at 50% 0%, rgba(206, 17, 17, 0.22) 0%, transparent 55%),
                radial-gradient(circle at 80% 40%, rgba(212, 175, 55, 0.12) 0%, transparent 50%),
                #050505;
        }
        .app-hero-card {
            max-width: 820px;
            margin: 30px auto 0;
            background: rgba(15, 15, 15, 0.92);
            border: 1px solid rgba(212, 175, 55, 0.28);
            border-radius: 24px;
            padding: 48px 30px;
            text-align: center;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.65);
        }
        .app-icon-preview {
            width: 104px;
            height: 104px;
            border-radius: 24px;
            margin: 0 auto 22px;
            display: block;
            border: 2px solid rgba(212, 175, 55, 0.45);
            box-shadow: 0 12px 35px rgba(212, 175, 55, 0.2);
        }
        .app-badge-android {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #9be870;
            background: rgba(61, 220, 132, 0.12);
            border: 1px solid rgba(61, 220, 132, 0.35);
            margin-bottom: 18px;
        }
        .app-hero-card h1 {
            font-size: 2.2rem;
            font-weight: 800;
            text-transform: uppercase;
            line-height: 1.25;
            margin-bottom: 14px;
        }
        .app-hero-card .lead {
            color: #c2c2c2;
            font-size: 1.02rem;
            line-height: 1.6;
            max-width: 600px;
            margin: 0 auto 28px;
        }
        .app-meta-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-bottom: 28px;
        }
        .app-meta-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 999px;
            padding: 8px 14px;
            font-size: 0.85rem;
            color: #d8d8d8;
        }
        .app-meta-pill i { color: var(--gold); }
        .app-download-actions {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            margin-bottom: 14px;
        }
        .btn-apk-download {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            background: linear-gradient(135deg, var(--gold) 0%, #b5952f 100%);
            color: #050505;
            font-weight: 800;
            font-size: 1rem;
            text-transform: uppercase;
            text-decoration: none;
            padding: 18px 36px;
            border-radius: 50px;
            width: 100%;
            max-width: 380px;
            box-shadow: 0 12px 30px rgba(212, 175, 55, 0.25);
            transition: transform 0.2s, box-shadow 0.25s;
            border: none;
            cursor: pointer;
        }
        .btn-apk-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 38px rgba(212, 175, 55, 0.42);
        }
        .btn-apk-download i { font-size: 1.25rem; }
        .btn-pwa-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background: transparent;
            color: #fff;
            font-weight: 600;
            font-size: 0.92rem;
            padding: 13px 26px;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            text-decoration: none;
            cursor: pointer;
            transition: 0.25s;
            width: 100%;
            max-width: 380px;
        }
        .btn-pwa-secondary:hover {
            border-color: var(--gold);
            color: var(--gold);
        }
        .apk-alert-box {
            margin: 0 auto 24px;
            max-width: 560px;
            background: rgba(212, 175, 55, 0.1);
            border: 1px solid rgba(212, 175, 55, 0.35);
            color: #f4df9b;
            padding: 16px 20px;
            border-radius: 14px;
            font-size: 0.92rem;
            line-height: 1.55;
        }
        .app-steps-grid {
            max-width: 960px;
            margin: 44px auto 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .app-step-card {
            background: rgba(15, 15, 15, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 28px 22px;
            text-align: left;
        }
        .step-num {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(212, 175, 55, 0.15);
            border: 1px solid rgba(212, 175, 55, 0.4);
            color: var(--gold);
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }
        .app-step-card h3 {
            font-size: 1.05rem;
            margin-bottom: 8px;
            color: #fff;
        }
        .app-step-card p {
            font-size: 0.9rem;
            color: #a8a8a8;
            line-height: 1.55;
        }
        .ios-box {
            max-width: 960px;
            margin: 26px auto 0;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .ios-box-text h3 {
            font-size: 1.02rem;
            margin-bottom: 6px;
            color: #fff;
        }
        .ios-box-text p {
            font-size: 0.9rem;
            color: #a8a8a8;
            line-height: 1.5;
        }
        .already-in-app-banner {
            display: none;
            max-width: 560px;
            margin: 0 auto 24px;
            background: rgba(61, 220, 132, 0.12);
            border: 1px solid rgba(61, 220, 132, 0.35);
            color: #a9f5c8;
            padding: 14px 18px;
            border-radius: 14px;
            font-size: 0.92rem;
        }
        html.is-ryan-app .already-in-app-banner {
            display: block;
        }
        @media (max-width: 600px) {
            .app-hero-card { padding: 34px 20px; }
            .app-hero-card h1 { font-size: 1.7rem; }
        }
    </style>
</head>
<body class="saas-body">

    <nav class="saas-nav">
        <a href="index.php">
            <div class="logo-container">
                <img src="assets/img/icones/icon-nav.png" alt="Logo <?= $nome_app_h ?>">
                <h1 class="title"><?= $nome_app_h ?></h1>
            </div>
        </a>
        <a href="login.php" class="btn-login-nav">ENTRAR</a>
    </nav>

    <main class="app-page">
        <div class="app-hero-card">
            <img src="assets/img/icones/icon-192.png" alt="Ícone do App <?= $nome_app_h ?>" class="app-icon-preview">

            <div class="app-badge-android">
                <i class="fa-brands fa-android"></i>
                Aplicativo Oficial Android
            </div>

            <h1>Baixe o <span class="text-gold"><?= $nome_app_h ?></span> no seu Celular</h1>
            <p class="lead">
                Acesse seus treinos, cargas, dietas, avaliações e gráficos em tela cheia direto do aplicativo —
                totalmente sincronizado com a sua conta do site em tempo real.
            </p>

            <div class="already-in-app-banner">
                <i class="fa-solid fa-circle-check"></i> Você já está usando o aplicativo <?= $nome_app_h ?>!
            </div>

            <div class="app-meta-row">
                <span class="app-meta-pill"><i class="fa-solid fa-arrows-rotate"></i> Mesmo login e dados do site</span>
                <span class="app-meta-pill"><i class="fa-solid fa-mobile-screen"></i> Tela cheia sem barra do navegador</span>
                <?php if ($apk_disponivel): ?>
                    <span class="app-meta-pill"><i class="fa-solid fa-file-arrow-down"></i> <?php echo htmlspecialchars($apk_tamanho); ?></span>
                    <span class="app-meta-pill"><i class="fa-regular fa-calendar"></i> Atualizado em <?php echo htmlspecialchars($apk_atualizado); ?></span>
                <?php endif; ?>
            </div>

            <?php if (!$apk_disponivel || $status_msg === 'aguardando_apk'): ?>
                <div class="apk-alert-box">
                    <strong><i class="fa-solid fa-circle-info"></i> Arquivo APK sendo preparado</strong><br>
                    Enquanto o instalador <code>.apk</code> é publicado, você já pode instalar o <?= $nome_app_h ?> na tela inicial pelo botão abaixo — com o mesmo ícone e tela cheia!
                </div>
            <?php endif; ?>

            <div class="app-download-actions">
                <?php if ($apk_disponivel): ?>
                    <a href="baixar_apk.php" class="btn-apk-download">
                        <i class="fa-brands fa-android"></i>
                        <span>Baixar <?= $nome_arquivo_apk ?></span>
                    </a>
                <?php endif; ?>

                <button type="button" id="btnInstallPwa" class="btn-pwa-secondary" style="display:none;">
                    <i class="fa-solid fa-download"></i>
                    <span>Instalar direto pelo navegador</span>
                </button>

                <a href="login.php" class="btn-pwa-secondary">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Acessar minha conta agora</span>
                </a>
            </div>
        </div>

        <section class="app-steps-grid" aria-label="Como instalar o APK no Android">
            <div class="app-step-card">
                <div class="step-num">1</div>
                <h3>Baixe o arquivo APK</h3>
                <p>Toque no botão <strong>Baixar <?= $nome_arquivo_apk ?></strong> acima e aguarde o download concluir na barra de notificações do seu Android.</p>
            </div>
            <div class="app-step-card">
                <div class="step-num">2</div>
                <h3>Permita a instalação</h3>
                <p>Abra o arquivo baixado. Se o Android exibir o aviso de <em>"Fontes desconhecidas"</em> ou <em>"Instalar apps desconhecidos"</em>, basta autorizar para o seu navegador e tocar em <strong>Instalar</strong>.</p>
            </div>
            <div class="app-step-card">
                <div class="step-num">3</div>
                <h3>Entre com sua conta</h3>
                <p>Abra o ícone <strong><?= $nome_app_h ?></strong> na sua tela inicial e faça login com o mesmo e-mail e senha do site. Você permanecerá conectado automaticamente.</p>
            </div>
        </section>

        <section class="ios-box" aria-label="Instalação no iPhone">
            <div class="ios-box-text">
                <h3><i class="fa-brands fa-apple" style="color: var(--gold); margin-right: 6px;"></i> Usa iPhone (iOS)?</h3>
                <p>Abra <strong><?= $url_instalacao_h ?></strong> no Safari, toque no botão <strong>Compartilhar</strong> (<i class="fa-solid fa-arrow-up-from-bracket"></i>) e escolha <strong>"Adicionar à Tela de Início"</strong> para usar o <?= $nome_app_h ?> como aplicativo.</p>
            </div>
        </section>
    </main>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>

    <script>
        let deferredPrompt = null;
        const btnInstallPwa = document.getElementById('btnInstallPwa');

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            if (btnInstallPwa) {
                btnInstallPwa.style.display = 'inline-flex';
            }
        });

        if (btnInstallPwa) {
            btnInstallPwa.addEventListener('click', async () => {
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                await deferredPrompt.userChoice;
                deferredPrompt = null;
                btnInstallPwa.style.display = 'none';
            });
        }
    </script>
</body>
</html>
