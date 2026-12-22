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
     * Encerra a sessão por completo: limpa os dados, apaga o cookie e destrói a sessão no servidor.
     */
    public static function encerrar(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'domain'   => $p['domain'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }

        session_destroy();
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
