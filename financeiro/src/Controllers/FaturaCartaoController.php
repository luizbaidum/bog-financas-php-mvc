<?php

namespace src\Controllers;

use MF\Controller\Controller;
use src\Models\FaturaCartao\FaturaCartaoDAO;
use src\Services\FaturaCartaoService;

class FaturaCartaoController extends Controller {

    private const MAX_BYTES = 1048576; // 1 MB: uma fatura tem poucas centenas de linhas

    // ------------------------------------------------------------------ importar

    /** Tela de upload do CSV. */
    public function index()
    {
        $this->view->settings = ['title' => 'Importar Fatura do Cartão'];
        $this->view->data['url_previa'] = $this->index_route . '/fatura-cartao-previa';
        $this->view->data['url_salvar'] = $this->index_route . '/fatura-cartao-salvar';

        $this->renderPage(conteudo: 'importar');
    }

    /**
     * Lê o CSV e devolve (HTML) a tabela de conferência com a categoria sugerida.
     * Não grava nada: quem grava é o /fatura-cartao-salvar, depois da revisão.
     */
    public function previa()
    {
        $referencia = $this->referenciaValida($_POST['referencia'] ?? '');
        if ($referencia === null) {
            $this->responderJson(false, 'Informe o mês da fatura.');
        }

        $arquivo = $_FILES['arquivo'] ?? null;
        if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
            $this->responderJson(false, 'Selecione o arquivo CSV da fatura.');
        }

        if ($arquivo['size'] > self::MAX_BYTES) {
            $this->responderJson(false, 'Arquivo muito grande para uma fatura.');
        }

        if (strtolower(pathinfo((string) $arquivo['name'], PATHINFO_EXTENSION)) !== 'csv') {
            $this->responderJson(false, 'Envie um arquivo .csv.');
        }

        try {
            $service = new FaturaCartaoService();
            $dao = new FaturaCartaoDAO();

            $lido = $service->lerCsv((string) file_get_contents($arquivo['tmp_name']));

            if (!$lido['itens']) {
                $this->responderJson(false, 'Não encontrei lançamentos nesse arquivo. Confira se é o CSV da fatura.');
            }

            $categorias = $dao->categoriasDespesa();
            $ids = array_map(fn($c) => (int) $c['idCategoria'], $categorias);
            $palavras = $dao->palavrasVoz();
            $existentes = array_flip($dao->hashesDaReferencia($referencia));

            foreach ($lido['itens'] as &$item) {
                $item['idCategoria'] = $item['estorno'] ? null : $service->sugerirCategoria($item['descricao'], $palavras, $ids);
                $item['jaImportado'] = isset($existentes[FaturaCartaoService::hash(
                    $item['data'], $item['descricao'], $item['valor'], $item['cartao'], $item['tipoBanco'], $item['seq']
                )]);
            }
            unset($item);
        } catch (\Throwable $e) {
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível ler o arquivo agora.');
        }

        $this->view->data['itens'] = $lido['itens'];
        $this->view->data['ignorados'] = $lido['ignorados'];
        $this->view->data['invalidos'] = $lido['invalidos'];
        $this->view->data['categorias'] = $categorias;
        $this->view->data['referencia'] = $referencia;

        $this->renderSimple('previa');
    }

    /** Grava os itens revisados (JSON no campo "itens"). Linhas já importadas são ignoradas. */
    public function salvar()
    {
        if (!$this->isSetPost()) {
            $this->responderJson(false, 'Requisição inválida.');
        }

        $referencia = $this->referenciaValida($_POST['referencia'] ?? '');
        $itens = json_decode((string) ($_POST['itens'] ?? ''), true);

        if ($referencia === null || !is_array($itens) || !$itens || count($itens) > 2000) {
            $this->responderJson(false, 'Nada para salvar.');
        }

        $dao = new FaturaCartaoDAO();
        $permitidas = array_map(fn($c) => (int) $c['idCategoria'], $dao->categoriasDespesa());
        $existentes = array_flip($dao->hashesDaReferencia($referencia));

        $novos = [];
        foreach ($itens as $it) {
            $data = (string) ($it['data'] ?? '');
            $d = \DateTime::createFromFormat('!Y-m-d', $data);
            $descricao = trim((string) ($it['descricao'] ?? ''));
            $valor = $it['valor'] ?? null;
            $cartao = substr(preg_replace('/[^0-9A-Za-z]/', '', (string) ($it['cartao'] ?? '')), 0, 10);
            $tipo = substr(trim((string) ($it['tipoBanco'] ?? '')), 0, 40);
            $seq = max(1, (int) ($it['seq'] ?? 1));
            $id_cat = $this->paramId($it['idCategoria'] ?? '');

            if (!$d || $d->format('Y-m-d') !== $data || $descricao === '' || !is_numeric($valor)) {
                $this->responderJson(false, 'Há uma linha inválida. Gere a prévia novamente.');
            }

            $valor = round((float) $valor, 2);
            $hash = FaturaCartaoService::hash($data, $descricao, $valor, $cartao, $tipo, $seq);

            if (isset($existentes[$hash])) {
                continue;
            }

            $existentes[$hash] = true;
            $novos[] = [
                'referencia'  => $referencia,
                'dataCompra'  => $data,
                'descricao'   => substr($descricao, 0, 150),
                'valor'       => $valor,
                'idCategoria' => ($valor > 0 && in_array($id_cat, $permitidas, true)) ? $id_cat : null, // estorno/crédito nunca tem categoria
                'cartaoFinal' => $cartao === '' ? null : $cartao,
                'tipoBanco'   => $tipo === '' ? null : $tipo,
                'hashLinha'   => $hash,
            ];
        }

        if (!$novos) {
            $this->responderJson(true, 'Todas as linhas já estavam importadas.', ['gravados' => 0]);
        }

        try {
            $dao->iniciarTransacao();

            foreach ($novos as $linha) {
                if (!$dao->inserir($linha)) {
                    throw new \RuntimeException('Falha ao inserir item da fatura.');
                }
            }

            $dao->finalizarTransacao();
        } catch (\Throwable $e) {
            $dao->cancelarTransacao();
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível salvar agora. Nada foi gravado.');
        }

        $this->responderJson(true, count($novos) . ' lançamento(s) gravado(s).', [
            'gravados' => count($novos),
            'redirect' => $this->index_route . '/fatura-cartao-relatorio',
        ]);
    }

    // ------------------------------------------------------------------ consultar

    public function relatorio()
    {
        $dao = new FaturaCartaoDAO();

        $this->view->settings = ['title' => 'Fatura do Cartão'];
        $this->view->data['referencias'] = $dao->referencias();
        $this->view->data['url_consultar'] = $this->index_route . '/fatura-cartao-consultar';

        $this->renderPage(conteudo: 'relatorio');
    }

    /** Fragmento: tabela + gráfico de uma fatura. */
    public function consultar()
    {
        $referencia = $this->referenciaValida(substr((string) ($_POST['referencia'] ?? ''), 0, 7));
        if ($referencia === null) {
            $this->responderJson(false, 'Selecione a fatura.');
        }

        $dao = new FaturaCartaoDAO();

        $this->view->data['referencia'] = $referencia;
        $itens = $dao->itens($referencia);
        $this->view->data['itens'] = $itens;
        $this->view->data['parcelados'] = (new FaturaCartaoService())->analisarParcelados($itens, $referencia);
        $totais = $dao->totaisPorCategoria($referencia);
        $this->view->data['por_categoria'] = array_values(array_filter($totais, fn($t) => !(int) $t['estorno']));
        $this->view->data['estornos'] = array_sum(array_map(fn($t) => (float) $t['total'], array_filter($totais, fn($t) => (int) $t['estorno'])));
        $this->view->data['categorias'] = $dao->categoriasDespesa();
        $this->view->data['url_categoria'] = $this->index_route . '/fatura-cartao-categoria';
        $this->view->data['url_excluir'] = $this->index_route . '/fatura-cartao-excluir';

        $this->renderSimple('consulta');
    }

    /** Troca a categoria de um item já gravado. */
    public function atualizarCategoria()
    {
        if (!$this->isSetPost()) {
            $this->responderJson(false, 'Requisição inválida.');
        }

        $id_item = $this->paramId($_POST['idItem'] ?? '');
        $id_cat = $this->paramId($_POST['idCategoria'] ?? '');

        if ($id_item === 0) {
            $this->responderJson(false, 'Item inválido.');
        }

        $dao = new FaturaCartaoDAO();

        if ($id_cat !== 0 && !in_array($id_cat, array_map(fn($c) => (int) $c['idCategoria'], $dao->categoriasDespesa()), true)) {
            $this->responderJson(false, 'Categoria inválida.');
        }

        try {
            $dao->atualizarCategoria($id_item, $id_cat === 0 ? null : $id_cat);
        } catch (\Throwable $e) {
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível salvar agora.');
        }

        $this->responderJson(true, 'Categoria atualizada.');
    }

    /** Apaga todos os itens de uma fatura (para reimportar). */
    public function excluir()
    {
        $referencia = $this->referenciaValida($_POST['referencia'] ?? '');
        if ($referencia === null) {
            $this->responderJson(false, 'Fatura inválida.');
        }

        try {
            $qtd = (new FaturaCartaoDAO())->excluirReferencia($referencia);
        } catch (\Throwable $e) {
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível excluir agora.');
        }

        $this->responderJson(true, "$qtd lançamento(s) excluído(s).");
    }

    /** "2026-12" ou "2026-12-01" -> "2026-12-01"; qualquer outra coisa -> null. */
    private function referenciaValida($valor): ?string
    {
        $valor = trim((string) (is_scalar($valor) ? $valor : ''));

        if (!preg_match('/^(\d{4})-(\d{2})(?:-01)?$/', $valor, $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
            return null;
        }

        return $m[1] . '-' . $m[2] . '-01';
    }
}
