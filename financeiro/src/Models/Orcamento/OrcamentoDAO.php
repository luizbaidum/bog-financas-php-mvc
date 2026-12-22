<?php

namespace src\Models\Orcamento;

use MF\Model\Model;

class OrcamentoDAO extends Model {
    public function buscarMediasDespesas($year, $month)
    {
        $ano = $this->normalizarAno($year) ?? '';

        $where = "DATE_FORMAT(movimentos.dataMovimento, '%Y') = ?";
        $params = [$ano];
        $media = "(SUM(movimentos.valor) / MONTH(NOW())) AS valorOrcamento";
        if (!is_null($month) && $month != '') {
            $where = "DATE_FORMAT(movimentos.dataMovimento, '%Y-%m') = ?";
            $params = [$ano . '-' . ($this->normalizarMes($month) ?? 'invalido')];
            $media = "SUM(movimentos.valor) AS valorOrcamento";
        }

        $query = "SELECT movimentos.idCategoria,
                    $media,
                    categorias.categoria,
                    categorias.sinal,
                    movimentos.idProprietario,
                    proprietarios.proprietario
                    FROM movimentos
                    INNER JOIN categorias ON movimentos.idCategoria = categorias.idCategoria
                    INNER JOIN proprietarios ON proprietarios.idProprietario = movimentos.idProprietario
                    WHERE $where
                    GROUP BY movimentos.idProprietario, movimentos.idCategoria";

        $result = $this->sql_actions->executarQuery($query, $params);

        return $result;
    }

    public function orcamentosPorProprietario($year = '', $month = '')
    {
        $params = [];

        $where = 'WHERE ' . $this->condicaoAnoMes(
            'orcamentos.dataOrcamento', $year, $month, $params,
            '(MONTH(orcamentos.dataOrcamento) = MONTH(CURRENT_DATE()))',
            'orcamentos.dataOrcamento IS NOT NULL'
        );

        $query = "SELECT SUM(orcamentos.valor) AS totalOrcado, 
                            orcamentos.idProprietario,
                            categorias.idCategoria, 
                            categorias.categoria, 
                            categorias.tipo, 
                            MONTH(orcamentos.dataOrcamento) AS mesOrcado,
                            GROUP_CONCAT(orcamentos.idOrcamento SEPARATOR ',') AS idOrcamento,
                            proprietarios.proprietario
                    FROM orcamentos 
                    INNER JOIN categorias ON categorias.idCategoria = orcamentos.idCategoria
                    INNER JOIN proprietarios ON proprietarios.idProprietario = orcamentos.idProprietario
                    $where
                    GROUP BY orcamentos.idProprietario, orcamentos.idCategoria
                    ORDER BY totalOrcado DESC";

        $result = $this->sql_actions->executarQuery($query, $params);

        $ret = [];
        foreach ($result as $val) {
            $ret[] = $val;
        }

        return $ret;
    }
}