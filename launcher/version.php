<?php
// =============================================================================
// SSeMU Launcher - current version of the client
// -----------------------------------------------------------------------------
// To publish an update:
//   1. Create a folder named with the new version (for example 1.00.01) next to
//      this file and put inside ONLY the files that changed, with their folders
//      (for example 1.00.01/Data/Local/Text.bmd).
//   2. Run MakeUpdate.exe to create its update.txt (or let this file create it).
//   3. Change $version below. Until you change it, players do not get it.
// The launcher installs every version in order, one by one, up to this one.
// A file can be fixed inside a version that is already published (without a new
// number): replace it and make update.txt again. The launcher sees that update.txt
// changed and downloads the file again if the CRC of the player's copy differs.
// Launcher.exe can go in a version too: the launcher updates itself and restarts.
// Put in that same version the Main.dat made with that Launcher.exe (Main.dat keeps
// its CRC). Launchers older than this feature ignore it.
// =============================================================================

$version = '1.00.00';

// Files that are only given to players who do not have them (their own settings).
$onlyIfMissing = ['Config.ini'];

// Android app: when the Android Main changes, put here the versionCode of the new
// APK and upload the small APK (the "lite" one) to launcher/android/. Apps with a
// lower versionCode ask the player to install it. 0 = not asked. The data files
// are updated the same way as on PC (the app skips .exe, .dll and Launcher*).
$androidVersionCode = 1;
$androidApk = 'MuniversO-1.02.00-lite.apk';

// -----------------------------------------------------------------------------

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('X-Content-Type-Options: nosniff');

function ssemu_parse_version($text)
{
    if (!preg_match('/^(\d{1,3})\.(\d{2})\.(\d{2})$/', $text, $m)) {
        return null;
    }

    return [(int)$m[1], (int)$m[2], (int)$m[3]];
}

function ssemu_make_update_txt($folder, $name, $onlyIfMissing)
{
    $lines = ["; SSeMU Launcher - files of version $name",
              "; path <TAB> CRC32 <TAB> size.  ?path = only if the player does not have it.  -path = delete that file."];

    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }

        $relative = str_replace('/', '\\', substr($file->getPathname(), strlen($folder) + 1));
        $base = $file->getFilename();

        if (strcasecmp($relative, 'update.txt') === 0 || $base[0] === '.' || preg_match('/\.php\d?$/i', $base)) {
            continue;
        }

        $files[] = [$relative, $file->getPathname(), $file->getSize()];
    }

    usort($files, function ($a, $b) { return strcasecmp($a[0], $b[0]); });

    foreach ($files as $f) {
        $missing = false;

        foreach ($onlyIfMissing as $name2) {
            if (strcasecmp($f[0], $name2) === 0) {
                $missing = true;
            }
        }

        $lines[] = ($missing ? '?' : '') . $f[0] . "\t" . strtoupper(hash_file('crc32b', $f[1])) . "\t" . $f[2];
    }

    $temp = $folder . '/update.txt.' . getmypid() . '.tmp';

    if (@file_put_contents($temp, implode("\r\n", $lines) . "\r\n") !== false) {
        @rename($temp, $folder . '/update.txt');
    }
}

$current = ssemu_parse_version($version);

if ($current === null) {
    http_response_code(500);
    exit("SSEMU-LAUNCHER 1\nERROR\t\$version must look like 1.00.00\n");
}

$published = [];

foreach (scandir(__DIR__) as $entry) {
    $parsed = ssemu_parse_version($entry);

    if ($parsed === null || !is_dir(__DIR__ . '/' . $entry) || $parsed > $current) {
        continue;
    }

    if (!is_file(__DIR__ . '/' . $entry . '/update.txt')) {
        ssemu_make_update_txt(__DIR__ . '/' . $entry, $entry, $onlyIfMissing);
    }

    $published[$entry] = $parsed;
}

uasort($published, function ($a, $b) { return $a <=> $b; });

echo "SSEMU-LAUNCHER 1\n";
echo "VERSION\t$version\n";

// Android only (the PC launcher ignores this line).
if ($androidVersionCode > 0 && $androidApk !== '') {
    echo "ANDROID\t$androidVersionCode\t$androidApk\n";
}

foreach ($published as $name => $parsed) {
    // Third column: fingerprint of update.txt. If it changes, the launcher reads that version again.
    $stamp = strtoupper((string)@hash_file('crc32b', __DIR__ . '/' . $name . '/update.txt'));
    echo "V\t$name\t$stamp\n";
}
