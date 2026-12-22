<?php

namespace src\Models\SolicitarAcesso;

use MF\Model\Model;

class SolicitarAcessoDAO extends Model {
    public function consultarSolicitarAcessoPorHash(string $hash) : array
    {
        $query = 'SELECT solicitar_acesso.* FROM solicitar_acesso WHERE solicitar_acesso.hash = ?';

        $result = $this->sql_actions->executarQuery($query, [$hash], false);

        return $result;
    }

    /**
     * solicitar_acesso não pertence a uma família (o usuário ainda não está logado),
     * por isso o cadastro roda sempre sem a segurança de idFamilia.
     */
    public function cadastrar(object $entity, $data, $apply_security = false)
	{
		return parent::cadastrar($entity, $data, false);
	}
}
