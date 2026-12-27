<?php
namespace src\Controllers;

use MF\Controller\Controller;
use src\Models\Categorias\CategoriasDAO;
use src\Models\Categorias\CategoriasEntity;
use src\Models\Movimentos\MovimentosDAO;
use src\Models\Proprietarios\ProprietariosEntity;

class RelatorioDespesasController extends Controller {
    public function index()
    {
        $model_categorias = new CategoriasDAO();
        $model_movimentos = new MovimentosDAO();

        $this->view->settings = [
            'action'   => $this->index_route . '/relatorio-despesas-index',
            'redirect' => $this->index_route . '/relatorio-despesas-index',
            'title'    => 'Relatório de Despesas',
            'div'      => 'id-tabela-relatorio-despesas',
        ];

        if (isset($_POST) && !empty($_POST)) {
            if (empty($_POST['dataInicio']) || empty($_POST['dataFim'])) {
                $array_retorno = array(
					'result'   => false,
					'mensagem' => 'É obrigatório informar as datas de início e fim.',
				);

				echo json_encode($array_retorno);
                exit;
            }

            $this->view->data['relatorio'] = $model_movimentos->relatorioDespesas($_POST);
            $this->view->data['exibir_descricao'] = false;
            if ($_POST['tipoRelatorio'] == 'analitico') {
                $this->view->data['exibir_descricao'] = true;
            }
            $this->renderSimple('tabela_relat_despesas');
        }

        $this->view->data['lista_categoria'] = $model_categorias->selectAll(new CategoriasEntity(), [['status', '=', '1'], ['tipo', '=', 'D']], [], ['categoria' => 'ASC']);
        $this->view->data['lista_regularidade'] = ['F', 'V'];
        $this->view->data['lista_proprietarios'] = $model_categorias->selectAll(new ProprietariosEntity, [], [], []);

        $this->renderPage(
            conteudo: 'relatorio_despesas'
        );
    }
}