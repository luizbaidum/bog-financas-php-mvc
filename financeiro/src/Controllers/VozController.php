<?php

namespace src\Controllers;

use MF\Controller\Controller;
use MF\Model\Model;
use src\Models\Categorias\CategoriasEntity;
use src\Models\Investimentos\InvestimentosEntity;
use src\Models\Objetivos\ObjetivosEntity;
use src\Models\Proprietarios\ProprietariosEntity;
use src\Models\Voz\VozDAO;
use src\Services\VozService;

class VozController extends Controller {

    /**
     * Tela de lançamento por voz: caixa de texto (ditado do teclado) + o formulário de lançamento.
     */
    public function index()
    {
        $model = new Model();

        $this->view->settings = [
            'action'   => $this->index_route . '/cad-movimentos',
            'redirect' => $this->index_route . '/home',
            'title'    => 'Lançar por Voz',
        ];

        // Mesmos dados da tela de Movimentos (o formulário é o mesmo).
        $this->view->data['options_list'] = json_encode($model->selectAll(new ObjetivosEntity, [['finalizado', '=', 'F']], [], []));
        $this->view->data['categorias'] = $model->selectAll(new CategoriasEntity, [['status', '=', '1']], [], ['tipo' => 'ASC', 'categoria' => 'ASC']);
        $this->view->data['invests'] = $model->selectAll(new InvestimentosEntity, [['status', '=', '1']], [], ['nomeBanco' => 'ASC', 'tituloInvest' => 'ASC']);
        $this->view->data['lista_proprietarios'] = $model->selectAll(new ProprietariosEntity, [['status', '=', '1']], [], []);
        $this->view->data['movimento'] = null;
        $this->view->data['url_buscar_mov_mensal'] = $this->index_route . '/buscaMovMensal?buscar=';
        $this->view->data['div_buscar_mov_mensal'] = 'id-content-return';
        $this->view->data['titulo_card'] = 'Confirmação';

        $this->renderPage(
            conteudo: 'lancamento',
            base_interna: 'base_voz'
        );
    }

    /**
     * Recebe o texto falado (ditado no teclado) e devolve a sugestão de lançamento.
     * Só lê dados: quem grava é o /cad-movimentos, depois da confirmação do usuário.
     */
    public function interpretar()
    {
        if (!$this->isSetPost()) {
            $this->responderJson(false, 'Requisição inválida.');
        }

        $texto = trim((string) ($_POST['texto'] ?? ''));

        if ($texto === '') {
            $this->responderJson(false, 'Diga ou digite o lançamento.');
        }

        try {
            $dao = new VozDAO();

            $dados = (new VozService())->interpretar(
                $texto,
                $dao->palavras(),
                $dao->proprietarios(),
                $dao->categorias(),
                $dao->contas()
            );
        } catch (\Throwable $e) {
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível interpretar agora. Tente novamente.');
        }

        $this->responderJson(true, 'OK', ['dados' => $dados]);
    }
}
