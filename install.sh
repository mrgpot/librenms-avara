#!/usr/bin/env bash
set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="${LIBRENMS_DIR:-/opt/librenms}"

echo "Installing Avara OAP800 support from ${REPO_DIR} into ${APP_DIR}..."

# Symlink MIBs, OS definitions, discovery scripts, and polling classes
ln -sfn "${REPO_DIR}/mibs/avara" "${APP_DIR}/mibs/avara"
ln -sfn "${REPO_DIR}/includes/definitions/avara.yaml" "${APP_DIR}/resources/definitions/os_detection/avara.yaml"
ln -sfn "${REPO_DIR}/includes/definitions/discovery/avara.yaml" "${APP_DIR}/resources/definitions/os_discovery/avara.yaml"
ln -sfn "${REPO_DIR}/includes/discovery/ports/avara.inc.php" "${APP_DIR}/includes/discovery/ports/avara.inc.php"
ln -sfn "${REPO_DIR}/includes/discovery/sensors/state/avara.inc.php" "${APP_DIR}/includes/discovery/sensors/state/avara.inc.php"
ln -sfn "${REPO_DIR}/includes/discovery/sensors/count/avara.inc.php" "${APP_DIR}/includes/discovery/sensors/count/avara.inc.php"
ln -sfn "${REPO_DIR}/includes/discovery/sensors/runtime/avara.inc.php" "${APP_DIR}/includes/discovery/sensors/runtime/avara.inc.php"
ln -sfn "${REPO_DIR}/includes/polling/ports/os/avara.inc.php" "${APP_DIR}/includes/polling/ports/os/avara.inc.php"
ln -sfn "${REPO_DIR}/LibreNMS/OS/Avara.php" "${APP_DIR}/LibreNMS/OS/Avara.php"

# Copy avara.png directly so Nginx serves it cleanly without symlink owner issues
if [ -f "${REPO_DIR}/html/images/os/avara.png" ]; then
    cp -f "${REPO_DIR}/html/images/os/avara.png" "${APP_DIR}/html/images/os/avara.png"
    chown librenms:librenms "${APP_DIR}/html/images/os/avara.png" 2>/dev/null || true
fi

# Same for the logo version
if [ -f "${REPO_DIR}/html/images/logos/avara.png" ]; then
    cp -f "${REPO_DIR}/html/images/logos/avara.png" "${APP_DIR}/html/images/logos/avara.png"
    chown librenms:librenms "${APP_DIR}/html/images/logos/avara.png" 2>/dev/null || true
fi

# Inject port discovery hook into includes/discovery/ports.inc.php if not already present
php -r '
    $f = $argv[1] . "/includes/discovery/ports.inc.php";
    $s = file_get_contents($f);
    $hook = "\nif (\$device[\"os\"] == \"avara\") {\n    require base_path(\"includes/discovery/ports/avara.inc.php\");\n}\n";
    if (strpos($s, "avara.inc.php") === false) {
        $s = str_replace("//Get Bison ports", $hook . "\n//Get Bison ports", $s);
        file_put_contents($f, $s);
    }
' "${APP_DIR}"

# Refresh Composer autoloader and Laravel/LibreNMS caches
# composer dump-autoload --working-dir="${APP_DIR}" --no-interaction --quiet
# su -s /bin/bash librenms -c "php ${APP_DIR}/artisan optimize:clear --quiet" 2>/dev/null || true
rm -f "${APP_DIR}/bootstrap/cache/os_defs.json" "${APP_DIR}/cache/os_defs.cache"

echo "Avara OAP800 installation complete."
