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
    public static function UpdateAction($logicalId, $logicalId_type, $logicalId_name, $logicalId_value, $logicalId_conf, $logicalId_eq, $_options, $_cmd)
    {
        if ($logicalId != 'refresh' && $logicalId != 'WakeonLAN') {
            //log::add('Freebox_OS', 'debug', '┌───────── Update commande ');
            //log::add('Freebox_OS', 'debug', '│ Connexion sur la freebox pour mise à jour de : ' . $logicalId_name);
        }
        $Free_API = new Free_API();
        $API_version = config::byKey('FREEBOX_API', 'Freebox_OS');

        if ($logicalId_eq->getconfiguration('type') == 'parental' || $logicalId_eq->getConfiguration('type') == 'player'  || $logicalId_eq->getConfiguration('type') == 'freeplug' || $logicalId_eq->getConfiguration('type') == 'VM') {
            $update = $logicalId_eq->getconfiguration('type');
        } else {
            $update = $logicalId_eq->getLogicalId();
        }
        switch ($update) {
            case 'airmedia':
                if ($logicalId != 'refresh') {
                    Free_Update::update_airmedia($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $logicalId_value);
                }
                if ($logicalId != 'media' && $logicalId != 'password') {
                    Free_Refresh::RefreshInformation($logicalId_eq->getId());
                    log::add('Freebox_OS', 'debug', '└─────────');
                }
                break;
            case 'connexion':
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'disk':
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'downloads':
                Free_Update::update_download($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options);
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'freeplug':
                if ($logicalId != 'refresh') {
                    Free_Update::update_freeplug($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $update);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'LCD':
                if ($logicalId != 'refresh') {
                    Free_Update::update_LCD($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'homeadapters':
                if ($logicalId != 'refresh') {
                    Free_Update::update_homeadapters($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $update);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'parental':
                if ($logicalId != 'refresh') {
                    Free_Update::update_parental($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $update);
                }
                cache::delete('Freebox_OS::parental_refresh::' . $logicalId_eq->getId()); // action ou « Rafraîchir » : profil relu
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'phone':
                Free_Update::update_phone($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options);
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'player':
                if ($logicalId != 'refresh') {
                    Free_Update::update_player($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $update);
                }
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'management':
                $typerefresh = Free_Update::update_management($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options);
                if ($logicalId == 'start' || $logicalId == 'refresh') {
                    // « Modifier Appareil » ou « Rafraîchir » : listes, IP fixes et profils parentaux relus, widget redessiné
                    Free_Refresh::RefreshInformation($logicalId_eq->getId(), $typerefresh);
                }
                if ($typerefresh === '_UPDATE') {
                    $typerefresh = null;
                    Free_Refresh::RefreshInformation($logicalId_eq->getId());
                }
                break;
            case 'netshare':
                Free_Update::update_netshare($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options);
                Free_Refresh::RefreshInformation($logicalId_eq->getId());
                break;
            case 'network':
            case 'networkwifiguest':
                if ($logicalId != 'refresh') {
                    Free_Update::update_network($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $update);
                }
                // A supprimer lors de la prochaine mise a jour
                if ($logicalId != 'WakeonLAN') {
                    Free_Refresh::RefreshInformation($logicalId_eq->getId());
                }
                break;
            case 'system':
                Free_Update::update_system($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options);
                if ($logicalId != 'reboot') {
                    Free_Refresh::RefreshInformation($logicalId_eq->getId());
                }
                break;
            case 'VM':
                if ($logicalId != 'refresh') {
                    Free_Update::update_VM($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $update);
                }
                break;
            case 'wifi':
                if ($logicalId != 'refresh') {
                    Free_Update::update_wifi($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options);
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
    }

    private static function update_airmedia($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $logicalId_value)
    {
        $logicalinfo = Freebox_OS::getlogicalinfo();
        //$result = $Free_API->universal_get('universalAPI', null, null, 'airmedia/receivers', true, true, null);

        foreach ($logicalId_eq->getCmd('info') as $Cmd) {
            if (is_object($Cmd)) {
                if ($Cmd->getLogicalId() == 'receivers_info') {
                    if ($logicalId == 'receivers') {
                        $logicalId_eq->checkAndUpdateCmd($Cmd->getLogicalId(), $_options['select']);
                        //log::add('Freebox_OS', 'debug', '│ Airmedia Player choisi : ' . $_options['select']);
                    }
                    $receivers_value = $Cmd->execCmd();
                } else if ($Cmd->getLogicalId() == "media_type_info") {
                    if ($logicalId == 'media_type') {
                        $logicalId_eq->checkAndUpdateCmd($Cmd->getLogicalId(), $_options['select']);
                        //log::add('Freebox_OS', 'debug', '│ Type de média choisi : ' . $_options['select']);
                    }
                    $media_type_value = $Cmd->execCmd();
                } else if ($Cmd->getLogicalId() == "media_info") {
                    if ($logicalId == 'media') {
                        $logicalId_eq->checkAndUpdateCmd($Cmd->getLogicalId(), $_options['message']);
                        //log::add('Freebox_OS', 'debug', '│ URL choisi : ' . $_options['message']);
                    }
                    $media_value = $Cmd->execCmd();
                } else if ($Cmd->getLogicalId() == "password_info") {
                    if ($logicalId == 'password') {
                        $logicalId_eq->checkAndUpdateCmd($Cmd->getLogicalId(), $_options['message']);
                        //log::add('Freebox_OS', 'debug', '│ Mot de passe choisi : ' . $_options['message']);
                    }
                    $password_value = $Cmd->execCmd();
                }
            }
        }
        if ($logicalId == 'start' || $logicalId == 'stop') {
            $Parameter["media_type"] =  $media_type_value;
            $Parameter["media"] = $media_value;
            $Parameter["password"] = $password_value;
            $Parameter["action"] = $logicalId;
            log::add('Freebox_OS', 'debug', '│ ' . (__('Player', __FILE__)) . ' : ' . $receivers_value . ' -- ' . (__('Média type', __FILE__)) . ' : ' . $media_type_value . ' -- ' . (__('Média', __FILE__)) . ' : ' . $media_value . ' -- ' . (__('Mot de Passe', __FILE__)) . ' : ' . $password_value . ' -- Action : ' . $logicalId);
            if ($media_type_value == NULL || $receivers_value == NULL) {
                log::add('Freebox_OS', 'error', '[AirPlay] ' . (__('Impossible d\'envoyer la demande, les paramètres sont incomplets Player', __FILE__)) . ' : ' . $receivers_value . '-- Media type : ' . $media_type_value . ' -- Media : ' . $media_value);
                return;
            }
            if ($media_value == NULL && $logicalId == 'start') {
                log::add('Freebox_OS', 'error', '[AirPlay] ' . (__('Impossible d\'envoyer la demande, Pas de média', __FILE__)) . ' : '  . $media_value);
                return;
            }
            $Free_API->universal_put($Parameter, 'universal_put', null, null, 'airmedia/receivers/' . $receivers_value  . '/', 'POST', $Parameter);
        }
    }

    private static function update_download($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options)
    {
        $result = $Free_API->universal_get('universalAPI', null, null, 'downloads/stats');
        if ($result != false) {
            switch ($logicalId) {
                case "stop_dl":
                    $Free_API->downloads_put(0);
                    break;
                case "start_dl":
                    $Free_API->downloads_put(1);
                    break;
            }
        }
        if ($result != false) {
            switch ($logicalId) {
                case 'mode_download':
                    if ($_options['select'] == 'slow_planning' || $_options['select'] == 'normal_planning' || $_options['select'] == 'hibernate_planning') {
                        $parametre = true;
                    } else {
                        $parametre = false;
                    };
                    $option = array(
                        "throttling" => $_options['select'],
                        "is_scheduled" => $parametre
                    );
                    $Free_API->universal_put($_options['select'], 'universal_put', null, null, 'downloads/throttling', 'PUT', $option);
                    break;
            }
        }
    }
    private static function update_homeadapters($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options)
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
        log::add('Freebox_OS', 'debug', '│ ' . (__('Récupération ID', __FILE__)) . ' : ' . $ID_logicalID);
        $Free_API->universal_put('default', 'universal_put', $ID_logicalID, null, 'home/adapters/', 'PUT', $option);
    }
    private static function update_freeplug($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options)
    {
        $Free_API->universal_put(null, 'universal_put', null, null, 'freeplug/' . $logicalId_eq->getLogicalId() . '/' . $logicalId, 'POST', null);
    }
    private static function update_LCD($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd)
    {
        $_enabled = true;
        $_OFF = substr($logicalId, -3);
        $_ON = substr($logicalId, -2);
        if ($_OFF == "Off") {
            $_enabled = FALSE;
            $param = substr($logicalId, 0, -3);
            // log::add('Freebox_OS', 'debug', '│' . (__('Récupération du nom de la commande', __FILE__)) . ' : '  . $param);
        } else if ($_ON == "On") {
            $param = substr($logicalId, 0, -2);
            // log::add('Freebox_OS', 'debug', '│' . (__('Récupération du nom de la commande', __FILE__)) . ' : '  . $param);
        }
        switch ($logicalId) {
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
    }
    private static function update_netshare($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options)
    {
        $_enabled = true;
        $_OFF = substr($logicalId, -3);
        $_ON = substr($logicalId, -2);
        if ($_OFF == "Off") {
            $_enabled = FALSE;
            $param = substr($logicalId, 0, -3);
            //log::add('Freebox_OS', 'debug', '│' . (__('Récupération du nom de la commande', __FILE__)) . ' : '  . $param);
        } else if ($_ON == "On") {
            $param = substr($logicalId, 0, -2);
            //log::add('Freebox_OS', 'debug', '│' . (__('Récupération du nom de la commande', __FILE__)) . ' : '  . $param);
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
            case 'tftp_enabledToggle':
                // Serveur TFTP : "ON OFF" envoie l'inverse de l'état actuel (PUT tftp/config {"enabled": true|false})
                $stateCmd = $logicalId_eq->getCmd('info', 'tftp_enabled');
                $_enabled = !(is_object($stateCmd) && (bool) $stateCmd->execCmd());
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'enabled', null, 'tftp/config');
                break;
            case 'server_type_select': // Icône finder (type de serveur AFP)
                if ((string) ($_options['select'] ?? '') !== '') {
                    $Free_API->universal_put($_options['select'], 'universalAPI', null, null, 'server_type', null, 'netshare/afp');
                }
                break;
        }
    }
    private static function update_management($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options)
    {
        // Options DHCP : « Basculer » envoie l'inverse de l'état actuel (sticky_assign, always_broadcast, ignore_out_of_range_hint)
        if (substr($logicalId, -6) === 'Toggle') {
            $dhcpOption = substr($logicalId, 0, -6);
            $stateCmd = $logicalId_eq->getCmd('info', $dhcpOption);
            $enabled = !(is_object($stateCmd) && (bool) $stateCmd->execCmd());
            log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Basculer', __FILE__)) . ' ::/fg: ' . $dhcpOption . ' ───▶︎ ' . ($enabled ? 1 : 0));
            $Free_API->universal_put($enabled, 'universalAPI', null, null, $dhcpOption, null, 'dhcp/config/');
            return '_UPDATE';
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
            // Choix mémorisé seulement (24 h) : l'action est faite par « Modifier Appareil » (start)
            list($key, $optionName) = $actions[$logicalId];
            $choices[$key] = trim((string) ($_options[$optionName] ?? ''));
            cache::set($cacheKey, $choices, 86400);
            log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Choix mémorisé', __FILE__)) . ' ::/fg: ' . $key . ' = ' . $choices[$key]);
            return null;
        }

        // « Modifier Appareil » : lecture puis effacement des choix (ils ne servent qu'une fois)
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
        $mac = strtoupper(substr($host, -17)); // adresse MAC seule (17 derniers caractères de l'id « ether-xx:xx:… »)
        log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Méthode', __FILE__)) . ' ::/fg: ' . $method . ' -- ' . (__('Appareil', __FILE__)) . ' : ' . $host . ' -- IP : ' . $ip . ' -- ' . (__('Nom', __FILE__)) . ' : ' . $name . ' -- ' . (__('Type', __FILE__)) . ' : ' . $hostType . ' -- ' . (__('Commentaire', __FILE__)) . ' : ' . $comment . ' -- ' . (__('Contrôle parental', __FILE__)) . ' : ' . $profileId . ' -- ' . (__('Filtrage MAC', __FILE__)) . ' : ' . $macFilter);
        if ($method === '') {
            log::add('Freebox_OS', 'error', (__('Gestion réseau : Aucune modification choisie', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
            return null;
        }
        if ($host === '' || $host === '0') {
            log::add('Freebox_OS', 'error', (__('Gestion réseau : Adresse mac vide', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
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
                log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('du type d\'équipement', __FILE__)) . ' : ' . $hostType);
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
                    log::add('Freebox_OS', 'error', (__('Gestion réseau : Les données sont incomplètes', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
                    return null;
                }
                log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('du Nom ou du type d\'équipement', __FILE__)) . ' : ' . $name . ' / ' . $hostType);
                $put($browser, $host, 'PUT', array('id' => $host, 'primary_name' => $name, 'host_type' => $hostType));
                if ($method === 'DEVICE') {
                    break;
                }
                // IP_DEVICE : suite avec l'IP fixe
            case 'LEASE': // IP fixe : ajout, modification ou suppression (« none » : aucune IP fixe)
            case 'POST': // Anciennes méthodes (scénarios) : ajouter / modifier l'IP fixe
            case 'PUT':
                // Suppression de l'IP fixe
                if ($method === 'LEASE' && $ip === 'none') {
                    $lease = $Free_API->universal_get('universalAPI', null, null, 'dhcp/static_lease/' . $mac, true, true, false);
                    if (!is_array($lease) || !isset($lease['mac'])) {
                        log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('L\'équipement n\'a pas d\'adresse IP affecté', __FILE__)) . ' ::/fg: ' . $mac);
                        break;
                    }
                    log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Suppression de l\'IP fixe', __FILE__)) . ' ::/fg: ' . $lease['ip']);
                    $put('dhcp/static_lease/' . $mac, null, 'DELETE', null);
                    break;
                }
                // IP vide avec un type choisi : seul le type est modifié (déjà fait plus haut)
                if ($ip === '' && $hostType !== '') {
                    break;
                }
                if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    log::add('Freebox_OS', 'error', (__('Gestion réseau : IP ou adresse mac vide', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
                    break;
                }
                // Bail existant : modification (commentaire conservé s'il n'est pas choisi), sinon création
                $lease = $Free_API->universal_get('universalAPI', null, null, 'dhcp/static_lease/' . $mac, true, true, false);
                if (is_array($lease) && isset($lease['mac'])) {
                    if ($lease['ip'] === $ip && ($comment === '' || $comment === (string) ($lease['comment'] ?? ''))) {
                        // Rien à changer : pas d'envoi
                        log::add('Freebox_OS', 'debug', ':fg-warning:' . (__('L\'équipement a déjà la même adresse IP affecté', __FILE__)) . ':/fg: : ' . $ip);
                        break;
                    } elseif ($lease['ip'] === $ip) {
                        log::add('Freebox_OS', 'debug', ':fg-warning:' . (__('L\'équipement a déjà la même adresse IP affecté', __FILE__)) . ':/fg: : ' . $ip);
                    } else {
                        log::add('Freebox_OS', 'debug', ':fg-warning:' . (__('L\'équipement a déjà une adresse IP affecté', __FILE__)) . ':/fg: : ' . $lease['ip']);
                    }
                    log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('l\'IP et du commentaires', __FILE__)) . ' : ' . $ip);
                    $put('dhcp/static_lease/' . $mac, null, 'PUT', array('ip' => $ip, 'comment' => ($comment !== '') ? $comment : (string) ($lease['comment'] ?? '')));
                } else {
                    log::add('Freebox_OS', 'debug', ':fg-warning:' . (__('L\'équipement n\'a pas d\'adresse IP affecté', __FILE__)) . ':/fg: ' . $mac);
                    $put('dhcp/static_lease/', null, 'POST', array('mac' => $mac, 'ip' => $ip, 'comment' => $comment));
                }
                break;
            case 'DELETE': // Ancienne méthode (scénarios) : supprimer l'IP fixe
                $put('dhcp/static_lease/' . $mac, null, 'DELETE', null);
                break;
            case 'MAC_FILTER': // Filtrage MAC : ajout, changement de liste (une seule liste par appareil) ou suppression (« none » : aucune liste)
                $lists = array('whitelist' => __('Liste blanche', __FILE__), 'blacklist' => __('Liste noire', __FILE__));
                if ($macFilter !== 'none' && !isset($lists[$macFilter])) {
                    log::add('Freebox_OS', 'error', (__('Gestion réseau : Liste du filtrage MAC non choisie', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
                    break;
                }
                $entries = $Free_API->universal_get('universalAPI', null, null, 'wifi/mac_filter/', true, true, false);
                if ($entries !== null && !is_array($entries)) {
                    log::add('Freebox_OS', 'error', (__('Gestion réseau : Impossible de lire le filtrage MAC', __FILE__)));
                    break;
                }
                // Entrées de l'appareil (id « MAC-type ») : celle de la liste choisie et celles des autres listes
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
                    log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareil dans aucune liste du filtrage MAC', __FILE__)) . ' ::/fg: ' . $mac);
                    break;
                }
                // Une seule liste par appareil : retrait des autres listes (suppression, ou avant l'ajout à la nouvelle liste)
                foreach ($others as $entry) {
                    log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Retrait de l\'appareil de la liste', __FILE__)) . ' ::/fg: ' . ($lists[$entry['type'] ?? ''] ?? ($entry['type'] ?? '')));
                    $put('wifi/mac_filter/', $entry['id'], 'DELETE', null);
                }
                if ($macFilter !== 'none') {
                    if ($current === null) {
                        log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Ajout de l\'appareil à la liste', __FILE__)) . ' ::/fg: ' . $lists[$macFilter]);
                        $put('wifi/mac_filter/', null, 'POST', array('mac' => $mac, 'type' => $macFilter, 'comment' => $comment));
                    } elseif ((string) ($current['comment'] ?? '') !== $comment) {
                        // Déjà dans la liste : mise à jour du commentaire seul
                        log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour du commentaire de la liste', __FILE__)) . ' ::/fg: ' . $lists[$macFilter]);
                        $put('wifi/mac_filter/', $current['id'], 'PUT', array('comment' => $comment));
                    } else {
                        log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareil déjà dans la liste', __FILE__)) . ' ::/fg: ' . $lists[$macFilter]);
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
            case 'PROFILE': // Contrôle parental : ajout, changement de profil (un seul profil par appareil) ou suppression (« none » : aucun profil)
                $remove = ($profileId === 'none');
                if ($profileId === '') {
                    log::add('Freebox_OS', 'error', (__('Gestion réseau : Adresse mac ou profil vide', __FILE__)) . ' ───▶︎ ' . (__('Impossible de continuer', __FILE__)));
                    break;
                }
                $profiles = $Free_API->universal_get('universalAPI', null, null, 'network_control', true, true, false);
                if (!is_array($profiles)) {
                    log::add('Freebox_OS', 'error', (__('Gestion réseau : Impossible de lire les profils du contrôle parental', __FILE__)));
                    break;
                }
                // Liste des appareils d'un profil remplacée : la Freebox refuse un envoi partiel, le profil complet est relu puis renvoyé
                $setMacs = function ($_profileId, $_macs) use ($Free_API, $put) {
                    $full = $Free_API->universal_get('universalAPI', null, null, 'network_control/' . $_profileId, true, true, false);
                    if (!is_array($full) || !isset($full['profile_id'])) {
                        log::add('Freebox_OS', 'error', (__('Gestion réseau : Impossible de lire les profils du contrôle parental', __FILE__)) . ' : ' . $_profileId);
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
                    log::add('Freebox_OS', 'error', (__('Gestion réseau : Profil du contrôle parental introuvable', __FILE__)) . ' : ' . $profileId);
                    break;
                }
                if ($remove && empty($others)) {
                    log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareil associé à aucun profil', __FILE__)) . ' ::/fg: ' . $mac);
                    break;
                }
                if (!$remove && $target['present']) {
                    log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareil déjà associé au profil', __FILE__)) . ' ::/fg: ' . $target['name']);
                    break;
                }
                $changed = array();
                // Un appareil n'appartient qu'à un profil : retrait de son profil actuel (suppression, ou avant l'ajout au nouveau profil)
                foreach ($others as $other) {
                    log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Retrait de l\'appareil du profil', __FILE__)) . ' ::/fg: ' . $other['name']);
                    if ($setMacs($other['id'], $other['macs'])) {
                        $changed[] = $other['id'];
                    }
                }
                if (!$remove) {
                    $target['macs'][] = $mac;
                    log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Ajout de l\'appareil au profil', __FILE__)) . ' ::/fg: ' . $target['name']);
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
    private static function update_network($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $network)
    {
        $option = null;
        switch ($logicalId) {
            case "search":
                Free_CreateEq::createEq($network, true);
                break;
            case "WakeonLAN":
                // Commande a supprimer
                log::add('Freebox_OS', 'ERROR', '│ ' . (__('METHODE OBSOLETE => MERCI DE REGARDER LA DOCUMENTATION', __FILE__)));
                if ($_options['mac_address'] == null) {
                    log::add('Freebox_OS', 'error', (__('Adresse mac vide', __FILE__)));
                    break;
                }
                $option = array(
                    "mac" => $_options['mac_address'],
                    "password" => $_options['password']
                );
                $Free_API->universal_put(null, 'universal_put', $_options['mac_address'], null, 'lan/wol/pub/', null, $option);
                break;
            case "add_del_mac":
                // Commande a supprimer
                log::add('Freebox_OS', 'ERROR', '│ ' . (__('METHODE OBSOLETE => MERCI DE REGARDER LA DOCUMENTATION', __FILE__)));
                if ($_options['ip'] == null || $_options['mac_address'] == null) {

                    log::add('Freebox_OS', 'error', (__('IP ou adresse mac vide', __FILE__)));
                    break;
                }
                $option = array(
                    "mac" => $_options['mac_address'],
                    "ip" => $_options['ip'],
                    "comment" => $_options['comment']
                );
                if ($_options['function'] != 'device') {
                    $Free_API->universal_put(null, 'universal_put', $_options['mac_address'], null, 'dhcp/static_lease/', $_options['function'], $option);
                }
                $option = array(
                    "id" => 'ether-' . $_options['mac_address'],
                    "primary_name" => $_options['name'],
                    'host_type'  => $_options['type']
                );
                $Free_API->universal_put(null, 'universal_put', 'ether-' . $_options['mac_address'], null, 'lan/browser/pub/', 'PUT', $option);
                break;
            case "redir":
                if ($_options['lan_ip'] == null) {
                    log::add('Freebox_OS', 'error', (__('Adresse IP vide', __FILE__)));
                    break;
                }
                $option = array(
                    'enabled' =>  $_options['enable_lan'],
                    'comment' =>  $_options['comment'],
                    'lan_port' =>  $_options['lan_port'],
                    'wan_port_end' =>  $_options['wan_port_end'],
                    'wan_port_start' =>  $_options['wan_port_start'],
                    'lan_ip' =>  $_options['lan_ip'],
                    'ip_proto' => $_options['ip_proto'],
                    'src_ip' =>  $_options['src_ip']
                );
                $Free_API->universal_put(null, 'universal_put', null, null, 'fw/redir', 'POST', $option);
                break;
        }
    }
    private static function update_parental($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $update)
    {
        $cmd = cmd::byid($_cmd->getvalue());

        if ($cmd !== false) {
            $_status = $cmd->execCmd();
        }
        $Free_API->universal_put($logicalId, $update, $logicalId_eq->getConfiguration('action'), null, $_options, $_status);
        Free_Refresh::RefreshInformation($logicalId_eq->getId());
    }
    private static function update_player($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $update)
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
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Choix de la Chaîne', __FILE__)) . ' : ' . $_options['slider']);
                $channel = 'tv:?channel=' . $_options['slider'];
                $option = array(
                    "url" =>  $channel
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/open';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'POST', $option);
                break;
            case "mediactrl":
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Choix du contrôle', __FILE__)) . ' : ' . $_options['select']);
                $option = array(
                    "cmd" =>  $_options['select']
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/mediactrl/';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'POST', $option);
                break;
            case 'muteOn':
            case 'muteOff':
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Mute', __FILE__)) . ' : ' . $_enabled);
                $option = array(
                    "mute" => $_enabled
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/volume/';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'PUT', $option);
                break;
            case "reboot":
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Redémarrer', __FILE__)));
                $option = null;
                $playerURL = '/api/' . $player_API_VERSION . '/system/reboot/';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'POST', $option);
                break;
            case "volume":
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('ID du Player', __FILE__)) . ' : ' . $ID_Player . ' -- ' . (__('Volume', __FILE__)) . ' : ' . $_options['slider']);
                $option = array(
                    "volume" => $_options['slider']
                );
                $playerURL = '/api/' . $player_API_VERSION . '/control/volume/';
                $Free_API->universal_put(null, 'universal_put', null, null, 'player/' . $ID_Player .  $playerURL, 'PUT', $option);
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
                // Aucune requête Freebox pour cette commande (l'ancien type « player_ID_ctrl » n'existait pas dans universal_put)
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('Commande Player non gérée', __FILE__)) . ' : ' . $logicalId);
                break;
        }
    }
    private static function update_phone($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options)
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
    private static function update_system($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options)
    {
        $_enabled = true;
        $_OFF = substr($logicalId, -3);
        if ($_OFF == "Off") {
            $_enabled = FALSE;
        }
        switch ($logicalId) {
            case "reboot":
                $Free_API->universal_put(null, 'reboot', null, null, null);
                break;
            case '4GOn':
            case '4GOff':
                $Free_API->universal_put($_enabled, 'universalAPI', null, null, 'enabled', null, 'connection/aggregation');
                break;
            case 'avalaible':
                $Free_API->universal_put(null, 'universal_put', null, null, 'lang', 'POST', array('lang' => $_options['select']), null);
                break;
        }
    }
    private static function update_VM($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $update)
    {
        $Free_API->universal_put(null, $logicalId_eq->getconfiguration('type'), $logicalId_eq->getConfiguration('action'), null, null, null, $logicalId);
    }
    private static function update_wifi($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options)
    {
        $value = false;
        if ($logicalId != 'refresh') {
            switch ($logicalId) {
                case 'mac_filter_state':
                    $Free_API->universal_put($_options['select'], 'wifi', null, null, 'config', null, 'mac_filter_state');
                    break;
                case 'mode_planning':
                    $result = $Free_API->universal_get('universalAPI', null, null, 'standby/config', true, true, true);
                    if ($_options['select'] === 'off') {
                        $use_planning = false;
                        $planning_mode = $result['result']['planning_mode'];
                    } else {
                        $planning_mode = $_options['select'];
                        $use_planning = true;
                    }
                    $option = array(
                        'use_planning' => $use_planning,
                        'planning_mode' => $planning_mode,
                        'mapping' => $result['result']['mapping'],
                        'resolution' => $result['result']['resolution']
                    );
                    $Free_API->universal_put(1, 'universal_put', null, null, 'standby/config', 'PUT', $option);
                    break;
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
                case 'use_planningOn':
                case 'use_planningOff':
                    if ($logicalId == 'use_planningOn') {
                        $value = true;
                    }
                    $option = array(
                        "use_planning" =>  $value
                    );
                    $Free_API->universal_put(1, 'universal_put', null, null, 'wifi/planning', 'PUT', $option);
                    break;
                case 'wifiSessionWPSOff':
                case 'wifiWPSOff':
                    $parametre = 1;
                    $Free_API->universal_put($parametre, 'wifi', null, null, 'wps/stop', null, null);
                    break;
                case 'mode_steering_level':
                    $option = array(
                        "steering_level" =>  $_options['select']
                    );
                    $Free_API->universal_put(null, 'universal_put', null, null, 'wifi/steering/config', 'PUT', $option);
                    break;
                default:
                    $Free_API->universal_put($logicalId, 'wifi', null, null, 'wps/start', null, null);
                    break;
            }
        }
    }

    private static function update_default($logicalId, $logicalId_type, $logicalId_eq, $Free_API, $_options, $_cmd, $logicalId_conf)
    {
        switch ($logicalId_type) {
            case 'slider':
                $_slider = (int) $_options['slider'];
                if ($_cmd->getConfiguration('invertslide') == 1) {
                    log::add('Freebox_OS', 'debug', '│ :fg-info:' . (__('Option Etat inverser curseur Active', __FILE__)) . ':/fg:');
                    $_maxvalueRAW = $_cmd->getConfiguration('maxValue');
                    $_maxvalue = (int) $_cmd->getConfiguration('maxValue');
                    $_minvalue = (int) $_cmd->getConfiguration('minValue');
                    //if (empty($_maxvalueRAW) && empty($_minvalueRAW)) {
                    if ($_maxvalueRAW === null || $_maxvalueRAW === '') {
                        log::add('Freebox_OS', 'ERROR', (__('La valeur maxi et mini de la commande ne doit pas être vide', __FILE__)) . ' : ' . (__('Max', __FILE__)) . ' = ' . $_maxvalue  . ' / ' . (__('Min', __FILE__)) . ' = ' . $_minvalue);
                        $parametre['value'] = $_slider;
                    } else {
                        log::add('Freebox_OS', 'Debug', '│ :fg-info:' . (__('Les valeurs', __FILE__)) . ' : ' . (__('Max', __FILE__)) . ' =:/fg: ' . $_maxvalue  . ' / :fg-info:' . (__('Min', __FILE__)) . ' =:/fg: ' . $_minvalue);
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
                log::add('Freebox_OS', 'debug', '───▶︎ :fg-success:' . (__('Type', __FILE__)) . ' ::/fg: ' . $type . ' -- :fg-success:' . (__('Action', __FILE__)) . ' ::/fg: ' . $action . ' -- :fg-success:' . (__('Valeur type', __FILE__)) . ' ::/fg: ' . $parametre['value_type'] . ' -- :fg-success:' . (__('Etat Option Inverser', __FILE__)) . '  ::/fg: ' . $_cmd->getConfiguration('invertslide') . ' -- :fg-success:' . (__('Valeur', __FILE__)) . '  ::/fg: ' . $parametre['value'] . ' -- :fg-success:' . (__('Valeur slider', __FILE__)) . ' ::/fg: ' . $_options['slider']);
                if ($action == 'intensity_picker' || $action == 'color_picker') {
                    // $cmd = cmd::byid($_cmd->getConfiguration('binaryID'));
                    /*if ($cmd !== false) {
                        if ($cmd->execCmd() == 0) {
                            $_execute = 0;
                            log::add('Freebox_OS', 'debug', '│ Pas d\'action car l\'équipement est éteint');
                        }
                    }*/
                }
                break;
            case 'color':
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
                    //log::add('Freebox_OS', 'debug', '│ Récupération ID : ' . $logicalId_conf);
                    log::add('Freebox_OS', 'debug', '│ ' . (__('Paramétrage spécifique BP ON/OFF', __FILE__)) . ' (' . $logicalId . ' avec Id ' . $logicalId_conf . ') : ' . $parametre['value']);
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
                        log::add('Freebox_OS', 'debug', '│ ' . (__('Paramétrage spécifique BP UP/DOWN ', __FILE__)) . ' (' . $logicalId . ' ' . (__('Récupération ID', __FILE__)) . ' ' . (__('avec ID', __FILE__)) . $logicalId_conf . $logicalId_conf . ') : ' . $parametre['value']);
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
