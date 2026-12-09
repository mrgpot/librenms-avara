<?php

// 1. Power Supply Status: .1.3.6.1.4.1.20138.2.21.0
$powerVal = \SnmpQuery::numeric()->get('.1.3.6.1.4.1.20138.2.21.0')->value();
if (is_numeric($powerVal)) {
    $stateName = 'avaraPowerStatus';
    create_state_index($stateName, [
        ['value' => 1, 'generic' => 2, 'descr' => 'Power Fault'],
        ['value' => 2, 'generic' => 0, 'descr' => 'Power Normal'],
    ]);
    discover_sensor(
        $valid['sensor'],
        'state',
        $device,
        '.1.3.6.1.4.1.20138.2.21.0',
        'powerStatus.0',
        $stateName,
        'Power Supply Status',
        1,
        1,
        null,
        null,
        null,
        null,
        (int) $powerVal
    );
}

// 2. WWAN Link & Registration Status: .1.3.6.1.4.1.20138.20.50.5.2.1.{6,7}.<idx>
$wwanCols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.5.2.1')->values() as $oidKey => $val) {
    if (preg_match('/20138\.20\.50\.5\.2\.1\.(\d+)\.(\d+)$/', (string) $oidKey, $m)) {
        $wwanCols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($wwanCols as $idx => $row) {
    $ifName = (string) ($row[3] ?? "wwan{$idx}");

    if (isset($row[6]) && is_numeric($row[6])) {
        $linkState = 'avaraWwanLinkStatus';
        create_state_index($linkState, [
            ['value' => 1, 'generic' => 0, 'descr' => 'Up'],
            ['value' => 2, 'generic' => 2, 'descr' => 'Down'],
            ['value' => 3, 'generic' => 1, 'descr' => 'Testing'],
        ]);
        discover_sensor(
            $valid['sensor'],
            'state',
            $device,
            ".1.3.6.1.4.1.20138.20.50.5.2.1.6.{$idx}",
            "wwanLink.{$idx}",
            $linkState,
            "{$ifName} Link Status",
            1,
            1,
            null,
            null,
            null,
            null,
            (int) $row[6]
        );
    }

    if (isset($row[7]) && is_numeric($row[7])) {
        $regState = 'avaraWwanRegStatus';
        create_state_index($regState, [
            ['value' => 1, 'generic' => 0, 'descr' => 'Registered'],
            ['value' => 2, 'generic' => 2, 'descr' => 'Not Registered'],
            ['value' => 3, 'generic' => 1, 'descr' => 'Searching'],
        ]);
        discover_sensor(
            $valid['sensor'],
            'state',
            $device,
            ".1.3.6.1.4.1.20138.20.50.5.2.1.7.{$idx}",
            "wwanReg.{$idx}",
            $regState,
            "{$ifName} Registration Status",
            1,
            1,
            null,
            null,
            null,
            null,
            (int) $row[7]
        );
    }
}
