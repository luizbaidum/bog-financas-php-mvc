<?php

namespace src\Models\Cartoes;

use MF\Entity\Entity;

class CartoesEntity extends Entity {
    public const main_table = 'cartoes';

    public int $idCartao;
    public int $idFamilia;
    public string $nomeCartao;
    public string $finalCartao;
    public int $idProprietario;
    public string $status;
}
