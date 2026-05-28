<?php
// Daraja callback endpoint (for production use you'd update the booking here)
file_put_contents(__DIR__ . '/callback_log.txt', json_encode(file_get_contents('php://input')) . PHP_EOL, FILE_APPEND);
http_response_code(200);