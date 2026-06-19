<?php 
$url = "https://pphub.click/firebase-ppcma/servertofirebase.php";

$context = stream_context_create(array(
    'http' => array(
        'method' => 'POST',
        'header' => array('Content-type: application/x-www-form-urlencoded'),
        'content' => http_build_query(
            array(
                'userId' => "admin",
                'message' => "test",
                'title' => "coba",
                'code' => "inbox",
            )
        ),
        'timeout' => 60
    )
));

$resp = file_get_contents($url, FALSE, $context);

var_dump($resp);
die();
?>