<?php

namespace MF\Security;

/**
 * Sessão PHP com configuração segura.
 *
 *  - Cookie HttpOnly (JavaScript não lê o cookie de sessão — reduz o estrago de um XSS);
 *  - SameSite=Lax (o navegador não envia o cookie em POSTs vindos de outros sites);
 *  - Secure quando a requisição é HTTPS (o cookie não trafega em HTTP puro);
 *  - strict mode (o PHP não aceita um ID de sessão inventado pelo cliente);
 *  - ID novo a cada login (impede fixação de sessão).
 */
class Sessao
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    /**
     * Troca o ID da sessão mantendo os dados. Chamar logo após autenticar o usuário.
     */
    public static function regenerar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Encerra a sessão do usuário: apaga todos os dados, destrói a sessão antiga no servidor
     * e já entrega um ID novo e vazio (o ID antigo deixa de valer).
     *
     * A sessão continua ativa (vazia) de propósito: a tela de login exibida logo após o
     * logout precisa gravar o token CSRF, e isso só funciona se o cookie da sessão nova
     * sair aqui, antes de qualquer HTML ser enviado.
     */
    public static function encerrar(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            self::iniciar();
        }

        $_SESSION = [];
        session_regenerate_id(true);
    }

    private static function isHttps(): bool
    {
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));

        return $https === 'on'
            || $https === '1'
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }
}
