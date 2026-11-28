# Ryan Coach — Aplicativo Android (.APK)

Este projeto gera o aplicativo oficial Android do **Ryan Coach** em tela cheia, compartilhando **100% do mesmo sistema PHP/MySQL**, logins, treinos, dietas, avaliações, gráficos e painéis (Atleta, Coach e Admin).

---

## O que o App já inclui pronto

- **Tela cheia nativa** (sem barra de endereço do navegador) com tema escuro `#141414` e dourado `#FFBA42`;
- **Login persistente (30 dias):** cookies sincronizados com o servidor (`includes/session.php`);
- **Upload de fotos (câmera e galeria):** funciona direto nas telas de perfil e avaliações físicas;
- **Download de PDFs (`html2pdf.js`):** salva as fichas em PDF direto na pasta `Downloads` do celular;
- **Vídeos em tela cheia:** suporte nativo para os vídeos de exercícios do YouTube;
- **Links externos inteligentes:** links de WhatsApp, Instagram, TikTok e Telegram abrem direto nos aplicativos oficiais do celular;
- **Tela de splash e tela offline nativas** + puxar para atualizar (*pull-to-refresh*).

---

## Como gerar o `ryan-coach.apk` e colocar no seu site

### Forma 1 — Pelo GitHub (Mais fácil, sem instalar nada no PC)

1. No seu repositório no GitHub, abra a aba **Actions**;
2. No menu esquerdo, clique em **Gerar APK Android (Ryan Coach)**;
3. Clique em **Run workflow** (você pode manter `https://ryanborges.com/login.php` ou trocar pela URL do seu domínio) e aguarde ~2 minutos;
4. Quando terminar, abra a execução concluída e baixe o arquivo em **Artifacts → RyanCoach-APK**;
5. Descompacte o `.zip`, pegue o arquivo `ryan-coach.apk` e envie para a pasta `downloads/` do seu servidor:
   ```
   downloads/ryan-coach.apk
   ```
6. Pronto! Os botões em `app.php`, `index.php` e `baixar_apk.php` passam a oferecer o download direto automaticamente com o tamanho do arquivo e data de atualização.

### Forma 2 — Pelo Android Studio (Localmente)

1. Abra a pasta `android-app/` no **Android Studio**;
2. Se precisar mudar o domínio, edite a linha `APP_URL` em `android-app/app/build.gradle.kts`;
3. Vá em **Build → Generate Signed App Bundle / APK → APK → release**;
4. Renomeie o `.apk` gerado para `ryan-coach.apk` e suba para `downloads/ryan-coach.apk` no seu servidor.

---

## Dica importante sobre assinatura (para futuras atualizações)

Como o app carrega o seu sistema direto do servidor, **99% das atualizações (telas novas, correções, treinos, dietas) aparecem instantaneamente no app** sem ninguém precisar baixar outro APK.

Caso um dia você queira lançar uma nova versão do próprio APK e permitir que os alunos atualizem por cima sem desinstalar a versão antiga, gere uma keystore permanente uma única vez:

```bash
keytool -genkeypair -v -keystore ryancoach-release.jks -keyalg RSA -keysize 2048 -validity 10000 -alias ryancoach
```

E salve os 4 segredos em **Settings → Secrets and variables → Actions** no GitHub:
- `ANDROID_KEYSTORE_BASE64` (resultado de `base64 -w 0 ryancoach-release.jks`)
- `ANDROID_KEYSTORE_PASSWORD`
- `ANDROID_KEY_ALIAS`
- `ANDROID_KEY_PASSWORD`
