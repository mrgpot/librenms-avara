#!/usr/bin/with-contenv bash
set -e

REPO="/opt/librenms/custom-avara"
APP="/opt/librenms"

# Symlink Avara MIBs, OS definitions, discovery scripts, and port polling scripts
ln -sfn "${REPO}/mibs/avara" "${APP}/mibs/avara"
ln -sfn "${REPO}/includes/definitions/avara.yaml" "${APP}/resources/definitions/os_detection/avara.yaml"
ln -sfn "${REPO}/includes/definitions/discovery/avara.yaml" "${APP}/resources/definitions/os_discovery/avara.yaml"
ln -sfn "${REPO}/includes/discovery/ports/avara.inc.php" "${APP}/includes/discovery/ports/avara.inc.php"
ln -sfn "${REPO}/includes/discovery/sensors/state/avara.inc.php" "${APP}/includes/discovery/sensors/state/avara.inc.php"
ln -sfn "${REPO}/includes/polling/ports/os/avara.inc.php" "${APP}/includes/polling/ports/os/avara.inc.php"

# Inject the 3-line port discovery hook into includes/discovery/ports.inc.php if not already present
php -r '
    $f = "/opt/librenms/includes/discovery/ports.inc.php";
    $s = file_get_contents($f);
    $hook = "\nif (\$device[\"os\"] == \"avara\") {\n    require base_path(\"includes/discovery/ports/avara.inc.php\");\n}\n";
    if (strpos($s, "avara.inc.php") === false) {
        $s = str_replace("//Get Bison ports", $hook . "\n//Get Bison ports", $s);
        file_put_contents($f, $s);
    }
'

# Rebuild OS cache on container startup
rm -f "${APP}/cache/os_defs.cache"
