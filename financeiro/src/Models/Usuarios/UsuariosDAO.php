<?php

namespace src\Models\Usuarios;

use MF\Model\Model;
use MF\Security\Password;

class UsuariosDAO extends Model {

    public function idUsuarioPorLoginSenha($params)
    {
        $login = (string) ($params['login'] ?? '');
        $senha = (string) ($params['senha'] ?? '');

        $query = 'SELECT usuarios.idUsuario, usuarios.idFamilia, usuarios.nivel, usuarios.senha FROM usuarios WHERE usuarios.login = ?';

		$candidatos = $this->sql_actions->executarQuery($query, [$login], false) ?: [];

        if (empty($candidatos)) {
            Password::verificacaoFalsa($senha);
            return false;
        }

        $dados = [];
        foreach ($candidatos as $usuario) {
            if (! Password::verify($senha, $usuario['senha'])) {
                continue;
            }

            // Senha antiga (MD5) ou hash desatualizado: regrava com hash moderno.
            if (Password::precisaRehash($usuario['senha'])) {
                $this->sql_actions->executarQuery(
                    'UPDATE usuarios SET senha = ? WHERE idUsuario = ?',
                    [Password::hash($senha), $usuario['idUsuario']],
                    false
                );
            }

            unset($usuario['senha']);
            $dados[] = $usuario;
        }

        if (count($dados) > 0) {
            return $dados;
        }

        return false;
    }

    public function detalhar($id)
    {
        $query = 'SELECT usuarios.* FROM usuarios WHERE usuarios.idUsuario = ?';

        $query_params[] = $id;

        $result = $this->sql_actions->executarQuery($query, $query_params);

        return $result;
    }

    public function buscarIdFamiliaUsuarioSemSeguranca(string|int $id_usuario) : string
    {
        $query = 'SELECT usuarios.idFamilia FROM usuarios INNER JOIN familias ON usuarios.idFamilia = familias.idFamilia WHERE usuarios.idUsuario = ?';

        $result = $this->sql_actions->executarQuery($query, [$id_usuario], false);

        return (string) isset($result[0]) ? $result[0]['idFamilia'] : '';
    }

    public function consultarUsuarioPorLogin(string $login) : array
    {
        $query = 'SELECT usuarios.* FROM usuarios WHERE usuarios.login = ?';

        $result = $this->sql_actions->executarQuery($query, [$login], false);

        return $result;
    }

    public function consultarUsuarioPorLoginDiferente(string $login, string|int $id_usuario) : array
    {
        $query = 'SELECT usuarios.* FROM usuarios WHERE usuarios.login = ? AND usuarios.idUsuario != ?';

        $result = $this->sql_actions->executarQuery($query, [$login, $id_usuario], false);

        return $result;
    }

    public function cadastrarUsuarioSemFamilia($data)
    {
        $arr_values = array();

		try {
			$table = UsuariosEntity::main_table;
			$query = "INSERT INTO $table (";

			foreach ($data as $k => $v)
				$query .= "$k, ";

			$query = rtrim($query, ', ') . ', idFamilia) ';

			$query .= 'VALUES (';

			foreach ($data as $k => $v) {
				$query .= '?, ';
				$arr_values[] = $v;
			}

            $query .= '?, ';
            $arr_values[] = 0;

			$query = rtrim($query, ', ') . ')';


			$result = $this->sql_actions->executarQuery($query, $arr_values, false);

			if ($result) {
				return array(
					'result' => $result
				);
			} else {
				throw new \Exception('Erro ao cadastrar.');
			}
		} catch (\Exception $e) {
			errorHandler(
				1, 
				$e->getMessage(),
				$e->getFile(),
				$e->getLine()
			);

			return array(
				'result'   => false,
				'mensagem' => $e->getMessage()
			);
		}
    }

    public function consultarSolicitarAcessoPorHash(string $hash) : array
    {
        $query = 'SELECT usuarios.* FROM usuarios WHERE usuarios.hash = ?';

        $result = $this->sql_actions->executarQuery($query, [$hash], false);

        return $result;
    }
};