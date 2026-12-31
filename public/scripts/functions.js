const url_atual = window.location.href;
const pagina_atual = window.location.pathname;

/**
 * Sessão expirada/sem login: o servidor responde 401 nas requisições AJAX.
 * Retorna true quando tratou a resposta (redirecionando para o login).
 */
function tratarNaoAutorizado(response) {
    if (response.status === 401) {
        window.location.href = '/?erro=true';
        return true;
    }

    return false;
}

/**
 * Headers padrão das chamadas AJAX, incluindo o token CSRF impresso
 * em <meta name="csrf-token"> (o servidor recusa escrita sem ele).
 */
function cabecalhosAjax() {
    let meta = document.querySelector('meta[name="csrf-token"]');

    return {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': meta ? meta.getAttribute('content') : ''
    };
}

/**
 * Token CSRF recusado (403): mostra a mensagem do servidor.
 * Retorna true quando tratou a resposta.
 */
function tratarProibido(response) {
    if (response.status !== 403) {
        return false;
    }

    response.json()
        .then(resp => alert(resp.mensagem || 'Ação não permitida. Recarregue a página.'))
        .catch(() => alert('Ação não permitida. Recarregue a página.'));

    return true;
}

function requireAjaxOperation(user_options) {
    let default_options = {
        action: null,
        method: 'POST',
        data: null,
        redirect: false,
        callback: null,
        modal: false
    };

    let defined = Object.assign(default_options, user_options);

    startLoading();

    fetch(defined.action, {
        method: defined.method,
        body: defined.data,
        headers: cabecalhosAjax()
    })
    .then(response => {
        if (tratarNaoAutorizado(response)) {
            return;
        }

        if (!response.ok) {
            stopLoading();
            tratarProibido(response);
            return;
        }

        if (response.ok) {
            response.text()
            .then((text) => {
                let resposta = responseTreatment(text);

                stopLoading();

                if (resposta != undefined) {
                    if (defined.callback != null) {
                        window[defined.callback](resposta);
                    } else {
                        let texto = resposta.mensagem;
                        let titulo = 'Atenção!';
                        let id_modal_str = '#id-modal-conteudo';

                        if (!defined.modal || defined.modal == 'false') {
                            if (resposta.result || resposta.result == 'true') {
                                titulo = 'Sucesso!';
                                // Aviso para quem precisa reagir ao salvamento (lê o formulário ANTES do reset abaixo).
                                document.dispatchEvent(new CustomEvent('ajax:sucesso', {detail: {id_form: defined.id_form}}));
                                limparForm(defined.id_form);
                                limparMovMensalVinculado();
                                modalAlerta(titulo, texto);
                            } else {
                                modalAlerta(titulo, texto);
                            }

                            if ($(id_modal_str).hasClass('show')) {
                                $(id_modal_str).modal('hide');
                            }
                        } else {
                            $(id_modal_str + ' .modal-content .card').html(texto);
                        }
                    }
                }
            })
        }
    })
}

function requireAjaxRender(user_options) {
    let default_options = {
        action: null,
        method: 'POST',
        data: null,
        callback: null,
        modal: false,
        div_destino: undefined
    };

    let defined = Object.assign(default_options, user_options);

    fetch(defined.action, {
        method: defined.method,
        body: defined.data,
        headers: cabecalhosAjax()
    })
    .then(response => {
        if (tratarNaoAutorizado(response) || tratarProibido(response)) {
            return;
        }

        if (response.ok) {
            response.text()
            .then(text => {
                let html = text;

                if (defined.modal) {
                    $('#id-modal-conteudo .modal-content').html(html);
                    $('#id-modal-conteudo').modal('show'); 
                } else {
                    if (defined.div_destino == undefined) {

                    } else {
                        $(`#${defined.div_destino}`).html(html);
                    }
                }
            })
        }
    })
}

function responseTreatment(response_text) {
    let resposta = Object();

    resposta = response_text;

    try {
        if (typeof(JSON.parse(resposta)) == 'object') {
            resposta = JSON.parse(resposta);
        }
    } catch (error) {
        console.log(error);
        modalAlerta('Atenção!', 'Houve um erro na sua solicitação.');
        return;
    }

    return resposta;
}

function limparForm(id_form) {
    $(`#${id_form}`).trigger('reset');
}

function returnToHome() {
    let destino = window.location.origin;
    window.location = destino + '/home';
}

function modalAlerta(titulo, texto) {
    $('#id-modal-alerta .modal-title').text(titulo);
    $('#modal-alerta-conteudo').html(texto);

    $('#id-modal-alerta').modal('show');
}

function insertOptions(select_element, options, comparator) {
    options.forEach(function(item, value) {

        if (item.idContaInvest == comparator) {
            let value = item.idObj;
            let text = item.nomeObj;
            let opt = document.createElement('option');

            opt.value = value;
            opt.innerHTML = text;
            select_element.appendChild(opt);
        }
    })
}

function removeOptions(select_element) {
    let i, L = select_element.options.length - 1;

    for (i = L; i >= 0; i--) {
        if (select_element[i].value != '') {
            select_element.remove(i);
        }
    }
}

function deleteTr(botao) {
    let linha = botao.closest('tr');
    let tabela = linha.closest('table');

    tabela.deleteRow(linha.rowIndex);
}

function createPostData(formulario) {
    let post_data = new FormData();

    new FormData(formulario).forEach((value, key) => {
        post_data.append(key, value);
    });

    return post_data;
}

function confirmacao() {
    let r_confirmacao = confirm('Confirma exclusão?');
    return r_confirmacao;
}

function arraySelecteds() {

    let array_of_values = new FormData;

    $('input[name="selectedData[]"]:checked').each(function () {
        array_of_values.append('itens[]', this.value)
    });

    return array_of_values;
}

function limparMovMensalVinculado() {
    try {
        $('#idNomeMovimento').val('');
        $('#idValor').val('');
        $('#idCategoria').val('');
        $('#idProprietario').val('');

        $('#id-content-return').html('');
    } catch (error) {
        console.log('Error -> ' + error)
    }
}

function startLoading() {
    const loadingOverlay = document.getElementById('loadingOverlay');
    loadingOverlay.style.display = 'flex';

    document.addEventListener('click', preventClicks, true);
}

function stopLoading() {
    const loadingOverlay = document.getElementById('loadingOverlay');
    loadingOverlay.style.display = 'none';

    document.removeEventListener('click', preventClicks, true);
}

function preventClicks(event) {
    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();
}

function atualizarStatus(elemento_select) {
    let url = elemento_select.dataset.url;
    let novo_status = elemento_select.value

    requireAjaxOperation({
        action: url + '&status=' + novo_status
    })
}

function atualizarMenuAberto() {
    let href_atual = pagina_atual.replace('/', '');

    try {
        document.querySelectorAll('a.submenu-item:not(.fav-link)').forEach(link => {
            let link_path = link.getAttribute('href');

            if (link_path == href_atual) {
                link.classList.add('custom-active');

                let dropdown_atual = link.closest('.nav-item').querySelector('.accordion-header');
                dropdown_atual.setAttribute('aria-expanded', 'true');
                link.closest('.nav-item').querySelector('.accordion-content').classList.add('show');
            }
        });
    } catch (error) {
        console.error(error)
    }
}

function toggleAllCheckboxes(selectAllCheckbox) {
    const checkboxes = document.querySelectorAll('.data-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
}

function adicionarPeca(target) {
    const tbody = document.querySelector('#tabelaPecas tbody');
    const novaLinha = document.createElement('tr');
    const action = target.dataset.action;
    let div = target.dataset.div;
    let div_spliting = div.split('-');
    div = div_spliting[0] + '-' + div_spliting[1] + '-' + div_spliting[2] + '-' + (Number(tbody.querySelectorAll('tr').length))

    novaLinha.innerHTML = `
        <td>
            <input
                type="text"
                class="form-control formulario-padrao-input"
                name="nomePeca[]"
                placeholder="Nome da peça"
                data-action="${action}"
                data-div="${div}"
            >
            <div id="${div}">
                <input type="hidden" name="idPeca[]" value="">
            </div>
        </td>
        <td>
            <input type="text" class="form-control formulario-padrao-input numero-br" name="qtdPeca[]" placeholder="0,00">
        </td>
        <td>
            <input type="text" class="form-control formulario-padrao-input numero-br" name="valorPeca[]" placeholder="0,00">
        </td>
        <td>
        </td>
    `;

    tbody.appendChild(novaLinha);
}