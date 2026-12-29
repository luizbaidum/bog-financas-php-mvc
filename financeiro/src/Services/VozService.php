<?php

namespace src\Services;

use DateTimeImmutable;

/**
 * Interpreta uma frase falada ("mercado 45 reais ontem") e sugere os campos de um lançamento.
 *
 * Não acessa o banco: recebe as listas já carregadas (palavras-chave, categorias, proprietários e
 * contas de investimento da família). Isso permite testar só com arrays.
 *
 * O resultado é uma SUGESTÃO: a tela de confirmação mostra tudo preenchido e quem decide é o usuário.
 */
class VozService
{
    private const MESES = [
        'janeiro' => 1, 'fevereiro' => 2, 'marco' => 3, 'abril' => 4, 'maio' => 5, 'junho' => 6,
        'julho' => 7, 'agosto' => 8, 'setembro' => 9, 'outubro' => 10, 'novembro' => 11, 'dezembro' => 12,
    ];

    private const MOEDA = ['reais', 'real', 'conto', 'contos', 'pila', 'pilas'];

    /** Números por extenso. */
    private const NUM_PALAVRAS = [
        'zero' => 0, 'um' => 1, 'uma' => 1, 'dois' => 2, 'duas' => 2, 'tres' => 3, 'quatro' => 4, 'cinco' => 5,
        'seis' => 6, 'sete' => 7, 'oito' => 8, 'nove' => 9, 'dez' => 10, 'onze' => 11, 'doze' => 12,
        'treze' => 13, 'catorze' => 14, 'quatorze' => 14, 'quinze' => 15, 'dezesseis' => 16, 'dezessete' => 17,
        'dezoito' => 18, 'dezenove' => 19, 'vinte' => 20, 'trinta' => 30, 'quarenta' => 40, 'cinquenta' => 50,
        'sessenta' => 60, 'setenta' => 70, 'oitenta' => 80, 'noventa' => 90, 'cem' => 100, 'cento' => 100,
        'duzentos' => 200, 'duzentas' => 200, 'trezentos' => 300, 'trezentas' => 300, 'quatrocentos' => 400,
        'quatrocentas' => 400, 'quinhentos' => 500, 'quinhentas' => 500, 'seiscentos' => 600, 'seiscentas' => 600,
        'setecentos' => 700, 'setecentas' => 700, 'oitocentos' => 800, 'oitocentas' => 800,
        'novecentos' => 900, 'novecentas' => 900,
    ];

    /** Verbos soltos que não devem virar parte do nome do lançamento. */
    private const VERBOS = ['gastei', 'paguei', 'comprei', 'lancar', 'lancamento', 'lance', 'lanca', 'saiu', 'entrou', 'foi', 'fui', 'recebi', 'gastamos', 'pagamos'];

    /** Palavras de ligação: só são cortadas nas pontas do nome ("no poupex" -> "poupex"). */
    private const LIGACAO = ['de', 'do', 'da', 'dos', 'das', 'no', 'na', 'nos', 'nas', 'em', 'com', 'um', 'uma', 'o', 'a', 'os', 'as', 'para', 'pra', 'pro', 'por', 'e'];

    /**
     * @param array $palavras      [['palavra'=>'mercado','idCategoria'=>24|null,'idContaInvest'=>3|null], ...]
     * @param array $proprietarios [['idProprietario'=>1,'proprietario'=>'Luiz'], ...] (somente ativos)
     * @param array $categorias    [['idCategoria'=>24,'categoria'=>'Mercado','tipo'=>'D','sinal'=>'-'], ...] (ativas)
     * @param array $contas        [['idContaInvest'=>3,'idProprietario'=>1], ...] (ativas)
     */
    public function interpretar(
        string $texto,
        array $palavras,
        array $proprietarios,
        array $categorias,
        array $contas,
        ?DateTimeImmutable $hoje = null
    ): array {
        $hoje = $hoje ?? new DateTimeImmutable('today');
        $avisos = [];

        $tokens = $this->tokenizar($texto);
        $usado = array_fill(0, count($tokens), false); // true = faz parte de data/valor/palavra-chave de ação

        // 1) data (antes do valor, para "dia 15" não ser confundido com dinheiro)
        $data = $this->extrairData($tokens, $usado, $hoje, $avisos);

        // 2) valor
        $valor = $this->extrairValor($tokens, $usado, $avisos);

        // 3) palavras-chave: categoria e conta
        $cat_por_id = [];
        foreach ($categorias as $c) {
            $cat_por_id[(int) $c['idCategoria']] = $c;
        }
        $conta_por_id = [];
        foreach ($contas as $c) {
            $conta_por_id[(int) $c['idContaInvest']] = $c;
        }

        $achou_cat = $this->melhorPalavra($tokens, $usado, $palavras, 'idCategoria', $cat_por_id);
        $achou_conta = $this->melhorPalavra($tokens, $usado, $palavras, 'idContaInvest', $conta_por_id);

        $categoria = $achou_cat ? $cat_por_id[(int) $achou_cat['linha']['idCategoria']] : null;
        $id_conta = $achou_conta ? (int) $achou_conta['linha']['idContaInvest'] : null;

        // Palavras de ação (apliquei, resgatei...) não entram no nome do lançamento.
        $remover = $usado;
        if ($achou_cat && in_array($categoria['tipo'], ['A', 'RA'], true)) {
            $this->marcar($remover, $achou_cat['inicio'], $achou_cat['tamanho']);
        }

        // 4) proprietário: citado na frase > dono da conta > padrão (o de menor id)
        [$id_prop, $origem_prop, $palavra_prop] = $this->definirProprietario($tokens, $remover, $proprietarios, $conta_por_id[$id_conta] ?? null);

        // 5) nome do lançamento
        $nome = $this->montarNome($tokens, $remover, $categoria['categoria'] ?? '');

        // Avisos para a tela de confirmação
        if ($valor === null) {
            $avisos[] = 'Não entendi o valor.';
        }
        if (!$categoria) {
            $avisos[] = 'Não reconheci a categoria.';
        }
        if ($categoria && in_array($categoria['tipo'], ['A', 'RA'], true) && !$id_conta) {
            $avisos[] = 'Informe a conta de investimento.';
        }
        if (!$categoria && $id_conta) {
            $avisos[] = 'Reconheci a conta, mas não se foi aplicação ou resgate.';
        }

        return [
            'texto'            => $texto,
            'nomeMovimento'    => $nome,
            'dataMovimento'    => $data->format('Y-m-d'),
            'valor'            => $valor === null ? '' : number_format($valor, 2, ',', '.'),
            'idCategoria'      => $categoria ? (int) $categoria['idCategoria'] : null,
            'categoria'        => $categoria['categoria'] ?? null,
            'tipo'             => $categoria['tipo'] ?? null,
            'sinal'            => $categoria['sinal'] ?? null,
            // Formato que o formulário de lançamentos já usa em <option value="">
            'categoriaValor'   => $categoria ? ($categoria['idCategoria'] . ' - sinal: ' . $categoria['sinal']) : '',
            'idContaInvest'    => $id_conta,
            'idProprietario'   => $id_prop,
            'proprietarioOrigem' => $origem_prop,
            'reconhecido'      => [
                'categoria'    => $achou_cat['palavra'] ?? null,
                'conta'        => $achou_conta['palavra'] ?? null,
                'proprietario' => $palavra_prop,
            ],
            'avisos'           => $avisos,
        ];
    }

    // ------------------------------------------------------------------ texto

    // Helpers de texto que NÃO dependem da extensão mbstring (nem todo PHP/hospedagem a ativa).

    private const MAIUSCULAS = [
        'Á' => 'á', 'À' => 'à', 'Â' => 'â', 'Ã' => 'ã', 'Ä' => 'ä', 'É' => 'é', 'È' => 'è', 'Ê' => 'ê', 'Ë' => 'ë',
        'Í' => 'í', 'Ì' => 'ì', 'Î' => 'î', 'Ï' => 'ï', 'Ó' => 'ó', 'Ò' => 'ò', 'Ô' => 'ô', 'Õ' => 'õ', 'Ö' => 'ö',
        'Ú' => 'ú', 'Ù' => 'ù', 'Û' => 'û', 'Ü' => 'ü', 'Ç' => 'ç', 'Ñ' => 'ñ',
    ];

    private static function minusculas(string $s): string
    {
        return strtr(strtolower($s), self::MAIUSCULAS);
    }

    private static function tamanho(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    /** Primeiros $n caracteres (UTF-8). */
    private static function cortar(string $s, int $n): string
    {
        return preg_match('/^.{0,' . $n . '}/us', $s, $m) ? $m[0] : '';
    }

    private static function maiusculaInicial(string $s): string
    {
        if (!preg_match('/^(.)(.*)$/us', $s, $m)) {
            return $s;
        }

        return strtr(strtoupper($m[1]), array_flip(self::MAIUSCULAS)) . $m[2];
    }

    /**
     * Palavra-chave no formato guardado: minúsculas, sem acento, só letras/números/espaço/+/-.
     * Devolve "" se não sobrar nada utilizável.
     */
    public static function normalizarPalavra(string $s): string
    {
        $s = self::normalizar($s);
        $s = preg_replace('/[^a-z0-9 +\\-]/', '', $s);
        $s = trim(preg_replace('/\\s+/', ' ', $s));

        return self::cortar($s, 60);
    }

    /**
     * "mercado, Padaria; feira" -> ["mercado", "padaria", "feira"] (normalizadas, sem repetição).
     */
    public static function separarPalavras(string $lista): array
    {
        $saida = [];

        foreach (preg_split('/[,;\\n]+/', $lista) ?: [] as $item) {
            $p = self::normalizarPalavra($item);

            if ($p !== '') {
                $saida[$p] = $p;
            }
        }

        return array_values($saida);
    }
    public static function normalizar(string $s): string
    {
        $s = self::minusculas($s);

        return strtr($s, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ]);
    }

    /**
     * Quebra em palavras guardando o texto original (para o nome) e o normalizado (para comparar).
     * Pontuação nas pontas é ignorada; vírgula/ponto/barra no meio ("12,50", "15/12") são mantidos.
     */
    private function tokenizar(string $texto): array
    {
        $texto = self::cortar(trim($texto), 300);
        $partes = preg_split('/\s+/u', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $tokens = [];
        foreach ($partes as $p) {
            $orig = trim($p, " \t.,;:!?()\"'");
            if ($orig === '' ) {
                continue;
            }
            $tokens[] = ['orig' => $orig, 'norm' => self::normalizar($orig)];
        }

        return $tokens;
    }

    private function marcar(array &$flags, int $inicio, int $tamanho): void
    {
        for ($i = $inicio; $i < $inicio + $tamanho; $i++) {
            $flags[$i] = true;
        }
    }

    // ------------------------------------------------------------------ data

    private function extrairData(array $tokens, array &$usado, DateTimeImmutable $hoje, array &$avisos): DateTimeImmutable
    {
        $n = count($tokens);

        for ($i = 0; $i < $n; $i++) {
            $t = $tokens[$i]['norm'];

            if ($t === 'hoje') {
                $this->marcar($usado, $i, 1);
                return $hoje;
            }
            if ($t === 'ontem') {
                $this->marcar($usado, $i, 1);
                return $hoje->modify('-1 day');
            }
            if ($t === 'anteontem') {
                $this->marcar($usado, $i, 1);
                return $hoje->modify('-2 days');
            }

            // 15/12  |  15/12/2026  |  15/12/26
            if (preg_match('#^(\d{1,2})/(\d{1,2})(?:/(\d{2}|\d{4}))?$#', $t, $m)) {
                $ano = isset($m[3]) ? (int) $m[3] : (int) $hoje->format('Y');
                if ($ano < 100) {
                    $ano += 2000;
                }
                $d = $this->montarData($ano, (int) $m[2], (int) $m[1], $hoje, !isset($m[3]));
                if ($d) {
                    $this->marcar($usado, $i, 1);
                    return $d;
                }
                $avisos[] = 'Data inválida, usei hoje.';
                $this->marcar($usado, $i, 1);
                return $hoje;
            }

            // dia 15  |  dia 5 de março
            if ($t === 'dia' && isset($tokens[$i + 1]) && preg_match('/^\d{1,2}$/', $tokens[$i + 1]['norm'])) {
                $dia = (int) $tokens[$i + 1]['norm'];
                $tam = 2;
                $mes = null;

                if (isset($tokens[$i + 3]) && $tokens[$i + 2]['norm'] === 'de' && isset(self::MESES[$tokens[$i + 3]['norm']])) {
                    $mes = self::MESES[$tokens[$i + 3]['norm']];
                    $tam = 4;
                }

                $ano = (int) $hoje->format('Y');
                if ($mes === null) {
                    $mes = (int) $hoje->format('n');
                    // "dia 28" dito no dia 3 = mês passado
                    if ($dia > (int) $hoje->format('j')) {
                        $ref = $hoje->modify('first day of last month');
                        $mes = (int) $ref->format('n');
                        $ano = (int) $ref->format('Y');
                    }
                    $d = checkdate($mes, $dia, $ano) ? new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ano, $mes, $dia)) : null;
                } else {
                    $d = $this->montarData($ano, $mes, $dia, $hoje, true);
                }

                $this->marcar($usado, $i, $tam);
                if ($d) {
                    return $d;
                }
                $avisos[] = 'Data inválida, usei hoje.';
                return $hoje;
            }
        }

        return $hoje;
    }

    /** Data sem ano que cairia no futuro pertence ao ano anterior. */
    private function montarData(int $ano, int $mes, int $dia, DateTimeImmutable $hoje, bool $ano_implicito): ?DateTimeImmutable
    {
        if (!checkdate($mes, $dia, $ano)) {
            return null;
        }

        $d = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ano, $mes, $dia));

        if ($ano_implicito && $d > $hoje) {
            $ano--;
            if (!checkdate($mes, $dia, $ano)) {
                return null;
            }
            $d = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ano, $mes, $dia));
        }

        return $d;
    }

    // ------------------------------------------------------------------ valor

    private function extrairValor(array $tokens, array &$usado, array &$avisos): ?float
    {
        $n = count($tokens);
        $candidatos = []; // ['valor'=>float, 'inicio'=>int, 'tam'=>int, 'moeda'=>bool, 'decimal'=>bool]

        for ($i = 0; $i < $n; $i++) {
            if ($usado[$i]) {
                continue;
            }

            $t = $tokens[$i]['norm'];
            $prefixo_rs = false;

            // "r$" solto ou colado ("r$45")
            if ($t === 'r$' && isset($tokens[$i + 1]) && !$usado[$i + 1]) {
                $prefixo_rs = true;
                $inicio = $i;
                $i++;
                $t = $tokens[$i]['norm'];
            } elseif (str_starts_with($t, 'r$')) {
                $prefixo_rs = true;
                $inicio = $i;
                $t = substr($t, 2);
            } else {
                $inicio = $i;
            }

            // número em dígitos
            if (preg_match('/^(\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?|\d+(?:[.,]\d{1,2})?)$/', $t)) {
                $valor = $this->paraFloat($t);
                $fim = $i; // último token consumido
                $moeda = $prefixo_rs;

                if (isset($tokens[$fim + 1]) && !$usado[$fim + 1] && in_array($tokens[$fim + 1]['norm'], self::MOEDA, true)) {
                    $moeda = true;
                    $fim++;
                    $valor += $this->centavosDepoisDeReais($tokens, $usado, $fim);
                }

                $candidatos[] = [
                    'valor' => $valor, 'inicio' => $inicio, 'tam' => $fim - $inicio + 1,
                    'moeda' => $moeda, 'decimal' => str_contains($t, ','),
                ];
                $i = $fim;
                continue;
            }

            // número por extenso (só vale se vier seguido de "reais": evita confundir "um lanche")
            if (isset(self::NUM_PALAVRAS[$t]) || $t === 'mil') {
                [$valor, $fim] = $this->numeroPorExtenso($tokens, $usado, $i);

                if ($valor !== null && isset($tokens[$fim + 1]) && !$usado[$fim + 1]
                    && in_array($tokens[$fim + 1]['norm'], self::MOEDA, true)) {
                    $fim++;
                    $valor += $this->centavosDepoisDeReais($tokens, $usado, $fim);
                    $candidatos[] = ['valor' => $valor, 'inicio' => $inicio, 'tam' => $fim - $inicio + 1, 'moeda' => true, 'decimal' => false];
                    $i = $fim;
                }
            }
        }

        if (!$candidatos) {
            return null;
        }

        // Preferência: com "reais"/"r$"; depois com vírgula decimal; depois o último dito.
        $escolhido = null;
        foreach (['moeda', 'decimal'] as $criterio) {
            $filtrados = array_values(array_filter($candidatos, fn($c) => $c[$criterio]));
            if ($filtrados) {
                $escolhido = $filtrados[0];
                break;
            }
        }
        $escolhido = $escolhido ?? end($candidatos);

        if (count($candidatos) > 1) {
            $avisos[] = 'Entendi mais de um valor; confira.';
        }

        $this->marcar($usado, $escolhido['inicio'], $escolhido['tam']);

        return round($escolhido['valor'], 2);
    }

    /** "45 reais e 50 centavos" / "45 reais e meio". Avança $fim sobre o que consumir. */
    private function centavosDepoisDeReais(array $tokens, array $usado, int &$fim): float
    {
        $a = $tokens[$fim + 1]['norm'] ?? null;
        $b = $tokens[$fim + 2]['norm'] ?? null;
        $c = $tokens[$fim + 3]['norm'] ?? null;

        if ($a === 'e' && $b === 'meio' && empty($usado[$fim + 1]) && empty($usado[$fim + 2])) {
            $fim += 2;
            return 0.5;
        }

        if ($a === 'e' && $b !== null && preg_match('/^\d{1,2}$/', $b) && in_array($c, ['centavo', 'centavos'], true)) {
            $fim += 3;
            return ((int) $b) / 100;
        }

        return 0.0;
    }

    /** Lê "dois mil e quinhentos" a partir de $i. Retorna [valor|null, índice do último token]. */
    private function numeroPorExtenso(array $tokens, array $usado, int $i): array
    {
        $total = 0;
        $atual = 0;
        $fim = $i;
        $leu = false;
        $n = count($tokens);

        for ($j = $i; $j < $n && !$usado[$j]; $j++) {
            $t = $tokens[$j]['norm'];

            if ($t === 'mil') {
                $total += ($atual === 0 ? 1 : $atual) * 1000;
                $atual = 0;
                $leu = true;
                $fim = $j;
            } elseif (isset(self::NUM_PALAVRAS[$t])) {
                $atual += self::NUM_PALAVRAS[$t];
                $leu = true;
                $fim = $j;
            } elseif ($t === 'e' && isset($tokens[$j + 1]) && (isset(self::NUM_PALAVRAS[$tokens[$j + 1]['norm']]) || $tokens[$j + 1]['norm'] === 'mil')) {
                continue;
            } else {
                break;
            }
        }

        return $leu ? [(float) ($total + $atual), $fim] : [null, $i];
    }

    /** "1.250,00" -> 1250.0 | "12,5" -> 12.5 | "12.50" -> 12.5 | "1.250" -> 1250.0 */
    private function paraFloat(string $s): float
    {
        if (str_contains($s, ',')) {
            return (float) str_replace(',', '.', str_replace('.', '', $s));
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            return (float) str_replace('.', '', $s);
        }

        return (float) $s;
    }

    // ------------------------------------------------------------------ palavras-chave

    /**
     * Procura as palavras cadastradas na frase (como palavra inteira). A MAIS LONGA vence.
     *
     * @param string $campo  'idCategoria' ou 'idContaInvest': só considera linhas que têm esse destino
     * @param array  $validos mapa id => dados (só destinos ativos)
     * @return array|null ['linha'=>..., 'palavra'=>string, 'inicio'=>int, 'tamanho'=>int]
     */
    private function melhorPalavra(array $tokens, array $usado, array $palavras, string $campo, array $validos): ?array
    {
        $melhor = null;
        $n = count($tokens);

        foreach ($palavras as $linha) {
            $id = $linha[$campo] ?? null;
            if (empty($id) || !isset($validos[(int) $id])) {
                continue;
            }

            $seq = preg_split('/\s+/', trim((string) $linha['palavra']), -1, PREG_SPLIT_NO_EMPTY);
            $tam = count($seq);
            if ($tam === 0) {
                continue;
            }

            for ($i = 0; $i + $tam <= $n; $i++) {
                $casa = true;
                for ($k = 0; $k < $tam; $k++) {
                    if ($usado[$i + $k] || $tokens[$i + $k]['norm'] !== $seq[$k]) {
                        $casa = false;
                        break;
                    }
                }

                if ($casa) {
                    $comprimento = self::tamanho((string) $linha['palavra']);
                    if ($melhor === null || $tam > $melhor['tamanho'] || ($tam === $melhor['tamanho'] && $comprimento > self::tamanho($melhor['palavra']))) {
                        $melhor = ['linha' => $linha, 'palavra' => (string) $linha['palavra'], 'inicio' => $i, 'tamanho' => $tam];
                    }
                }
            }
        }

        return $melhor;
    }

    // ------------------------------------------------------------------ proprietário

    /** @return array [id|null, origem ('citado'|'conta'|'padrao'|null), palavra citada|null] */
    private function definirProprietario(array $tokens, array &$remover, array $proprietarios, ?array $conta): array
    {
        $n = count($tokens);
        $melhor = null;

        foreach ($proprietarios as $p) {
            $seq = preg_split('/\s+/', self::normalizar(trim((string) $p['proprietario'])), -1, PREG_SPLIT_NO_EMPTY);
            $tam = count($seq);

            for ($i = 0; $tam > 0 && $i + $tam <= $n; $i++) {
                $casa = true;
                for ($k = 0; $k < $tam; $k++) {
                    if ($remover[$i + $k] || $tokens[$i + $k]['norm'] !== $seq[$k]) {
                        $casa = false;
                        break;
                    }
                }

                if ($casa && ($melhor === null || $tam > $melhor['tam'])) {
                    $melhor = ['id' => (int) $p['idProprietario'], 'inicio' => $i, 'tam' => $tam, 'palavra' => implode(' ', $seq)];
                }
            }
        }

        if ($melhor) {
            $this->marcar($remover, $melhor['inicio'], $melhor['tam']);
            return [$melhor['id'], 'citado', $melhor['palavra']];
        }

        if ($conta && !empty($conta['idProprietario'])) {
            return [(int) $conta['idProprietario'], 'conta', null];
        }

        if ($proprietarios) {
            $ids = array_map(fn($p) => (int) $p['idProprietario'], $proprietarios);
            return [min($ids), 'padrao', null];
        }

        return [null, null, null];
    }

    // ------------------------------------------------------------------ nome

    private function montarNome(array $tokens, array $remover, string $padrao): string
    {
        $restantes = [];
        foreach ($tokens as $i => $t) {
            if ($remover[$i] || in_array($t['norm'], self::VERBOS, true) || in_array($t['norm'], self::MOEDA, true) || $t['norm'] === 'r$') {
                continue;
            }
            $restantes[] = $t;
        }

        while ($restantes && in_array($restantes[0]['norm'], self::LIGACAO, true)) {
            array_shift($restantes);
        }
        while ($restantes && in_array(end($restantes)['norm'], self::LIGACAO, true)) {
            array_pop($restantes);
        }

        $nome = trim(implode(' ', array_column($restantes, 'orig')));
        if ($nome === '') {
            $nome = $padrao;
        }

        return $nome === '' ? '' : self::maiusculaInicial($nome);
    }
}
