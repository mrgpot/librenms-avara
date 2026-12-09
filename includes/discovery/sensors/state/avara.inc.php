<?php

// 1. Power Supply Status: .1.3.6.1.4.1.20138.253.50.1.0 (1 = Normal)
$powerVal = \SnmpQuery::numeric()->get('.1.3.6.1.4.1.20138.253.50.1.0')->value();
if (is_numeric($powerVal)) {
    $stateName = 'avaraPowerStatus';
    create_state_index($stateName, [
        ['value' => 1, 'generic' => 0, 'descr' => 'Power Normal'],
        ['value' => 2, 'generic' => 2, 'descr' => 'Power Fault'],
    ]);
    discover_sensor(
        $valid['sensor'],
        'state',
        $device,
        '.1.3.6.1.4.1.20138.253.50.1.0',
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

// 2. WWAN Link Status (.13) & SIM Card Presence (.16): .1.3.6.1.4.1.20138.20.50.5.2.1
$wwanCols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.5.2.1')->values() as $oidKey => $val) {
    if (preg_match('/20138\.20\.50\.5\.2\.1\.(\d+)\.(\d+)$/', (string) $oidKey, $m)) {
        $wwanCols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($wwanCols as $idx => $row) {
    if (isset($row[13]) && is_numeric($row[13])) {
        $linkState = 'avaraWwanLinkStatus';
        create_state_index($linkState, [
            ['value' => 1, 'generic' => 0, 'descr' => 'Up'],
            ['value' => 2, 'generic' => 2, 'descr' => 'Down'],
        ]);
        discover_sensor(
            $valid['sensor'],
            'state',
            $device,
            ".1.3.6.1.4.1.20138.20.50.5.2.1.13.{$idx}",
            "wwanLink.{$idx}",
            $linkState,
            "wwan{$idx} Link Status",
            1,
            1,
            null,
            null,
            null,
            null,
            (int) $row[13]
        );
    }

    if (isset($row[16]) && is_numeric($row[16])) {
        $simState = 'avaraWwanSimStatus';
        create_state_index($simState, [
            ['value' => 1, 'generic' => 2, 'descr' => 'SIM Missing'],
            ['value' => 2, 'generic' => 0, 'descr' => 'SIM Present'],
        ]);
        discover_sensor(
            $valid['sensor'],
            'state',
            $device,
            ".1.3.6.1.4.1.20138.20.50.5.2.1.16.{$idx}",
            "wwanSim.{$idx}",
            $simState,
            "wwan{$idx} SIM Card Status",
            1,
            1,
            null,
            null,
            null,
            null,
            (int) $row[16]
        );
    }
}

// 3. Per-WAN Link Status (.20) for active WAN interfaces: .1.3.6.1.4.1.20138.20.50.8.2.1
$wanCols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.8.2.1')->values() as $oidKey => $val) {
    if (preg_match('/20138\.20\.50\.8\.2\.1\.(\d+)\.(\d+)$/', (string) $oidKey, $m)) {
        $wanCols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($wanCols as $idx => $row) {
    $wanName = trim((string) ($row[4] ?? ''));
    $adminState = (int) ($row[2] ?? 2);
    if (($wanName === '' || strtolower($wanName) === 'none') && $adminState !== 1) {
        continue;
    }

    if (isset($row[20]) && is_numeric($row[20])) {
        $wanState = 'avaraWanLinkStatus';
        create_state_index($wanState, [
            ['value' => 1, 'generic' => 0, 'descr' => 'Up'],
            ['value' => 2, 'generic' => 2, 'descr' => 'Down'],
        ]);
        $descr = ($wanName !== '' && strtolower($wanName) !== 'none')
            ? "WAN{$idx} ({$wanName}) Link Status"
            : "WAN{$idx} Link Status";

        discover_sensor(
            $valid['sensor'],
            'state',
            $device,
            ".1.3.6.1.4.1.20138.20.50.8.2.1.20.{$idx}",
            "wanLink.{$idx}",
            $wanState,
            $descr,
            1,
            1,
            null,
            null,
            null,
            null,
            (int) $row[20]
        );
    }
}
