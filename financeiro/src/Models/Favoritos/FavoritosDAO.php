<?php

namespace src\Models\Favoritos;

use MF\Model\Model;

/**
 * Itens favoritos do menu, por usuário (tabela menu_favoritos).
 */
class FavoritosDAO extends Model {

    /** Rotas favoritadas pelo usuário, na ordem em que foram marcadas. */
    public function rotas(int $id_usuario): array
    {
        $query = 'SELECT rota FROM menu_favoritos WHERE idUsuario = ? ORDER BY idFavorito';

        return array_column($this->sql_actions->executarQuery($query, [$id_usuario]), 'rota');
    }

    public function existe(int $id_usuario, string $rota): bool
    {
        $query = 'SELECT idFavorito FROM menu_favoritos WHERE idUsuario = ? AND rota = ?';

        return !empty($this->sql_actions->executarQuery($query, [$id_usuario, $rota]));
    }

    public function adicionar(int $id_usuario, string $rota): void
    {
        $query = 'INSERT IGNORE INTO menu_favoritos (idFamilia, idUsuario, rota) VALUES (?, ?, ?)';

        $this->sql_actions->executarQuery($query, [$this->sql_actions->getFamiliaAtual(), $id_usuario, $rota], false);
    }

    public function remover(int $id_usuario, string $rota): void
    {
        $query = 'DELETE FROM menu_favoritos WHERE idFamilia = ? AND idUsuario = ? AND rota = ?';

        $this->sql_actions->executarQuery($query, [$this->sql_actions->getFamiliaAtual(), $id_usuario, $rota], false);
    }
}
