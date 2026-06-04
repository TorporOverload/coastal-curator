<?php

/**
 * public/index.php
 *
 * This is the ONLY entry point exposed to the web (via .htaccess rewriting).
 * All requests are funneled here, and this file routes them to the appropriate
 * view or handler based on the REQUEST_URI.
 *
 * Static assets (css/, js/, uploads/) are served directly by .htaccess
 * without hitting this file.
 */

// Define the absolute path to project root
define("BASE_PATH", dirname(__DIR__));

// Load global configuration and bootstrap
require BASE_PATH . "/config/config.php";
require BASE_PATH . "/common/bootstrap.php";

// Parse the URL path (strip domain + query string)
$request = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) ?? "/";

// Normalize the app base so routes work from /coastal-curator/
$basePath = rtrim(BASE_URL, "/");
if ($basePath !== "" && $basePath !== "/" && str_starts_with($request, $basePath)) {
    $request = substr($request, strlen($basePath));
}

$request = rtrim($request, "/");

// Treat direct front-controller access as the home page
if ($request === "" || $request === "/index.php" || $request === "/public/index.php") {
    $request = "/";
} elseif (str_ends_with($request, ".php")) {
    $request = substr($request, 0, -4);
}

// Load the header navigation (skip for JSON-only routes. they must not have
//    HTML prepended to their response body).
$json_only_routes = ["/admin/search"];
$is_handler_route = str_starts_with($request, "/handle/")
                 || in_array($request, $json_only_routes, true);
if (!$is_handler_route) {
    require BASE_PATH . "/includes/nav.php";
}

// Router: Match URL to views or handlers
switch ($request) {
    // ========== PUBLIC PAGES ==========

    case "/":
        require BASE_PATH . "/views/home.php";
        break;

    case "/gallery":
        require BASE_PATH . "/views/gallery.php";
        break;

    case "/submit":
        require BASE_PATH . "/views/submit.php";
        break;

    case "/contact":
        require BASE_PATH . "/views/contact.php";
        break;

    case "/artwork":
        require BASE_PATH . "/views/artwork.php";
        break;

    case "/confirmation":
        require BASE_PATH . "/views/confirmation.php";
        break;

    case "/privacy":
        require BASE_PATH . "/views/legal/privacy.php";
        break;

    case "/terms":
        require BASE_PATH . "/views/legal/terms.php";
        break;

    // ========== FORM HANDLERS (POST) ==========

    case "/handle/contact":
        require BASE_PATH . "/handlers/contact.php";
        break;

    case "/handle/newsletter":
        require BASE_PATH . "/handlers/newsletter.php";
        break;

    case "/handle/submit":
        require BASE_PATH . "/handlers/submit.php";
        break;

    // ========== ADMIN PAGES ==========

    case "/admin":
    case "/admin/":
    case "/admin/dashboard":
        require BASE_PATH . "/views/admin/dashboard.php";
        break;

    case "/admin/login":
        require BASE_PATH . "/views/admin/login.php";
        break;

    case "/admin/logout":
        require BASE_PATH . "/views/admin/logout.php";
        break;

    case "/admin/artwork":
        require BASE_PATH . "/views/admin/artwork.php";
        break;

    case "/admin/search":
        require BASE_PATH . "/views/admin/search_artworks.php";
        break;

    // ========== ADMIN HANDLERS (POST) ==========

    case "/handle/admin/artwork-action":
        require BASE_PATH . "/handlers/admin/artwork_action.php";
        break;

    case "/handle/admin/feature-add":
        require BASE_PATH . "/handlers/admin/feature_add.php";
        break;

    case "/handle/admin/feature-remove":
        require BASE_PATH . "/handlers/admin/feature_remove.php";
        break;

    case "/handle/admin/feature-reorder":
        require BASE_PATH . "/handlers/admin/feature_reorder.php";
        break;

    case "/handle/admin/medium-add":
        require BASE_PATH . "/handlers/admin/medium_add.php";
        break;

    case "/handle/admin/medium-delete":
        require BASE_PATH . "/handlers/admin/medium_delete.php";
        break;

    case "/handle/admin/newsletter-export":
        require BASE_PATH . "/handlers/admin/newsletter_export.php";
        break;

    // ========== 404 NOT FOUND ==========

    default:
        http_response_code(404); ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>404 - Page Not Found</title>
            <link rel="stylesheet" href="<?= BASE_URL ?>public/css/style.css">
        </head>
        <body>
            <main style="padding: 60px 32px; text-align: center; max-width: 640px; margin: 0 auto;">
                <h1 style="font-size: 48px; color: var(--primary); margin-bottom: 16px;">404</h1>
                <p style="font-size: 18px; color: var(--on-surface-variant); margin-bottom: 24px;">
                    The page you're looking for doesn't exist.
                </p>
                <a href="<?= BASE_URL ?>" class="home">
                    Return Home
                </a>
            </main>
        </body>
        </html>

        <?php
        break;
}

// 6. Load the footer (handler routes exit() before reaching here, but guard anyway)
if (!$is_handler_route) {
    require_once BASE_PATH . "/includes/footer.php";
}
?>
