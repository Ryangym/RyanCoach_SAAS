/**
 * ============================================================================
 *  jquery_shim.js — Compatibilidade + segurança das requisições
 * ============================================================================
 *  Faz duas coisas:
 *
 *  1) INJETA O TOKEN CSRF automaticamente em toda requisição POST feita pela
 *     página — inclusive as que já existiam no sistema (fetch em script.js,
 *     main.js, usuario.php). Assim nenhum código antigo precisa ser reescrito.
 *
 *  2) CRIA um $.ajax / $.post / $.get minimalista caso algum script antigo use
 *     jQuery e o jQuery não esteja carregado.
 *
 *  Deve ser carregado em todas as páginas (já é, via includes/head_main.php).
 * ============================================================================
 */
(function () {
    'use strict';

    var meta = document.querySelector('meta[name="csrf-token"]');
    var TOKEN = meta ? meta.getAttribute('content') : '';

    var METODOS_COM_CORPO = { POST: 1, PUT: 1, PATCH: 1, DELETE: 1 };

    // ------------------------------------------------------------------
    // 1) WRAPPER DO fetch — injeta X-CSRF-Token em métodos com corpo
    // ------------------------------------------------------------------
    if (typeof window.fetch === 'function' && !window.__csrfFetchInstalado) {
        var fetchOriginal = window.fetch.bind(window);

        window.fetch = function (entrada, init) {
            init = init || {};

            var metodo = (init.method || (entrada && entrada.method) || 'GET').toUpperCase();

            if (TOKEN && METODOS_COM_CORPO[metodo]) {
                var headers;

                if (init.headers instanceof Headers) {
                    headers = new Headers(init.headers);
                } else if (Array.isArray(init.headers)) {
                    headers = new Headers();
                    init.headers.forEach(function (par) { headers.append(par[0], par[1]); });
                } else {
                    headers = new Headers(init.headers || {});
                }

                if (!headers.has('X-CSRF-Token')) {
                    headers.set('X-CSRF-Token', TOKEN);
                }

                init.headers = headers;
            }

            // Garante envio do cookie de sessão
            if (init.credentials === undefined) {
                init.credentials = 'same-origin';
            }

            return fetchOriginal(entrada, init);
        };

        window.__csrfFetchInstalado = true;
    }

    // ------------------------------------------------------------------
    // 2) jQuery real presente? só instala o beforeSend global
    // ------------------------------------------------------------------
    if (window.jQuery && typeof window.jQuery.ajaxSetup === 'function') {
        window.jQuery.ajaxSetup({
            beforeSend: function (xhr) {
                if (TOKEN) {
                    xhr.setRequestHeader('X-CSRF-Token', TOKEN);
                }
            }
        });
        return;
    }

    // ------------------------------------------------------------------
    // 3) jQuery ausente? cria um shim mínimo compatível
    // ------------------------------------------------------------------
    function interpretarResposta(texto, contentType) {
        if (/json/i.test(contentType || '') || /^[\s]*[\[{]/.test(texto || '')) {
            try {
                return JSON.parse(texto);
            } catch (e) {
                return { success: false, message: 'Resposta inválida do servidor.' };
            }
        }
        return texto;
    }

    function ajax(opcoes) {
        opcoes = opcoes || {};

        var metodo = (opcoes.type || opcoes.method || 'GET').toUpperCase();
        var url = opcoes.url || '';
        var dados = opcoes.data;
        var headers = {};
        var corpo = null;

        if (metodo === 'GET' && dados) {
            var qs = new URLSearchParams(dados).toString();
            url += (url.indexOf('?') === -1 ? '?' : '&') + qs;
        } else if (dados !== undefined && dados !== null) {
            if (typeof FormData !== 'undefined' && dados instanceof FormData) {
                corpo = dados;
            } else if (typeof dados === 'string') {
                corpo = dados;
            } else {
                corpo = JSON.stringify(dados);
                headers['Content-Type'] = 'application/json';
            }
        }

        return window.fetch(url, {
            method: metodo,
            headers: headers,
            body: corpo
        }).then(function (resp) {
            return resp.text().then(function (texto) {
                var resultado = interpretarResposta(texto, resp.headers.get('Content-Type'));

                if (!resp.ok) {
                    var mensagem = (resultado && resultado.message) || 'Erro ' + resp.status + '.';
                    if (typeof opcoes.error === 'function') {
                        opcoes.error({ status: resp.status, responseText: texto }, resp.status, mensagem);
                    }
                    return Promise.reject(mensagem);
                }

                if (typeof opcoes.success === 'function') {
                    opcoes.success(resultado, 'success', { status: resp.status, responseText: texto });
                }
                return resultado;
            });
        }).catch(function (erro) {
            if (typeof opcoes.error !== 'function') {
                throw erro;
            }
        });
    }

    window.$ = window.$ || ajax;
    window.$.ajax = ajax;
    window.$.post = function (url, dados, sucesso) {
        return ajax({ url: url, type: 'POST', data: dados, success: sucesso });
    };
    window.$.get = function (url, dados, sucesso) {
        return ajax({ url: url, type: 'GET', data: dados, success: sucesso });
    };
    window.$.getJSON = function (url, dados, sucesso) {
        return ajax({ url: url, type: 'GET', data: dados, success: sucesso });
    };
})();
