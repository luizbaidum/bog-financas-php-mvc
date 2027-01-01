<?php

namespace src\Models\FaturaCartao;

use MF\Entity\Entity;

class FaturaCartaoEntity extends Entity {
    public const main_table = 'fatura_cartao';

    public int $idItem;
    public int $idFamilia;
    public string $referencia;
    public string $dataCompra;
    public string $descricao;
    public string $valor;
    public ?int $idCategoria = null;
    public ?string $cartaoFinal = null;
    public ?string $tipoBanco = null;
    public string $hashLinha;
}
