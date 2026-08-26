<?php

/**
 * Helper simples de proteção CSRF.
 *
 * Como funciona:
 * 1. Ao exibir um formulário, chamamos Csrf::field() para gerar um
 *    <input hidden> com um token aleatório salvo na sessão.
 * 2. Ao receber o POST, chamamos Csrf::validate() no início do
 *    Controller. Se o token enviado não bater com o da sessão,
 *    a requisição é rejeitada — isso impede que um site externo
 *    monte um formulário escondido que exclui/cadastra dados
 *    usando a sessão logada do usuário sem ele saber.
 */
class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    public static function token(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /** Gera o <input type="hidden"> pronto para colocar dentro do <form>. */
    public static function field(): string
    {
        $token = htmlspecialchars(self::token());
        return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$token}\">";
    }

    /** Confere o token enviado no POST contra o da sessão. */
    public static function validate(?string $tokenRecebido): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION[self::SESSION_KEY]) || empty($tokenRecebido)) {
            return false;
        }

        return hash_equals($_SESSION[self::SESSION_KEY], $tokenRecebido);
    }
}
