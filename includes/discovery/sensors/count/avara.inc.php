<?php

// 1. Active Alarms Count: .1.3.6.1.4.1.20138.6.1.0
$alarmCount = \SnmpQuery::numeric()->get('.1.3.6.1.4.1.20138.6.1.0')->value();
if (is_numeric($alarmCount)) {
    discover_sensor(null, 'count', $device, '.1.3.6.1.4.1.20138.6.1.0', 'curAlarmsNumber.0', 'avara', 'Active Alarms', 1, 1, null, null, 0, null, (int) $alarmCount, 'snmp', null, null, null, 'Alarms');
}

// 2. Active LTE Band (.27) and Serving LTE Cell ID (.28)
$wwanCols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.5.2.1')->values() as $oidKey => $val) {
    if (preg_match('/20138\.20\.50\.5\.2\.1\.(\d+)\.(\d+)$/', (string) $oidKey, $m)) {
        $wwanCols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($wwanCols as $idx => $row) {
    if (isset($row[27]) && is_numeric($row[27])) {
        discover_sensor(null, 'count', $device, ".1.3.6.1.4.1.20138.20.50.5.2.1.27.{$idx}", "wwanLteBand.{$idx}", 'avara', "wwan{$idx} Active LTE Band", 1, 1, null, null, null, null, (int) $row[27], 'snmp', null, null, null, 'Cellular');
    }
    if (isset($row[28]) && is_numeric($row[28])) {
        discover_sensor(null, 'count', $device, ".1.3.6.1.4.1.20138.20.50.5.2.1.28.{$idx}", "wwanLteCellId.{$idx}", 'avara', "wwan{$idx} Serving LTE Cell ID", 1, 1, null, null, null, null, (int) $row[28], 'snmp', null, null, null, 'Cellular');
    }
}
