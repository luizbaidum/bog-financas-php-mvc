/**
 * Lançamento por voz.
 *
 * O texto vem do ditado do teclado do celular (funciona em qualquer navegador, inclusive o Brave).
 * O servidor só SUGERE os campos (/voz-interpretar); quem confirma e salva é o usuário,
 * pelo formulário de lançamento normal (/cad-movimentos).
 */
(function () {
    const form = document.getElementById('idform-crud');
    const texto = document.getElementById('idTextoVoz');
    const botao = document.getElementById('idBtnInterpretar');
    const avisos = document.getElementById('idAvisosVoz');

    if (!form || !texto || !botao) {
        return;
    }

    const campo = (id) => document.getElementById(id);

    function mostrarAvisos(lista) {
        avisos.replaceChildren();

        // textContent: o texto nunca é tratado como HTML.
        lista.forEach((msg) => {
            const li = document.createElement('li');
            li.textContent = msg;
            avisos.appendChild(li);
        });
    }

    function definir(id, valor) {
        const el = campo(id);
        if (el) {
            el.value = valor ?? '';
        }
    }

    /** Seleciona a opção de um <select>; se não existir, deixa em "Selecione". */
    function selecionar(id, valor) {
        const el = campo(id);
        if (!el) {
            return;
        }

        const existe = Array.from(el.options).some((o) => o.value === String(valor));
        el.value = existe ? String(valor) : '';
    }

    // ---------------------------------------------------------------- "lembrar esta palavra"

    const bloco = campo('idLembrarBloco');
    const caixaLembrar = campo('idLembrar');
    const campoPalavra = campo('idLembrarPalavra');
    const rotuloDestino = campo('idLembrarDestino');

    // O que a interpretação sugeriu: a oferta de "lembrar" só aparece se a palavra era
    // desconhecida ou se o usuário trocou a categoria sugerida.
    const sugestao = {interpretou: false, categoriaValor: '', reconheceu: false};

    function normalizarPalavra(s) {
        return s.toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9 +-]/g, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function ocultarLembrar() {
        bloco.classList.add('d-none');
        caixaLembrar.checked = false;
    }

    function atualizarLembrar() {
        const cat = campo('idCategoria');
        const opcao = cat.options[cat.selectedIndex];
        const rotulo = opcao ? opcao.textContent.trim() : '';
        const aplicacaoOuResgate = / - (A|RA)$/.test(rotulo);

        const mudou = sugestao.interpretou && (!sugestao.reconheceu || cat.value !== sugestao.categoriaValor);
        const mostrar = mudou && cat.value !== '' && !aplicacaoOuResgate;

        if (!mostrar) {
            ocultarLembrar();
            return;
        }

        if (bloco.classList.contains('d-none')) {
            caixaLembrar.checked = true;
            if (campoPalavra.value === '') {
                campoPalavra.value = normalizarPalavra(campo('idNomeMovimento').value);
            }
        }

        rotuloDestino.textContent = rotulo.replace(/ - (D|R)$/, '');
        bloco.classList.remove('d-none');
    }

    campo('idCategoria').addEventListener('change', atualizarLembrar);

    function preencher(d) {
        definir('idNomeMovimento', d.nomeMovimento);
        definir('idDataMovimento', d.dataMovimento);
        definir('idValor', d.valor);

        selecionar('idCategoria', d.categoriaValor || '');
        selecionar('idProprietario', d.idProprietario ?? '');
        selecionar('idContaInvest', d.idContaInvest ?? '');

        sugestao.interpretou = true;
        sugestao.categoriaValor = campo('idCategoria').value;
        sugestao.reconheceu = !!(d.reconhecido && d.reconhecido.categoria);
        campoPalavra.value = '';
        ocultarLembrar();

        // Faz a tela mostrar o campo de objetivo quando for aplicação/resgate (código já existente).
        campo('idCategoria').dispatchEvent(new Event('change', {bubbles: true}));

        mostrarAvisos(d.avisos || []);
        campo('idNomeMovimento').scrollIntoView({behavior: 'smooth', block: 'center'});
    }

    async function interpretar() {
        const frase = texto.value.trim();

        if (frase === '') {
            mostrarAvisos(['Diga ou digite o lançamento.']);
            return;
        }

        botao.disabled = true;

        try {
            const dados = new FormData();
            dados.append('texto', frase);

            const resposta = await fetch('/voz-interpretar', {
                method: 'POST',
                body: dados,
                headers: cabecalhosAjax()
            });

            if (tratarNaoAutorizado(resposta) || tratarProibido(resposta)) {
                return;
            }

            const json = await resposta.json();

            if (!json.result) {
                mostrarAvisos([json.mensagem || 'Não foi possível interpretar.']);
                return;
            }

            preencher(json.dados);
        } catch (erro) {
            mostrarAvisos(['Falha de conexão. Tente novamente.']);
        } finally {
            botao.disabled = false;
        }
    }

    botao.addEventListener('click', interpretar);

    // Enter interpreta (Shift+Enter quebra a linha).
    texto.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            interpretar();
        }
    });

    // Depois de salvar, o formulário é limpo: limpa também os avisos e a oferta de "lembrar".
    form.addEventListener('reset', () => {
        mostrarAvisos([]);
        sugestao.interpretou = false;
        campoPalavra.value = '';
        ocultarLembrar();
    });

    // Lançamento salvo com sucesso: se marcou "lembrar", grava a palavra.
    // (O evento é disparado por functions.js ANTES de o formulário ser limpo, então os valores ainda existem.)
    document.addEventListener('ajax:sucesso', (e) => {
        if (e.detail.id_form !== form.id) {
            return;
        }

        const palavra = campoPalavra.value.trim();
        const visivel = !bloco.classList.contains('d-none');
        const idCategoria = campo('idCategoria').value.split(' - ')[0];

        if (!visivel || !caixaLembrar.checked || palavra === '' || idCategoria === '') {
            return;
        }

        const dados = new FormData();
        dados.append('palavra', palavra);
        dados.append('idCategoria', idCategoria);

        fetch('/voz-lembrar', {method: 'POST', body: dados, headers: cabecalhosAjax()}).catch(() => {});
    });

    /**
     * Conferência antes de enviar. Roda ANTES do envio padrão (fase de captura) e o bloqueia
     * se algo estiver incoerente: aplicação/resgate precisa de conta; as demais não podem ter.
     */
    form.addEventListener('submit', (e) => {
        const cat = campo('idCategoria');
        const conta = campo('idContaInvest').value;
        const opcao = cat.options[cat.selectedIndex];
        const rotulo = opcao ? opcao.textContent.trim() : '';
        const investimento = / - (A|RA)$/.test(rotulo);

        let erro = '';

        if (cat.value === '') {
            erro = 'Por favor, selecionar categoria.';
        } else if (investimento && conta === '') {
            erro = 'Por favor, selecionar conta investimento.';
        } else if (!investimento && conta !== '') {
            erro = 'Por favor, limpar o campo Conta Invest, pois a categoria escolhida não necessita de conta investimento.';
        }

        if (erro !== '') {
            e.preventDefault();
            e.stopImmediatePropagation();
            modalAlerta('Atenção!', erro);
        }
    }, true);
})();
