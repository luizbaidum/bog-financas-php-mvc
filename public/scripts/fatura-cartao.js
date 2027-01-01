const FATURA_REAIS = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function faturaMostrar(el, texto, ok) {
    if (!el) { return; }
    el.textContent = texto; // textContent: mensagens nunca viram HTML
    el.className = (el.id === 'idFaturaStatus' ? 'mt-2 ' : 'ms-2 ') + (ok ? 'text-success' : 'text-danger');
}

async function faturaPostar(url, body) {
    const resposta = await fetch(url, { method: 'POST', body: body, headers: cabecalhosAjax() });

    if (tratarNaoAutorizado(resposta) || tratarProibido(resposta)) {
        return null;
    }

    return resposta;
}

// ---- sugere o mês pela data no nome do arquivo (ex.: ..._31122026.csv -> 2026-12)
const faturaArquivo = document.getElementById('idFaturaArquivo');
const faturaReferencia = document.getElementById('idFaturaReferencia');

if (faturaArquivo && faturaReferencia) {
    faturaArquivo.addEventListener('change', () => {
        const m = (faturaArquivo.files[0]?.name || '').match(/(\d{2})(\d{2})(\d{4})/);
        if (m && !faturaReferencia.value && +m[2] >= 1 && +m[2] <= 12) {
            faturaReferencia.value = `${m[3]}-${m[2]}`;
        }
    });
}

// ---- prévia
const faturaFormPrevia = document.getElementById('idFormFaturaPrevia');

if (faturaFormPrevia) {
    faturaFormPrevia.addEventListener('submit', async (e) => {
        e.preventDefault();
        const status = document.getElementById('idFaturaStatus');
        const destino = document.getElementById('idFaturaPrevia');
        const botao = document.getElementById('idBtnFaturaPrevia');

        botao.disabled = true;
        faturaMostrar(status, 'Lendo arquivo...', true);
        destino.innerHTML = '';

        try {
            const resposta = await faturaPostar(faturaFormPrevia.dataset.action, new FormData(faturaFormPrevia));
            if (!resposta) { return; }

            if ((resposta.headers.get('Content-Type') || '').includes('application/json')) {
                const json = await resposta.json();
                faturaMostrar(status, json.mensagem || 'Não foi possível ler o arquivo.', false);
                return;
            }

            destino.innerHTML = await resposta.text();
            faturaMostrar(status, '', true);
        } catch (erro) {
            faturaMostrar(status, 'Falha de conexão. Tente novamente.', false);
        } finally {
            botao.disabled = false;
        }
    });
}

// ---- total e contagem conforme linhas removidas
function faturaRecalcular() {
    const linhas = [...document.querySelectorAll('#idTabelaFaturaPrevia tbody tr')].filter(tr => tr.dataset.ja === '0');
    const total = linhas.reduce((s, tr) => s + parseFloat(tr.dataset.valor), 0);
    const botao = document.getElementById('idBtnFaturaSalvar');

    document.getElementById('idFaturaTotal').textContent = FATURA_REAIS.format(total);
    botao.textContent = `Salvar ${linhas.length} lançamento(s) novos`;
    botao.disabled = linhas.length === 0;
}

document.addEventListener('click', async (e) => {
    const remover = e.target.closest('.fatura-remover');
    if (remover) {
        remover.closest('tr').remove();
        faturaRecalcular();
        return;
    }

    // ---- salvar importação
    const salvar = e.target.closest('#idBtnFaturaSalvar');
    if (salvar) {
        const card = document.getElementById('idFaturaPreviaCard');
        const status = document.getElementById('idFaturaSalvarStatus');
        const itens = [...document.querySelectorAll('#idTabelaFaturaPrevia tbody tr')]
            .filter(tr => tr.dataset.ja === '0')
            .map(tr => ({
                data: tr.dataset.data,
                descricao: tr.dataset.descricao,
                valor: tr.dataset.valor,
                cartao: tr.dataset.cartao,
                tipoBanco: tr.dataset.tipoBanco,
                seq: tr.dataset.seq,
                idCategoria: tr.querySelector('.fatura-categoria').value
            }));

        const body = new FormData();
        body.append('referencia', card.dataset.referencia);
        body.append('itens', JSON.stringify(itens));

        salvar.disabled = true;
        faturaMostrar(status, 'Salvando...', true);

        try {
            const resposta = await faturaPostar(document.getElementById('idFaturaPrevia').dataset.urlSalvar, body);
            if (!resposta) { return; }

            const json = await resposta.json();
            faturaMostrar(status, json.mensagem || '', !!json.result);

            if (json.result && json.redirect) {
                setTimeout(() => { window.location.href = json.redirect; }, 800);
                return;
            }
        } catch (erro) {
            faturaMostrar(status, 'Falha de conexão. Tente novamente.', false);
        }

        salvar.disabled = false;
        return;
    }

    // ---- excluir fatura
    const excluir = e.target.closest('#idBtnFaturaExcluir');
    if (excluir) {
        if (!confirm('Excluir todos os lançamentos desta fatura? Você poderá importar de novo.')) { return; }

        const body = new FormData();
        body.append('referencia', excluir.dataset.referencia);

        try {
            const resposta = await faturaPostar(excluir.dataset.url, body);
            if (!resposta) { return; }

            const json = await resposta.json();
            alert(json.mensagem || '');
            if (json.result) { window.location.reload(); }
        } catch (erro) {
            alert('Falha de conexão. Tente novamente.');
        }
    }
});

// ---- trocar categoria de item já salvo
document.addEventListener('change', async (e) => {
    const select = e.target.closest('.fatura-categoria-salva');
    if (!select) { return; }

    const body = new FormData();
    body.append('idItem', select.dataset.id);
    body.append('idCategoria', select.value);

    select.disabled = true;

    try {
        const resposta = await faturaPostar(document.getElementById('idFaturaConsultaCard').dataset.urlCategoria, body);
        if (!resposta) { return; }

        const json = await resposta.json();
        if (!json.result) { alert(json.mensagem || 'Não foi possível salvar.'); }

        // Recarrega gráfico e tabela com a nova categoria.
        const form = document.querySelector('form[data-div="idFaturaConsulta"]');
        if (json.result && form) { $(form).trigger('submit'); return; }
    } catch (erro) {
        alert('Falha de conexão. Tente novamente.');
    }

    select.disabled = false;
});
