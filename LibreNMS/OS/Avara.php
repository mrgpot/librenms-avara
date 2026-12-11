<?php

namespace LibreNMS\OS;

use App\Models\Eventlog;
use LibreNMS\Enum\Severity;
use LibreNMS\Interfaces\Data\DataStorageInterface;
use LibreNMS\Interfaces\Polling\OSPolling;
use LibreNMS\OS;

class Avara extends OS implements OSPolling
{
    public function pollOS(DataStorageInterface $datastore): void
    {
        $deviceModel = $this->getDevice();

        // Keep custom Avara OS icon intact across scheduled discovery runs
        if ($deviceModel->icon !== 'avara.png') {
            $deviceModel->icon = 'avara.png';
            $deviceModel->save();
        }

        // 1. Track active alarms table: .1.3.6.1.4.1.20138.6.2.1
        $alarmCols = [];
        foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.6.2.1')->values() as $oidKey => $val) {
            if (preg_match('/20138\.6\.2\.1\.(\d+)\.(\d+)$/', (string) $oidKey, $m)) {
                $col = (int) $m[1];
                $idx = (int) $m[2];
                $alarmCols[$idx][$col] = $val;
            }
        }

        $currentAlarms = [];
        foreach ($alarmCols as $row) {
            $id = (string) ($row[5] ?? '');
            if ($id === '') {
                continue;
            }
            $currentAlarms[$id] = [
                'sev' => (int) ($row[6] ?? 3),
                'str' => trim((string) ($row[8] ?? 'Unknown Avara Alarm')),
            ];
        }

        $prevJson = $deviceModel->getAttrib('avara_active_alarms');
        $prevAlarms = is_string($prevJson) && $prevJson !== '' ? (json_decode($prevJson, true) ?: []) : [];

        foreach ($currentAlarms as $id => $info) {
            if (!isset($prevAlarms[$id])) {
                $sev = ($info['sev'] >= 4) ? Severity::Error : Severity::Warning;
                Eventlog::log("Avara Alarm Raised [ID {$id}, Sev {$info['sev']}]: {$info['str']}", $deviceModel, 'system', $sev);
            }
        }

        foreach ($prevAlarms as $id => $info) {
            if (!isset($currentAlarms[$id])) {
                Eventlog::log("Avara Alarm Cleared [ID {$id}]: {$info['str']}", $deviceModel, 'system', Severity::Ok);
            }
        }

        $deviceModel->setAttrib('avara_active_alarms', json_encode($currentAlarms));

        // 2. Track LTE Serving Cell ID handovers: .1.3.6.1.4.1.20138.20.50.5.2.1.28.1
        $cellId = trim((string) \SnmpQuery::numeric()->get('.1.3.6.1.4.1.20138.20.50.5.2.1.28.1')->value());
        if ($cellId !== '' && is_numeric($cellId)) {
            $prevCell = (string) $deviceModel->getAttrib('avara_lte_cell_id');
            if ($prevCell !== '' && $prevCell !== $cellId) {
                $band = trim((string) \SnmpQuery::numeric()->get('.1.3.6.1.4.1.20138.20.50.5.2.1.27.1')->value());
                Eventlog::log("Avara LTE Cell Handover: Cell {$prevCell} -> {$cellId} (Band {$band})", $deviceModel, 'interface', Severity::Info);
            }
            $deviceModel->setAttrib('avara_lte_cell_id', $cellId);
        }

        // 3. Track WAN Keepalive reachability changes: .1.3.6.1.4.1.20138.20.50.8.2.1.29.*
        $wanCols = [];
        foreach (\SnmpQuery::numeric()->walk('.1.3.6.1.4.1.20138.20.50.8.2.1')->values() as $oidKey => $val) {
            if (preg_match('/20138\.20\.50\.8\.2\.1\.(\d+)\.(\d+)$/', (string) $oidKey, $m)) {
                $col = (int) $m[1];
                $idx = (int) $m[2];
                $wanCols[$idx][$col] = $val;
            }
        }

        $prevKaJson = $deviceModel->getAttrib('avara_wan_keepalive');
        $prevKa = is_string($prevKaJson) && $prevKaJson !== '' ? (json_decode($prevKaJson, true) ?: []) : [];
        $currentKa = [];

        foreach ($wanCols as $idx => $row) {
            $wanName = trim((string) ($row[4] ?? ''));
            $adminState = (int) ($row[2] ?? 2);
            if (($wanName === '' || strtolower($wanName) === 'none') && $adminState !== 1) {
                continue;
            }
            $kaRaw = trim((string) ($row[29] ?? ''));
            $kaState = preg_replace('/\(\d+\s*secs\)$/i', '', $kaRaw);
            $currentKa[(string) $idx] = $kaState;

            if (isset($prevKa[(string) $idx]) && $prevKa[(string) $idx] !== $kaState) {
                $isOk = stripos($kaState, 'reachable') !== false && stripos($kaState, 'unreachable') === false;
                $sev = $isOk ? Severity::Ok : Severity::Error;
                Eventlog::log("Avara WAN{$idx} ({$wanName}) Keepalive Changed: {$prevKa[(string) $idx]} -> {$kaState}", $deviceModel, 'interface', $sev);
            }
        }

        // 4. Track current carrier and radio technology
        $carrierRaw = trim((string) \SnmpQuery::numeric()->get('.1.3.6.1.4.1.20138.20.50.5.2.1.45.1')->value());
        $technology = trim((string) \SnmpQuery::numeric()->get('.1.3.6.1.4.1.20138.20.50.5.2.1.21.1')->value());

        $carrier = $carrierRaw;

        if (stripos($carrierRaw, 'Vodafone') !== false) {
            $carrier = 'Vodafone';
        } elseif (
            stripos($carrierRaw, 'Everyth') !== false ||
            stripos($carrierRaw, 'T-Mobile') !== false ||
            stripos($carrierRaw, 'EE') !== false
        ) {
            $carrier = 'EE';
        } elseif (stripos($carrierRaw, 'O2') !== false) {
            $carrier = 'O2';
        } elseif (
            stripos($carrierRaw, 'Hutchison') !== false ||
            stripos($carrierRaw, 'Three') !== false
        ) {
            $carrier = 'Three';
        }

        $deviceModel->setAttrib('avara_carrier', $carrier);
        $deviceModel->setAttrib('avara_radio_technology', $technology);
        $deviceModel->setAttrib('avara_wan_keepalive', json_encode($currentKa));
    }
}
