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

use Sabre\VObject\Component\Available;

require_once __DIR__  . '/../../../../core/php/core.inc.php';

class Free_CreateEq
{
    // Version du style des images mises au format (boxImageCard) : à changer pour régénérer les images existantes
    const CARD_STYLE = 'v3';

    public static function createEq($create = 'default', $IsVisible = true, $type_Log = 'info')
    {
        // Préfixe des templates du core, transmis à toutes les fonctions de création : seul endroit à modifier
        $templatecore_V4 = 'core::';
        $date = time();
        $date = date("d/m/Y H:i:s", $date);
        $logicalinfo = Freebox_OS::getlogicalinfo();
        $API_version = config::byKey('FREEBOX_API', 'Freebox_OS');
        if ($API_version == null || $API_version === 'TEST_V8') {
            $result_API = Freebox_OS::FreeboxAPI();
            log::add('Freebox_OS', 'debug', '[WARNING] : ' . (__('Version API Compatible avec la Freebox', __FILE__)) . ' : ' . $result_API);
        }
        $order = 0;
        switch ($create) {
            case 'airmedia':
                Free_CreateEq::createEq_airmedia($logicalinfo, $templatecore_V4, $order);
                break;
            case 'box':
                Free_CreateEq::createEq_Type_Box($type_Log);
                break;
            case 'connexion':
                Free_CreateEq::createEq_connexion($logicalinfo, $templatecore_V4, $order);
                Free_CreateEq::createEq_connexion_4G($logicalinfo, $templatecore_V4);
                break;
            case 'disk':
                Free_CreateEq::createEq_disk_SP($logicalinfo, $templatecore_V4, $order);
                break;
            case 'LCD':
                $Setting = Free_CreateEq::createEq_Type_Box();
                Free_CreateEq::createEq_LCD($logicalinfo, $templatecore_V4, $order, $Setting);
                break;
            case 'downloads':
                Free_CreateEq::createEq_download($logicalinfo, $templatecore_V4, $order);
                break;
            case 'parental':
                Free_CreateEq::createEq_parental($logicalinfo, $templatecore_V4, $order);
                config::save('SEARCH_PARENTAL', $date, 'Freebox_OS');
                break;
            case 'management':
                Free_CreateEq::createEq_management($logicalinfo, $templatecore_V4, $order);
                break;
            case 'network':
                Free_CreateEq::createEq_network_interface($logicalinfo, $templatecore_V4);
                Free_CreateEq::createEq_network($logicalinfo, $templatecore_V4,  $order, 'LAN');
                Free_CreateEq::createEq_network_SP($logicalinfo, $templatecore_V4, $order, 'LAN', $IsVisible);
                break;
            case 'netshare':
                Free_CreateEq::createEq_netshare($logicalinfo, $templatecore_V4, $order);
                break;
            case 'networkwifiguest':
                Free_CreateEq::createEq_network_interface($logicalinfo, $templatecore_V4);
                Free_CreateEq::createEq_network($logicalinfo, $templatecore_V4,  $order, 'WIFIGUEST');
                Free_CreateEq::createEq_network_SP($logicalinfo, $templatecore_V4,  $order, 'WIFIGUEST', $IsVisible);
                break;
            case 'phone':
                Free_CreateEq::createEq_phone($logicalinfo, $templatecore_V4, $order);
                break;
            case 'system':
                Free_CreateEq::createEq_system_full($logicalinfo, $templatecore_V4, $order);
                break;
            case 'wifi':
                Free_CreateEq::createEq_wifi($logicalinfo, $templatecore_V4, $API_version, $order);
                break;
            default:
                Freebox_OS::FreeboxAPI('info', false);
                $Setting = Free_CreateEq::createEq_Type_Box();
                log::add('Freebox_OS', 'debug', '[INFO] - ' . (__('ORDRE DE LA CREATION DES EQUIPEMENTS STANDARDS', __FILE__)) . ' -- ' . $date);
                config::save('SEARCH_EQ', config::byKey('SEARCH_EQ', 'Freebox_OS', $date), 'Freebox_OS');
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . 'Récupération info de la box');
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['systemName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['connexionName'] . ' / 4G' . ' / Fibre' . ' / xdsl');
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['freeplugName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['diskName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['phoneName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['LCDName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['airmediaName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['downloadsName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['networkName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['networkwifiguestName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['netshareName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['wifiName']);
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . (__('ENSEMBLE DES PLAYERS SOUS TENSION', __FILE__)));
                log::add('Freebox_OS', 'debug', ':fg-info:=================:/fg: ' . (__('ENSEMBLE DES VM', __FILE__)));
                log::add('Freebox_OS', 'debug', '');
                //log::add('Freebox_OS', 'debug', '====================================================================================');
                Free_CreateEq::createEq_system_full($logicalinfo, $templatecore_V4, $order);
                //log::add('Freebox_OS', 'debug', '====================================================================================');
                Free_CreateEq::createEq_connexion($logicalinfo, $templatecore_V4);
                //log::add('Freebox_OS', 'debug', '====================================================================================');
                Free_CreateEq::createEq_FreePlug($logicalinfo, $templatecore_V4, $order);
                if ($Setting['disk_status'] == 'active') {
                    Free_CreateEq::createEq_disk($logicalinfo, $templatecore_V4);
                } else {
                    log::add('Freebox_OS', 'debug', ':fg-warning: ───▶︎ ' . (__('AUCUN DISQUE', __FILE__)) . ' ───▶︎ ' . (__('PAS DE CREATION DE L\'EQUIPEMENT', __FILE__)) . ':/fg: (' . $Setting['disk_status'] . ')');
                }

                Free_CreateEq::createEq_phone($logicalinfo, $templatecore_V4, $order);
                Free_CreateEq::createEq_netshare($logicalinfo, $templatecore_V4, $order);
                $Type_box = config::byKey('TYPE_FREEBOX', 'Freebox_OS');
                Free_CreateEq::createEq_LCD($logicalinfo, $templatecore_V4, $order, $Setting);

                if (config::byKey('TYPE_FREEBOX_MODE', 'Freebox_OS') == 'router') {
                    Free_CreateEq::createEq_airmedia($logicalinfo, $templatecore_V4, $order);
                    // log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['downloadsName'] . ' ──');
                    if ($Setting['disk_status'] == 'active') {
                        Free_CreateEq::createEq_download($logicalinfo, $templatecore_V4, $order);
                    } else {
                        log::add('Freebox_OS', 'debug', '|:fg-warning: ───▶︎ ' . (__('AUCUN DISQUE', __FILE__)) . ' ───▶︎ ' . (__('PAS DE CREATION DE L\'EQUIPEMENT', __FILE__)) . ':/fg: (' . $Setting['disk_status'] . ')');
                    }
                    // log::add('Freebox_OS', 'debug', '└────────────────────');

                    Free_CreateEq::createEq_management($logicalinfo, $templatecore_V4, $order);
                    Free_CreateEq::createEq_network($logicalinfo, $templatecore_V4, $order, 'LAN');
                    Free_CreateEq::createEq_network($logicalinfo, $templatecore_V4, $order, 'WIFIGUEST');
                    Free_CreateEq::createEq_wifi($logicalinfo, $templatecore_V4, $API_version, $order);
                } else {
                    log::add('Freebox_OS', 'debug', '|:fg-warning: ───▶︎ ' . (__('BOX EN MODE BRIDGE : LES ÉQUIPEMENTS SUIVANTS NE SONT PAS CRÉES', __FILE__)) . ':/fg:');
                    log::add('Freebox_OS', 'debug', '| ───▶︎ ' . $logicalinfo['airmediaName']);
                    log::add('Freebox_OS', 'debug', '| ───▶︎ ' . $logicalinfo['downloadsName']);
                    log::add('Freebox_OS', 'debug', '| ───▶︎ ' . $logicalinfo['networkName'] . ' / ' . $logicalinfo['networkwifiguestName']);
                }

                if (config::byKey('FREEBOX_VM', 'Freebox_OS') == true) {
                    Free_CreateEq::createEq_VM($logicalinfo, $templatecore_V4, $order);
                }
                log::add('Freebox_OS', 'debug', '└────────────────────');
                config::save('SEARCH_EQ', $date, 'Freebox_OS');
                break;
        }
    }
    private static function createEq_Type_Box($type_Log = 'info')
    {
        log::add('Freebox_OS', $type_Log, '┌── :fg-success: ' . (__('Vérification de la compatibilité de la box avec certaines options', __FILE__)) . ' :/fg:──');
        $Free_API = new Free_API();

        // Récupération des informations
        $router = $Free_API->universal_get('universalAPI', null, null, 'lan/config/', true, true, null);
        $result = $Free_API->universal_get('universalAPI', null, null, 'system', true, true, null);

        //Sauvegarde la configuration du mode de la box
        config::save('TYPE_FREEBOX_MODE', $router['mode'], 'Freebox_OS');
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Mode réseau', __FILE__)) . ' ::/fg: ' . config::byKey('TYPE_FREEBOX_MODE', 'Freebox_OS'));

        // Compatibilité VM
        // has_vm (doc Freebox) : la box gère les VM seulement si la clé est présente ET à true
        $has_vm = !empty($result['model_info']['has_vm']);
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Box compatible avec les VM', __FILE__)) . '::/fg: ' . ($has_vm ? __('Oui', __FILE__) : __('Non', __FILE__)));
        config::save('FREEBOX_VM', $has_vm, 'Freebox_OS');

        // Compatibilité mode Eco Wfi
        // has_eco_wifi : compatible seulement si la clé est présente ET à true
        $has_eco_wifi = !empty($result['model_info']['has_eco_wifi']) ? 1 : 0;
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Box compatible avec le mode Eco Wifi', __FILE__)) . ' ::/fg: ' . ($has_eco_wifi ? __('Oui', __FILE__) : __('Non', __FILE__)));
        config::save('FREEBOX_HAS_ECO_WFI', $has_eco_wifi, 'Freebox_OS');

        // Compatibilité LED Rouges
        // has_led_strip : compatible seulement si la clé est présente ET à true
        $has_led_strip = !empty($result['model_info']['has_led_strip']) ? 1 : 0;
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Box compatible avec les LED rouges', __FILE__)) . ' ::/fg: ' . ($has_led_strip ? __('Oui', __FILE__) : __('Non', __FILE__)));

        // Compatibilité Eteindre la LED sur la Box
        // has_status_led : compatible seulement si la clé est présente ET à true
        $has_status_led = !empty($result['model_info']['has_status_led']) ? 1 : 0;
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Box compatible avec éteindre la LED', __FILE__)) . ' ::/fg: ' . ($has_status_led ? __('Oui', __FILE__) : __('Non', __FILE__)));
        config::save('FREEBOX_LED_RD', $has_led_strip, 'Freebox_OS');

        // Compatibilité oritentation texte
        // has_lcd_orientation : compatible seulement si la clé est présente ET à true
        $has_lcd_orientation = !empty($result['model_info']['has_lcd_orientation']) ? 1 : 0;
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Box compatible avec l\'orientation du texte sur l\'afficheur', __FILE__)) . ' ::/fg: ' . ($has_lcd_orientation ? __('Oui', __FILE__) : __('Non', __FILE__)));
        config::save('FREEBOX_LCD_TEXTE', $has_lcd_orientation, 'Freebox_OS');

        // Compatibilité Domotique
        // has_home_automation : présent seulement si la clé est présente ET à true
        $has_home_automation = !empty($result['model_info']['has_home_automation']) ? 1 : 0;
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Module domotique', __FILE__)) . ' ::/fg: ' . ($has_home_automation ? __('Présent', __FILE__) : __('Non présent', __FILE__)));
        // Domotique (tiles) : uniquement la Freebox Delta (fbxgw7r)
        $has_home_box = (($result['board_name'] ?? '') == 'fbxgw7r') ? 'OK' : 'KO';
        if ($has_home_box == 'KO') {
            // Box non compatible : désactivation et suppression du cron domotique
            config::save('FREEBOX_TILES_CRON', 0, 'Freebox_OS');
            if (Freebox_OS::cronDaemon('FreeboxGET', 'remove')) {
                log::add('Freebox_OS', $type_Log, '| [  OK  ] - ' . (__('SUPPRESSION CRON DOMOTIQUE', __FILE__)));
            }
            log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Etat CRON Domotique', __FILE__)) . ' ::/fg: 0');
        }
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Box compatible avec la domotique', __FILE__)) . ' ::/fg: ' . $has_home_box);

        //Comptibilité WEBSTOCKET
        // $router['mode'] = 'router' => websocket possible
        // $has_vm = true => websocket possible
        $websocket_types = array();
        if (($router['mode'] ?? '') == 'router') {
            $websocket_types[] = 'LAN';
        }
        if ($has_vm) {
            $websocket_types[] = 'VM';
        }
        $websocket = !empty($websocket_types);
        $websocket_type = implode(' + ', $websocket_types); // 'LAN', 'VM', 'LAN + VM' ou '' si non compatible
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Box compatible avec le WebSocket', __FILE__)) . ' ::/fg: ' . ($websocket ? __('Oui', __FILE__) . ' (' . $websocket_type . ')' : __('Non', __FILE__)));
        config::save('WEBSOCKET', $websocket, 'Freebox_OS');
        config::save('WEBSOCKET_TYPE', $websocket_type, 'Freebox_OS');

        // Vérification du système
        if (isset($result['disk_status'])) {
            $disk_status_description = $result['disk_status'];
            $disk_status_description = str_ireplace('not_detected', __('Le disque n\'a pas été détecté', __FILE__), $disk_status_description);
            $disk_status_description = str_ireplace('disabled', __('Le disque est désactivé', __FILE__), $disk_status_description);
            $disk_status_description = str_ireplace('initializing', __('Le disque est en cours d\'initialisation', __FILE__), $disk_status_description);
            $disk_status_description = str_ireplace('error', __('Le disque n\'a pas pu être monté', __FILE__), $disk_status_description);
            $disk_status_description = str_ireplace('active', __('Le disque est prêt', __FILE__), $disk_status_description);
            log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Etat du disque', __FILE__)) . ' ::/fg: ' . $result['disk_status'] . ' / ' . $disk_status_description);
            $disk_status = $result['disk_status'];
        }

        // Ecriture variable
        $Setting = array(
            'has_vm' => $has_vm,
            'has_eco_wifi' => $has_eco_wifi,
            'has_led_strip' => $has_led_strip,
            'has_status_led' => $has_status_led,
            'has_lcd_orientation' => $has_lcd_orientation,
            'has_home_automation' => $has_home_automation,
            'has_home_box' => $has_home_box,
            'disk_status' => $disk_status,
            'websocket' => $websocket,
            'websocket_type' => $websocket_type
        );

        // board_Name
        config::save('TYPE_FREEBOX', $result['board_name'], 'Freebox_OS');
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ Board name ::/fg: ' . config::byKey('TYPE_FREEBOX', 'Freebox_OS'));
        // pretty_name
        config::save('TYPE_FREEBOX_NAME', $result['model_info']['pretty_name'], 'Freebox_OS');
        log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Type de box', __FILE__)) . '  ::/fg: ' . config::byKey('TYPE_FREEBOX_NAME', 'Freebox_OS'));
        // Titles
        config::save('TYPE_FREEBOX_TILES', $Setting['has_home_box'], 'Freebox_OS');

        log::add('Freebox_OS', $type_Log, '└────────────────────');
        return $Setting;
    }
    private static function createEq_airmedia($logicalinfo, $templatecore_V4, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['airmediaName'] . ' ──');
        $updateicon = false;
        $start_icon = 'fas fa-play icon_green';
        $stop_icon = 'fas fa-stop icon_red';
        $receivers_icon = 'fas fa-play-circle icon_blue';
        $media_icon = 'fas fa-file-export icon_blue';
        $password_icon = 'fas fa-barcode icon_orange';

        $Free_API = new Free_API();
        $receivers_list = null;
        $result = $Free_API->universal_get('universalAPI', null, null, 'airmedia/receivers', true, true, null);
        if (isset($result)) {
            if ($result != false) {
                foreach ($result as $airmedia) {
                    if ($receivers_list == null) {
                        $receivers_list = $airmedia['name'] . '|' . $airmedia['name'];
                    } else {
                        $receivers_list .= ';' . $airmedia['name'] . '|' . $airmedia['name'];
                    }
                }
                log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Equipements détectés', __FILE__)) . ' : ' . $receivers_list);
            }
        }

        $EqLogic = Freebox_OS::AddEqLogic($logicalinfo['airmediaName'], $logicalinfo['airmediaID'], 'multimedia', false, null, null, null, '*/5 * * * *', null, null, 'system', true);
        $receivers = $EqLogic->AddCommand(__('Player AirMedia choisi', __FILE__), 'receivers_info', 'info', 'string', 'default', null, null, 0, 'default', 'default', 0, null, 0, 'default', 'default', $order++, '0', false, true);
        $EqLogic->AddCommand(__('Choix du Player AirMedia', __FILE__), 'receivers', 'action', 'select', null, null, null, 1, $receivers, 'default', $receivers_icon, null, 0, 'default', 'default', $order++, '0', false, true, null, null, null, null, null, null, null, null, null, null, $receivers_list, null, null);

        $media_type = $EqLogic->AddCommand(__('Media choisi', __FILE__), 'media_type_info', 'info', 'string', 'default', null, null, 0, 'default', 'default', 0, null, 0, 'default', 'default', $order++, '0', false, true);
        $media_type_list = null;
        $EqLogic->AddCommand(__('Choix du Media', __FILE__), 'media_type', 'action', 'select', null, null, null, 1, $media_type, 'default', 0, null, 0, 'default', 'default', $order++, '0', false, true, null, null, null, null, null, null, null, null, null, null, $media_type_list, null, null);

        $config_message = array(
            'title_disable' => 1,
            'message_placeholder' => 'URL',

        );
        $media = $EqLogic->AddCommand(__('URL choisi', __FILE__), 'media_info', 'info', 'string', 'default', null, null, 1, 'default', 'default', 0, $media_icon, 0, 'default', 'default', $order++, '0', false, false, null, true, null, null, null, null);
        $EqLogic->AddCommand(__('Envoyer URL', __FILE__), 'media', 'action', 'message', 'default', null, null, 1, $media, 'default', 0, $media_icon, 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, $config_message);

        $config_message = array(
            'title_disable' => 1,
            'message_placeholder' => (__('Mot de passe', __FILE__)),

        );
        $password = $EqLogic->AddCommand(__('Mot de Passe actuel', __FILE__), 'password_info', 'info', 'string', 'default', null, null, 0, 'default', 'default', 0, $password_icon, 0, 'default', 'default', $order++, '0', false, false, null, true, null, null, null, null);
        $EqLogic->AddCommand(__('Envoyer Mot de passe', __FILE__), 'password', 'action', 'message', 'default', null, null, 1, $password, 'default', 0, $password_icon, 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, $config_message);

        $EqLogic->AddCommand(__('Start', __FILE__), 'start', 'action', 'other', null, null, null, 1, 'default', 'default', 0, $start_icon, 0, 'default', 'default', $order++, '0', $updateicon, false, null, true);
        $EqLogic->AddCommand(__('Stop', __FILE__), 'stop', 'action', 'other', null, null, null, 1, 'default', 'default', 0, $stop_icon, 0, 'default', 'default', $order++, '0', $updateicon, false, null, true);
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }

    private static function createEq_connexion($logicalinfo, $templatecore_V4, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['connexionName'] . ' ──');
        $updateicon = false;
        $iconspeed = 'fas fa-tachometer-alt icon_blue';
        $Free_API = new Free_API();
        $result =  $Free_API->universal_get('universalAPI', null, null, 'connection/ftth/', true, true, false);
        if ($result['sfp_present'] == null) {
            $_modul =  (__('Non Présent', __FILE__));
            $_bandwidth_value_down = '#value# / 1000000';
            $_bandwidth_down_unit = 'Mb/s';
            $_bandwidth_value_up = '#value#  / 1000000';
            $_bandwidth_up_unit = 'Mb/s';
        } else {
            $_bandwidth_value_down = '#value#  / 1000000000';
            $_bandwidth_down_unit = 'Gb/s';
            $_bandwidth_value_up = '#value#  / 1000000';
            $_bandwidth_up_unit = 'Mb/s';
        }
        $Connexion = Freebox_OS::AddEqLogic($logicalinfo['connexionName'], $logicalinfo['connexionID'], 'default', false, null, null, null, '*/15 * * * *', null, null, 'system', true, null, true);
        $Connexion->AddCommand(__('Débit descendant', __FILE__), 'rate_down', 'info', 'numeric', $templatecore_V4 . 'badge', 'Ko/s', null, 1, 'default', 'default', 0, $iconspeed, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, '#value# / 1024', '2');
        $Connexion->AddCommand(__('Débit montant', __FILE__), 'rate_up', 'info', 'numeric', $templatecore_V4 . 'badge', 'Ko/s', null, 1, 'default', 'default', 0, $iconspeed, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, '#value# / 1024', '2', null, null, null, null, true);
        $Connexion->AddCommand(__('Débit descendant (max)', __FILE__), 'bandwidth_down', 'info', 'numeric', $templatecore_V4 . 'badge', $_bandwidth_down_unit, null, 1, 'default', 'default', 0, $iconspeed, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, $_bandwidth_value_down, '2');
        $Connexion->AddCommand(__('Débit montant (max)', __FILE__), 'bandwidth_up', 'info', 'numeric', $templatecore_V4 . 'badge', $_bandwidth_up_unit, null, 1, 'default', 'default', 0, $iconspeed, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, $_bandwidth_value_up, '2', null, null, null, null, true);
        $Connexion->AddCommand(__('Reçu', __FILE__), 'bytes_down', 'info', 'numeric', $templatecore_V4 . 'badge', 'Go', null, 1, 'default', 'default', 0, $iconspeed, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, '#value#  / 1000000000', '2', null, null, null, null, false);
        $Connexion->AddCommand(__('Émis', __FILE__), 'bytes_up', 'info', 'numeric', $templatecore_V4 . 'badge', 'Go', null, 1, 'default', 'default', 0, $iconspeed, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, '#value#  / 1000000000', '2', null, null, null, null, true);
        $Connexion->AddCommand(__('Type de connexion', __FILE__), 'media', 'info', 'string', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);
        $Connexion->AddCommand(__('Etat de la connexion', __FILE__), 'state', 'info', 'string', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);
        $Connexion->AddCommand(__('IPv4', __FILE__), 'ipv4', 'info', 'string', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);
        $Connexion->AddCommand(__('IPv6', __FILE__), 'ipv6', 'info', 'string', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);
        $Connexion->AddCommand(__('Réponse Ping', __FILE__), 'ping', 'info', 'binary', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);
        $Connexion->AddCommand(__('Proxy Wake on Lan', __FILE__), 'wol', 'info', 'binary', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);

        //log::add('Freebox_OS', 'debug', '[  OK  ] - FIN CREATION : ' . $logicalinfo['connexionName']);
        $link_type = null;
        if ($result['sfp_present'] != null) {
            if (isset($result['link_type'])) {
                $link_type = true;
            }
            $order = 19;
            Free_CreateEq::createEq_connexion_FTTH($logicalinfo, $templatecore_V4, $order, $link_type, $Connexion);
        } else {
            log::add('Freebox_OS', 'debug', '| :fg-warning:───▶︎ ' . (__('Module fibre', __FILE__)) . ' ::/fg: '  . $_modul);
        }
    }
    private static function createEq_connexion_FTTH($logicalinfo, $templatecore_V4, $order = 19, $link_type = null, $Connexion = null)
    {
        $updateicon = false;
        if ($link_type == true) {
            $Connexion->AddCommand(__('Type de connexion Fibre', __FILE__), 'link_type', 'info', 'string', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);
        } else {
            log::add('Freebox_OS', 'debug', '| :fg-warning:───▶︎ ' . (__('Fonction type de connexion Fibre non présent', __FILE__)) . ':/fg:');
        }
        log::add('Freebox_OS', 'debug', '| :fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour la fibre', __FILE__)) . ' ::/fg: ' . $logicalinfo['connexionName']);
        $Connexion->AddCommand(__('Module Fibre présent', __FILE__), 'sfp_present', 'info', 'binary', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);
        $Connexion->AddCommand(__('Signal Fibre présent', __FILE__), 'sfp_has_signal', 'info', 'binary', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);
        $Connexion->AddCommand(__('Etat Alimentation', __FILE__), 'sfp_alim_ok', 'info', 'binary', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true);
        $Connexion->AddCommand(__('Puissance transmise', __FILE__), 'sfp_pwr_tx', 'info', 'numeric', $templatecore_V4 . 'badge', 'dBm', null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, '#value# / 100', '2', null, null, null, null, false);
        $Connexion->AddCommand(__('Puissance reçue', __FILE__), 'sfp_pwr_rx', 'info', 'numeric', $templatecore_V4 . 'badge', 'dBm', null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, '#value# / 100', '2', null, null, null, null, true);
    }
    private static function createEq_connexion_4G($logicalinfo, $templatecore_V4, $order = 19)
    {
        log::add('Freebox_OS', 'debug', '| :fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour la 4G', __FILE__)) . ' ::/fg: ' . $logicalinfo['connexionName']);
        $Free_API = new Free_API();
        $result = $Free_API->universal_get('universalAPI', null, null, '/connection/aggregation', true, true, false);

        if ($result != false && $result != 'Aucun module 4G détecté') {
            $_modul = (__('Module 4G : Présent', __FILE__));
            log::add('Freebox_OS', 'debug', '| ───▶︎ ' . $_modul);
            $Connexion = Freebox_OS::AddEqLogic($logicalinfo['connexionName'], $logicalinfo['connexionID'], 'default', false, null, null, null, '*/15 * * * *', null, null, 'system', true, null, true);
            log::add('Freebox_OS', 'debug', '[WARNING] - ' . (__('DEBUT CREATION DES COMMANDES POUR LA 4G', __FILE__)) . ' : ' . $logicalinfo['connexionName']);
            $Connexion->AddCommand(__('Débit xDSL Descendant', __FILE__), 'tx_used_rate_xdsl', 'info', 'numeric', $templatecore_V4 . 'badge', 'ko/s', null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', null, true, null, null, null, '#value# / 1000', '2', null, null, null, null, true);
            $Connexion->AddCommand(__('Débit xDSL Montant', __FILE__), 'rx_used_rate_xdsl', 'info', 'numeric', $templatecore_V4 . 'badge', 'ko/s', null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', null, true, null, null, null, '#value# / 1000', '2', null, null, null, null, true);
            $Connexion->AddCommand(__('Débit xDSL Descendant (max)', __FILE__), 'tx_max_rate_xdsl', 'info', 'numeric', $templatecore_V4 . 'badge', 'ko/s', null, 0, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', null, true, null, null, null, '#value# / 1000', '2', null, null, null, null, true);
            $Connexion->AddCommand(__('Débit xDSL Montant (max)', __FILE__), 'rx_max_rate_xdsl', 'info', 'numeric', $templatecore_V4 . 'badge', 'ko/s', null, 0, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', null, true, null, null, null, '#value# / 1000', '2', null, null, null, null, true);
            $Connexion->AddCommand(__('Etat de la connexion xDSL 4G', __FILE__), 'state', 'info', 'string', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', null, true);
        }

        log::add('Freebox_OS', 'debug', '└────────────────────');
    }

    private static function createEq_disk($logicalinfo, $templatecore_V4)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['diskName'] . ' ──');
        $disk = Freebox_OS::AddEqLogic($logicalinfo['diskName'], $logicalinfo['diskID'], 'default', false, null, null, null, '5 */12 * * *', null, null, 'system', true, null, true);
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }

    private static function createEq_disk_SP($logicalinfo, $templatecore_V4, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['diskName'] . ' ──');
        $icontemp = 'fas fa-thermometer-half icon_blue';
        $Type_box = config::byKey('TYPE_FREEBOX', 'Freebox_OS');
        $Free_API = new Free_API();
        $result = $Free_API->universal_get('universalAPI', null, null, 'storage/disk', true, true, true);
        if ($result == 'auth_required') {
            $result = $Free_API->universal_get('universalAPI', null, null, 'storage/disk', true, true, true);
        }
        if ($result != false) {
            log::add('Freebox_OS', 'debug', '| ──────────▶︎:fg-warning: ' . (__('Ajout des commandes spécifiques pour', __FILE__)) . ' : ' . $logicalinfo['diskName'] . ' - STANDARD' . ':/fg: ◀︎───────────');
            $disk = Freebox_OS::AddEqLogic($logicalinfo['diskName'], $logicalinfo['diskID'], 'default', false, null, null, null, '5 */12 * * *', null, null, 'system', true);
            foreach ($result['result'] as $disks) {
                if ($disks['temp'] != 0) {
                    log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Température', __FILE__)) . ' : ' . $disks['temp'] . '°C' . '- Disque [' . $disks['serial'] . '] - ' . $disks['id']);
                    $disk->AddCommand('Disque [' . $disks['serial'] . '] Temperature', $disks['id'] . '_temp', 'info', 'numeric', $templatecore_V4 . 'line', '°C', null, 1, 'default', 'default', 0, $icontemp, 0, '0', '100', $order++, 0, false, true, null, true, null, null, null, null, null, null, null, true);
                }
                if ($disks['serial'] != null) {
                    log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Tourne', __FILE__)) . ' : ' . $disks['spinning'] . '- Disque [' . $disks['serial'] . '] - ' . $disks['id']);
                    $disk->AddCommand('Disque [' . $disks['serial'] . '] Tourne', $disks['id'] . '_spinning', 'info', 'binary', 'default', null, null, 1, 'default', 'default', 0, null, 0, null, null, $order++, '0', false, false, 'never', null, null, null, null, null, null, null, null, true);
                }
                foreach ($disks['partitions'] as $partition) {
                    $order2 = 200;
                    log::add('Freebox_OS', 'debug', '| ───▶︎ ID : ' . $partition['id'] . ' : Disque [' . $disks['type'] . '] - ' . $disks['id'] . ' - Partitions : ' . $partition['label']);
                    $name = $partition['label'] . ' - ' . $disks['type'] . ' - ' . $partition['fstype'];
                    $disk->AddCommand($name, $partition['id'], 'info', 'numeric', 'core::horizontal', '%', null, 1, 'default', 'default', 0, 'fas fa-hdd fa-2x', 0, '0', 100, $order2++, '0', false, 'never', null, true, null, '#value#*100', 2, null, null, null, null, true, null, false, null);
                }
            }
            log::add('Freebox_OS', 'debug', '| ──────────▶︎:fg-warning: ' . (__('Fin Ajout des commandes spécifiques pour', __FILE__)) . ' : ' . $logicalinfo['diskName'] . ':/fg: ◀︎─────────── ' . '[  OK  ]');
            if ($Type_box != 'fbxgw1r' && $Type_box != 'fbxgw2r') {
                $disk_raid = '[  OK  ]';
                log::add('Freebox_OS', 'debug', '| :fg-success:───▶︎ ' . (__('BOX COMPATIBLE AVEC LES DISQUES RAID', __FILE__)) . ' ::/fg: ' . $Type_box . ' - ' . $disk_raid);
                Free_CreateEq::createEq_disk_RAID($logicalinfo, $templatecore_V4, 100, $disk);
            } else {
                $disk_raid = '[  KO  ]';
                log::add('Freebox_OS', 'debug', '| :fg-warning:───▶︎ ' . (__('BOX NON COMPATIBLE AVEC LES DISQUES RAID', __FILE__)) . ' ::/fg:  ' . $Type_box . ' - ' . $disk_raid);
            }
        } else {
            log::add('Freebox_OS', 'debug', '| :fg-warning:───▶︎ ' . (__('AUCUN DISQUE', __FILE__)) . ':/fg: [  KO  ]');
        }
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }
    private static function createEq_disk_RAID($logicalinfo, $templatecore_V4, $order, $disk)
    {
        log::add('Freebox_OS', 'debug', '| :fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour', __FILE__)) . ' ::/fg: ' . $logicalinfo['diskName'] . ' - RAID');

        $Free_API = new Free_API();
        $result = $Free_API->universal_get('universalAPI', null, null, 'storage/raid', true, true, false);

        if ($result != false) {
            foreach ($result as $raid) {
                log::add('Freebox_OS', 'debug', '| ──────────▶︎:fg-warning: '  . (__('Ajout des commandes spécifiques pour', __FILE__)) . ' RAID : ' . $raid['name'] . ':/fg: ◀︎───────────');
                log::add('Freebox_OS', 'debug', '| :fg-success:───▶︎ RAID ::/fg: ' . $raid['name']);
                $disk->AddCommand('Raid ' . $raid['name'] . ' state', $raid['id'] . '_state', 'info', 'string', 'default', null, null, 1, 'default', 'default', 0, null, 0, null, null, $order++, '0', false, false, 'never', null, null, null, null, null, null, null, null, true);
                $disk->AddCommand('Raid ' . $raid['name'] . ' sync_action', $raid['id'] . '_sync_action', 'info', 'string', 'default', null, null, 1, 'default', 'default', 0, null, 0, null, null, $order++, '0', false, false, 'never', null, null, null, null, null, null, null, null, true);
                $disk->AddCommand('Raid ' . $raid['name'] . ' degraded',     $raid['id'] . '_degraded', 'info', 'binary', 'default', null, null, 1, 'default', 'default', 0, null, 0, null, null, $order++, '0', false, false, 'never', null, null, null, null, null, null, null, null, true);
                $order = 200;
                if (isset($raid['members'])) {
                    foreach ($raid['members'] as $members_raid) {
                        $disk->AddCommand('Etat Role Disque ' . $members_raid['disk']['serial'], $members_raid['id'] . '_role', 'info', 'string', 'default', null, null, 1, 'default', 'default', 0, null, 0, null, null, $order++, '0', false, false, 'never', null, null, null, null, null, null, null, null, true);
                    }
                }
                log::add('Freebox_OS', 'debug', '| ──────────▶︎:fg-warning: '  . (__('Fin Ajout des commandes spécifiques pour', __FILE__)) . ' RAID : ' . $raid['name'] . ':/fg: ◀︎───────────');
            }
        } else {
            log::add('Freebox_OS', 'debug', '| :fg-warning:───▶︎ ' . (__('AUCUN DISQUE RAID', __FILE__)) . ':/fg: [  KO  ]');
        }
    }

    private static function createEq_download($logicalinfo, $templatecore_V4, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['downloadsName'] . ' ──');
        $iconDownloadsOn = 'fas fa-play icon_green';
        $iconDownloadsOff = 'fas fa-stop icon_red';
        $iconRSSnb = 'fas fa-rss icon_green';
        $iconRSSread = 'fas fa-rss-square icon_orange';
        $iconconn_ready = 'fas fa-ethernet icon_green';
        $icontask = 'fas fa-tasks icon_green';
        $icontask_queued = 'fas fa-tasks icon_orange';
        $icontask_error = 'fas fa-tasks icon_red';
        $icondownload = 'fas fa-file-download icon_blue';
        $iconspeed = 'fas fa-tachometer-alt icon_blue';
        $iconcalendar = 'far fa-calendar-alt icon_green';
        $Templatemode = 'Freebox_OS::Mode Téléchargement';
        $iconDownloadsnormal = 'fas fa-rocket icon_green';
        $updateicon = true;

        $downloads = Freebox_OS::AddEqLogic($logicalinfo['downloadsName'], $logicalinfo['downloadsID'], 'multimedia', false, null, null, null, '5 */12 * * *', null, null, 'system', true, null, true);
        $downloads->AddCommand(__('Nb de tâche(s)', __FILE__), 'nb_tasks', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icontask, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de tâche(s) active', __FILE__), 'nb_tasks_active', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icontask,  0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de tâche(s) en extraction', __FILE__), 'nb_tasks_extracting', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icontask, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de tâche(s) en réparation', __FILE__), 'nb_tasks_repairing', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icontask, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de tâche(s) en vérification', __FILE__), 'nb_tasks_checking', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icontask, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de tâche(s) en attente', __FILE__), 'nb_tasks_queued', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icontask_queued, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de tâche(s) en erreur', __FILE__), 'nb_tasks_error', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icontask_error, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de tâche(s) stoppée(s)', __FILE__), 'nb_tasks_stopped', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icontask_error, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de tâche(s) terminée(s)', __FILE__), 'nb_tasks_done', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icontask, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de flux RSS', __FILE__), 'nb_rss', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $iconRSSnb, 0, 'default', 'default',  $order++, '0', $updateicon, false, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Nb de flux RSS Non Lu', __FILE__), 'nb_rss_items_unread', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $iconRSSread, 0, 'default', 'default',  $order++, '0', $updateicon, false, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Etat connexion', __FILE__), 'conn_ready', 'info', 'binary', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $iconconn_ready, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Etat Planning', __FILE__), 'throttling_is_scheduled', 'info', 'binary', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $iconcalendar, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Téléchargement en cours', __FILE__), 'nb_tasks_downloading', 'info', 'numeric', $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $icondownload, 0, 'default', 'default', $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Vitesse réception', __FILE__), 'rx_rate', 'info', 'numeric', $templatecore_V4 . 'badge', 'Ko/s', null, 1, 'default', 'default', 0, $iconspeed, 0, 'default', 'default', $order++, '0', $updateicon, true, null, true, null, '#value# / 1000', '2', null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null);
        $downloads->AddCommand(__('Vitesse émission', __FILE__), 'tx_rate', 'info', 'numeric', $templatecore_V4 . 'badge', 'Ko/s', null, 1, 'default', 'default', 0, $iconspeed, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, '#value# / 1000', '2', null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        $action = $downloads->AddCommand('Mode Téléchargement', 'mode', 'info', 'string', $Templatemode, null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true);
        $listValue = "normal|" . __('Mode normal', __FILE__) . ";slow|" . __('Mode lent', __FILE__) . ";hibernate|" . __('Mode Stop', __FILE__) . ";schedule|" . __('Mode Planning', __FILE__);
        $downloads->AddCommand(__('Choix Mode Téléchargement', __FILE__), 'mode_download', 'action', 'select', null, null, null, 1, $action, 'mode', 0, $iconDownloadsnormal, 0, 'default', 'default',  $order++, '0', $updateicon, false, null, true, null, null, null, null, null, null, null, null, $listValue);
        $downloads->AddCommand(__('Start Téléchargement', __FILE__), 'start_dl', 'action', 'other', null, null, null, 1, 'default', 'default', 0, $iconDownloadsOn, 0, 'default', 'default',  $order++, '0', $updateicon, false, null, false);
        $downloads->AddCommand(__('Stop Téléchargement', __FILE__), 'stop_dl', 'action', 'other', null, null, null, 1, 'default', 'default', 0, $iconDownloadsOff, 0, 'default', 'default',  $order++, '0', $updateicon, false, null, false);

        log::add('Freebox_OS', 'debug', '└────────────────────');
    }
    private static function createEq_FreePlug($logicalinfo, $templatecore_V4, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['freeplugName'] . ' ──');
        $updateicon = false;
        $Free_API = new Free_API();
        $iconReboot = 'fas fa-sync icon_red';

        $result = $Free_API->universal_get('universalAPI', null, null, 'freeplug', true, true, false);
        if (isset($result['result'])) {
            foreach ($result['result'] as $freeplugs) {
                $order = 0;
                foreach ($freeplugs['members'] as $freeplug) {
                    log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Création Freeplug', __FILE__)) . ' : ' . $freeplug['id']);
                    $FreePlug = Freebox_OS::AddEqLogic($logicalinfo['freeplugName'] . ' - ' . $freeplug['id'], $freeplug['id'], 'default', true, $logicalinfo['freeplugID'], null, null, '*/5 * * * *', null, null, 'system');
                    $FreePlug->AddCommand(__('Redémarrer', __FILE__), 'reset', 'action', 'other',  $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $iconReboot, 0, 'default', 'default',  $order++, '0', true, false, null, true);
                    $FreePlug->AddCommand(__('Rôle', __FILE__), 'net_role', 'info', 'string',  $templatecore_V4 . 'line', null, 'default', 0, 'default', 'default', 0, 'default', 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                    $FreePlug->AddCommand(__('Modèle', __FILE__), 'model', 'info', 'string',  $templatecore_V4 . 'line', null, 'default', 0, 'default', 'default', 0, 'default', 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                    $FreePlug->AddCommand(__('Statut Ethernet', __FILE__), 'eth_port_status', 'info', 'string',  $templatecore_V4 . 'line', null, 'default', 0, 'default', 'default', 0, 'default', 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                    $FreePlug->AddCommand(__('Freeplug connecté', __FILE__), 'has_network', 'info', 'string',  $templatecore_V4 . 'line', null, 'default', 0, 'default', 'default', 0, 'default', 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                }
            }
        }
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }
    private static function createEq_LCD($logicalinfo, $templatecore_V4, $order = 0, $Setting = null)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['LCDName'] . ' ──');
        $LCD = Freebox_OS::AddEqLogic($logicalinfo['LCDName'], $logicalinfo['LCDID'], 'default', false, null, null, null, '5 */12 * * *', null, null, 'system', true, null, true);
        $iconbrightness = 'fas fa-adjust icon_green';
        $iconorientation = 'fas fa-map-signs icon_green';
        $iconorientationF = 'fas fa-map-signs icon_orange';
        $iconled_strip_animation = 'fas fa-highlighter icon_red';
        $iconled_strip = 'fas fa-traffic-light icon_green';
        $iconuse_planning = 'far fa-calendar-alt';
        $iconuse_planningON = 'far fa-calendar-alt icon_red';
        $iconuse_planningOFF = 'far fa-calendar-alt icon_red';
        $iconwifi = 'fas fa-wifi icon_orange';
        $iconhide_status_led = 'icon fas fa-highlighter icon_blue';
        $updateicon = false;
        $StatusLCD = $LCD->AddCommand(__('Etat Lumininosité écran LCD', __FILE__), 'brightness', "info", 'numeric', null, '%', null, 0, '', '', '', $iconbrightness, 0, '0', 100, $order++, 2, $updateicon, true, false, true);
        $LCD->AddCommand(__('Lumininosité écran LCD', __FILE__), 'brightness_action', 'action', 'slider', null, '%', null, 1, $StatusLCD, 'default', 0, $iconbrightness, 0, 1, 100, $order++, '0', $updateicon, false, null, true, null, 'floor(#value#)');

        // Afficher Clef Wifi
        $StatusWifi = $LCD->AddCommand(__('Cacher Clef Wifi', __FILE__), 'hide_wifi_key', 'info', 'binary', null, null, 'SWITCH_STATE', 0, null, null, 0, $iconwifi, 0, null, null, $order++, 1, true, 'never', null, true, null, null, null, null, null, null, null, null);
        $LCD->AddCommand(__('Cacher Clef Wifi On', __FILE__), 'hide_wifi_keyOn', 'action', 'other', 'core::toggleLine', null, 'SWITCH_ON', 1, $StatusWifi, 'hide_wifi_key', 0, $iconwifi, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);
        $LCD->AddCommand(__('Cacher Clef Wifi Off', __FILE__), 'hide_wifi_keyOff', 'action', 'other', 'core::toggleLine', null, 'SWITCH_OFF', 1, $StatusWifi, 'hide_wifi_key', 0, $iconwifi, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);

        if ($Setting != null) {
            // Gestion orientation de l'affichage sur la box
            if ($Setting['has_lcd_orientation'] == 1) {
                // Affichage Orientation
                log::add('Freebox_OS', 'info', '| :fg-success:───▶︎ ' . (__('Box compatible avec l\'orientation du texte sur l\'afficheur', __FILE__)) . ':/fg:');
                $listValue = "0|" . __('Horizontal', __FILE__) . ";90|" . __('90 degrés', __FILE__) . ";180|" . __('180 degrés', __FILE__) . ";270|" . __('270 degrés', __FILE__);
                $StatusLCD = $LCD->AddCommand(__('Etat Orientation', __FILE__), 'orientation', "info", 'string', null, null, null, 0, '', '', '', $iconorientation, 0, '0', 100, $order++, 2, $updateicon, true, false, true);
                $LCD->AddCommand(__('Orientation', __FILE__), 'orientation', 'action', 'select', null, null, null, 1, $StatusLCD, 'default', 0, $iconorientation, 0, '0', 100, $order++, '0', $updateicon, false, null, true, null, null, null, null, null, null, null, null, $listValue);
                // Forcer l'orientation
                $Orientation = $LCD->AddCommand(__('Forcer Orientation', __FILE__), 'orientation_forced', 'info', 'binary', null, null, 'SWITCH_STATE', 0, null, null, 0, $iconorientationF, 0, null, null, $order++, 1, true, 'never', null, true, null, null, null, null, null, null, null, null);
                $LCD->AddCommand(__('Forcer Orientation On', __FILE__), 'orientation_forcedOn', 'action', 'other', 'core::toggleLine', null, 'SWITCH_ON', 1, $Orientation, 'orientation_forced', 0, $iconorientationF, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);
                $LCD->AddCommand(__('Forcer Orientation Off', __FILE__), 'orientation_forcedOff', 'action', 'other', 'core::toggleLine', null, 'SWITCH_OFF', 1, $Orientation, 'orientation_forced', 0, $iconorientationF, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);
            } else {
                log::add('Freebox_OS', 'info', '| :fg-success:───▶︎ ' . (__('Box compatible avec l\'orientation du texte sur l\'afficheur', __FILE__)) . '::/fg: ' . (__('Non', __FILE__)));
            }
            // Eteindre la LED en facade
            if ($Setting['has_status_led'] == 1) {
                log::add('Freebox_OS', 'info', '| :fg-success:───▶︎ ' . (__('Box compatible avec éteindre la LED', __FILE__)) . ':/fg:');
                $hide_status_led = $LCD->AddCommand(__('Bandeau LED Eteint', __FILE__), 'hide_status_led', 'info', 'binary', null, null, 'SWITCH_STATE', 0, null, null, 0, $iconhide_status_led, 1, null, null, $order++, 1, true, 'never', null, true, null, null, null, null, null, null, null, null);
                $LCD->AddCommand(__('Eteindre LED On', __FILE__), 'hide_status_ledOn', 'action', 'other', 'core::toggleLine', null, 'SWITCH_ON', 1, $hide_status_led, 'hide_status_led', 0, $iconhide_status_led, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);
                $LCD->AddCommand(__('Allumer LED Off', __FILE__), 'hide_status_ledOff', 'action', 'other', 'core::toggleLine', null, 'SWITCH_OFF', 1, $hide_status_led, 'hide_status_led', 0, $iconhide_status_led, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);
            } else {
                log::add('Freebox_OS', 'info', '| :fg-success:───▶︎ ' . (__('Box compatible avec éteindre la LED', __FILE__)) . '::/fg: ' . (__('Non', __FILE__)));
            }

            // LED Box      
            if ($Setting['has_led_strip'] == 1) {
                //Animation LED
                log::add('Freebox_OS', 'info', '| :fg-success:───▶︎ ' . (__('Box compatible avec les LED rouges', __FILE__)) . ':/fg:');
                $listValue = "organic|" . __('Organique', __FILE__) . ";static|" . __('Statique', __FILE__) . ";breathing|" . __('Respiration', __FILE__) . ";rain|" . __('Pluie', __FILE__) . ";trail|" . __('Chenillard', __FILE__) . ";wave|" . __('Vague', __FILE__);
                $led_strip_animation = $LCD->AddCommand(__('Animation du bandeau lumineux', __FILE__), 'led_strip_animation', "info", 'string', null, null, null, 0, '', '', '', $iconled_strip_animation, 0, '0', 100, $order++, 2, $updateicon, true, false, true);
                $LCD->AddCommand(__('Choix animation du bandeau lumineux', __FILE__), 'led_strip_animation_action', 'action', 'select', null, null, null, 1, $led_strip_animation, 'default', 0, $iconled_strip_animation, 1, '0', 100, $order++, '0', $updateicon, false, null, true, null, null, null, null, null, null, null, null, $listValue);
                // Luminosité du bandeau LED
                $led_strip_brightness = $LCD->AddCommand(__('Etat Luninosité du bandeau LED', __FILE__), 'led_strip_brightness', "info", 'numeric', null, '%', null, 0, '', '', '', $iconbrightness, 1, '0', 100, $order++, 2, $updateicon, true, false, true);
                $LCD->AddCommand(__('Luninosité du bandeau LED', __FILE__), 'led_strip_brightness_action', 'action', 'slider', null, '%', null, 1, $led_strip_brightness, 'default', 0, $iconbrightness, 1, '0', 100, $order++, '0', $updateicon, false, null, true, null, 'floor(#value#)');
                // Activation du bandeau LED
                $led_strip = $LCD->AddCommand(__('Etat du bandeau de LED', __FILE__), 'led_strip_enabled', 'info', 'binary', null, null, 'SWITCH_STATE', 0, null, null, 0, $iconled_strip, 0, null, null, $order++, 1, true, 'never', null, true, null, null, null, null, null, null, null, null);
                $LCD->AddCommand(__('Bandeau LED On', __FILE__), 'led_strip_enabledOn', 'action', 'other', 'core::toggleLine', null, 'SWITCH_ON', 1, $led_strip, 'led_strip_enabled', 0, $iconled_strip, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);
                $LCD->AddCommand(__('Bandeau LED Off', __FILE__), 'led_strip_enabledOff', 'action', 'other', 'core::toggleLine', null, 'SWITCH_OFF', 1, $led_strip, 'led_strip_enabled', 0, $iconled_strip, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);
                // Utilisation planning
                //  $use_planning = $LCD->AddCommand(__('Planning Activé', __FILE__), 'use_planning', 'info', 'binary', null, null, 'SWITCH_STATE', 0, null, null, 0, $iconuse_planning, 0, null, null, $order++, 1, true, 'never', null, true, null, null, null, null, null, null, null, null);
                // $LCD->AddCommand(__('Planning On', __FILE__), 'use_planningOn', 'action', 'other', 'core::toggleLine', null, 'SWITCH_ON', 1, $use_planning, 'use_planning', 0, $iconuse_planningON, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);
                //$LCD->AddCommand(__('Planning Off', __FILE__), 'use_planningOff', 'action', 'other', 'core::toggleLine', null, 'SWITCH_OFF', 1, $use_planning, 'use_planning', 0, $iconuse_planningOFF, 1, null, null, $order++, '0', true, 'never', null, true, null, null, null, null, null, null, null, null);
            } else {
                log::add('Freebox_OS', 'info', '| :fg-success:───▶︎ ' . (__('Box compatible avec les LED rouges', __FILE__)) . '::/fg: ' . (__('Non', __FILE__)));
            }
        }
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }

    // $_refresh = true (createEq_management, Free_Refresh::refresh_management) : liste des profils seule, sans création d'équipement.
    // Renvoie la liste « id|nom;id|nom » des profils, triée par nom, et met à jour la commande « Sélection du contrôle parental » de Gestion réseau si elle existe.
    public static function createEq_parental($logicalinfo, $templatecore_V4, $order = 0, $_refresh = false)
    {
        if (!$_refresh) {
            log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['parentalName'] . ' ──');
        } else {
            log::add('Freebox_OS', 'debug', '| :fg-info:───▶︎ ' . (__('Recherche des profils du contrôle parental', __FILE__)) . ':/fg:');
        }
        $Free_API = new Free_API();
        $result = $Free_API->universal_get('universalAPI', null, null, 'network_control', !$_refresh, !$_refresh, true, true);
        if (isset($result['result'])) {
            $parental_profiles = array(); // id => nom, pour la liste « Sélection du contrôle parental » de l'équipement Gestion réseau
            $profiles_by_mac = array(); // adresse MAC => (id du profil => nom) : un appareil peut être dans plusieurs profils
            foreach ($result['result']  as $Equipement) {
                if (isset($Equipement['profile_id'], $Equipement['profile_name'])) {
                    $parental_profiles[$Equipement['profile_id']] = str_replace(array('|', ';'), ' ', $Equipement['profile_name']); // | et ; réservés au format de la liste
                    // Adresses MAC du profil (chaînes ou objets selon la version de l'API)
                    foreach ((array) ($Equipement['macs'] ?? array()) as $profileMac) {
                        $profileMac = Free_Refresh::macKey(is_array($profileMac) ? ($profileMac['mac'] ?? ($profileMac['id'] ?? '')) : $profileMac);
                        if ($profileMac !== '') {
                            $profiles_by_mac[$profileMac][(string) $Equipement['profile_id']] = $Equipement['profile_name'];
                        }
                    }
                }
                if ($_refresh) {
                    continue;
                }
                log::add('Freebox_OS', 'debug', '| :fg-success:───▶︎ ' . (__('Début de création des commandes spécifiques pour le contrôle parental', __FILE__)) . ' :/fg:');
                $Templateparent = 'Freebox_OS::Parental';
                $iconparent_allowed = 'fas fa-user-check icon_green';
                $iconparent_denied = 'fas fa-user-lock icon_red';
                $iconparent_temp = 'fas fa-user-clock icon_blue';

                $category = 'default';
                $Equipement['name'] = preg_replace('/\'+/', ' ', $Equipement['profile_name']); // Suppression '
                log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Nom du controle parental', __FILE__)) . ' : ' . $Equipement['profile_name']);
                $parental = Freebox_OS::AddEqLogic($Equipement['profile_name'], 'parental_' . $Equipement['profile_id'], $category, true, 'parental', null, $Equipement['profile_id'], '*/5 * * * *', null, null, 'parental_controls', false, null, true);
                // Image du profil (profile_icon fourni par network_control, comme les icônes des appareils réseau) : téléchargée depuis la box au format des icônes du plugin, sinon image par défaut
                $profileIcon = self::downloadBoxImage($Equipement['profile_icon'] ?? '', 'parental_', true);
                if ($parental->getConfiguration('profile_icon', '') !== $profileIcon) {
                    $parental->setConfiguration('profile_icon', $profileIcon);
                    $parental->save(true);
                }
                $StatusParental = $parental->AddCommand(__('Etat', __FILE__), 'current_mode', "info", 'string', $Templateparent, null, null, 1, '', '', '', '', 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, true);
                $parental->AddCommand(__('Autoriser', __FILE__), 'allowed', 'action', 'other', null, null, null, 1, $StatusParental, 'parentalStatus', 0, $iconparent_allowed, 0, 'default', 'default', $order++, '0', false, false, null, true);
                $parental->AddCommand(__('Bloquer', __FILE__), 'denied', 'action', 'other', null, null, null, 1, $StatusParental, 'parentalStatus', 0, $iconparent_denied, 0, 'default', 'default', $order++, '0', false, false, null, true);
                $listValue = '1800|0h30;3600|1h00;5400|1h30;7200|2h00;10800|3h00;14400|4h00';
                $parental->AddCommand(__('Autoriser-Bloquer Temporairement', __FILE__), 'tempDenied', 'action', 'select', null, null, null, 1, $StatusParental, 'parentalStatus', '', $iconparent_temp, 0, 'default', 'default', $order++, '0', false, false, '', true, null, null, null, null, null, null, null, null, $listValue);
                $StatusParental = $parental->AddCommand(__('Vacances associées au profil', __FILE__), 'cdayranges', "info", 'string', null, null, null, 1, '', '', '', '', 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, true);
                $StatusParental = $parental->AddCommand(__('Appareils associées au profil', __FILE__), 'macs', "info", 'string', null, null, null, 1, '', '', '', '', 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, true);
                $StatusParental = $parental->AddCommand(__('Pauses planifiées', __FILE__), 'rules', "info", 'string', null, null, null, 1, '', '', '', '', 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, true);
                // Fin de l'autorisation / du blocage temporaire (timestamp, 0 = aucun) : chrono du widget, commande masquée
                $parental->AddCommand(__('Fin du mode temporaire', __FILE__), 'override_until', 'info', 'numeric', null, null, null, 1, 'default', 'default', 0, null, 0, 'default', 'default', $order++, '0', false, true);
            }
            // Équipement Gestion réseau : liste de choix des profils « id|nom;id|nom », triée par nom (ordre alphabétique, sans tenir compte des majuscules)
            asort($parental_profiles, SORT_NATURAL | SORT_FLAG_CASE);
            // Profils de chaque appareil des équipements réseau, recalculés en entier avec tous les profils (profils supprimés retirés)
            // « control_parental_list » : id => nom ; « control_parental » : noms séparés par des virgules (fenêtre d'information de l'appareil)
            $parental_changed = 0;
            foreach (Free_Refresh::networkCmdsByMac() as $networkMac => $cmdList) {
                $parentalList = $profiles_by_mac[$networkMac] ?? array();
                natcasesort($parentalList);
                $text = implode(', ', $parentalList);
                foreach ($cmdList as $networkCmd) {
                    if ($networkCmd->getConfiguration('control_parental_list', array()) != $parentalList || (string) $networkCmd->getConfiguration('control_parental', '') !== $text) {
                        $networkCmd->setConfiguration('control_parental_list', $parentalList);
                        $networkCmd->setConfiguration('control_parental', $text);
                        $networkCmd->save(true);
                        $parental_changed++;
                    }
                }
            }
            log::add('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('Mise à jour des profils des appareils', __FILE__)) . ' ::/fg: ' . $parental_changed);
            // Option vide en tête : chaque choix réel déclenche l'envoi de sa valeur (la première option affichée ne peut pas être « choisie »)
            $parental_profile_list = '|' . __('-- Choisir --', __FILE__) . ';' . implode(';', array_map(function ($id, $name) {
                return $id . '|' . $name;
            }, array_keys($parental_profiles), $parental_profiles)) . ';none|' . __('Aucun profil (supprimer du profil actuel)', __FILE__); // « none » : appareil retiré de son profil
            // Mise à jour de la liste de la commande « Sélection du contrôle parental » de Gestion réseau (créée par createEq_management)
            $EqLogic = eqLogic::byLogicalId($logicalinfo['managementID'], 'Freebox_OS');
            $profileCmd = is_object($EqLogic) ? $EqLogic->getCmd('action', 'profile_id') : null;
            log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('Liste des profils', __FILE__)) . ' : ' . $parental_profile_list);
            if (!is_object($profileCmd)) {
                if (!$_refresh) {
                    log::add('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . (__('Commande "Sélection du contrôle parental" absente : relancer la recherche de Gestion réseau', __FILE__)) . ':/fg:');
                }
            } elseif ($profileCmd->getConfiguration('listValue', '') !== $parental_profile_list) {
                $profileCmd->setConfiguration('listValue', $parental_profile_list);
                $profileCmd->save(true);
                log::add('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('Mise à jour de la liste des profils du contrôle parental', __FILE__)) . ':/fg:');
            } else {
                log::add('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('Liste des profils du contrôle parental inchangée', __FILE__)) . ':/fg:');
            }
        } else {
            $parental_profile_list = '';
            log::add('Freebox_OS', 'debug', ':fg-warning: ───▶︎' . (__('AUCUN CONTROLE PARENTAL', __FILE__)) . ' :/fg:──');
        }
        if (!$_refresh) {
            log::add('Freebox_OS', 'debug', '└────────────────────');
        }
        return $parental_profile_list;
    }
    private static function createEq_phone($logicalinfo, $templatecore_V4, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['phoneName'] . ' ──');
        $iconmissed = 'icon techno-phone1 icon_red';
        $iconaccepted = 'icon techno-phone3 icon_blue';
        $iconoutgoing = 'icon techno-phone2 icon_green';
        $iconDell_call = 'fas fa-magic icon_red';
        $iconRead_call = 'fab fa-readme icon_blue';
        $iconvoicemail = 'fas fa-voicemail icon_blue';
        $iconvoicemaillist = 'fas fa-voicemail icon_green';
        $updateicon = false;

        $phone = Freebox_OS::AddEqLogic($logicalinfo['phoneName'], $logicalinfo['phoneID'], 'default', false, null, null, null, '*/30 * * * *', null, null, 'system', true, null, true);
        $phone->AddCommand(__('Nb Manqués', __FILE__), 'missed', 'info', 'numeric', $templatecore_V4 . 'badge', null, null, 1, 'default', 'default', 0, $iconmissed, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, true, null, null, null, null);
        $phone->AddCommand(__('Liste Manqués', __FILE__), 'listmissed', 'info', 'string', null, null, null, 1, 'default', 'default', 0, $iconmissed, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, null, null, null, null, 'NONAME');
        $phone->AddCommand(__('Nb Reçus', __FILE__), 'accepted', 'info', 'numeric', $templatecore_V4 . 'badge', null, null, 1, 'default', 'default', 0, $iconaccepted, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, true, null, null, null, null);
        $phone->AddCommand(__('Liste Reçus', __FILE__), 'listaccepted', 'info', 'string', null, null, null, 1, 'default', 'default', 0, $iconaccepted, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, null, null, null, null, 'NONAME');
        $phone->AddCommand(__('Nb Manqués (nouveau)', __FILE__), 'missed_new', 'info', 'numeric', $templatecore_V4 . 'badge', null, null, 0, 'default', 'default', 0, $iconmissed, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, true, null, null, null, null);
        $phone->AddCommand(__('Liste Manqués (nouveau)', __FILE__), 'listmissed_new', 'info', 'string', null, null, null, 0, 'default', 'default', 0, $iconmissed, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, null, null, null, null, 'NONAME');
        $phone->AddCommand(__('Nb Reçus (nouveau)', __FILE__), 'accepted_new', 'info', 'numeric', $templatecore_V4 . 'badge', null, null, 0, 'default', 'default', 0, $iconaccepted, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, true, null, null, null, null);
        $phone->AddCommand(__('Liste Reçus (nouveau)', __FILE__), 'listaccepted_new', 'info', 'string', null, null, null, 0, 'default', 'default', 0, $iconaccepted, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, null, null, null, null, 'NONAME');
        $phone->AddCommand(__('Nb Emis', __FILE__), 'outgoing', 'info', 'numeric', $templatecore_V4 . 'badge', null, null, 1, 'default', 'default', 0, $iconoutgoing, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, true, null, null, null, null);
        $phone->AddCommand(__('Liste Emis', __FILE__), 'listoutgoing', 'info', 'string', null, null, null, 1, 'default', 'default', 0, $iconoutgoing, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, null, null, null, null, 'NONAME');
        $phone->AddCommand(__('Vider le journal d appels', __FILE__), 'phone_dell_call', 'action', 'other', 'default', null, null,  1, 'default', 'default', 0, $iconDell_call, 1, 'default', 'default', $order++, '0', $updateicon, false, null, true);
        $phone->AddCommand(__('Tout marquer comme lu', __FILE__), 'phone_read_call', 'action', 'other', 'default', null, null,  1, 'default', 'default', 0, $iconRead_call, 0, 'default', 'default', $order++, '0', $updateicon, false, null, true);

        $phone->AddCommand(__('Nb de message vocal', __FILE__), 'voicemail_nb', 'info', 'numeric', $templatecore_V4 . 'badge', null, null, 1, 'default', 'default', 0, $iconvoicemail, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, true, null, null, null, null);
        $phone->AddCommand(__('Liste des messages vocaux', __FILE__), 'voicemail_list', 'info', 'string', null, null, null, 0, 'default', 'default', 0, $iconvoicemaillist, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, null, null, null, null, 'NONAME');
        $phone->AddCommand(__('Liste des messages vocaux (nouveau)', __FILE__), 'voicemail_list_new', 'info', 'string', null, null, null, 0, 'default', 'default', 0, $iconvoicemaillist, 1, 'default', 'default',  $order++, '0', $updateicon, true, false, null, null, null, null, 'NONAME');
        $phone->AddCommand(__('Effacer tous les messages vocaux', __FILE__), 'voicemail_dell', 'action', 'other', 'default', null, null,  1, 'default', 'default', 0, $iconDell_call, 1, 'default', 'default', $order++, '0', $updateicon, false, null, true);
        $phone->AddCommand(__('Marquer tous les messages vocaux comme lu', __FILE__), 'voicemail_call', 'action', 'other', 'default', null, null,  1, 'default', 'default', 0, $iconRead_call, 0, 'default', 'default', $order++, '0', $updateicon, false, null, true);
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }

    // Liste des types de périphériques (lan/browser/types) et téléchargement des icônes
    // $_refresh = true (Free_Refresh::refresh_management) : liste seule, sans icônes ni log détaillé
    /**
     * Télécharge une image hébergée par la box (/resources/images/...) dans data/img/icons/<prefixe><nom>.png.
     * $_card = true : image mise au format des icônes du plugin (voir boxImageCard).
     * Renvoie le chemin web de l'image (plugins/Freebox_OS/data/img/icons/...), ou '' si indisponible.
     */
    public static function downloadBoxImage($_iconPath, $_prefix = '', $_card = false)
    {
        $iconPath = (string) $_iconPath;
        // On n'accepte que les images hébergées par la box
        if (strpos($iconPath, '/resources/images/') !== 0) {
            return '';
        }
        $name = preg_replace('/[^a-z0-9_]/i', '', pathinfo($iconPath, PATHINFO_FILENAME));
        if ($name === '') {
            return '';
        }
        // Nom de l'image mise au format : versionné par CARD_STYLE, se termine toujours par « _card.png » (testé par l'interface)
        $fileName = $_prefix . $name . ($_card ? '_' . self::CARD_STYLE . '_card' : '') . '.png';
        $destDir = __DIR__ . '/../../data/img/icons/';
        $webPath = 'plugins/Freebox_OS/data/img/icons/' . $fileName;
        if (file_exists($destDir . $fileName)) {
            return $webPath;
        }
        $rawFile = $destDir . $_prefix . $name . '.png';
        if ($_card) {
            // Suppression des images d'un ancien style
            foreach ((array) glob($destDir . $_prefix . $name . '_*card.png') as $oldCard) {
                @unlink($oldCard);
            }
            // Image brute déjà téléchargée : mise au format sans nouvel appel à la box
            if (file_exists($rawFile)) {
                $raw = (string) file_get_contents($rawFile);
                $card = self::boxImageCard($raw);
                if ($card !== $raw && file_put_contents($destDir . $fileName, $card) !== false) {
                    return $webPath;
                }
            }
        }
        $serveur = trim(config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS'));
        if ($serveur === '' || (!is_dir($destDir) && !mkdir($destDir, 0775, true))) {
            return '';
        }
        try {
            $http = new com_http('http://' . $serveur . $iconPath);
            $content = $http->exec(10, 2);
        } catch (Exception $e) {
            log::add('Freebox_OS', 'debug', '[Download Icon] ' . $iconPath . ' : ' . $e->getMessage());
            return '';
        }
        // Vérifie la signature PNG pour ne pas enregistrer une page d'erreur
        if (is_string($content) && $_card && strncmp($content, "\x89PNG\r\n\x1a\n", 8) === 0) {
            // Image brute conservée pour régénérer l'image si le style change
            @file_put_contents($rawFile, $content);
            $content = self::boxImageCard($content);
        }
        if (!is_string($content) || strncmp($content, "\x89PNG\r\n\x1a\n", 8) !== 0 || file_put_contents($destDir . $fileName, $content) === false) {
            log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ [' . (__('Téléchargement des icônes', __FILE__)) . '] ::/fg: '  . $iconPath . ' - ' . (__('fichier invalide', __FILE__)));
            return '';
        }
        log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ [' . (__('Téléchargement des icônes', __FILE__)) . '] ::/fg: '  . $iconPath . ' ───▶︎ ' . $fileName);
        return $webPath;
    }

    /**
     * Met une image (PNG) au format des icônes du plugin (core/img/*.png : 309 x 348 px), avec le fond de airmedia.png :
     * carré rouge de 309 px aux coins arrondis, image centrée en blanc avec une ombre portée en diagonale, marge transparente en bas.
     * Sans l'extension GD, l'image est renvoyée telle quelle.
     */
    private static function boxImageCard($_png)
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return $_png;
        }
        $source = @imagecreatefromstring($_png);
        if ($source === false) {
            return $_png;
        }
        $width = 309;
        $height = 348;
        $radius = 28;
        $padding = 45;
        $card = imagecreatetruecolor($width, $height);
        imagealphablending($card, false);
        imagesavealpha($card, true);
        imagefill($card, 0, 0, imagecolorallocatealpha($card, 0, 0, 0, 127));
        // Carré arrondi rouge (couleurs de airmedia.png)
        $background = imagecolorallocate($card, 155, 53, 53);
        $shadow = imagecolorallocate($card, 107, 37, 37);
        $last = $width - 1;
        imagefilledrectangle($card, $radius, 0, $last - $radius, $last, $background);
        imagefilledrectangle($card, 0, $radius, $last, $last - $radius, $background);
        foreach (array(array($radius, $radius), array($last - $radius, $radius), array($radius, $last - $radius), array($last - $radius, $last - $radius)) as $center) {
            imagefilledellipse($card, $center[0], $center[1], $radius * 2, $radius * 2, $background);
        }
        // Image centrée dans le carré, proportions conservées (calque transparent de la taille du carré)
        $layer = imagecreatetruecolor($width, $width);
        imagealphablending($layer, false);
        imagesavealpha($layer, true);
        imagefill($layer, 0, 0, imagecolorallocatealpha($layer, 0, 0, 0, 127));
        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $box = $width - 2 * $padding;
        $scale = min($box / $srcW, $box / $srcH);
        $dstW = (int) round($srcW * $scale);
        $dstH = (int) round($srcH * $scale);
        imagecopyresampled($layer, $source, (int) (($width - $dstW) / 2), (int) (($width - $dstH) / 2), 0, 0, $dstW, $dstH, $srcW, $srcH);
        // Image passée en blanc (comme airmedia.png), transparence conservée
        for ($y = 0; $y < $width; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $alpha = (imagecolorat($layer, $x, $y) >> 24) & 0x7F;
                if ($alpha < 127) {
                    imagesetpixel($layer, $x, $y, imagecolorallocatealpha($layer, 255, 255, 255, $alpha));
                }
            }
        }
        // Ombre portée vers le bas à droite : un pixel est dans l'ombre si l'image ou l'ombre couvre son voisin en haut à gauche
        $inShadow = array_fill(0, $width, false);
        for ($y = 1; $y < $width; $y++) {
            $row = array_fill(0, $width, false);
            for ($x = 1; $x < $width; $x++) {
                $opaque = ((imagecolorat($layer, $x - 1, $y - 1) >> 24) & 0x7F) < 64;
                $row[$x] = $opaque || $inShadow[$x - 1];
                if ($row[$x] && ((imagecolorat($card, $x, $y) >> 24) & 0x7F) < 64) {
                    imagesetpixel($card, $x, $y, $shadow);
                }
            }
            $inShadow = $row;
        }
        imagealphablending($card, true);
        imagecopy($card, $layer, 0, 0, 0, 0, $width, $width);
        ob_start();
        imagepng($card);
        $result = ob_get_clean();
        imagedestroy($source);
        imagedestroy($layer);
        imagedestroy($card);
        return is_string($result) && $result !== '' ? $result : $_png;
    }

    // Libellé d'une langue de la box (code Freebox : fra, eng, ita) ; code brut si la langue est inconnue
    public static function langLabel($code)
    {
        $labels = array(
            'fra' => __('Français', __FILE__),
            'eng' => __('Anglais', __FILE__),
            'ita' => __('Italien', __FILE__)
        );
        return $labels[$code] ?? $code;
    }
    // Nom d'appareil réseau utilisable comme nom de commande Jeedom (caractères interdits remplacés)
    public static function cleanHostName($name)
    {
        $replace_device_type = array(
            ' ' => ' ',
            '/' => ' ',
            '/\'+/' => ' ',
            '\\' => ' ',
            'É' => 'E',
            '\"' => ' ',
            "\'" => ' ',
            "[" => '',
            "]" => '',
            "'" => ' '
        );
        return str_replace(array_keys($replace_device_type), $replace_device_type, (string) $name);
    }

    public static function createEq_management_types($destDir = null, $_refresh = false)
    {
        log::add('Freebox_OS', 'debug', '| :fg-info:───▶︎ ' . ($_refresh ? __('Recherche des types de périphériques', __FILE__) : __('Recherche des types de périphériques et icônes des équipements', __FILE__)) . ':/fg:');
        $Free_API = new Free_API();
        $result = $Free_API->universal_get('universalAPI', null, null, 'lan/browser/types', true, true, null); // requête et résultat JSON dans le log (recherche et actualisation)
        if (!is_array($result)) {
            log::add('Freebox_OS', 'debug', '[Types] ' . __('Aucun type de périphérique récupéré', __FILE__));
            return array(
                'types' => '',
                'categories' => '',
                'category_by_type' => array(),
                'name_by_type' => array()
            );
        }
        // Tri par ordre alphabétique du nom affiché (sans tenir compte des majuscules ni des accents si l'extension intl est présente)
        $collator = class_exists('Collator') ? new Collator('fr_FR') : null;
        usort($result, function ($a, $b) use ($collator) {
            $nameA = (string) ($a['name'] ?? '');
            $nameB = (string) ($b['name'] ?? '');
            return ($collator !== null) ? $collator->compare($nameA, $nameB) : strnatcasecmp($nameA, $nameB);
        });

        // Dossier de destination : __DIR__ correspond à core/class/.
        if ($destDir === null) {
            $destDir = __DIR__ . '/../../data/img/icons/';
        }
        // Icônes téléchargées à la recherche (toutes, remplacées) et à l'actualisation (seulement celles qui manquent)
        $canDownload = true;
        if ($canDownload && !is_dir($destDir) && !mkdir($destDir, 0775, true)) {
            log::add('Freebox_OS', 'error', '[Download Icon] mkdir : ' . $destDir);
            $canDownload = false;
        }
        $serveur = trim(config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS'));
        if ($serveur === '') {
            $canDownload = false;
        }

        $list = array();
        $listCategory = array();
        $categoryByType = array();
        $nameByType = array();
        $ok = 0;
        $ko = 0;
        foreach ($result as $item) {
            if (!isset($item['type'], $item['name'])) {
                continue;
            }
            $list[] = $item['type'] . '|' . $item['name'];
            $nameByType[$item['type']] = $item['name'];
            if (!empty($item['category'])) {
                $listCategory[] = $item['type'] . '|' . $item['category'];
                $categoryByType[$item['type']] = $item['category'];
            }

            if (!$canDownload) {
                continue;
            }
            $icon = $item['icon'] ?? '';
            $type = preg_replace('/[^a-z0-9_]/i', '', (string) $item['type']);
            // On n'accepte que les icônes hébergées par la box.
            if ($type === '' || strpos($icon, '/resources/images/') !== 0) {
                continue;
            }
            $file = $destDir . 'host_' . $type . '.png';
            // Recherche : icône toujours remplacée par celle de la box ; actualisation : seulement si elle manque
            if ($_refresh && file_exists($file)) {
                continue;
            }
            try {
                $http = new com_http('http://' . $serveur . $icon);
                $content = $http->exec(10, 2);
            } catch (Exception $e) {
                $ko++;
                log::add('Freebox_OS', 'debug', '[Download Icon] ' . $icon . ' : ' . $e->getMessage());
                continue;
            }
            // Vérifie la signature PNG pour ne pas enregistrer une page d'erreur.
            if (!is_string($content) || strncmp($content, "\x89PNG\r\n\x1a\n", 8) !== 0) {
                $ko++;
                log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ [' . (__('Téléchargement des icônes', __FILE__)) . '] ::/fg: '  . $icon . ' - ' . (__('fichier invalide', __FILE__)));
                continue;
            }
            if (file_put_contents($file, $content) === false) {
                $ko++;
                log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ [' . (__('Téléchargement des icônes', __FILE__)) . '] ::/fg: '  . $file . ' - ' . (__('écriture impossible', __FILE__)));
                continue;
            }
            $ok++;
        }
        // Box Freebox : l'icône de l'API ne correspond pas à celle de l'interface Freebox OS, on découpe le sprite de l'interface
        // pour toutes les box qu'il contient (certaines, comme freebox_wifi, ne sont pas dans la liste des types)
        if ($canDownload) {
            $logSprite = ':fg-info:───▶︎ [' . (__('Icône Freebox OS', __FILE__)) . '] ::/fg: ';
            if (!function_exists('imagecreatefromstring')) {
                log::add('Freebox_OS', 'debug', $logSprite . __('Extension PHP GD absente, utilisation des icônes de l\'API', __FILE__));
            } else {
                try {
                    log::add('Freebox_OS', 'debug', $logSprite . __('Téléchargement de', __FILE__) . ' /resources/css/fbx.css');
                    $http = new com_http('http://' . $serveur . '/resources/css/fbx.css');
                    $css = (string) $http->exec(10, 2);
                    $sprite = false;
                    if (preg_match('/url\(["\']?[^"\')]*\/(spriter-generated-lan\.png)/', $css, $match)) {
                        log::add('Freebox_OS', 'debug', $logSprite . __('Téléchargement de', __FILE__) . ' /resources/images/' . $match[1]);
                        $http = new com_http('http://' . $serveur . '/resources/images/' . $match[1]);
                        $sprite = @imagecreatefromstring((string) $http->exec(10, 2));
                        if ($sprite === false) {
                            log::add('Freebox_OS', 'debug', $logSprite . __('Sprite invalide, utilisation des icônes de l\'API', __FILE__));
                        } else {
                            log::add('Freebox_OS', 'debug', $logSprite . __('Sprite chargé', __FILE__) . ' (' . imagesx($sprite) . 'x' . imagesy($sprite) . ')');
                        }
                    } else {
                        log::add('Freebox_OS', 'debug', $logSprite . __('Sprite introuvable dans fbx.css, utilisation des icônes de l\'API', __FILE__));
                    }
                    if ($sprite !== false) {
                        preg_match_all('/\.lan-(freebox_[a-z0-9_]+)-on\s*\{\s*background-position:\s*(-?\d+)(?:px)?\s+(-?\d+)(?:px)?/i', $css, $matches, PREG_SET_ORDER);
                        if (empty($matches)) {
                            log::add('Freebox_OS', 'debug', $logSprite . __('Aucune position trouvée dans fbx.css, utilisation des icônes de l\'API', __FILE__));
                        }
                        foreach ($matches as $match) {
                            $file = $destDir . 'host_' . $match[1] . '.png';
                            // Actualisation : seulement si l'icône manque
                            if ($_refresh && file_exists($file)) {
                                continue;
                            }
                            $crop = imagecreatetruecolor(60, 60);
                            imagealphablending($crop, false);
                            imagesavealpha($crop, true);
                            imagefill($crop, 0, 0, imagecolorallocatealpha($crop, 0, 0, 0, 127));
                            imagecopy($crop, $sprite, 0, 0, -(int) $match[2], -(int) $match[3], 60, 60);
                            if (imagepng($crop, $file)) {
                                log::add('Freebox_OS', 'debug', $logSprite . $match[1] . ' : ' . __('position', __FILE__) . ' ' . $match[2] . 'px ' . $match[3] . 'px -> host_' . $match[1] . '.png');
                                $ok++;
                            } else {
                                log::add('Freebox_OS', 'debug', $logSprite . $match[1] . ' : ' . __('écriture impossible', __FILE__) . ' ' . $file);
                                $ko++;
                            }
                        }
                    }
                } catch (Exception $e) {
                    log::add('Freebox_OS', 'debug', $logSprite . $e->getMessage() . ' - ' . __('utilisation des icônes de l\'API', __FILE__));
                }
            }
        }
        $listType = implode(';', $list);
        $listCategoryType = implode(';', $listCategory);
        if (!$_refresh || $ok + $ko > 0) {
            log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Téléchargement des icônes', __FILE__)) . ' ::/fg: OK : ' . $ok . ' - KO : ' . $ko);
        }
        log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Liste des types', __FILE__)) . ' ::/fg: ' . $listType);
        log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Liste des catégories', __FILE__)) . ' ::/fg: ' . $listCategoryType);
        if (!empty($nameByType)) {
            // Correspondances type => catégorie / nom, utilisées pour le tri des appareils réseau (24 h)
            cache::set('Freebox_OS::types_info', array('category' => $categoryByType, 'name' => $nameByType), 86400);
        }
        return array(
            'types' => $listType,
            'categories' => $listCategoryType,
            'category_by_type' => $categoryByType,
            'name_by_type' => $nameByType
        );
    }

    private static function createEq_management($logicalinfo, $templatecore_V4, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['managementName'] . ' ──');
        $icon_dhcp = 'fas fa-network-wired icon_blue';
        $icon_dhcp_on = 'fas fa-toggle-on icon_green'; // options DHCP : activer
        $icon_dhcp_off = 'fas fa-toggle-off icon_red'; // options DHCP : désactiver
        $icon_host_type = 'fas fa-laptop icon_green';
        $icon_method = 'fas fa-list icon_orange';
        $icon_add_del_ip = 'fas fa-network-wired icon_blue';
        $icon_primary_name = 'fas fa-book icon_blue';
        $icon_comment = 'far fa-comment icon_orange';
        $updateWidget = false;
        // Pour test Visibilité
        $_IsVisible = 0;

        // Création de l'équipement
        $EqLogic = Freebox_OS::AddEqLogic($logicalinfo['managementName'], $logicalinfo['managementID'], 'default', false, null, null, null, '0 0 1 1 *', null, null, 'system', true, null, true);
        // Options DHCP : commandes "Basculer" remplacées par une commande On et une commande Off (créées plus bas)
        foreach (array('sticky_assign', 'always_broadcast', 'ignore_out_of_range_hint') as $dhcpOption) {
            $toggleCmd = $EqLogic->getCmd('action', $dhcpOption . 'Toggle');
            if (is_object($toggleCmd)) {
                log::add('Freebox_OS', 'debug', '| :fg-warning:───▶︎ ' . (__('Suppression de la commande', __FILE__)) . ' ::/fg: ' . $toggleCmd->getName() . ' (' . $dhcpOption . 'Toggle)');
                $toggleCmd->remove();
            }
        }
        // Nettoyage : les choix sont mémorisés dans le cache (Free_Update::update_management), plus dans des commandes info
        foreach (array('host_info', 'host_type_info', 'method_info', 'add_del_ip_info', 'primary_name_info', 'comment_info', 'profile_id_info', 'mac_filter_info') as $infoId) {
            $infoCmd = $EqLogic->getCmd('info', $infoId);
            if (!is_object($infoCmd)) {
                continue;
            }
            // Commandes action liées à cette info : lien retiré
            foreach ($EqLogic->getCmd('action') as $actionCmd) {
                if ((string) $actionCmd->getValue() === (string) $infoCmd->getId()) {
                    $actionCmd->setValue('');
                    $actionCmd->save(true);
                }
            }
            log::add('Freebox_OS', 'debug', '| :fg-warning:───▶︎ ' . (__('Suppression de la commande', __FILE__)) . ' ::/fg: ' . $infoCmd->getName() . ' (' . $infoId . ')');
            $infoCmd->remove();
        }
        // Création des commandes pour le type de périphérique
        $result = self::createEq_management_types();
        // Option vide en tête : chaque choix réel déclenche l'envoi de sa valeur
        $host_type_list = '|' . __('-- Choisir --', __FILE__) . ';' . $result['types'];
        // $result['categories'] : liste "type|catégorie" disponible pour une autre commande select
        $EqLogic->AddCommand(__('Sélection Type de périphérique', __FILE__), 'host_type', 'action', 'select', null, null, null, $_IsVisible, 'default', 'default', 0, $icon_host_type, 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, null, $host_type_list, null, null);


        // Méthode de modification : liste de choix « valeur|libellé;valeur|libellé », triée par libellé (ordre alphabétique, sans tenir compte des majuscules)
        $methods = array(
            'PROFILE'       => __('Profil Parental : Ajouter / Supprimer / Changer de profil', __FILE__),
            'MAC_FILTER'    => __('Filtrage MAC : Ajouter / Supprimer / Changer de liste', __FILE__),
            'LEASE'         => __('IP fixe : Ajouter / Supprimer / Modifier', __FILE__),
            'DEVICE'        => __('Modifier le nom / type de l\'appareil', __FILE__),
            'POST_WOL'      => __('Wake on LAN', __FILE__)
        );
        asort($methods, SORT_NATURAL | SORT_FLAG_CASE); // tri conservé pour les libellés traduits
        $method_list = '|' . __('-- Choisir --', __FILE__) . ';' . implode(';', array_map(function ($value, $label) {
            return $value . '|' . $label;
        }, array_keys($methods), $methods));
        $EqLogic->AddCommand(__('Sélection modification Appareil', __FILE__), 'method', 'action', 'select', null, null, null, $_IsVisible, 'default', 'default', 0, $icon_method, 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, null, $method_list, null, null);

        $config_message = array(
            'title_disable' => 1,
            'message_placeholder' => (__('Adresse IP (none : supprimer l\'IP fixe)', __FILE__)),
        );

        $EqLogic->AddCommand(__('Choix IP', __FILE__), 'add_del_ip', 'action', 'message', 'default', null, null, $_IsVisible, 'default', 'default', 0, $icon_add_del_ip, 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, null, null, null, null, null, $config_message);

        $config_message = array(
            'title_disable' => 1,
            'message_placeholder' => (__('Nom Appareil', __FILE__)),
        );
        $EqLogic->AddCommand(__('Nom Appareil', __FILE__), 'primary_name', 'action', 'message', 'default', null, null, $_IsVisible, 'default', 'default', 0, $icon_primary_name, 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, null, null, null, null, null, $config_message);

        //Commentaires
        $config_message = array(
            'title_disable' => 1
        );
        $EqLogic->AddCommand(__('Commentaire', __FILE__), 'comment', 'action', 'message', 'default', null, null, $_IsVisible, 'default', 'default', 0, $icon_comment, 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, null, null, null, null, null, $config_message);

        // Commande Action
        $EqLogic->AddCommand(__('Modifier Appareil', __FILE__), 'start', 'action', 'other',  'default', null, null, 0, 'default', 'default', 0, $icon_dhcp, 0, 'default', 'default',  $order++, '0', $updateWidget, false, null, true, null, null, null, null, null);

        // liste des baux statiques
        $EqLogic->AddCommand(__('Baux statiques', __FILE__), 'list_DHCP', 'info', 'string', 'default', null, null, $_IsVisible, 'default', 'default', 0, $icon_add_del_ip, 0, 'default', 'default', $order++, '0', false, false, null, true, null, null, null, null);
        $EqLogic->AddCommand(__('Début plage adresse IP', __FILE__), 'ip_range_start', 'info', 'string', 'default', null, null, $_IsVisible, 'default', 'default', 0, $icon_add_del_ip, 0, 'default', 'default', $order++, '0', false, false, null, true, null, null, null, null);
        $EqLogic->AddCommand(__('Fin plage adresse IP', __FILE__), 'ip_range_end', 'info', 'string', 'default', null, null, $_IsVisible, 'default', 'default', 0, $icon_add_del_ip, 0, 'default', 'default', $order++, '0', false, false, null, true, null, null, null, null);
        $EqLogic->AddCommand(__('Gateway IP', __FILE__), 'gateway', 'info', 'string', 'default', null, null, $_IsVisible, 'default', 'default', 0, $icon_add_del_ip, 0, 'default', 'default', $order++, '0', false, false, null, true, null, null, null, null);

        // Contrôle parental : liste des profils (choix mémorisé par Free_Update::update_management)
        $icon_parental = 'fas fa-user-shield icon_blue';
        $parental_profile_list = self::createEq_parental($logicalinfo, $templatecore_V4, 0, true);
        $EqLogic->AddCommand(__('Sélection du contrôle parental', __FILE__), 'profile_id', 'action', 'select', null, null, null, $_IsVisible, 'default', 'default', 0, $icon_parental, 0, 'default', 'default', 17, '0', false, true, null, true, null, null, null, null, null, null, null, null, $parental_profile_list, null, null);

        // Filtrage MAC : liste choisie (une seule liste par appareil ; « none » : appareil retiré de sa liste)
        $icon_mac_filter = 'fas fa-filter icon_blue';
        $mac_filter_list = '|' . __('-- Choisir --', __FILE__) . ';whitelist|' . __('Liste blanche', __FILE__) . ';blacklist|' . __('Liste noire', __FILE__) . ';none|' . __('Aucune liste (supprimer du filtrage MAC)', __FILE__);
        $EqLogic->AddCommand(__('Sélection du filtrage MAC', __FILE__), 'mac_filter', 'action', 'select', null, null, null, $_IsVisible, 'default', 'default', 0, $icon_mac_filter, 0, 'default', 'default', 18, '0', false, true, null, true, null, null, null, null, null, null, null, null, $mac_filter_list, null, null);
        log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('La commande "Sélection appareil connecté" sera créée par l\'équipement', __FILE__)) . ' : ' . $logicalinfo['networkName'] . ' et/ou ' . $logicalinfo['networkwifiguestName']);

        // Serveur DHCP
        $order = 49;
        // Options DHCP : état (info binaire), puis une commande On et une commande Off
        foreach (
            array(
                'sticky_assign'            => array(__('Etat DHCP Assignation IP fixe par machine', __FILE__), __('DHCP Assignation IP fixe par machine', __FILE__)),
                'always_broadcast'         => array(__('Etat Forcer la réponse en brodcast', __FILE__), __('DHCP Forcer la réponse en brodcast', __FILE__)),
                'ignore_out_of_range_hint' => array(__('Etat Ignorer les requêtes hors de la plage', __FILE__), __('DHCP Ignorer les requêtes hors de la plage', __FILE__)),
            ) as $dhcpOption => $dhcpNames
        ) {
            $DHCP_action = $EqLogic->AddCommand($dhcpNames[0], $dhcpOption, "info", 'binary', null, null, 'SWITCH_STATE', 0, '', '', '', '', 0, 'default',  'default',  $order++,  'default', 'default', true);
            $EqLogic->AddCommand($dhcpNames[1] . ' On', $dhcpOption . 'On', 'action', 'other', 'default', null, 'SWITCH_ON', 1, $DHCP_action, 'default', 0, $icon_dhcp_on, 0, 'default', 'default', $order++, '0', false, false);
            $EqLogic->AddCommand($dhcpNames[1] . ' Off', $dhcpOption . 'Off', 'action', 'other', 'default', null, 'SWITCH_OFF', 1, $DHCP_action, 'default', 0, $icon_dhcp_off, 0, 'default', 'default', $order++, '0', false, false);
        }

        log::add('Freebox_OS', 'debug', '└────────────────────');
    }
    private static function createEq_network($logicalinfo, $templatecore_V4,  $order = 0, $_network = 'LAN')
    {
        if ($_network == 'LAN') {
            $_networkname = $logicalinfo['networkName'];
            $_networkID = $logicalinfo['networkID'];
        } else if ($_network == 'WIFIGUEST') {
            $_networkname = $logicalinfo['networkwifiguestName'];
            $_networkID = $logicalinfo['networkwifiguestID'];
            $icon_search = 'fas fa-broadcast-tower icon_green';
        }
        $icon_search = 'fas fa-search-plus icon_green';

        $updateWidget = false;
        // Pour test Visibilité
        $_IsVisible = 0;
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $_networkname . ': ──');
        $EqLogic = Freebox_OS::AddEqLogic($_networkname, $_networkID, 'default', false, null, null, null, '*/5 * * * *', null, null, 'system', false, null, true);
        // Cron : 2 fois par heure si le WebSocket LAN met déjà à jour en temps réel (à la création comme à chaque recherche)
        Free_Update::update_network('updateCron', $EqLogic, null);
        $EqLogic->AddCommand(__('Rechercher les nouveaux appareils', __FILE__), 'search', 'action', 'other',  $templatecore_V4 . 'line', null, null, true, 'default', 'default', 0, $icon_search, true, 'default', 'default',  $order++, '0', $updateWidget, false, null, true, null, null, null, null, null, null, null, true);
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }
    private static function createEq_netshare($logicalinfo, $templatecore_V4, $order)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['netshareName'] . ' ──');
        $color_on = ' icon_green';
        $color_off = ' icon_red';
        $updateicon = false;

        $netshare = Freebox_OS::AddEqLogic($logicalinfo['netshareName'], $logicalinfo['netshareID'], 'multimedia', false, null, null, null, '5 */12 * * *', null, null, 'system', true, null, true);
        $boucle_num = 1; // 1 = Partage Imprimante - 2 = Partage de fichiers Windows - 3 = Partage Fichier Mac - 4 = Partage Fichier FTP - 5 = SMB2 - 6 = Mot de passe - 7 = Accès invité

        while ($boucle_num <= 7) {
            if ($boucle_num == 1) {
                $name = __('Partage Imprimante', __FILE__);
                $Logical_ID = 'print_share_enabled';
                $icon = 'fas fa-print';
                $template = 'Freebox_OS::Partage Imprimante';
            } else if ($boucle_num == 2) {
                $name = __('Partage de fichiers Windows', __FILE__);
                $Logical_ID = 'file_share_enabled';
                $icon = 'fas fa-share-alt-square';
                $template = 'Freebox_OS::Partage Fichier Windows';
            } else if ($boucle_num == 3) {
                $name = __('Partage de fichiers Mac', __FILE__);
                $Logical_ID = 'mac_share_enabled';
                $icon = 'fas fa-share-alt';
                $template = 'Freebox_OS::Partage Fichier Mac';
            } else if ($boucle_num == 4) {
                $name = __('Partage FTP', __FILE__);
                $Logical_ID = 'FTP_enabled';
                $icon = 'fas fa-handshake';
                $template = 'Freebox_OS::Partage FTP';
            } else if ($boucle_num == 5) {
                $name = __('Activer SMB2 - SMB3', __FILE__);
                $Logical_ID = 'smbv2_enabled';
                $icon = 'fab fa-creative-commons-share';
                $template = 'Freebox_OS::Activer SMBv2';
            } else if ($boucle_num == 6) {
                $name = __('Mot de passe', __FILE__);
                $Logical_ID = 'logon_enabled';
                $icon = 'fas fa-key';
                $template = 'Freebox_OS::Activer Mot de passe';
            } else if ($boucle_num == 7) {
                $name = __('Autoriser les accès invité', __FILE__);
                $Logical_ID = 'guest_allow';
                $icon = 'fab fa-slideshare';
                $template = 'Freebox_OS::Autoriser Invité';
            }
            $order = $boucle_num  + 20;
            log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Boucle pour Création des commandes', __FILE__)) . ' : ' . $name);
            $netshareSTATUS = $netshare->AddCommand($name, $Logical_ID, "info", 'binary', null, null, 'SWITCH_STATE', 0, '', '', '', $icon, 0, 'default', 'default', '0', $boucle_num, $updateicon, true);
            $netshare->AddCommand(__('Activer', __FILE__) . ' ' . $name, $Logical_ID . 'On', 'action', 'other', $template, null, 'SWITCH_ON', 1, $netshareSTATUS, '', 0, $icon . $color_on, 0, 'default', 'default', $order, '0', $updateicon, false);
            $netshare->AddCommand(__('Désactiver', __FILE__) . ' ' . $name, $Logical_ID  . 'Off', 'action', 'other', $template, null, 'SWITCH_OFF', 1, $netshareSTATUS, '', 0, $icon . $color_off, 0, 'default', 'default', $order++, '0', $updateicon, false);
            $boucle_num++;
        }
        // Serveur TFTP : état, puis Activer / Désactiver (PUT tftp/config)
        $tftpState = $netshare->AddCommand(__('Serveur TFTP', __FILE__), 'tftp_enabled', 'info', 'binary', null, null, 'SWITCH_STATE', 0, '', '', '', 'fas fa-server', 0, 'default', 'default', '0', 8, $updateicon, true);
        $netshare->AddCommand(__('Activer', __FILE__) . ' ' . __('Serveur TFTP', __FILE__), 'tftp_enabledOn', 'action', 'other', 'default', null, 'SWITCH_ON', 1, $tftpState, '', 0, 'fas fa-server' . $color_on, 0, 'default', 'default', 29, '0', $updateicon, false);
        $netshare->AddCommand(__('Désactiver', __FILE__) . ' ' . __('Serveur TFTP', __FILE__), 'tftp_enabledOff', 'action', 'other', 'default', null, 'SWITCH_OFF', 1, $tftpState, '', 0, 'fas fa-server' . $color_off, 0, 'default', 'default', 30, '0', $updateicon, false);
        // Ancienne commande "Serveur TFTP ON OFF" (inversait l'état) remplacée par Activer / Désactiver
        $cmd = $netshare->getCmd('action', 'tftp_enabledToggle');
        if (is_object($cmd)) {
            log::add('Freebox_OS', 'debug', '| :fg-warning:───▶︎ ' . (__('Suppression de la commande', __FILE__)) . ' ::/fg: ' . $cmd->getName() . ' (tftp_enabledToggle)');
            $cmd->remove();
        }
        $order = 200;
        $netshare->AddCommand('Workgroup', 'workgroup', 'info', 'string', null, null, null, 0, 'default', 'default', 0, null, 0, 'default', 'default', $order++, '0', false, false);
        $netshare->AddCommand(__('Nom Utilisateur', __FILE__), 'logon_user', 'info', 'string', null, null, null, 0, 'default', 'default', 0, null, 0, 'default', 'default', $order++, '0', false, false);
        $finderInfo = $netshare->AddCommand(__('Icône finder', __FILE__), 'server_type', 'info', 'string', null, null, null, 0, 'default', 'default', 0, null, 0, 'default', 'default', $order++, '0', false, false);
        // Icône finder (type de serveur AFP, icône affichée dans le Finder de macOS) : valeurs acceptées par la Freebox
        $finderList = 'powerbook|PowerBook;powermac|Power Mac;macmini|Mac mini;imac|iMac;macbook|MacBook;macbookpro|MacBook Pro;macbookair|MacBook Air;macpro|Mac Pro;appletv|Apple TV;airport|AirPort;xserve|XServe';
        $netshare->AddCommand(__('Choix Icône finder', __FILE__), 'server_type_select', 'action', 'select', null, null, null, 1, $finderInfo, 'default', 0, 'fab fa-apple', 0, 'default', 'default', $order++, '0', false, true, null, true, null, null, null, null, null, null, null, null, $finderList, null, null);
        $netshare->AddCommand(__('Utilisateur Mac', __FILE__), 'login_name', 'info', 'string', null, null, null, 0, 'default', 'default', 0, null, 0, 'default', 'default', $order++, '0', false, false);
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }
    private static function createEq_network_interface($logicalinfo, $templatecore_V4)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success: ' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['networkName'] . ' ──');
        $Free_API = new Free_API();
        $Free_API->universal_get('universalAPI', null, null, 'lan/browser/interfaces', true, true, true);
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }

    private static function createEq_network_SP($logicalinfo, $templatecore_V4, $order = 0, $_network = 'LAN', $IsVisible = true)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $_network . ' ──');
        $icon_search = null;
        $icon_network = 'fas fa-network-wired icon_green';
        $updateWidget = false;
        if ($_network == 'LAN') {
            $_networkname = $logicalinfo['networkName'];
            $_networkID = $logicalinfo['networkID'];
            $_networkinterface = 'pub';
        } else if ($_network == 'WIFIGUEST') {
            $_networkname = $logicalinfo['networkwifiguestName'];
            $_networkID = $logicalinfo['networkwifiguestID'];
            $_networkinterface = 'wifiguest';
            $icon_search = 'fas fa-broadcast-tower icon_green';
        }
        if ($IsVisible == true) {
            $_IsVisible = 1;
        } else {
            $_IsVisible = '0';
        }
        log::add('Freebox_OS', 'debug', '| :fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' . $_networkname);
        $Free_API = new Free_API();
        $EqLogic = Freebox_OS::byLogicalId($_networkID, 'Freebox_OS');
        $EqLogic->AddCommand(__('Rechercher les nouveaux appareils', __FILE__), 'search', 'action', 'other',  $templatecore_V4 . 'line', null, null, true, 'default', 'default', 0, $icon_search, true, 'default', 'default',  -30, '0', $updateWidget, false, null, true, null, null, null, null, null, null, null, true);
        $result = $Free_API->universal_get('universalAPI', null, null, 'lan/browser/' . $_networkinterface, true, true, true);
        // Correspondance host_type => catégorie (lan/browser/types)
        $categoryByType = self::createEq_management_types()['category_by_type'];
        $order_count_active = 100;
        $order_count_noactive = 400;
        // Listes des appareils (id => libellé), triées par ordre alphabétique avant utilisation
        $network_list = array();
        $active_list = array();
        $noactive_list = array();

        if (isset($result['result'])) {
            if ($EqLogic->getConfiguration('UpdateName') == 1) {
                $updatename_disable = 1;
                log::add('Freebox_OS', 'debug', '| └───▶︎ :fg-info:' . (__('Mise à jour des noms', __FILE__)) . ' ::/fg: ' . (__('non actif', __FILE__)));
            } else {
                $updatename_disable = 0;
                log::add('Freebox_OS', 'debug', '| └───▶︎ :fg-info:' . (__('Mise à jour des noms', __FILE__)) . ' ::/fg: ' . (__('actif', __FILE__)));
            }
            $result_network = $result['result'];

            foreach ($result_network as $result) {
                if ($result['primary_name'] != '') {
                    $result['primary_name'] = self::cleanHostName($result['primary_name']);
                    if ($updatename_disable == 0) {
                        $updatename = true; // mise à jour automatique des noms des commandes
                    } else {
                        $updatename = false; // mise à jour automatique des noms des commandes
                    }

                    if (isset($result['access_point'])) {
                        $name_connectivity_type = $result['access_point']['connectivity_type'];
                    } else {
                        $name_connectivity_type = 'Wifi Ethernet ?';
                    }
                    $Ipv4 = null;
                    $Ipv6 = null;
                    $mac_address = null;

                    if (isset($result['l3connectivities'])) {
                        foreach ($result['l3connectivities'] as $Ip) {
                            if ($Ip['active']) {
                                if ($Ip['af'] == 'ipv4') {
                                    $Ipv4 = $Ip['addr'];
                                } else {
                                    $Ipv6 = $Ip['addr'];
                                }
                            }
                        }
                    }
                    if (isset($result['l2ident'])) {
                        $ident = $result['l2ident'];
                        if ($ident['type'] == 'mac_address') {
                            $mac_address = $ident['id'];
                        }
                    }


                    if ($result['active'] == true) {
                        $order = $order_count_active++;
                        $active_list[$mac_address] = $result['primary_name'] . ' ( ' . $mac_address . ')';
                        $value = true;
                    } else {
                        $order = $order_count_noactive++;
                        $value = 0;
                        $noactive_list[$mac_address] = $result['primary_name'] . ' ( ' . $mac_address . ')';
                    }
                    // Liste de tous les appareils (connectés ou non)
                    $network_list[$result['id']] = $result['primary_name'] . ' ( ' . $mac_address . ')';

                    $Parameter = array(
                        "updatename" =>  $updatename,
                        "host_type" => $result['host_type'],
                        "host_category" => $categoryByType[$result['host_type']] ?? '',
                        "IPV4" => $Ipv4,
                        "IPV6" => $Ipv6,
                        "mac_address" => $mac_address,
                        "order" => $order,
                        "repeat" => true,
                    );
                    // Log pour test en cas de problème de gestion d'appareil
                    //log::add('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . $result['primary_name'] . ':/fg:');
                    $EqLogic->AddCommand($result['primary_name'], $result['id'], 'info', 'binary', 'Freebox_OS::Network', null, null, $_IsVisible, 'default', 'default', 0, null, 0, 'default', 'default', null, '0', $updateWidget, true, null, null, null, null, null, null, null, null, null, null, null, $Parameter, $name_connectivity_type);
                }
            }
            // Commandes de l'équipement réseau triées dès la recherche (catégorie, connectés d'abord, puis nom), comme au rafraîchissement
            Free_Refresh::sortNetworkCmds($EqLogic, array(), true, true);
            // Tri alphabétique (chiffres dans l'ordre naturel, sans tenir compte des majuscules) puis liste « valeur|libellé;… »
            $toList = function ($_items) {
                asort($_items, SORT_NATURAL | SORT_FLAG_CASE);
                return implode(';', array_map(function ($_value, $_label) {
                    return $_value . '|' . $_label;
                }, array_keys($_items), $_items));
            };
            log::add('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('Appareil(s) connecté(s)', __FILE__)) . ' ::/fg: ' . $toList($active_list));
            log::add('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('Appareil(s) non connecté(s)', __FILE__)) . ' ::/fg: ' . $toList($noactive_list));
            // Liste des appareils de Gestion réseau : réseau local seulement (les modifications passent par lan/browser/pub),
            // la recherche Wi-Fi invité ne la remplace plus par ses seuls appareils
            if ($_network != 'LAN') {
                log::add('Freebox_OS', 'debug', '└────────────────────');
                return;
            }
            $_IsVisible = 0;
            log::add('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' . $logicalinfo['managementName']);
            $EqLogic = Freebox_OS::AddEqLogic($logicalinfo['managementName'], $logicalinfo['managementID'], 'default', false, null, null, null, '0 0 1 1 *', null, null, 'system', true, null);
            $network_list = '|' . __('-- Choisir --', __FILE__) . ';' . $toList($network_list); // Option vide en tête : chaque choix réel déclenche l'envoi de sa valeur
            $EqLogic->AddCommand(__('Sélection appareil connecté', __FILE__), 'host', 'action', 'select', null, null, null, $_IsVisible, 'default', 'default', 0, $icon_network, 0, 'default', 'default', 15, '0', false, true, null, true, null, null, null, null, null, null, null, null, $network_list, null, null);
            $EqLogic->refreshWidget();
        } else {
            log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('PAS D\'APPAREIL TROUVE', __FILE__)));
        }
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }
    private static function createEq_system_full($logicalinfo, $templatecore_V4, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '    .  $logicalinfo['systemName'] . ' ──');
        $system = Freebox_OS::AddEqLogic($logicalinfo['systemName'], $logicalinfo['systemID'], 'default', false, null, null, null, '*/30 * * * *', null, null, 'system', true, null, true);
        $order = 10;
        Free_CreateEq::createEq_system($logicalinfo, $templatecore_V4, $order, $system);
        $order = 1;
        Free_CreateEq::createEq_system_lan($logicalinfo, $templatecore_V4, $order, $system);
        $order = 20;
        Free_CreateEq::createEq_system_SP($logicalinfo, $templatecore_V4, $order, $system);
        $order = 49;
        Free_CreateEq::createEq_system_SP_lang($logicalinfo, $templatecore_V4, $order, $system);
        $order = 60;
        Free_CreateEq::createEq_system_standby($logicalinfo, $templatecore_V4, $order, $system);
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }
    private static function createEq_system($logicalinfo, $templatecore_V4, $order = 10, $system = null)
    {
        log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques', __FILE__)) . ' ::/fg: ' . $logicalinfo['systemName'] . ' - ' . (__('Standards', __FILE__)));
        $iconReboot = 'fas fa-sync icon_red';
        $icondisk_status = 'mdi-harddisk icon_green';
        $icondisk_model_name = 'techno-freebox icon_green';
        $updateicon = false;
        if ($system != null) {
            //Model_info
            $system->AddCommand(__('Modele de Freebox', __FILE__), 'model_name', 'info', 'string',  $templatecore_V4 . 'line', null, null, 1, 'default', 'model_info',  0, $icondisk_model_name, 0, 'default', 'default', $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            //SYSTEM
            $system->AddCommand(__('Freebox firmware version', __FILE__), 'firmware_version', 'info', 'string', $templatecore_V4 . 'line', null, null, 1, 'default', 'system', 0, null, 0, 'default', 'default', 1, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $system->AddCommand(__('Mac', __FILE__), 'mac', 'info', 'string',  $templatecore_V4 . 'line', null, null, 0, 'default', 'system', 0, null, 0, 'default', 'default',  2, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $system->AddCommand(__('Allumée depuis', __FILE__), 'uptime', 'info', 'string',  $templatecore_V4 . 'line', null, null, 1, 'default', 'system', 0, null, 0, 'default', 'default',   $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $system->AddCommand('Board name', 'board_name', 'info', 'string',  $templatecore_V4 . 'line', null, null, 0, 'default', 'system', 0, null, 0, 'default', 'default',   $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $system->AddCommand(__('Numéro de série', __FILE__), 'serial', 'info', 'string',  $templatecore_V4 . 'line', null, null, 0, 'default', 'system', 0, null, 0, 'default', 'default',   $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $system->AddCommand(__('Status du disque', __FILE__), 'disk_status', 'info', 'string',  $templatecore_V4 . 'line', null, null, 1, 'default', null, 0,  $icondisk_status, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            //Mise à jour
            $system->AddCommand(__('Info mise à jour Freebox Server', __FILE__), 'state', 'info', 'string',  $templatecore_V4 . 'line', null, null, 0, 'default', 'update', 0, null, 0, 'default', 'default',   $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            //Model_info
            $system->AddCommand(__('Type de Freebox', __FILE__), 'pretty_name', 'info', 'string',  $templatecore_V4 . 'line', null, null, 1, 'default', 'model_info', 0, null, 0, 'default', 'default',   $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $system->AddCommand(__('Type de Wifi', __FILE__), 'wifi_type', 'info', 'string',  $templatecore_V4 . 'line', null, null, 0, 'default', 'model_info',  0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);


            // A traiter a part
            $order = 130;
            $system->AddCommand(__('Redémarrage', __FILE__), 'reboot', 'action', 'other',  $templatecore_V4 . 'line', null, null, 1, 'default', 'default', 0, $iconReboot, true, 'default', 'default',   $order++, '0', true, null, null, true, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
        }
    }
    // A FINALISER
    /*  private static function createEq_system_upnp($logicalinfo, $templatecore_V4, $order = 50, $system = null)
    {
        log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' .  $logicalinfo['systemName'] . ' - ' . (__('Mutimédia / UPnP AV', __FILE__)));
        if ($system != null) {
            // Planification Wifi
            $upnpav = $system->AddCommand(__('Etat UPnP Av', __FILE__), 'upnpav', "info", 'binary', null, null, 'SWITCH_STATE', 0, '', '', '', '', 0, 'default', 'default', '0', $order++, 'default', true);
            $system->AddCommand(__('UPnP Av On', __FILE__), 'upnpavOn', 'action', 'other', null, null, 'SWITCH_ON', 1, $upnpav, 'upnpav', 0, 'default', 0, 'default', 'default', $order++, '0', 'default', false);
            $system->AddCommand(__('UPnP Av Off', __FILE__), 'upnpavOff', 'action', 'other', null, null, 'SWITCH_OFF', 1, $upnpav, 'upnpav', 0, 'default', 0, 'default', 'default', $order++, '0', 'default', false);
        }
    }*/
    private static function createEq_system_standby($logicalinfo, $templatecore_V4, $order = 1, $system = null)
    {
        if ($system != null) {
            $Free_API = new Free_API();
            $result = $Free_API->universal_get('universalAPI', null, null, 'system', true, true, null);
            log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' .  $logicalinfo['systemName'] . ' - Mode Standby Disponible');
            if (isset($result['model_info']['has_standby'])) {
                $system->AddCommand(__('Mode Standby disponible', __FILE__), 'has_standby', 'info', 'binary',  $templatecore_V4 . 'line', null, null, 0, 'default', 'model_info',  0, null, 0, 'default', 'default',  $order++, '0', null, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            } else {
                log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Mode Gestion d\'énergie pas disponible', __FILE__)) . ':/fg:');
            }
            if (isset($result['model_info']['has_eco_wifi'])) {
                $system->AddCommand(__('Mode Veille Wifi', __FILE__), 'has_eco_wifi', 'info', 'binary',  $templatecore_V4 . 'line', null, null, 0, 'default', 'model_info',  0, null, 0, 'default', 'default',  $order++, '0', null, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            } else {
                log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Mode Veille Wifi pas disponible', __FILE__)) . ':/fg:');
            }
            log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' .  $logicalinfo['systemName'] . ' - USB3');
            if (isset($result['usb3_enable'])) {
                $system->AddCommand(__('Support USB3', __FILE__), 'usb3_enable', 'info', 'string',  $templatecore_V4 . 'line', null, null, 1, 'default', null, 0,  'default', 0, 'default', 'default',  $order++, '0', null, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            } else {
                log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Support USB3 disponible', __FILE__)) . ':/fg:');
            }
        }
    }
    private static function createEq_system_lan($logicalinfo, $templatecore_V4, $order = 1, $system = null)
    {
        log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' .  $logicalinfo['systemName'] . ' - LAN');
        if ($system != null) {
            $icondisk_model_name = 'kiko-router icon_green';
            $updateicon = false;
            //LAN
            $system->AddCommand(__('Nom Freebox', __FILE__), 'name', 'info', 'string', $templatecore_V4 . 'line', null, null, 1, 'default', 'LAN', 0, null, 0, 'default', 'default', $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $system->AddCommand(__('Mode Freebox', __FILE__), 'mode', 'info', 'string',  $templatecore_V4 . 'line', null, null, 1, 'default', 'LAN', 0, $icondisk_model_name, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $system->AddCommand(__('Ip', __FILE__), 'ip', 'info', 'string',  $templatecore_V4 . 'line', null, null, 1, 'default', 'LAN', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            Free_Refresh::RefreshInformation($logicalinfo['systemID']);
        }
    }

    private static function createEq_system_SP($logicalinfo, $templatecore_V4, $order = 20, $system = null)
    {
        log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' . $logicalinfo['systemName'] . ' - Capteurs');
        if ($system != null) {
            $Free_API = new Free_API();
            $Template4G = 'Freebox_OS::4G';
            $icontemp = 'fas fa-thermometer-half icon_blue';
            $iconfan = 'fas fa-fan icon_blue';
            $icon4Gon = 'fas fa-broadcast-tower icon_green';
            $icon4Goff = 'fas fa-broadcast-tower icon_red';

            $boucle_num = 1; // 1 = sensors - 2 = fans - 3 = extension

            while ($boucle_num <= 3) {

                if ($boucle_num == 1) {
                    $boucle_update = 'sensors';
                } else if ($boucle_num == 2) {
                    $boucle_update = 'fans';
                } else if ($boucle_num == 3) {
                    $boucle_update = 'expansions';
                }
                $result_SP = $Free_API->universal_get('universalAPI', null, null, 'system', true, true, true);
                if (isset(($result_SP['result'][$boucle_update]))) {
                    $result_SP = $result_SP['result'][$boucle_update];
                    log::add('Freebox_OS', 'debug', '|:fg-warning:───▶︎ ' . (__('Boucle pour la mise à jour du module', __FILE__)) . ' ::/fg: ' . $boucle_update);
                } else {
                    log::add('Freebox_OS', 'info', '|:fg-warning:───▶︎ ' . (__('Module', __FILE__)) . ' :/fg::fg-info:' . $boucle_update . ' :/fg:: ' . (__('non disponible', __FILE__)));
                    break;
                }
                if ($result_SP != false) {
                    foreach ($result_SP  as $Equipement) {
                        if ($Equipement != null) {
                            $icon = null;
                            $_max = 'default';
                            $_min = 'default';
                            $_unit = null;
                            if ($boucle_update != 'expansions') {
                                $_name = $Equipement['name'];
                                $_id = $Equipement['id'];
                                $_value = $Equipement['value'];
                            }
                            $_type = 'numeric';
                            $IsVisible = 1;
                            $_iconname = true;
                            if (strpos($_id, 'temp') !== FALSE) {
                                $_unit = '°C';
                                $_max = 100;
                                $_min = '0';
                                $icon = $icontemp;
                                $link_logicalId = 'sensors';
                            } else if (strpos($_id, 'fan') !== FALSE) {
                                $_unit = 'tr/min';
                                $_max = 5000;
                                $_min = '0';
                                $icon = $iconfan;
                                $link_logicalId = 'fans';
                            } else if ($boucle_num = 3) {
                                $_iconname = null;
                                $_type = 'binary';
                                $_id = $Equipement['slot'];
                                $_name = __('Slot', __FILE__) . ' ' . $Equipement['slot'] . ' - ' . $Equipement['type'];
                                $IsVisible = '0';
                                $_value = $Equipement['present'];
                                $link_logicalId = 'expansions';
                            }
                            //log::add('Freebox_OS', 'debug', '| ───▶︎ Name : ' . $_name . ' -- id : ' . $_id . ' -- value : ' . $_value . ' -- unité : ' . $_unit . ' -- type : ' . $_type);
                            if ($_name != '') {
                                $system->AddCommand($_name, $_id, 'info', $_type, $templatecore_V4 . 'line', $_unit, null, $IsVisible, 'default', $link_logicalId, 0, $icon, 0, $_min, $_max, $order, 0, false, true, null, $_iconname, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
                                $system->checkAndUpdateCmd($_id, $_value);

                                if ($boucle_update == 'expansions') {
                                    if ($Equipement['type'] == 'dsl_lte') {
                                        // Début ajout 4G
                                        $order = 31;
                                        $_4G = $system->AddCommand(__('Etat 4G', __FILE__), '4GStatut', "info", 'binary', $templatecore_V4 . 'line', null, 'SWITCH_STATE', 0, '', '4G', '', '', 1, 'default', 'default', $order++, '0', false, 'never', null, true);
                                        $system->AddCommand(__('4G On', __FILE__), '4GOn', 'action', 'other', $Template4G, null, 'STATE_ON', 1, $_4G, '4GStatut', 0, $icon4Gon, 1, 'default', 'default', $order++, '0', false, false, null, true);
                                        $system->AddCommand(__('4G Off', __FILE__), '4GOff', 'action', 'other', $Template4G, null, 'STATE_OFF', 1, $_4G, '4GStatut', 0, $icon4Goff, 0, 'default', 'default', $order++, '0', false, false, null, true);
                                        $system->AddCommand(__('Etat du réseau 4G', __FILE__), 'state_lte', 'info', 'string', 'default', null, 'default', 1, 'default', 'default', 0, 'default', 0, 'default', 'default', $order++, '0', false, false, null, true);
                                        $system->AddCommand(__('Etat de la radio 4G', __FILE__), 'associated_lte', 'info', 'binary', 'default', null, 'default', 1, 'default', 'default', 0, 'default', 0, 'default', 'default', $order++, '0', false, false, null, true);
                                    }
                                }
                                $order++;
                            }
                        }
                    }
                } else {
                    log::add('Freebox_OS', 'debug', '|:fg-warning: ───▶︎ ' . (__('Pas de commande spécifique', __FILE__)) . ' : ' . $logicalinfo['systemName'] . ' ' . (__('pour', __FILE__)) . ' ' . $boucle_update . ':/fg:');
                    break;
                }
                $boucle_num++;
            }
        }
    }
    private static function createEq_system_SP_lang($logicalinfo, $templatecore_V4, $order = 49, $system = null)
    {
        $iconLang = 'fas fa-language icon_blue';
        if ($system != null) {
            log::add('Freebox_OS', 'debug', '|:fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' .  $logicalinfo['systemName'] . ' - ' . (__('langues', __FILE__)));
            // Recherche Langue disponible
            $Free_API = new Free_API();
            $result = $Free_API->universal_get('universalAPI', null, null, 'lang', true, true, null);
            $avalaibleList = null;
            // « avalaible » : orthographe du champ dans l'API Freebox
            if (isset($result['avalaible']) && is_array($result['avalaible'])) {
                foreach ($result['avalaible'] as $lang) {
                    if ($avalaibleList != null) {
                        $avalaibleList  .= ';';
                    }
                    $avalaibleList  .= $lang . '|' . self::langLabel($lang);
                }
            }

            // Ajout Commande
            $changelang = $system->AddCommand(__('langue de la Box', __FILE__), 'lang', 'info', 'string', 'default', null, 'default', 1, 'default', 'LANG', 0, $iconLang, 1, 'default', 'default', $order++, '0', false, false, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $system->AddCommand(__('Choix Langue', __FILE__), 'avalaible', 'action', 'select', null, null, null, 1, $changelang, 'default', 0, null, 0, null, null, $order++, '0', null, false, null, true, null, null, null, null, null, null, null, null, $avalaibleList);
        }
    }
    private static function createEq_VM($logicalinfo, $templatecore_V4, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['VMName'] . ' ──');
        $updateicon = true;
        $Free_API = new Free_API();
        $result = $Free_API->universal_get('universalAPI', null, null, 'vm', true, true, false);
        if ($result != null) {
            $VMmemory = 'fas fa-memory';
            $VMCPU = 'fas fa-microchip';
            $VMscreen = 'fas fa-desktop';
            $VMdisk = 'fas fa-hdd';
            $VMstatus = 'fas fa-info-circle';
            $VMOn = 'fas fa-play icon_green';
            $VMOff = 'fas fa-stop icon_red';
            $VMPower = 'fas fa-power-off icon_red';
            $VMRestart = 'fas fa-sync icon_red';
            $VMUSB = 'fab fa-usb icon_green';
            $VMstatus = 'fas fa-info-circle icon_green';
            $TemplateVM = 'Freebox_OS::VM';
            foreach ($result as $Equipement) {
                $order = 0;
                if ($Equipement['name'] == null && $Equipement['cloudinit_hostname'] != null) {
                    $VM_name = $Equipement['cloudinit_hostname'];
                } else if ($Equipement['name'] != null) {
                    $VM_name = $Equipement['name'];
                } else {
                    $VM_name = 'VM_' . $Equipement['id'];
                }
                $id_vm = strval($Equipement['id']);
                $_VM = Freebox_OS::AddEqLogic($VM_name, 'VM_' . $Equipement['id'], 'multimedia', true, 'VM', null, $id_vm, '*/5 * * * *', null, null, 'system', true, null, true);
                $_VM->AddCommand(__('Status', __FILE__), 'status', 'info', 'string', $TemplateVM, null, 'default', 1, 'default', 'default', 0, $VMstatus, 0, 'default', 'default', $order++, '0', $updateicon, false, false, true, null, null, null, null, null, null, null, true);
                $_VM->AddCommand(__('Start', __FILE__), 'start', 'action', 'other', 'default', null, 'default', 1, 'default', 'default', 0, $VMOn, 0, 'default', 'default', $order++, '0', $updateicon, false);
                // Arrêt propre : appui ACPI sur le bouton d'alimentation (POST vm/<id>/powerbutton), l'OS de la VM s'arrête lui-même ; VM en marche uniquement
                $_VM->AddCommand(__('Arrêt propre (ACPI)', __FILE__), 'powerbutton', 'action', 'other', 'default', null, 'default', 1, 'default', 'default', 0, $VMPower, 0, 'default', 'default', $order++, '0', $updateicon, false);
                // Arrêt forcé : coupure immédiate (POST vm/<id>/stop), pour une VM bloquée
                $_VM->AddCommand(__('Arrêt forcé', __FILE__), 'stop', 'action', 'other', 'default', null, 'default', 1, 'default', 'default', 0, $VMOff, 0, 'default', 'default', $order++, '0', $updateicon, false);
                // Redémarrage immédiat (POST vm/<id>/restart, "reset" de l'API) : sans arrêt propre du système de la VM
                $_VM->AddCommand(__('Redémarrer', __FILE__), 'restart', 'action', 'other', 'default', null, 'default', 1, 'default', 'default', 0, $VMRestart, 0, 'default', 'default', $order++, '0', $updateicon, false, null, null, null, null, null, null, null, null, null, true);
                $order = 10;
                $_VM->AddCommand(__('CPU(s)', __FILE__), 'vcpus', 'info', 'numeric',  $templatecore_V4 . 'line', null, 'default', 1, 'default', 'default', 0, $VMCPU, 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('Mac', __FILE__), 'mac', 'info', 'string',  $templatecore_V4 . 'line', null, 'default', 0, 'default', 'default', 0, 'default', 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('Mémoire', __FILE__), 'memory', 'info', 'numeric',  $templatecore_V4 . 'line', 'Mo', 'default', 1, 'default', 'default', 0, $VMmemory, 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('USB', __FILE__), 'bind_usb_ports', 'info', 'string',  null, null, 'default', 1, 'default', 'default', 0, $VMUSB, 1, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('Ecran virtuel', __FILE__), 'enable_screen', 'info', 'binary',  $templatecore_V4 . 'line', null, 'default', 1, 'default', 'default', 0, $VMscreen, '0', 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('Nom', __FILE__), 'name', 'info', 'string',  null, null, 'default', 0, 'default', 'default', 0, 'default', 1, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('Type de disque', __FILE__), 'disk_type', 'info', 'string',  null, null, 'default', 0, 'default', 'default', 0, $VMdisk, 1, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand('OS', 'os', 'info', 'string',  null, null, 'default', 0, 'default', 'default', 0, 'default', 1, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand('cloudinit_hostname', 'cloudinit_hostname', 'info', 'string',  null, null, 'default', 0, 'default', 'default', 0, 'default', 1, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand('cloud-init_user-data', 'cloudinit_userdata', 'info', 'string',  null, null, 'default', 0, 'default', 'default', 0, 'default', 1, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                // Adresse IP de la VM : appareil du réseau avec la même adresse MAC (Free_Refresh::refresh_VM)
                $_VM->AddCommand(__('Adresse IP', __FILE__), 'ipv4', 'info', 'string',  $templatecore_V4 . 'line', null, 'default', 1, 'default', 'default', 0, 'fas fa-network-wired', 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                // cloud-init activé, chemins du disque et du CD-ROM (base64 décodé par le rafraîchissement) : masqués par défaut
                $_VM->AddCommand('cloud-init', 'enable_cloudinit', 'info', 'binary',  $templatecore_V4 . 'line', null, 'default', 0, 'default', 'default', 0, 'fas fa-cloud', 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('Chemin du disque', __FILE__), 'disk_path', 'info', 'string',  null, null, 'default', 0, 'default', 'default', 0, $VMdisk, 1, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('Chemin du CD-ROM', __FILE__), 'cd_path', 'info', 'string',  null, null, 'default', 0, 'default', 'default', 0, 'fas fa-compact-disc', 1, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                // Ressources de la box pour les VM (vm/info/, communes à toutes les VM) : mémoire et vCPU utilisés / total, USB déjà pris par une VM
                $_VM->AddCommand(__('Mémoire utilisée (VM)', __FILE__), 'used_memory', 'info', 'numeric',  $templatecore_V4 . 'line', 'Mo', 'default', 1, 'default', 'default', 0, $VMmemory, 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('Mémoire totale (VM)', __FILE__), 'total_memory', 'info', 'numeric',  $templatecore_V4 . 'line', 'Mo', 'default', 1, 'default', 'default', 0, $VMmemory, 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('vCPU utilisés (VM)', __FILE__), 'used_cpus', 'info', 'numeric',  $templatecore_V4 . 'line', null, 'default', 1, 'default', 'default', 0, $VMCPU, 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('vCPU au total (VM)', __FILE__), 'total_cpus', 'info', 'numeric',  $templatecore_V4 . 'line', null, 'default', 1, 'default', 'default', 0, $VMCPU, 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
                $_VM->AddCommand(__('USB utilisé par une VM', __FILE__), 'usb_used', 'info', 'binary',  $templatecore_V4 . 'line', null, 'default', 0, 'default', 'default', 0, $VMUSB, 0, 'default', 'default', $order++, '0', $updateicon, false, false, true);
            }
        } else {
            log::add('Freebox_OS', 'debug', '|:fg-warning: ──────▶︎ ' . (__('PAS DE', __FILE__)) . ' ' . $logicalinfo['VMName'] . ' ' . (__('SUR VOTRE BOX', __FILE__)) . ':/fg:');
        }
    }

    private static function createEq_wifi($logicalinfo, $templatecore_V4, $API_version, $order = 0)
    {
        log::add('Freebox_OS', 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['wifiName'] . ' ──');
        $updateicon = false;
        $TemplateWifiOnOFF = 'Freebox_OS::Wifi';
        $TemplateWifiPlanningOnOFF = 'Freebox_OS::Planning Wifi';
        $TemplateWifiWPSOnOFF = 'Freebox_OS::Wfi WPS';
        $iconWifiOn = 'fas fa-wifi icon_green';
        $iconWifiOff = 'fas fa-times icon_red';
        $iconWifiPlanningOn = 'fas fa-calendar-alt icon_green';
        $iconWifiPlanningOff = 'fas fa-calendar-times icon_red';
        $iconWifiWPSOn = 'fas fa-ethernet icon_green';
        $iconWifiWPSOff = 'fas fa-ethernet icon_red';

        $Wifi = Freebox_OS::AddEqLogic($logicalinfo['wifiName'], $logicalinfo['wifiID'], 'default', false, null, null, null, '*/5 * * * *', null, null, 'system', true, null, true);
        $StatusWifi = $Wifi->AddCommand(__('Etat Wifi', __FILE__), 'wifiStatut', "info", 'binary', null, null, 'SWITCH_STATE', 0, '', '', '', '', 0, 'default', 'default', 1, 1, $updateicon, true);
        $Wifi->AddCommand(__('Wifi On', __FILE__), 'wifiStatutOn', 'action', 'other', $TemplateWifiOnOFF, null, 'SWITCH_ON', 1, $StatusWifi, 'wifiStatut', 0, $iconWifiOn, 0, 'default', 'default', 10, '0', $updateicon, false);
        $Wifi->AddCommand(__('Wifi Off', __FILE__), 'wifiStatutOff', 'action', 'other', $TemplateWifiOnOFF, null, 'SWITCH_OFF', 1, $StatusWifi, 'wifiStatut', 0, $iconWifiOff, 0, 'default', 'default', 11, '0', $updateicon, false);
        // Planification Wifi
        $PlanningWifi = $Wifi->AddCommand(__('Etat Planning', __FILE__), 'use_planning', "info", 'binary', null, null, 'SWITCH_STATE', 0, '', '', '', '', 0, 'default', 'default', '0', 2, $updateicon, true);
        $Wifi->AddCommand(__('Wifi Planning On', __FILE__), 'use_planningOn', 'action', 'other', $TemplateWifiPlanningOnOFF, null, 'SWITCH_ON', 1, $PlanningWifi, 'wifiPlanning', 0, $iconWifiPlanningOn, 0, 'default', 'default', 12, '0', $updateicon, false);
        $Wifi->AddCommand(__('Wifi Planning Off', __FILE__), 'use_planningOff', 'action', 'other', $TemplateWifiPlanningOnOFF, null, 'SWITCH_OFF', 1, $PlanningWifi, 'wifiPlanning', 0, $iconWifiPlanningOff, 0, 'default', 'default', 13, '0', $updateicon, false);
        $order = 49;
        Free_CreateEq::createEq_wifi_ap($logicalinfo, $templatecore_V4, $order, $Wifi);
        $order = 29;
        // Wifi WPS
        Free_CreateEq::createEq_wifi_bss($logicalinfo, $templatecore_V4, $order, $Wifi);
        $order = 39;
        Free_CreateEq::createEq_mac_filter($logicalinfo, $templatecore_V4, $order, $Wifi);
        $order = 50;
        Free_CreateEq::createEq_wifi_Standby($logicalinfo, $templatecore_V4, $order, $Wifi);
        $order = 60;
        Free_CreateEq::createEq_wifi_Eco($logicalinfo, $templatecore_V4, $order, $Wifi);
        $order = 70;
        if ($API_version != 'v15') {
            Free_CreateEq::createEq_wifi_steering($logicalinfo, $templatecore_V4, $order, $Wifi);
        } else {
            log::add('Freebox_OS', 'error', __('La version minimun de l\'API doit être en', __FILE__) . ' = v16 ───▶︎ ' . (__('La version actuelle de la box est', __FILE__)) . ' ' . $API_version);
        }
        log::add('Freebox_OS', 'debug', '└────────────────────');
    }

    private static function createEq_wifi_ap($logicalinfo, $templatecore_V4, $order = 49, $Wifi = null)
    {
        log::add('Freebox_OS', 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['wifiName'] . ' / ' . $logicalinfo['wifiAPName'] . ' ──');
        if ($Wifi != null) {
            $iconWifi = 'fas fa-wifi icon_blue';
            $iconWifilist = 'fas fa-list-ul icon_blue';
            $TemplateWifi = 'Freebox_OS::Wifi Statut carte';
            $Free_API = new Free_API();
            $result = $Free_API->universal_get('universalAPI', null, null, 'wifi/ap', true, true, true);

            $nb_card = count($result['result']);
            if ($result != false) {
                for ($k = 0; $k < $nb_card; $k++) {
                    log::add('Freebox_OS', 'debug', '| ──────▶︎ ' . (__('Nom de la commande', __FILE__)) . ' : ' .  (__('Etat Wifi', __FILE__)) . ' ' . $result['result'][$k]['name'] . ' - Id : ' . $result['result'][$k]['id'] . ' - ' . (__('Status', __FILE__)) . ' : ' . $result['result'][$k]['status']['state']);
                    $Wifi->AddCommand(__('Etat Wifi', __FILE__) . ' ' . $result['result'][$k]['name'], $result['result'][$k]['id'], 'info', 'string',  $TemplateWifi, null, null, 0, 'CARD', 'default',  0, $iconWifi, 1, 'default', 'default',  $order++, false, false, 'never', null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
                    $Wifi->AddCommand(__('Liste appareils connectés sur le Wifi', __FILE__) . ' ' . $result['result'][$k]['name'], 'list_' . $result['result'][$k]['id'], 'info', 'string',  null, null, null, 0, 'default', 'default',  0,  $iconWifilist, 1, 'default', 'default',  $order++, false, false, 'never', null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
                }
            }
        }
    }

    private static function createEq_wifi_Eco($logicalinfo, $templatecore_V4, $order = 49, $Wifi = null)
    {
        log::add('Freebox_OS', 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['wifiName'] . ' / ' . $logicalinfo['wifiECOName'] . ' ──');
        if ($Wifi != null) {
            $iconWifi = 'fas fa-wifi icon_red';
            $iconpower_saving = 'fas fa-wifi icon_orange';
            $iconWifiOn = 'fas fa-wifi icon_green';
            $iconWifiOff = 'fas fa-wifi icon_red';
            $TemplateEcoWifi = 'Freebox_OS::Mode Eco Wifi';
            $Free_API = new Free_API();
            $result = $Free_API->universal_get('universalAPI', null, null, 'system', true, true, null);
            if (isset($result['model_info']['has_eco_wifi'])) {
                $Wifi->AddCommand(__('Support Mode Éco-WiFi', __FILE__), 'has_eco_wifi', 'info', 'binary',  $templatecore_V4 . 'line', null, null, 0, 'default', 'default',  0, $iconWifi, 0, 'default', 'default',  $order++, '0', false, true, null, null, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
                $power_saving = $Wifi->AddCommand(__('Etat Mode Éco-WiFi', __FILE__), 'power_saving', 'info', 'binary',  $templatecore_V4 . 'line', null, null, 0, 'default', 'default',  0, $iconpower_saving, 1, 'default', 'default',  $order++, true, false, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
                $Wifi->AddCommand(__('Mode Éco-WiFi On', __FILE__), 'power_savingOn', 'action', 'other', $TemplateEcoWifi, null, 'SWITCH_ON', 1, $power_saving, null, 0, $iconWifiOn, 0, 'default', 'default', $order++, '0', false, false);
                $Wifi->AddCommand(__('Mode Éco-WiFi Off', __FILE__), 'power_savingOff', 'action', 'other', $TemplateEcoWifi, null, 'SWITCH_OFF', 1, $power_saving, null, 0, $iconWifiOff, 0, 'default', 'default', $order++, '0', false, false);
            } else {
                log::add('Freebox_OS', 'debug', '| ──────▶︎ ' . (__('Pas de mode Eco non supporté', __FILE__)));
            }
        }
    }
    private static function createEq_wifi_steering($logicalinfo, $templatecore_V4, $order = 49, $Wifi = null)
    {
        log::add('Freebox_OS', 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['wifiName'] . ' / ' . $logicalinfo['wifi_steering'] . ' ──');
        if ($Wifi != null) {
            $icon_steering_level = 'fas fa-wifi icon_blue';

            $action = $Wifi->AddCommand('Etat Mode Steering Wifi', 'steering_level', 'info', 'numeric',  $templatecore_V4 . 'line', null, null, 0, 'default', 'default',  0, $icon_steering_level, 1, 'default', 'default',  $order++, true, false, true, null, true, null, null, null, null, null, null, null, true, null, null, null, null, null, null, null, null, null, null);
            $listValue = "0|" . __('Désactivé', __FILE__) . ";1|" . __('Mode par défaut (recommandé)', __FILE__) . ";2|" . __('Mode expérimental', __FILE__);
            $Wifi->AddCommand(__('Choix Mode Steering Wifi', __FILE__), 'mode_steering_level', 'action', 'select', null, null, null, 1, $action, 'mode', 0, 'default', 0, 'default', 'default',  $order++, '0', null, false, null, true, null, null, null, null, null, null, null, null, $listValue);
        }
    }

    private static function createEq_wifi_bss($logicalinfo, $templatecore_V4, $order = 29, $Wifi = null)
    {
        log::add('Freebox_OS', 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes spécifiques pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['wifiName'] . ' / ' . $logicalinfo['wifiWPSName'] . ' ──');
        if ($Wifi != null) {
            $iconWifiSessionWPSOn = 'fas fa-link icon_orange';
            $iconWifiSessionWPSOff = 'fas fa-link icon_red';
            $updateicon = false;

            $WifiWPS = $Wifi->AddCommand(__('Etat WPS', __FILE__), 'wifiWPS', "info", 'binary', null, null, 'SWITCH_STATE', 0, '', '', '', '', 0, 'default', 'default', '0', 3, $updateicon, true);
            $Wifi->AddCommand(__('Wifi Session WPS (toutes les sessions) Off', __FILE__), 'wifiSessionWPSOff', 'action', 'other', null, null, 'SWITCH_OFF', 1, $WifiWPS, 'wifiWPS', 0, $iconWifiSessionWPSOff, true, 'default', 'default', $order++, '0', $updateicon, false, false, true);
            $Free_API = new Free_API();
            $result = $Free_API->universal_get('universalAPI', null, null, 'wifi/bss', true, true, true);
            if ($result != false) {
                foreach ($result['result'] as $wifibss) {
                    if ($wifibss['config']['wps_enabled'] != true) continue;
                    if ($wifibss['config']['use_default_config'] == true) {
                        $WPSname = __('Wifi Session WPS', __FILE__) . ' (' . $wifibss['shared_bss_params']['ssid'] . ') On';
                    } else {
                        $WPSname = __('Wifi Session WPS', __FILE__) . ' (' . $wifibss['config']['ssid'] . ') On';
                    }
                    $Wifi->AddCommand($WPSname, $wifibss['id'], 'action', 'other', null, null, 'SWITCH_ON', 1, $WifiWPS, 'wifiWPS', 0, $iconWifiSessionWPSOn, true, 'default', 'default', $order++, '0', $updateicon, false, false, true, null, null, null, null, null, null, null, true);
                    if ($wifibss['config']['use_default_config'] == true) {
                        log::add('Freebox_OS', 'debug', '| ──────▶︎ ' . (__('Configuration Wifi commune pour l\'ensemble des cartes', __FILE__)));
                        break;
                    } else {
                        //$order++;
                    }
                }
            }
        }
    }
    private static function createEq_wifi_Standby($logicalinfo, $templatecore_V4, $order = 29, $Wifi = null)
    {
        log::add('Freebox_OS', 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes spécifiques pour', __FILE__)) . ' ::/fg: ' . $logicalinfo['wifistandbyName'] . ' ──');
        $updateicon = false;
        if ($Wifi != null) {
            $planning_mode = $Wifi->AddCommand(__('Etat Mode de veille planning', __FILE__), 'planning_mode', 'info', 'string', 'default', null, 'default', 1, 'default', 'default', 0, 'default', 0, 'default', 'default', $order++, '0', $updateicon, false, false, true, null, null, null, null, null, null, null, true);
            $listValue = "wifi_off|" . __('Veille Wifi', __FILE__) . ";suspend|" . __('Veille totale', __FILE__) . ";off|" . __('Désactiver la planification', __FILE__);
            $Wifi->AddCommand(__('Choix Mode de veille planning', __FILE__), 'mode_planning', 'action', 'select', null, null, null, 1, $planning_mode, 'mode', 0, null, 0, 'default', 'default',  $order++, '0', $updateicon, false, null, true, null, null, null, null, null, null, null, null, $listValue);
        }
    }

    private static function createEq_mac_filter($logicalinfo, $templatecore_V4, $order = 39, $EqLogic = null)
    {
        log::add('Freebox_OS', 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes spécifiques pour', __FILE__)) . ' ::/fg: ' . $logicalinfo['wifimmac_filter'] . ' ──');
        if ($EqLogic != null) {
            $iconmac_list_white = 'fas fa-list-alt';
            $iconmac_list_black = 'far fa-list-alt';

            //$Statutmac = $EqLogic->AddCommand('Etat Mode de filtrage', 'wifimac_filter_state', "info", 'string', $Templatemac, null, null, 1, null, null, null, null, 1, 'default', 'default', $order++, 1, false, true, null, true);
            //$listValue = 'disabled|Désactiver;blacklist|Liste Noire;whitelist|Liste Blanche';
            //$EqLogic->AddCommand('Mode de filtrage', 'mac_filter_state', 'action', 'select', null, null, null, 1, $Statutmac, 'wifimac_filter_state', null, $iconmac_filter_state, 0, 'default', 'default', $order++, '0', false, false, null, true, null, null, null, null, null, null, null, null, $listValue);
            $EqLogic->AddCommand(__('Liste Mac Blanche', __FILE__), 'whitelist', 'info', 'string', null, null, null, 1, 'default', 'default', 0, $iconmac_list_white, 0, 'default', 'default',  $order++, '0', null, true, false, true, null, null, null, null, null, null, null, true);
            $EqLogic->AddCommand(__('Liste MAC Noire', __FILE__), 'blacklist', 'info', 'string', null, null, null, 1, 'default', 'default', 0, $iconmac_list_black, 0, 'default', 'default',  $order++, '0', null, true, false, true, null, null, null, null, null, null, null, true);
        }
    }
}
