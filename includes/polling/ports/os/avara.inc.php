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
    $name = "eth{$idx}";
    $admin = ((int) ($row[2] ?? 1) === 1) ? 'up' : 'down';
    $oper = ((int) ($row[12] ?? 2) === 1) ? 'up' : 'down';

    $speedCode = (int) ($row[14] ?? 0);
    $speed_mbps = match ($speedCode) {
        3 => 1000,
        1 => 100,
        2 => ($oper === 'up' ? 10 : 0),
        default => 0,
    };

    $duplex = match ((int) ($row[15] ?? 0)) {
        1 => 'fullDuplex',
        2 => 'halfDuplex',
        default => 'unknown',
    };

    $media = ($idx >= 9) ? '100/1000 SFP' : '10/100 Copper';

    $port_stats[$ifIndex] = [
        'ifName' => $name,
        'ifDescr' => $name,
        'ifAlias' => $media,
        'ifType' => 'ethernetCsmacd',
        'ifAdminStatus' => $admin,
        'ifOperStatus' => $oper,
        'ifSpeed' => $speed_mbps * 1000000,
        'ifHighSpeed' => $speed_mbps,
        'ifDuplex' => $duplex,
        'ifOutUcastPkts' => (int) ($row[16] ?? 0),
        'ifInUcastPkts' => (int) ($row[17] ?? 0),
        'ifInErrors' => (int) ($row[18] ?? 0),
        'ifOutErrors' => 0,
    ];

    // Sync WAN IPv4 address & subnet mask (columns 23 & 24) into native ipv4_addresses table
    $portId = \App\Models\Port::where('device_id', $device['device_id'])
        ->where('ifIndex', $ifIndex)
        ->value('port_id');

    if ($portId) {
        if ($ip !== '' && $ip !== '0.0.0.0' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $mask = trim((string) ($row[24] ?? ''));
            $prefix = 32;
            if ($mask !== '' && $mask !== '0.0.0.0' && filter_var($mask, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $prefix = substr_count(decbin(ip2long($mask)), '1');
            }
            $ipObj = \LibreNMS\Util\IPv4::parse("{$ip}/{$prefix}");

            \App\Models\Ipv4Address::where('port_id', $portId)
                ->where('ipv4_address', '!=', $ip)
                ->delete();

            \App\Models\Ipv4Address::updateOrCreate(
                [
                    'port_id'      => $portId,
                    'ipv4_address' => $ip,
                ],
                [
                    'ipv4_prefixlen' => $prefix,
                    'ipv4_network'   => $ipObj->getNetworkAddress() . '/' . $prefix,
                    'context_name'   => '',
                ]
            );
        } else {
            \App\Models\Ipv4Address::where('port_id', $portId)->delete();
        }
    }
}

// 2. WAN interfaces: 1.3.6.1.4.1.20138.20.50.8.2.1 (ifIndex 2001..2006)
$wan_cols = [];
foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.8.2.1')->values() as $oid_key => $val) {
    if (preg_match('/20138\.20\.50\.8\.2\.1\.(\d+)\.(\d+)$/', (string) $oid_key, $m)) {
        $wan_cols[(int) $m[2]][(int) $m[1]] = $val;
    }
}

foreach ($wan_cols as $idx => $row) {
    $wanName = trim((string) ($row[4] ?? ''));
    $adminState = (int) ($row[2] ?? 2);

    if (($wanName === '' || strtolower($wanName) === 'none') && $adminState !== 1) {
        continue;
    }

    $ifIndex = 2000 + $idx;
    $label = ($wanName !== '' && strtolower($wanName) !== 'none') ? "wan{$idx} ({$wanName})" : "wan{$idx}";
    $admin = ($adminState === 1) ? 'up' : 'down';
    $oper = ((int) ($row[20] ?? 2) === 1) ? 'up' : 'down';
    $mtu = (int) ($row[13] ?? 1500);
    $mac = isset($row[28]) ? strtolower(preg_replace('/[^0-9a-fA-F]/', '', (string) $row[28])) : '';

    $aliasParts = [];
    $selector = trim((string) ($row[5] ?? ''));
    if ($selector !== '' && strtolower($selector) !== 'none') {
        $aliasParts[] = $selector;
    }
    $ip = trim((string) ($row[23] ?? ''));
    $gw = trim((string) ($row[25] ?? ''));
    if ($gw !== '' && $gw !== '0.0.0.0') {
        $aliasParts[] = "GW: {$gw}";
    }
    $dns = trim((string) ($row[26] ?? ''));
    if ($dns !== '' && $dns !== '0.0.0.0') {
        $aliasParts[] = "DNS: {$dns}";
    }

    $port_stats[$ifIndex] = [
        'ifName' => $label,
        'ifDescr' => $label,
        'ifAlias' => implode(' | ', $aliasParts),
        'ifType' => 'propPointToPointSerial',
        'ifAdminStatus' => $admin,
        'ifOperStatus' => $oper,
        'ifMtu' => $mtu,
        'ifPhysAddress' => $mac,
        'ifOutUcastPkts' => (int) ($row[31] ?? 0),
        'ifInUcastPkts' => (int) ($row[32] ?? 0),
        'ifInErrors' => (int) ($row[33] ?? 0),
        'ifOutErrors' => 0,
    ];

    // Sync WAN IPv4 address & subnet mask (columns 23 & 24) into native ipv4_addresses table
    $portId = \App\Models\Port::where('device_id', $device['device_id'])
        ->where('ifIndex', $ifIndex)
        ->value('port_id');

    if ($portId) {
        if ($ip !== '' && $ip !== '0.0.0.0' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $mask = trim((string) ($row[24] ?? ''));
            $prefix = 32;
            if ($mask !== '' && $mask !== '0.0.0.0' && filter_var($mask, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $prefix = substr_count(decbin(ip2long($mask)), '1');
            }
            $ipObj = \LibreNMS\Util\IPv4::parse("{$ip}/{$prefix}");

            \App\Models\Ipv4Address::where('port_id', $portId)
                ->where('ipv4_address', '!=', $ip)
                ->delete();

            \App\Models\Ipv4Address::updateOrCreate(
                [
                    'port_id'      => $portId,
                    'ipv4_address' => $ip,
                ],
                [
                    'ipv4_prefixlen' => $prefix,
                    'ipv4_network'   => $ipObj->getNetworkAddress() . '/' . $prefix,
                    'context_name'   => '',
                ]
            );
        } else {
            \App\Models\Ipv4Address::where('port_id', $portId)->delete();
        }
    }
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
    $name = "wwan{$idx}";
    $oper = ((int) ($row[13] ?? 2) === 1) ? 'up' : 'down';

    $aliasParts = [];
    if (!empty($row[21])) {
        $aliasParts[] = trim((string) $row[21]);
    }
    if (!empty($row[45])) {
        $carrierRaw = trim((string) $row[45]);
        $aliasParts[] = $carrierRaw;

        // Normalize carrier string (e.g. "15(Vodafone)" -> "Vodafone") and save as device attribute
        $carrier = $carrierRaw;
        if (preg_match('/\(([^)]+)\)/', $carrierRaw, $cm)) {
            $carrier = trim($cm[1]);
        }
        $carrierLower = strtolower($carrier);
        if (str_contains($carrierLower, 'vodafone') || str_starts_with($carrierRaw, '15')) {
            $carrier = 'Vodafone';
        } elseif ($carrierLower === 'ee' || str_contains($carrierLower, 'everything') || preg_match('/^(30|33|34)\b/', $carrierRaw)) {
            $carrier = 'EE';
        } elseif (str_contains($carrierLower, 'o2') || str_contains($carrierLower, 'telefonica') || preg_match('/^(10|11)\b/', $carrierRaw)) {
            $carrier = 'O2';
        } elseif ($carrierLower === '3' || str_contains($carrierLower, 'three') || str_contains($carrierLower, 'h3g') || str_starts_with($carrierRaw, '20')) {
            $carrier = 'Three';
        }

        $devModel = \App\Models\Device::find($device['device_id']);
        if ($devModel) {
            if ($carrier !== '') {
                $devModel->setAttrib('avara_carrier', $carrier);
            }
            if (!empty($row[21])) {
                $devModel->setAttrib('avara_radio_technology', trim((string) $row[21]));
            }
            if (!empty($row[28])) {
                $devModel->setAttrib('avara_lte_cell_id', trim((string) $row[28]));
            }
        }
    }
    if (isset($row[27]) && (int) $row[27] > 0) {
        $aliasParts[] = 'Band ' . (int) $row[27];
    }
    if (!empty($row[28])) {
        $aliasParts[] = 'Cell ' . trim((string) $row[28]);
    }
    if (!empty($row[15])) {
        $aliasParts[] = 'IMEI: ' . trim((string) $row[15]);
    }
    if (!empty($row[18])) {
        $aliasParts[] = 'ICCID: ' . trim((string) $row[18]);
    }

    $port_stats[$ifIndex] = [
        'ifName' => $name,
        'ifDescr' => $name,
        'ifAlias' => implode(' | ', $aliasParts),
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

    // Sync WAN IPv4 address & subnet mask (columns 23 & 24) into native ipv4_addresses table
    $portId = \App\Models\Port::where('device_id', $device['device_id'])
        ->where('ifIndex', $ifIndex)
        ->value('port_id');

    if ($portId) {
        if ($ip !== '' && $ip !== '0.0.0.0' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $mask = trim((string) ($row[24] ?? ''));
            $prefix = 32;
            if ($mask !== '' && $mask !== '0.0.0.0' && filter_var($mask, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $prefix = substr_count(decbin(ip2long($mask)), '1');
            }
            $ipObj = \LibreNMS\Util\IPv4::parse("{$ip}/{$prefix}");

            \App\Models\Ipv4Address::where('port_id', $portId)
                ->where('ipv4_address', '!=', $ip)
                ->delete();

            \App\Models\Ipv4Address::updateOrCreate(
                [
                    'port_id'      => $portId,
                    'ipv4_address' => $ip,
                ],
                [
                    'ipv4_prefixlen' => $prefix,
                    'ipv4_network'   => $ipObj->getNetworkAddress() . '/' . $prefix,
                    'context_name'   => '',
                ]
            );
        } else {
            \App\Models\Ipv4Address::where('port_id', $portId)->delete();
        }
    }
}
