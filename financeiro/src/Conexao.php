<?php

namespace src;

require __DIR__ . '/../../conn/ConfigConnection.php';

use ConfigConnection;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\BrowserConsoleHandler;

class Conexao {

	// Uma única conexão por requisição: todos os Models/DAOs (e Services) enxergam a mesma transação.
	private static ?\PDO $con = null;

	public function getDb()
	{
		try {
			if (self::$con === null) {
				self::$con = (new ConfigConnection())->getConnection();
			}

			return self::$con;
		} catch(\PDOException $e) {
			$logger = new Logger('log_conexao.txt');
			$logger->pushHandler(new BrowserConsoleHandler(Logger::ERROR));
			$logger->pushHandler(new StreamHandler(__DIR__ . '/log_conexao.txt', Logger::ERROR));
			$logger->error($e->getMessage());

			echo 'Atenção! Erro ao conectar-se ao Banco de Dados. Por favor, entrar em contato com o suporte';

			exit;
		}
	}
}