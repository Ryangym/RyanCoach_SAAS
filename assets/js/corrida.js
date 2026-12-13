/* ============================================================================
   corrida.js — navegação e edição do plano de corrida
   ============================================================================

   As telas vêm prontas do servidor (ajax/get_corrida.php) e são injetadas
   numa área fixa da página (`#area-corrida`), criada no primeiro uso.

   Por que uma área própria em vez do #conteudo do painel:
     o painel é só escondido (display:none) enquanto a corrida aparece.
     Voltar é inverter isso — sem recarregar a página e sem perder a aba em
     que o usuário estava.

   Nenhuma função do HTML carregado depende de <script> inline: tudo o que os
   botões chamam está neste arquivo, então innerHTML basta.
   ========================================================================== */

(function () {
    'use strict';

    var URL_TELAS = 'ajax/get_corrida.php';

    /* ----------------------------------------------------------------------
       Área de exibição
       -------------------------------------------------------------------- */

    /* Como funciona (e por que assim):

       1. A área mora dentro do #conteudo. O <body> é overflow:hidden e quem
          rola é o #conteudo — fora dele a tela não desceria.

       2. O painel NÃO é apagado: só fica escondido por CSS enquanto a área
          existir (ver #conteudo:has(> #area-corrida) em user.css). Assim não
          há risco de perder o que estava na tela.

       3. Fechar a corrida = remover a área do DOM. O painel reaparece
          exatamente como estava, sem recarregar nada e sem depender de qual
          página o usuário estava. */

    var scrollPainel = 0;   // posição da rolagem do painel, para devolver ao sair

    function area() {
        var el = document.getElementById('area-corrida');
        if (!el) {
            el = document.createElement('div');
            el.id = 'area-corrida';
            el.className = 'corrida-tela';
            (document.getElementById('conteudo') || document.body).appendChild(el);
        }
        return el;
    }

    function mostrarCorrida() {
        var conteudo = document.getElementById('conteudo');

        // Só guarda a rolagem na PRIMEIRA vez (na troca de telas de corrida
        // não há painel visível para voltar).
        if (!document.getElementById('area-corrida') && conteudo) {
            scrollPainel = conteudo.scrollTop;
        }

        area().style.display = 'block';

        if (conteudo) {
            conteudo.classList.remove('loading');
            conteudo.scrollTop = 0;
        }
    }

    /* ----------------------------------------------------------------------
       Navegação
       -------------------------------------------------------------------- */

    function carregar(url) {
        mostrarCorrida();
        var a = area();
        a.innerHTML = '<div class="loading"><i class="fa-solid fa-circle-notch fa-spin"></i></div>';

        return fetch(url)
            .then(function (r) { return r.text(); })
            .then(function (html) {
                a.innerHTML = html;
                atualizarContador();

                // #conteudo é o container que rola: volta ao topo a cada tela
                var conteudo = document.getElementById('conteudo');
                if (conteudo) conteudo.scrollTop = 0;
            })
            .catch(function () {
                a.innerHTML = '<p style="color:#ff6b6b; padding:20px;">Erro ao carregar a corrida.</p>';
            });
    }

    /**
     * Abre a corrida para um aluno específico (usado pelo painel do
     * admin/coach, onde a tela precisa saber de quem é o plano).
     * Guarda em memória: todas as telas seguintes reaproveitam o aluno.
     */
    var alunoAtual = 0;

    function urlComAluno(base) {
        if (!alunoAtual) return base;
        return base + (base.indexOf('?') === -1 ? '?' : '&') + 'aluno_id=' + alunoAtual;
    }

    window.corridaAbrirEm = function (alunoId) {
        alunoAtual = parseInt(alunoId, 10) || 0;
        carregar(urlComAluno(URL_TELAS + '?pagina=corrida'));
    };

    /** Volta para a lista de planos (usado pelo botão de voltar e pelo "cancelar"). */
    window.corridaVoltar = function () {
        carregar(urlComAluno(URL_TELAS + '?pagina=corrida'));
    };

    /** Abre a visualização de um plano. */
    window.corridaAbrirPlano = function (planoId) {
        carregar(urlComAluno(URL_TELAS + '?pagina=corrida_ver&plano_id=' + encodeURIComponent(planoId)));
    };

    /** Abre o formulário (0 = novo plano). */
    window.corridaAbrirForm = function (planoId) {
        var url = urlComAluno(URL_TELAS + '?pagina=corrida_form');
        if (planoId) url += '&plano_id=' + encodeURIComponent(planoId);
        carregar(url);
    };

    /** Fecha a corrida: remove a área e o painel reaparece como estava. */
    window.corridaFechar = function () {
        var a = document.getElementById('area-corrida');
        if (a) a.remove();

        var conteudo = document.getElementById('conteudo');
        if (conteudo) conteudo.scrollTop = scrollPainel;
    };

    /* ----------------------------------------------------------------------
       Formulário: linhas de sessão
       -------------------------------------------------------------------- */

    var contador = 0;

    /** Clona a última linha (ou monta uma em branco) e adiciona ao form. */
    function adicionarLinha(modelo) {
        var wrap = document.getElementById('corridaLinhas');
        if (!wrap) return;

        var nova;
        if (modelo) {
            nova = modelo.cloneNode(true);
        } else {
            // Clona a última linha só como "molde" de estrutura, e limpa tudo:
            // campos de texto e também os <select> (senão a linha nova nasce
            // com a semana/dia/tipo da anterior, que é confuso de editar).
            var ultima = wrap.querySelector('.cr-linha');
            if (!ultima) return;

            nova = ultima.cloneNode(true);
            nova.querySelectorAll('input').forEach(function (i) { i.value = ''; });
            nova.querySelectorAll('select').forEach(function (sel) { sel.selectedIndex = 0; });
        }

        contador++;
        nova.setAttribute('data-linha', 'linha-' + contador);
        wrap.appendChild(nova);
        nova.querySelector('select, input').focus();
    }

    /** Mostra "24 sessões" ao lado do título, e atualiza a cada mudança. */
    function atualizarContador() {
        var el = document.getElementById('cr-contador');
        if (!el) return;
        var n = document.querySelectorAll('#corridaLinhas .cr-linha').length;
        el.textContent = n > 0 ? '(' + n + ')' : '';
    }

    window.corridaAdicionarLinha = function () {
        adicionarLinha(null);
        atualizarContador();
    };

    window.corridaRemoverLinha = function (botao) {
        var linha = botao.closest('.cr-linha');
        if (!linha) return;

        var total = document.querySelectorAll('#corridaLinhas .cr-linha').length;
        if (total <= 1) {
            alert('O plano precisa de pelo menos uma sessão.');
            return;
        }
        linha.remove();
        atualizarContador();
    };

    /**
     * Troca as linhas pelo modelo de 12 semanas que já vem no HTML.
     * O modelo é renderizado pelo servidor (helpers/corrida.php) e guardado
     * num <template> dentro do formulário — assim não há HTML duplicado aqui.
     */
    window.corridaCarregarModelo = function () {
        var tpl = document.getElementById('corrida-modelo');
        var wrap = document.getElementById('corridaLinhas');
        if (!tpl || !wrap) return;

        if (!confirm('Substituir as sessões atuais pelo modelo de 12 semanas?')) return;

        wrap.innerHTML = '';
        tpl.content.querySelectorAll('.cr-linha').forEach(function (linha) {
            wrap.appendChild(linha.cloneNode(true));
        });
        atualizarContador();
    };

    /* ----------------------------------------------------------------------
       Salvar
       -------------------------------------------------------------------- */

    window.corridaSalvar = function (evento) {
        evento.preventDefault();

        var form = document.getElementById('formCorrida');
        if (!form) return;

        var btn = form.querySelector('button[type="submit"]');
        var textoOriginal = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Salvando...';
        }

        fetch('corrida_salvar.php', {
            method: 'POST',
            body: new FormData(form)
        })
        .then(function (r) { return r.text(); })
        .then(function (texto) {
            var data = null;
            try { data = JSON.parse(texto); } catch (e) { data = null; }

            if (data && data.status === 'success') {
                window.corridaAbrirPlano(data.plano_id);
            } else {
                alert((data && data.message) || 'Não foi possível salvar. Tente novamente.');
            }
        })
        .catch(function () {
            alert('Erro de conexão ao salvar o plano.');
        })
        .finally(function () {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = textoOriginal;
            }
        });
    };
})();
