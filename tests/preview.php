<?php

declare(strict_types=1);

// Vorschau der Kachel ohne Symcon: php -S localhost:8000 tests/preview.php
// Die Farben und Abstände sind nur nachgestellt, maßgeblich ist der Test in Symcon.

$module = __DIR__ . '/../ThermostatTile';
$payload = [
    'configured' => true, 'name' => 'Wohnzimmer', 'actual' => 22.8, 'setpoint' => 21.0, 'humidity' => 44,
    'valve'      => false, 'valveSince' => time() - 5400, 'mode' => 0, 'profile' => 1, 'autoProfile' => true, 'comfort' => 22.0,
    'lowering'   => 17.5, 'window' => false, 'holidayEnd' => null,
    'schedule'   => [
        ...array_fill(0, 5, [
            ['start' => 0, 'temp' => 18.0], ['start' => 270, 'temp' => 23.0], ['start' => 390, 'temp' => 21.0],
            ['start' => 960, 'temp' => 22.0], ['start' => 1200, 'temp' => 18.0]
        ]),
        ...array_fill(0, 2, [
            ['start' => 0, 'temp' => 18.0], ['start' => 420, 'temp' => 23.0], ['start' => 1020, 'temp' => 21.0], ['start' => 1200, 'temp' => 18.0]
        ])
    ],
    'can'        => ['setpoint' => true, 'mode' => true, 'profile' => true, 'comfort' => true, 'lowering' => true]
];

if (isset($_GET['frame'])) {
    $dark = isset($_GET['dark']);
    if (isset($_GET['open'])) {
        $payload = array_merge($payload, ['actual' => 20.3, 'valve' => true, 'window' => true]);
    }
    if (isset($_GET['window'])) {
        $payload['window'] = true;
    }
    if (isset($_GET['noschedule'])) {
        $payload['schedule'] = null;
    }
    if (isset($_GET['manual'])) {
        $payload['mode'] = 1;
    }
    if (isset($_GET['empty'])) {
        $payload = ['configured' => false];
    }
    $texts = json_decode(file_get_contents($module . '/locale.json'), true)['translations']['de'];
    $flags = JSON_THROW_ON_ERROR | JSON_HEX_TAG;
    echo '<!DOCTYPE html><html lang="de"><meta charset="utf-8"><style>:root{--accent-color:#1a73e8;--margin-top:40px;--margin-bottom:0px;'
        . ($dark ? '--content-color:#eee;--card-color:#24282e' : '--content-color:#222;--card-color:#fff')
        . '}body{margin:var(--margin-top) 0 0;background:var(--card-color);font-family:Poppins,sans-serif}</style><body><script>'
        . 'const texts=' . json_encode($texts, $flags) . ';function translate(t){return texts[t]??t}'
        . 'let mock=' . json_encode($payload, $flags) . ';'
        . 'function requestAction(i,v){console.log(i,v);if(i==="SetPoint"){mock.setpoint=v}if(i==="Mode"){mock.mode=v}if(i==="Profile"){mock.profile=v}'
        . 'if(i==="Comfort"){mock.setpoint=mock.comfort}if(i==="Lowering"){mock.setpoint=mock.lowering}'
        . 'mock.valve=mock.setpoint>mock.actual;setTimeout(()=>handleMessage(JSON.stringify(mock)),500)}</script>'
        . file_get_contents($module . '/module.html')
        . '<script>document.querySelectorAll("#tile *").forEach(e=>{if(!e.children.length&&texts[e.textContent])e.textContent=texts[e.textContent]});'
        . 'handleMessage(JSON.stringify(mock));</script></body></html>';
    return;
}

$frames = [
    ['', 330, 370], ['&open', 330, 370], ['&dark&open', 330, 370], ['&empty', 330, 370],
    ['', 170, 190], ['&open', 380, 200], ['', 900, 560], ['&dark', 390, 760]
];
echo '<!DOCTYPE html><meta charset="utf-8"><title>Vorschau</title><body style="background:#cfd4da;display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start">';
foreach ($frames as [$query, $width, $height]) {
    echo "<iframe src=\"/?frame$query\" width=\"$width\" height=\"$height\" style=\"border:0;border-radius:14px\"></iframe>";
}
