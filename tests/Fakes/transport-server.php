<?php

// Router for `php -S`, used by SafeHttpTransportTest to exercise real transfers

switch (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) {
    case '/ok':
        echo 'ok';
        break;

    case '/big':
        // 3 MB without Content-Length
        for ($i = 0; $i < 300; $i++) {
            echo str_repeat('a', 10_000);
            flush();
        }
        break;

    case '/declared':
        // Announces far more than it sends, then keeps the connection open
        header('Content-Length: 99999999');
        echo 'small';
        flush();
        sleep(5);
        break;

    case '/slow':
        // One byte every half second, never finishing within the test's timeout
        for ($i = 0; $i < 20; $i++) {
            echo 'a';
            flush();
            usleep(500_000);
        }
        break;

    default:
        http_response_code(404);
}
