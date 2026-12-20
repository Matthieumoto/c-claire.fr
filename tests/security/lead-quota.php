<?php
// php tests/security/lead-quota.php : clé de quota par e-mail normalisée.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

use App\Leads\LeadService;

check('casse ignorée', LeadService::emailKey('Jean@Exemple.FR') === 'jean@exemple.fr');
check('+tag retiré', LeadService::emailKey('jean+a1@exemple.fr') === 'jean@exemple.fr');
check('points retirés pour gmail.com', LeadService::emailKey('j.e.a.n+x@gmail.com') === 'jean@gmail.com');
check('googlemail.com = gmail.com', LeadService::emailKey('je.an@googlemail.com') === 'jean@gmail.com');
check('points conservés hors gmail', LeadService::emailKey('j.ean@exemple.fr') === 'j.ean@exemple.fr');
finish();
