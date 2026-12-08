<?php
/**
 * ============================================================================
 *  features.php — Chaves liga/desliga (feature flags)
 * ============================================================================
 *
 *  Para que servem: subir código novo para produção SEM que os alunos vejam.
 *
 *  Fluxo:
 *    1. Você implementa a novidade com a flag em `false`.
 *    2. Faz deploy normalmente (ninguém vê nada diferente).
 *    3. Testa no subdomínio de teste.
 *    4. No dia da virada, muda para `true`, confere e, se algo der errado,
 *       volta para `false` — sem precisar de novo deploy.
 *
 *  Uso no código:
 *      if (feature_ligada('layout_v2')) { ... }
 *
 *  ⚠️ Este arquivo é versionado no Git (mudar aqui exige deploy).
 *     Se quiser ligar/desligar algo sem deploy, use o bloco 'features'
 *     em config/credentials.php — ele tem prioridade.
 */

return [

    // Layout novo (visual reformulado) — ainda não implementado
    'layout_v2' => false,  // hero novo da landing: descartado por enquanto (visual nao aprovado)

    // ------------------------------------------------------------------
    //  IDENTIDADE / RENOMEAÇÃO
    // ------------------------------------------------------------------
    // NOME QUE AS TELAS MOSTRAM (lido por nome_app() em helpers/flags.php).
    //   'auto'     -> "AtletaMacro" onde a identificação por hostname já existe
    //                 (ou seja: SOMENTE no ambiente local, hoje)
    //   'novo'     -> "AtletaMacro" em qualquer ambiente
    //   'legado'   -> "Ryan Coach" em qualquer ambiente
    //   null/false -> o mesmo que 'legado'
    //
    // Como a identificação por hostname só existe para local/teste, este é o
    // jeito de testar o nome novo no localhost SEM que o site oficial mude
    // (a produção continua em 'legado' até você trocar para 'novo').
    'nova_identidade'   => 'auto',
    'nome_novo'         => 'AtletaMacro',
    'nome_legado'       => 'Ryan Coach',

    // Nome e endereço usados nas telas de instalação/download do app
    'url_instalacao'    => 'https://ryanborges.com',

    // Página inicial (raiz) vira portfólio pessoal em vez da landing do app
    'portfolio_raiz' => false,

    // Mostrar o card do app dentro do portfólio
    'portfolio_card_app' => false,

    // API JSON para o app (fase futura)
    'api_json' => false,

    // Notificações push (fase futura)
    'push_notifications' => false,

    // Modo manutenção: mostra um aviso para o aluno e bloqueia as telas
    'manutencao' => false,
];
