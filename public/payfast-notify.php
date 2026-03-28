<?php

header('HTTP/1.0 200 OK');
flush();

define('SANDBOX_MODE', true);
$pfHost = SANDBOX_MODE ? 'sandbox.payfast.co.za' : 'www.payfast.co.za';

// Posted variables from ITN
$pfData = $_POST;

// Log POST
file_put_contents('log.txt', date('Y-m-d H:i:s') . " | POST: " . print_r($pfData, true) . "\n", FILE_APPEND);
