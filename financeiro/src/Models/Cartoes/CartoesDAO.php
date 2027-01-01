<?php

namespace src\Models\Cartoes;

use MF\Model\Model;

/** Consultas em uma linha só (o escopo de família depende de "FROM tabela" e "WHERE" separados por espaço). */
class CartoesDAO extends Model {

    public function listar(): array
    {
        $query = 'SELECT cartoes.idCartao, cartoes.nomeCartao, cartoes.finalCartao, cartoes.status, proprietarios.proprietario FROM cartoes LEFT JOIN proprietarios ON proprietarios.idProprietario = cartoes.idProprietario WHERE 1 = 1 ORDER BY cartoes.nomeCartao, cartoes.finalCartao';

        return $this->sql_actions->executarQuery($query) ?: [];
    }

    public function proprietariosAtivos(): array
    {
        $query = "SELECT idProprietario, proprietario FROM proprietarios WHERE status = '1' ORDER BY proprietario";

        return $this->sql_actions->executarQuery($query) ?: [];
    }

    public function buscarPorFinal(string $final): ?array
    {
        $query = 'SELECT idCartao FROM cartoes WHERE finalCartao = ?';

        return $this->sql_actions->executarQuery($query, [$final])[0] ?? null;
    }
}
