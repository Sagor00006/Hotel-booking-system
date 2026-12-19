<?php
/**
 * Common helper functions for escaping, formatting, JSON responses, and flash messages.
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatBDT(float|int|string $amount): string
{
    return '৳' . number_format((float)$amount, 0, '.', ',');
}

function formatDate(string $dateStr): string
{
    $ts = strtotime($dateStr);
    return $ts ? date('d M Y', $ts) : $dateStr;
}

function jsonResponse(bool $success, string $message, mixed $data = null, int $statusCode = 200): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success, danger, warning, info
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function currentUrl(): string
{
    return $_SERVER['REQUEST_URI'] ?? '/';
}
