<?php
namespace src\Controllers;

use Exception;
use MF\Controller\Controller;
use MF\Security\Password;
use src\Models\SolicitarAcesso\SolicitarAcessoEntity;
use src\Models\SolicitarAcesso\SolicitarAcessoDAO;
use src\Models\Usuarios\UsuariosDAO;
use src\Services\AcessoService;

class SolicitarAcessoController extends Controller {
    /**
     * Alfabeto sem caracteres ambíguos (sem 0/O, 1/I/L) para o código ser fácil de anotar e digitar.
     */
    private const ALFABETO_CODIGO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Código de acesso imprevisível no formato XXXX-XXXX-XXXX
     * (12 caracteres de um alfabeto de 31 ≈ 59 bits de aleatoriedade, gerados com random_int).
     */
    private function gerarCodigoAcesso(SolicitarAcessoDAO $model): string
    {
        $max = strlen(self::ALFABETO_CODIGO) - 1;

        for ($tentativa = 0; $tentativa < 5; $tentativa++) {
            $codigo = '';

            for ($i = 0; $i < 12; $i++) {
                $codigo .= self::ALFABETO_CODIGO[random_int(0, $max)];
            }

            $codigo = implode('-', str_split($codigo, 4));

            if (empty($model->consultarSolicitarAcessoPorHash($codigo))) {
                return $codigo;
            }
        }

        throw new Exception('Não foi possível gerar o código de acesso. Tente novamente.');
    }

    public function solicitarPrimeiroAcesso()
    {
        $obj_solicitar_acesso = new SolicitarAcessoEntity();
        $model_solicitar_acesso = new SolicitarAcessoDAO();
        $model_solicitar_acesso->iniciarTransacao();

        $obj_solicitar_acesso->nome = $_POST['nome'];
        $obj_solicitar_acesso->login = $_POST['login'];

        $senha_post = $_POST['senha'];
        $obj_solicitar_acesso->senha = Password::hash((string) $senha_post);

        $ret_validacao = (new AcessoService())->validacoesPreInsercao(
            (new UsuariosDAO()), $obj_solicitar_acesso, null
        );

        if ($ret_validacao['result'] == false) {
            $array_retorno = array(
                'result'   => false,
                'mensagem' => $ret_validacao['mensagem']
            );

            echo json_encode($array_retorno);
            exit;
        }

        $data_hora_atual = date('Y-m-d H:i:s');

        $obj_solicitar_acesso->dataHoraSolicitacao = $data_hora_atual;

        try {
            $obj_solicitar_acesso->hash = $this->gerarCodigoAcesso($model_solicitar_acesso);

            $ret = $model_solicitar_acesso->cadastrar($obj_solicitar_acesso, $obj_solicitar_acesso);

            $novo_id = $ret['result'];

            if ($novo_id < 1) {
                throw new Exception($this->msg_retorno_falha);
            }

            if (empty($ret)) {
                throw new Exception($this->msg_retorno_falha);
            }

            $array_retorno = array(
                'result'   => true,
                'mensagem' => 'Solicitação de acesso realizada com sucesso. <br> ANOTE O CÓDIGO PARA A PRÓXIMA ETAPA: ',
                'codigo'   => $obj_solicitar_acesso->hash
            );

            $model_solicitar_acesso->finalizarTransacao();

            echo json_encode($array_retorno);
            exit;
        } catch (Exception $e) {
            $array_retorno = array(
                'result'   => false,
                'mensagem' => $e->getMessage()
            );

            $model_solicitar_acesso->cancelarTransacao();

            echo json_encode($array_retorno);
            exit;
        }
    }

    public function index()
    {
        $this->view->settings = [
            'action'     => $this->index_route . '/cad-solicitar-acesso',
            'redirect'   => $this->index_route,
            'title'      => 'Solicitar Acesso'
        ];

        $this->renderPage(
            conteudo: 'solicitar_acesso'
        );
    }
}