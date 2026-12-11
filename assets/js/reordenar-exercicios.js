/* ============================================================================
   reordenar-exercicios.js — arrastar exercícios para mudar a ordem no editor
   ============================================================================

   COMO FUNCIONA
     Cada divisão do treino (TREINO A, B, C...) tem uma lista `.exercise-list`.
     A alça (ícone de pontinhos) de cada card liga o arraste.
     Ao soltar, a nova ordem é enviada para
     actions/treino_reordenar_exercicios.php e gravada no banco.

   POR QUE A ALÇA E NÃO O CARD INTEIRO
     O card tem botões (editar, excluir) e as séries. Se o card todo fosse
     arrastável, no celular o dedo não conseguiria rolar a página: todo toque
     viraria arraste. Com a alça, só quem segura os pontinhos arrasta.

   BI-SET / TRI-SET
     Exercícios agrupados NÃO entram no arraste (não têm alça): a ordem
     dentro do grupo é definida pelo agrupamento_hash, não pela coluna
     `ordem`. Mover um item para fora do grupo é outra funcionalidade —
     mexe no agrupamento, não na ordem.

   A página é recarregada por AJAX a cada exclusão/edição, então este arquivo
   é escrito para poder rodar várias vezes sem duplicar eventos.
   ========================================================================== */

(function () {
    'use strict';

    var URL_ACAO = 'actions/treino_reordenar_exercicios.php';

    function token() {
        return window.CSRF_TOKEN || '';
    }

    /** Divisão (id do treino_divisoes) a que um card pertence. */
    function acharDivisao(el) {
        var container = el.closest('.division-content');
        return container ? container.id : null;
    }

    /** Todo exercício da mesma divisão, na ordem em que está na tela. */
    function idsEmOrdem(divisaoEl) {
        return Array.prototype.map.call(
            divisaoEl.querySelectorAll('.exercicio-arrastavel'),
            function (card) {
                return parseInt(card.getAttribute('data-exercicio-id'), 10);
            }
        );
    }

    function avisar(msg, erro) {
        // Mesmo padrão visual do resto do painel (alert simples), mas sem
        // travar o arraste: o usuário já viu o alerta em outras telas.
        if (typeof window.mostrarToast === 'function') {
            window.mostrarToast(msg, erro);
        } else {
            alert(msg);
        }
    }

    /** Envia a ordem e, se der certo, recarrega o painel do treino. */
    function salvarOrdem(divisaoEl, treinoId) {
        var lista = idsEmOrdem(divisaoEl);
        if (!lista.length) return;

        var divisaoId = (divisaoEl.id || '').replace('div_', '');
        // O id real da divisão vem do botão "renomear", que já recebe ele.
        var botaoRenomear = divisaoEl.querySelector('[onclick^="renomearDivisao"]');
        if (botaoRenomear) {
            var m = botaoRenomear.getAttribute('onclick').match(/renomearDivisao\((\d+)/);
            if (m) divisaoId = m[1];
        }

        if (!divisaoId || isNaN(parseInt(divisaoId, 10))) {
            avisar('Não foi possível identificar a divisão. Recarregue a página.', true);
            return;
        }

        divisaoEl.classList.add('salvando-ordem');

        fetch(URL_ACAO, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': token()
            },
            body: JSON.stringify({
                divisao_id: parseInt(divisaoId, 10),
                ordem: lista,
                csrf_token: token()
            })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data && data.status === 'success') {
                // Recarrega o painel: os números das séries e o resto da tela
                // passam a refletir a ordem nova.
                if (typeof window.carregarConteudo === 'function' && treinoId) {
                    window.carregarConteudo('treino_painel&id=' + treinoId);
                }
            } else {
                avisar((data && data.message) || 'Não foi possível salvar a nova ordem.', true);
                if (typeof window.carregarConteudo === 'function' && treinoId) {
                    window.carregarConteudo('treino_painel&id=' + treinoId);
                }
            }
        })
        .catch(function () {
            avisar('Erro de conexão ao salvar a ordem.', true);
        })
        .finally(function () {
            divisaoEl.classList.remove('salvando-ordem');
        });
    }

    function iniciar() {
        if (typeof window.Sortable === 'undefined') return;

        var divisoes = document.querySelectorAll('#painel-treino .division-content');
        if (!divisoes.length) return;

        Array.prototype.forEach.call(divisoes, function (divisaoEl) {
            if (divisaoEl.dataset.ordemAtiva === '1') return; // já iniciado
            divisaoEl.dataset.ordemAtiva = '1';

            var treinoId = null;
            var botaoVoltar = document.querySelector('#painel-treino [onclick*="treinos_editor"]');
            // O id do treino está no onclick dos botões de excluir exercício
            var botaoExcluir = divisaoEl.querySelector('[onclick^="deletarExercicio"]');
            if (botaoExcluir) {
                var m = botaoExcluir.getAttribute('onclick').match(/deletarExercicio\(\d+,\s*(\d+)\)/);
                if (m) treinoId = m[1];
            }

            // Só a lista principal da divisão. Cards de bi-set/tri-set não
            // são arrastáveis (o agrupamento é outro conceito).
            var listas = divisaoEl.querySelectorAll('.exercise-list');
            Array.prototype.forEach.call(listas, function (lista) {
                window.Sortable.create(lista, {
                    animation: 150,
                    handle: '.drag-handle',
                    draggable: '.exercicio-arrastavel',
                    ghostClass: 'arrastando-fantasma',
                    dragClass: 'arrastando-ativo',
                    forceFallback: true,   // comportamento igual no desktop e no toque
                    fallbackOnBody: true,
                    onEnd: function () {
                        salvarOrdem(divisaoEl, treinoId);
                    }
                });
            });
        });
    }

    // Roda no carregamento e depois de cada navegação AJAX do painel.
    document.addEventListener('DOMContentLoaded', iniciar);
    document.addEventListener('painelTreinoCarregado', iniciar);

    // Rede de segurança: se o painel aparecer sem disparar o evento acima
    // (é o que acontece hoje, porque o HTML vem por innerHTML), tenta de novo
    // quando o usuário clicar em qualquer lugar dentro do painel.
    document.addEventListener('click', function (e) {
        if (e.target.closest('#painel-treino')) iniciar();
    }, true);

    window.iniciarArrastarExercicios = iniciar;
})();
