<?php

namespace src;

use MF\Init\Bootstrap;

class Routes extends Bootstrap {

	public function initRoutes()
	{
        $routes[] = array('route' => '/home', 'controller' => 'HomeController', 'action' => 'home');

        $routes[] = array('route' => '/', 'controller' => 'LoginController', 'action' => 'telaLogin');
        $routes[] = array('route' => '/login', 'controller' => 'LoginController', 'action' => 'executarLogin');
        $routes[] = array('route' => '/logout', 'controller' => 'LoginController', 'action' => 'logout');

        $routes[] = array('route' => '/cad-mov-mensal', 'controller' => 'MovimentosMensaisController', 'action' => 'lancarMovimentoMensalComoMovimento');
        $routes[] = array('route' => '/buscaMovMensal', 'controller' => 'MovimentosMensaisController', 'action' => 'buscarMovMensal');
        $routes[] = array('route' => '/movimentos-mensais-index', 'controller' => 'MovimentosMensaisController', 'action' => 'index');
        $routes[] = array('route' => '/movimentos-mensais', 'controller' => 'MovimentosMensaisController', 'action' => 'movimentosMensais');
        $routes[] = array('route' => '/cad-movimentos-mensais', 'controller' => 'MovimentosMensaisController', 'action' => 'cadastrarMovimentosMensais');
        $routes[] = array('route' => '/edit-mov-mensal', 'controller' => 'MovimentosMensaisController', 'action' => 'editarMovimentoMensal');

        $routes[] = array('route' => '/consultar_objetivos', 'controller' => 'InvestimentosController', 'action' => 'consultarObjetivos');
        $routes[] = array('route' => '/contas-investimentos-index', 'controller' => 'InvestimentosController', 'action' => 'index');
        $routes[] = array('route' => '/definir-movimento-investimento', 'controller' => 'InvestimentosController', 'action' => 'definirMovimentoDoInvestimento');
        $routes[] = array('route' => '/editar_objetivo', 'controller' => 'InvestimentosController', 'action' => 'editarObjetivo');
        $routes[] = array('route' => '/investimentos', 'controller' => 'InvestimentosController', 'action' => 'investimentos');
        $routes[] = array('route' => '/cad_investimentos', 'controller' => 'InvestimentosController', 'action' => 'cadastrarInvestimentos');
        $routes[] = array('route' => '/objetivos', 'controller' => 'InvestimentosController', 'action' => 'objetivos');
        $routes[] = array('route' => '/cad-objetivos', 'controller' => 'InvestimentosController', 'action' => 'cadastrarObjetivos');
        $routes[] = array('route' => '/investimentos-movimentar', 'controller' => 'InvestimentosController', 'action' => 'movimentarInvestimentos');
        $routes[] = array('route' => '/edit-status-investimento', 'controller' => 'InvestimentosController', 'action' => 'editarStatus');
        $routes[] = array('route' => '/edit-status-objetivo', 'controller' => 'InvestimentosController', 'action' => 'editarStatusObjetivo');
        $routes[] = array('route' => '/validar-percentual-uso-json', 'controller' => 'InvestimentosController', 'action' => 'validarPercentualUsoJson');
        $routes[] = array('route' => '/delete-objetivos', 'controller' => 'InvestimentosController', 'action' => 'deletarObjetivo');

        $routes[] = array('route' => '/exibir-resultado', 'controller' => 'MovimentosController', 'action' => 'exibirResultados');
        $routes[] = array('route' => '/movimentos-index', 'controller' => 'MovimentosController', 'action' => 'index');
        $routes[] = array('route' => '/edit-movimento', 'controller' => 'MovimentosController', 'action' => 'editarMovimento');
        $routes[] = array('route' => '/delete-movimentos', 'controller' => 'MovimentosController', 'action' => 'deletarMovimento');
        $routes[] = array('route' => '/cad-movimentos', 'controller' => 'MovimentosController', 'action' => 'cadastrarMovimentos');
        $routes[] = array('route' => '/exibir-detalhes', 'controller' => 'MovimentosController', 'action' => 'exibirDetalhes');

        $routes[] = array('route' => '/buscar-orcamento-do-realizado', 'controller' => 'OrcamentoController', 'action' => 'buscarOrcamentoDoRealizado');
        $routes[] = array('route' => '/orcamento-index', 'controller' => 'OrcamentoController', 'action' => 'index');
        $routes[] = array('route' => '/delete-itens-orcamento', 'controller' => 'OrcamentoController', 'action' => 'deletarItensOrcamento');
        $routes[] = array('route' => '/orcamento', 'controller' => 'OrcamentoController', 'action' => 'orcamento');
        $routes[] = array('route' => '/orcamento-do-realizado', 'controller' => 'OrcamentoController', 'action' => 'orcamentoDoRealizado');
        $routes[] = array('route' => '/cad_orcamento', 'controller' => 'OrcamentoController', 'action' => 'cadastrarOrcamento');
        $routes[] = array('route' => '/cad-orcamento-do-realizado', 'controller' => 'OrcamentoController', 'action' => 'cadastrarOrcamentoDoRealizado');

        $routes[] = array('route' => '/preferencias-index', 'controller' => 'PreferenciasController', 'action' => 'index');
        $routes[] = array('route' => '/salvar-preferencias', 'controller' => 'PreferenciasController', 'action' => 'editarPreferencia');
        $routes[] = array('route' => '/nova-preferencia', 'controller' => 'PreferenciasController', 'action' => 'cadastrarPreferencia');
        $routes[] = array('route' => '/menu-favoritar', 'controller' => 'FavoritosController', 'action' => 'alternar');
        $routes[] = array('route' => '/voz-index', 'controller' => 'VozController', 'action' => 'index');
        $routes[] = array('route' => '/voz-interpretar', 'controller' => 'VozController', 'action' => 'interpretar');
        $routes[] = array('route' => '/voz-palavras', 'controller' => 'VozController', 'action' => 'palavras');
        $routes[] = array('route' => '/voz-palavras-salvar', 'controller' => 'VozController', 'action' => 'salvarPalavras');
        $routes[] = array('route' => '/voz-lembrar', 'controller' => 'VozController', 'action' => 'lembrar');

        $routes[] = array('route' => '/fatura-cartao-index', 'controller' => 'FaturaCartaoController', 'action' => 'index');
        $routes[] = array('route' => '/fatura-cartao-previa', 'controller' => 'FaturaCartaoController', 'action' => 'previa');
        $routes[] = array('route' => '/fatura-cartao-salvar', 'controller' => 'FaturaCartaoController', 'action' => 'salvar');
        $routes[] = array('route' => '/fatura-cartao-relatorio', 'controller' => 'FaturaCartaoController', 'action' => 'relatorio');
        $routes[] = array('route' => '/fatura-cartao-consultar', 'controller' => 'FaturaCartaoController', 'action' => 'consultar');
        $routes[] = array('route' => '/fatura-cartao-categoria', 'controller' => 'FaturaCartaoController', 'action' => 'atualizarCategoria');
        $routes[] = array('route' => '/fatura-cartao-excluir', 'controller' => 'FaturaCartaoController', 'action' => 'excluir');

        $routes[] = array('route' => '/cartoes', 'controller' => 'CartoesController', 'action' => 'cartoes');
        $routes[] = array('route' => '/cad-cartoes', 'controller' => 'CartoesController', 'action' => 'cadastrarCartoes');
        $routes[] = array('route' => '/edit-status-cartao', 'controller' => 'CartoesController', 'action' => 'editarStatus');

        $routes[] = array('route' => '/evolucao-rendimentos-index', 'controller' => 'RendimentosController', 'action' => 'index');
        $routes[] = array('route' => '/cadastrar-rendimento', 'controller' => 'RendimentosController', 'action' => 'cadastrarRendimento');

        $routes[] = array('route' => '/extrato-investimentos-index', 'controller' => 'ExtratoInvestimentosController', 'action' => 'index');

        $routes[] = array('route' => '/indicadores-index', 'controller' => 'IndicadoresController', 'action' => 'index');

        $routes[] = array('route' => '/categorias', 'controller' => 'CategoriasController', 'action' => 'categorias');
        $routes[] = array('route' => '/cad-categorias', 'controller' => 'CategoriasController', 'action' => 'cadastrarCategorias');
        $routes[] = array('route' => '/consultar-categorias-investimentos', 'controller' => 'CategoriasController', 'action' => 'consultarCategoriasInvestimentos');
        $routes[] = array('route' => '/edit-status-categoria', 'controller' => 'CategoriasController', 'action' => 'editarStatus');

        $routes[] = array('route' => '/proprietarios', 'controller' => 'ProprietariosController', 'action' => 'proprietarios');
        $routes[] = array('route' => '/cad_proprietarios', 'controller' => 'ProprietariosController', 'action' => 'cadastrarProprietarios');
        $routes[] = array('route' => '/extrato-proprietarios', 'controller' => 'ProprietariosController', 'action' => 'extratoProprietarios');
        $routes[] = array('route' => '/processar-extrato-proprietarios', 'controller' => 'ProprietariosController', 'action' => 'processarExtratoProprietarios');
        $routes[] = array('route' => '/edit-status-proprietario', 'controller' => 'ProprietariosController', 'action' => 'editarStatus');

        $routes[] = array('route' => '/usuarios-index', 'controller' => 'FamiliaUsuariosController', 'action' => 'index');
        $routes[] = array('route' => '/cad-usuario', 'controller' => 'FamiliaUsuariosController', 'action' => 'cadastrarUsuario');
        $routes[] = array('route' => '/cad-primeira-familia', 'controller' => 'FamiliaUsuariosController', 'action' => 'cadastrarFamilia');
        $routes[] = array('route' => '/edit-usuario', 'controller' => 'FamiliaUsuariosController', 'action' => 'editarUsuario');

        $routes[] = array('route' => '/primeiro-acesso', 'controller' => 'PrimeiroAcessoController', 'action' => 'primeiroAcesso');
        $routes[] = array('route' => '/cad-primeiro-acesso', 'controller' => 'PrimeiroAcessoController', 'action' => 'cadastrarPrimeiroAcesso');

        $routes[] = array('route' => '/metas-mensais', 'controller' => 'MetasMensaisController', 'action' => 'lancarMetasMensais');
        $routes[] = array('route' => '/cad-metas-mensais', 'controller' => 'MetasMensaisController', 'action' => 'cadastrarMetasMensais');
        $routes[] = array('route' => '/metas-mensais-index', 'controller' => 'MetasMensaisController', 'action' => 'metasMensaisIndex');
        $routes[] = array('route' => '/obter-metas-mensais', 'controller' => 'MetasMensaisController', 'action' => 'obterMetas');
        $routes[] = array('route' => '/delete-meta-mensal', 'controller' => 'MetasMensaisController', 'action' => 'deletarMetaMensal');

        // $routes[] = array('route' => '/lembrar-despesas', 'controller' => 'DespesasLembrarController', 'action' => 'index');
        // $routes[] = array('route' => '/cadastrar-lembrar-despesas', 'controller' => 'DespesasLembrarController', 'action' => 'cadastrar');
        // $routes[] = array('route' => '/delete-desp-lembrar', 'controller' => 'DespesasLembrarController', 'action' => 'deletarDespLembrar');

        $routes[] = array('route' => '/solicitar-acesso-index', 'controller' => 'SolicitarAcessoController', 'action' => 'index');
        $routes[] = array('route' => '/cad-solicitar-acesso', 'controller' => 'SolicitarAcessoController', 'action' => 'solicitarPrimeiroAcesso');

        $routes[] = array('route' => '/conferencia-extrato-index', 'controller' => 'ConferenciaExtratoController', 'action' => 'index');
        $routes[] = array('route' => '/processar-conferencia-extrato', 'controller' => 'ConferenciaExtratoController', 'action' => 'processarConferenciaExtrato');
        $routes[] = array('route' => '/relatorio-conferencia-extrato', 'controller' => 'ConferenciaExtratoController', 'action' => 'relatorioConferenciaExtrato');
        $routes[] = array('route' => '/processar-relatorio-conferencia-extrato', 'controller' => 'ConferenciaExtratoController', 'action' => 'processarRelatorioConferenciaExtrato');
        $routes[] = array('route' => '/salvar-conferencia-extrato', 'controller' => 'ConferenciaExtratoController', 'action' => 'salvarConferenciaExtrato');

        $routes[] = array('route' => '/relatorio-despesas-index', 'controller' => 'RelatorioDespesasController', 'action' => 'index');

        $routes[] = array('route' => '/projecao-index', 'controller' => 'ProjecaoController', 'action' => 'index');
        $routes[] = array('route' => '/gerar-projecao', 'controller' => 'ProjecaoController', 'action' => 'gerarProjecao');

        $routes[] = array('route' => '/manutencao-index', 'controller' => 'ManutencaoController', 'action' => 'index');
        $routes[] = array('route' => '/cadastrar-manutencao', 'controller' => 'ManutencaoController', 'action' => 'cadastrarManutencao');
        $routes[] = array('route' => '/relatorio-manutencao', 'controller' => 'ManutencaoController', 'action' => 'relatorioManutencao');
        $routes[] = array('route' => '/buscar-peca', 'controller' => 'ManutencaoController', 'action' => 'buscarPeca');
        $routes[] = array('route' => '/processar-relatorio-manutencao', 'controller' => 'ManutencaoController', 'action' => 'processarRelatorioManutencao');
        $routes[] = array('route' => '/exibir-detalhes-manutencao', 'controller' => 'ManutencaoController', 'action' => 'exibirDetalhes');

		$this->setRoutes($routes);
	}
}