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

    function preencher(d) {
        definir('idNomeMovimento', d.nomeMovimento);
        definir('idDataMovimento', d.dataMovimento);
        definir('idValor', d.valor);

        selecionar('idCategoria', d.categoriaValor || '');
        selecionar('idProprietario', d.idProprietario ?? '');
        selecionar('idContaInvest', d.idContaInvest ?? '');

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

    // Depois de salvar, o formulário é limpo: limpa também os avisos.
    form.addEventListener('reset', () => mostrarAvisos([]));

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
