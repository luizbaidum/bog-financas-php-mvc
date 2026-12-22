<?php 

namespace MF\Model;

use DateTime;
use Exception;
use src\Models\Investimentos\InvestimentosEntity;
use src\Models\Objetivos\ObjetivosEntity;
use Throwable;
use src\Conexao;

class Model {

	protected DateTime $current_time;
    public array $arr_afetados = array();
    public array $arr_nao_afetados = array();
    private $con = null;
    protected SQLActions $sql_actions;

    public function __construct()
    {
        $this->con = (new Conexao())->getDb();
        $this->sql_actions = new SQLActions($this->con);
    }

    public function iniciarTransacao()
    {
        $this->con->beginTransaction();
    }

    public function finalizarTransacao()
    {
        $this->con->commit();
        $this->con = NULL;
    }

    public function cancelarTransacao()
    {
        $this->con->rollBack();
        $this->con = NULL;
    }

    /**
     * Ano de filtro vindo do request: só 4 dígitos. Qualquer outra coisa vira null ("não informado").
     */
    protected function normalizarAno($ano): ?string
    {
        $ano = trim((string) $ano);

        return preg_match('/^\d{4}$/', $ano) ? $ano : null;
    }

    /**
     * Mês de filtro vindo do request: 1..12 (devolvido como '01'..'12') ou 'Todos'.
     * Qualquer outra coisa vira null ("não informado").
     */
    protected function normalizarMes($mes): ?string
    {
        $mes = trim((string) $mes);

        if ($mes === 'Todos') {
            return 'Todos';
        }

        if (ctype_digit($mes) && (int) $mes >= 1 && (int) $mes <= 12) {
            return str_pad((string) (int) $mes, 2, '0', STR_PAD_LEFT);
        }

        return null;
    }

    /**
     * Condição de filtro por ano/mês com parâmetro, no padrão usado pelos DAOs:
     *  - mês vazio/inválido => $padrao (normalmente "mês corrente");
     *  - 'Todos'            => $todos;
     *  - '01'..'12'         => DATE_FORMAT($coluna, '%Y%m') = ?  (parâmetro: ano + mês).
     * $coluna é sempre um literal do código (ex.: 'movimentos.dataMovimento'), nunca input.
     */
    protected function condicaoAnoMes(string $coluna, $ano, $mes, array &$params, string $padrao, string $todos): string
    {
        $mes = $this->normalizarMes($mes);

        if ($mes === null) {
            return $padrao;
        }

        if ($mes === 'Todos') {
            return $todos;
        }

        $params[] = ($this->normalizarAno($ano) ?? '') . $mes;

        return "DATE_FORMAT($coluna, '%Y%m') = ?";
    }

    /**
     * Gera "?, ?, ?" para IN/NOT IN e empilha os valores em $params.
     * Com $int = true (padrão, para IDs), cada valor é convertido para inteiro.
     * Lista vazia gera "NULL" (IN (NULL) não combina com nada; NOT IN (NULL) também não — trate antes).
     */
    protected function placeholders(array $lista, array &$params, bool $int = true): string
    {
        $lista = array_values(array_filter($lista, fn($v) => $v !== '' && $v !== null));

        if (empty($lista)) {
            return 'NULL';
        }

        foreach ($lista as $v) {
            $params[] = $int ? (int) $v : $v;
        }

        return implode(', ', array_fill(0, count($lista), '?'));
    }

    /**
     * Mantém apenas chaves que são colunas reais da tabela (evita injeção via nome de coluna
     * e mass assignment). Com segurança ativa, idFamilia nunca pode vir dos dados.
     */
    protected function filtrarColunas(string $table, array|object $data, bool $apply_security): array
    {
        $colunas = $this->sql_actions->getColunasTabela($table);
        $filtrado = [];
        $descartadas = [];

        foreach ($data as $k => $v) {
            $k = (string) $k;

            if (!in_array($k, $colunas, true) || ($apply_security && strcasecmp($k, 'idFamilia') === 0)) {
                $descartadas[] = $k;
                continue;
            }

            $filtrado[$k] = $v;
        }

        if (!empty($descartadas)) {
            errorHandler(
                2,
                "Colunas descartadas em '$table': " . implode(', ', $descartadas),
                __FILE__,
                __LINE__
            );
        }

        return $filtrado;
    }

    /**
     * Valida a coluna usada em condições do selectAll.
     * Aceita: coluna, tabela.coluna, MONTH(coluna), YEAR(coluna), DATE(coluna).
     */
    protected function assertColunaCondicao(string $coluna): string
    {
        if (!preg_match('/^(?:(?:MONTH|YEAR|DATE)\((?:[A-Za-z_][A-Za-z0-9_]*\.)?[A-Za-z_][A-Za-z0-9_]*\)|(?:[A-Za-z_][A-Za-z0-9_]*\.)?[A-Za-z_][A-Za-z0-9_]*)$/i', $coluna)) {
            throw new Exception('Coluna inválida na condição: ' . $coluna);
        }

        return $coluna;
    }

    /**
     * Condição extra "AND idFamilia = ?" para UPDATE/DELETE, quando a tabela é por família.
     */
    protected function condicaoFamilia(string $table, array &$arr_values, bool $apply_security): string
    {
        if (!$apply_security || !in_array('idFamilia', $this->sql_actions->getColunasTabela($table), true)) {
            return '';
        }

        $arr_values[] = $this->sql_actions->getFamiliaAtual();

        return ' AND `idFamilia` = ?';
    }

	public function cadastrar(object $entity, $data, $apply_security = true)
	{
		$arr_values = array();

		try {
			$table = SQLActions::assertIdentifier($entity::main_table);
            $data = $this->filtrarColunas($table, $data, $apply_security);

            if (empty($data)) {
                throw new Exception("Nenhuma coluna válida para inserir em '$table'.");
            }

			$query = "INSERT INTO $table (";

			foreach ($data as $k => $v) {
                $query .= "`$k`, ";
            }

			$query = rtrim($query, ', ') . ')';

			$query .= 'VALUES (';

			foreach ($data as $k => $v) {
				$query .= '?, ';
				$arr_values[] = $v;
			}

			$query = rtrim($query, ', ') . ')';

			$result = $this->sql_actions->executarQuery($query, $arr_values, $apply_security);

			if ($result) {
				return array(
					'result' => $result
				);
			} else {
				throw new Exception('Erro ao cadastrar.');
			}
		} catch (Throwable $e) {
			errorHandler(
				1,
				$e->getMessage(),
				$e->getFile(),
				$e->getLine()
			);

			return array(
                'result' => false
            );
		}
	}

	public function atualizar(object $entity, array|object $values, array $where_condition, bool $apply_security = true)
	{
        $arr_values = array();

		try {
			$table = SQLActions::assertIdentifier($entity::main_table);
            $values = $this->filtrarColunas($table, $values, $apply_security);

            if (empty($values)) {
                throw new Exception("Nenhuma coluna válida para atualizar em '$table'.");
            }

			$query = "UPDATE $table SET ";

			foreach ($values as $k => $v) {
				$query .= "`$k` = ?, ";
				$arr_values[] = $v;
			}

			$query = rtrim($query, ', ');

			$where_column = SQLActions::assertIdentifier((string) array_key_first($where_condition));
			$arr_values[] = $where_condition[$where_column];

			$query .= " WHERE `$where_column` = ?";
            $query .= $this->condicaoFamilia($table, $arr_values, $apply_security);

			$result = $this->sql_actions->executarQuery($query, $arr_values, $apply_security);

			if ($result) {
				return array(
					'result' => $result
				);
			} else {
				throw new Exception('O processo de atualização foi realizado, mas não existem mudanças para atualizar.');
			}
		} catch (Exception $e) {
			errorHandler(
				1,
				$e->getMessage(),
				$e->getFile(),
				$e->getLine()
			);

			return array(
				'result'   => false,
				'mensagem' => $e->getMessage()
			);
		}
	}

	public function getAllColumns($entity_name)
    {
		$entity_ns = "src\Models\\" . $entity_name . "\\" . $entity_name . "Entity";
		$entity = new $entity_ns;

        $query = "SHOW COLUMNS FROM " . $entity::main_table;

        $result = $this->sql_actions->executarQuery($query);

        if (!empty($result)) {
            foreach ($result as $columns)
                $ret[] = $columns->Field;
        } else {
			throw new Exception("Erro ao buscar as infos da página. Entre em contato com o suporte.");
		}

        return $ret ?? [];
    }

	 //selectAll(action: "movimento", where_conditions: [['valor', '>', '15000']], group_conditions: ['tabela', 'coluna', 'tabela2', 'coluna2'], order_conditions: ['dataMovimento' => 'DESC']);
    /**
     * Valores SEMPRE vão por parâmetro (?). Informe o valor puro, sem aspas:
     * selectAll($entity, [['status', '=', '1'], ['valor', '>', 15000]], ['tabela', 'coluna'], ['dataMovimento' => 'DESC'], ['idCategoria' => [1, 2]]);
     */
	public function selectAll(object $entity, array $where_conditions = [], array $group_conditions = [], array $order_conditions = [], array $exceptions = [])
	{
        $operadores_validos = ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'IS NULL', 'IS NOT NULL'];

        $condicoes = [];
        $params = [];
		$group = '';
		$order = '';

		$table = SQLActions::assertIdentifier($entity::main_table);

        //column, condition, value. Ex.: ['coluna', '>', 1]
        foreach ($where_conditions as $part) {
            $coluna = $this->assertColunaCondicao((string) $part[0]);
            $operador = strtoupper(trim((string) $part[1]));

            if (!in_array($operador, $operadores_validos, true)) {
                throw new Exception('Operador inválido na condição: ' . $operador);
            }

            if ($operador === 'IS NULL' || $operador === 'IS NOT NULL') {
                $condicoes[] = "($coluna $operador)";
                continue;
            }

            if ($operador === 'IN' || $operador === 'NOT IN') {
                $lista = array_values((array) ($part[2] ?? []));

                if (empty($lista)) {
                    // IN () vazio: nada combina; NOT IN () vazio: tudo combina.
                    $condicoes[] = $operador === 'IN' ? '(1 = 0)' : '(1 = 1)';
                    continue;
                }

                $condicoes[] = "($coluna $operador (" . implode(', ', array_fill(0, count($lista), '?')) . '))';
                array_push($params, ...$lista);
                continue;
            }

            $condicoes[] = "($coluna $operador ?)";
            $params[] = $part[2] ?? null;
        }

        // ['chave' => ['valor1', 'valor2'], 'chave2' => ['valor1', 'valor2']]
        foreach ($exceptions as $coluna => $lista) {
            $coluna = $this->assertColunaCondicao((string) $coluna);
            $lista = array_values((array) $lista);

            if (empty($lista)) {
                continue;
            }

            $condicoes[] = "($coluna NOT IN (" . implode(', ', array_fill(0, count($lista), '?')) . '))';
            array_push($params, ...$lista);
        }

        $where = empty($condicoes) ? 'WHERE 0 = 0' : 'WHERE ' . implode(' AND ', $condicoes);

		if (! empty($group_conditions)) {
            $partes = [];
			$total = count($group_conditions);

			for ($i = 0; $i < $total; $i += 2) {
				$partes[] = SQLActions::assertIdentifier((string) $group_conditions[$i]) . '.'
                    . SQLActions::assertIdentifier((string) ($group_conditions[$i + 1] ?? ''));
            }

			$group = 'GROUP BY ' . implode(', ', $partes);
		}

		if (! empty($order_conditions)) {
            $partes = [];

			foreach ($order_conditions as $column => $cond) {
                $direcao = strtoupper(trim((string) $cond));

                if ($direcao !== 'ASC' && $direcao !== 'DESC') {
                    throw new Exception('Direção de ordenação inválida: ' . $cond);
                }

				$partes[] = $this->assertColunaCondicao((string) $column) . ' ' . $direcao;
            }

			$order = 'ORDER BY ' . implode(', ', $partes);
		}

		$query = "SELECT $table.* FROM $table $where $group $order";

        return $this->sql_actions->executarQuery($query, $params);
	}

	public function getSaldoAtual(object $entity, $id_where)
    {
        $table = $entity::main_table;

        switch (true) {
            case $entity instanceof InvestimentosEntity:
                $column = 'idContaInvest';
                break;
            case $entity instanceof ObjetivosEntity:
                $column = 'idObj';
                break;
        }

        $arr_values = array();

        $query = "SELECT $table.saldoAtual FROM $table WHERE $table.$column = ?";

        $arr_values[] = $id_where;

		$result = $this->sql_actions->executarQuery($query, $arr_values);

        return $result[0]['saldoAtual'] ?? 0;
    }

    public function delete(object $entity, string $field, string | int $id, bool $apply_security = true)
    {
        $arr_values = array();
        $table = SQLActions::assertIdentifier($entity::main_table);
        $field = SQLActions::assertIdentifier($field);

        $query = "DELETE FROM `$table` WHERE `$field` = ?";
        $arr_values[] = $id;
        $query .= $this->condicaoFamilia($table, $arr_values, $apply_security);

		$result = $this->sql_actions->executarQuery($query, $arr_values, $apply_security);

        return $result;
    }
}