<?php
// index.php - Landing page da plataforma
require_once __DIR__ . '/helpers/flags.php';
require_once __DIR__ . '/includes/head_main.php';

// --- QUEM ESTÁ VISITANDO (só um aviso visual, nada muda no funcionamento) ---
$ambiente_site = ambiente_atual();          // 'local' | 'teste' | 'producao'
$mostrar_aviso_ambiente = eh_ambiente_de_desenvolvimento();
?>
<head>
    <!-- SEO e Meta Tags Otimizadas para o Google -->
    <title>Ryan Coach App | Sistema de Gerenciamento de Treinos por Ryan Borges</title>
    <meta name="description" content="O sistema definitivo de gerenciamento de treinos criado por Ryan Borges. Periodização, controle de carga e análise de dados para quem busca alta performance.">
    <meta name="keywords" content="Ryan Borges, Ryan Coach, aplicativo de treino, gestão de treino, SaaS fitness, controle de carga, periodização de treino, consultoria esportiva">
    <meta name="author" content="Ryan Borges">
    <meta name="robots" content="index, follow">

    <!-- Open Graph (Para ficar perfeito no WhatsApp, Instagram e Links) -->
    <meta property="og:title" content="Ryan Coach App | A Evolução é Método">
    <meta property="og:description" content="O sistema definitivo de gerenciamento de treinos criado por Ryan Borges. Abandone as planilhas e tenha controle total da sua evolução.">
    <meta property="og:image" content="https://ryanborges.com/assets/img/ryan_coach.webp">
    <meta property="og:url" content="https://ryanborges.com/">
    <meta property="og:type" content="website">

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/menu.css">

<?php if (feature_ligada('layout_v2')): ?>
<style>
/* =====================================================================
   LAYOUT V2 — topo da landing page
   Só é carregado quando a flag 'layout_v2' está ligada.
   Desligar a flag = volta exatamente ao visual anterior.
   ===================================================================== */

/* --- Faixa de ambiente (aparece só em local/teste) --- */
.faixa-ambiente{
    position:fixed; top:0; left:0; right:0; z-index:99999;
    background:linear-gradient(90deg,#ff9f1a,#ce1111);
    color:#fff; font-size:.78rem; font-weight:700; letter-spacing:.06em;
    text-align:center; padding:7px 12px;
    display:flex; align-items:center; justify-content:center; gap:8px;
}
.faixa-ambiente .faixa-host{
    background:rgba(0,0,0,.28); border-radius:20px; padding:2px 10px;
    font-weight:500; letter-spacing:0; text-transform:none;
}
@media(max-width:520px){ .faixa-ambiente{font-size:.68rem; padding:6px 8px;} }
body:has(.faixa-ambiente) .saas-nav{ margin-top:32px; }

/* --- HERO V2 --- */
.hero-v2{
    position:relative;
    padding:150px 0 110px;
    overflow:hidden;
}
.hero-v2::before{
    content:'';
    position:absolute; inset:0;
    background:
        radial-gradient(ellipse 70% 55% at 50% -10%, rgba(255,186,66,.16), transparent 62%),
        radial-gradient(ellipse 45% 40% at 88% 25%, rgba(206,17,17,.10), transparent 65%);
    pointer-events:none;
}
.hero-v2 .hero-grid{
    position:relative;
    display:grid;
    grid-template-columns:1.08fr .92fr;
    gap:64px;
    align-items:center;
    max-width:1180px;
    margin:0 auto;
    padding:0 24px;
}

/* Selo */
.hero-v2 .selo{
    display:inline-flex; align-items:center; gap:8px;
    border:1px solid rgba(255,186,66,.32);
    background:rgba(255,186,66,.07);
    color:#FFBA42;
    font-size:.72rem; font-weight:700; letter-spacing:.14em; text-transform:uppercase;
    padding:7px 15px; border-radius:999px; margin-bottom:26px;
}
.hero-v2 .selo i{ font-size:.7rem; }

/* Título */
.hero-v2 h1{
    font-size:clamp(2.3rem,5vw,3.65rem);
    line-height:1.06;
    letter-spacing:-.022em;
    margin:0 0 22px;
    color:#fff;
}
.hero-v2 h1 .linha-2{
    display:block;
    background:linear-gradient(96deg,#FFBA42,#ffd98a 45%,#d4af37);
    -webkit-background-clip:text; background-clip:text;
    -webkit-text-fill-color:transparent;
}
.hero-v2 .subtitulo{
    font-size:1.06rem; line-height:1.68; color:#a8a8a8;
    max-width:510px; margin:0 0 34px;
}

/* Números */
.hero-v2 .numeros{
    display:flex; gap:34px; margin:0 0 36px; flex-wrap:wrap;
}
.hero-v2 .numeros .num strong{
    display:block; font-size:1.6rem; color:#FFBA42; line-height:1.1; font-weight:800;
}
.hero-v2 .numeros .num span{
    font-size:.72rem; color:#777; letter-spacing:.1em; text-transform:uppercase;
}

/* Botões */
.hero-v2 .acoes{ display:flex; gap:14px; flex-wrap:wrap; align-items:center; }
.hero-v2 .btn-v2-principal{
    display:inline-flex; align-items:center; gap:10px;
    background:linear-gradient(135deg,#FFBA42,#e8a52f);
    color:#141414; font-weight:800; font-size:.95rem; letter-spacing:.02em;
    padding:16px 32px; border-radius:12px; text-decoration:none;
    box-shadow:0 12px 34px rgba(255,186,66,.26);
    transition:transform .19s ease, box-shadow .19s ease;
}
.hero-v2 .btn-v2-principal:hover{
    transform:translateY(-2px);
    box-shadow:0 18px 42px rgba(255,186,66,.36);
}
.hero-v2 .btn-v2-secundario{
    display:inline-flex; align-items:center; gap:9px;
    border:1px solid rgba(255,255,255,.16);
    color:#dcdcdc; font-weight:600; font-size:.92rem;
    padding:15px 26px; border-radius:12px; text-decoration:none;
    transition:.19s ease;
}
.hero-v2 .btn-v2-secundario:hover{
    border-color:rgba(255,186,66,.5); color:#FFBA42;
    background:rgba(255,186,66,.05);
}

/* --- Cartão de destaque visual --- */
.hero-v2 .cartao-visual{
    position:relative;
    border-radius:22px;
    border:1px solid rgba(255,255,255,.09);
    background:linear-gradient(160deg,rgba(32,32,32,.94),rgba(14,14,14,.97));
    padding:26px;
    box-shadow:0 34px 80px rgba(0,0,0,.62);
}
.hero-v2 .cartao-visual::after{
    content:'';
    position:absolute; inset:-1px; border-radius:22px; pointer-events:none;
    background:linear-gradient(135deg,rgba(255,186,66,.30),transparent 42%,transparent 62%,rgba(206,17,17,.22));
    -webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);
    -webkit-mask-composite:xor; mask-composite:exclude;
    padding:1px;
}
.hero-v2 .cv-topo{
    display:flex; justify-content:space-between; align-items:center;
    padding-bottom:16px; margin-bottom:18px;
    border-bottom:1px solid rgba(255,255,255,.07);
}
.hero-v2 .cv-topo .cv-titulo{
    font-size:.68rem; letter-spacing:.16em; text-transform:uppercase; color:#6f6f6f;
}
.hero-v2 .cv-topo .cv-status{
    display:inline-flex; align-items:center; gap:6px;
    font-size:.68rem; letter-spacing:.08em; text-transform:uppercase;
    color:#2ecc71; background:rgba(46,204,113,.1);
    border:1px solid rgba(46,204,113,.24);
    padding:4px 11px; border-radius:999px;
}
.hero-v2 .cv-status .ponto{
    width:6px; height:6px; border-radius:50%; background:#2ecc71;
    animation:pulsar-ponto 2s ease-in-out infinite;
}
@keyframes pulsar-ponto{
    0%,100%{opacity:1; transform:scale(1);}
    50%{opacity:.35; transform:scale(.82);}
}
.hero-v2 .cv-linha{
    display:flex; align-items:center; gap:14px;
    padding:13px 0;
    border-bottom:1px solid rgba(255,255,255,.05);
}
.hero-v2 .cv-linha:last-child{ border-bottom:none; }
.hero-v2 .cv-icone{
    width:38px; height:38px; flex:0 0 38px;
    display:grid; place-items:center;
    border-radius:11px;
    background:rgba(255,186,66,.1);
    color:#FFBA42; font-size:.9rem;
}
.hero-v2 .cv-icone.vermelho{ background:rgba(206,17,17,.12); color:#ff5a5a; }
.hero-v2 .cv-texto{ flex:1; min-width:0; }
.hero-v2 .cv-texto strong{
    display:block; color:#f0f0f0; font-size:.9rem; font-weight:600;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.hero-v2 .cv-texto span{ color:#707070; font-size:.76rem; }
.hero-v2 .cv-valor{
    color:#FFBA42; font-weight:800; font-size:.86rem; white-space:nowrap;
}

/* --- Responsivo --- */
@media(max-width:940px){
    .hero-v2{ padding:130px 0 80px; }
    .hero-v2 .hero-grid{
        grid-template-columns:1fr; gap:48px; text-align:left;
    }
    .hero-v2 .subtitulo{ max-width:100%; }
    .hero-v2 .numeros{ gap:26px; }
}
@media(max-width:520px){
    .hero-v2{ padding:110px 0 64px; }
    .hero-v2 .acoes{ flex-direction:column; align-items:stretch; }
    .hero-v2 .btn-v2-principal,
    .hero-v2 .btn-v2-secundario{ justify-content:center; width:100%; }
    .hero-v2 .numeros{ justify-content:space-between; }
}
</style>
<?php endif; ?>

</head>

<body class="saas-body">

<?php if ($mostrar_aviso_ambiente): ?>
    <div class="faixa-ambiente">
        <i class="fa-solid fa-flask"></i>
        AMBIENTE DE <?= strtoupper($ambiente_site) ?> — nada aqui aparece para os alunos
        <span class="faixa-host"><?= htmlspecialchars(ambiente_hostname(), ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>


    <nav class="saas-nav">
        <a href="index.php">
            <div class="logo-container">
                <img src="assets/img/icones/icon-nav.png" alt="Logo Ryan Coach App por Ryan Borges">
                <h1 class="title">Ryan Coach</h1>
            </div>
        </a>
        <a href="login.php" class="btn-login-nav">ENTRAR</a>
    </nav>

<?php if (feature_ligada('layout_v2')): ?>

    <!-- ================================================================
         HERO — LAYOUT V2 (flag 'layout_v2')
         ================================================================ -->
    <header class="hero-v2">
        <div class="hero-grid">

            <div class="hero-coluna-texto">
                <div class="selo">
                    <i class="fa-solid fa-bolt"></i> Metodologia própria
                </div>

                <h1>
                    Sua evolução não é sorte.
                    <span class="linha-2">É método.</span>
                </h1>

                <p class="subtitulo">
                    Periodização, controle de carga e análise de dados em um só lugar.
                    O sistema que organiza seu treino e mostra, semana a semana,
                    que o resultado está vindo.
                </p>

                <div class="numeros">
                    <div class="num">
                        <strong>12</strong>
                        <span>Semanas de planilha</span>
                    </div>
                    <div class="num">
                        <strong>+200</strong>
                        <span>Exercícios</span>
                    </div>
                    <div class="num">
                        <strong>100%</strong>
                        <span>Foco em progressão</span>
                    </div>
                </div>

                <div class="acoes">
                    <a href="planos.php" class="btn-v2-principal">
                        COMEÇAR AGORA
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="app.php" class="btn-v2-secundario hide-in-app">
                        <i class="fa-brands fa-android"></i> Baixar App Android
                    </a>
                </div>
            </div>

            <div class="hero-coluna-visual">
                <div class="cartao-visual">

                    <div class="cv-topo">
                        <span class="cv-titulo">Visão do atleta</span>
                        <span class="cv-status">
                            <span class="ponto"></span> Em dia
                        </span>
                    </div>

                    <div class="cv-linha">
                        <div class="cv-icone"><i class="fa-solid fa-dumbbell"></i></div>
                        <div class="cv-texto">
                            <strong>Treino A — Peito, Ombro e Tríceps</strong>
                            <span>Fase de choque · 4 séries</span>
                        </div>
                        <span class="cv-valor">HOJE</span>
                    </div>

                    <div class="cv-linha">
                        <div class="cv-icone"><i class="fa-solid fa-chart-line"></i></div>
                        <div class="cv-texto">
                            <strong>Volume da semana</strong>
                            <span>Comparado à semana passada</span>
                        </div>
                        <span class="cv-valor">+8,4%</span>
                    </div>

                    <div class="cv-linha">
                        <div class="cv-icone vermelho"><i class="fa-solid fa-fire"></i></div>
                        <div class="cv-texto">
                            <strong>Sequência de treinos</strong>
                            <span>Constância é o que constrói</span>
                        </div>
                        <span class="cv-valor">12 dias</span>
                    </div>

                    <div class="cv-linha">
                        <div class="cv-icone"><i class="fa-solid fa-trophy"></i></div>
                        <div class="cv-texto">
                            <strong>Supino reto — recorde pessoal</strong>
                            <span>Carga máxima registrada</span>
                        </div>
                        <span class="cv-valor">PR</span>
                    </div>

                </div>
            </div>

        </div>
    </header>

<?php else: ?>

    <header class="saas-hero">
        <div class="container">
            <div class="hero-content">
                <h2 class="hero-title">
                    Sua Evolução não é Sorte. <br>
                    <span class="text-gold">É Método.</span>
                </h2>
                <p class="hero-sub">
                    O sistema definitivo de gerenciamento de treinos. Periodização, controle de carga e análise de dados para quem busca alta performance.
                </p>
                <div class="hero-actions">
                    <a href="planos.php" class="btn-cta-gold pulse-animation">COMEÇAR AGORA</a>
                    <a href="app.php" class="btn-link-sec hide-in-app"><i class="fa-brands fa-android"></i> Baixar App Android</a>
                </div>
            </div>

            <div class="hero-visual">
                <div class="phone-mockup">
                    <div class="mockup-scroll">
                        
                        <div class="clean-header-bg">
                            <div class="header-content-clean">
                                <div class="header-texts">
                                    <span class="greeting-sub">Painel do Atleta</span>
                                    <h1 class="greeting-main">Olá, <span style="color:var(--gold)">Ryan</span></h1>
                                </div>
                                <div class="header-avatar">
                                    <img alt="Avatar de Usuário Ryan Coach"> </div>
                            </div>
                            
                            <div class="status-bar-float">
                                <div class="sb-item">
                                    <i class="fa-solid fa-fire sb-icon fire"></i>
                                    <div class="sb-info">
                                        <strong>12</strong>
                                        <span>Treinos no Ano</span>
                                    </div>
                                </div>
                                <div class="sb-divider"></div>
                                <div class="sb-item">
                                    <i class="fa-solid fa-weight-hanging sb-icon"></i>
                                    <div class="sb-info">
                                        <strong>12.5k</strong>
                                        <span>Volume Total</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="dash-content-padded">
                            
                            <h3 class="section-label">HOJE</h3>
                            
                            <div class="today-card">
                                <div class="today-left">
                                    <span class="today-letter">A</span>
                                    <div class="today-info">
                                        <span class="badge-phase">CHOQUE</span>
                                        <h2>Treino A</h2>
                                        <p>Peito, Ombro e Tríceps</p>
                                    </div>
                                </div>
                                <div class="today-action">
                                    <i class="fa-solid fa-play"></i>
                                </div>
                            </div>

                            <h3 class="section-label">ACESSO RÁPIDO</h3>
                            <div class="quick-grid">
                                <div class="quick-card">
                                    <div class="qc-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                                    <span>Histórico</span>
                                </div>
                                <div class="quick-card">
                                    <div class="qc-icon"><i class="fa-solid fa-dumbbell"></i></div>
                                    <span>Minha Ficha</span>
                                </div>
                                <div class="quick-card">
                                    <div class="qc-icon"><i class="fa-solid fa-ruler-combined"></i></div>
                                    <span>Avaliação</span>
                                </div>
                                <div class="quick-card">
                                    <div class="qc-icon"><i class="fa-solid fa-user-gear"></i></div>
                                    <span>Perfil</span>
                                </div>
                            </div>

                            <h3 class="section-label">CONSTÂNCIA</h3>
                            <div class="frequency-strip">
                                <div class="freq-header">
                                    <span>Esta Semana</span>
                                    <strong>4/5</strong>
                                </div>
                                <div class="week-pills">
                                    <div class="day-pill done">D</div>
                                    <div class="day-pill done">S</div>
                                    <div class="day-pill done">T</div>
                                    <div class="day-pill done">Q</div>
                                    <div class="day-pill current">Q</div>
                                    <div class="day-pill">S</div>
                                    <div class="day-pill">S</div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
                <div class="glow-effect"></div>
            </div>
        </div>
    </header>

<?php endif; ?>

    <div class="infinite-marquee">
        <div class="marquee-content">
            <span><i class="fa-solid fa-bolt"></i> METODOLOGIA RYAN COACH</span>
            <span><i class="fa-solid fa-dumbbell"></i> TREINO DE ALTA PERFORMANCE</span>
            <span><i class="fa-solid fa-chart-line"></i> EVOLUÇÃO CONSTANTE</span>
            <span><i class="fa-solid fa-bolt"></i> METODOLOGIA RYAN COACH</span>
            <span><i class="fa-solid fa-dumbbell"></i> TREINO DE ALTA PERFORMANCE</span>
            <span><i class="fa-solid fa-chart-line"></i> EVOLUÇÃO CONSTANTE</span>
        </div>
    </div>

    <section id="metodo" class="section-authority">
        <div class="container auth-grid">
            <div class="img-frame">
                <!-- A tag alt aqui é fundamental para aparecer no Google Imagens quando pesquisarem Ryan Borges -->
                <img src="assets/img/ryan_coach_atualizado-removebg-preview.png" alt="Ryan Borges - Desenvolvedor do sistema Ryan Coach App" class="ryan-photo">
            </div>
            <div class="auth-text">
                <span class="quote-highlight">"Não existe atalho. Existe estratégia."</span>
                <h3>Performance é algo previsível.</h3>
                <p>
                    Criei o <strong>Ryan Coach App</strong> para resolver o maior problema de quem treina: a falta de organização. 
                    Sem anotação de carga, você não evolui. Sem periodização, você estagna.
                    <br><br>
                    Desenvolvi a plataforma que eu sempre quis ter. Uma ferramenta profissional, feita de quem treina para quem treina, para você ter total autonomia sobre sua evolução.
                </p>
            </div>
        </div>
    </section>

    <section id="demo-video" class="video-section">
        <div class="container">
            
            <div class="section-header-center">
                <h2 class="section-title">Veja o <span class="text-gold">Sistema</span> em Ação</h2>
                <p class="section-subtitle">Interface limpa, rápida e focada no seu resultado.</p>
            </div>

            <div class="video-wrapper">
                <div class="video-container">
                    <iframe 
                        src="https://www.youtube.com/embed/xiLG2PEPyL8?rel=0&modestbranding=1&controls=1&showinfo=0" 
                        title="Demonstração do Sistema Ryan Coach por Ryan Borges" 
                        frameborder="0" 
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                        allowfullscreen>
                    </iframe>
                </div>
                <div class="video-glow"></div>
            </div>

        </div>
    </section>

    <section class="section-features" id="features">
        <div class="container">
            <h2 class="section-title">O que o <span class="text-red">Sistema</span> faz por você?</h2>
            
            <div class="features-scroll">
                <div class="feature-card">
                    <div class="f-icon"><i class="fa-solid fa-file-pdf"></i></div>
                    <h3>Gerador de PDF Premium</h3>
                    <p>Leve sua ficha para a academia em um PDF profissional, com design limpo e fácil de ler no celular.</p>
                </div>
                <div class="feature-card">
                    <div class="f-icon"><i class="fa-solid fa-chart-area"></i></div>
                    <h3>Controle de Cargas</h3>
                    <p>Esqueça o bloco de notas. O sistema mostra todas as cargas e repetições do ultimo treino junto com um cronômetro de descanso.</p>
                </div>
                <div class="feature-card">
                    <div class="f-icon"><i class="fa-solid fa-calendar-days"></i></div>
                    <h3>Periodização Automática</h3>
                    <p>Organize mesociclos e microciclos. Saiba quando é semana de choque ou semana regenerativa.</p>
                </div>
                <div class="feature-card">
                    <div class="f-icon"><i class="fa-solid fa-utensils"></i></div>
                    <h3>Dieta Inteligente</h3>
                    <p>Cadastre um plano alimentar personalizado e adicione opções de substituição de alimentos.</p>
                </div>
                <div class="feature-card">
                    <div class="f-icon"><i class="fa-solid fa-ruler-combined"></i></div>
                    <h3>Progresso de Avaliações</h3>
                    <p>Cadastre suas avaliações físicas, compare fotos e veja vários gráficos da sua evolução.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section-reviews">
        <div class="container">
            <h2 class="section-title">Quem usa, <span class="text-gold">Evolui</span>.</h2>
            <div class="reviews-scroll">
                <a href="https://www.instagram.com/joa0michel?igsh=azI1NDlrZ3M0ZGdw" class="review-card">
                    <div class="review-header">
                        <div class="user-info">
                            <div class="user-avatar"><img src="assets/img/user-reviews/joaomichel.jpeg" alt="Aluno do Ryan Coach App"></div>
                            <div><strong>João</strong><span class="user-tag">Plano Pro</span></div>
                        </div>
                        <div class="stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
                    </div>
                    <p>"Ryan tem me ajudado muito na perda de peso e no ganho de músculos nos treinos. As fichas de treino são muito boas, diretas, e com exercícios que a gente consegue fazer e, inclusive, até subir a carga.
Melhorei muito mesmo depois que comecei a acompanhar com ele, e recomendo pra caramba! O site motiva a gente a ir treinar todo dia, pra marcar a evolução e ver o progresso.
Só tenho a agradecer, tem me incentivado pra caramba"</p>
                </a>
                <a href="https://www.instagram.com/pedro_azvdo_?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" class="review-card">
                    <div class="review-header">
                        <div class="user-info">
                            <div class="user-avatar"><img src="assets/img/user-reviews/pedroazevedo.jpeg" alt="Aluno do Ryan Coach App"></div>
                            <div><strong>Pedro Azevedo</strong><span class="user-tag">Plano Start</span></div>
                        </div>
                        <div class="stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
                    </div>
                    <p>"O treino é excelente, gosto bastante da dinâmica, nao fica pesado e é eficiente. O site é melhor ainda, a interface é muito intuitiva, pratica e facil de ser utilizada."</p>
                </a>
                <a href="https://www.instagram.com/josiel_borges199?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" class="review-card">
                    <div class="review-header">
                        <div class="user-info">
                            <div class="user-avatar"><img src="assets/img/user-reviews/josiel.jpeg" alt="Aluno do Ryan Coach App"></div>
                            <div><strong>Josiel</strong><span class="user-tag">Plano Pro</span></div>
                        </div>
                        <div class="stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
                    </div>
                    <p>"Design bastante intuitivo e fácil de usar, realmente mudou minha forma de treinar e anotar meu progresso e isso acaba interferindo diretamente na minha evolução."</p>
                </a>
                <a href="https://www.instagram.com/rezende_vitor943?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" class="review-card">
                    <div class="review-header">
                        <div class="user-info">
                            <div class="user-avatar"><img src="assets/img/user-reviews/vitor.jpeg" alt="Aluno do Ryan Coach App"></div>
                            <div><strong>Vitor</strong><span class="user-tag">Plano Start</span></div>
                        </div>
                        <div class="stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
                    </div>
                    <p>"Site genial e organizado, melhorou demais a minha rotina na academia, e os treinos então, foi o bum que precisava."</p>
                </a>
                <a href="https://www.instagram.com/gui_ribeiro_374?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" class="review-card">
                    <div class="review-header">
                        <div class="user-info">
                            <div class="user-avatar"><img src="assets/img/user-reviews/guilherme.jpeg" alt="Aluno do Ryan Coach App"></div>
                            <div><strong>Guilherme</strong><span class="user-tag">Plano Start</span></div>
                        </div>
                        <div class="stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
                    </div>
                    <p>"O site é bem completo, você consegue entender fácil como ele funciona, ajuda bastante na hora de lembrar cargas e as reps que falta, o site é excelente"</p>
                </a>
            </div>
        </div>
    </section>

    <section class="section-app-download hide-in-app" id="baixar-app">
        <div class="container">
            <div class="app-download-box">
                <div class="app-download-info">
                    <span class="app-pill-tag"><i class="fa-brands fa-android"></i> APP ANDROID (.APK)</span>
                    <h2>Leve o <span class="text-gold">Ryan Coach</span> para a academia</h2>
                    <p>Baixe o aplicativo oficial para Android e acesse seus treinos, cargas, dietas e gráficos em tela cheia, totalmente sincronizado com sua conta do site.</p>
                </div>
                <div class="app-download-cta">
                    <a href="app.php" class="btn-cta-gold">
                        <i class="fa-brands fa-android"></i> BAIXAR APP ANDROID
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="section-cta-final">
        <div class="container" style="padding: 0;">
            <h2>Não perca mais tempo.</h2>
            <p>Acesse agora a plataforma e monte seu primeiro treino personalizado.</p>
            <a href="planos.php" class="btn-cta-gold btn-large">VER PLANOS DISPONÍVEIS</a>
        </div>
    </section>

    <?php require_once 'includes/footer.php'; ?>

</body>