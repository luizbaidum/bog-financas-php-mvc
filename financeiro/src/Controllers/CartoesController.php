<?php

namespace src\Controllers;

use MF\Controller\Controller;
use src\Models\Cartoes\CartoesDAO;
use src\Models\Cartoes\CartoesEntity;

class CartoesController extends Controller {

    public function cartoes()
    {
        $dao = new CartoesDAO();

        $this->view->settings = [
            'action'    => $this->index_route . '/cad-cartoes',
            'redirect'  => $this->index_route . '/cartoes',
            'title'     => 'Cadastro de Cartões',
            'extra_url' => $this->index_route . '/edit-status-cartao?id='
        ];

        $this->view->data['proprietarios'] = $dao->proprietariosAtivos();
        $this->view->data['todos_cartoes'] = $dao->listar();

        $this->renderPage(conteudo: 'cartoes', base_interna: 'base_cruds', extra: 'listagem_cartoes');
    }

    public function cadastrarCartoes()
    {
        if (!$this->isSetPost()) {
            $this->responderJson(false, 'Requisição inválida.');
        }

        $nome = trim(preg_replace('/\s+/', ' ', (string) ($_POST['nomeCartao'] ?? '')));
        $final = trim((string) ($_POST['finalCartao'] ?? ''));
        $id_prop = $this->paramId($_POST['idProprietario'] ?? '');

        if ($nome === '' || strlen($nome) > 60) {
            $this->responderJson(false, 'Informe o nome do cartão (até 60 caracteres).');
        }

        if (!preg_match('/^\d{4}$/', $final)) {
            $this->responderJson(false, 'O final do cartão deve ter 4 dígitos.');
        }

        $dao = new CartoesDAO();

        if (!in_array($id_prop, array_map(fn($p) => (int) $p['idProprietario'], $dao->proprietariosAtivos()), true)) {
            $this->responderJson(false, 'Selecione um proprietário válido.');
        }

        if ($dao->buscarPorFinal($final)) {
            $this->responderJson(false, 'Já existe um cartão com o final ' . $final . '.');
        }

        $dao->iniciarTransacao();

        try {
            $ret = $dao->cadastrar(new CartoesEntity, [
                'nomeCartao'     => $nome,
                'finalCartao'    => $final,
                'idProprietario' => $id_prop,
            ]);

            if (empty($ret['result'])) {
                throw new \RuntimeException('Falha ao cadastrar cartão.');
            }

            $dao->finalizarTransacao();
        } catch (\Throwable $e) {
            $dao->cancelarTransacao();
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, $this->msg_retorno_falha);
        }

        $this->responderJson(true, $this->msg_retorno_sucesso);
    }

    public function editarStatus()
    {
        $id = $this->paramId($_GET['id'] ?? '');
        $status = $this->paramEnum($_GET['status'] ?? '', ['0', '1']);

        if ($id <= 0 || $status === null) {
            $this->responderJson(false, 'Parâmetros inválidos.');
        }

        $dao = new CartoesDAO();
        $dao->iniciarTransacao();

        try {
            $dao->atualizar(new CartoesEntity, ['status' => $status], ['idCartao' => $id]);
            $dao->finalizarTransacao();
        } catch (\Throwable $e) {
            $dao->cancelarTransacao();
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível alterar o status.');
        }

        $this->responderJson(true, 'Status do cartão alterado com sucesso.');
    }
}
