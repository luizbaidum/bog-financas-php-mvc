<?php

namespace src\Models\Investimentos;

use MF\Model\Model;

class InvestimentosDAO extends Model {

    public function getSaldosIniciais()
    {
        $query = "SELECT contas_investimentos.saldoInicial, contas_investimentos.dataInicio, contas_investimentos.idContaInvest
                  FROM contas_investimentos
                  WHERE contas_investimentos.dataInicio IS NOT NULL AND contas_investimentos.status = '1'
                  ORDER BY contas_investimentos.idContaInvest ASC";

        $result = $this->sql_actions->executarQuery($query);

        if (count($result) > 0) {
            return $result;
        }

        return [];
    }

    public function consultarExtrato($filtro)
    {
        $ano = $this->normalizarAno($filtro['extratoAno'] ?? '');
        $mes = $this->normalizarMes($filtro['extratoMes'] ?? '');
        $invest = $filtro['extratoInvest'] ?? '';
        $acao = $filtro['acaoInvest'] ?? '';
        $proprietario = $filtro['idProprietario'] ?? '';
        $desconsiderar = (array) ($filtro['desconsiderarInvest'] ?? []);
        $proprietarioMovimento = $filtro['idProprietarioMov'] ?? '';

        $params = [];

        if ($mes === null) {
            // Sem mês: últimos ~90 dias até hoje (ou até o fim do ano escolhido).
            if ($ano === null || $ano == date('Y')) {
                $hoje = date('Y-m-d');
            } else {
                $hoje = "$ano-12-31";
            }

            $data_create = date_create($hoje);
            date_sub($data_create, date_interval_create_from_date_string('90 days'));

            $where = ' AND `rendimentos`.`dataRendimento` BETWEEN ? AND ?';
            array_push($params, date_format($data_create, 'Y-m-01'), $hoje);
        } elseif ($mes === 'Todos') {
            $where = " AND DATE_FORMAT(`rendimentos`.`dataRendimento`, '%Y') = ?";
            $params[] = $ano ?? '';
        } else {
            $where = " AND DATE_FORMAT(`rendimentos`.`dataRendimento`, '%Y%m') = ?";
            $params[] = ($ano ?? '') . $mes;
        }

        if ($invest != '') {
            $where .= ' AND `rendimentos`.`idContaInvest` = ?';
            $params[] = $invest;
        }

        if ($acao != '') {
            $where .= ' AND `rendimentos`.`tipo` = ?';
            $params[] = $acao;
        }

        if ($proprietario != '') {
            $where .= ' AND `contas_investimentos`.`idProprietario` = ?';
            $params[] = $proprietario;
        }

        if ($proprietarioMovimento != '') {
            $where .= ' AND `movimentos`.`idProprietario` = ?';
            $params[] = $proprietarioMovimento;
        }

        if (! empty(array_filter($desconsiderar, fn($v) => $v !== '' && $v !== null))) {
            $where .= ' AND `rendimentos`.`idContaInvest` NOT IN (' . $this->placeholders($desconsiderar, $params) . ')';
        }

        $query = "SELECT `rendimentos`.*,
                CONCAT(`contas_investimentos`.`nomeBanco`, ' - ', `contas_investimentos`.`tituloInvest`) AS conta,
                CONCAT(objetivos_invest.idObj, ' - ', nomeObj) AS objetivo,
                `movimentos`.idProprietario AS idPropMov,
                `contas_investimentos`.idProprietario AS idPropConta,
                `propConta`.proprietario AS proprietarioConta,
                `propMov`.proprietario AS proprietarioMov
                FROM `rendimentos`
                INNER JOIN `contas_investimentos` ON `rendimentos`.`idContaInvest` = `contas_investimentos`.`idContaInvest`
                LEFT JOIN `movimentos` ON `movimentos`.idMovimento = `rendimentos`.idMovimento
                INNER JOIN `proprietarios` propConta ON `propConta`.`idProprietario` = `contas_investimentos`.`idProprietario`
                LEFT JOIN objetivos_invest ON objetivos_invest.idObj = rendimentos.idObj
                LEFT JOIN `proprietarios` propMov ON `propMov`.`idProprietario` = `movimentos`.`idProprietario`
                WHERE `rendimentos`.`idRendimento` > 0 $where
                ORDER BY `rendimentos`.`dataRendimento` DESC";

        $result = $this->sql_actions->executarQuery($query, $params);

        if (count($result) > 0) {
            return $result;
        }

        return [];
    }

    public function getAllContas($only_actives = false)
    {
        $where = '';
        if ($only_actives) {
            $where = ' AND contas_investimentos.status = "1" ';
        }

        $query = "SELECT contas_investimentos.*, proprietarios.proprietario FROM contas_investimentos INNER JOIN proprietarios ON proprietarios.idProprietario = contas_investimentos.idProprietario WHERE contas_investimentos.idContaInvest > 0 $where ORDER BY contas_investimentos.nomeBanco, contas_investimentos.idProprietario , contas_investimentos.tituloInvest";

        $result = $this->sql_actions->executarQuery($query);

        if (count($result) > 0) {
            return $result;
        }

        return [];
    }

    public function buscarSaldoAtualTotal()
    {
        $query = "SELECT SUM(contas_investimentos.saldoAtual) AS total FROM contas_investimentos WHERE contas_investimentos.status = '1'";

        $result = $this->sql_actions->executarQuery($query);

        if (count($result) > 0) {
            return $result[0]['total'];
        }

        return 0;
    }
}