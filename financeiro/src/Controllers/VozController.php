<?php

namespace src\Controllers;

use MF\Controller\Controller;
use MF\Model\Model;
use src\Models\Categorias\CategoriasEntity;
use src\Models\Investimentos\InvestimentosEntity;
use src\Models\Objetivos\ObjetivosEntity;
use src\Models\Proprietarios\ProprietariosEntity;
use src\Models\Voz\VozDAO;
use src\Services\VozService;

class VozController extends Controller {

    /**
     * Tela de lançamento por voz: caixa de texto (ditado do teclado) + o formulário de lançamento.
     */
    public function index()
    {
        $model = new Model();

        $this->view->settings = [
            'action'   => $this->index_route . '/cad-movimentos',
            'redirect' => $this->index_route . '/home',
            'title'    => 'Lançar por Voz',
        ];

        // Mesmos dados da tela de Movimentos (o formulário é o mesmo).
        $this->view->data['options_list'] = json_encode($model->selectAll(new ObjetivosEntity, [['finalizado', '=', 'F']], [], []));
        $this->view->data['categorias'] = $model->selectAll(new CategoriasEntity, [['status', '=', '1']], [], ['tipo' => 'ASC', 'categoria' => 'ASC']);
        $this->view->data['invests'] = $model->selectAll(new InvestimentosEntity, [['status', '=', '1']], [], ['nomeBanco' => 'ASC', 'tituloInvest' => 'ASC']);
        $this->view->data['lista_proprietarios'] = $model->selectAll(new ProprietariosEntity, [['status', '=', '1']], [], []);
        $this->view->data['movimento'] = null;
        $this->view->data['url_buscar_mov_mensal'] = $this->index_route . '/buscaMovMensal?buscar=';
        $this->view->data['div_buscar_mov_mensal'] = 'id-content-return';
        $this->view->data['titulo_card'] = 'Confirmação';

        $this->renderPage(
            conteudo: 'lancamento',
            base_interna: 'base_voz'
        );
    }

    /**
     * Recebe o texto falado (ditado no teclado) e devolve a sugestão de lançamento.
     * Só lê dados: quem grava é o /cad-movimentos, depois da confirmação do usuário.
     */
    public function interpretar()
    {
        if (!$this->isSetPost()) {
            $this->responderJson(false, 'Requisição inválida.');
        }

        $texto = trim((string) ($_POST['texto'] ?? ''));

        if ($texto === '') {
            $this->responderJson(false, 'Diga ou digite o lançamento.');
        }

        try {
            $dao = new VozDAO();

            $dados = (new VozService())->interpretar(
                $texto,
                $dao->palavras(),
                $dao->proprietarios(),
                $dao->categorias(),
                $dao->contas()
            );
        } catch (\Throwable $e) {
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível interpretar agora. Tente novamente.');
        }

        $this->responderJson(true, 'OK', ['dados' => $dados]);
    }

    // ------------------------------------------------------------------ gerenciar palavras

    /**
     * Tela para ver e editar as palavras-chave: uma linha por categoria (e por conta de
     * investimento), com as palavras separadas por vírgula.
     */
    public function palavras()
    {
        $dao = new VozDAO();

        [$por_categoria, $por_conta] = $this->agruparPalavras($dao->palavras());

        $this->view->settings = ['title' => 'Palavras do Lançamento por Voz'];

        $this->view->data['categorias'] = $dao->categorias();
        $this->view->data['contas'] = $dao->contasComNome();
        $this->view->data['por_categoria'] = $por_categoria;
        $this->view->data['por_conta'] = $por_conta;
        $this->view->data['url_salvar'] = $this->index_route . '/voz-palavras-salvar';

        $this->renderPage(conteudo: 'palavras');
    }

    /**
     * Salva as palavras de cada categoria/conta enviada. Cada destino tem as palavras SUBSTITUÍDAS
     * pelas enviadas. Uma palavra só pode apontar para um destino (senão nada é salvo).
     */
    public function salvarPalavras()
    {
        if (!$this->isSetPost()) {
            $this->responderJson(false, 'Requisição inválida.');
        }

        $dao = new VozDAO();

        $nomes = ['cat' => [], 'conta' => []];
        foreach ($dao->categorias() as $c) {
            $nomes['cat'][(int) $c['idCategoria']] = trim($c['categoria']);
        }
        foreach ($dao->contasComNome() as $c) {
            $nomes['conta'][(int) $c['idContaInvest']] = $c['nomeBanco'] . ' - ' . $c['tituloInvest'];
        }

        // Só aceita ids que existem e estão ativos na família da sessão.
        $enviado = [];
        foreach (['cat', 'conta'] as $tipo) {
            $entrada = $_POST[$tipo] ?? [];

            if (!is_array($entrada)) {
                continue;
            }

            foreach ($entrada as $id => $lista) {
                $id = $this->paramId($id);

                if (isset($nomes[$tipo][$id]) && is_string($lista)) {
                    $enviado["$tipo:$id"] = VozService::separarPalavras($lista);
                }
            }
        }

        if (!$enviado) {
            $this->responderJson(false, 'Nada para salvar.');
        }

        $nome = function (string $chave) use ($nomes): string {
            [$tipo, $id] = explode(':', $chave);

            return $nomes[$tipo][(int) $id] ?? 'outro cadastro';
        };

        // A mesma palavra em dois destinos enviados.
        $dono = [];
        foreach ($enviado as $chave => $palavras) {
            foreach ($palavras as $p) {
                if (isset($dono[$p]) && $dono[$p] !== $chave) {
                    $this->responderJson(false, 'A palavra "' . $p . '" está em "' . $nome($dono[$p]) . '" e em "' . $nome($chave) . '". Use cada palavra em um só lugar.');
                }
                $dono[$p] = $chave;
            }
        }

        // Palavra enviada que já pertence a um destino que NÃO está sendo salvo agora.
        foreach ($dao->palavras() as $linha) {
            $chave = $this->chaveDoDestino($linha);

            if ($chave === null || isset($enviado[$chave])) {
                continue;
            }

            if (isset($dono[$linha['palavra']])) {
                $this->responderJson(false, 'A palavra "' . $linha['palavra'] . '" já pertence a "' . $nome($chave) . '". Remova-a de lá primeiro.');
            }
        }

        try {
            $dao->iniciarTransacao();

            foreach ($enviado as $chave => $palavras) {
                [$tipo, $id] = explode(':', $chave);
                $campo = $tipo === 'cat' ? 'idCategoria' : 'idContaInvest';

                $dao->apagarPalavrasDoDestino($campo, (int) $id);

                foreach ($palavras as $p) {
                    $dao->inserirPalavra($p, $tipo === 'cat' ? (int) $id : null, $tipo === 'conta' ? (int) $id : null);
                }
            }

            $dao->finalizarTransacao();
        } catch (\Throwable $e) {
            $dao->cancelarTransacao();
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível salvar agora. Tente novamente.');
        }

        // Devolve as listas já normalizadas, para a tela mostrar exatamente o que foi gravado.
        $salvo = ['cat' => [], 'conta' => []];
        foreach ($enviado as $chave => $palavras) {
            [$tipo, $id] = explode(':', $chave);
            $salvo[$tipo][$id] = implode(', ', $palavras);
        }

        $this->responderJson(true, 'Palavras salvas.', ['palavras' => $salvo]);
    }

    /**
     * "Lembrar esta palavra" da tela de confirmação: liga uma palavra a uma categoria.
     * Se a palavra já era de OUTRA categoria, passa para a escolhida agora.
     */
    public function lembrar()
    {
        if (!$this->isSetPost()) {
            $this->responderJson(false, 'Requisição inválida.');
        }

        $palavra = VozService::normalizarPalavra((string) ($_POST['palavra'] ?? ''));
        $id_categoria = $this->paramId($_POST['idCategoria'] ?? '');

        if ($palavra === '' || ctype_digit($palavra)) {
            $this->responderJson(false, 'Informe uma palavra (não só números).');
        }

        $dao = new VozDAO();

        $categorias_ativas = array_map('intval', array_column($dao->categorias(), 'idCategoria'));
        if (!in_array($id_categoria, $categorias_ativas, true)) {
            $this->responderJson(false, 'Categoria inválida.');
        }

        try {
            $existente = $dao->buscarPalavra($palavra);

            if ($existente) {
                if (!empty($existente['idContaInvest'])) {
                    $this->responderJson(false, 'Essa palavra já está ligada a uma conta de investimento.');
                }

                if ((int) $existente['idCategoria'] === $id_categoria) {
                    $this->responderJson(true, 'Essa palavra já estava lembrada.');
                }

                $dao->moverPalavraParaCategoria((int) $existente['idPalavra'], $id_categoria);
                $this->responderJson(true, 'Palavra atualizada.');
            }

            $dao->inserirPalavra($palavra, $id_categoria, null);
        } catch (\Throwable $e) {
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível lembrar a palavra agora.');
        }

        $this->responderJson(true, 'Palavra lembrada.');
    }

    /** @return array [[idCategoria => [palavras]], [idContaInvest => [palavras]]] */
    private function agruparPalavras(array $linhas): array
    {
        $por_categoria = [];
        $por_conta = [];

        foreach ($linhas as $l) {
            if (!empty($l['idCategoria']) && empty($l['idContaInvest'])) {
                $por_categoria[(int) $l['idCategoria']][] = $l['palavra'];
            } elseif (!empty($l['idContaInvest']) && empty($l['idCategoria'])) {
                $por_conta[(int) $l['idContaInvest']][] = $l['palavra'];
            }
        }

        foreach ($por_categoria as $id => $lista) {
            sort($lista);
            $por_categoria[$id] = $lista;
        }

        foreach ($por_conta as $id => $lista) {
            sort($lista);
            $por_conta[$id] = $lista;
        }

        return [$por_categoria, $por_conta];
    }

    /** "cat:12" / "conta:3", ou null para linhas com os dois destinos (não gerenciadas pela tela). */
    private function chaveDoDestino(array $linha): ?string
    {
        if (!empty($linha['idCategoria']) && empty($linha['idContaInvest'])) {
            return 'cat:' . (int) $linha['idCategoria'];
        }

        if (!empty($linha['idContaInvest']) && empty($linha['idCategoria'])) {
            return 'conta:' . (int) $linha['idContaInvest'];
        }

        return null;
    }
}
