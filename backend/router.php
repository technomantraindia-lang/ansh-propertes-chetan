<?php

declare(strict_types=1);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$docRoot = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');

// Block direct web access to backend internals and SQL files
if (preg_match('#^/backend/(app|storage|database)(/|$)#i', $uriPath) || strcasecmp($uriPath, '/backend/router.php') === 0) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

// Redirect /admin or /admin/ cleanly to /admin/login.php
if (preg_match('#^/admin/?$#i', $uriPath)) {
    header('Location: /admin/login.php', true, 302);
    return true;
}

// Serve clean /admin/* routes internally from backend/admin/*
if (preg_match('#^/admin/(index\.php|login\.php|edit\.php|logout\.php|style\.css)$#i', $uriPath, $m)) {
    $file = strtolower($m[1]);
    $target = __DIR__ . '/admin/' . $file;
    if ($file === 'style.css' && is_file($target)) {
        header('Content-Type: text/css; charset=UTF-8');
        readfile($target);
        return true;
    }
    if (is_file($target)) {
        chdir(__DIR__ . '/admin');
        $_SERVER['SCRIPT_FILENAME'] = $target;
        $_SERVER['PHP_SELF'] = '/admin/' . $file;
        require $target;
        return true;
    }
}

// Serve default index.html for /
if ($uriPath === '/') {
    $indexFile = $docRoot . DIRECTORY_SEPARATOR . 'index.html';
    if (is_file($indexFile)) {
        header('Content-Type: text/html; charset=UTF-8');
        readfile($indexFile);
        return true;
    }
}

// Let PHP built-in server serve existing files normally
$candidate = realpath($docRoot . $uriPath);
if ($candidate && str_starts_with($candidate, $docRoot) && is_file($candidate)) {
    return false;
}

return false;
