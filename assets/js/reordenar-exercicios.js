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

   IMPORTANTE — ESTE ARQUIVO NÃO TEM ESTADO GLOBAL
     O painel do treino é carregado por innerHTML dentro da MESMA página
     (não há navegação). Por isso, qualquer controle guardado só na primeira
     execução (DOMContentLoaded) vale apenas para o HTML daquele momento.
     A primeira versão deste arquivo marcava a divisão como "já iniciada" e,
     depois do primeiro recarregamento do painel, não ligava mais o arraste
     no HTML novo — o card arrastava (o navegador desenhava o fantasma),
     mas nada era salvo.

     Solução: nada de estado global. A cada clique dentro do painel,
     `iniciar()` roda de novo e cria o Sortable apenas nos containers que
     ainda não têm. Container novo = Sortable novo. Container já iniciado
     (guardado no próprio elemento) é ignorado, então não duplica.
   ========================================================================== */

(function () {
    'use strict';

    var URL_ACAO = 'actions/treino_reordenar_exercicios.php';

    function token() {
        return window.CSRF_TOKEN || '';
    }

    function avisar(msg) {
        // Diálogo simples, igual ao resto do painel. O sistema não tem toast.
        alert(msg);
    }

    /** Id da divisão (treino_divisoes.id) a partir do botão "renomear". */
    function acharDivisaoId(divisaoEl) {
        var botao = divisaoEl.querySelector('[onclick*="renomearDivisao"]');
        if (!botao) return null;
        var m = (botao.getAttribute('onclick') || '').match(/renomearDivisao\(\s*(\d+)/);
        return m ? parseInt(m[1], 10) : null;
    }

    /** Id do treino: vem no atributo data-treino-id do próprio painel. */
    function acharTreinoId() {
        var painel = document.getElementById('painel-treino');
        if (!painel) return null;
        var id = parseInt(painel.getAttribute('data-treino-id'), 10);
        return isNaN(id) ? null : id;
    }

    /** Todo exercício arrastável da divisão, na ordem em que está na tela. */
    function idsEmOrdem(divisaoEl) {
        return Array.prototype.map.call(
            divisaoEl.querySelectorAll('.exercicio-arrastavel'),
            function (card) {
                return parseInt(card.getAttribute('data-exercicio-id'), 10);
            }
        ).filter(function (n) { return !isNaN(n); });
    }

    function recarregarPainel(treinoId) {
        if (treinoId && typeof window.carregarConteudo === 'function') {
            window.carregarConteudo('treino_painel&id=' + treinoId);
        }
    }

    /** Envia a ordem da divisão e grava. */
    function salvarOrdem(divisaoEl, treinoId) {
        var lista = idsEmOrdem(divisaoEl);
        var divisaoId = acharDivisaoId(divisaoEl);

        if (!divisaoId) {
            avisar('Não foi possível identificar a divisão. Recarregue a página.');
            return;
        }
        if (lista.length < 2) return;

        divisaoEl.classList.add('salvando-ordem');

        fetch(URL_ACAO, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': token()
            },
            body: JSON.stringify({
                divisao_id: divisaoId,
                ordem: lista,
                csrf_token: token()
            })
        })
        .then(function (r) { return r.text(); })
        .then(function (texto) {
            var data = null;
            try { data = JSON.parse(texto); } catch (e) { data = null; }

            if (data && data.status === 'success') {
                recarregarPainel(treinoId);
            } else {
                // Mostra o motivo real vindo do servidor (409 = lista mudou,
                // 419 = token vencido, etc.) em vez de um erro genérico.
                avisar((data && data.message) || 'Não foi possível salvar a nova ordem.');
                recarregarPainel(treinoId);
            }
        })
        .catch(function () {
            avisar('Erro de conexão ao salvar a ordem.');
        })
        .finally(function () {
            divisaoEl.classList.remove('salvando-ordem');
        });
    }

    function iniciar() {
        if (typeof window.Sortable === 'undefined') return;

        var divisoes = document.querySelectorAll('#painel-treino .division-content');

        Array.prototype.forEach.call(divisoes, function (divisaoEl) {
            var treinoId = acharTreinoId();
            var listas = divisaoEl.querySelectorAll('.exercise-list');

            Array.prototype.forEach.call(listas, function (lista) {
                // Já iniciado neste elemento do DOM? Não duplica.
                if (lista.dataset.sortableAtivo === '1') return;
                lista.dataset.sortableAtivo = '1';

                window.Sortable.create(lista, {
                    animation: 150,
                    handle: '.drag-handle',
                    draggable: '.exercicio-arrastavel',
                    ghostClass: 'arrastando-fantasma',
                    dragClass: 'arrastando-ativo',
                    forceFallback: true,     // mesmo comportamento no PC e no toque
                    fallbackOnBody: true,
                    onEnd: function () {
                        salvarOrdem(divisaoEl, treinoId);
                    }
                });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', iniciar);

    // O painel é injetado por innerHTML, então não há evento de navegação.
    // Roda de novo a cada clique no painel: como os containers novos ainda
    // não têm `data-sortable-ativo`, eles são iniciados na hora certa.
    document.addEventListener('click', function (e) {
        if (e.target.closest('#painel-treino')) {
            iniciar();
        }
    }, true);

    // Exposto para outras telas chamarem depois de carregar o painel.
    window.iniciarArrastarExercicios = iniciar;
})();
