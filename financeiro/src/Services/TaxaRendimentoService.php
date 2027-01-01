<?php

namespace src\Services;

use DateTimeImmutable;

/**
 * Calcula o % de rendimento de uma conta de investimento levando em conta as
 * aplicações e resgates feitos DENTRO do período medido.
 *
 * Em vez de dividir o rendimento pelo saldo anterior, usa o saldo médio
 * ponderado pelos dias úteis em que cada saldo ficou aplicado, entre os dois
 * últimos lançamentos de rendimento.
 *
 * Exemplo: 1000 na conta; dia 10 resgate de 200; dia 20 resgate de 300;
 * dia 25 aplicação de 100 => saldos 1000 / 800 / 500 / 600, cada um
 * ponderado pelo tempo que vigorou.
 */
class TaxaRendimentoService
{
    private const TIPO_PREJUIZO = '1';
    private const TIPO_LUCRO = '2';

    /**
     * @param float $saldo_inicial     saldoInicial da conta
     * @param array $historico         linhas de `rendimentos` da conta (idRendimento,
     *                                 valorRendimento, tipo, dataRendimento), em qualquer ordem
     * @param float $rendimento_am     ultimoRendimentoAM gravado na conta (R$ por 22 dias úteis)
     * @return array{percentual: float, saldoMedio: float, inicio: string, fim: string}|null
     *         null quando não há dois lançamentos de rendimento para medir o período
     */
    public function calcular(float $saldo_inicial, array $historico, float $rendimento_am): ?array
    {
        $periodo = $this->localizarPeriodo($historico);
        if ($periodo === null) {
            return null;
        }

        [$inicio, $fim, $id_fim] = $periodo;

        $saldo_medio = $this->saldoMedioPonderado($saldo_inicial, $historico, $inicio, $fim, $id_fim);

        $percentual = $saldo_medio > 0 ? ($rendimento_am / $saldo_medio) * 100 : 0.0;

        return [
            'percentual' => $percentual,
            'saldoMedio' => $saldo_medio,
            'inicio'     => $inicio,
            'fim'        => $fim,
        ];
    }

    /**
     * Mesmo período usado por RendimentosController::calcularTxRendimentoAM:
     * o último rendimento (lucro/prejuízo) diferente de zero e o anterior a ele.
     *
     * @return array{0: string, 1: string, 2: int}|null [data inicial, data final, id do rendimento final]
     */
    private function localizarPeriodo(array $historico): ?array
    {
        $rendimentos = array_values(array_filter(
            $historico,
            fn ($r) => in_array((string) $r['tipo'], [self::TIPO_PREJUIZO, self::TIPO_LUCRO], true)
        ));

        usort($rendimentos, fn ($a, $b) => (int) $b['idRendimento'] <=> (int) $a['idRendimento']);

        foreach ($rendimentos as $i => $rend) {
            if ((float) $rend['valorRendimento'] == 0.0) {
                continue;
            }

            if (! isset($rendimentos[$i + 1])) {
                return null;
            }

            $inicio = $rendimentos[$i + 1]['dataRendimento'];
            $fim = $rend['dataRendimento'];

            return $fim > $inicio ? [$inicio, $fim, (int) $rend['idRendimento']] : null;
        }

        return null;
    }

    private function saldoMedioPonderado(
        float $saldo_inicial,
        array $historico,
        string $inicio,
        string $fim,
        int $id_rendimento_fim
    ): float {
        // Saldo no começo do período: tudo o que já tinha acontecido até a data inicial.
        $saldo = $saldo_inicial;
        $movimentos = [];

        foreach ($historico as $linha) {
            if ((int) $linha['idRendimento'] === $id_rendimento_fim) {
                continue;
            }

            $valor = (float) $linha['valorRendimento'];
            $data = $linha['dataRendimento'];

            if ($data <= $inicio) {
                $saldo += $valor;
            } elseif ($data < $fim) {
                $movimentos[] = [$data, $valor];
            }
        }

        usort($movimentos, fn ($a, $b) => $a[0] <=> $b[0]);

        $soma_ponderada = 0.0;
        $soma_pesos = 0;
        $soma_ponderada_corridos = 0.0;
        $dias_corridos = 0;

        $dia = new DateTimeImmutable($inicio);
        $limite = new DateTimeImmutable($fim);
        $idx = 0;
        $total_mov = count($movimentos);

        // O saldo do dia já considera os movimentos daquele dia; o dia do rendimento final não entra.
        while ($dia < $limite) {
            $data_dia = $dia->format('Y-m-d');

            while ($idx < $total_mov && $movimentos[$idx][0] <= $data_dia) {
                $saldo += $movimentos[$idx][1];
                $idx++;
            }

            $dias_corridos++;
            $soma_ponderada_corridos += $saldo;

            if ((int) $dia->format('N') < 6) {
                $soma_pesos++;
                $soma_ponderada += $saldo;
            }

            $dia = $dia->modify('+1 day');
        }

        if ($soma_pesos > 0) {
            return $soma_ponderada / $soma_pesos;
        }

        // Período só de fim de semana: cai para dias corridos.
        return $dias_corridos > 0 ? $soma_ponderada_corridos / $dias_corridos : 0.0;
    }
}
