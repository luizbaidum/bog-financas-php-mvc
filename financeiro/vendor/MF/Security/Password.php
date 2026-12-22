<?php

namespace MF\Security;

/**
 * Hash e verificação de senhas.
 *
 * Senhas novas usam password_hash (bcrypt/argon, com salt).
 * Senhas antigas gravadas como MD5 (32 caracteres hexadecimais) continuam sendo aceitas
 * no login e devem ser regravadas com hash moderno assim que o usuário entrar (precisaRehash).
 */
class Password
{
    public static function hash(string $senha): string
    {
        return password_hash($senha, PASSWORD_DEFAULT);
    }

    public static function verify(string $senha, ?string $armazenada): bool
    {
        $armazenada = (string) $armazenada;

        if ($armazenada === '') {
            return false;
        }

        if (self::isLegado($armazenada)) {
            return hash_equals(strtolower($armazenada), md5($senha));
        }

        return password_verify($senha, $armazenada);
    }

    /**
     * true quando a senha armazenada é MD5 antigo ou usa parâmetros de hash desatualizados.
     */
    public static function precisaRehash(?string $armazenada): bool
    {
        $armazenada = (string) $armazenada;

        return self::isLegado($armazenada) || password_needs_rehash($armazenada, PASSWORD_DEFAULT);
    }

    /**
     * Gasta o mesmo tempo de uma verificação real. Usado quando o login não existe,
     * para não revelar pela demora da resposta se um login está cadastrado.
     */
    public static function verificacaoFalsa(string $senha): void
    {
        static $hash_falso = null;
        $hash_falso ??= password_hash('senha-inexistente', PASSWORD_DEFAULT);

        password_verify($senha, $hash_falso);
    }

    private static function isLegado(string $armazenada): bool
    {
        return (bool) preg_match('/^[a-f0-9]{32}$/i', $armazenada);
    }
}
