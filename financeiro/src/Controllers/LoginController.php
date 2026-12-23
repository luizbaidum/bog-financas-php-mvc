<?php

namespace src\Controllers;

use MF\API\GitHub;
use MF\Controller\Controller;
use MF\Security\Csrf;
use MF\Security\Sessao;
use src\Models\Usuarios\UsuariosDAO;

class LoginController extends Controller {

    private bool $ok_get_github = false;

    public function telaLogin()
    {
        $this->view->settings = [
            'action'               => $this->index_route . '/login',
            'title'                => 'Login - Bog Finanças',
            'url_primeiro_acesso'  => $this->index_route . '/primeiro-acesso',
            'url_solicitar_acesso' => $this->index_route . '/solicitar-acesso-index'
        ];

        $git_hub_infos = $this->getGitHubInfos();

        $this->view->settings['sys_version'] = $git_hub_infos['sys_version'];
        $this->view->settings['sys_version_msg'] = $git_hub_infos['release_name'];
        $this->view->settings['ok_get_github'] = $this->ok_get_github;

        // Não encerra a sessão aqui: quem chega sem login (ou com a página expirada) é
        // mandado para "/", e o token CSRF da sessão precisa continuar o mesmo.
        $this->definirMensagemLogin();

        $this->renderLoginPage();
    }

    /**
     * Mensagem exibida na tela de login conforme o motivo do redirecionamento.
     */
    private function definirMensagemLogin(): void
    {
        $mensagens = [
            'erro'      => 'Faça login primeiro.',
            'logout'    => 'Você está desconectado.',
            'expirado'  => 'A página expirou. Faça login novamente.',
            'incorrect' => 'Usuário e/ou senha incorreto(s).',
        ];

        foreach ($mensagens as $param => $mensagem) {
            if (isset($_GET[$param])) {
                $this->view->data['mensagem'] = $mensagem;
            }
        }
    }

    public function executarLogin()
    {
        if ($this->isSetPost()) {
            try {
                if (!empty($_POST['login']) && !empty($_POST['senha'])) {

                    $_SESSION['logado'] = false;

                    $model_usuarios = new UsuariosDAO();
                    $logon = $model_usuarios->idUsuarioPorLoginSenha($_POST);

                    if (!$logon) {
                        $_GET['incorrect'] = 'true';
                        $this->logout();
                    }

                    if (count($logon) > 1) {
                        $this->view->data['mensagem'] = 'Erro ao realizar login. Favor entrar em contato com suporte.';
                        $this->renderNullPage();
                        exit;
                    }

                    if (!empty($logon) && count($logon) == 1) {
                        // ID de sessão novo a cada login: impede fixação de sessão.
                        Sessao::regenerar();
                        Csrf::renovar();

                        $_SESSION['user'] = $logon[0]['idUsuario'];
                        $_SESSION['nivel'] = $logon[0]['nivel'];
                        $_SESSION['id_familia'] = $logon[0]['idFamilia'];
                        $_SESSION['logado'] = true;

                        header('Location: /home');
                        exit;
                    } else {
                        $this->renderizarModalAlerta('Atenção!', 'Usuário ou senha incorretos.');
                    }
                } else {
                    $this->renderizarModalAlerta('Atenção!', 'Usuário ou senha incorretos.');
                }
            } catch (\Exception $e) {
                $array_retorno = array(
					'result' => false,
					'mensagem' => $e->getMessage(),
				);

				echo json_encode($array_retorno);
            }
        }
    }

    public function logout()
    {
        Sessao::encerrar();

        $this->definirMensagemLogin();

        $this->view->settings['action'] = '/login';
        $this->view->settings['url_primeiro_acesso'] = $this->index_route . '/primeiro-acesso';
        $this->view->settings['url_solicitar_acesso'] = $this->index_route . '/solicitar-acesso-index';

        $git_hub_infos = $this->getGitHubInfos();

        $this->view->settings['sys_version'] = $git_hub_infos['sys_version'];
        $this->view->settings['sys_version_msg'] = $git_hub_infos['release_name'];
        $this->view->settings['ok_get_github'] = $this->ok_get_github;

        $this->renderLoginPage();
        exit;
    }

    private function getGitHubInfos()
    {
        $ret = [];

        if ($this->ok_get_github) {
            $get_tag = (new GitHub())->getRepoRelease();
        }

        $ret['sys_version'] = '';
        $ret['release_name'] = '';
        if (isset($get_tag) && ($get_tag['status'] == '200' || $get_tag['status'] == '201')) {
            $ret['sys_version'] = $get_tag['tag'];
            $ret['release_name'] = $get_tag['name'];
        }

        return $ret;
    }
}