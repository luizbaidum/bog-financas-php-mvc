/**
 * Tela "Palavras do Lançamento por Voz": envia as listas e mostra o que o servidor gravou.
 */
(function () {
    const form = document.getElementById('idFormPalavras');
    const status = document.getElementById('idStatusPalavras');
    const botao = document.getElementById('idBtnSalvarPalavras');

    if (!form) {
        return;
    }

    function mostrar(texto, ok) {
        // textContent: mensagens (que podem citar nomes de categorias) nunca viram HTML.
        status.textContent = texto;
        status.className = 'ms-2 ' + (ok ? 'text-success' : 'text-danger');
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        botao.disabled = true;
        mostrar('Salvando...', true);

        try {
            const resposta = await fetch(form.dataset.action, {
                method: 'POST',
                body: new FormData(form),
                headers: cabecalhosAjax()
            });

            if (tratarNaoAutorizado(resposta) || tratarProibido(resposta)) {
                return;
            }

            const json = await resposta.json();

            if (json.result && json.palavras) {
                // Mostra exatamente o que foi gravado (já sem acento, sem repetição).
                for (const tipo of ['cat', 'conta']) {
                    for (const [id, lista] of Object.entries(json.palavras[tipo] || {})) {
                        const campo = form.elements[`${tipo}[${id}]`];
                        if (campo) {
                            campo.value = lista;
                        }
                    }
                }
            }

            mostrar(json.mensagem || (json.result ? 'Salvo.' : 'Não foi possível salvar.'), !!json.result);
        } catch (erro) {
            mostrar('Falha de conexão. Tente novamente.', false);
        } finally {
            botao.disabled = false;
        }
    });
})();
