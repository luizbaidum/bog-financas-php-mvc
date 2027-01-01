-- =============================================================================
-- Cadastro de cartões (nome, final e proprietário).
-- Rodar no phpMyAdmin (aba SQL). Pode ser executado mais de uma vez.
--
--   * finalCartao: 4 últimos dígitos (é o "Final do cartao" do CSV da fatura).
--   * O mesmo final não pode ser cadastrado duas vezes na família.
--   * status é ENUM('0','1') como nas demais tabelas (1 = ativo).
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cartoes (
  idCartao       INT NOT NULL AUTO_INCREMENT,
  idFamilia      INT NOT NULL,
  nomeCartao     VARCHAR(60) NOT NULL,
  finalCartao    CHAR(4) NOT NULL,
  idProprietario INT NOT NULL,
  status         ENUM('0','1') NOT NULL DEFAULT '1',
  PRIMARY KEY (idCartao),
  UNIQUE KEY uq_cartao_final (idFamilia, finalCartao),
  KEY idx_cartao_prop (idProprietario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
