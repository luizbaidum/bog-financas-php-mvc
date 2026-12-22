<?php
namespace src\Controllers;

use Exception;
use MF\Controller\Controller;
use MF\Security\Password;
use src\Models\Familia\FamiliaDAO;
use src\Models\Familia\FamiliaEntity;
use src\Models\Usuarios\UsuariosDAO;
use src\Models\Usuarios\UsuariosEntity;
use src\Services\AcessoService;

class FamiliaUsuariosController extends Controller {
    /**
     * O usuário logado é gestor da família? Consulta o banco (não confia na sessão).
     */
    private function usuarioLogadoEhGestor(UsuariosDAO $model_usuarios): bool
    {
        $usuario = $model_usuarios->detalhar($_SESSION['user'] ?? 0);

        return ($usuario[0]['gestor'] ?? 'F') === 'T';
    }

    /**
     * Pode editar o usuário alvo? Gestor edita qualquer usuário da própria família;
     * os demais só a si mesmos. detalhar() já filtra pela família da sessão.
     */
    private function podeEditarUsuario(UsuariosDAO $model_usuarios, int $id_alvo): bool
    {
        if ($id_alvo <= 0 || empty($model_usuarios->detalhar($id_alvo))) {
            return false;
        }

        return $id_alvo === (int) ($_SESSION['user'] ?? 0) || $this->usuarioLogadoEhGestor($model_usuarios);
    }

    public function index()
    {
        $id_usuario = $_SESSION['user'];
        $id_familia = $_SESSION['id_familia'];

        $model_usuarios = new UsuariosDAO();

        $nome_familia = (new FamiliaDAO())->consultarNomeFamilia($id_familia);
        $is_gestor = $this->usuarioLogadoEhGestor($model_usuarios);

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
                'route' => $this->index_route . '/usuarios-index?action=edit'
            ]
        ];

        if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['idUsuario'])) {
            $id_usuario_editar = $this->paramId($_GET['idUsuario']);

            if (! $this->podeEditarUsuario($model_usuarios, $id_usuario_editar)) {
                $this->renderNullPage();
                exit;
            }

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

        if (! $this->usuarioLogadoEhGestor($model_usuario)) {
            $this->responderJson(false, 'Apenas o gestor da família pode cadastrar usuários.');
        }

        $obj_usuario->nome = $_POST['nome'];
        $obj_usuario->login = $_POST['login'];
        // Texto puro só durante as validações; o hash é gerado logo antes de gravar.
        $obj_usuario->senha = (string) $_POST['senha'];
        $senha_confirmar = (string) $_POST['confirmaSenha'];

        $ret_validacao = $service_acesso->validacoesPreInsercao($model_usuario, $obj_usuario, $senha_confirmar);

        if ($ret_validacao['result'] == false) {
            $array_retorno = array(
                'result'   => false,
                'mensagem' => $ret_validacao['mensagem']
            );

            echo json_encode($array_retorno);
            exit;
        }

        $obj_usuario->senha = Password::hash($obj_usuario->senha);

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
        $id_usuario = $_SESSION['user'];

        // Só quem ainda não tem família pode criar uma (fluxo de primeiro acesso).
        if (! empty($_SESSION['id_familia']) || (new UsuariosDAO())->buscarIdFamiliaUsuarioSemSeguranca($id_usuario) !== '') {
            $this->responderJson(false, 'Você já pertence a uma família.');
        }

        $model_familia = new FamiliaDAO();
        $model_familia->iniciarTransacao();
        try {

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
            $id_alvo = $this->paramId($_POST['idUsuario'] ?? '');

            if (! $this->podeEditarUsuario($model_usuario, $id_alvo)) {
                $this->responderJson(false, 'Você não tem permissão para editar este usuário.');
            }

            $obj_usuario->idUsuario = $id_alvo;
            $obj_usuario->nome = $_POST['nome'];
            $obj_usuario->login = $_POST['login'];

            $senha_confirmar = null;
            if ($_POST['senha'] != '') {
                // Texto puro só durante as validações; o hash é gerado logo antes de gravar.
                $obj_usuario->senha = (string) $_POST['senha'];
                $senha_confirmar    = (string) $_POST['confirmaSenha'];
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

            if (isset($obj_usuario->senha)) {
                $obj_usuario->senha = Password::hash($obj_usuario->senha);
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