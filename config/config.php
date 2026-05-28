<?php
    session_start();

    //site
    define('SITE_URL', 'http://localhost/travelease');   
    define('UPLOAD_DIR', __DIR__ . '/../uploads/');

    // dynamic pricing rules//
    define('PEAK_MONTHS','6,7,8,12');
    //20% INCREASE IN PEAK
    define('PEAK_MULTIPLIER',1.2);
    
    define('OFF_PEAK_MULTIPLIER',0.9);

    //IF BOOKED 30 days BEFORE TRAVEL
    define('EARLY_BIRD_DAYS',30);
    // 5% off
    define('EARLY_BIRD_DISCOUNT',0.05);

    //book within 7 days of travel
    define('LAST_MINUTE_DAYS',7);
    //10% extra
    define('LAST_MINUTE_SURCHARGE',0.10);

    //more than 4 people
    define('GROUP_DISCOUNT_THRESHOLD',2);
    //400ksh off
    define('GROUP_DISCOUNT_PER_PERSON',400);

    //database
    require_once 'database.php';
    require_once __DIR__ . '/../env/env.php';


    
?>