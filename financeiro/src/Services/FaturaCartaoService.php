<?php

namespace src\Services;

/**
 * Lê o CSV de fatura do cartão (PicPay: Data;Descricao;Valor;Categoria;Final do cartao)
 * e sugere a categoria de cada gasto com as palavras do lançamento por voz.
 *
 * Não acessa o banco: recebe as palavras e categorias já carregadas.
 */
class FaturaCartaoService
{
    /** Linhas do banco que não são gasto (pagamento da fatura já é lançado em "movimentos"). */
    private const IGNORAR_TIPOS = ['pagamentos'];

    /** Linhas do banco que reduzem a fatura. */
    private const CREDITOS_TIPOS = ['creditos e estornos'];

    /**
     * @return array ['itens' => [...], 'ignorados' => int, 'invalidos' => int]
     *   item: ['data' => 'Y-m-d', 'descricao', 'valor' => float, 'cartao', 'tipoBanco', 'seq' => int]
     */
    public function lerCsv(string $conteudo): array
    {
        $conteudo = $this->paraUtf8($conteudo);
        $linhas = preg_split('/\R/u', $conteudo, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $itens = [];
        $ocorrencias = [];
        $ignorados = 0;
        $invalidos = 0;

        foreach ($linhas as $i => $linha) {
            $c = str_getcsv($linha, ';', '"', '');

            // Cabeçalho
            if ($i === 0 && isset($c[0]) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($c[0]))) {
                continue;
            }

            if (count($c) < 3) {
                $invalidos++;
                continue;
            }

            $data = trim($c[0]);
            $descricao = $this->limparDescricao((string) $c[1]);
            $valor = $this->paraFloat((string) $c[2]);
            $tipo = trim((string) ($c[3] ?? ''));
            $cartao = trim((string) ($c[4] ?? ''));
            $tipo_norm = VozService::normalizar($tipo);

            $d = \DateTime::createFromFormat('!Y-m-d', $data);
            if (!$d || $d->format('Y-m-d') !== $data || $descricao === '' || $valor === null) {
                $invalidos++;
                continue;
            }

            if (in_array($tipo_norm, self::IGNORAR_TIPOS, true)) {
                $ignorados++;
                continue;
            }

            $estorno = in_array($tipo_norm, self::CREDITOS_TIPOS, true) || $valor < 0;

            if ($estorno) {
                $valor = -abs($valor);
            }

            // Linhas idênticas na mesma fatura precisam de hashes diferentes.
            $chave = $data . '|' . $descricao . '|' . $valor . '|' . $cartao . '|' . $tipo;
            $ocorrencias[$chave] = ($ocorrencias[$chave] ?? 0) + 1;

            $itens[] = [
                'data'      => $data,
                'descricao' => $descricao,
                'valor'     => round($valor, 2),
                'cartao'    => $cartao,
                'tipoBanco' => $tipo,
                'seq'       => $ocorrencias[$chave],
                'estorno'   => $estorno,
            ];
        }

        return ['itens' => $itens, 'ignorados' => $ignorados, 'invalidos' => $invalidos];
    }

    public static function hash(string $data, string $descricao, float $valor, string $cartao, string $tipo, int $seq): string
    {
        return sha1(implode('|', [$data, $descricao, number_format($valor, 2, '.', ''), $cartao, $tipo, $seq]));
    }

    /**
     * Sugere uma categoria (id) pela descrição, ou null.
     * Palavra de uma só palavra com 4+ letras casa também por prefixo ("ifood" -> "IFOODCOM",
     * "supermercado" -> "SUPERMERCADOS"). A palavra mais longa vence.
     *
     * @param array $palavras   [['palavra'=>'mercado','idCategoria'=>24], ...]
     * @param array $categorias ids de categorias permitidas (somente despesas ativas)
     */
    public function sugerirCategoria(string $descricao, array $palavras, array $categorias): ?int
    {
        $permitidas = array_flip(array_map('intval', $categorias));

        $texto = VozService::normalizar($descricao);
        $tokens = preg_split('/[^a-z0-9]+/', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $n = count($tokens);

        $melhor = null;
        $melhor_pontos = 0;

        foreach ($palavras as $linha) {
            $id = (int) ($linha['idCategoria'] ?? 0);
            if (!isset($permitidas[$id])) {
                continue;
            }

            $seq = preg_split('/\s+/', trim((string) $linha['palavra']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $tam = count($seq);
            if ($tam === 0) {
                continue;
            }

            for ($i = 0; $i + $tam <= $n; $i++) {
                $casa = true;
                for ($k = 0; $k < $tam; $k++) {
                    $t = $tokens[$i + $k];
                    $p = $seq[$k];
                    $prefixo = $tam === 1 && strlen($p) >= 4 && str_starts_with($t, $p);

                    if ($t !== $p && !$prefixo) {
                        $casa = false;
                        break;
                    }
                }

                if ($casa) {
                    $pontos = $tam * 100 + strlen((string) $linha['palavra']);
                    if ($pontos > $melhor_pontos) {
                        $melhor_pontos = $pontos;
                        $melhor = $id;
                    }
                }
            }
        }

        return $melhor;
    }

    /**
     * Separa os parcelados de uma fatura e projeta os meses seguintes.
     * Parcela = "PARC02/03" na descrição (também "IPARC01/04"). Itens do tipo "Parcelamentos"
     * sem esse número entram em 'semInfo': não dá para projetar (faltam parcelas/total).
     *
     * @param array $itens      linhas da fatura: dataCompra, descricao, valor, tipoBanco
     * @param string $referencia 'Y-m-01' da fatura
     * @return array ['series'=>[...], 'semInfo'=>[...], 'meses'=>[['mes'=>'mm/aaaa','valor'=>float,'projetado'=>bool]], 'totalRestante'=>float]
     */
    public function analisarParcelados(array $itens, string $referencia): array
    {
        $series = [];
        $sem_info = [];

        foreach ($itens as $it) {
            $valor = (float) $it['valor'];
            if ($valor <= 0) {
                continue;
            }

            $descricao = (string) $it['descricao'];
            $parcelado_banco = VozService::normalizar((string) ($it['tipoBanco'] ?? '')) === 'parcelamentos';

            if (preg_match('/PARC\s*(\d{1,2})\/(\d{1,2})\b/i', $descricao, $m) && (int) $m[2] >= (int) $m[1] && (int) $m[2] > 0) {
                $atual = (int) $m[1];
                $total = (int) $m[2];
                $restantes = $total - $atual;

                $series[] = [
                    'descricao'   => trim(preg_replace('/\s+/', ' ', preg_replace('/I?PARC\s*\d{1,2}\/\d{1,2}\b/i', '', $descricao))),
                    'parcela'     => $atual,
                    'total'       => $total,
                    'valor'       => $valor,
                    'restantes'   => $restantes,
                    'valorRestante' => round($valor * $restantes, 2),
                ];
            } elseif ($parcelado_banco) {
                $sem_info[] = ['descricao' => $descricao, 'valor' => $valor];
            }
        }

        $base = new \DateTimeImmutable($referencia);
        $max_restantes = $series ? max(array_column($series, 'restantes')) : 0;
        $total_fatura = array_sum(array_column($series, 'valor')) + array_sum(array_column($sem_info, 'valor'));

        $meses = [['mes' => $base->format('m/Y'), 'valor' => round($total_fatura, 2), 'projetado' => false]];
        for ($k = 1; $k <= $max_restantes; $k++) {
            $soma = 0.0;
            foreach ($series as $s) {
                if ($s['restantes'] >= $k) {
                    $soma += $s['valor'];
                }
            }
            $meses[] = ['mes' => $base->modify("+$k month")->format('m/Y'), 'valor' => round($soma, 2), 'projetado' => true];
        }

        usort($series, fn($a, $b) => $b['valorRestante'] <=> $a['valorRestante']);

        return [
            'series'        => $series,
            'semInfo'       => $sem_info,
            'meses'         => $series || $sem_info ? $meses : [],
            'totalRestante' => round(array_sum(array_column($series, 'valorRestante')), 2),
        ];
    }

    /** "SUPERMERCADOS MIALICH    .RIBEIRAO P BRA" ->"SUPERMERCADOS MIALICH" (tira cidade/país). */
    private function limparDescricao(string $d): string
    {
        $d = preg_replace('/\s+\.[^.]*$/u', '', trim($d));
        $d = trim(preg_replace('/\s+/u', ' ', (string) $d));

        return self::cortar($d, 150);
    }

    private static function cortar(string $s, int $n): string
    {
        return preg_match('/^.{0,' . $n . '}/us', $s, $m) ? $m[0] : '';
    }

    /** "4.026,38" -> 4026.38 ; devolve null se não for número. */
    private function paraFloat(string $s): ?float
    {
        $s = trim(str_replace(['R$', ' '], '', $s));

        if (!preg_match('/^-?\d{1,3}(\.\d{3})*(,\d+)?$|^-?\d+(,\d+)?$/', $s)) {
            return null;
        }

        return (float) str_replace(',', '.', str_replace('.', '', $s));
    }

    /** Aceita UTF-8 (com ou sem BOM) ou ISO-8859-1. */
    private function paraUtf8(string $s): string
    {
        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s);

        if (preg_match('//u', $s)) {
            return $s;
        }

        return (string) (function_exists('iconv') ? @iconv('ISO-8859-1', 'UTF-8//IGNORE', $s) : $s);
    }
}
