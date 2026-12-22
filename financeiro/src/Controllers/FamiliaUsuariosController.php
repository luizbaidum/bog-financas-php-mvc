<?php
namespace src\Controllers;

use Exception;
use MF\Controller\Controller;
use src\Models\Familia\FamiliaDAO;
use src\Models\Familia\FamiliaEntity;
use src\Models\Usuarios\UsuariosDAO;
use src\Models\Usuarios\UsuariosEntity;
use src\Services\AcessoService;

class FamiliaUsuariosController extends Controller {
    public function index()
    {
        $id_usuario = $_SESSION['user'];
        $id_familia = $_SESSION['id_familia'];

        $model_usuarios = new UsuariosDAO();

        $nome_familia = (new FamiliaDAO())->consultarNomeFamilia($id_familia);
        $is_gestor = $model_usuarios->detalhar($id_usuario)[0]['gestor'] == 'T' ? true : false;

        $select_id_familia = $model_usuarios->buscarIdFamiliaUsuarioSemSeguranca($id_usuario);

        if ($id_familia != $select_id_familia) {
            $this->renderNullPage();
            exit;
        }

        $this->view->settings = [
            'action'     => $this->index_route . '/cad-usuario',
            'redirect'   => $this->index_route . '/usuarios-index',
            'title'      => 'Família/Usuários',
            'is_gestor'  => $is_gestor,
            'edit'       => [
                'route' => $this->index_route . '/usuarios?action=edit'
            ]
        ];

        if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['idUsuario'])) {
            $id_usuario_editar = $_GET['idUsuario'];
            $usuario_editar = $model_usuarios->detalhar($id_usuario_editar);

            if (empty($usuario_editar)) {
                $this->renderNullPage();
                exit;
            }

            $this->view->settings['action'] = $this->index_route . '/edit-usuario';

            $this->view->data['usuario_editar'] = $usuario_editar[0];
        }

        $usuarios = (new UsuariosDAO())->selectAll(new UsuariosEntity, [], [], []);

        $this->view->data['lista_usuarios'] = $usuarios;
        $this->view->data['familia'] = $nome_familia;

        $this->renderPage(
            conteudo: 'usuarios'
        );
    }

    public function cadastrarUsuario()
    {
        $obj_usuario = new UsuariosEntity();
        $model_usuario = new UsuariosDAO();
        $service_acesso = new AcessoService();

        $obj_usuario->nome = $_POST['nome'];
        $obj_usuario->login = $_POST['login'];
        $obj_usuario->senha = md5($_POST['senha']);
        $senha_confirmar = md5($_POST['confirmaSenha']);

        $ret_validacao = $service_acesso->validacoesPreInsercao($model_usuario, $obj_usuario, $senha_confirmar);

        if ($ret_validacao['result'] == false) {
            $array_retorno = array(
                'result'   => false,
                'mensagem' => $ret_validacao['mensagem']
            );

            echo json_encode($array_retorno);
            exit;
        }

        $model_usuario->iniciarTransacao();

        try {
            $ret = $model_usuario->cadastrar(new UsuariosEntity, $obj_usuario);

            if (empty($ret)) {
                throw new Exception($this->msg_retorno_falha);
            }

            $array_retorno = array(
                'result'   => $ret['result'],
                'mensagem' => $this->msg_retorno_sucesso
            );

            $model_usuario->finalizarTransacao();

            echo json_encode($array_retorno);
            exit;
        } catch (Exception $e) {
            $array_retorno = array(
                'result'   => false,
                'mensagem' => $e->getMessage()
            );

            $model_usuario->cancelarTransacao();

            echo json_encode($array_retorno);
            exit;
        }
    }

    public function cadastrarFamilia()
    {
        $model_familia = new FamiliaDAO();
        $model_familia->iniciarTransacao();
        try {
            $id_usuario = $_SESSION['user'];

            $familia_obj = new FamiliaEntity();
            $familia_obj->nomeFamilia = $_POST['nomeFamilia'];

            $novo_id_familia = $model_familia->cadastrarFamilia(new FamiliaEntity, $familia_obj)['result'] ?? 0;

            $_SESSION['id_familia'] = $novo_id_familia;

            $ret = (new UsuariosDAO())->atualizar(
                new UsuariosEntity, 
                [
                    'idFamilia' => $novo_id_familia,
                    'gestor'    => 'T'
                ],
                ['idUsuario' =>  $id_usuario],
                false // usuário ainda está com idFamilia = 0; o WHERE é o próprio usuário da sessão
            );

            if (empty($ret['result'])) {
                throw new Exception($this->msg_retorno_falha);
            }

            $array_retorno = array(
                'result'   => $ret['result'],
                'mensagem' => $this->msg_retorno_sucesso
            );

            $model_familia->finalizarTransacao();

            echo json_encode($array_retorno);
            exit;
        } catch (Exception $e) {
            $array_retorno = array(
                'result'   => false,
                'mensagem' => $e->getMessage()
            );

            $model_familia->cancelarTransacao();

            echo json_encode($array_retorno);
            exit;
        }
    }

    public function editarUsuario()
    {
        $obj_usuario = new UsuariosEntity();
        $model_usuario = new UsuariosDAO();
        $service_acesso = new AcessoService();

        if ($this->isSetPost()) {
            $obj_usuario->idUsuario = $_POST['idUsuario'];
            $obj_usuario->nome = $_POST['nome'];
            $obj_usuario->login = $_POST['login'];

            $senha_confirmar = null;
            if ($_POST['senha'] != '') {
                $obj_usuario->senha = md5($_POST['senha']);
                $senha_confirmar    = md5($_POST['confirmaSenha']);
            }

            $ret_validacao = $service_acesso->validacoesPreEdicao($model_usuario, $obj_usuario, $senha_confirmar);

            if ($ret_validacao['result'] == false) {
                $array_retorno = array(
                    'result'   => false,
                    'mensagem' => $ret_validacao['mensagem']
                );

                echo json_encode($array_retorno);
                exit;
            }

            $model_usuario->iniciarTransacao();

            try {
                $item = [
                    'nome'  => $obj_usuario->nome,
                    'login' => $obj_usuario->login
                ];

                if (isset($obj_usuario->senha)) {
                    $item['senha'] = $obj_usuario->senha;
                }

                $ret = $model_usuario->atualizar(
                    new UsuariosEntity,
                    $item,
                    ['idUsuario' => $obj_usuario->idUsuario]
                );

                if (empty($ret)) {
                    throw new Exception($this->msg_retorno_falha);
                }

                $array_retorno = array(
                    'result'   => $ret['result'],
                    'mensagem' => 'Usuário editado com sucesso.'
                );

                $model_usuario->finalizarTransacao();

                echo json_encode($array_retorno);
                exit;
            } catch (Exception $e) {
                $array_retorno = array(
                    'result'   => false,
                    'mensagem' => 'Erro ao editar usuário .'
                );

                $model_usuario->cancelarTransacao();

                echo json_encode($array_retorno);
                exit;
            }
        }

        $this->renderPage(
            conteudo: 'usuarios'
        );
    }
}