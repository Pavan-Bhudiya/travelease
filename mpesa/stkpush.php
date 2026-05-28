<?php
require_once __DIR__ . '/access_token.php';

function initiateSTKPush($phone, $amount, $booking_id, $payment_id) {
    $token = getAccessToken();
    if (!$token) {
        return (object)[
            'ResponseCode' => '1',
            'errorMessage' => 'Could not obtain access token.'
        ];
    }

    $timestamp = date('YmdHis');
    $password  = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);

    $url = (MPESA_ENV === 'sandbox')
        ? 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
        : 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

    // IMPORTANT: Amount must be a string
    $postData = [
        'BusinessShortCode' => MPESA_SHORTCODE,
        'Password'          => $password,
        'Timestamp'         => $timestamp,
        'TransactionType'   => 'CustomerPayBillOnline',
        'Amount'            => (string) $amount,   // <-- cast to string
        'PartyA'            => $phone,
        'PartyB'            => MPESA_SHORTCODE,
        'PhoneNumber'       => $phone,
        'CallBackURL'       => MPESA_CALLBACK_URL,
        'AccountReference'  => 'TravelEase' . $booking_id,
        'TransactionDesc'   => 'Booking payment'
    ];

    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ]);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_TIMEOUT, 60);
    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    // Log the raw response for debugging (check your PHP error log)
    error_log("STK Push response HTTP $httpCode: " . $response);

    if ($httpCode !== 200) {
        return (object)[
            'ResponseCode' => '1',
            'errorMessage' => "HTTP error $httpCode – " . $response
        ];
    }

    return json_decode($response);
}