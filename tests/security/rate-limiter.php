<?php
// php tests/security/rate-limiter.php : regroupement IPv6 /64, quotas par valeur et globaux.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

use App\Leads\RateLimiter;

check('deux IPv6 du même /64 ont la même clé', RateLimiter::network('2001:db8:1:2:aaaa::1') === RateLimiter::network('2001:db8:1:2:bbbb::9'));
check('deux /64 différents ont des clés différentes', RateLimiter::network('2001:db8:1:2::1') !== RateLimiter::network('2001:db8:1:3::1'));
check('IPv4 mappée : clé = l\'IPv4', RateLimiter::network('::ffff:203.0.113.7') === '203.0.113.7');
check('IPv4 mappées différentes : clés différentes', RateLimiter::network('::ffff:203.0.113.7') !== RateLimiter::network('::ffff:203.0.113.8'));
check('une IPv4 reste telle quelle', RateLimiter::network('203.0.113.7') === '203.0.113.7');

$id = bin2hex(random_bytes(6));
$rules = [[2, 3600]];
check('1re demande pour une adresse e-mail', RateLimiter::hitValue('t-mail', "$id@x.fr", $rules));
check('2e demande pour la même adresse', RateLimiter::hitValue('t-mail', "$id@x.fr", $rules));
check('3e demande pour la même adresse bloquée', !RateLimiter::hitValue('t-mail', "$id@x.fr", $rules));
check('autre adresse non bloquée', RateLimiter::hitValue('t-mail', "autre$id@x.fr", $rules));

$g = 'tg' . bin2hex(random_bytes(3));
check('lecture seule : ne compte pas', RateLimiter::hitGlobal($g, 1, 60, false) && RateLimiter::hitGlobal($g, 1, 60, false));
check('1er échec compté', RateLimiter::hitGlobal($g, 1, 60));
check('plafond global atteint', !RateLimiter::hitGlobal($g, 1, 60, false));

foreach (glob(STORAGE . '/ratelimit/t-mail-*.json') ?: [] as $f) { @unlink($f); }
@unlink(STORAGE . "/ratelimit/$g-global.json");
finish();
