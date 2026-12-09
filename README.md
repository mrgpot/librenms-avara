# LibreNMS Support for Avara OAP800-LTE

Native LibreNMS 26.11+ OS detection, cellular LTE telemetry, WAN interface mapping, synthetic port polling, and internal alarm tracking for Avara Technologies OAP800 routers.

## Collected Telemetry
- **System & Inventory:** Hardware model (`unitType.0`), serial number (`serialNumber.0`), firmware build (`swBuild.0`), hardware revision (`hwVersion.0`), and asset tag (`assetNumber.0`).
- **Ports (`eth1`–`eth10`, `wan1`–`wan6`, `wwan1`):**
  - `eth1`–`eth8` (10/100 Copper) & `eth9`–`eth10` (100/1000 SFP): Admin/link state, negotiated speed, duplex, Tx/Rx frames, and Rx errors.
  - `wan1`–`wan6` (active configured WAN profiles such as VDSL, Starlink, Cellular): Profile name, VLAN/APN selector, active IPv4, gateway, primary DNS, keepalive target/status, MTU, MAC, admin/link states, and Tx/Rx packets.
  - `wwan1`: Radio technology, operator, LTE Band, Cell ID, IMEI, ICCID, link status, Tx/Rx bytes (`Bits/sec`), and Tx/Rx packets (`Packets/sec`).
- **Health Sensors (Grouped by Subsystem):**
  - `dBm` (`Cellular`): WWAN LTE RSRP and RSSI.
  - `SNR` (`Cellular`): WWAN LTE SINR (`/100`) and RSRQ (`/10`).
  - `Runtime` (`Cellular`, `WAN`): WWAN session uptime and per-WAN session uptime (in minutes).
  - `Count` (`Alarms`, `Cellular`): Active alarm count, active LTE band, and serving LTE Cell ID.
  - `State` (`System`, `Cellular`, `WAN`, `Alarms`): Power supply status, WWAN link status, SIM card presence, per-WAN link status, and highest active alarm severity.
- **Eventlog (`LibreNMS/OS/Avara.php`):** Logs raised and cleared internal OAP800 alarms (`.1.3.6.1.4.1.20138.6.2.1`), LTE serving cell handovers, and WAN keepalive reachability transitions.

## Production Deployment

### Option A: Docker Compose Production Server
1. Extract or clone this repository onto the production host (e.g., `/opt/librenms-avara`).
2. Add a `compose.override.yml` alongside your LibreNMS `compose.yml`:
   ```yaml
   services:
     librenms:
       volumes:
         - /opt/librenms-avara:/opt/librenms/custom-avara:ro
         - /opt/librenms-avara/docker/99-avara-install.sh:/etc/cont-init.d/99-avara-install.sh:ro

     dispatcher:
       volumes:
         - /opt/librenms-avara:/opt/librenms/custom-avara:ro
         - /opt/librenms-avara/docker/99-avara-install.sh:/etc/cont-init.d/99-avara-install.sh:ro
   ```
3. Recreate the containers (`docker compose up -d`). The startup hook runs automatically on every container boot and image upgrade.

### Option B: Bare-Metal / Linux VM Production Server (`/opt/librenms`)
1. Extract or clone this repository onto the server (e.g., `/opt/librenms-avara`).
2. Run the installer as `root` or `librenms`:
   ```bash
   sudo bash /opt/librenms-avara/install.sh
   ```
   *(If `./daily.sh` resets `includes/discovery/ports.inc.php` during an upstream update, re-run `sudo bash /opt/librenms-avara/install.sh`.)*

### Discovering Live OAP800 Devices
- Add new OAP800 routers via the LibreNMS UI or CLI (`lnms device:add <ip>`).
- For any existing OAP800 currently detected as `Generic Device`, run rediscovery:
  ```bash
  lnms device:discover <device-hostname>
  ```
