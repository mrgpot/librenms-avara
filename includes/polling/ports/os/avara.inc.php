<?php

$port_stats = is_array($port_stats ?? null) ? $port_stats : [];

// 1. Ethernet ports: 1.3.6.1.4.1.20138.253.100.2.1 (ifIndex 1001..1010)
$eth_cols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.253.100.2.1')->values() as $oid_key => $val) {
    if (preg_match('/20138\.253\.100\.2\.1\.(\d+)\.(\d+)$/', (string) $oid_key, $m)) {
        $eth_cols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($eth_cols as $idx => $row) {
    $ifIndex = 1000 + $idx;
    $name = (string) ($row[2] ?? "eth{$idx}");
    $admin = ((int) ($row[3] ?? 1) === 1) ? 'up' : 'down';
    $oper = ((int) ($row[4] ?? 2) === 1) ? 'up' : 'down';
    $speed_mbps = (int) ($row[8] ?? 0);
    $mac = isset($row[12]) ? strtolower(preg_replace('/[^0-9a-fA-F]/', '', (string) $row[12])) : '';

    $port_stats[$ifIndex] = [
        'ifName' => $name,
        'ifDescr' => $name,
        'ifType' => 'ethernetCsmacd',
        'ifAdminStatus' => $admin,
        'ifOperStatus' => $oper,
        'ifSpeed' => $speed_mbps * 1000000,
        'ifHighSpeed' => $speed_mbps,
        'ifPhysAddress' => $mac,
        'ifOutUcastPkts' => (int) ($row[16] ?? 0),
        'ifInUcastPkts' => (int) ($row[17] ?? 0),
        'ifInErrors' => (int) ($row[18] ?? 0),
        'ifOutErrors' => 0,
    ];
}

// 2. WAN ports: 1.3.6.1.4.1.20138.20.50.8.2.1 (ifIndex 2001..2003)
$wan_cols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.8.2.1')->values() as $oid_key => $val) {
    if (preg_match('/20138\.20\.50\.8\.2\.1\.(\d+)\.(\d+)$/', (string) $oid_key, $m)) {
        $wan_cols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($wan_cols as $idx => $row) {
    $ifIndex = 2000 + $idx;
    $name = (string) ($row[3] ?? "wan{$idx}");
    $enabled = ((int) ($row[4] ?? 2) === 1);
    $port_stats[$ifIndex] = [
        'ifName' => $name,
        'ifDescr' => $name,
        'ifType' => 'propPointToPointSerial',
        'ifAdminStatus' => $enabled ? 'up' : 'down',
        'ifOperStatus' => $enabled ? 'up' : 'down',
        'ifOutUcastPkts' => (int) ($row[31] ?? 0),
        'ifInUcastPkts' => (int) ($row[32] ?? 0),
        'ifInErrors' => (int) ($row[33] ?? 0),
        'ifOutErrors' => 0,
    ];
}

// 3. WWAN / LTE port: 1.3.6.1.4.1.20138.20.50.5.2.1 (ifIndex 3001)
$wwan_cols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.5.2.1')->values() as $oid_key => $val) {
    if (preg_match('/20138\.20\.50\.5\.2\.1\.(\d+)\.(\d+)$/', (string) $oid_key, $m)) {
        $wwan_cols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($wwan_cols as $idx => $row) {
    $ifIndex = 3000 + $idx;
    $name = (string) ($row[3] ?? "wwan{$idx}");
    $oper = ((int) ($row[6] ?? 2) === 1) ? 'up' : 'down';
    $port_stats[$ifIndex] = [
        'ifName' => $name,
        'ifDescr' => $name,
        'ifType' => 'wwanPP2',
        'ifAdminStatus' => 'up',
        'ifOperStatus' => $oper,
        'ifInOctets' => (int) ($row[36] ?? 0),
        'ifInUcastPkts' => (int) ($row[37] ?? 0),
        'ifOutOctets' => (int) ($row[38] ?? 0),
        'ifOutUcastPkts' => (int) ($row[39] ?? 0),
        'ifInErrors' => 0,
        'ifOutErrors' => 0,
    ];
}
