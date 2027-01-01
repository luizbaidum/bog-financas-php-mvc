-- =============================================================================
-- Fatura do cartão (importação de CSV): itens da fatura, separados de "movimentos".
-- Rodar no phpMyAdmin (aba SQL). Pode ser executado mais de uma vez.
--
--   * Aqui ficam os gastos DETALHADOS do cartão (para analisar em que se gasta).
--     O pagamento da fatura continua sendo lançado em "movimentos" como sempre.
--   * referencia = 1º dia do mês da fatura (ex.: 2026-12-01).
--   * valor: compras positivas; créditos/estornos negativos.
--   * hashLinha evita importar a mesma linha duas vezes na mesma fatura.
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS fatura_cartao (
  idItem      INT NOT NULL AUTO_INCREMENT,
  idFamilia   INT NOT NULL,
  referencia  DATE NOT NULL,
  dataCompra  DATE NOT NULL,
  descricao   VARCHAR(150) NOT NULL,
  valor       DECIMAL(12,2) NOT NULL,
  idCategoria INT NULL,
  cartaoFinal VARCHAR(10) NULL,
  tipoBanco   VARCHAR(40) NULL,
  hashLinha   CHAR(40) NOT NULL,
  PRIMARY KEY (idItem),
  UNIQUE KEY uq_fatura_hash (idFamilia, referencia, hashLinha),
  KEY idx_fatura_ref (idFamilia, referencia),
  KEY idx_fatura_categoria (idCategoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
