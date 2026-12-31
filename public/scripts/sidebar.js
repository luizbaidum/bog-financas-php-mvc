// Sidebar toggle for mobile
document.getElementById('sidebarToggle').addEventListener('click', function() {
    document.querySelector('.sidebar').classList.toggle('show');
    document.getElementById('sidebarBackdrop').classList.toggle('show');
});

// Close sidebar when clicking on backdrop
document.getElementById('sidebarBackdrop').addEventListener('click', function() {
    document.querySelector('.sidebar').classList.remove('show');
    this.classList.remove('show');
});

// Set current date
const now = new Date();
const options = { day: 'numeric', month: 'long', year: 'numeric' };
const formattedDate = now.toLocaleDateString('pt-BR', options);

document.getElementById('sidebarClose')?.addEventListener('click', function() {
    document.querySelector('.sidebar').classList.remove('show');
    document.getElementById('sidebarBackdrop').classList.remove('show');
});

document.addEventListener('DOMContentLoaded', function() {
    atualizarMenuAberto();
});

// Ensure only one accordion section is open at a time
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.sidebar .accordion-header').forEach(function(header) {
        header.addEventListener('click', function(event) {
            let targetSelector = header.getAttribute('data-bs-target');
            if (!targetSelector) return;
            let target = document.querySelector(targetSelector);

            // Close any other open accordion-content within the sidebar
            document.querySelectorAll('.sidebar .accordion-content.collapse.show').forEach(function(openEl) {
                if (openEl == target) return;
                let inst = bootstrap.Collapse.getInstance(openEl);
                if (inst) {
                    inst.hide();
                } else {
                    new bootstrap.Collapse(openEl, { toggle: false }).hide();
                }
            });
        });
    });
});

// ---------------------------------------------------------------- favoritos do menu
document.addEventListener('click', async function(event) {
    const botao = event.target.closest('.btn-favoritar');
    if (!botao) return;

    event.preventDefault();
    event.stopPropagation();

    if (botao.disabled) return;
    botao.disabled = true;

    const rota = botao.dataset.rota;
    const corpo = new FormData();
    corpo.append('rota', rota);

    try {
        const resposta = await fetch('menu-favoritar', {
            method: 'POST',
            body: corpo,
            headers: cabecalhosAjax()
        });

        if (tratarNaoAutorizado(resposta) || tratarProibido(resposta)) return;

        const retorno = await resposta.json();
        if (!retorno.result) {
            alert(retorno.mensagem);
            return;
        }

        atualizarFavoritoNoMenu(rota, retorno.favorito, botao);
    } catch (erro) {
        console.error(erro);
        alert('Não foi possível atualizar os favoritos.');
    } finally {
        botao.disabled = false;
    }
});

function marcarEstrela(botao, ativo) {
    botao.classList.toggle('ativo', ativo);
    botao.title = ativo ? 'Remover dos favoritos' : 'Adicionar aos favoritos';
    const estrela = botao.querySelector('.estrela');
    estrela.textContent = ativo ? '★' : '☆';
    estrela.className = 'estrela ' + (ativo ? 'text-warning' : 'text-muted');
}

function atualizarFavoritoNoMenu(rota, favorito, botao) {
    const lista = document.getElementById('listaFavoritos');
    const aviso = document.getElementById('semFavoritos');

    // estrelas dos grupos fixos e da própria lista de favoritos
    document.querySelectorAll('.btn-favoritar').forEach(function(b) {
        if (b.dataset.rota === rota) marcarEstrela(b, favorito);
    });

    if (!lista) return;

    if (!favorito) {
        lista.querySelectorAll('.menu-row').forEach(function(linha) {
            if (linha.dataset.rota === rota) linha.remove();
        });
    } else if (!lista.querySelector('.menu-row[data-rota="' + CSS.escape(rota) + '"]')) {
        const origem = botao.closest('.menu-row');
        const linha = origem.cloneNode(true);
        const rotulo = botao.dataset.titulo + ' (' + botao.dataset.grupo + ')';

        linha.querySelector('a').classList.add('fav-link');
        linha.querySelector('a span').textContent = rotulo;
        linha.dataset.rotulo = rotulo;

        // mantém a lista em ordem alfabética
        const existentes = Array.from(lista.querySelectorAll('.menu-row'));
        const proxima = existentes.find(function(l) {
            const r = l.dataset.rotulo || l.querySelector('a span').textContent;
            return r.localeCompare(rotulo, 'pt-BR', { sensitivity: 'base' }) > 0;
        });
        lista.insertBefore(linha, proxima || null);
    }

    if (aviso) aviso.hidden = lista.querySelectorAll('.menu-row').length > 0;
}
