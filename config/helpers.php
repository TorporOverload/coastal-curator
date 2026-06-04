<?php

function esc(mixed $val): string
{
    // Accept any scalar (ints, floats, null, bool) so callers can pass DB
    // values without an explicit cast. NULL becomes empty string; bool
    // becomes "1"/"" to match PHP's normal string coercion.
    if ($val === null) {
        return '';
    }
    return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function pagination(int $total, int $per_page, int $current): array
{
    $total_pages = max(1, ceil($total / $per_page));
    $current = max(1, min($current, $total_pages));
    return ['total' => $total_pages, 'current' => $current, 'offset' => ($current - 1) * $per_page];
}

/**
 * Resolve an artwork image_path for output in <img src=...>. Seed rows store
 * full https:// Unsplash URLs; real artist submissions store relative paths
 * like "uploads/abc.jpg". Returns the URL as-is for the first case, prepends
 * BASE_URL for the second.
 */
function image_url(string $path): string
{
    if ($path === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    $path = ltrim($path, '/');

    if (strncmp($path, 'public/', 7) !== 0) {
        $path = 'public/' . $path;
    }

    return BASE_URL . $path;
}

/**
 * Cache-busting query string for a static asset, based on its mtime.
 * Used as: <link rel="stylesheet" href="css/style.css?v=<?= asset_ver(... ) ?>">
 */
function asset_ver(string $abs_path): int
{
    $t = @filemtime($abs_path);
    return $t ?: time();
}

function respond(bool $ok, string $message, array $extra = []): void
{
    header("Content-Type: application/json");
    echo json_encode(array_merge(["ok" => $ok, "message" => $message], $extra));
    exit();
}
