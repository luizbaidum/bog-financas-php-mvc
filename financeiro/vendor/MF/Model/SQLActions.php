<?php

namespace MF\Model;

use Exception;
use PDO;
use src\Conexao;
use src\Controllers\PrimeiroAcessoController;
use src\Models\Usuarios\UsuariosDAO;

class SQLActions {
    private $family_user = null;
    private $bd = null;

    public function __construct(PDO $conexao)
    {
        $this->bd = $conexao;
    }

    private function getFamilyUser()
    {
        return $this->family_user;
    }

    private function setFamilyUser($family_user)
    {
        $this->family_user = $family_user;

        return $this->family_user;
    }

    private function defineFamilyUser()
    {
        try {
            if (!empty($_SESSION['user'])) {
                if (isset($_SESSION['id_familia']) && !empty($_SESSION['id_familia'])) {
                    $this->setFamilyUser($_SESSION['id_familia']);
                } else {
                    $ret_id_familia = (new UsuariosDAO())->buscarIdFamiliaUsuarioSemSeguranca($_SESSION['user']);

                    if (empty($ret_id_familia)) {
                        throw new Exception('idFamilia não encontrado.');
                    }

                    $_SESSION['id_familia'] = $ret_id_familia;
                    $this->setFamilyUser($ret_id_familia);
                }
            } else {
                $this->setFamilyUser(0);
            }

            return $this->getFamilyUser();

        } catch (Exception $e) {
            (new PrimeiroAcessoController())->primeiraFamilia();
            exit;
        }
    }

    /**
     * idFamilia do usuário logado (0 quando não há sessão).
     */
    public function getFamiliaAtual(): int
    {
        return (int) $this->defineFamilyUser();
    }

    /**
     * Colunas reais da tabela (cache por requisição).
     * Usado como allowlist de colunas e para saber se a tabela tem idFamilia.
     */
    public function getColunasTabela(string $table): array
    {
        static $cache = [];

        self::assertIdentifier($table);

        if (!isset($cache[$table])) {
            $stmt = $this->bd->query("SHOW COLUMNS FROM `$table`");
            $cache[$table] = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
        }

        return $cache[$table];
    }

    /**
     * Garante que um nome de tabela/coluna é um identificador SQL simples.
     */
    public static function assertIdentifier(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new Exception('Identificador SQL inválido: ' . $name);
        }

        return $name;
    }

    private function setWhereSecurity($operacao, $query)
    {
        $id_family = (int) $this->defineFamilyUser();

        if ($operacao == 'SELECT' || $operacao == 'SHOW') {
            try {
                $arr_query = explode(' ', $query);
                $from_key = array_search('FROM', $arr_query);
                $table = $arr_query[$from_key + 1];

                if ($from_key == false) {
                    throw new Exception('FROM clause not found.');
                }

                $where_key = array_search('WHERE', $arr_query);
                if ($where_key !== false) {
                    $id_into_where = " ($table.idFamilia = $id_family) AND ";
                    $arr_query[$where_key] .= $id_into_where;

                    $query = implode(' ', $arr_query);
                } else {
                    throw new Exception('WHERE clause not found.');
                }
            } catch (Exception $e) {
                errorHandler(
                    1, 
                    'Security fail: ' . $e->getMessage(),
                    $e->getFile(),
                    $e->getLine()
                );
            }
        }

        if ($operacao == 'INSERT') {
            $arr_query = explode(')', $query);

            $arr_query[0] .= ', idFamilia)';
            $arr_query[1] .= ', ' . $id_family . ')';

            $query = $arr_query[0] . $arr_query[1];
        }

        return $query;
    }

	public function executarQuery($query, $arr_values = [], $apply_security = true)
    {
        /**
         * remove 'enters' dados na string.
         */
        $query = trim(preg_replace('/\s\s+/', ' ', $query));

        $operacao = strtok($query, ' ');

        if ($apply_security) {
            $query = $this->setWhereSecurity($operacao, $query);
        }

        if ($this->bd == null) {
            throw new Exception('Conexão não iniciada.');
        }

        $stmt = $this->bd->prepare($query);

        try {
            if (!empty($arr_values))
                $stmt->execute($arr_values);
            else
                $stmt->execute();

            // $stmt->debugDumpParams();
            // exit;
            switch ($operacao) {
                case 'INSERT':
                    $result = $this->bd->lastInsertId();
                    break;
                case 'UPDATE':
                case 'DELETE':
                    $result = $stmt->rowCount();
                    break;
                case 'SELECT':
                case 'SHOW':
                    $retornar_select = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                    $result = $retornar_select;
                    break;
                default:
                    throw new Exception('Operação não reconhecida.');
            }

            return $result;
        } catch (Exception $e) {
            errorHandler(
				1,
				$e->getMessage(),
				$e->getFile(),
				$e->getLine()
			);

            $array_retorno = array(
                'result'   => false,
                'mensagem' => 'O banco de dados encontrou um erro. Por favor entrar em contato com o desenvolvedor.'
            );

            echo json_encode($array_retorno);
        }
    }
}