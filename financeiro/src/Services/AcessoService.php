<?php 

namespace src\Services;

use MF\Security\Password;
use src\Models\SolicitarAcesso\SolicitarAcessoDAO;

class AcessoService {
    public function validacoesPreInsercao(object $model, object $obj_usuario, string|int|null $senha_confirmar): array
    {
        $status = true;
        $mensagem = '';

        if ($senha_confirmar !== null && $obj_usuario->senha != $senha_confirmar) {
            $status = false;
            $mensagem = 'As senhas não conferem.';
        }

        if (! empty($model->consultarUsuarioPorLogin($obj_usuario->login))) {
            $status = false;
            $mensagem = 'Por favor, escolher outro login.';
        }

        return ['result' => $status, 'mensagem' => $mensagem];
    }

    public function validacoesPreEdicao(object $model, object $obj_usuario, string|int|null $senha_confirmar): array
    {
        $status = true;
        $mensagem = '';

        if ($senha_confirmar !== null && $obj_usuario->senha != $senha_confirmar) {
            $status = false;
            $mensagem = 'As senhas não conferem.';
        }

        if (! empty($model->consultarUsuarioPorLoginDiferente($obj_usuario->login, $obj_usuario->idUsuario))) {
            $status = false;
            $mensagem = 'Por favor, escolher outro login.';
        }

        return ['result' => $status, 'mensagem' => $mensagem];
    }

    public function validarHashAcesso(object $model_usuario, object $obj_usuario): array
    {
        $status = true;
        $mensagem = '';

        $model_primeiro_acesso = new SolicitarAcessoDAO();

        $ret = $model_usuario->consultarSolicitarAcessoPorHash($obj_usuario->hash);

        if (! empty($ret)) {
            $status   = false;
            $mensagem = 'Hash de acesso inválido. Por favor, verificar o código informado.';
        }

        $ret = $model_primeiro_acesso->consultarSolicitarAcessoPorHash($obj_usuario->hash);

        if (empty($ret)) {
            return ['result' => false, 'mensagem' => 'Hash de acesso inválido. Por favor, verificar o código informado.'];
        }

        $nome = strtolower($ret[0]['nome']);
        $login = strtolower($ret[0]['login']);

        // $obj_usuario->senha aqui é a senha digitada (texto puro); a da solicitação está com hash.
        if ($nome != strtolower($obj_usuario->nome)
            || $login != strtolower($obj_usuario->login)
            || ! Password::verify($obj_usuario->senha, $ret[0]['senha'])
        ) {
            $status   = false;
            $mensagem = 'Hash de acesso inválido. Por favor, verificar o código informado.';
        }

        return ['result' => $status, 'mensagem' => $mensagem];
    }
}