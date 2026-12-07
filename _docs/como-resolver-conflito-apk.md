# Como resolver o conflito do APK no VS Code (sem perder nada)

O erro aparece assim:

```
downloads/ryan-coach.apk   Both deleted / Both modified
```

O VS Code **não consegue** abrir isso como texto — e é normal. Ele é um binário
de 4,7 MB. **Não tente "resolver o conflito" desse arquivo.** O APK é gerado
pelo GitHub Actions; ele não é código que se edita à mão.

---

## Regra de ouro

> O APK não é fonte. É produto.
> Quem sabe gerar ele é o CI (`build-android-apk.yml`).

Então, em qualquer conflito que envolva `downloads/ryan-coach.apk`:
**escolha uma das duas versões e siga em frente.** Nenhuma das duas está "certa"
— a próxima compilação gera o arquivo de novo.

---

## Passo a passo (VS Code)

### 1. Volte para a `main` limpa

No terminal do VS Code (**Ctrl + `**), dentro da pasta do projeto:

```bash
git merge --abort
git checkout main
git pull
```

Isso descarta o revert pela metade e volta para o estado publicado.
**Seu trabalho não some**: o que estava commitado continua no histórico
(`git log --all --oneline` mostra tudo).

### 2. Confira que ficou limpo

```bash
git status
```

Deve dizer: `nothing to commit, working tree clean`.

### 3. Se você quer refazer o revert, use o caminho de arquivos

```bash
git checkout -b revert-nome
git rm --cached downloads/ryan-coach.apk   # tira o APK do controle deste commit
git revert -m 1 66deef7 --no-commit
git checkout -- ours downloads/ryan-coach.apk 2>/dev/null || true
git add -A
git commit -m "Revert do PR #5 (nome AtletaMacro)"
```

O `git rm --cached` + `git checkout -- ours` evitam que o Git pare no binário.

---

## Se você JÁ está travado no meio do conflito

```bash
# mantém a versão que está no seu disco e ignora a do outro lado
git checkout --ours downloads/ryan-coach.apk
git add downloads/ryan-coach.apk

# se o VS Code também marcou como deletado:
git add -A

# segue o revert
git revert --continue
```

> `--ours` = "a versão da branch em que eu estou". Em um revert, ela é a versão
> nova (com AtletaMacro). Se preferir a antiga, em vez de `--ours` faça:
> `git checkout HEAD~1 -- downloads/ryan-coach.apk`

---

## Se nada der certo (saída de emergência)

Você sempre pode **jogar fora só a sua cópia local** e baixar de novo do
GitHub. Isso **não apaga nada do site**:

```bash
cd ..
mv RyanCoach_SAAS RyanCoach_SAAS_backup
git clone https://github.com/Ryangym/RyanCoach_SAAS.git
```

A pasta `_backup` fica lá como seguro. O site oficial não é afetado por nada
disso — ele só muda com merge na `main`.

---

## Como isso não acontece de novo

Foi adicionado o arquivo **`.gitattributes`** na raiz. Ele diz ao Git:

```
downloads/ryan-coach.apk  -diff -merge -text
```

Traduzindo: *"não tente comparar, não tente juntar, não trate como texto"*.
Com isso, o Git mantém uma versão inteira em vez de abrir conflito.

E o workflow foi ajustado: **o bot não commita mais o APK em branch de PR** —
só em `main`. A causa do conflito desapareceu na origem.

---

## Resumo em 3 linhas

1. APK com conflito? **Não abra.** É binário, tem que ser escolhido, não mesclado.
2. `git checkout --ours downloads/ryan-coach.apk` + `git add` resolve.
3. O `.gitattributes` novo impede que aconteça outra vez.
