# Renomeação: Ryan Coach → AtletaMacro

Guia curto. Nada aqui mexe em banco de dados.

---

## 1. Como funciona agora

Existe **um** lugar que decide qual nome aparece:

```
config/features.php   ->   'nova_identidade' => 'auto'
                              |
                              v
                   helpers/flags.php -> nome_app()
                    /                          \
     localhost (e subdomínio teste)         site oficial
            AtletaMacro                     Ryan Coach
```

| Valor de `nova_identidade` | Localhost | Site oficial |
|---|---|---|
| `'auto'` **(atual)** | AtletaMacro | Ryan Coach |
| `'novo'` | AtletaMacro | **AtletaMacro** |
| `'legado'` | Ryan Coach | Ryan Coach |

**Para publicar o nome novo de verdade:** troque `'auto'` por `'novo'` em
`config/features.php`, teste no localhost e depois suba (commit na `main`).
Se algo der errado, volte para `'auto'` — o site volta ao nome antigo.

---

## 2. Onde o nome está sendo lido

Tudo usa `nome_app()` (ou a constante `APP_NOME`), nunca texto fixo:

- `includes/head_main.php` — `<title>`, description, `apple-mobile-web-app-title`, `<link rel="manifest">`
- `includes/footer.php` — logo e rodapé
- `includes/sidebar_admin.php` / `sidebar_usuario.php` — nome no menu
- `index.php` — landing inteira (títulos, textos, alts)
- `app.php` — página de download do APK
- `planos.php`, `login.php`, `admin.php`, `usuario.php`, `ferramentas.php`, `sobre.php` — títulos
- `ajax/get_conteudo.php` / `get_admin_conteudo.php` — rodapé do PDF e da versão
- `config/boot.php` — constantes `APP_NOME` / `APP_NOME_CURTO`

**Atenção:** nos dois arquivos `ajax/`, o HTML do PDF está dentro de uma string
PHP (começa em `echo '...`). Ali o nome é montado por **concatenação**
(` ' . htmlspecialchars($__nome_app...) . ' `), nunca com `<?= ?>` — porque
`<?=` dentro de string não é executado, sai como texto na tela.

---

## 3. PWA (manifest)

- `manifest.json` — nome antigo (**Ryan Coach**). Continua sendo o da produção.
- `manifest-atletamacro.json` — **novo**, só muda `name` e `short_name`.
- `includes/head_main.php` escolhe qual carregar, conforme o nome do ambiente.

### Nunca mudar em nenhum dos dois
- `"id": "/login.php"`
- `"start_url": "/login.php"`
- `"scope": "/"`
- a lista de ícones

Mudar isso faz o celular tratar como **outro app** (perde a instalação e o
ícone da tela inicial de quem já instalou).

---

## 4. Android (APK)

| O quê | Situação |
|---|---|
| `strings.xml` → `app_name` | **AtletaMacro** (nome embaixo do ícone) |
| `applicationId` `com.ryanborges.ryancoach` | **intocado** |
| User-Agent `RyanCoachApp` | **intocado** (é por ele que o site sabe que está dentro do APK) |
| `Theme.RyanCoach` | **intocado** (nome interno de estilo) |
| arquivo `downloads/ryan-coach.apk` | **intocado** (é o caminho que já funciona) |
| nome do download | **AtletaMacro.apk** (definido em `config/app.php` → `apk.nome_download`) |

---

## 5. Outros arquivos

- `offline.html` — título e textos com o nome novo (página de "sem conexão").
- `baixar_apk.php` — lê `nome_download` de `config/app.php`.
- `service-worker.js` — `CACHE_NAME` subiu para `v3`, para o celular descartar
  o cache antigo e pegar os arquivos novos.
- `_docs/diagnostico.php` — ganhou um cartão **"Identidade / Nome da marca"**
  mostrando o nome ativo, a flag, qual manifest está em uso e o nome dentro dele.

---

## 6. Como conferir no localhost

1. Abra `http://localhost/RyanCoach_SAAS/` → deve aparecer **AtletaMacro**.
2. Abra `_docs/diagnostico.php` → cartão de identidade deve dizer
   `AtletaMacro` e `manifest-atletamacro.json`.
3. Faça login → o nome no menu lateral deve ser AtletaMacro.
4. Se o nome não mudar, force a atualização: **Ctrl + F5** (o navegador
   guarda o CSS/JS antigo).

---

## 7. Se um dia quiser outro nome

1. `config/app.php`: troque `'nome'` e `'nome_curto'`.
2. `config/features.php`: troque `'nome_novo'` (o `nome_legado` fica `Ryan Coach`).
3. `manifest-atletamacro.json`: renomeie o arquivo e ajuste `name` / `short_name`.
4. `includes/head_main.php`: ajuste o nome do arquivo no `$__manifest`.
5. `android-app/.../strings.xml`: ajuste `app_name`.

Nada de banco, nada de `applicationId`, nada de caminho de upload.
