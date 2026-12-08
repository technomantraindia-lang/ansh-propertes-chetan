<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Auth.php';

use App\Auth;

Auth::sendNoCacheHeaders();
Auth::logout();
header('Location: login.php?logged_out=1');
exit;
