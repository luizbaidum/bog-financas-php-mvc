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

    /** Contas ativas com nome legível (tela de gerenciar palavras). */
    public function contasComNome(): array
    {
        $query = "SELECT idContaInvest, tituloInvest, nomeBanco FROM contas_investimentos WHERE status = '1' ORDER BY nomeBanco, tituloInvest";

        return $this->sql_actions->executarQuery($query);
    }

    public function buscarPalavra(string $palavra): ?array
    {
        $query = 'SELECT idPalavra, idCategoria, idContaInvest FROM voz_palavras WHERE palavra = ?';

        return $this->sql_actions->executarQuery($query, [$palavra])[0] ?? null;
    }

    public function inserirPalavra(string $palavra, ?int $id_categoria, ?int $id_conta): void
    {
        $query = 'INSERT INTO voz_palavras (idFamilia, palavra, idCategoria, idContaInvest) VALUES (?, ?, ?, ?)';

        $this->sql_actions->executarQuery($query, [$this->familia(), $palavra, $id_categoria, $id_conta], false);
    }

    /** Move uma palavra (que era de categoria) para outra categoria. */
    public function moverPalavraParaCategoria(int $id_palavra, int $id_categoria): void
    {
        $query = 'UPDATE voz_palavras SET idCategoria = ? WHERE idPalavra = ? AND idFamilia = ? AND idContaInvest IS NULL';

        $this->sql_actions->executarQuery($query, [$id_categoria, $id_palavra, $this->familia()], false);
    }

    /**
     * Apaga as palavras de UM destino (categoria ou conta) da família atual.
     * Linhas com os dois destinos preenchidos não são tocadas.
     *
     * @param string $campo idCategoria ou idContaInvest
     */
    public function apagarPalavrasDoDestino(string $campo, int $id): void
    {
        $outro = $campo === 'idCategoria' ? 'idContaInvest' : 'idCategoria';

        if (!in_array($campo, ['idCategoria', 'idContaInvest'], true)) {
            throw new \InvalidArgumentException('Campo inválido.');
        }

        $query = "DELETE FROM voz_palavras WHERE idFamilia = ? AND $campo = ? AND $outro IS NULL";

        $this->sql_actions->executarQuery($query, [$this->familia(), $id], false);
    }

    private function familia(): int
    {
        return $this->sql_actions->getFamiliaAtual();
    }
}
