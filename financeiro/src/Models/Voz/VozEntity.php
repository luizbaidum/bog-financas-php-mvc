<?php

namespace src\Models\Voz;

use MF\Entity\Entity;

class VozEntity extends Entity {
    public const main_table = 'voz_palavras';

    public int $idPalavra;
    public string $palavra;
    public ?int $idCategoria = null;
    public ?int $idContaInvest = null;
    public ?string $descricao = null;
    public int $idFamilia;
}
