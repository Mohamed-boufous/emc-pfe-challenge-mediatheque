<?php

// Apache/PHP may omit process environment variables from the PHP superglobals.
// Supply the same runtime context to the HTTP and CLI entry points.
$_SERVER['APP_ENV'] ??= getenv('APP_ENV') ?: 'prod';
$_SERVER['APP_DEBUG'] ??= getenv('APP_DEBUG') === '1' ? '1' : '0';
