<?php

namespace src\System;

use MF\Controller\Controller;
use src\Models\Favoritos\FavoritosDAO;
use src\Models\Usuarios\UsuariosDAO;

class Menu {
    public array $userInfo;

    public function __construct()
    {
        $userInfo = (new UsuariosDAO())->detalhar($_SESSION['user']);

        $this->userInfo = [
            'nome'  => $userInfo[0]['nome'],
            'nivel' => $userInfo[0]['gestor'] == 'T' ? 'Gestor' : 'Membro'
        ];

        $this->ordenarGrupos();
        $this->carregarFavoritos();
    }

    /** Rotas favoritadas pelo usuário (para marcar a estrela nos itens). */
    public array $favoritos = [];

    /** Todas as rotas que existem nos grupos fixos (Cadastros, Consultas, Config.). */
    public function todasRotas(): array
    {
        $todas = [];

        foreach (self::GRUPOS_FIXOS as $g) {
            $todas = array_merge($todas, $this->routes[$g] ?? []);
        }

        return $todas;
    }

    private const GRUPOS_FIXOS = ['Cadastros', 'Consultas', 'Config.'];

    /** Ordena alfabeticamente (A-Z, sem considerar acento/caixa) os itens de cada grupo, mantendo título e rota juntos. */
    private function ordenarGrupos(): void
    {
        foreach (self::GRUPOS_FIXOS as $g) {
            $itens = [];

            foreach ($this->titles[$g] as $i => $titulo) {
                $itens[] = ['titulo' => $titulo, 'rota' => $this->routes[$g][$i]];
            }

            usort($itens, fn($a, $b) => strcmp($this->chaveOrdem($a['titulo']), $this->chaveOrdem($b['titulo'])));

            $this->titles[$g] = array_column($itens, 'titulo');
            $this->routes[$g] = array_column($itens, 'rota');
        }
    }

    private function chaveOrdem(string $texto): string
    {
        $sem_acento = strtr($texto, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A',
            'é' => 'e', 'ê' => 'e', 'É' => 'E', 'Ê' => 'E',
            'í' => 'i', 'Í' => 'I',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O',
            'ú' => 'u', 'ü' => 'u', 'Ú' => 'U',
            'ç' => 'c', 'Ç' => 'C',
        ]);

        return strtolower($sem_acento);
    }

    /** Monta o grupo "Favoritos" com os itens marcados pelo usuário (mesma ordem alfabética dos grupos). */
    private function carregarFavoritos(): void
    {
        try {
            $this->favoritos = (new FavoritosDAO())->rotas((int) $_SESSION['user']);
        } catch (\Throwable $e) {
            // Tabela ainda não criada (migration pendente): o menu segue sem favoritos.
            $this->favoritos = [];
        }

        $titulos = [];
        $rotas = [];

        foreach (self::GRUPOS_FIXOS as $g) {
            foreach ($this->routes[$g] as $i => $rota) {
                if (in_array($rota, $this->favoritos, true)) {
                    // O grupo vai junto: há títulos repetidos entre grupos (ex.: "Investimentos").
                    $titulos[] = $this->titles[$g][$i] . ' (' . rtrim($g, '.') . ')';
                    $rotas[] = $rota;
                }
            }
        }

        $this->titles['Favoritos'] = $titulos;
        $this->routes['Favoritos'] = $rotas;
    }

    public function getUrlLogout()
    {
        return (new Controller())->index_route . '/logout?logout=true';
    }

    public function getUrlHome()
    {
        return (new Controller())->index_route . '/home';
    }

    public array $grupos = [
        'Favoritos', 'Cadastros', 'Consultas', 'Config.', 'Lembrar'
    ];

    public array $titles = [
        'Cadastros' => [
            'Categorias', 'Movimentos', 'Lançar por Voz', 'Investimentos', 'Movimentos Mensais', 'Objetivos Invest.', 'Orçamento', 'Orçamento do Realizado', 'Movimento entre Investimentos', 'Metas Mensais', 'Conferência de Extrato', 'Manutenção', 'Importar Fatura do Cartão', 'Cartões'
        ],
        'Consultas' => [
            'Indicadores', 'Investimentos', 'Extrato Investimentos', 'Orçamento', 'Evolução Investimentos', 'Extrato por Proprietário', 'Metas Mensais', 'Conferência de Extrato', 'Relatório de Despesas', 'Projeção', 'Manutenção', 'Fatura do Cartão'
        ],
        'Config.' => [
            'Preferências', 'Proprietários', 'Usuários', 'Palavras de Voz'
        ],
        // 'Lembrar' => [
        //     'Despesas'
        // ]
    ];

    public array $routes = [
        'Cadastros' => [
            'categorias', 'movimentos-index', 'voz-index', 'investimentos', 'movimentos-mensais-index', 'objetivos', 'orcamento', 'orcamento-do-realizado', 'investimentos-movimentar', 'metas-mensais', 'conferencia-extrato-index', 'manutencao-index', 'fatura-cartao-index', 'cartoes'
        ],
        'Consultas' => [
            'indicadores-index', 'contas-investimentos-index', 'extrato-investimentos-index', 'orcamento-index', 'evolucao-rendimentos-index', 'extrato-proprietarios', 'metas-mensais-index', 'relatorio-conferencia-extrato', 'relatorio-despesas-index', 'projecao-index', 'relatorio-manutencao', 'fatura-cartao-relatorio'
        ],
        'Config.' => [
            'preferencias-index', 'proprietarios', 'usuarios-index', 'voz-palavras'
        ],
        // 'Lembrar' => [
        //     'lembrar-despesas'
        // ]
    ];

    public array $niveis = [
        'Cadastros' => [],
        'Consultas' => [],
        'Config.'   => []
    ];
}
?>