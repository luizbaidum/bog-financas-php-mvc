<?php

namespace src\Models\Favoritos;

use MF\Entity\Entity;

class FavoritosEntity extends Entity {
    public const main_table = 'menu_favoritos';

    public int $idFavorito;
    public int $idUsuario;
    public string $rota;
    public int $idFamilia;
}
