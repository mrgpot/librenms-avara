<?php

// 1. WWAN Session Uptime (.14) in minutes (divisor 60)
$wwanCols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.5.2.1')->values() as $oidKey => $val) {
    if (preg_match('/20138\.20\.50\.5\.2\.1\.(\d+)\.(\d+)$/', (string) $oidKey, $m)) {
        $wwanCols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($wwanCols as $idx => $row) {
    if (isset($row[14]) && is_numeric($row[14])) {
        discover_sensor(null, 'runtime', $device, ".1.3.6.1.4.1.20138.20.50.5.2.1.14.{$idx}", "wwanUptime.{$idx}", 'avara', "wwan{$idx} Session Uptime", 60, 1, null, null, null, null, ((int) $row[14]) / 60, 'snmp', null, null, null, 'Cellular');
    }
}

// 2. Per-WAN Session Uptime (.21) in minutes (divisor 60)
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
    if (isset($row[21]) && is_numeric($row[21])) {
        $descr = ($wanName !== '' && strtolower($wanName) !== 'none') ? "WAN{$idx} ({$wanName}) Uptime" : "WAN{$idx} Uptime";
        discover_sensor(null, 'runtime', $device, ".1.3.6.1.4.1.20138.20.50.8.2.1.21.{$idx}", "wanUptime.{$idx}", 'avara', $descr, 60, 1, null, null, null, null, ((int) $row[21]) / 60, 'snmp', null, null, null, 'WAN');
    }
}
