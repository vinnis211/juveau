<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=UTF-8');

echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>PHP Test Page</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 3rem auto; max-width: 600px; text-align: center; }
    h1  { color: #2c3e50; }
    p   { color: #555; }
  </style>
</head>
<body>
  <h1>✅ PHP is working!</h1>
  <p>Current server time: <strong>{date('Y-m-d H:i:s')}</strong></p>
  <p>PHP version: <strong>{PHP_VERSION}</strong></p>
</body>
</html>
HTML;
