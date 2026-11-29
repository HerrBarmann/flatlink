<?php
declare(strict_types=1);
// SPDX-License-Identifier: AGPL-3.0-or-later
// flatlink · Zusatzbedingung zur Namensnennung nach §7(b) AGPL: siehe LICENSE
/**
 * Die Content-Security-Policy – mit und ohne 'csp_strict_styles'.
 *
 * Ohne die Option bleibt bei Stilen 'unsafe-inline' stehen (eigene Seiten
 * einer Instanz dürfen noch style-Attribute tragen). Mit ihr gilt
 * style-src 'self', und ein <style>-Block des Kerns ist nur über seinen
 * sha256 erlaubt. Skripte sind in beiden Fällen nie inline erlaubt.
 *
 * Läuft ohne Server.
 *
 * Aufruf: php tests/csp.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Nur auf der Kommandozeile.\n"); }

require_once __DIR__ . '/../inc/helpers.php';

$fehler = 0;
function pruefe(string $was, bool $ok, string $zusatz = ''): void
{
    global $fehler;
    if (!$ok) $fehler++;
    printf("  %s %s%s\n", $ok ? '✓' : '✗', $was, $zusatz !== '' ? '  (' . $zusatz . ')' : '');
}
/** Eine Direktive aus der Policy, ohne den Namen */
function direktive(string $policy, string $name): ?string
{
    foreach (explode(';', $policy) as $teil) {
        $teil = trim($teil);
        if (str_starts_with($teil, $name . ' ')) return substr($teil, strlen($name) + 1);
    }
    return null;
}

echo "Vorgabe (ohne 'csp_strict_styles')\n";
$p = csp_policy(false);
pruefe("style-src 'self' 'unsafe-inline'", direktive($p, 'style-src') === "'self' 'unsafe-inline'", (string)direktive($p, 'style-src'));
pruefe("script-src nur 'self'", direktive($p, 'script-src') === "'self'");
pruefe('ein <style>-Block bekommt keinen Hash (er schaltete unsafe-inline ab)',
    !str_contains(csp_policy(false, [':root{--a:#000}']), 'sha256-'));

echo "\nStreng ('csp_strict_styles' => true)\n";
$p = csp_policy(true);
pruefe("style-src nur 'self'", direktive($p, 'style-src') === "'self'", (string)direktive($p, 'style-src'));
pruefe("nirgends 'unsafe-inline'", !str_contains($p, 'unsafe-inline'));
pruefe("script-src nur 'self'", direktive($p, 'script-src') === "'self'");
$css = ':root{--bio-bg:#ffffff;--bio-ink:#111111;--bio-btn:#111111;--bio-btn-ink:#ffffff}';
$hash = "'sha256-" . base64_encode(hash('sha256', $css, true)) . "'";
$p = csp_policy(true, [$css, $css]);
pruefe('der <style>-Block steht mit seinem sha256 in style-src, einmal',
    direktive($p, 'style-src') === "'self' " . $hash, (string)direktive($p, 'style-src'));
pruefe('ein anderer Block passt nicht auf den Hash',
    !str_contains(csp_policy(true, [$css . ' ']), $hash));

echo "\nIn beiden Fällen\n";
foreach ([false, true] as $streng) {
    $p = csp_policy($streng);
    $wie = $streng ? 'streng' : 'Vorgabe';
    pruefe("$wie: frame-ancestors 'none', base-uri 'none', form-action 'self'",
        direktive($p, 'frame-ancestors') === "'none'" && direktive($p, 'base-uri') === "'none'"
        && direktive($p, 'form-action') === "'self'");
}

echo "\n" . ($fehler === 0 ? "Alles in Ordnung.\n" : "$fehler Prüfung(en) fehlgeschlagen.\n");
exit($fehler === 0 ? 0 : 1);
