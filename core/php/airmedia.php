<?php

/* This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * Relais AirMedia : sert à un player une vidéo du disque de la Freebox (l'API AirMedia demande une URL pour une vidéo).
 * Adresse envoyée au player par Free_Update::update_airmedia : core/php/airmedia.php?token=<jeton>.
 * Pas d'identification Jeedom (le player ne peut pas s'identifier) : jeton aléatoire, limité à un fichier et à une durée (cache Freebox_OS::airmedia_share::<jeton>).
 */
require_once __DIR__ . '/Freebox_OS.inc.php';

$token = (string) ($_GET['token'] ?? '');
$share = preg_match('/^[a-f0-9]{32}$/', $token) ? cache::byKey('Freebox_OS::airmedia_share::' . $token)->getValue(null) : null;
if (!is_array($share) || empty($share['path'])) {
    http_response_code(404);
    die();
}
set_time_limit(0);
while (ob_get_level() > 0) {
    ob_end_clean();
}
$Free_API = new Free_API();
if (!$Free_API->stream_file($share['path']) && !headers_sent()) {
    http_response_code(502);
}
