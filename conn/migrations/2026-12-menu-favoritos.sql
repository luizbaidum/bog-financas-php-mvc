-- =============================================================================
-- Menu: itens favoritos por usuário (grupo "Favoritos" da barra lateral)
-- Rodar no phpMyAdmin (aba SQL). Pode ser executado mais de uma vez.
--
--   * "rota" é a rota do item do menu (ex.: 'movimentos-index'), como em Menu::$routes.
--   * UNIQUE(idUsuario, rota): o mesmo item não é favoritado duas vezes pelo mesmo usuário.
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS menu_favoritos (
  idFavorito INT NOT NULL AUTO_INCREMENT,
  idFamilia  INT NOT NULL,
  idUsuario  INT NOT NULL,
  rota       VARCHAR(80) NOT NULL,
  PRIMARY KEY (idFavorito),
  UNIQUE KEY uq_fav_usuario_rota (idUsuario, rota),
  KEY idx_fav_familia (idFamilia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
