-- =============================================================================
-- Lançamento por voz: palavras-chave -> categoria / conta de investimento
-- Rodar no phpMyAdmin (aba SQL). Pode ser executado mais de uma vez: não duplica.
--
-- Regras da tabela:
--   * "palavra" é guardada SEM acento e em minúsculas (o sistema normaliza o texto falado igual).
--   * Uma linha liga a palavra a uma categoria OU a uma conta de investimento (ou às duas).
--   * Quando houver mais de uma palavra na frase, vence a mais longa
--     ("cpfl tios" ganha de "cpfl").
--   * UNIQUE(idFamilia, palavra): a mesma palavra não aponta para dois destinos.
--
-- ANTES DE RODAR: confira o id da sua família (usuarios.idFamilia) e ajuste @fam.
-- Categorias e contas são localizadas pelo NOME, então o script serve em qualquer banco.
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS voz_palavras (
  idPalavra     INT NOT NULL AUTO_INCREMENT,
  idFamilia     INT NOT NULL,
  palavra       VARCHAR(60) NOT NULL,
  idCategoria   INT NULL,
  idContaInvest INT NULL,
  descricao     VARCHAR(120) NULL,
  PRIMARY KEY (idPalavra),
  UNIQUE KEY uq_voz_familia_palavra (idFamilia, palavra),
  KEY idx_voz_categoria (idCategoria),
  KEY idx_voz_conta (idContaInvest)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @fam = 1;

-- ---------------------------------------------------------------- categorias
DROP TEMPORARY TABLE IF EXISTS tmp_voz_cat;
CREATE TEMPORARY TABLE tmp_voz_cat (
  palavra   VARCHAR(60)  NOT NULL,
  categoria VARCHAR(255) NOT NULL
) DEFAULT CHARSET=utf8mb4;

INSERT INTO tmp_voz_cat (palavra, categoria) VALUES
  -- Mercado
  ('mercado','Mercado'), ('supermercado','Mercado'), ('padaria','Mercado'), ('acougue','Mercado'),
  ('hortifruti','Mercado'), ('feira','Mercado'), ('ifood','Mercado'),
  -- Farmácia
  ('farmacia','Farmácia'), ('remedio','Farmácia'), ('remedios','Farmácia'), ('drogaria','Farmácia'),
  -- Médico
  ('medico','Médico'), ('consulta','Médico'), ('exame','Médico'), ('dentista','Médico'), ('laboratorio','Médico'),
  -- Psicólogue
  ('psicologue','Psicólogue'), ('terapia','Psicólogue'), ('psicologa','Psicólogue'), ('psicologo','Psicólogue'),
  -- Carro
  ('carro','Carro'), ('gasolina','Carro'), ('combustivel','Carro'), ('uber','Carro'), ('pedagio','Carro'),
  ('estacionamento','Carro'), ('mecanico','Carro'), ('ipva','Carro'), ('seguro do carro','Carro'),
  -- Animais
  ('animais','Animais'), ('racao','Animais'), ('veterinario','Animais'), ('vet','Animais'), ('petshop','Animais'),
  -- Cartões
  ('cartao','Cartões'), ('cartoes','Cartões'), ('fatura','Cartões'),
  -- Viagem Arg
  ('viagem','Viagem Arg'), ('argentina','Viagem Arg'), ('passagem','Viagem Arg'), ('hotel','Viagem Arg'),
  -- Loterias
  ('loteria','Loterias'), ('loterias','Loterias'), ('mega sena','Loterias'), ('aposta','Loterias'),
  -- Reforma e Construção
  ('reforma','Reforma e Construção'), ('obra','Reforma e Construção'),
  ('material de construcao','Reforma e Construção'), ('pedreiro','Reforma e Construção'),
  -- Condomínio + água
  ('condominio','Condomínio + água'),
  -- Parcelas e consórcio
  ('financiamento','Parcela financiamento'), ('emprestimo','Parcela empréstimo'), ('consorcio','Consórcio BB'),
  -- Contas Casa / Contas Tios / Casa Dom Mielle
  ('cpfl','Contas Casa'), ('luz','Contas Casa'), ('alcans','Contas Casa'),
  ('cpfl tios','Contas Tios'), ('daerp tios','Contas Tios'),
  ('iptu casa','Casa Dom Mielle'),
  -- Rolês/Supérfluos Luiz
  ('restaurante','Rolês/Supérfluos Luiz'), ('bar','Rolês/Supérfluos Luiz'), ('cinema','Rolês/Supérfluos Luiz'),
  -- Receitas
  ('salario','Sal. Líquido Luiz'), ('pensao','Pensões Mãe'),
  ('aluguel recebido','Receita Aluguel'), ('receita aluguel','Receita Aluguel'),
  ('recebi','Outras Receitas'), ('pix recebido','Outras Receitas'), ('reembolso','Outras Receitas'),
  -- Aplicação / Resgate
  ('apliquei','Aplicação'), ('aplicacao','Aplicação'), ('investi','Aplicação'),
  ('guardei','Aplicação'), ('depositei','Aplicação'),
  ('resgatei','Resgate de Aplicação'), ('resgate','Resgate de Aplicação'),
  ('saquei','Resgate de Aplicação'), ('retirei','Resgate de Aplicação');

INSERT IGNORE INTO voz_palavras (idFamilia, palavra, idCategoria)
SELECT @fam, t.palavra, c.idCategoria
FROM tmp_voz_cat t
JOIN categorias c
  ON c.idFamilia = @fam
 AND CONVERT(TRIM(c.categoria) USING utf8mb4) = CONVERT(t.categoria USING utf8mb4);

-- ------------------------------------------------------ contas de investimento
-- "poupança" sozinha e "lci"/"cofre" sozinhos ficam de fora de propósito: são ambíguos.
DROP TEMPORARY TABLE IF EXISTS tmp_voz_conta;
CREATE TEMPORARY TABLE tmp_voz_conta (
  palavra VARCHAR(60)  NOT NULL,
  titulo  VARCHAR(255) NOT NULL,
  banco   VARCHAR(255) NOT NULL
) DEFAULT CHARSET=utf8mb4;

INSERT INTO tmp_voz_conta (palavra, titulo, banco) VALUES
  ('poupex','Poupex - 96','BB'),
  ('poupanca caixa','Poupança','CEF'),
  ('poupanca cef','Poupança','CEF'),
  ('poupanca bradesco','Poupança','Bradesco'),
  ('cofre mae','Cofre mãe','PicPay'),
  ('aposentadoria','Aposentadoria','PicPay'),
  ('lci di','LCI DI Resgate Venc.','CEF'),
  ('lci resgate','LCI DI Resgate Venc.','CEF'),
  ('lci ipca','LCI CAIXA IPCA+','CEF'),
  ('cdi','CDI DI','BB');

INSERT IGNORE INTO voz_palavras (idFamilia, palavra, idContaInvest)
SELECT @fam, t.palavra, i.idContaInvest
FROM tmp_voz_conta t
JOIN contas_investimentos i
  ON i.idFamilia = @fam
 AND i.status = '1'
 AND CONVERT(i.tituloInvest USING utf8mb4) = CONVERT(t.titulo USING utf8mb4)
 AND CONVERT(i.nomeBanco USING utf8mb4) = CONVERT(t.banco USING utf8mb4);

-- ------------------------------------------------------------------ conferência
-- Palavras que NÃO acharam categoria/conta (nome diferente no seu banco). Deve voltar vazio.
SELECT 'categoria nao encontrada' AS problema, t.palavra, t.categoria AS procurado
FROM tmp_voz_cat t
LEFT JOIN voz_palavras v ON v.idFamilia = @fam AND v.palavra = t.palavra
WHERE v.idPalavra IS NULL
UNION ALL
SELECT 'conta nao encontrada', t.palavra, CONCAT(t.titulo, ' / ', t.banco)
FROM tmp_voz_conta t
LEFT JOIN voz_palavras v ON v.idFamilia = @fam AND v.palavra = t.palavra
WHERE v.idPalavra IS NULL;

DROP TEMPORARY TABLE IF EXISTS tmp_voz_cat;
DROP TEMPORARY TABLE IF EXISTS tmp_voz_conta;
