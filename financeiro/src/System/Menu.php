<?php

namespace src\System;

use MF\Controller\Controller;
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
        'Cadastros', 'Consultas', 'Config.', 'Lembrar'
    ];

    public array $titles = [
        'Cadastros' => [
            'Categorias', 'Movimentos', 'Lançar por Voz', 'Investimentos', 'Movimentos Mensais', 'Objetivos Invest.', 'Orçamento', 'Orçamento do Realizado', 'Movimento entre Investimentos', 'Metas Mensais', 'Conferência de Extrato', 'Manutenção'
        ],
        'Consultas' => [
            'Indicadores', 'Investimentos', 'Extrato Investimentos', 'Orçamento', 'Evolução Investimentos', 'Extrato por Proprietário', 'Metas Mensais', 'Conferência de Extrato', 'Relatório de Despesas', 'Projeção', 'Manutenção'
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
            'categorias', 'movimentos-index', 'voz-index', 'investimentos', 'movimentos-mensais-index', 'objetivos', 'orcamento', 'orcamento-do-realizado', 'investimentos-movimentar', 'metas-mensais', 'conferencia-extrato-index', 'manutencao-index'
        ],
        'Consultas' => [
            'indicadores-index', 'contas-investimentos-index', 'extrato-investimentos-index', 'orcamento-index', 'evolucao-rendimentos-index', 'extrato-proprietarios', 'metas-mensais-index', 'relatorio-conferencia-extrato', 'relatorio-despesas-index', 'projecao-index', 'relatorio-manutencao'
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