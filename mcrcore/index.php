<?php
require_once('/var/www/html/ci_guard.php');
$uiPath = '/home/mphatic/Desktop/gnresearch/mcr core/static/index.html';
if (!is_file($uiPath)) {
    http_response_code(503);
    echo "MCR Core UI is initializing...";
    exit;
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
readfile($uiPath);
