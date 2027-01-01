/**
 * Tela "Palavras do Lançamento por Voz": envia as listas e mostra o que o servidor gravou.
 */
const vozForm = document.getElementById('idFormPalavras');
const vozStatus = document.getElementById('idStatusPalavras');
const vozBotao = document.getElementById('idBtnSalvarPalavras');

function vozMostrar(texto, ok) {
    // textContent: mensagens (que podem citar nomes de categorias) nunca viram HTML.
    vozStatus.textContent = texto;
    vozStatus.className = 'ms-2 ' + (ok ? 'text-success' : 'text-danger');
}

if (vozForm) {
    vozForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        vozBotao.disabled = true;
        vozMostrar('Salvando...', true);

        try {
            const resposta = await fetch(vozForm.dataset.action, {
                method: 'POST',
                body: new FormData(vozForm),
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
                        const campo = vozForm.elements[`${tipo}[${id}]`];
                        if (campo) {
                            campo.value = lista;
                        }
                    }
                }
            }

            vozMostrar(json.mensagem || (json.result ? 'Salvo.' : 'Não foi possível salvar.'), !!json.result);
        } catch (erro) {
            vozMostrar('Falha de conexão. Tente novamente.', false);
        } finally {
            vozBotao.disabled = false;
        }
    });
}
