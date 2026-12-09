<?php

// 1. Power Supply Status: .1.3.6.1.4.1.20138.253.50.1.0
$powerVal = \SnmpQuery::numeric()->get('.1.3.6.1.4.1.20138.253.50.1.0')->value();
if (is_numeric($powerVal)) {
    create_state_index('avaraPowerStatus', [
        ['value' => 1, 'generic' => 0, 'descr' => 'Power Normal'],
        ['value' => 2, 'generic' => 2, 'descr' => 'Power Fault'],
    ]);
    discover_sensor(null, 'state', $device, '.1.3.6.1.4.1.20138.253.50.1.0', 'powerStatus.0', 'avaraPowerStatus', 'Power Supply Status', 1, 1, null, null, null, null, (int) $powerVal, 'snmp', null, null, null, 'System');
}

// 2. WWAN Link Status (.13) & SIM Card Presence (.16)
$wwanCols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.5.2.1')->values() as $oidKey => $val) {
    if (preg_match('/20138\.20\.50\.5\.2\.1\.(\d+)\.(\d+)$/', (string) $oidKey, $m)) {
        $wwanCols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($wwanCols as $idx => $row) {
    if (isset($row[13]) && is_numeric($row[13])) {
        create_state_index('avaraWwanLinkStatus', [
            ['value' => 1, 'generic' => 0, 'descr' => 'Up'],
            ['value' => 2, 'generic' => 2, 'descr' => 'Down'],
        ]);
        discover_sensor(null, 'state', $device, ".1.3.6.1.4.1.20138.20.50.5.2.1.13.{$idx}", "wwanLink.{$idx}", 'avaraWwanLinkStatus', "wwan{$idx} Link Status", 1, 1, null, null, null, null, (int) $row[13], 'snmp', null, null, null, 'Cellular');
    }
    if (isset($row[16]) && is_numeric($row[16])) {
        create_state_index('avaraWwanSimStatus', [
            ['value' => 1, 'generic' => 2, 'descr' => 'SIM Missing'],
            ['value' => 2, 'generic' => 0, 'descr' => 'SIM Present'],
        ]);
        discover_sensor(null, 'state', $device, ".1.3.6.1.4.1.20138.20.50.5.2.1.16.{$idx}", "wwanSim.{$idx}", 'avaraWwanSimStatus', "wwan{$idx} SIM Card Status", 1, 1, null, null, null, null, (int) $row[16], 'snmp', null, null, null, 'Cellular');
    }
}

// 3. Per-WAN Link Status (.20)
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
        create_state_index('avaraWanLinkStatus', [
            ['value' => 1, 'generic' => 0, 'descr' => 'Up'],
            ['value' => 2, 'generic' => 2, 'descr' => 'Down'],
        ]);
        $descr = ($wanName !== '' && strtolower($wanName) !== 'none') ? "WAN{$idx} ({$wanName}) Link Status" : "WAN{$idx} Link Status";
        discover_sensor(null, 'state', $device, ".1.3.6.1.4.1.20138.20.50.8.2.1.20.{$idx}", "wanLink.{$idx}", 'avaraWanLinkStatus', $descr, 1, 1, null, null, null, null, (int) $row[20], 'snmp', null, null, null, 'WAN');
    }
}

// 4. Highest Active Alarm Severity: .1.3.6.1.4.1.20138.5.1.0
$highestAlarm = \SnmpQuery::numeric()->get('.1.3.6.1.4.1.20138.5.1.0')->value();
if (is_numeric($highestAlarm)) {
    create_state_index('avaraHighestAlarmSeverity', [
        ['value' => 0, 'generic' => 0, 'descr' => 'Clear'],
        ['value' => 1, 'generic' => 0, 'descr' => 'Cleared / Info'],
        ['value' => 2, 'generic' => 1, 'descr' => 'Warning'],
        ['value' => 3, 'generic' => 1, 'descr' => 'Minor'],
        ['value' => 4, 'generic' => 2, 'descr' => 'Major'],
        ['value' => 5, 'generic' => 2, 'descr' => 'Critical'],
    ]);
    discover_sensor(null, 'state', $device, '.1.3.6.1.4.1.20138.5.1.0', 'alarmHighestActive.0', 'avaraHighestAlarmSeverity', 'Highest Active Alarm Severity', 1, 1, null, null, null, null, (int) $highestAlarm, 'snmp', null, null, null, 'Alarms');
}
