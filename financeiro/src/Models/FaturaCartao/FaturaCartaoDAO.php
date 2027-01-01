<?php

namespace src\Models\FaturaCartao;

use MF\Model\Model;

/**
 * Itens da fatura do cartão. Consultas em uma linha só: o escopo de família do SQLActions
 * depende de "FROM tabela" e "WHERE" separados por espaço. status é ENUM('0','1').
 */
class FaturaCartaoDAO extends Model {

    /** Despesas ativas (as únicas categorias que fazem sentido para gasto de cartão). */
    public function categoriasDespesa(): array
    {
        $query = "SELECT idCategoria, categoria, tipo, sinal FROM categorias WHERE status = '1' AND tipo = 'D' ORDER BY categoria";

        return $this->sql_actions->executarQuery($query) ?: [];
    }

    /** @return string[] hashes já gravados nessa fatura */
    public function hashesDaReferencia(string $referencia): array
    {
        $query = 'SELECT hashLinha FROM fatura_cartao WHERE referencia = ?';

        return array_column($this->sql_actions->executarQuery($query, [$referencia]) ?: [], 'hashLinha');
    }

    public function inserir(array $dados): bool
    {
        return (bool) $this->cadastrar(new FaturaCartaoEntity, $dados)['result'];
    }

    public function referencias(): array
    {
        $query = 'SELECT referencia, COUNT(*) AS qtd, SUM(valor) AS total FROM fatura_cartao WHERE 1 = 1 GROUP BY referencia ORDER BY referencia DESC';

        return $this->sql_actions->executarQuery($query) ?: [];
    }

    public function itens(string $referencia): array
    {
        $query = 'SELECT fatura_cartao.idItem, fatura_cartao.dataCompra, fatura_cartao.descricao, fatura_cartao.valor, fatura_cartao.idCategoria, fatura_cartao.cartaoFinal, fatura_cartao.tipoBanco FROM fatura_cartao WHERE fatura_cartao.referencia = ? ORDER BY fatura_cartao.dataCompra DESC, fatura_cartao.idItem DESC';

        return $this->sql_actions->executarQuery($query, [$referencia]) ?: [];
    }

    public function totaisPorCategoria(string $referencia): array
    {
        $query = "SELECT COALESCE(categorias.categoria, 'Sem categoria') AS categoria, (fatura_cartao.valor < 0) AS estorno, SUM(fatura_cartao.valor) AS total, COUNT(*) AS qtd FROM fatura_cartao LEFT JOIN categorias ON categorias.idCategoria = fatura_cartao.idCategoria WHERE fatura_cartao.referencia = ? GROUP BY fatura_cartao.idCategoria, categorias.categoria, (fatura_cartao.valor < 0) ORDER BY total DESC";

        return $this->sql_actions->executarQuery($query, [$referencia]) ?: [];
    }

    public function atualizarCategoria(int $id_item, ?int $id_categoria): void
    {
        $query = 'UPDATE fatura_cartao SET idCategoria = ? WHERE idItem = ? AND idFamilia = ? AND (valor > 0 OR idCategoria IS NOT NULL)';

        $this->sql_actions->executarQuery($query, [$id_categoria, $id_item, $this->sql_actions->getFamiliaAtual()], false);
    }

    public function excluirReferencia(string $referencia): int
    {
        $query = 'DELETE FROM fatura_cartao WHERE referencia = ? AND idFamilia = ?';

        return (int) $this->sql_actions->executarQuery($query, [$referencia, $this->sql_actions->getFamiliaAtual()], false);
    }

    /** Palavras de voz (usadas só para sugerir categoria). */
    public function palavrasVoz(): array
    {
        return $this->sql_actions->executarQuery('SELECT palavra, idCategoria FROM voz_palavras WHERE idCategoria IS NOT NULL AND idContaInvest IS NULL AND 1 = 1') ?: [];
    }
}
