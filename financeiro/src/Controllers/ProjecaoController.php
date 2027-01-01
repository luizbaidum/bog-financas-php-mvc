<?php
namespace src\Controllers;

use MF\Controller\Controller;
use src\Models\Rendimentos\RendimentosDAO;
use src\System\MonthAndYear;

class ProjecaoController extends Controller {
    /** Fração da média mensal histórica considerada nos meses normais (haircut de 15%). */
    private const FATOR_CONSERVADOR = 0.85;

    /** Teto de rendimento projetado por mês. */
    private const TETO_MENSAL = 2000;

    public function index()
    {
        $this->view->settings = [
            'action'   => $this->index_route . '/gerar-projecao',
            'redirect' => $this->index_route . '/projecao-index',
            'title'    => 'Projeção',
            'div'      => 'id-tabela-projecao'
        ];

        $this->view->data['months'] = MonthAndYear::getMonths();
        $this->view->data['years'] = MonthAndYear::getYears();

        $this->renderPage(
            conteudo: 'projecao_index'
        );
    }

    public function gerarProjecao()
    {
        $anos_validos = array_map('intval', MonthAndYear::getYears());
        $origem = (int) ($_POST['origem'] ?? 0);
        $destino = (int) ($_POST['destino'] ?? 0);

        if (! in_array($origem, $anos_validos, true) || ! in_array($destino, $anos_validos, true)) {
            http_response_code(400);
            echo 'Ano de origem ou destino inválido.';
            return;
        }

        $model_rendimentos = new RendimentosDAO();

        $data_origem = $model_rendimentos->buscarProjecao($origem);
        $posicao_inicial = (float) $model_rendimentos->buscarPosicaoInicial($destino);

        // Só existe "realizado" para anos que já começaram.
        $realizado_real = $destino <= (int) date('Y')
            ? $model_rendimentos->buscarProjecao($destino)
            : [];

        [$ret_projecao, $ret_realizado] = $this->calcularProjecao($data_origem, $posicao_inicial, $realizado_real);

        $this->view->data['projecao'] = json_encode($ret_projecao);
        $this->view->data['realizado'] = json_encode($ret_realizado);
        $this->view->data['ano_selecionado'] = $destino;

        $this->renderSimple('tabela_projecao');
    }

    /**
     * Gera as curvas acumuladas (mês 1..12) de rendimento projetado e realizado.
     *
     * @param array<int,float> $data_origem     rendimento por mês do ano-base (mês => total)
     * @param float            $posicao_inicial patrimônio no início do ano de destino
     * @param array<int,float> $realizado_real  rendimento por mês já realizado no ano de destino
     * @return array{0: array<int,float>, 1: array<int,float>} [projeção acumulada, realizado acumulado]
     */
    private function calcularProjecao(array $data_origem, float $posicao_inicial, array $realizado_real): array
    {
        $media_mensal = $data_origem ? array_sum($data_origem) / count($data_origem) : 0;

        $projecao = [];
        $realizado = [];
        $acum_projecao = $posicao_inicial;
        $acum_realizado = $posicao_inicial;

        for ($mes = 1; $mes <= 12; $mes++) {
            $acum_projecao += $this->projetarMes($media_mensal, (float) ($data_origem[$mes] ?? 0));
            $acum_realizado += (float) ($realizado_real[$mes] ?? 0);

            $projecao[$mes] = $acum_projecao;
            $realizado[$mes] = $acum_realizado;
        }

        return [$projecao, $realizado];
    }

    /**
     * Rendimento esperado para um mês:
     * - média negativa: repete a média;
     * - mês-base negativo: média descontada da perda daquele mês;
     * - demais: média * fator conservador. Sempre limitado ao teto mensal.
     */
    private function projetarMes(float $media_mensal, float $valor_mes_base): float
    {
        if ($media_mensal < 0) {
            return $media_mensal;
        }

        $valor = $valor_mes_base < 0
            ? $media_mensal - abs($valor_mes_base)
            : $media_mensal * self::FATOR_CONSERVADOR;

        return min($valor, self::TETO_MENSAL);
    }
}
