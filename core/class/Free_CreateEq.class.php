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

class Free_CreateEq
{
    // Version du style des images mises au format (boxImageCard) : à changer pour régénérer les images existantes
    const CARD_STYLE = 'v3';
    // Accès à l'API de la box, commun à tout le fichier (créé au premier appel de createEq, createEq_parental ou createEq_management_types)
    private static $Free_API = null;

    public static function createEq($create = 'default', $IsVisible = true, $type_Log = 'info')
    {
        // Recherche : détails dans le log Freebox_OS::LOG_EQ (création des équipements et des commandes comprise), début et fin dans le log du plugin
        Free_API::log('Freebox_OS', 'info', '┌── ' . __('Recherche des équipements', __FILE__) . ' (' . $create . ') : ' . __('détails dans le log', __FILE__) . ' ' . Freebox_OS::LOG_EQ);
        $previousLog = Freebox_OS::$logCreate;
        Freebox_OS::$logCreate = Freebox_OS::LOG_EQ;
        try {
            self::$Free_API = self::$Free_API ?? new Free_API();
            $date = time();
            $date = date("d/m/Y H:i:s", $date);
            $logicalinfo = Freebox_OS::getlogicalinfo();
            $API_version = config::byKey('FREEBOX_API', 'Freebox_OS');
            if ($API_version == null || $API_version === 'TEST_V8') {
                $result_API = Freebox_OS::FreeboxAPI();
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '[WARNING] : ' . (__('Version API Compatible avec la Freebox', __FILE__)) . ' : ' . $result_API);
            }
            switch ($create) {
                case 'airmedia':
                    Free_CreateEq::createEq_airmedia($logicalinfo);
                    break;
                case 'box':
                    Free_CreateEq::createEq_Type_Box($type_Log);
                    break;
                case 'connexion':
                    Free_CreateEq::createEq_connexion($logicalinfo);
                    Free_CreateEq::createEq_connexion_4G($logicalinfo);
                    break;
                case 'disk':
                    Free_CreateEq::createEq_disk_SP($logicalinfo);
                    break;
                case 'downloads':
                    Free_CreateEq::createEq_download($logicalinfo);
                    break;
                case 'LCD':
                    $Setting = Free_CreateEq::createEq_Type_Box();
                    Free_CreateEq::createEq_LCD($logicalinfo, $Setting);
                    break;
                case 'management':
                    Free_CreateEq::createEq_management($logicalinfo);
                    break;
                case 'netshare':
                    Free_CreateEq::createEq_netshare($logicalinfo);
                    break;
                case 'network':
                    Free_CreateEq::createEq_network($logicalinfo, 'LAN');
                    Free_CreateEq::createEq_network_SP($logicalinfo, 'LAN', $IsVisible);
                    break;
                case 'networkwifiguest':
                    Free_CreateEq::createEq_network($logicalinfo, 'WIFIGUEST');
                    Free_CreateEq::createEq_network_SP($logicalinfo, 'WIFIGUEST', $IsVisible);
                    break;
                case 'parental':
                    Free_CreateEq::createEq_parental($logicalinfo);
                    config::save('SEARCH_PARENTAL', $date, 'Freebox_OS');
                    break;
                case 'phone':
                    Free_CreateEq::createEq_phone($logicalinfo);
                    break;
                case 'player':
                    Free_CreateEq::createEq_player($logicalinfo);
                    break;
                case 'system':
                    Free_CreateEq::createEq_system($logicalinfo);
                    break;
                case 'wifi':
                    Free_CreateEq::createEq_wifi($logicalinfo, $API_version);
                    break;
                case 'vpn':
                    Free_CreateEq::createEq_vpn($logicalinfo);
                    break;
                default:
                    Freebox_OS::FreeboxAPI('info', false);
                    $Setting = Free_CreateEq::createEq_Type_Box();
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '[INFO] - ' . (__('Ordre de création des équipements standards', __FILE__)) . ' -- ' . $date);
                    config::save('SEARCH_EQ', config::byKey('SEARCH_EQ', 'Freebox_OS', $date), 'Freebox_OS');
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . 'Récupération info de la box');
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['systemName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['connexionName'] . ' / 4G' . ' / Fibre' . ' / xdsl');
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['freeplugName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['diskName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['phoneName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['LCDName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['airmediaName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['downloadsName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['networkName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['networkwifiguestName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['netshareName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . $logicalinfo['wifiName']);
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . (__('Ensemble des players sous tension', __FILE__)));
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:=================:/fg: ' . (__('Ensemble des VM', __FILE__)));
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '');
                    //Free_API::log(Freebox_OS::LOG_EQ, 'debug', '====================================================================================');
                    Free_CreateEq::createEq_system($logicalinfo);
                    //Free_API::log(Freebox_OS::LOG_EQ, 'debug', '====================================================================================');
                    Free_CreateEq::createEq_connexion($logicalinfo);
                    //Free_API::log(Freebox_OS::LOG_EQ, 'debug', '====================================================================================');
                    Free_CreateEq::createEq_FreePlug($logicalinfo);
                    if ($Setting['disk_status'] == 'active') {
                        Free_CreateEq::createEq_disk($logicalinfo);
                    } else {
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-warning: ───▶︎ ' . (__('Aucun disque', __FILE__)) . ' ───▶︎ ' . (__('Pas de création de l\'équipement', __FILE__)) . ':/fg: (' . $Setting['disk_status'] . ')');
                    }

                    Free_CreateEq::createEq_phone($logicalinfo);
                    Free_CreateEq::createEq_netshare($logicalinfo);
                    Free_CreateEq::createEq_LCD($logicalinfo, $Setting);

                    if (config::byKey('TYPE_FREEBOX_MODE', 'Freebox_OS') == 'router') {
                        // Air Média : créé seulement si l'option est cochée dans l'assistant (test dans createEq_airmedia)
                        Free_CreateEq::createEq_airmedia($logicalinfo);
                        // Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['downloadsName'] . ' ──');
                        if ($Setting['disk_status'] == 'active') {
                            Free_CreateEq::createEq_download($logicalinfo);
                        } else {
                            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . (__('Aucun disque', __FILE__)) . ' ───▶︎ ' . (__('Pas de création de l\'équipement', __FILE__)) . ':/fg: (' . $Setting['disk_status'] . ')');
                        }
                        // Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');

                        Free_CreateEq::createEq_management($logicalinfo);
                        Free_CreateEq::createEq_network($logicalinfo, 'LAN');
                        Free_CreateEq::createEq_network($logicalinfo, 'WIFIGUEST');
                        Free_CreateEq::createEq_wifi($logicalinfo, $API_version);
                        // Serveur VPN et Client VPN : créés seulement si la box répond (lecture seule)
                        Free_CreateEq::createEq_vpn($logicalinfo);
                    } else {
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . (__('Box en mode bridge : les équipements suivants ne sont pas créés', __FILE__)) . ':/fg:');
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . $logicalinfo['airmediaName']);
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . $logicalinfo['downloadsName']);
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . $logicalinfo['networkName'] . ' / ' . $logicalinfo['networkwifiguestName']);
                    }
                    // Players TV (tous les players de la box, commandes selon leur statut)
                    Free_CreateEq::createEq_player($logicalinfo);
                    if (config::byKey('FREEBOX_VM', 'Freebox_OS') == true) {
                        Free_CreateEq::createEq_VM($logicalinfo);
                    }
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
                    config::save('SEARCH_EQ', $date, 'Freebox_OS');
                    break;
            }
        } finally {
            Freebox_OS::$logCreate = $previousLog;
            Free_API::log('Freebox_OS', 'info', '└── ' . __('Fin de la recherche des équipements', __FILE__) . ' (' . $create . ')');
        }
    }
    private static function createEq_airmedia($logicalinfo)
    {
        // Créé seulement si l'option est cochée dans l'assistant (fonctionnement aléatoire selon les players), recherche complète ou depuis l'équipement
        if (config::byKey('FREEBOX_AIRMEDIA', 'Freebox_OS', 0) != 1) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . $logicalinfo['airmediaName'] . ' ───▶︎ ' . (__('Pas de création de l\'équipement', __FILE__)) . ':/fg: (' . (__('option non cochée dans l\'assistant', __FILE__)) . ')');
            return;
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['airmediaName'] . ' ──');
        // Équipement décrit dans core/config/json/eq/airmedia.json, commandes dans core/config/json/cmd/airmedia.json
        // Listes de choix (players détectés, types de média) remplies par la lecture des players
        $EqLogic = Freebox_OS::AddEqLogic_json('airmedia');
        if (is_object($EqLogic)) {
            $EqLogic->AddCommand_json('airmedia');
            Free_Refresh::airmedia_config($EqLogic, self::$Free_API);
            Free_Refresh::airmedia_receivers($EqLogic, self::$Free_API, true);
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_connexion($logicalinfo)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['connexionName'] . ' ──');
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'connection/ftth/', true, true, false);
        // Module fibre : sfp_present doit valoir true (false, absent ou réponse en erreur = pas de module, comme l'ancien test == null)
        $ftth = is_array($result) && !empty($result['sfp_present']);
        // Équipement décrit dans core/config/json/eq/connexion.json, commandes dans core/config/json/cmd/connexion.json
        //    - variante FTTH : débit descendant max en Gb/s au lieu de Mb/s
        $Connexion = Freebox_OS::AddEqLogic_json('connexion');
        if (!is_object($Connexion)) {
            return;
        }
        $Connexion->AddCommand_json('connexion', 0, $ftth ? array('FTTH') : array());
        if ($ftth) {
            Free_CreateEq::createEq_connexion_FTTH($logicalinfo, isset($result['link_type']), $Connexion);
        } else {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-warning:───▶︎ ' . (__('Module fibre', __FILE__)) . ' ::/fg: '  . (__('Non Présent', __FILE__)));
        }
    }
    private static function createEq_connexion_4G($logicalinfo)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour la 4G', __FILE__)) . ' ::/fg: ' . $logicalinfo['connexionName']);
        $result = self::$Free_API->universal_get('universalAPI', null, null, '/connection/aggregation', true, true, false);

        if ($result != false && $result != 'Aucun module 4G détecté') {
            $_modul = (__('Module 4G : Présent', __FILE__));
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . $_modul);
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '[WARNING] - ' . (__('Début de la création des commandes pour la 4G', __FILE__)) . ' : ' . $logicalinfo['connexionName']);
            // Équipement core/config/json/eq/connexion.json, commandes dans core/config/json/cmd/connexion_4G.json
            $Connexion = Freebox_OS::AddEqLogic_json('connexion');
            if (is_object($Connexion)) {
                $Connexion->AddCommand_json('connexion_4G', 19); // à la suite des commandes de la connexion
            }
        }

        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_connexion_FTTH($logicalinfo, $link_type = null, $Connexion = null)
    {
        if ($link_type != true) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-warning:───▶︎ ' . (__('Fonction type de connexion Fibre non présente', __FILE__)) . ':/fg:');
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour la fibre', __FILE__)) . ' ::/fg: ' . $logicalinfo['connexionName']);
        // Commandes décrites dans core/config/json/cmd/connexion_FTTH.json
        //    - variante link_type : commande "Type de connexion Fibre" créée seulement si la box la donne
        $Connexion->AddCommand_json('connexion_FTTH', 19, ($link_type == true) ? array('link_type') : array());
    }
    private static function createEq_disk($logicalinfo)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['diskName'] . ' ──');
        // Équipement décrit dans core/config/json/eq/disk.json
        Freebox_OS::AddEqLogic_json('disk');
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_disk_RAID($logicalinfo, $disk)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour', __FILE__)) . ' ::/fg: ' . $logicalinfo['diskName'] . ' - RAID');
        // Ordre des commandes RAID : à partir de 100, après celles des disques
        $order = 100;

        $result = self::$Free_API->universal_get('universalAPI', null, null, 'storage/raid', true, true, false);

        if ($result != false) {
            foreach ($result as $raid) {
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────────▶︎:fg-warning: '  . (__('Ajout des commandes spécifiques pour', __FILE__)) . ' RAID : ' . $raid['name'] . ':/fg: ◀︎───────────');
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-success:───▶︎ RAID ::/fg: ' . $raid['name']);
                // Commandes du RAID : core/config/json/cmd/disk_RAID.json
                $order += count($disk->AddCommand_json('disk_RAID', $order, array(), array('id' => $raid['id'], 'name' => $raid['name'])));
                // Rôle de chaque disque membre : core/config/json/cmd/disk_RAID_member.json
                $order_member = 200;
                if (isset($raid['members'])) {
                    foreach ($raid['members'] as $members_raid) {
                        $order_member += count($disk->AddCommand_json('disk_RAID_member', $order_member, array(), array('id' => $members_raid['id'], 'serial' => $members_raid['disk']['serial'])));
                    }
                }
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────────▶︎:fg-warning: '  . (__('Fin Ajout des commandes spécifiques pour', __FILE__)) . ' RAID : ' . $raid['name'] . ':/fg: ◀︎───────────');
            }
        } else {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-warning:───▶︎ ' . (__('Aucun disque RAID', __FILE__)) . ':/fg: ' . Free_API::okNok(false));
        }
    }
    private static function createEq_disk_SP($logicalinfo)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['diskName'] . ' ──');
        $Type_box = config::byKey('TYPE_FREEBOX', 'Freebox_OS');
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'storage/disk', true, true, true);
        if ($result == 'auth_required') {
            $result = self::$Free_API->universal_get('universalAPI', null, null, 'storage/disk', true, true, true);
        }
        if ($result != false) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────────▶︎:fg-warning: ' . (__('Ajout des commandes spécifiques pour', __FILE__)) . ' : ' . $logicalinfo['diskName'] . ' - STANDARD' . ':/fg: ◀︎───────────');
            // Équipement décrit dans core/config/json/eq/disk.json
            $disk = Freebox_OS::AddEqLogic_json('disk');
            if (!is_object($disk)) {
                return;
            }
            // Ordre des commandes des disques à partir de 0, des partitions à partir de 200, à la suite pour tous les disques
            $order = 0;
            $order2 = 200;
            foreach ($result['result'] as $disks) {
                // Commandes du disque : core/config/json/cmd/disk.json
                //    - variante temp : température (si la box la donne), variante serial : rotation (si numéro de série)
                $variants = array();
                if ($disks['temp'] != 0) {
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . (__('Température', __FILE__)) . ' : ' . $disks['temp'] . '°C' . '- Disque [' . $disks['serial'] . '] - ' . $disks['id']);
                    $variants[] = 'temp';
                }
                if ($disks['serial'] != null) {
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . (__('Tourne', __FILE__)) . ' : ' . $disks['spinning'] . '- Disque [' . $disks['serial'] . '] - ' . $disks['id']);
                    $variants[] = 'serial';
                }
                $order += count($disk->AddCommand_json('disk', $order, $variants, array('id' => $disks['id'], 'serial' => $disks['serial'])));
                // Commande de chaque partition : core/config/json/cmd/disk_partition.json
                foreach ($disks['partitions'] as $partition) {
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ID : ' . $partition['id'] . ' : Disque [' . $disks['type'] . '] - ' . $disks['id'] . ' - Partitions : ' . $partition['label']);
                    $order2 += count($disk->AddCommand_json('disk_partition', $order2, array(), array('id' => $partition['id'], 'label' => $partition['label'], 'type' => $disks['type'], 'fstype' => $partition['fstype'])));
                }
            }
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────────▶︎:fg-warning: ' . (__('Fin Ajout des commandes spécifiques pour', __FILE__)) . ' : ' . $logicalinfo['diskName'] . ':/fg: ◀︎─────────── ' . Free_API::okNok(true));
            if ($Type_box != 'fbxgw1r' && $Type_box != 'fbxgw2r') {
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-success:───▶︎ ' . (__('Box compatible avec les disques RAID', __FILE__)) . ' ::/fg: ' . $Type_box . ' - ' . Free_API::okNok(true));
                Free_CreateEq::createEq_disk_RAID($logicalinfo, $disk);
            } else {
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-warning:───▶︎ ' . (__('Box non compatible avec les disques RAID', __FILE__)) . ' ::/fg:  ' . $Type_box . ' - ' . Free_API::okNok(false));
            }
        } else {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-warning:───▶︎ ' . (__('Aucun disque', __FILE__)) . ':/fg: ' . Free_API::okNok(false));
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_download($logicalinfo)
    {
        // Droit "downloader" (Accès au gestionnaire de téléchargements)
        if (!Free_API::rightAllowsCreate('downloader', $logicalinfo['downloadsName'], Freebox_OS::LOG_EQ)) {
            return;
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['downloadsName'] . ' ──');
        // Équipement décrit dans core/config/json/eq/downloads.json, commandes dans core/config/json/cmd/downloads.json
        $downloads = Freebox_OS::AddEqLogic_json('downloads');
        if (is_object($downloads)) {
            $downloads->AddCommand_json('downloads');
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_FreePlug($logicalinfo)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['freeplugName'] . ' ──');
        // Réponse complète de la box (dernier argument à true : success + result), affichée telle quelle par la ligne [Freebox Request Result]
        // Sans Freeplug, la box ne renvoie pas de liste : universal_get renvoie null
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'freeplug', true, true, true);
        if (empty($result['result'])) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . __('Aucun Freeplug sur la box', __FILE__) . ':/fg:');
        } else {
            foreach ($result['result'] as $freeplugs) {
                foreach ($freeplugs['members'] as $freeplug) {
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . (__('Création Freeplug', __FILE__)) . ' : ' . $freeplug['id']);
                    // Un équipement par Freeplug : core/config/json/eq/freeplug.json, commandes dans core/config/json/cmd/freeplug.json
                    $FreePlug = Freebox_OS::AddEqLogic_json('freeplug', array('id' => $freeplug['id']));
                    if (is_object($FreePlug)) {
                        $FreePlug->AddCommand_json('freeplug');
                    }
                }
            }
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_LCD($logicalinfo, $Setting = null)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['LCDName'] . ' ──');
        // Équipement décrit dans core/config/json/eq/LCD.json
        $LCD = Freebox_OS::AddEqLogic_json('LCD');
        if (!is_object($LCD)) {
            return;
        }
        $Setting = is_array($Setting) ? $Setting : array();
        // Écran : core/config/json/cmd/LCD.json, variantes selon la box (createEq_Type_Box) et lcd/config
        $lcd = self::$Free_API->universal_get('universalAPI', null, null, 'lcd/config/', true, true, false);
        $options = array(
            'orientation' => array(!empty($Setting['has_lcd_orientation']), __('Box compatible avec l\'orientation du texte sur l\'afficheur', __FILE__)),
            'status_led' => array(!empty($Setting['has_status_led']), __('Box compatible avec éteindre la LED', __FILE__)),
            'screensaver' => array(is_array($lcd) && isset($lcd['screensaver']), __('Box compatible avec l\'économiseur d\'écran', __FILE__)),
        );
        $variants = array();
        foreach ($options as $variant => $option) {
            Free_API::log(Freebox_OS::LOG_EQ, 'info', '| :fg-success:───▶︎ ' . $option[1] . ' ::/fg: ' . ($option[0] ? __('Oui', __FILE__) : __('Non', __FILE__)));
            if ($option[0]) {
                $variants[] = $variant;
            }
        }
        $order = count($LCD->AddCommand_json('LCD', 0, $variants));
        // Bandeau LED et son planning : core/config/json/cmd/LCD_ledstrip.json
        Free_API::log(Freebox_OS::LOG_EQ, 'info', '| :fg-success:───▶︎ ' . (__('Box compatible avec les LED rouges', __FILE__)) . ' ::/fg: ' . (!empty($Setting['has_led_strip']) ? __('Oui', __FILE__) : __('Non', __FILE__)));
        if (!empty($Setting['has_led_strip'])) {
            $LCD->AddCommand_json('LCD_ledstrip', $order);
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_management($logicalinfo)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['managementName'] . ' ──');
        // Équipement décrit dans core/config/json/eq/management.json
        $EqLogic = Freebox_OS::AddEqLogic_json('management');
        if (!is_object($EqLogic)) {
            return;
        }
        // Listes de choix construites ici, remplacées dans core/config/json/cmd/management.json (option vide en tête : chaque choix réel déclenche l'envoi de sa valeur)
        //    - types de périphérique (lan/browser/types, icônes téléchargées) ; $types['categories'] : liste "type|catégorie" disponible pour une autre commande select
        $types = self::createEq_management_types();
        //    - méthodes de modification, triées par libellé (ordre alphabétique des libellés traduits, sans tenir compte des majuscules)
        $methods = array(
            'PROFILE'       => __('Profil Parental : Ajouter / Supprimer / Changer de profil', __FILE__),
            'MAC_FILTER'    => __('Filtrage MAC : Ajouter / Supprimer / Changer de liste', __FILE__),
            'LEASE'         => __('IP fixe : Ajouter / Supprimer / Modifier', __FILE__),
            'DEVICE'        => __('Modifier le nom / type de l\'appareil', __FILE__),
            'POST_WOL'      => __('Wake on LAN', __FILE__)
        );
        asort($methods, SORT_NATURAL | SORT_FLAG_CASE);
        $method_list = '|' . __('-- Choisir --', __FILE__) . ';' . implode(';', array_map(function ($value, $label) {
            return $value . '|' . $label;
        }, array_keys($methods), $methods));
        //    - profils du contrôle parental
        $values = array(
            'host_type_list' => '|' . __('-- Choisir --', __FILE__) . ';' . $types['types'],
            'method_list' => $method_list,
            'parental_profile_list' => self::createEq_parental($logicalinfo, true),
        );
        //    - redirections de ports de la box (commandes "Activer / Désactiver redirection de port")
        $redirs = Free_Refresh::redir_list(self::$Free_API ?? new Free_API());
        $values['redir_list'] = ($redirs !== null) ? $redirs['list'] : '|' . __('-- Choisir --', __FILE__);
        //    - connexions entrantes de la box (commandes "Activer / Désactiver connexion entrante")
        $incomings = Free_Refresh::incoming_list(self::$Free_API ?? new Free_API());
        $values['incoming_list'] = ($incomings !== null) ? $incomings['list'] : '|' . __('-- Choisir --', __FILE__);
        $EqLogic->AddCommand_json('management', 0, array(), $values);
        Free_Refresh::refresh_management_redir($EqLogic, self::$Free_API ?? new Free_API()); // info "Redirections de ports actives" et liste à jour si la commande existait déjà
        Free_Refresh::refresh_management_incoming($EqLogic, self::$Free_API ?? new Free_API()); // info "Connexions entrantes actives" et états
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . (__('La commande "Sélection appareil connecté" sera créée par l\'équipement', __FILE__)) . ' : ' . $logicalinfo['networkName'] . ' et/ou ' . $logicalinfo['networkwifiguestName']);
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    public static function createEq_management_types($destDir = null, $_refresh = false)
    {
        // Aussi appelée directement par Free_Refresh (sans createEq)
        self::$Free_API = self::$Free_API ?? new Free_API();
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-info:───▶︎ ' . ($_refresh ? __('Recherche des types de périphériques', __FILE__) : __('Recherche des types de périphériques et icônes des équipements', __FILE__)) . ':/fg:');
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'lan/browser/types', true, true, null); // requête et résultat JSON dans le log (recherche et actualisation)
        if (!is_array($result)) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '[Types] ' . __('Aucun type de périphérique récupéré', __FILE__));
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
            Free_API::log(Freebox_OS::LOG_EQ, 'error', '[Download Icon] mkdir : ' . $destDir);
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
                $http = Free_API::http(Free_API::baseUrl() . $icon);
                $content = $http->exec(10, 2);
            } catch (Exception $e) {
                $ko++;
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '[Download Icon] ' . $icon . ' : ' . $e->getMessage());
                continue;
            }
            // Vérifie la signature PNG pour ne pas enregistrer une page d'erreur.
            if (!is_string($content) || strncmp($content, "\x89PNG\r\n\x1a\n", 8) !== 0) {
                $ko++;
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:───▶︎ [' . (__('Téléchargement des icônes', __FILE__)) . '] ::/fg: '  . $icon . ' - ' . (__('fichier invalide', __FILE__)));
                continue;
            }
            if (file_put_contents($file, $content) === false) {
                $ko++;
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:───▶︎ [' . (__('Téléchargement des icônes', __FILE__)) . '] ::/fg: '  . $file . ' - ' . (__('écriture impossible', __FILE__)));
                continue;
            }
            $ok++;
        }
        // Box Freebox : l'icône de l'API ne correspond pas à celle de l'interface Freebox OS, on découpe le sprite de l'interface
        // pour toutes les box qu'il contient (certaines, comme freebox_wifi, ne sont pas dans la liste des types)
        if ($canDownload) {
            $logSprite = ':fg-info:───▶︎ [' . (__('Icône Freebox OS', __FILE__)) . '] ::/fg: ';
            if (!function_exists('imagecreatefromstring')) {
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . __('Extension PHP GD absente, utilisation des icônes de l\'API', __FILE__));
            } else {
                try {
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . __('Téléchargement de', __FILE__) . ' /resources/css/fbx.css');
                    $http = Free_API::http(Free_API::baseUrl() . '/resources/css/fbx.css');
                    $css = (string) $http->exec(10, 2);
                    $sprite = false;
                    if (preg_match('/url\(["\']?[^"\')]*\/(spriter-generated-lan\.png)/', $css, $match)) {
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . __('Téléchargement de', __FILE__) . ' /resources/images/' . $match[1]);
                        $http = Free_API::http(Free_API::baseUrl() . '/resources/images/' . $match[1]);
                        $sprite = self::imageFromStringNoInterlaceWarning((string) $http->exec(10, 2));
                        if ($sprite === false) {
                            Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . __('Sprite invalide, utilisation des icônes de l\'API', __FILE__));
                        } else {
                            Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . __('Sprite chargé', __FILE__) . ' (' . imagesx($sprite) . 'x' . imagesy($sprite) . ')');
                        }
                    } else {
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . __('Sprite introuvable dans fbx.css, utilisation des icônes de l\'API', __FILE__));
                    }
                    if ($sprite !== false) {
                        preg_match_all('/\.lan-(freebox_[a-z0-9_]+)-on\s*\{\s*background-position:\s*(-?\d+)(?:px)?\s+(-?\d+)(?:px)?/i', $css, $matches, PREG_SET_ORDER);
                        if (empty($matches)) {
                            Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . __('Aucune position trouvée dans fbx.css, utilisation des icônes de l\'API', __FILE__));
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
                                Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . $match[1] . ' : ' . __('position', __FILE__) . ' ' . $match[2] . 'px ' . $match[3] . 'px -> host_' . $match[1] . '.png');
                                $ok++;
                            } else {
                                Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . $match[1] . ' : ' . __('écriture impossible', __FILE__) . ' ' . $file);
                                $ko++;
                            }
                        }
                    }
                } catch (Exception $e) {
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', $logSprite . $e->getMessage() . ' - ' . __('utilisation des icônes de l\'API', __FILE__));
                }
            }
        }
        $listType = implode(';', $list);
        $listCategoryType = implode(';', $listCategory);
        if (!$_refresh || $ok + $ko > 0) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:───▶︎ ' . (__('Téléchargement des icônes', __FILE__)) . ' ::/fg: OK : ' . $ok . ' - NOK : ' . $ko);
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:───▶︎ ' . (__('Liste des types', __FILE__)) . ' ::/fg: ' . $listType);
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', ':fg-info:───▶︎ ' . (__('Liste des catégories', __FILE__)) . ' ::/fg: ' . $listCategoryType);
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
    private static function createEq_netshare($logicalinfo)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['netshareName'] . ' ──');
        // Équipement décrit dans core/config/json/eq/netshare.json, commandes dans core/config/json/cmd/netshare.json
        $netshare = Freebox_OS::AddEqLogic_json('netshare');
        if (!is_object($netshare)) {
            return;
        }
        $netshare->AddCommand_json('netshare');
        // Ancienne commande "Serveur TFTP ON OFF" (inversait l'état) remplacée par Activer / Désactiver
        $cmd = $netshare->getCmd('action', 'tftp_enabledToggle');
        if (is_object($cmd)) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-warning:───▶︎ ' . (__('Suppression de la commande', __FILE__)) . ' ::/fg: ' . $cmd->getName() . ' (tftp_enabledToggle)');
            $cmd->remove();
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_network($logicalinfo, $_network = 'LAN')
    {
        // Équipement standard : core/config/json/eq/network.json (LAN) ou eq/networkwifiguest.json (Wifi invité), commandes fixes dans core/config/json/cmd/network.json
        $_file = ($_network == 'WIFIGUEST') ? 'networkwifiguest' : 'network';
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo[$_file . 'Name'] . ': ──');
        $EqLogic = Freebox_OS::AddEqLogic_json($_file);
        if (is_object($EqLogic)) {
            // Cron : 2 fois par heure si le WebSocket LAN met déjà à jour en temps réel (à la création comme à chaque recherche)
            Free_Update::update_network('updateCron', $EqLogic, null);
            $EqLogic->AddCommand_json('network');
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_network_SP($logicalinfo, $_network = 'LAN', $IsVisible = true)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $_network . ' ──');
        if ($_network == 'LAN') {
            $_networkname = $logicalinfo['networkName'];
            $_networkID = $logicalinfo['networkID'];
            $_networkinterface = 'pub';
        } else if ($_network == 'WIFIGUEST') {
            $_networkname = $logicalinfo['networkwifiguestName'];
            $_networkID = $logicalinfo['networkwifiguestID'];
            $_networkinterface = 'wifiguest';
        }
        $_IsVisible = ($IsVisible == true) ? 1 : 0;
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' . $_networkname);
        // Équipement et commande "Rechercher les nouveaux appareils" créés juste avant par createEq_network
        $EqLogic = Freebox_OS::byLogicalId($_networkID, 'Freebox_OS');
        if (!is_object($EqLogic)) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
            return;
        }
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'lan/browser/' . $_networkinterface, true, true, true);
        // Correspondance host_type => catégorie (lan/browser/types)
        $categoryByType = self::createEq_management_types()['category_by_type'];
        $order_count_active = 100;
        $order_count_noactive = 400;
        // Listes des appareils (id => libellé), triées par ordre alphabétique avant utilisation
        $network_list = array();
        $active_list = array();
        $noactive_list = array();

        if (isset($result['result'])) {
            // Mise à jour automatique des noms des commandes, sauf si désactivée sur l'équipement (configuration UpdateName)
            $updatename = ($EqLogic->getConfiguration('UpdateName') != 1);
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| └───▶︎ :fg-info:' . (__('Mise à jour des noms', __FILE__)) . ' ::/fg: ' . ($updatename ? __('actif', __FILE__) : __('non actif', __FILE__)));
            $result_network = $result['result'];

            foreach ($result_network as $result) {
                // Nom de l'appareil (nom de remplacement si primary_name est vide)
                $result['primary_name'] = self::createEq_network_CtrlName($result, Freebox_OS::LOG_EQ);
                if ($result['primary_name'] != '') {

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
                    //Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ :fg-success:' . $result['primary_name'] . ':/fg:');
                    $EqLogic->AddCommand($result['primary_name'], $result['id'], 'info', 'binary', 'Freebox_OS::Network', null, null, $_IsVisible, 'default', 'default', 0, null, 0, 'default', 'default', null, '0', false, true, null, null, null, null, null, null, null, null, null, null, null, $Parameter, $name_connectivity_type);
                }
            }
            // Commandes de l'équipement réseau triées dès la recherche (catégorie, connectés d'abord, puis nom), comme au rafraîchissement
            Free_Refresh::sortNetworkCmds($EqLogic, array(), true, true);
            // Tri alphabétique (chiffres dans l'ordre naturel, sans tenir compte des majuscules) puis liste "valeur|libellé;…"
            $toList = function ($_items) {
                asort($_items, SORT_NATURAL | SORT_FLAG_CASE);
                return implode(';', array_map(function ($_value, $_label) {
                    return $_value . '|' . $_label;
                }, array_keys($_items), $_items));
            };
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ :fg-success:' . (__('Appareil(s) connecté(s)', __FILE__)) . ' ::/fg: ' . $toList($active_list));
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ :fg-success:' . (__('Appareil(s) non connecté(s)', __FILE__)) . ' ::/fg: ' . $toList($noactive_list));
            // Liste des appareils de Gestion réseau : réseau local seulement (les modifications passent par lan/browser/pub),
            // la recherche Wi-Fi invité ne la remplace plus par ses seuls appareils
            if ($_network != 'LAN') {
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
                return;
            }
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ :fg-success:' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' . $logicalinfo['managementName']);
            // Équipement core/config/json/eq/management.json, commande dans core/config/json/cmd/management_host.json
            // Option vide en tête de la liste : chaque choix réel déclenche l'envoi de sa valeur
            $EqLogic = Freebox_OS::AddEqLogic_json('management');
            if (is_object($EqLogic)) {
                $EqLogic->AddCommand_json('management_host', 0, array(), array('network_list' => '|' . __('-- Choisir --', __FILE__) . ';' . $toList($network_list)));
                $EqLogic->refreshWidget();
            }
        } else {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . (__('Aucun appareil trouvé', __FILE__)));
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    public static function createEq_parental($logicalinfo, $_refresh = false)
    {
        // Liste des profils seulement ($_refresh, aussi appelée par Free_Refresh) : log en cours (Freebox_OS::$logCreate)
        if ($_refresh) {
            return self::createEq_parental_run($logicalinfo, $_refresh, Freebox_OS::$logCreate);
        }
        // Création des équipements du contrôle parental : log à part Freebox_OS::LOG_PARENTAL (création des équipements et des commandes comprise)
        $previousLog = Freebox_OS::$logCreate;
        Freebox_OS::$logCreate = Freebox_OS::LOG_PARENTAL;
        try {
            return self::createEq_parental_run($logicalinfo, $_refresh, Freebox_OS::LOG_PARENTAL);
        } finally {
            Freebox_OS::$logCreate = $previousLog;
        }
    }
    private static function createEq_parental_run($logicalinfo, $_refresh, $_log)
    {
        // Droits "profile" (Gestion des profils utilisateur, API network_control) et "parental" (Accès au contrôle parental, marqué obsolète
        // dans l'API mais toujours proposé par Freebox OS) : création bloquée seulement si les deux sont refusés ; recherche seulement, pas la relecture des profils
        if (!$_refresh && Free_API::hasRight('parental') === false && !Free_API::rightAllowsCreate('profile', __('Contrôle parental', __FILE__), $_log)) {
            return array();
        }
        // Aussi appelée directement par Free_Refresh (sans createEq)
        self::$Free_API = self::$Free_API ?? new Free_API();
        if (!$_refresh) {
            Free_API::log($_log, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['parentalName'] . ' ──');
        } else {
            Free_API::log($_log, 'debug', '| :fg-info:───▶︎ ' . (__('Lecture des profils du contrôle parental (liste de Gestion réseau)', __FILE__)) . ':/fg:');
        }
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'network_control', !$_refresh, !$_refresh, true, true);
        if (isset($result['result'])) {
            $parental_profiles = array(); // id => nom, pour la liste "Sélection du contrôle parental" de l'équipement Gestion réseau
            $profiles_by_mac = array(); // adresse MAC => (id du profil => nom) : un appareil peut être dans plusieurs profils
            // Toutes les images de profil proposées par la box (profile_01 à profile_12, /resources/images/profile/) : déjà là quand un profil change d'icône
            if (!$_refresh) {
                Free_API::log($_log, 'debug', '| :fg-info:───▶︎ ' . __('Recherche des images des profils', __FILE__) . ' (profile_01 ' . __('à', __FILE__) . ' profile_12):/fg:');
                $icons = 0;
                for ($number = 1; $number <= 12; $number++) {
                    if (self::downloadBoxImage(sprintf('/resources/images/profile/profile_%02d.png', $number), 'parental_', true) !== '') {
                        $icons++;
                    }
                }
                Free_API::log($_log, 'debug', '| ───▶︎ ' . __('Images des profils disponibles', __FILE__) . ' : ' . $icons . ' / 12');
            }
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
                Free_API::log($_log, 'debug', '| :fg-success:───▶︎ ' . (__('Début de création des commandes spécifiques pour le contrôle parental', __FILE__)) . ' :/fg:');
                Free_API::log($_log, 'debug', '| ───▶︎ ' . (__('Nom du contrôle parental', __FILE__)) . ' : ' . $Equipement['profile_name']);
                // Un équipement par profil : core/config/json/eq/parental.json, commandes dans core/config/json/cmd/parental.json
                $parental = Freebox_OS::AddEqLogic_json('parental', array('id' => $Equipement['profile_id'], 'name' => $Equipement['profile_name']));
                if (!is_object($parental)) {
                    continue;
                }
                // Image du profil (profile_icon fourni par network_control, comme les icônes des appareils réseau) : téléchargée depuis la box au format des icônes du plugin, sinon image par défaut
                $profileIcon = self::downloadBoxImage($Equipement['profile_icon'] ?? '', 'parental_', true);
                if ($parental->getConfiguration('profile_icon', '') !== $profileIcon) {
                    $parental->setConfiguration('profile_icon', $profileIcon);
                    $parental->save(true);
                }
                $parental->AddCommand_json('parental');
            }
            // Équipement Gestion réseau : liste de choix des profils "id|nom;id|nom", triée par nom (ordre alphabétique, sans tenir compte des majuscules)
            asort($parental_profiles, SORT_NATURAL | SORT_FLAG_CASE);
            // Profils de chaque appareil des équipements réseau, recalculés en entier avec tous les profils (profils supprimés retirés)
            // "control_parental_list" : id => nom ; "control_parental" : noms séparés par des virgules (fenêtre d'information de l'appareil)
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
            Free_API::log($_log, 'debug', ':fg-success:───▶︎ ' . (__('Mise à jour des profils des appareils', __FILE__)) . ' ::/fg: ' . $parental_changed);
            // Option vide en tête : chaque choix réel déclenche l'envoi de sa valeur (la première option affichée ne peut pas être "choisie")
            $parental_profile_list = '|' . __('-- Choisir --', __FILE__) . ';' . implode(';', array_map(function ($id, $name) {
                return $id . '|' . $name;
            }, array_keys($parental_profiles), $parental_profiles)) . ';none|' . __('Aucun profil (supprimer du profil actuel)', __FILE__); // "none" : appareil retiré de son profil
            // Mise à jour de la liste de la commande "Sélection du contrôle parental" de Gestion réseau (créée par createEq_management)
            $EqLogic = eqLogic::byLogicalId($logicalinfo['managementID'], 'Freebox_OS');
            $profileCmd = is_object($EqLogic) ? $EqLogic->getCmd('action', 'profile_id') : null;
            Free_API::log($_log, 'debug', '───▶︎ ' . (__('Liste des profils', __FILE__)) . ' : ' . $parental_profile_list);
            if (!is_object($profileCmd)) {
                if (!$_refresh) {
                    Free_API::log($_log, 'debug', ':fg-warning:───▶︎ ' . (__('Commande "Sélection du contrôle parental" absente : relancer la recherche de Gestion réseau', __FILE__)) . ':/fg:');
                }
            } elseif ($profileCmd->getConfiguration('listValue', '') !== $parental_profile_list) {
                $profileCmd->setConfiguration('listValue', $parental_profile_list);
                $profileCmd->save(true);
                Free_API::log($_log, 'debug', ':fg-success:───▶︎ ' . (__('Mise à jour de la liste des profils du contrôle parental', __FILE__)) . ':/fg:');
            } else {
                Free_API::log($_log, 'debug', ':fg-success:───▶︎ ' . (__('Liste des profils du contrôle parental inchangée', __FILE__)) . ':/fg:');
            }
        } else {
            $parental_profile_list = '';
            Free_API::log($_log, 'debug', ':fg-warning: ───▶︎' . (__('Aucun contrôle parental', __FILE__)) . ' :/fg:──');
        }
        if (!$_refresh) {
            Free_API::log($_log, 'debug', '└────────────────────');
        }
        return $parental_profile_list;
    }
    private static function createEq_phone($logicalinfo)
    {
        // Droit "calls" (Accès au journal d'appels)
        if (!Free_API::rightAllowsCreate('calls', $logicalinfo['phoneName'], Freebox_OS::LOG_EQ)) {
            return;
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['phoneName'] . ' ──');
        // Équipement décrit dans core/config/json/eq/phone.json, commandes dans core/config/json/cmd/phone.json
        $phone = Freebox_OS::AddEqLogic_json('phone');
        if (is_object($phone)) {
            // Contacts (Nb Contacts, Liste des contacts) : seulement si le droit "contacts" de l'application est accordé (lu à l'appairage et à chaque session)
            $contacts = (Free_API::hasRight('contacts') === true);
            $phone->AddCommand_json('phone', 0, $contacts ? array('contacts') : array());
            if (!$contacts) {
                foreach (array('contacts_nb', 'contacts_list') as $logicalId) {
                    $cmd = $phone->getCmd('info', $logicalId);
                    if (is_object($cmd)) {
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| :fg-warning:───▶︎ ' . (__('Droit "Accès aux contacts" non accordé, commande supprimée', __FILE__)) . ' ::/fg: ' . $cmd->getName());
                        $cmd->remove();
                    }
                }
            }
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    // Players TV : un équipement par player de la box (eq/player.json), commandes selon son statut (cmd/player.json)
    private static function createEq_player($logicalinfo)
    {
        // Droit "player" (Contrôle du Freebox Player)
        if (!Free_API::rightAllowsCreate('player', $logicalinfo['playerName'], Freebox_OS::LOG_EQ)) {
            return;
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: ' . $logicalinfo['playerName'] . ' ──');
        $Free_API = self::$Free_API ?? new Free_API();
        $result = $Free_API->universal_get('universalAPI', null, null, 'player', false, true, true);
        $nb_player = 1;
        if (isset($result['result']) && is_array($result['result'])) {
            $result = $result['result'];
            if ($result != null) {
                foreach ($result as $Equipement) {
                    $_mac = $Equipement['mac'] ?? '';
                    if (($Equipement['device_name'] ?? null) == null) {
                        $_devicename = 'Player - ' . ($Equipement['id'] ?? '') . ' - ' . $_mac;
                    } else {
                        $_devicename = $Equipement['device_name'];
                    }
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . (__('Configuration du player', __FILE__)) . ' : ' . $nb_player . ' - ' . $_devicename);
                    $player_ID = $_mac;
                    $player_STATE = 'KO';
                    $player_API_VERSION = '_';
                    $player_ID_MAC = 'MAC';
                    // Variantes des commandes (cmd/player.json) : api (version de l'API connue), running (statut disponible), router (box en mode routeur)
                    $variants = array();
                    if (!empty($Equipement['id'])) {
                        $player_log =  ' ' . (__('Le statut du Player est-il disponible', __FILE__)) . ' : ';
                        if (isset($Equipement['api_version'])) {
                            $player_API_VERSION = 'v' . $Equipement['api_version'];
                            $major = strstr($player_API_VERSION, '.', true);
                            if ($major !== false) {
                                $player_API_VERSION = $major;
                            }
                            $variants[] = 'api';
                        }
                        // Pas de requête de statut si la version de l'API du player est inconnue.
                        $results_playerID = null;
                        if ($player_API_VERSION !== '_') {
                            $results_playerID = $Free_API->universal_get('universalAPI', null, null, 'player/' . $Equipement['id'] . '/api/' . $player_API_VERSION . '/status', true, true, false);
                        }
                        $player_ID = $Equipement['id'];
                        if (is_array($results_playerID) && isset($results_playerID['power_state'])) {
                            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ :fg-info:' . __('État du player', __FILE__) . ' ::/fg: ' . $results_playerID['power_state']);
                            if ($results_playerID['power_state'] == 'running' || $results_playerID['power_state'] == 'standby') {
                                $player_STATE = 'OK';
                            }
                            $player_ID_MAC = 'ID';
                        }
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . __('Player', __FILE__) . ' : ' . $_devicename . ' -- Id : ' . $Equipement['id'] . ':/fg:: ' . $player_log . '[  ' . $player_STATE . '  ]');
                        if ($player_STATE == 'OK') {
                            $variants[] = 'running';
                            if (config::byKey('TYPE_FREEBOX_MODE', 'Freebox_OS') == 'router') {
                                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-success: ───▶︎ ' . (__('BOX EN MODE ROUTER : Création de la commande Adresse IPV4 du player', __FILE__)) . ':/fg:');
                                $variants[] = 'router';
                            } else {
                                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . (__('BOX EN MODE BRIDGE : Pas de création de la commande Adresse IPV4 du player', __FILE__)) . ':/fg:');
                            }
                        }
                    }
                    // Équipement (eq/player.json) puis commandes (cmd/player.json, liste des touches de la télécommande : Free_Remote)
                    $EqLogic = Freebox_OS::AddEqLogic_json('player', array(
                        'name' => $_devicename,
                        'id' => $player_ID,
                        'state' => $player_STATE,
                        'id_mac' => $player_ID_MAC,
                        'api_version' => $player_API_VERSION,
                        'mac' => $_mac,
                    ));
                    if (!is_object($EqLogic)) {
                        continue;
                    }
                    if (empty($Equipement['id'])) {
                        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . (__('Aucune info supplémentaire disponible pour le player ou absence d\'ID', __FILE__)) . ':/fg:');
                    }
                    $EqLogic->AddCommand_json('player', 0, $variants, array('remote_key_list' => Free_Remote::listValue()));
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ───▶︎ ' . (__('Fin de la configuration du player', __FILE__)) . ' : ' . $nb_player . ' / ' . $_devicename);
                    $nb_player++;
                }
            } else {
                Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . (__('Pas de', __FILE__)) . ' ' . $logicalinfo['playerName'] . ' ' . (__('sur votre box', __FILE__)) . ':/fg:');
            }
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_system($logicalinfo)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '    .  $logicalinfo['systemName'] . ' ──');
        // Équipement décrit dans core/config/json/eq/system.json
        $system = Freebox_OS::AddEqLogic_json('system');
        if (!is_object($system)) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
            return;
        }
        // Réponse de system lue une seule fois : options de la box (variantes) et capteurs
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'system', true, true, null);
        $result = is_array($result) ? $result : array();
        // Commandes : core/config/json/cmd/system.json (ordres fixés dans le fichier)
        //    - variantes : mode veille, Wifi éco et USB3 seulement si la box les donne
        $options = array(
            'standby' => array(isset($result['model_info']['has_standby']), __('Mode Gestion d\'énergie', __FILE__)),
            'eco_wifi' => array(isset($result['model_info']['has_eco_wifi']), __('Mode Veille Wifi', __FILE__)),
            'usb3' => array(isset($result['usb3_enable']), __('Support USB3', __FILE__)),
        );
        $variants = array();
        foreach ($options as $variant => $option) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-success:───▶︎ ' . $option[1] . ' ::/fg: ' . ($option[0] ? __('Oui', __FILE__) : __('Non', __FILE__)));
            if ($option[0]) {
                $variants[] = $variant;
            }
        }
        //    - liste des langues de la box (lang, "avalaible" : orthographe du champ dans l'API Freebox)
        $lang = self::$Free_API->universal_get('universalAPI', null, null, 'lang', true, true, null);
        $langList = array();
        foreach ((array) ($lang['avalaible'] ?? array()) as $code) {
            $langList[] = $code . '|' . self::langLabel($code);
        }
        $system->AddCommand_json('system', 0, $variants, array('lang_list' => implode(';', $langList)));
        // Capteurs (température, ventilateurs) et cartes d'extension : core/config/json/cmd/system_sensor.json, une commande par élément, ordre 20 et suivants
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour l\'équipement', __FILE__)) . ' ::/fg: ' . $logicalinfo['systemName'] . ' - Capteurs');
        $order = 20;
        foreach (array('sensors', 'fans', 'expansions') as $group) {
            if (!isset($result[$group]) || !is_array($result[$group])) {
                Free_API::log(Freebox_OS::LOG_EQ, 'info', '|:fg-warning:───▶︎ ' . (__('Module', __FILE__)) . ' :/fg::fg-info:' . $group . ' :/fg:: ' . (__('non disponible', __FILE__)));
                continue;
            }
            foreach ($result[$group] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                if ($group == 'expansions') {
                    // Carte d'extension : slot, type, présence ; carte 4G (dsl_lte) : commandes de core/config/json/cmd/system_4G.json
                    $values = array('id' => $item['slot'] ?? '', 'name' => '', 'type' => $item['type'] ?? '');
                    $variant = 'expansion';
                    $value = $item['present'] ?? null;
                } else {
                    $values = array('id' => $item['id'] ?? '', 'name' => $item['name'] ?? '', 'type' => '');
                    $variant = (strpos($values['id'], 'temp') !== false) ? 'temp' : ((strpos($values['id'], 'fan') !== false) ? 'fan' : 'sensor');
                    $value = $item['value'] ?? null;
                }
                if ((string) $values['id'] === '' || ($group != 'expansions' && $values['name'] === '')) {
                    continue;
                }
                $order += count($system->AddCommand_json('system_sensor', $order, array($variant), $values));
                $system->checkAndUpdateCmd($values['id'], $value);
                if ($group == 'expansions' && $values['type'] == 'dsl_lte') {
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-success:───▶︎ ' . (__('Ajout des commandes spécifiques pour', __FILE__)) . ' ::/fg: 4G');
                    $system->AddCommand_json('system_4G', 31);
                }
            }
        }
        Free_Refresh::RefreshInformation($logicalinfo['systemID']);
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_Type_Box($type_Log = 'info')
    {
        Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '┌── :fg-success: ' . (__('Vérification de la compatibilité de la box avec certaines options', __FILE__)) . ' :/fg:──');

        // Récupération des informations
        $router = self::$Free_API->universal_get('universalAPI', null, null, 'lan/config/', true, true, null);
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'system', true, true, null);
        $model = (is_array($result) && isset($result['model_info'])) ? $result['model_info'] : array();
        $mode = is_array($router) ? ($router['mode'] ?? '') : '';
        $board = is_array($result) ? ($result['board_name'] ?? '') : '';

        // Sauvegarde du mode réseau de la box
        config::save('TYPE_FREEBOX_MODE', $mode, 'Freebox_OS');
        Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '| :fg-info:───▶︎ ' . (__('Mode réseau', __FILE__)) . ' ::/fg: ' . $mode);

        // Options de la box (model_info) : compatible seulement si la clé est présente ET à true
        // clé => array(libellé du log, clé de configuration enregistrée ou null, textes Oui / Non du log)
        $yesNo = array(__('Oui', __FILE__), __('Non', __FILE__));
        $options = array(
            'has_vm' => array(__('Box compatible avec les VM', __FILE__), 'FREEBOX_VM', $yesNo),
            'has_eco_wifi' => array(__('Box compatible avec le mode Eco Wifi', __FILE__), 'FREEBOX_HAS_ECO_WFI', $yesNo),
            'has_led_strip' => array(__('Box compatible avec les LED rouges', __FILE__), 'FREEBOX_LED_RD', $yesNo),
            'has_status_led' => array(__('Box compatible avec éteindre la LED', __FILE__), null, $yesNo),
            'has_lcd_orientation' => array(__('Box compatible avec l\'orientation du texte sur l\'afficheur', __FILE__), 'FREEBOX_LCD_TEXTE', $yesNo),
            'has_home_automation' => array(__('Module domotique', __FILE__), null, array(__('Présent', __FILE__), __('Non présent', __FILE__))),
        );
        $Setting = array();
        foreach ($options as $key => $option) {
            $Setting[$key] = empty($model[$key]) ? 0 : 1;
            Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '| :fg-info:───▶︎ ' . $option[0] . ' ::/fg: ' . $option[2][$Setting[$key] ? 0 : 1]);
            if ($option[1] !== null) {
                config::save($option[1], $Setting[$key], 'Freebox_OS');
            }
        }

        // Domotique (tiles) : uniquement la Freebox Delta (fbxgw7r)
        $Setting['has_home_box'] = ($board == 'fbxgw7r') ? 'OK' : 'KO';
        if ($Setting['has_home_box'] == 'KO') {
            // Box non compatible : désactivation et suppression du cron domotique
            config::save('FREEBOX_TILES_CRON', 0, 'Freebox_OS');
            if (Freebox_OS::cronDaemon('FreeboxGET', 'remove')) {
                Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '|  OK  ' . (__('Suppression du cron domotique', __FILE__)));
            }
            Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '| :fg-info:───▶︎ ' . (__('État CRON Domotique', __FILE__)) . ' ::/fg: 0');
        }
        Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '| :fg-info:───▶︎ ' . (__('Box compatible avec la domotique', __FILE__)) . ' ::/fg: ' . $Setting['has_home_box']);
        config::save('TYPE_FREEBOX_TILES', $Setting['has_home_box'], 'Freebox_OS');

        // Compatibilité WebSocket : appareils réseau en mode routeur (LAN), VM si la box les gère
        $websocket_types = array();
        if ($mode == 'router') {
            $websocket_types[] = 'LAN';
        }
        if ($Setting['has_vm']) {
            $websocket_types[] = 'VM';
        }
        $Setting['websocket'] = !empty($websocket_types);
        $Setting['websocket_type'] = implode(' + ', $websocket_types); // 'LAN', 'VM', 'LAN + VM' ou '' si non compatible
        Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '| :fg-info:───▶︎ ' . (__('Box compatible avec le WebSocket', __FILE__)) . ' ::/fg: ' . ($Setting['websocket'] ? __('Oui', __FILE__) . ' (' . $Setting['websocket_type'] . ')' : __('Non', __FILE__)));
        config::save('WEBSOCKET', $Setting['websocket'], 'Freebox_OS');
        config::save('WEBSOCKET_TYPE', $Setting['websocket_type'], 'Freebox_OS');

        // État du disque (null si la box ne le donne pas)
        $Setting['disk_status'] = is_array($result) ? ($result['disk_status'] ?? null) : null;
        if ($Setting['disk_status'] !== null) {
            $disk_descriptions = array(
                'not_detected' => __('Le disque n\'a pas été détecté', __FILE__),
                'disabled' => __('Le disque est désactivé', __FILE__),
                'initializing' => __('Le disque est en cours d\'initialisation', __FILE__),
                'error' => __('Le disque n\'a pas pu être monté', __FILE__),
                'active' => __('Le disque est prêt', __FILE__),
            );
            Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '| :fg-info:───▶︎ ' . (__('État du disque', __FILE__)) . ' ::/fg: ' . $Setting['disk_status'] . ' / ' . ($disk_descriptions[$Setting['disk_status']] ?? $Setting['disk_status']));
        }

        // Modèle de la box : board_name et pretty_name
        config::save('TYPE_FREEBOX', $board, 'Freebox_OS');
        Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '| :fg-info:───▶︎ Board name ::/fg: ' . $board);
        config::save('TYPE_FREEBOX_NAME', $model['pretty_name'] ?? '', 'Freebox_OS');
        Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '| :fg-info:───▶︎ ' . (__('Type de box', __FILE__)) . '  ::/fg: ' . ($model['pretty_name'] ?? ''));

        Free_API::log(Freebox_OS::LOG_EQ, $type_Log, '└────────────────────');
        return $Setting;
    }
    /**
     * Serveur VPN et Client VPN (API vpn/ et vpn_client/status, marquées instables par Free) : lecture seule, aucune commande action
     * tant que le plugin n'utilise pas l'API en HTTPS. Chaque équipement est créé seulement si la box répond.
     * Les configurations du client (vpn_client/config) ne sont jamais lues : elles contiennent des secrets (clés, mots de passe).
     */
    private static function createEq_vpn($logicalinfo)
    {
        // VPN Serveur : commandes générales puis une série par serveur de la box (OpenVPN, WireGuard, PPTP, IPsec)
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: ' . __('VPN Serveur', __FILE__) . ' ──');
        $servers = self::$Free_API->universal_get('universalAPI', null, null, 'vpn/', true, true, true);
        if (is_array($servers) && !empty($servers['success']) && isset($servers['result']) && is_array($servers['result'])) {
            $vpnServer = Freebox_OS::AddEqLogic_json('vpn_server');
            if (is_object($vpnServer)) {
                $vpnServer->AddCommand_json('vpn_server');
                $order = 10;
                foreach ($servers['result'] as $server) {
                    if (empty($server['name'])) continue;
                    $vpnServer->AddCommand_json('vpn_server_item', $order, array(), array('id' => $server['name'], 'name' => Free_Refresh::vpnServerName($server['name'])));
                    $order += 2;
                }
                Free_Refresh::refresh_vpn_server($vpnServer, self::$Free_API);
            }
        } else {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . __('Serveur VPN non disponible', __FILE__) . ' ───▶︎ ' . (__('Pas de création de l\'équipement', __FILE__)) . ':/fg:');
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
        // VPN Client : état de la connexion de la box à un VPN externe
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: ' . __('VPN Client', __FILE__) . ' ──');
        $status = self::$Free_API->universal_get('universalAPI', null, null, 'vpn_client/status', true, true, true);
        if (is_array($status) && !empty($status['success'])) {
            $vpnClient = Freebox_OS::AddEqLogic_json('vpn_client');
            if (is_object($vpnClient)) {
                $vpnClient->AddCommand_json('vpn_client');
                Free_Refresh::refresh_vpn_client($vpnClient, self::$Free_API);
            }
        } else {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ───▶︎ ' . __('Client VPN non disponible', __FILE__) . ' ───▶︎ ' . (__('Pas de création de l\'équipement', __FILE__)) . ':/fg:');
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    private static function createEq_VM($logicalinfo)
    {
        // Droit "vm" (Contrôle de la VM)
        if (!Free_API::rightAllowsCreate('vm', $logicalinfo['VMName'], Freebox_OS::LOG_EQ)) {
            return;
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['VMName'] . ' ──');
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'vm', true, true, false);
        if (!is_array($result)) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '|:fg-warning: ──────▶︎ ' . (__('Pas de', __FILE__)) . ' ' . $logicalinfo['VMName'] . ' ' . (__('sur votre box', __FILE__)) . ':/fg:');
            return;
        }
        foreach ($result as $Equipement) {
            // Nom : nom de la VM, sinon nom d'hôte cloud-init, sinon VM_<id>
            $VM_name = $Equipement['name'] ?? '';
            if ($VM_name == '') {
                $VM_name = ($Equipement['cloudinit_hostname'] ?? '') != '' ? $Equipement['cloudinit_hostname'] : 'VM_' . $Equipement['id'];
            }
            // Un équipement par VM : core/config/json/eq/VM.json, commandes dans core/config/json/cmd/VM.json
            $_VM = Freebox_OS::AddEqLogic_json('VM', array('id' => $Equipement['id'], 'name' => $VM_name));
            if (is_object($_VM)) {
                $_VM->AddCommand_json('VM');
            }
        }
    }
    private static function createEq_wifi($logicalinfo, $API_version)
    {
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '┌── :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['wifiName'] . ' ──');
        // Équipement décrit dans core/config/json/eq/wifi.json
        $Wifi = Freebox_OS::AddEqLogic_json('wifi');
        if (!is_object($Wifi)) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
            return;
        }
        // Commandes fixes : core/config/json/cmd/wifi.json (ordres fixés dans le fichier)
        //    - variante eco_wifi : mode Éco-WiFi si la box le supporte ; variante steering : API v16 et plus
        $system = self::$Free_API->universal_get('universalAPI', null, null, 'system', true, true, null);
        $variants = array();
        if (isset($system['model_info']['has_eco_wifi'])) {
            $variants[] = 'eco_wifi';
        } else {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────▶︎ ' . (__('Mode Eco non supporté', __FILE__)));
        }
        if ($API_version != 'v15') {
            $variants[] = 'steering';
        } else {
            Free_API::log(Freebox_OS::LOG_EQ, 'error', __('La version minimum de l\'API doit être en', __FILE__) . ' = v16 ───▶︎ ' . (__('La version actuelle de la box est', __FILE__)) . ' ' . $API_version);
        }
        // Planification : mode de veille de la box (standby/config) géré par l'équipement Système, sinon ancienne planification du Wifi (variante wifi_planning, wifi/planning)
        $standby = self::$Free_API->universal_get('universalAPI', null, null, 'standby/config', true, true, false);
        $hasStandby = is_array($standby) && isset($standby['mapping']);
        if (!$hasStandby) {
            $variants[] = 'wifi_planning';
        }
        $Wifi->AddCommand_json('wifi', 0, $variants);
        // Anciennes commandes de planification du Wifi : déplacées dans l'équipement Système (mode de veille)
        foreach (($hasStandby ? array('use_planningOn', 'use_planningOff', 'mode_planning', 'use_planning', 'planning_mode') : array('mode_planning', 'planning_mode')) as $oldLogicalId) {
            foreach (array('action', 'info') as $oldType) {
                $oldCmd = $Wifi->getCmd($oldType, $oldLogicalId);
                if (is_object($oldCmd)) {
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────▶︎ ' . (__('Suppression de la commande', __FILE__)) . ' : ' . $oldCmd->getName() . ' (' . (__('Mode de veille géré par l\'équipement Système', __FILE__)) . ')');
                    $oldCmd->remove();
                }
            }
        }
        // Cartes Wifi : core/config/json/cmd/wifi_ap.json, état et appareils connectés de chaque carte, ordre 49 et suivants
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['wifiName'] . ' / ' . $logicalinfo['wifiAPName'] . ' ──');
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'wifi/ap', true, true, true);
        $order = 49;
        foreach ((array) ($result['result'] ?? array()) as $card) {
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────▶︎ ' . (__('Nom de la commande', __FILE__)) . ' : ' .  (__('État Wifi', __FILE__)) . ' ' . $card['name'] . ' - Id : ' . $card['id'] . ' - ' . (__('Status', __FILE__)) . ' : ' . ($card['status']['state'] ?? ''));
            $order += count($Wifi->AddCommand_json('wifi_ap', $order, array(), array('id' => $card['id'], 'name' => $card['name'])));
        }
        // Sessions WPS : core/config/json/cmd/wifi_bss.json, une par réseau Wifi (SSID) comme dans Freebox OS, ordre 30 et suivants
        //    - réseaux proposés par la box (wifi/wps/candidates), sinon réseaux (BSS) avec le WPS activé ; un seul BSS par SSID (toutes les bandes du réseau)
        //    - commandes WPS des réseaux disparus (anciennes commandes par carte) supprimées
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────▶︎ :fg-success:' . (__('Début de création des commandes spécifiques pour', __FILE__)) . ' ::/fg: '  . $logicalinfo['wifiName'] . ' / ' . $logicalinfo['wifiWPSName'] . ' ──');
        $networks = array(); // ssid => bssid
        $result = self::$Free_API->universal_get('universalAPI', null, null, 'wifi/wps/candidates', true, true, true);
        foreach ((array) ($result['result'] ?? array()) as $candidate) {
            if (!empty($candidate['bssid']) && !isset($networks[$candidate['ssid'] ?? ''])) {
                $networks[$candidate['ssid'] ?? ''] = $candidate['bssid'];
            }
        }
        if (empty($networks)) {
            $result = self::$Free_API->universal_get('universalAPI', null, null, 'wifi/bss', true, true, true);
            foreach ((array) ($result['result'] ?? array()) as $bss) {
                if (empty($bss['config']['wps_enabled']) || empty($bss['id'])) {
                    continue;
                }
                $ssid = !empty($bss['config']['use_default_config']) ? ($bss['shared_bss_params']['ssid'] ?? '') : ($bss['config']['ssid'] ?? '');
                if (!isset($networks[$ssid])) {
                    $networks[$ssid] = $bss['id'];
                }
            }
        }
        $order = 30;
        foreach ($networks as $ssid => $bssid) {
            Free_API::addSsid($ssid); // nom du réseau masqué (***) dans ce log et dans les noms des commandes WPS
            Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────▶︎ ' . (__('Réseau Wifi WPS', __FILE__)) . ' : *** - BSSID : ' . $bssid);
            $order += count($Wifi->AddCommand_json('wifi_bss', $order, array(), array('id' => $bssid, 'ssid' => $ssid)));
        }
        $wpsState = $Wifi->getCmd('info', 'wifiWPS');
        if (is_object($wpsState)) {
            foreach ($Wifi->getCmd('action') as $action) {
                if ($action->getValue() == $wpsState->getId() && $action->getLogicalId() != 'wifiSessionWPSOff' && !in_array($action->getLogicalId(), $networks, true)) {
                    Free_API::log(Freebox_OS::LOG_EQ, 'debug', '| ──────▶︎ ' . (__('Suppression de la commande WPS inutile', __FILE__)) . ' : ' . $action->getName());
                    $action->remove();
                }
            }
        }
        Free_API::log(Freebox_OS::LOG_EQ, 'debug', '└────────────────────');
    }
    // Lit une image depuis des octets en masquant uniquement l'avertissement libpng sur les PNG entrelacés
    // ("Interlace handling should be turned on..."). GD lit correctement ces PNG ; le @ ne suffit pas car le
    // message est émis par la bibliothèque C libpng. Sert aussi de test : si ce warning disparaît des logs,
    // c'est qu'il venait bien du plugin (lecture d'une image de la box) et pas d'ailleurs.
    private static function imageFromStringNoInterlaceWarning($_bytes)
    {
        set_error_handler(function ($_errno, $_errstr) {
            // true : avertissement avalé (seulement l'entrelacement libpng) ; false : laissé au gestionnaire habituel
            return stripos($_errstr, 'Interlace handling') !== false;
        });
        try {
            return imagecreatefromstring($_bytes);
        } finally {
            restore_error_handler();
        }
    }

    private static function boxImageCard($_png)
    {
        /**
         * Met une image (PNG) au format des icônes du plugin (core/img/*.png : 309 x 348 px), avec le fond de airmedia.png :
         * carré rouge de 309 px aux coins arrondis, image centrée en blanc avec une ombre portée en diagonale, marge transparente en bas.
         * Sans l'extension GD, l'image est renvoyée telle quelle.
         */

        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return $_png;
        }
        $source = self::imageFromStringNoInterlaceWarning($_png);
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
        // Images libérées : unset (imagedestroy obsolète depuis PHP 8.5, sans effet depuis PHP 8.0)
        unset($source, $layer, $card);
        return is_string($result) && $result !== '' ? $result : $_png;
    }
    public static function cleanHostName($name)
    {
        // Nom d'appareil réseau utilisable comme nom de commande Jeedom (caractères interdits remplacés)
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
    public static function downloadBoxImage($_iconPath, $_prefix = '', $_card = false)
    {
        /** Liste des types de périphériques (lan/browser/types) et téléchargement des icônes
         * $_refresh = true (Free_Refresh::refresh_management) : liste seule, sans icônes ni log détaillé
         * Télécharge une image hébergée par la box (/resources/images/...) dans data/img/icons/<prefixe><nom>.png.
         * $_card = true : image mise au format des icônes du plugin (voir boxImageCard).
         * Messages dans le log en cours (Freebox_OS::$logCreate : log de la recherche, du contrôle parental...).
         * Renvoie le chemin web de l'image (plugins/Freebox_OS/data/img/icons/...), ou '' si indisponible.
         */

        $iconPath = (string) $_iconPath;
        // On n'accepte que les images hébergées par la box
        if (strpos($iconPath, '/resources/images/') !== 0) {
            return '';
        }
        $name = preg_replace('/[^a-z0-9_]/i', '', pathinfo($iconPath, PATHINFO_FILENAME));
        if ($name === '') {
            return '';
        }
        // Nom de l'image mise au format : versionné par CARD_STYLE, se termine toujours par "_card.png" (testé par l'interface)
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
            $http = Free_API::http(Free_API::baseUrl() . $iconPath);
            $content = $http->exec(10, 2);
        } catch (Exception $e) {
            Free_API::log(Freebox_OS::$logCreate, 'debug', '| [Download Icon] ' . $iconPath . ' : ' . $e->getMessage());
            return '';
        }
        // Vérifie la signature PNG pour ne pas enregistrer une page d'erreur
        if (is_string($content) && $_card && strncmp($content, "\x89PNG\r\n\x1a\n", 8) === 0) {
            // Image brute conservée pour régénérer l'image si le style change
            @file_put_contents($rawFile, $content);
            $content = self::boxImageCard($content);
        }
        if (!is_string($content) || strncmp($content, "\x89PNG\r\n\x1a\n", 8) !== 0 || file_put_contents($destDir . $fileName, $content) === false) {
            Free_API::log(Freebox_OS::$logCreate, 'debug', '| :fg-info:───▶︎ [' . (__('Téléchargement des icônes', __FILE__)) . '] ::/fg: '  . $iconPath . ' - ' . (__('fichier invalide', __FILE__)));
            return '';
        }
        Free_API::log(Freebox_OS::$logCreate, 'debug', '| :fg-info:───▶︎ [' . (__('Téléchargement des icônes', __FILE__)) . '] ::/fg: '  . $iconPath . ' ───▶︎ ' . $fileName);
        return $webPath;
    }
    /**
     * Nom d'un appareil réseau (lan/browser ou WebSocket) pour sa commande Jeedom, nettoyé par cleanHostName.
     * primary_name vide : default_name, puis names[0]['name'], puis l2ident['id'] (adresse MAC), puis id ; nom de remplacement indiqué dans le log $_log.
     */
    public static function createEq_network_CtrlName($host, $_log = 'Freebox_OS')
    {
        $name = trim(self::cleanHostName($host['primary_name'] ?? ''));
        if ($name !== '') {
            return $name;
        }
        $mac = (($host['l2ident']['type'] ?? '') === 'mac_address') ? ($host['l2ident']['id'] ?? '') : '';
        foreach (array('default_name' => $host['default_name'] ?? '', 'names[0][name]' => $host['names'][0]['name'] ?? '', 'l2ident[id]' => $mac, 'id' => $host['id'] ?? '') as $field => $value) {
            $name = trim(self::cleanHostName($value));
            if ($name !== '') {
                Free_API::log($_log, 'debug', '|  :fg-warning:└───▶︎ ' . __('Nom vide sur la Freebox (primary_name), nom de remplacement', __FILE__) . ' ::/fg: ' . $name . ' (' . $field . ') - ID : ' . ($host['id'] ?? ''));
                return $name;
            }
        }
        return '';
    }
    public static function langLabel($code)
    {
        /**
         * Libellé d'une langue de la box (code Freebox : fra, eng, ita) ; code brut si la langue est inconnue
         */
        $labels = array(
            'fra' => __('Français', __FILE__),
            'eng' => __('Anglais', __FILE__),
            'ita' => __('Italien', __FILE__)
        );
        return $labels[$code] ?? $code;
    }
}
