<?php

function require_admin(): void
{
    if (empty($_SESSION["admin_id"])) {
        redirect(BASE_URL . "admin/login.php");
    }
}

function admin_respond(bool $ok, string $message, array $extra = []): void
{
    header("Content-Type: application/json");
    echo json_encode(array_merge(["success" => $ok, "message" => $message], $extra));
    exit();
}

function admin_logout(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];

    // Clear the session cookie if one exists

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 3600,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"],
        );
    }

    session_destroy();

    redirect(BASE_URL . "admin/login.php");
}
