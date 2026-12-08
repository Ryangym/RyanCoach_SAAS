<?php
/**
 * ============================================================================
 *  app.php — Identidade e configuração geral da plataforma
 * ============================================================================
 *
 *  ESTE É O ARQUIVO QUE VOCÊ EDITA PARA MUDAR O NOME DA PLATAFORMA.
 *  Nenhum outro arquivo precisa ser tocado para renomear: as telas leem
 *  os valores daqui através de nome_app() (helpers/flags.php).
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
 *
 *  ---------------------------------------------------------------------------
 *  NOME ANTIGO x NOME NOVO (renomeação em andamento)
 *  ---------------------------------------------------------------------------
 *  O app está migrando de "Ryan Coach" para "AtletaMacro". A troca NÃO é
 *  feita aqui: quem decide qual nome cada ambiente vê é a flag
 *  'nova_identidade' em config/features.php, lida por nome_app().
 *
 *      'nome' / 'nome_curto'  -> nome NOVO (destino)
 *      'nome_legado'          -> nome ANTIGO (enquanto a virada não acontece)
 *
 *  Com 'nova_identidade' => 'auto' (o padrão de hoje):
 *      localhost / subdomínio de teste  -> mostra "AtletaMacro"
 *      site oficial (produção)          -> continua "Ryan Coach"
 *
 *  No dia da virada, basta trocar 'auto' por 'novo' em config/features.php.
 *  Nada disso mexe em banco de dados.
 */

return [

    // ------------------------------------------------------------------
    //  IDENTIDADE
    // ------------------------------------------------------------------
    'nome'        => 'AtletaMacro',
    'nome_curto'  => 'AtletaMacro',
    'nome_legado' => 'Ryan Coach',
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
        // 'teste-' cobre o subdomínio com hífen (teste-dev.ryanborges.com),
        // que o 'teste.' (com ponto) não reconhece.
        'teste_padroes' => ['teste.', 'teste-', 'staging.', 'homolog.', 'beta.'],

        // Hosts tratados como ambiente local (além de localhost/127.0.0.1)
        'local_sufixos' => ['.local', '.test', '.dev'],
    ],

    // ------------------------------------------------------------------
    //  APK / DISTRIBUIÇÃO
    // ------------------------------------------------------------------
    'apk' => [
        // O CAMINHO do arquivo não muda (o download já publicado depende dele).
        'arquivo'      => 'downloads/ryan-coach.apk',
        // Nome do arquivo no download. ENQUANTO O APK NÃO FOR RENOMEADO,
        // fica 'RyanCoach.apk': o app instalado nos celulares continua sendo
        // o Ryan Coach, e o instalador precisa ter o mesmo nome.
        // Quando o APK for atualizado com a marca nova, troque aqui.
        'nome_download' => 'RyanCoach.apk',
    ],
];
