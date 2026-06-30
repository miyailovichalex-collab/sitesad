<?php
/**
 * Прокси для Disney API
 * Браузер дергает этот файл вместо api.disneyapi.dev напрямую.
 * Это обходит CORS и позволяет ставить User-Agent (без него Disney отдаёт 403).
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

$page      = isset($_GET['page'])     ? max(1, (int)$_GET['page'])     : 1;
$pageSize  = isset($_GET['pageSize']) ? max(1, (int)$_GET['pageSize']) : 8;
$pageSize  = min(50, $pageSize);

$url = 'https://api.disneyapi.dev/character?page=' . $page . '&pageSize=' . $pageSize;

// Пытаемся через cURL (есть в OpenServer почти всегда)
function fetch_disney($url) {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Accept-Language: en-US,en;q=0.9',
            ],
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        return ['body' => $body, 'code' => $code, 'err' => $err];
    }

    // Фолбэк через file_get_contents (если cURL выключен)
    $ctx = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'timeout'       => 10,
            'header'        => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36\r\n" .
                               "Accept: application/json\r\n",
            'ignore_errors' => true,
        ],
        'ssl'  => [
            'verify_peer'      => false,
            'verify_peer_name' => false,
        ],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    $code = 0;
    if (isset($http_response_header[0])) {
        if (preg_match('#HTTP/\S+\s+(\d+)#', $http_response_header[0], $m)) {
            $code = (int)$m[1];
        }
    }
    return ['body' => $body, 'code' => $code, 'err' => $body === false ? 'fetch failed' : ''];
}

$res = fetch_disney($url);

if ($res['code'] === 200 && $res['body']) {
    // Прокидываем как есть
    echo $res['body'];
    exit;
}

// Если упало — отдаём заранее заготовленный список (запасные персонажи)
http_response_code(200); // фронт продолжит работу
echo json_encode([
    'fallback' => true,
    'reason'   => 'Disney API недоступен (HTTP ' . $res['code'] . ': ' . $res['err'] . ')',
    'data' => [
        ['name' => 'Mickey Mouse',     'imageUrl' => 'https://static.wikia.nocookie.net/disney/images/4/41/Mickey_Mouse.png/revision/latest?cb=20140607231147', 'films' => ['Steamboat Willie']],
        ['name' => 'Minnie Mouse',     'imageUrl' => 'https://static.wikia.nocookie.net/disney/images/0/0c/Minnie_Mouse_pose.png/revision/latest?cb=20140618042446', 'films' => ['Mickey & Friends']],
        ['name' => 'Donald Duck',      'imageUrl' => 'https://static.wikia.nocookie.net/disney/images/4/41/Donald_Duck.png/revision/latest?cb=20180630212403', 'films' => ['The Wise Little Hen']],
        ['name' => 'Goofy',            'imageUrl' => 'https://static.wikia.nocookie.net/disney/images/d/d3/Profile_-_Goofy.png/revision/latest?cb=20190329024206', 'films' => ['A Goofy Movie']],
        ['name' => 'Elsa',             'imageUrl' => 'https://static.wikia.nocookie.net/disney/images/2/2e/Profile_-_Elsa.jpeg/revision/latest?cb=20191024041109', 'films' => ['Frozen']],
        ['name' => 'Anna',             'imageUrl' => 'https://static.wikia.nocookie.net/disney/images/2/27/Profile_-_Anna.jpeg/revision/latest?cb=20200122014156', 'films' => ['Frozen']],
        ['name' => 'Simba',            'imageUrl' => 'https://static.wikia.nocookie.net/disney/images/9/95/Profile_-_Simba.jpeg/revision/latest?cb=20191013184234', 'films' => ['The Lion King']],
        ['name' => 'Buzz Lightyear',   'imageUrl' => 'https://static.wikia.nocookie.net/disney/images/3/30/Profile_-_Buzz_Lightyear.jpeg/revision/latest?cb=20190329015411', 'films' => ['Toy Story']],
    ],
]);
