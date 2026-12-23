<?php

namespace MF\Security;

/**
 * Proteção contra CSRF (Cross-Site Request Forgery).
 *
 * Um token aleatório fica guardado na sessão e é impresso na página
 * (<meta name="csrf-token"> e campo oculto "_csrf" nos formulários).
 * Toda requisição que altera dados precisa devolver esse token, no header
 * "X-CSRF-Token" (chamadas fetch) ou no campo "_csrf" (formulários comuns).
 * Outro site não consegue ler o token, então não consegue forjar a requisição.
 */
class Csrf
{
    private const CHAVE_SESSAO = 'csrf';
    public const CAMPO = '_csrf';
    public const HEADER = 'HTTP_X_CSRF_TOKEN';

    /**
     * Token da sessão atual (gerado na primeira chamada).
     */
    public static function token(): string
    {
        // Ex.: a tela de login é renderizada logo após o logout, com a sessão já destruída.
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Sessao::iniciar();
        }

        if (empty($_SESSION[self::CHAVE_SESSAO]) || !is_string($_SESSION[self::CHAVE_SESSAO])) {
            $_SESSION[self::CHAVE_SESSAO] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CHAVE_SESSAO];
    }

    /**
     * Gera um token novo. Chamar após o login (troca de privilégio).
     */
    public static function renovar(): void
    {
        unset($_SESSION[self::CHAVE_SESSAO]);
        self::token();
    }

    /**
     * Confere o token enviado pelo cliente com o da sessão.
     */
    public static function validar(): bool
    {
        $esperado = $_SESSION[self::CHAVE_SESSAO] ?? '';

        if (!is_string($esperado) || $esperado === '') {
            return false;
        }

        $recebido = $_SERVER[self::HEADER] ?? ($_POST[self::CAMPO] ?? '');

        if (!is_string($recebido) || $recebido === '') {
            return false;
        }

        return hash_equals($esperado, $recebido);
    }

    /**
     * <input type="hidden"> pronto para colocar dentro de um <form method="post">.
     */
    public static function campo(): string
    {
        return '<input type="hidden" name="' . self::CAMPO . '" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
