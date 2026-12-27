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

/* * ***************************Includes********************************* */
require_once __DIR__  . '/../../../../core/php/core.inc.php';

class Free_Update
{
    public static function UpdateAction($logicalId, $logicalId_type, $logicalId_conf, $logicalId_eq, $_options, $_cmd)
    {
        if ($logicalId != 'refresh') {
            //Free_API::log('Freebox_OS', 'debug', '┌───────── Update commande ');
            //Free_API::log('Freebox_OS', 'debug', '│ Connexion sur la freebox pour mise à jour de : ' . $logicalId_name);
        }
        $Free_API = new Free_API();
        $Free_API->eqName = is_object($logicalId_eq) ? $logicalId_eq->getName() : '';
        $updated = null; // retour de la box pour 'planning' (fenêtre planning), null sinon

        if ($logicalId_eq->getconfiguration('type') == 'parental' || $logicalId_eq->getConfiguration('type') == 'player'  || $logicalId_eq->getConfiguration('type') == 'freeplug' || $logicalId_eq->getConfiguration('type') == 'VM') {
            $update = $logicalId_eq->getconfiguration('type');
        } else {
            $update = $logicalId_eq->getLogicalId();
        }
        switch ($update) {
            case 'airmedia':
                // Rafraîchir : players relus sur la box (le cron les reprend du cache) ; autres commandes : choix mémorisé ou envoi (Start / Stop), sans relecture
                if ($logicalId == 'refresh') {
                    Free_Refresh::airmedia_receivers($logicalId_eq, $Free_API, true);
                    Free_Refresh::RefreshInformation($logicalId_eq->getId());
                    Free_API::log('Freebox_OS', 'debug', '└─────────');
                } else {
                    Free_Update::update_airmedia($logicalId, $logicalId_eq, $Free_API, $_options);
                }
                break;
            case 'connexion':
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'disk':
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'downloads':
                $updated = Free_Update::update_download($logicalId, $Free_API, $_options);
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'freeplug':
                if ($logicalId != 'refresh') {
                    Free_Update::update_freeplug($logicalId, $logicalId_eq, $Free_API);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'LCD':
                if ($logicalId != 'refresh') {
                    $updated = Free_Update::update_LCD($logicalId, $logicalId_eq, $Free_API, $_options);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'homeadapters':
                if ($logicalId != 'refresh') {
                    Free_Update::update_homeadapters($logicalId, $Free_API);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'parental':
                if ($logicalId != 'refresh') {
                    $updated = Free_Update::update_parental($logicalId, $logicalId_eq, $Free_API, $_options, $_cmd);
                }
                cache::delete('Freebox_OS::parental_refresh::' . $logicalId_eq->getId()); // action ou "Rafraîchir" : profil relu
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'phone':
                Free_Update::update_phone($logicalId, $Free_API, $logicalId_eq);
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'player':
                if ($logicalId != 'refresh') {
                    Free_Update::update_player($logicalId, $logicalId_eq, $Free_API, $_options);
                }
                // Après une action : rafraîchissement léger (état, application, chaîne, volume) ; Rafraîchir : complet
                Free_Refresh::RefreshInformation($logicalId_eq->getId(), ($logicalId != 'refresh') ? 'action' : null);
                // Changement de chaîne (numéro ou liste) : le player met un peu de temps à changer, relu toutes les secondes
                // (5 fois au plus) jusqu'à ce que la nouvelle chaîne remonte, pour mettre à jour son numéro et son nom
                if ($logicalId == 'channel' || $logicalId == 'uuid') {
                    $channelCmd = $logicalId_eq->getCmd('info', ($logicalId == 'channel') ? 'channelNumber' : 'channelName');
                    for ($try = 0; $try < 5 && is_object($channelCmd); $try++) {
                        if ($logicalId == 'channel' && (int) $channelCmd->execCmd() == (int) ($_options['slider'] ?? -1)) break;
                        sleep(1);
                        Free_Refresh::RefreshInformation($logicalId_eq->getId(), 'action');
                        if ($logicalId == 'uuid' && $try >= 1) break; // chaîne de la liste : numéro inconnu, deux relectures
                    }
                }
                break;
            case 'management':
                $typerefresh = Free_Update::update_management($logicalId, $logicalId_eq, $Free_API, $_options);
                if ($logicalId == 'start' || $logicalId == 'refresh') {
                    // "Modifier Appareil" ou "Rafraîchir" : listes, IP fixes et profils parentaux relus, widget redessiné
                    Free_Refresh::RefreshInformation($logicalId_eq->getId(), $typerefresh);
                }
                if ($typerefresh === '_UPDATE') {
                    $typerefresh = null;
                    Free_Refresh::RefreshInformation($logicalId_eq->getId());
                }
                break;
            case 'netshare':
                Free_Update::update_netshare($logicalId, $logicalId_eq, $Free_API, $_options);
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'network':
            case 'networkwifiguest':
                if ($logicalId != 'refresh') {
                    Free_Update::update_network($logicalId, $logicalId_eq, $update);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'system':
                $updated = Free_Update::update_system($logicalId, $Free_API, $_options);
                if ($logicalId != 'reboot') {
                    Free_Refresh::RefreshInformation($logicalId_eq->getId());
                }
                // Langue : widget redessiné avec la langue relue sur la box (sans changement de l'info, la liste garderait le choix et le drapeau l'ancienne langue)
                if ($logicalId == 'avalaible') {
                    $logicalId_eq->refreshWidget();
                }
                break;
            case 'VM':
                if ($logicalId != 'refresh') {
                    Free_Update::update_VM($logicalId, $logicalId_eq, $Free_API);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'wifi':
                if ($logicalId != 'refresh') {
                    $updated = Free_Update::update_wifi($logicalId, $Free_API, $_options);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            default:
                Free_Update::update_default($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $logicalId_conf);
                //if ($logicalId == 'refresh' || config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == 0) {
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                //}
                break;
        }
        return $updated;
    }

    private static function update_airmedia($logicalId, $logicalId_eq, $Free_API, $_options)
    {
        // Choix mémorisés dans le cache (un par équipement, sans limite de durée) : commande action => clé du choix et option reçue (select / message)
        $actions = array(
            'receivers'  => array('receiver', 'select'),
            'media_type' => array('media_type', 'select'),
            'media'      => array('media', 'message'),
            'password'   => array('password', 'message'),
        );
        $cacheKey = 'Freebox_OS::airmedia_choice::' . $logicalId_eq->getId();
        $choices = cache::byKey($cacheKey)->getValue(array());
        if (!is_array($choices)) {
            $choices = array();
        }
        if (isset($actions[$logicalId])) {
            list($key, $optionName) = $actions[$logicalId];
            $choices[$key] = trim((string) ($_options[$optionName] ?? ''));
            cache::set($cacheKey, $choices, 0);
            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Choix mémorisé', __FILE__)) . ' ::/fg: ' . $key . ' = ' . (($key === 'password' && $choices[$key] !== '') ? '********' : $choices[$key]));
            // Player choisi : liste "Choix du Media" de ce player (players du cache) ; widget redessiné après Lecture / Arrêt (choix locaux dans le widget)
            if ($logicalId === 'receivers') {
                Free_Refresh::airmedia_receivers($logicalId_eq, $Free_API, false, false);
            }
            return;
        }
        // Serveur AirMedia de la Freebox : activation / désactivation, mot de passe (vide = aucun mot de passe), puis état relu
        if ($logicalId === 'server_enabledOn' || $logicalId === 'server_enabledOff' || $logicalId === 'server_password') {
            $config = ($logicalId === 'server_password') ? array('password' => trim((string) ($_options['message'] ?? ''))) : array('enabled' => ($logicalId === 'server_enabledOn'));
            $Free_API->universal_put(null, 'universal_put', null, null, 'airmedia/config/', 'PUT', $config);
            Free_Refresh::airmedia_config($logicalId_eq, $Free_API);
            return;
        }
        if ($logicalId !== 'start' && $logicalId !== 'stop') {
            return;
        }
        $receiver = $choices['receiver'] ?? '';
        $mediaType = $choices['media_type'] ?? '';
        $media = $choices['media'] ?? '';
        Free_API::log('Freebox_OS', 'debug', '│ ' . (__('Player', __FILE__)) . ' : ' . $receiver . ' -- ' . (__('Média type', __FILE__)) . ' : ' . $mediaType . ' -- ' . (__('Média', __FILE__)) . ' : ' . $media . ' -- Action : ' . $logicalId);
        if ($receiver === '' || $mediaType === '') {
            Free_API::log('Freebox_OS', 'error', '[AirMedia] ' . (__('Impossible d\'envoyer la demande, les paramètres sont incomplets Player', __FILE__)) . ' : ' . $receiver . ' -- Media type : ' . $mediaType);
            return;
        }
        $parameter = array('action' => $logicalId, 'media_type' => $mediaType);
        if ($logicalId === 'start') {
            if ($media === '') {
                Free_API::log('Freebox_OS', 'error', '[AirMedia] ' . (__('Impossible d\'envoyer la demande, pas de média', __FILE__)));
                return;
            }
            // Fichier du disque de la Freebox (chemin en clair, commence par /) : photo = chemin encodé en base64 (API),
            // vidéo = adresse du relais Jeedom (core/php/airmedia.php), l'API demandant une URL pour une vidéo
            $parameter['media'] = $media;
            if (substr($media, 0, 1) === '/') {
                $parameter['media'] = ($mediaType === 'photo') ? base64_encode($media) : self::airmedia_share($media);
            }
            if (($choices['password'] ?? '') !== '') {
                $parameter['password'] = $choices['password'];
            }
        }
        // Nom du player dans l'adresse (ex. "Freebox Player") : encodé
        $Free_API->universal_put($parameter, 'universal_put', null, null, 'airmedia/receivers/' . rawurlencode($receiver) . '/', 'POST', $parameter);
        // Arrêt : fichier envoyé depuis le widget supprimé de la Freebox
        if ($logicalId === 'stop') {
            self::airmedia_cleanup($logicalId_eq, $Free_API, true);
        }
        // Widget redessiné avec les choix envoyés
        $logicalId_eq->refreshWidget();
    }

    /** AirMedia : dossier des fichiers envoyés depuis le widget, à la racine du premier disque de la Freebox */
    const AIRMEDIA_DIR = 'Jeedom AirMedia';
    /** AirMedia : durée de vie d'un fichier envoyé et d'une adresse du relais (secondes) */
    const AIRMEDIA_DELAY = 10800;

    /**
     * AirMedia : adresse du relais Jeedom pour une vidéo du disque de la Freebox ($_path en clair), jeton valable AIRMEDIA_DELAY.
     * Adresse interne de Jeedom (Réglages > Système > Configuration > Réseaux) : le player doit pouvoir la joindre.
     */
    private static function airmedia_share($_path)
    {
        $token = bin2hex(random_bytes(16));
        cache::set('Freebox_OS::airmedia_share::' . $token, array('path' => base64_encode($_path)), self::AIRMEDIA_DELAY);
        $url = network::getNetworkAccess('internal') . '/plugins/Freebox_OS/core/php/airmedia.php?token=' . $token;
        Free_API::log('Freebox_OS', 'debug', '│ ' . (__('Relais Jeedom pour la vidéo', __FILE__)) . ' : ' . $_path . ' ───▶︎ ' . $url);
        return $url;
    }

    /**
     * AirMedia : envoi d'un fichier ($_file, nom $_name) dans le dossier AIRMEDIA_DIR du premier disque de la Freebox (WebSocket, Free_WS::upload).
     * Le fichier envoyé précédemment est supprimé avant (un seul fichier envoyé à la fois). Renvoie le chemin en clair du fichier sur la Freebox.
     */
    public static function airmedia_upload($_eqLogic, $_file, $_name)
    {
        $Free_API = new Free_API();
        $Free_API->eqName = $_eqLogic->getName();
        self::airmedia_cleanup($_eqLogic, $Free_API, true);
        // Premier disque de la Freebox (première partition montée)
        $disks = self::airmedia_disks($Free_API);
        if (empty($disks)) {
            throw new Exception(__('Aucun disque disponible sur la Freebox', __FILE__));
        }
        $disk = $disks[0]['clear'];
        // Dossier des envois, créé s'il n'existe pas
        $found = false;
        foreach ((array) self::airmedia_ls($Free_API, base64_encode($disk), true) as $item) {
            if (($item['name'] ?? '') === self::AIRMEDIA_DIR) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            $mkdir = array('parent' => base64_encode($disk), 'dirname' => self::AIRMEDIA_DIR);
            $Free_API->universal_put($mkdir, 'universal_put', null, null, 'fs/mkdir/', 'POST', $mkdir);
        }
        $dir = rtrim($disk, '/') . '/' . self::AIRMEDIA_DIR;
        $name = preg_replace('#[/\\\\\x00-\x1f]#', '_', basename((string) $_name));
        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Envoi du fichier sur la Freebox', __FILE__)) . ' ::/fg: ' . $dir . '/' . $name . ' (' . round(filesize($_file) / 1048576, 1) . ' Mo)');
        Free_WS::upload($_file, $dir, $name);
        cache::set('Freebox_OS::airmedia_upload::' . $_eqLogic->getId(), array('path' => $dir . '/' . $name, 'time' => time()), 0);
        return $dir . '/' . $name;
    }

    /**
     * AirMedia : contenu d'un dossier du disque de la Freebox ($_path en base64), fichiers cachés exclus, $_onlyFolder : dossiers seulement.
     * API v15 et plus : liste dans result.entries, suite de la liste avec result.cursor ; avant : liste directement dans result.
     * Renvoie la liste des FileInfo, ou null si la box refuse la lecture (droit "Accès au gestionnaire de fichiers" de l'application).
     */
    public static function airmedia_ls($Free_API, $_path, $_onlyFolder = false)
    {
        $entries = array();
        $cursor = '';
        for ($page = 0; $page < 20; $page++) {
            $result = $Free_API->universal_get('universalAPI', null, null, 'fs/ls/' . $_path . '?removeHidden=1&limit=500' . ($_onlyFolder ? '&onlyFolder=1' : '') . (($cursor !== '') ? '&cursor=' . rawurlencode($cursor) : ''), true, true, null);
            if ($result === null) {
                break; // dossier vide
            }
            if (!is_array($result)) {
                return null;
            }
            if (!isset($result['entries'])) {
                return array_merge($entries, $result); // ancienne API : liste directe
            }
            $entries = array_merge($entries, (array) $result['entries']);
            $cursor = (string) ($result['cursor'] ?? '');
            if ($cursor === '' || empty($result['entries'])) {
                break;
            }
        }
        return $entries;
    }

    /**
     * AirMedia : disques de la Freebox (partitions montées, API storage/disk) : name (libellé), path (point de montage en base64), clear (en clair).
     * La racine du système de fichiers (fs/ls sur /) ne liste pas les disques.
     */
    public static function airmedia_disks($Free_API)
    {
        $disks = array();
        $result = $Free_API->universal_get('universalAPI', null, null, 'storage/disk', true, true, null);
        foreach ((is_array($result) ? $result : array()) as $disk) {
            foreach ((array) ($disk['partitions'] ?? array()) as $partition) {
                if (empty($partition['path']) || (isset($partition['state']) && $partition['state'] !== 'mounted')) {
                    continue;
                }
                $clear = base64_decode((string) $partition['path']);
                $disks[] = array('name' => ($partition['label'] ?? '') !== '' ? $partition['label'] : trim($clear, '/'), 'path' => (string) $partition['path'], 'clear' => $clear);
            }
        }
        return $disks;
    }

    /**
     * AirMedia : suppression du fichier envoyé depuis le widget (jamais un fichier choisi sur le disque de la Freebox).
     * $_force : tout de suite (Arrêt, nouvel envoi), sinon seulement après AIRMEDIA_DELAY (cron du plugin).
     */
    public static function airmedia_cleanup($_eqLogic, $Free_API = null, $_force = false)
    {
        $cacheKey = 'Freebox_OS::airmedia_upload::' . $_eqLogic->getId();
        $upload = cache::byKey($cacheKey)->getValue(null);
        if (!is_array($upload) || empty($upload['path']) || (!$_force && time() - (int) ($upload['time'] ?? 0) < self::AIRMEDIA_DELAY)) {
            return;
        }
        cache::delete($cacheKey);
        $Free_API = $Free_API ?? new Free_API();
        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Suppression du fichier envoyé', __FILE__)) . ' ::/fg: ' . $upload['path']);
        $files = array('files' => array(base64_encode($upload['path'])));
        $Free_API->universal_put($files, 'universal_put', null, null, 'fs/rm/', 'POST', $files);
    }

    private static function update_download($logicalId, $Free_API, $_options)
    {
        $result = $Free_API->universal_get('universalAPI', null, null, 'downloads/stats');
        if ($result != false) {
            switch ($logicalId) {
                case "stop_dl":
                    $Free_API->universal_put(null, 'universal_put', null, null, 'downloads/', 'PUT', array('status' => 'stopped'));
                    break;
                case "start_dl":
                    $Free_API->universal_put(null, 'universal_put', null, null, 'downloads/', 'PUT', array('status' => 'downloading'));
                    break;
            }
        }
        if ($result != false) {
            switch ($logicalId) {
                case 'mode_download':
                    // Mode forcé (normal / slow / hibernate) ou retour au planning (schedule) ; is_scheduled est en lecture seule
                    $option = array(
                        "throttling" => $_options['select']
                    );
                    $Free_API->universal_put($_options['select'], 'universal_put', null, null, 'downloads/throttling', 'PUT', $option);
                    break;
                case 'planning':
                    // Fenêtre planning : configuration du bridage complète renvoyée, seul le planning (168 créneaux d'une heure) change
                    $config = $Free_API->universal_get('universalAPI', null, null, 'downloads/config', true, true, false);
                    if (!is_array($config) || !isset($config['throttling'])) {
                        return false;
                    }
                    $throttling = $config['throttling'];
                    $throttling['schedule'] = $_options['mapping'];
                    return $Free_API->universal_put(null, 'universal_put', null, null, 'downloads/config/', 'PUT', array('throttling' => $throttling));
            }
        }
        return null;
    }
    private static function update_homeadapters($logicalId, $Free_API)
    {
        if (stripos($logicalId, 'PB_On')  !== false) {
            $parametre = 'active';
            $ID_logicalID = substr($logicalId, 5);
        } else {
            $parametre = 'disabled';
            $ID_logicalID = substr($logicalId, 6);
        }
        $option = array(
            'status' => $parametre
        );
        Free_API::log('Freebox_OS', 'debug', '│ ' . (__('Récupération ID', __FILE__)) . ' : ' . $ID_logicalID);
        $Free_API->universal_put('default', 'universal_put', $ID_logicalID, null, 'home/adapters/', 'PUT', $option);
    }
    private static function update_freeplug($logicalId, $logicalId_eq, $Free_API)
    {
        $Free_API->universal_put(null, 'universal_put', null, null, 'freeplug/' . $logicalId_eq->getLogicalId() . '/' . $logicalId . '/', 'POST', null);
    }
    private static function update_LCD($logicalId, $logicalId_eq, $Free_API, $_options)
    {
        $_enabled = true;
        $_OFF = substr($logicalId, -3);
        $_ON = substr($logicalId, -2);
        if ($_OFF == "Off") {
            $_enabled = FALSE;
            $param = substr($logicalId, 0, -3);
            // Free_API::log('Freebox_OS', 'debug', '│' . (__('Récupération du nom de la commande', __FILE__)) . ' : '  . $param);
        } else if ($_ON == "On") {
            $param = substr($logicalId, 0, -2);
            // Free_API::log('Freebox_OS', 'debug', '│' . (__('Récupération du nom de la commande', __FILE__)) . ' : '  . $param);
        }
        switch ($logicalId) {
            case 'ledstrip_use_planningOn':
            case 'ledstrip_use_planningOff':
            case 'planning':
                // Planning du bandeau LED (ledstrip/planning) : planning en cache (Free_Refresh::refresh_LCD), sinon relu, renvoyé complet avec le seul réglage demandé
                // Grille de la fenêtre ("on" = bandeau allumé, "off" = éteint) : true = planning en vigueur (bandeau éteint)
                $planning = cache::byKey('Freebox_OS::ledstrip_planning::' . $logicalId_eq->getId())->getValue(null);
                if (!is_array($planning) || !isset($planning['mapping'])) {
                    $planning = $Free_API->universal_get('universalAPI', null, null, 'ledstrip/planning', true, true, false);
                }
                if (!is_array($planning) || !isset($planning['mapping'])) {
                    Free_API::log('Freebox_OS', 'error', __('Planning du bandeau LED indisponible', __FILE__));
                    return false;
                }
                if ($logicalId == 'planning') {
                    $planning['mapping'] = array_map(function ($_slot) {
                        return $_slot === 'off';
                    }, $_options['mapping']);
                } else {
                    $planning['use_planning'] = ($logicalId == 'ledstrip_use_planningOn');
                }
                unset($planning['resolution']); // lecture seule
                cache::delete('Freebox_OS::ledstrip_planning::' . $logicalId_eq->getId()); // relu par le refresh qui suit
                return $Free_API->universal_put(null, 'universal_put', null, null, 'ledstrip/planning/', 'PUT', $planning);
            case 'screensaver_action':
                $Free_API->universal_put(1, 'universal_put', null, null, 'lcd/config', 'PUT', array('screensaver' => $_options['select']));
                break;
            case 'brightness_action':
                $Free_API->universal_put(1, 'universal_put', null, null, 'lcd/config', 'PUT', array('brightness' => $_options['slider']));
                break;
            case 'led_strip_animation_action':
                if ($_options['select'] != null) {
                    $led_strip_enabled = true;
                } else {
                    $led_strip_enabled = false;
                }
                $Free_API->universal_put(1, 'universal_put', null, null, 'lcd/config', 'PUT', array('led_strip_animation' => $_options['select'], 'led_strip_enabled' => $led_strip_enabled));
                break;
            case 'led_strip_brightness_action':
                $Free_API->universal_put(1, 'universal_put', null, null, 'lcd/config', 'PUT', array('led_strip_brightness' => $_options['slider']));
                break;
            case 'orientation':
                if ($_options['select'] != 0) {
                    $orientation_forced = true;
                } else {
                    $orientation_forced = false;
                }
                $Free_API->universal_put(1, 'universal_put', null, null, 'lcd/config', 'PUT', array('orientation' => $_options['select'], 'orientation_forced' => $orientation_forced));
                break;
            default:
                $option = array(
                    $param =>  $_enabled
                );
                $Free_API->universal_put(1, 'universal_put', null, null, 'lcd/config', 'PUT', $option);
                break;
        }
        return null;
    }
    private static function update_netshare($logicalId, $logicalId_eq, $Free_API, $_options)
    {
        $_enabled = true;
        $_OFF = substr($logicalId, -3);
        $_ON = substr($logicalId, -2);
        if ($_OFF == "Off") {
            $_enabled = FALSE;
            $param = substr($logicalId, 0, -3);
            //Free_API::log('Freebox_OS', 'debug', '│' . (__('Récupération du nom de la commande', __FILE__)) . ' : '  . $param);
        } else if ($_ON == "On") {
            $param = substr($logicalId, 0, -2);
            //Free_API::log('Freebox_OS', 'debug', '│' . (__('Récupération du nom de la commande', __FILE__)) . ' : '  . $param);
        }
        switch ($logicalId) {
            case "FTP_enabledOn":
            case "FTP_enabledOff":
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'enabled', null, 'ftp/config');
                break;
            case "file_share_enabledOn":
            case "file_share_enabledOff":
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'file_share_enabled', null, 'netshare/samba');
                break;
            case "logon_enabledOn":
            case "logon_enabledOff":
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'logon_enabled', null, 'netshare/samba');
                break;
            case "mac_share_enabledOn":
            case "mac_share_enabledOff":
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'enabled', null, 'netshare/afp');
                break;
            case "guest_allowOn":
            case "guest_allowOff":
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'guest_allow', null, 'netshare/afp');
                break;
            case "print_share_enabledOn":
            case "print_share_enabledOff":
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'print_share_enabled', null, 'netshare/samba');
                break;
            case "smbv2_enabledOn":
            case "smbv2_enabledOff":
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'smbv2_enabled', null, 'netshare/samba');
                break;
            case 'tftp_enabledOn':
            case 'tftp_enabledOff':
                // Serveur TFTP : PUT tftp/config {"enabled": true|false}
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'enabled', null, 'tftp/config');
                break;
            case 'server_type_select': // Icône finder (type de serveur AFP)
                if ((string) ($_options['select'] ?? '') !== '') {
                    $Free_API->universal_put($_options['select'], 'universalAPI', null, null, 'server_type', null, 'netshare/afp');
                }
                break;
        }
    }
    private static function update_management($logicalId, $logicalId_eq, $Free_API, $_options)
    {
        // Options DHCP : commande On / Off (sticky_assign, always_broadcast, ignore_out_of_range_hint)
        if (preg_match('/^(sticky_assign|always_broadcast|ignore_out_of_range_hint)(On|Off)$/', $logicalId, $dhcpMatch)) {
            $enabled = ($dhcpMatch[2] === 'On');
            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Option DHCP', __FILE__)) . ' ::/fg: ' . $dhcpMatch[1] . ' ───▶︎ ' . ($enabled ? 1 : 0));
            $Free_API->universal_put($enabled, 'universalAPI', null, null, $dhcpMatch[1], null, 'dhcp/config/');
            return '_UPDATE';
        }

        // Redirection de port existante activée / désactivée (commandes "Activer / Désactiver redirection de port", valeur = id de la redirection)
        if ($logicalId === 'redir_on' || $logicalId === 'redir_off') {
            $redirId = (int) ($_options['select'] ?? 0);
            if ($redirId <= 0) {
                Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . __('Aucune redirection de port choisie', __FILE__) . ':/fg:');
                return null;
            }
            $enabled = ($logicalId === 'redir_on');
            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . ($enabled ? __('Activer redirection de port', __FILE__) : __('Désactiver redirection de port', __FILE__)) . ' ::/fg: ' . $redirId);
            if ($Free_API->PortForwarding($redirId, 'PUT', $enabled ? 1 : 0) !== true) {
                Free_API::log('Freebox_OS', 'warning', __('La Freebox a refusé la modification de la redirection de port', __FILE__) . ' : ' . $redirId);
            }
            Free_Refresh::refresh_management_redir($logicalId_eq, $Free_API); // info "Redirections de ports actives" relue
            return null;
        }

        // Connexion entrante activée / désactivée (commandes "Activer / Désactiver connexion entrante", valeur = id du service)
        if ($logicalId === 'incoming_on' || $logicalId === 'incoming_off') {
            $incomingId = trim((string) ($_options['select'] ?? ''));
            if ($incomingId === '') {
                Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . __('Aucune connexion entrante choisie', __FILE__) . ':/fg:');
                return null;
            }
            $enabled = ($logicalId === 'incoming_on');
            if ($Free_API->incoming('PUT', $incomingId, $enabled) !== true) {
                Free_API::log('Freebox_OS', 'warning', __('La Freebox a refusé la modification de la connexion entrante', __FILE__) . ' : ' . $incomingId);
            }
            Free_Refresh::refresh_management_incoming($logicalId_eq, $Free_API);
            $logicalId_eq->emptyCacheWidget();
            $logicalId_eq->refreshWidget();
            return null;
        }

        // Choix mémorisés dans le cache (un par équipement) : commande action => clé du choix et option reçue (select / message)
        $actions = array(
            'host'         => array('host', 'select'),
            'host_mac'     => array('host', 'select'),
            'host_type'    => array('host_type', 'select'),
            'profile_id'   => array('profile_id', 'select'),
            'method'       => array('method', 'select'),
            'add_del_ip'   => array('add_del_ip', 'message'),
            'primary_name' => array('primary_name', 'message'),
            'comment'      => array('comment', 'message'),
            'mac_filter'   => array('mac_filter', 'select'),
        );
        if ($logicalId !== 'start' && !isset($actions[$logicalId])) {
            return null;
        }
        $cacheKey = 'Freebox_OS::management_choice::' . $logicalId_eq->getId();
        $choices = cache::byKey($cacheKey)->getValue(array());
        if (!is_array($choices)) {
            $choices = array();
        }
        if ($logicalId !== 'start') {
            // Choix mémorisé seulement (24 h) : l'action est faite par "Modifier Appareil" (start)
            list($key, $optionName) = $actions[$logicalId];
            $choices[$key] = trim((string) ($_options[$optionName] ?? ''));
            cache::set($cacheKey, $choices, 86400);
            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Choix mémorisé', __FILE__)) . ' ::/fg: ' . $key . ' = ' . $choices[$key]);
            return null;
        }

        // "Modifier Appareil" : lecture puis effacement des choix (ils ne servent qu'une fois)
        cache::delete($cacheKey);
        $host = $choices['host'] ?? '';
        $hostType = $choices['host_type'] ?? '';
        $profileId = $choices['profile_id'] ?? '';
        $method = $choices['method'] ?? '';
        $ip = $choices['add_del_ip'] ?? '';
        $name = $choices['primary_name'] ?? '';
        $comment = $choices['comment'] ?? '';
        $macFilter = $choices['mac_filter'] ?? '';
        // Interface de l'appareil : réseau principal, ou Wifi invité (fenêtre outil réseau)
        $browser = 'lan/browser/' . ((($choices['interface'] ?? '') === 'wifiguest') ? 'wifiguest' : 'pub') . '/';
        $mac = strtoupper(substr($host, -17)); // adresse MAC seule (17 derniers caractères de l'id "ether-xx:xx:…")
        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Méthode', __FILE__)) . ' ::/fg: ' . $method . ' -- ' . (__('Appareil', __FILE__)) . ' : ' . $host . ' -- IP : ' . $ip . ' -- ' . (__('Nom', __FILE__)) . ' : ' . $name . ' -- ' . (__('Type', __FILE__)) . ' : ' . $hostType . ' -- ' . (__('Commentaire', __FILE__)) . ' : ' . $comment . ' -- ' . (__('Contrôle parental', __FILE__)) . ' : ' . $profileId . ' -- ' . (__('Filtrage MAC', __FILE__)) . ' : ' . $macFilter);
        if ($method === '') {
            Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : Aucune modification choisie', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
            return null;
        }
        if ($host === '' || $host === '0') {
            Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : Adresse mac vide', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
            return null;
        }
        // Requête vers la box : $_id ajouté à l'URL pour PUT / DELETE, POST sinon
        $put = function ($_path, $_id, $_method, $_data) use ($Free_API) {
            return $Free_API->universal_put(null, 'universal_put', $_id, null, $_path, $_method, $_data);
        };

        // Type de périphérique choisi avec une autre action (profil, filtrage MAC, IP fixe…) : appliqué d'abord, nom conservé, seulement s'il change
        if ($hostType !== '' && $method !== 'DEVICE' && $method !== 'IP_DEVICE') {
            $current = $Free_API->universal_get('universalAPI', null, null, $browser . $host, true, true, false);
            if (is_array($current) && (string) ($current['host_type'] ?? '') !== $hostType && (string) ($current['primary_name'] ?? '') !== '') {
                Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('du type d\'équipement', __FILE__)) . ' : ' . $hostType);
                $put($browser, $host, 'PUT', array('id' => $host, 'primary_name' => $current['primary_name'], 'host_type' => $hostType));
            }
        }
        switch ($method) {
            case 'DEVICE': // Nom et type de l'appareil
            case 'IP_DEVICE': // Ancienne méthode (scénarios) : nom et type de l'appareil, puis IP fixe
                // Nom ou type non choisi : valeur actuelle de l'appareil
                if ($name === '' || $hostType === '') {
                    $current = $Free_API->universal_get('universalAPI', null, null, $browser . $host, true, true, false);
                    $name = ($name !== '') ? $name : (string) ($current['primary_name'] ?? '');
                    $hostType = ($hostType !== '') ? $hostType : (string) ($current['host_type'] ?? '');
                }
                if ($name === '' || $hostType === '') {
                    Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : Les données sont incomplètes', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
                    return null;
                }
                Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('du Nom ou du type d\'équipement', __FILE__)) . ' : ' . $name . ' / ' . $hostType);
                $put($browser, $host, 'PUT', array('id' => $host, 'primary_name' => $name, 'host_type' => $hostType));
                if ($method === 'DEVICE') {
                    break;
                }
                // IP_DEVICE : suite avec l'IP fixe
            case 'LEASE': // IP fixe : ajout, modification ou suppression ("none" : aucune IP fixe)
            case 'POST': // Anciennes méthodes (scénarios) : ajouter / modifier l'IP fixe
            case 'PUT':
                // Suppression de l'IP fixe
                if ($method === 'LEASE' && $ip === 'none') {
                    $lease = $Free_API->universal_get('universalAPI', null, null, 'dhcp/static_lease/' . $mac, true, true, false);
                    if (!is_array($lease) || !isset($lease['mac'])) {
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('L\'équipement n\'a pas d\'adresse IP affectée', __FILE__)) . ' ::/fg: ' . $mac);
                        break;
                    }
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Suppression de l\'IP fixe', __FILE__)) . ' ::/fg: ' . $lease['ip']);
                    $put('dhcp/static_lease/' . $mac, null, 'DELETE', null);
                    break;
                }
                // IP vide avec un type choisi : seul le type est modifié (déjà fait plus haut)
                if ($ip === '' && $hostType !== '') {
                    break;
                }
                if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : IP ou adresse mac vide', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
                    break;
                }
                // Bail existant : modification (commentaire conservé s'il n'est pas choisi), sinon création
                $lease = $Free_API->universal_get('universalAPI', null, null, 'dhcp/static_lease/' . $mac, true, true, false);
                if (is_array($lease) && isset($lease['mac'])) {
                    if ($lease['ip'] === $ip && ($comment === '' || $comment === (string) ($lease['comment'] ?? ''))) {
                        // Rien à changer : pas d'envoi
                        Free_API::log('Freebox_OS', 'debug', ':fg-warning:' . (__('L\'équipement a déjà la même adresse IP affectée', __FILE__)) . ':/fg: : ' . $ip);
                        break;
                    } elseif ($lease['ip'] === $ip) {
                        Free_API::log('Freebox_OS', 'debug', ':fg-warning:' . (__('L\'équipement a déjà la même adresse IP affectée', __FILE__)) . ':/fg: : ' . $ip);
                    } else {
                        Free_API::log('Freebox_OS', 'debug', ':fg-warning:' . (__('L\'équipement a déjà une adresse IP affectée', __FILE__)) . ':/fg: : ' . $lease['ip']);
                    }
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('l\'IP et du commentaire', __FILE__)) . ' : ' . $ip);
                    $put('dhcp/static_lease/' . $mac, null, 'PUT', array('ip' => $ip, 'comment' => ($comment !== '') ? $comment : (string) ($lease['comment'] ?? '')));
                } else {
                    Free_API::log('Freebox_OS', 'debug', ':fg-warning:' . (__('L\'équipement n\'a pas d\'adresse IP affectée', __FILE__)) . ':/fg: ' . $mac);
                    $put('dhcp/static_lease/', null, 'POST', array('mac' => $mac, 'ip' => $ip, 'comment' => $comment));
                }
                break;
            case 'DELETE': // Ancienne méthode (scénarios) : supprimer l'IP fixe
                $put('dhcp/static_lease/' . $mac, null, 'DELETE', null);
                break;
            case 'MAC_FILTER': // Filtrage MAC : ajout, changement de liste (une seule liste par appareil) ou suppression ("none" : aucune liste)
                $lists = array('whitelist' => __('Liste blanche', __FILE__), 'blacklist' => __('Liste noire', __FILE__));
                if ($macFilter !== 'none' && !isset($lists[$macFilter])) {
                    Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : Liste du filtrage MAC non choisie', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
                    break;
                }
                $entries = $Free_API->universal_get('universalAPI', null, null, 'wifi/mac_filter/', true, true, false);
                if ($entries !== null && !is_array($entries)) {
                    Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : Impossible de lire le filtrage MAC', __FILE__)));
                    break;
                }
                // Entrées de l'appareil (id "MAC-type") : celle de la liste choisie et celles des autres listes
                $current = null;
                $others = array();
                foreach ((is_array($entries) ? $entries : array()) as $entry) {
                    if (Free_Refresh::macKey($entry['mac'] ?? '') !== Free_Refresh::macKey($mac)) {
                        continue;
                    }
                    if (($entry['type'] ?? '') === $macFilter) {
                        $current = $entry;
                    } else {
                        $others[] = $entry;
                    }
                }
                if ($macFilter === 'none' && empty($others)) {
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareil dans aucune liste du filtrage MAC', __FILE__)) . ' ::/fg: ' . $mac);
                    break;
                }
                // Une seule liste par appareil : retrait des autres listes (suppression, ou avant l'ajout à la nouvelle liste)
                foreach ($others as $entry) {
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Retrait de l\'appareil de la liste', __FILE__)) . ' ::/fg: ' . ($lists[$entry['type'] ?? ''] ?? ($entry['type'] ?? '')));
                    $put('wifi/mac_filter/', $entry['id'], 'DELETE', null);
                }
                if ($macFilter !== 'none') {
                    if ($current === null) {
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Ajout de l\'appareil à la liste', __FILE__)) . ' ::/fg: ' . $lists[$macFilter]);
                        $put('wifi/mac_filter/', null, 'POST', array('mac' => $mac, 'type' => $macFilter, 'comment' => $comment));
                    } elseif ((string) ($current['comment'] ?? '') !== $comment) {
                        // Déjà dans la liste : mise à jour du commentaire seul
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour du commentaire de la liste', __FILE__)) . ' ::/fg: ' . $lists[$macFilter]);
                        $put('wifi/mac_filter/', $current['id'], 'PUT', array('comment' => $comment));
                    } else {
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareil déjà dans la liste', __FILE__)) . ' ::/fg: ' . $lists[$macFilter]);
                        break;
                    }
                }
                // Équipement Wifi : listes blanche / noire relues ; il met à jour la configuration des appareils lue par le widget
                $wifiEq = eqLogic::byLogicalId(Freebox_OS::getlogicalinfo()['wifiID'], 'Freebox_OS');
                if (is_object($wifiEq)) {
                    Free_Refresh::RefreshInformation($wifiEq->getId());
                }
                break;
            case 'POST_WOL': // Wake on LAN (commentaire = mot de passe éventuel)
                $put('lan/wol/pub/', null, 'POST', array('mac' => $mac, 'password' => $comment));
                break;
            case 'PROFILE': // Contrôle parental : ajout, changement de profil (un seul profil par appareil) ou suppression ("none" : aucun profil)
                $remove = ($profileId === 'none');
                if ($profileId === '') {
                    Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : Adresse mac ou profil vide', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
                    break;
                }
                $profiles = $Free_API->universal_get('universalAPI', null, null, 'network_control', true, true, false);
                if (!is_array($profiles)) {
                    Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : Impossible de lire les profils du contrôle parental', __FILE__)));
                    break;
                }
                // Liste des appareils d'un profil remplacée : la Freebox refuse un envoi partiel, le profil complet est relu puis renvoyé
                $setMacs = function ($_profileId, $_macs) use ($Free_API, $put) {
                    $full = $Free_API->universal_get('universalAPI', null, null, 'network_control/' . $_profileId, true, true, false);
                    if (!is_array($full) || !isset($full['profile_id'])) {
                        Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : Impossible de lire les profils du contrôle parental', __FILE__)) . ' : ' . $_profileId);
                        return false;
                    }
                    $full['macs'] = array_values($_macs);
                    return $put('network_control/', $_profileId, 'PUT', $full) === true;
                };
                // Pour chaque profil : adresses MAC (chaînes ou objets selon la version de l'API) sans celle de l'appareil, et présence de l'appareil
                $target = null;
                $others = array(); // profils contenant déjà l'appareil (autres que le profil choisi)
                foreach ($profiles as $item) {
                    if (!isset($item['profile_id'])) {
                        continue;
                    }
                    $macs = array();
                    $present = false;
                    foreach ((array) ($item['macs'] ?? array()) as $profileMac) {
                        $profileMac = strtoupper(trim((string) (is_array($profileMac) ? ($profileMac['mac'] ?? ($profileMac['id'] ?? '')) : $profileMac)));
                        if ($profileMac === $mac) {
                            $present = true;
                        } elseif ($profileMac !== '') {
                            $macs[] = $profileMac;
                        }
                    }
                    $entry = array('id' => (string) $item['profile_id'], 'name' => $item['profile_name'] ?? $item['profile_id'], 'macs' => $macs, 'present' => $present);
                    if ($entry['id'] === $profileId) {
                        $target = $entry;
                    } elseif ($present) {
                        $others[] = $entry;
                    }
                }
                if (!$remove && $target === null) {
                    Free_API::log('Freebox_OS', 'error', (__('Gestion réseau : Profil du contrôle parental introuvable', __FILE__)) . ' : ' . $profileId);
                    break;
                }
                if ($remove && empty($others)) {
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareil associé à aucun profil', __FILE__)) . ' ::/fg: ' . $mac);
                    break;
                }
                if (!$remove && $target['present']) {
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareil déjà associé au profil', __FILE__)) . ' ::/fg: ' . $target['name']);
                    break;
                }
                $changed = array();
                // Un appareil n'appartient qu'à un profil : retrait de son profil actuel (suppression, ou avant l'ajout au nouveau profil)
                foreach ($others as $other) {
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Retrait de l\'appareil du profil', __FILE__)) . ' ::/fg: ' . $other['name']);
                    if ($setMacs($other['id'], $other['macs'])) {
                        $changed[] = $other['id'];
                    }
                }
                if (!$remove) {
                    $target['macs'][] = $mac;
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Ajout de l\'appareil au profil', __FILE__)) . ' ::/fg: ' . $target['name']);
                    if ($setMacs($target['id'], $target['macs'])) {
                        $changed[] = $target['id'];
                    }
                }
                // Équipements du contrôle parental modifiés : mis à jour avec leur widget (et celui de Gestion réseau, voir Free_Refresh::refresh_parental)
                foreach ($changed as $changedId) {
                    $parentalEq = eqLogic::byLogicalId('parental_' . $changedId, 'Freebox_OS');
                    if (is_object($parentalEq)) {
                        cache::delete('Freebox_OS::parental_refresh::' . $parentalEq->getId()); // profil modifié : relu même s'il vient d'être lu
                        Free_Refresh::RefreshInformation($parentalEq->getId());
                        $parentalEq->refreshWidget();
                    }
                }
                break;
        }
        return null;
    }
    public static function update_network($logicalId, $logicalId_eq, $network)
    {
        switch ($logicalId) {
            case "search":
                Free_CreateEq::createEq($network, true);
                break;
            case "updateCron":
                // Recherche des équipements : cron ramené à 2 fois par heure maximum si le WebSocket LAN est disponible
                // (un cron déjà moins fréquent, choisi par l'utilisateur, est conservé)
                if (!in_array('LAN', Freebox_OS::getWebSocketTypes())) {
                    break;
                }
                $autorefresh = $logicalId_eq->getConfiguration('autorefresh', '*/5 * * * *');
                // Nombre d'exécutions sur une heure
                $runs = 0;
                try {
                    $cron = new Cron\CronExpression($autorefresh, new Cron\FieldFactory);
                    $date = new DateTime('today 00:00');
                    for ($i = 0; $i < 60; $i++) {
                        if ($cron->isDue($date)) {
                            $runs++;
                        }
                        $date->modify('+1 minute');
                    }
                } catch (Exception $e) {
                    $runs = 60; // expression invalide : remplacée
                }
                if ($runs > 2) {
                    $logicalId_eq->setConfiguration('autorefresh', '*/30 * * * *');
                    $logicalId_eq->save(true);
                    Free_API::log('Freebox_OS', 'debug', '│ ' . __('WebSocket actif : rafraîchissement espacé pour', __FILE__) . ' ' . $logicalId_eq->getName() . ' : ' . $autorefresh . ' ───▶︎ ' . '*/30 * * * *');
                }
                break;
        }
    }
    private static function update_parental($logicalId, $logicalId_eq, $Free_API, $_options, $_cmd)
    {
        $profileId = $logicalId_eq->getConfiguration('action');
        // Fenêtre des pauses planifiées (planning.parental.php) : données déjà contrôlées par l'ajax, retour de la box renvoyé
        switch ($logicalId) {
            case 'holidays':
                // Profil complet avec les nouveaux jours particuliers (vacances scolaires)
                return $Free_API->universal_put(null, 'universal_put', $profileId, null, 'network_control/', 'PUT', $_options['control']);
            case 'rule_add':
                return $Free_API->universal_put(null, 'universal_put', null, null, 'network_control/' . $profileId . '/rules/', 'POST', $_options['rule']);
            case 'rule_update':
                return $Free_API->universal_put(null, 'universal_put', $_options['rule_id'], null, 'network_control/' . $profileId . '/rules/', 'PUT', $_options['rule']);
            case 'rule_delete':
                return $Free_API->universal_put(null, 'universal_put', $_options['rule_id'], null, 'network_control/' . $profileId . '/rules/', 'DELETE', null);
            case 'profile_icon':
                // Image du profil : numéro 1 à 12 (images profile_01 à profile_12 de la box), envoyée avec le nom actuel du profil (PUT profile/{id})
                // Champ "icon" : celui renvoyé par la box (les exemples de l'API utilisent "url", ignoré par la box)
                $number = (int) ($_options['select'] ?? 0);
                if ($number >= 1 && $number <= 12) {
                    $data = array('icon' => sprintf('/resources/images/profile/profile_%02d.png', $number));
                    $current = $Free_API->universal_get('universalAPI', null, null, 'profile/' . $profileId, true, true, false);
                    if (is_array($current) && isset($current['name'])) {
                        $data['name'] = $current['name'];
                    }
                    $Free_API->universal_put(null, 'universal_put', $profileId, null, 'profile/', 'PUT', $data);
                }
                // Image de l'équipement mise à jour par le rafraîchissement d'UpdateAction (profile_icon de network_control)
                return null;
        }
        // Mode actuel du profil (commande info liée)
        $cmd = cmd::byid($_cmd->getvalue());
        $_status = is_object($cmd) ? $cmd->execCmd() : null;
        // Lecture du profil, modification du mode, puis renvoi du profil complet (la Freebox refuse un envoi partiel)
        $profile = $Free_API->universal_get('universalAPI', null, null, 'network_control/' . $profileId, true, true, false);
        if (is_array($profile) && isset($profile['profile_id'])) {
            if ($logicalId == 'denied') {
                $profile['override_until'] = 0;
                $profile['override'] = true;
                $profile['override_mode'] = 'denied';
            } elseif ($logicalId == 'tempDenied') {
                // Mode temporaire pendant la durée choisie : mode demandé par le widget (Autoriser / Bloquer), sinon inverse du mode actuel (scénarios)
                $mode = $_options['mode'] ?? '';
                $profile['override_until'] = time() + $_options['select'];
                $profile['override'] = true;
                $profile['override_mode'] = in_array($mode, array('allowed', 'denied'), true) ? $mode : (($_status == 'denied') ? 'allowed' : 'denied');
            } else {
                $profile['override'] = false;
            }
            $Free_API->universal_put(null, 'universal_put', $profileId, null, 'network_control/', 'PUT', $profile);
            // Chrono du widget : remis à zéro à chaque changement de mode, nouvelle heure de fin pour un mode temporaire
            $logicalId_eq->checkAndUpdateCmd('override_until', ($logicalId == 'tempDenied') ? $profile['override_until'] : 0);
        }
        // Rafraîchissement fait par UpdateAction après l'action (un seul)
        return null;
    }
    private static function update_player($logicalId, $logicalId_eq, $Free_API, $_options)
    {
        $ID_Player = $logicalId_eq->getlogicalId();
        $ID_Player = str_replace('player_', '', $ID_Player);
        $player_API_VERSION = $logicalId_eq->getConfiguration('player_API_VERSION');
        $_enabled = true;
        $_OFF = substr($logicalId, -3);
        if ($_OFF == "Off") {
            $_enabled = FALSE;
        }
        switch ($logicalId) {
            case "app":
                $option = array(
                    "url" =>  $_options['select']
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/open';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'POST', $option);
                break;
            case "channel":
                Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Choix de la Chaîne', __FILE__)) . ' : ' . $_options['slider']);
                $channel = 'tv:?channel=' . $_options['slider'];
                $option = array(
                    "url" =>  $channel
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/open';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'POST', $option);
                break;
            case "mediactrl":
                Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Choix du contrôle', __FILE__)) . ' : ' . $_options['select']);
                $option = array(
                    "cmd" =>  $_options['select']
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/mediactrl/';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'POST', $option);
                break;
            case 'muteOn':
            case 'muteOff':
                Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Mute', __FILE__)) . ' : ' . $_enabled);
                $option = array(
                    "mute" => $_enabled
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/volume/';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'PUT', $option);
                break;
            case "reboot":
                Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Redémarrer', __FILE__)));
                $option = null;
                $playerURL = '/api/' . $player_API_VERSION . '/system/reboot/';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'POST', $option);
                break;
            case "volume":
                Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Volume', __FILE__)) . ' : ' . $_options['slider']);
                $option = array(
                    "volume" => $_options['slider']
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/volume/';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'PUT', $option);
                break;
            case 'remote_key':
                // Touche de télécommande (flèches, OK, retour...) : Free_Remote (HTTP avec le code télécommande, sinon HID)
                Free_Remote::press($logicalId_eq, $_options['select'] ?? '');
                break;
            case "uuid":
                $channeluuid = 'tv:?channel.tv?' . $_options['select'];
                $option = array(
                    "url" =>  $channeluuid
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/open';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'POST', $option);
                break;
            default:
                // Aucune requête Freebox pour cette commande (l'ancien type "player_ID_ctrl" n'existait pas dans universal_put)
                Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('Commande Player non gérée', __FILE__)) . ' : ' . $logicalId);
                break;
        }
    }
    private static function update_phone($logicalId, $Free_API, $_eqLogic = null)
    {
        switch ($logicalId) {
            case "phone_dell_call":
                $Free_API->universal_put(null, 'universal_put', null, null, 'call/log/delete_all', 'POST', null);
                break;
            case "phone_read_call":
                $Free_API->universal_put(null, 'universal_put', null, null, 'call/log/mark_all_as_read', 'POST', null);
                break;
            case "voicemail_dell":
                $result = $Free_API->universal_get('universalAPI', null, null, 'call/voicemail', true, true, true);
                if (isset($result['success'])) {
                    if (isset($result['result'])) {
                        $cptAppel_Voicemail_nb = count($result['result']);
                        for ($k = 0; $k < $cptAppel_Voicemail_nb; $k++) {
                            $Free_API->universal_put(null, 'universal_put', $result['result'][$k]['id'], null, 'call/voicemail/', 'DELETE', null);
                        }
                    }
                }
                // Messagerie vidée : la box répond ensuite "internal_error" (valeurs gardées par le refresh), compteurs remis à zéro ici
                if (is_object($_eqLogic)) {
                    $_eqLogic->checkAndUpdateCmd('voicemail_nb', 0);
                    $_eqLogic->checkAndUpdateCmd('voicemail_list', '');
                    $_eqLogic->checkAndUpdateCmd('voicemail_list_new', '');
                }
                break;
            case 'voicemail_call':
                $result = $Free_API->universal_get('universalAPI', null, null, 'call/voicemail', true, true, true);
                if (isset($result['success'])) {
                    if (isset($result['result'])) {
                        $cptAppel_Voicemail_nb = count($result['result']);
                        for ($k = 0; $k < $cptAppel_Voicemail_nb; $k++) {
                            $option = array(
                                'read' => true,
                            );
                            $Free_API->universal_put(1, 'universal_put', $result['result'][$k]['id'], null, 'call/voicemail/', 'PUT', $option);
                        }
                    }
                }

                break;
        }
    }
    private static function update_system($logicalId, $Free_API, $_options)
    {
        $_enabled = true;
        $_OFF = substr($logicalId, -3);
        if ($_OFF == "Off") {
            $_enabled = FALSE;
        }
        switch ($logicalId) {
            case "reboot":
                $Free_API->universal_put(null, 'universal_put', null, null, 'system/reboot/', 'POST', null);
                break;
            case '4GOn':
            case '4GOff':
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'enabled', null, 'connection/aggregation');
                break;
            case 'avalaible':
                $Free_API->universal_put(null, 'universal_put', null, null, 'lang', 'POST', array('lang' => $_options['select']), null);
                break;
            case 'mode_planning':
            case 'use_planningOn':
            case 'use_planningOff':
            case 'planning':
                // Mode de veille (standby/config, Système > Mode de veille de Freebox OS) : configuration complète relue puis renvoyée, seul le réglage demandé change
                // Type de mise en veille modifiable même si la planification est désactivée ; "off" de la liste = désactiver la planification
                $config = $Free_API->universal_get('universalAPI', null, null, 'standby/config', true, true, false);
                if (!is_array($config) || !isset($config['mapping'])) {
                    Free_API::log('Freebox_OS', 'error', __('Mode de veille indisponible sur la box', __FILE__));
                    return false;
                }
                if ($logicalId == 'mode_planning') {
                    if ($_options['select'] === 'off') {
                        $config['use_planning'] = false;
                    } else {
                        $config['planning_mode'] = $_options['select'];
                    }
                } elseif ($logicalId == 'planning') {
                    // Grille de la fenêtre ("on" = box active, "off" = en veille) : true = planification en vigueur (veille)
                    $config['mapping'] = array_map(function ($_slot) {
                        return $_slot === 'off';
                    }, $_options['mapping']);
                } else {
                    $config['use_planning'] = ($logicalId == 'use_planningOn');
                }
                return $Free_API->universal_put(null, 'universal_put', null, null, 'standby/config/', 'PUT', $config);
        }
        return null;
    }
    private static function update_VM($logicalId, $logicalId_eq, $Free_API)
    {
        // Démarrer / arrêt propre (ACPI) / arrêt forcé / redémarrer la VM : POST vm/<id>/<start|powerbutton|stop|restart>
        $Free_API->universal_put(null, 'universal_put', null, null, 'vm/' . $logicalId_eq->getConfiguration('action') . '/' . $logicalId, 'POST', null);
    }
    // Adresses MAC du Jeedom (format macKey) : interfaces locales et appareil de la box ayant l'IP du Jeedom (lan/browser/pub)
    private static function jeedomMacs($Free_API)
    {
        $macs = array();
        foreach ((array) glob('/sys/class/net/*/address') as $file) {
            if (basename(dirname($file)) === 'lo') continue;
            $mac = Free_Refresh::macKey(@file_get_contents($file));
            if ($mac !== '' && $mac !== '000000000000') $macs[$mac] = $mac;
        }
        $ips = array_filter(array_merge(array((string) network::getNetworkAccess('internal', 'ip')), preg_split('/\s+/', trim((string) shell_exec('hostname -I 2>/dev/null')))));
        $hosts = $Free_API->universal_get('universalAPI', null, null, 'lan/browser/pub/', true, true, true);
        $found = array();
        foreach ((array) ($hosts['result'] ?? array()) as $host) {
            $mac = Free_Refresh::macKey($host['l2ident']['id'] ?? '');
            if ($mac === '') continue;
            $match = isset($macs[$mac]);
            foreach ((array) ($host['l3connectivities'] ?? array()) as $l3) {
                if (in_array((string) ($l3['addr'] ?? ''), $ips, true)) $match = true;
            }
            if ($match) $found[$mac] = $mac;
        }
        // Seules les adresses connues de la box comptent (une interface locale absente du réseau de la box ne prouve rien)
        return array_values($found);
    }
    // Contrôle avant activation du filtrage MAC : adresse MAC du Jeedom trouvée, dans la liste blanche (mode liste blanche) ou absente de la liste noire (mode liste noire)
    private static function macFilterSafe($_mode, $Free_API)
    {
        $jeedomMacs = Free_Update::jeedomMacs($Free_API);
        if (empty($jeedomMacs)) {
            Free_API::log('Freebox_OS', 'error', (__('Filtrage MAC non activé : adresse MAC du Jeedom introuvable sur la Freebox', __FILE__)));
            return false;
        }
        $entries = $Free_API->universal_get('universalAPI', null, null, 'wifi/mac_filter/', true, true, true);
        if ($entries === null) {
            $entries = array('success' => true, 'result' => array());
        }
        if (!is_array($entries) || empty($entries['success'])) {
            Free_API::log('Freebox_OS', 'error', (__('Filtrage MAC non activé : impossible de lire les listes du filtrage MAC', __FILE__)));
            return false;
        }
        $inList = false;
        foreach ((array) ($entries['result'] ?? array()) as $entry) {
            if (($entry['type'] ?? '') === $_mode && in_array(Free_Refresh::macKey($entry['mac'] ?? ''), $jeedomMacs, true)) $inList = true;
        }
        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Adresse MAC du Jeedom', __FILE__)) . ' ::/fg: ' . implode(', ', $jeedomMacs));
        if ($_mode === 'whitelist' && !$inList) {
            Free_API::log('Freebox_OS', 'error', (__('Filtrage MAC non activé : le Jeedom n\'est pas dans la liste blanche', __FILE__)) . ' (' . implode(', ', $jeedomMacs) . ')');
            return false;
        }
        if ($_mode === 'blacklist' && $inList) {
            Free_API::log('Freebox_OS', 'error', (__('Filtrage MAC non activé : le Jeedom est dans la liste noire', __FILE__)) . ' (' . implode(', ', $jeedomMacs) . ')');
            return false;
        }
        return true;
    }
    private static function update_wifi($logicalId, $Free_API, $_options)
    {
        $value = false;
        if ($logicalId != 'refresh') {
            switch ($logicalId) {
                case 'mode_mac_filter':
                    // Mode du filtrage MAC (disabled / whitelist / blacklist) : un filtre n'est activé que si le Jeedom ne risque pas d'être coupé
                    $mode = (string) ($_options['select'] ?? '');
                    if (!in_array($mode, array('disabled', 'whitelist', 'blacklist'), true)) {
                        Free_API::log('Freebox_OS', 'error', (__('Filtrage MAC : mode inconnu', __FILE__)) . ' : ' . $mode);
                        break;
                    }
                    if ($mode !== 'disabled' && !Free_Update::macFilterSafe($mode, $Free_API)) {
                        break;
                    }
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mode de filtrage MAC', __FILE__)) . ' ::/fg: ' . $mode);
                    $Free_API->universal_put(null, 'universal_put', null, null, 'wifi/config', 'PUT', array('mac_filter_state' => $mode));
                    break;
                case 'use_planningOn':
                case 'use_planningOff':
                case 'planning':
                    // Planification du Wifi : ancienne API wifi/planning (box sans mode de veille ; sinon équipement Système, update_system)
                    if ($logicalId == 'planning') {
                        return $Free_API->universal_put(null, 'universal_put', null, null, 'wifi/planning/', 'PUT', array('mapping' => $_options['mapping']));
                    }
                    return $Free_API->universal_put(null, 'universal_put', null, null, 'wifi/planning/', 'PUT', array('use_planning' => ($logicalId == 'use_planningOn')));
                case 'wifiStatutOn':
                case 'wifiStatutOff':
                case 'power_savingOn':
                case 'power_savingOff':
                    if ($logicalId == 'wifiStatutOn' || $logicalId == 'wifiStatutOff') {
                        $param = 'enabled';
                    } else {
                        $param = 'power_saving';
                    }
                    if ($logicalId == 'wifiStatutOn' || $logicalId == 'power_savingOn') {
                        $value = true;
                    }
                    $option = array(
                        $param =>  $value
                    );
                    $Free_API->universal_put(1, 'universal_put', null, null, 'wifi/config', 'PUT', $option);
                    break;
                case 'wifiSessionWPSOff':
                case 'wifiWPSOff':
                    // Fermeture de toutes les sessions WPS ouvertes (l'id de session n'est pas connu)
                    $Free_API->universal_put(null, 'universal_put', null, null, 'wifi/wps/sessions/', 'DELETE', null);
                    break;
                case 'wifiRestart':
                    // Redémarrage de chaque carte Wifi par la box (wifi/ap/{id}/restart : comme désactiver puis réactiver ses réseaux)
                    $cards = $Free_API->universal_get('universalAPI', null, null, 'wifi/ap', true, true, true);
                    foreach ((array) ($cards['result'] ?? array()) as $card) {
                        if (!isset($card['id'])) continue;
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Redémarrage de la carte Wifi', __FILE__)) . ' ::/fg: ' . ($card['name'] ?? '') . ' (Id : ' . $card['id'] . ')');
                        $Free_API->universal_put(null, 'universal_put', null, null, 'wifi/ap/' . $card['id'] . '/restart', 'POST', null);
                    }
                    break;
                case 'mode_steering_level':
                    $option = array(
                        "steering_level" =>  $_options['select']
                    );
                    $Free_API->universal_put(null, 'universal_put', null, null, 'wifi/steering/config', 'PUT', $option);
                    break;
                default:
                    $Free_API->universal_put(null, 'universal_put', null, null, 'wifi/wps/start/', 'POST', array('bssid' => $logicalId));
                    break;
            }
        }
        return null;
    }

    private static function update_default($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $logicalId_conf)
    {
        switch ($logicalId_type) {
            case 'slider':
                $_slider = (int) $_options['slider'];
                if ($_cmd->getConfiguration('invertslide') == 1) {
                    Free_API::log('Freebox_OS', 'debug', '│ :fg-info:' . (__('Option État inverser curseur Active', __FILE__)) . ':/fg:');
                    $_maxvalueRAW = $_cmd->getConfiguration('maxValue');
                    $_maxvalue = (int) $_cmd->getConfiguration('maxValue');
                    $_minvalue = (int) $_cmd->getConfiguration('minValue');
                    //if (empty($_maxvalueRAW) && empty($_minvalueRAW)) {
                    if ($_maxvalueRAW === null || $_maxvalueRAW === '') {
                        Free_API::log('Freebox_OS', 'ERROR', (__('Les valeurs maxi et mini de la commande ne doivent pas être vides', __FILE__)) . ' : ' . (__('Max', __FILE__)) . ' = ' . $_maxvalue  . ' / ' . (__('Min', __FILE__)) . ' = ' . $_minvalue);
                        $parametre['value'] = $_slider;
                    } else {
                        Free_API::log('Freebox_OS', 'Debug', '│ :fg-info:' . (__('Les valeurs', __FILE__)) . ' : ' . (__('Max', __FILE__)) . ' =:/fg: ' . $_maxvalue  . ' / :fg-info:' . (__('Min', __FILE__)) . ' =:/fg: ' . $_minvalue);
                        $parametre['value'] = ($_maxvalue - $_minvalue) - $_slider;
                    }
                    /*if ($_options['slider'] === $_cmd->getConfiguration('maxValue')) {
                        $parametre['value'] = $_cmd->getConfiguration('minValue');
                    } else if ($_options['slider'] === $_cmd->getConfiguration('minValue')) {
                        $parametre['value'] = $_cmd->getConfiguration('maxValue');
                    } else {
                        $parametre['value'] = ($_cmd->getConfiguration('maxValue') - $_cmd->getConfiguration('minValue')) - $_options['slider'];
                    }*/
                    //$parametre['value'] = ($_cmd->getConfiguration('maxValue') - $_cmd->getConfiguration('minValue')) - $_options['slider'];
                } else {
                    $parametre['value'] = $_slider;
                }
                $parametre['value_type'] = 'int';

                $action = $logicalId_eq->getConfiguration('action');
                $type = $logicalId_eq->getConfiguration('type');
                Free_API::log('Freebox_OS', 'debug', '───▶︎ :fg-success:' . (__('Type', __FILE__)) . ' ::/fg: ' . $type . ' -- :fg-success:' . (__('Action', __FILE__)) . ' ::/fg: ' . $action . ' -- :fg-success:' . (__('Valeur type', __FILE__)) . ' ::/fg: ' . $parametre['value_type'] . ' -- :fg-success:' . (__('État Option Inverser', __FILE__)) . '  ::/fg: ' . $_cmd->getConfiguration('invertslide') . ' -- :fg-success:' . (__('Valeur', __FILE__)) . '  ::/fg: ' . $parametre['value'] . ' -- :fg-success:' . (__('Valeur slider', __FILE__)) . ' ::/fg: ' . $_options['slider']);
                if ($action == 'intensity_picker' || $action == 'color_picker') {
                    // $cmd = cmd::byid($_cmd->getConfiguration('binaryID'));
                    /*if ($cmd !== false) {
                        if ($cmd->execCmd() == 0) {
                            $_execute = 0;
                            Free_API::log('Freebox_OS', 'debug', '│ Pas d\'action car l\'équipement est éteint');
                        }
                    }*/
                }
                break;
            case 'color':
                $parametre['value'] = Free_Refresh::light_hex_to_hs($_options['color'] ?? '');
                $parametre['value_type'] = 'int';
                if ($parametre['value'] === null) {
                    Free_API::log('Freebox_OS', 'error', (__('Couleur invalide', __FILE__)) . ' : ' . ($_options['color'] ?? ''));
                    return;
                }
                Free_API::log('Freebox_OS', 'debug', '───▶︎ :fg-success:' . (__('Couleur', __FILE__)) . ' ::/fg: ' . $_options['color'] . ' -- :fg-success:' . (__('Valeur envoyée à la Box', __FILE__)) . ' ::/fg: ' . $parametre['value']);
                break;
            case 'message':
                $parametre['value'] = $_options['message'];
                $parametre['value_type'] = 'void';
                break;
            case 'select':
                $parametre['value'] = $_options['select'];
                $parametre['value_type'] = 'void';
                break;
            default:
                $parametre['value_type'] = 'bool';
                if ($logicalId_conf >= 0 && (stripos($logicalId, 'PB_On') !== FALSE || stripos($logicalId, 'PB_Off') !== FALSE)) {
                    if (stripos($logicalId, 'PB_On')  !== false) {
                        $parametre['value'] = true;
                        $logicalId_conf = substr($logicalId, 5);
                    } else {
                        $parametre['value'] = false;
                        $logicalId_conf = substr($logicalId, 6);
                    }
                    //Free_API::log('Freebox_OS', 'debug', '│ Récupération ID : ' . $logicalId_conf);
                    Free_API::log('Freebox_OS', 'debug', '│ ' . (__('Paramétrage spécifique BP ON/OFF', __FILE__)) . ' (' . $logicalId . ' avec Id ' . $logicalId_conf . ') : ' . $parametre['value']);
                    $logicalId = $logicalId_conf;
                } else {
                    if (stripos($logicalId, 'PB_UP') !== false || stripos($logicalId, 'PB_DOWN') !== false) {
                        $parametre['value_type'] = 'void';
                        if (stripos($logicalId, 'PB_UP') !== false) {
                            $parametre['value'] = true;
                            $logicalId_conf = substr($logicalId, 5);
                        } else {
                            $parametre['value'] = false;
                            $logicalId_conf = substr($logicalId, 7);
                        }
                        Free_API::log('Freebox_OS', 'debug', '│ ' . (__('Paramétrage spécifique BP UP/DOWN ', __FILE__)) . ' (' . $logicalId . ' ' . (__('Récupération ID', __FILE__)) . ' ' . (__('avec ID', __FILE__)) . $logicalId_conf . $logicalId_conf . ') : ' . $parametre['value']);
                        $logicalId = $logicalId_conf;
                    } else {
                        $parametre['value'] = true;
                        $Listener = cmd::byId(str_replace('#', '', $_cmd->getValue()));

                        if (is_object($Listener)) {
                            $parametre['value'] = $Listener->execCmd();
                        }
                        if ($_cmd->getConfiguration('invertslide')) {
                            $parametre['value'] = !$parametre['value'];
                        }
                    }
                }
                break;
        }
        if ($logicalId != 'refresh') {
            sleep(2);
            //if ($_execute == 1)  
            $Free_API->universal_put($parametre, 'set_tiles', $logicalId, $logicalId_eq->getLogicalId(), null);
        }
    }
}
