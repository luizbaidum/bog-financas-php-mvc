<?php

namespace src\Controllers;

use MF\Controller\Controller;
use src\Models\Favoritos\FavoritosDAO;
use src\System\Menu;

class FavoritosController extends Controller {

    /**
     * Marca/desmarca um item do menu como favorito do usuário logado.
     * Só aceita rotas que existem no menu (Menu::$routes).
     */
    public function alternar()
    {
        if (!$this->isSetPost()) {
            $this->responderJson(false, 'Requisição inválida.');
        }

        $rota = trim((string) ($_POST['rota'] ?? ''));

        if (!in_array($rota, (new Menu())->todasRotas(), true)) {
            $this->responderJson(false, 'Item de menu inválido.');
        }

        $id_usuario = (int) ($_SESSION['user'] ?? 0);

        if ($id_usuario <= 0) {
            $this->responderJson(false, 'Sessão inválida.');
        }

        try {
            $dao = new FavoritosDAO();

            if ($dao->existe($id_usuario, $rota)) {
                $dao->remover($id_usuario, $rota);
                $favorito = false;
            } else {
                $dao->adicionar($id_usuario, $rota);
                $favorito = true;
            }
        } catch (\Throwable $e) {
            errorHandler(1, $e->getMessage(), $e->getFile(), $e->getLine());
            $this->responderJson(false, 'Não foi possível atualizar os favoritos.');
        }

        $this->responderJson(true, 'OK', ['favorito' => $favorito]);
    }
}
