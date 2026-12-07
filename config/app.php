<?php
/**
 * ============================================================================
 *  app.php — Identidade e configuração geral da plataforma
 * ============================================================================
 *
 *  ESTE É O ARQUIVO QUE VOCÊ EDITA PARA MUDAR O NOME DA PLATAFORMA.
 *  Nenhum outro arquivo precisa ser tocado para renomear: as telas leem
 *  os valores daqui (via as constantes definidas em config/db_connect.php).
 *
 *  ⚠️ O QUE NUNCA DEVE MUDAR (quebra quem já instalou o app):
 *     - manifest.json  -> id / start_url / scope
 *     - applicationId do Android (com.ryanborges.ryancoach)
 *     - User-Agent "RyanCoachApp"
 *     - nome do banco de dados e caminhos assets/uploads/...
 *
 *  Sempre que mudar 'nome', atualize também:
 *     manifest.json (name / short_name)
 *     android-app/app/src/main/res/values/strings.xml
 */

return [

    // ------------------------------------------------------------------
    //  IDENTIDADE
    // ------------------------------------------------------------------
    'nome'        => 'Ryan Coach',
    'nome_curto'  => 'Ryan Coach',
    'slogan'      => 'A Evolução é Método',
    'autor'       => 'Ryan Borges',
    'descricao'   => 'Sistema de gerenciamento de treinos, dietas, periodização e evolução física.',

    // ------------------------------------------------------------------
    //  CONTATO E LINKS
    // ------------------------------------------------------------------
    'whatsapp'    => '5535999928473',
    'instagram'   => 'https://www.instagram.com/ryan.gym_/',
    'site'        => 'https://ryanborges.com',

    // ------------------------------------------------------------------
    //  CORES (usadas em meta tags e emails; o CSS tem as suas próprias)
    // ------------------------------------------------------------------
    'cor_primaria'   => '#FFBA42',
    'cor_secundaria' => '#ce1111',
    'cor_fundo'      => '#141414',

    // ------------------------------------------------------------------
    //  AMBIENTE — detectado em config/boot.php pelo hostname acessado
    // ------------------------------------------------------------------
    'ambiente' => [
        // Subdomínios tratados como ambiente de teste
        'teste_padroes' => ['teste.', 'staging.', 'homolog.', 'beta.'],

        // Hosts tratados como ambiente local (além de localhost/127.0.0.1)
        'local_sufixos' => ['.local', '.test', '.dev'],
    ],

    // ------------------------------------------------------------------
    //  APK / DISTRIBUIÇÃO
    // ------------------------------------------------------------------
    'apk' => [
        'arquivo'      => 'downloads/ryan-coach.apk',
        'nome_download' => 'RyanCoach.apk',
    ],
];
