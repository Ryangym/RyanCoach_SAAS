/* ============================================================================
   corrida.js — navegação e edição do plano de corrida
   ============================================================================

   As telas vêm prontas do servidor (ajax/get_corrida.php) e são injetadas
   numa área fixa da página (`#area-corrida`), criada no primeiro uso.

   Por que uma área própria em vez do #conteudo do painel:
     não há navegação de página (como no resto do sistema), então guardar o
     painel anterior em memória e devolvê-lo permite "voltar" sem recarregar
     a página inteira e sem perder a aba em que o usuário estava.

   O carregamento do formulário roda os <script> que vêm no HTML? Não precisa:
   todas as funções usadas no formulário estão neste arquivo.
   ========================================================================== */

(function () {
    'use strict';

    var URL_TELAS = 'ajax/get_corrida.php';

    /* ----------------------------------------------------------------------
       Área de exibição
       -------------------------------------------------------------------- */

    function area() {
        var el = document.getElementById('area-corrida');
        if (el) return el;

        // Cria a área e guarda o painel atual para restaurar depois.
        el = document.createElement('div');
        el.id = 'area-corrida';
        el.style.display = 'none';

        var conteudo = document.getElementById('conteudo');
        if (conteudo && conteudo.parentNode) {
            conteudo.parentNode.insertBefore(el, conteudo);
        } else {
            document.body.appendChild(el);
        }
        return el;
    }

    function guardarPainel() {
        var conteudo = document.getElementById('conteudo');
        if (!conteudo) return;

        // Só guarda uma vez: se já existe cópia, estamos numa tela de corrida
        // e o painel não mudou.
        if (document.getElementById('conteudo-guardado')) return;

        var copia = document.createElement('div');
        copia.id = 'conteudo-guardado';
        copia.style.display = 'none';
        copia.innerHTML = conteudo.innerHTML;
        conteudo.parentNode.insertBefore(copia, conteudo);
    }

    function mostrarCorrida() {
        guardarPainel();
        var conteudo = document.getElementById('conteudo');
        if (conteudo) conteudo.style.display = 'none';
        var a = area();
        a.style.display = 'block';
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
                a.scrollIntoView({ behavior: 'smooth', block: 'start' });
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

    /** Fecha a área de corrida e devolve o painel como estava. */
    window.corridaFechar = function () {
        var a = area();
        a.style.display = 'none';
        a.innerHTML = '';

        var conteudo = document.getElementById('conteudo');
        if (conteudo) conteudo.style.display = '';

        var copia = document.getElementById('conteudo-guardado');
        if (copia) {
            // Se o painel foi recarregado por outra ação nesse meio-tempo,
            // a cópia está velha: nesse caso, descarta em vez de sobrescrever.
            conteudo.innerHTML = copia.innerHTML;
            copia.remove();
        }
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
            var ultima = wrap.querySelector('.corrida-linha');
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

    window.corridaAdicionarLinha = function () {
        adicionarLinha(null);
    };

    window.corridaRemoverLinha = function (botao) {
        var linha = botao.closest('.corrida-linha');
        if (!linha) return;

        var total = document.querySelectorAll('#corridaLinhas .corrida-linha').length;
        if (total <= 1) {
            alert('O plano precisa de pelo menos uma sessão.');
            return;
        }
        linha.remove();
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
        tpl.content.querySelectorAll('.corrida-linha').forEach(function (linha) {
            wrap.appendChild(linha.cloneNode(true));
        });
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
