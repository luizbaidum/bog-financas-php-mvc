<?php

namespace src\Models\Voz;

use MF\Model\Model;

/**
 * Leituras usadas pelo lançamento por voz. Todas passam pelo escopo da família (idFamilia da sessão).
 *
 * Atenção: status é ENUM('0','1'); comparar com o número 1 selecionaria o valor errado. Use sempre '1'.
 */
class VozDAO extends Model {

    public function palavras(): array
    {
        $query = 'SELECT palavra, idCategoria, idContaInvest FROM voz_palavras WHERE 1 = 1';

        return $this->sql_actions->executarQuery($query);
    }

    public function categorias(): array
    {
        $query = "SELECT idCategoria, categoria, tipo, sinal FROM categorias WHERE status = '1'";

        return $this->sql_actions->executarQuery($query);
    }

    public function proprietarios(): array
    {
        $query = "SELECT idProprietario, proprietario FROM proprietarios WHERE status = '1' ORDER BY idProprietario";

        return $this->sql_actions->executarQuery($query);
    }

    public function contas(): array
    {
        $query = "SELECT idContaInvest, idProprietario FROM contas_investimentos WHERE status = '1'";

        return $this->sql_actions->executarQuery($query);
    }
}
