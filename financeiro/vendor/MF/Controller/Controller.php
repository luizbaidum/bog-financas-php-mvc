<?php

namespace MF\Controller;

use src\Diretorio;

class Controller {

	public string $index_route = '';

    protected string $msg_retorno_falha = 'O cadastro não teve sucesso. Verifique os dados e tente novamente. Se o erro persistir, entre em contato com o suporte.';
    protected string $msg_retorno_sucesso = 'Cadastro realizado.';

	public function __construct(
		public $view = new \stdClass(),
		public string $empresa = 'LB Finanças',
	) {
		if (isset($_SERVER['HTTP_HOST'])) {

            $protocol = 'http://';

            if (isset($_SERVER['HTTPS']) 
                && ($_SERVER['HTTPS'] == 'on' || $_SERVER['HTTPS'] == 1) 
                || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) 
                && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https') {
                    $protocol = 'https://';
                }

            $this->index_route = $protocol . $_SERVER['HTTP_HOST'];
        }
	}

	protected function renderInModal($titulo, $conteudo)
	{
		$this->view->conteudo = $conteudo;
		$this->view->titulo = $titulo;

		ob_start();
			$this->carregarConteudo();
			$resultado = ob_get_contents();
		ob_end_clean();

		echo $resultado;
		exit;
	}

	protected function renderPage($conteudo, $base_interna = '', $extra = '')
	{
		$this->view->conteudo = $conteudo;
		$this->view->base_interna = $base_interna;
        $this->view->conteudo_extra = $extra;

		if ($this->isAjaxRequest()) {
			ob_start();

			include (Diretorio::diretorio . 'financeiro/vendor/MF/View/DataExtract.php');

			if ($base_interna == '') {
				$this->carregarConteudo();
				$resultado = ob_get_contents();
			} elseif ($base_interna != '' && file_exists(Diretorio::getDiretorio() . "/Views/Principais/$base_interna.phtml")) {
				require_once (Diretorio::getDiretorio() . "/Views/Principais/$base_interna.phtml");
				$resultado = ob_get_contents();
			} else {
				$this->renderNullPage();
				$resultado = ob_get_contents();
			}

			ob_end_clean();
			echo json_encode($resultado);
			exit;
		} else {
			require_once (Diretorio::getDiretorio() . '/Views/Principais/base_externa.phtml');
		}
	}

	protected function renderLoginPage()
	{
		require_once (Diretorio::getDiretorio() . '/Views/Principais/base_login.phtml');
	}

    protected function renderPrimeiraFamiliaPage()
	{
		require_once (Diretorio::getDiretorio() . '/Views/primeiroAcesso/primeira_familia.phtml');
	}

	public function renderNullPage()
	{
		require_once (Diretorio::getDiretorio() . '/Views/Principais/null_page.phtml');
	}

    /**
     * ID vindo do request: só inteiros positivos. Qualquer outra coisa vira 0 (inválido).
     */
    protected function paramId($valor): int
    {
        $valor = trim((string) (is_scalar($valor) ? $valor : ''));

        return ctype_digit($valor) ? (int) $valor : 0;
    }

    /**
     * Lista de IDs vinda do request (ex.: $_POST['itens']): só inteiros positivos, sem repetição.
     */
    protected function paramIds($lista): array
    {
        $ids = array_map(fn($v) => $this->paramId($v), (array) $lista);

        return array_values(array_unique(array_filter($ids, fn($id) => $id > 0)));
    }

    /**
     * Valor vindo do request que só pode assumir valores conhecidos (ex.: status '0'/'1').
     * Devolve null se não for um deles.
     */
    protected function paramEnum($valor, array $permitidos): ?string
    {
        $valor = is_scalar($valor) ? (string) $valor : '';

        return in_array($valor, $permitidos, true) ? $valor : null;
    }

    /**
     * Responde JSON no formato usado pelo front ({result, mensagem}) e encerra.
     */
    protected function responderJson(bool $result, string $mensagem, array $extra = []): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['result' => $result, 'mensagem' => $mensagem] + $extra);
        exit;
    }

	protected function isSetPost()
	{
		if (isset($_POST) && !empty($_POST))
			return true;

		return false;
	}

	public static function isAjaxRequest()
	{
		if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest')
			return true;

		return false;
	}

	protected function renderizarModalAlerta($titulo = '', $texto = '')
	{
		$this->view->titulo = $titulo;
		$this->view->texto = $texto;

		$this->contentModal();

		echo "<script>
				window.addEventListener('load', abrirModalAlerta);
				function abrirModalAlerta() {
					$('#id-modal-alerta').modal('show');
				}
			</script>";
	}

	protected function carregarConteudo()
	{
		$classe_atual = get_class($this);
		$classe_atual = str_replace('src\Controllers\\', '', $classe_atual);
		$classe_atual = str_replace('Controller', '', $classe_atual);
		$classe_atual = lcfirst($classe_atual);

		include (Diretorio::diretorio . 'financeiro/vendor/MF/View/DataExtract.php');
		require_once (Diretorio::getDiretorio() . '/Views/' . $classe_atual . '/' . $this->view->conteudo . '.phtml');
	}

    protected function carregarConteudoExtra()
	{
        if ($this->view->conteudo_extra != '') {
            $classe_atual = get_class($this);
            $classe_atual = str_replace('src\Controllers\\', '', $classe_atual);
            $classe_atual = str_replace('Controller', '', $classe_atual);
            $classe_atual = lcfirst($classe_atual);

            include (Diretorio::diretorio . 'financeiro/vendor/MF/View/DataExtract.php');
            require_once (Diretorio::getDiretorio() . '/Views/' . $classe_atual . '/' . $this->view->conteudo_extra . '.phtml');
        }
	}

	protected function carregarBaseInterna()
	{
		include (Diretorio::diretorio . 'financeiro/vendor/MF/View/DataExtract.php');
		require_once (Diretorio::getDiretorio() . '/Views/Principais/' . $this->view->base_interna . '.phtml');
	}

	protected function contentModal()
	{
		include (Diretorio::diretorio . 'financeiro/vendor/MF/View/DataExtract.php');
		require_once (Diretorio::getDiretorio() . '/Views/Principais/modal_alerta.phtml');
	}

    protected function renderSimple($conteudo)
	{
		$this->view->conteudo = $conteudo;

        ob_start();
            $this->carregarConteudo();
            $resultado = ob_get_contents();
        ob_end_clean();
        echo $resultado;
        exit;
	}

    protected function getMethods(string $archive_name, string $function = ''): ?array
    {
        $ds = DIRECTORY_SEPARATOR;
        $archive = require __DIR__ . $ds . '..' . $ds . 'Methods' . $ds . 'Metodos' . $archive_name . '.php';

        return $archive;
    }
}