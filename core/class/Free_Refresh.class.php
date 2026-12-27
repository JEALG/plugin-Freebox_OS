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

class Free_Refresh
{
    // $typerefresh : 'rules' pour un profil du contrôle parental = pauses planifiées lues aussi et renvoyées (fenêtre des pauses planifiées)
    //               'action' pour un player = après une action, seulement l'état, l'application, la chaîne et le volume
    public static function RefreshInformation($_freeboxID, $typerefresh = null)
    {
        $Free_API = new Free_API();
        $EqLogics = eqlogic::byId($_freeboxID);
        $API_version = config::byKey('FREEBOX_API', 'Freebox_OS');
        $TYPE_FREEBOX_TILES = config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS');
        if ($API_version == null || $API_version === 'TEST_V8') {
            $result_API = Freebox_OS::FreeboxAPI();
            Free_API::log('Freebox_OS', 'debug', ':fg-info: ' . (__('Version API Compatible avec la Freebox', __FILE__)) . ' : ' . $result_API . ':/fg:');
        }
        if ($_freeboxID === 'Tiles_global') {
            Free_Refresh::refresh_titles_global($EqLogics, $Free_API);
        }
        if (is_object($EqLogics) && $EqLogics->getIsEnable()) {
            $Free_API->eqName = $EqLogics->getName();
            if ($_freeboxID != 'Tiles_global') {
                Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' : ' . $EqLogics->getName() . ' :/fg: ◀︎───────────');
            }
            if ($EqLogics->getConfiguration('type') === 'player' || $EqLogics->getConfiguration('type') === 'parental' || $EqLogics->getConfiguration('type') === 'freeplug' || $EqLogics->getConfiguration('type') === 'VM') {
                $refresh = $EqLogics->getConfiguration('type');
            } else {
                $refresh = $EqLogics->getLogicalId();
            }
            switch ($refresh) {
                case 'management':
                    if ($typerefresh != null) {
                        Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('Reset des valeurs pour cet équipement', __FILE__)));
                        Free_Refresh::refresh_management($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null,  $para_Value_calcul = null, $para_Config_eq = null, $typerefresh);
                        //} else {
                        // Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('Pas de fonction rafraîchir pour cet équipement', __FILE__)));
                    } else {
                        Free_Refresh::refresh_management($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null,  $para_Value_calcul = null, $para_Config_eq = null, $typerefresh);
                    }
                    break;
                case 'airmedia':
                    Free_Refresh::refresh_airmedia($EqLogics, $Free_API);
                    break;
                case 'connexion':
                    Free_Refresh::refresh_connexion($EqLogics, $Free_API);
                    break;
                case 'disk':
                    Free_Refresh::refresh_disk($EqLogics, $Free_API);
                    break;
                case 'downloads':
                    // 'planning' : renvoie aussi la configuration lue (fenêtre planning)
                    return Free_Refresh::refresh_download($EqLogics, $Free_API, null, null, null, null, null, null, $typerefresh === 'planning');
                case 'freeplug':
                    Free_Refresh::refresh_freeplug($EqLogics, $Free_API);
                    break;
                case 'LCD':
                    // 'planning' : renvoie aussi le planning du bandeau LED (fenêtre planning)
                    return Free_Refresh::refresh_LCD($EqLogics, $Free_API, null, null, null, null, null, null, $typerefresh === 'planning');
                case 'homeadapters':
                    if ($TYPE_FREEBOX_TILES == 'OK') {
                        $result = $Free_API->universal_get('universalAPI', null, null, 'home/adapters');
                        foreach ($EqLogics->getCmd('info') as $Command) {
                            foreach ($result as $Cmd) {
                                if ($Cmd['id'] == $Command->getLogicalId()) {
                                    if ($Cmd['status'] == 'active') {
                                        $homeadapters_value = 1;
                                    } else {
                                        $homeadapters_value = 0;
                                    }
                                    Free_API::log('Freebox_OS', 'debug', '| ───▶︎ Update pour Id : ' . $Cmd['id'] . ' -- Nom : ' . $Cmd['label'] . ' -- État : ' . $homeadapters_value);
                                    $EqLogics->checkAndUpdateCmd($Command->getLogicalId(), $homeadapters_value);
                                }
                            }
                        }
                    } else {
                        Free_API::log('Freebox_OS', 'debug', ':fg-warning: ───▶︎ ' . (__('La box n\'est plus compatible avec cette application', __FILE__)) . ' :/fg:──');
                        Freebox_OS::DisableEqLogic($EqLogics, true);
                    }
                    break;
                case 'parental':
                    // Doublons : profil déjà lu il y a moins de 5 s, demande ignorée (sauf lecture des pauses planifiées)
                    // Après une modification (Free_Update), le délai est effacé pour relire le profil tout de suite
                    $guardKey = 'Freebox_OS::parental_refresh::' . $EqLogics->getId();
                    $last = (float) cache::byKey($guardKey)->getValue(0);
                    if ($typerefresh !== 'rules' && $last > 0 && microtime(true) - $last < 5) {
                        break;
                    }
                    cache::set($guardKey, microtime(true), 60);
                    return Free_Refresh::refresh_parental($EqLogics, $Free_API, null, null, null, null, null, null, $typerefresh === 'rules');
                case 'phone':
                    Free_Refresh::refresh_phone($EqLogics, $Free_API);
                    break;
                case 'player':
                    Free_Refresh::refresh_player($EqLogics, $Free_API, null, null, null, null, null, null, $typerefresh === 'action');
                    break;
                case 'netshare':
                    Free_Refresh::refresh_netshare($EqLogics, $Free_API);
                    break;
                case 'network':
                    Free_Refresh::refresh_network_global($EqLogics, $Free_API, 'LAN');
                    break;
                case 'networkwifiguest':
                    Free_Refresh::refresh_network_global($EqLogics, $Free_API, 'WIFIGUEST');
                    break;
                case 'system':
                    // 'planning' : renvoie aussi le mode de veille lu (fenêtre planning)
                    return Free_Refresh::refresh_system($EqLogics, $Free_API, null, null, null, null, null, null, $typerefresh === 'planning');
                case 'VM':
                    Free_Refresh::refresh_VM($EqLogics, $Free_API);
                    break;
                case 'vpn_server':
                    Free_Refresh::refresh_vpn_server($EqLogics, $Free_API);
                    break;
                case 'vpn_client':
                    Free_Refresh::refresh_vpn_client($EqLogics, $Free_API);
                    break;
                case 'wifi':
                    // 'planning' : renvoie aussi le planning lu (fenêtre planning)
                    return Free_Refresh::refresh_wifi($EqLogics, $Free_API, null, null, null, null, null, null, $typerefresh === 'planning');
                default:
                    if ($TYPE_FREEBOX_TILES == 'OK') {
                        Free_Refresh::refresh_titles($EqLogics, $Free_API);
                        // Free_Refresh::refresh_titles_global_CmdbyCmd($EqLogics, $Free_API, true);
                    } else {
                        Free_API::log('Freebox_OS', 'debug', ':fg-warning: ───▶︎ ' . (__('La box n\'est plus compatible avec cette application', __FILE__)) . ' :/fg:──');
                        Freebox_OS::DisableEqLogic($EqLogics, true);
                    }

                    break;
            }
            /* if ($_freeboxID != 'Tiles_global') {
                Free_API::log('Freebox_OS', 'debug', '───────────────────────────────────────────');
            }*/
        }
    }
    /**
     * Nom d'une redirection de port (fw/redir), affiché dans les listes des commandes "Activer / Désactiver redirection de port"
     * et dans la fenêtre "Outils réseau" : "Commentaire (TCP 8080 → 192.168.1.10:80)", sans commentaire "TCP 8080 → 192.168.1.10:80".
     * Les caractères | et ; (séparateurs des listes de choix) sont remplacés par un espace.
     */
    public static function redirLabel($_redir)
    {
        $start = (string) ($_redir['wan_port_start'] ?? '');
        $end = (string) ($_redir['wan_port_end'] ?? '');
        $ports = ($end !== '' && $end !== $start) ? $start . '-' . $end : $start;
        $target = strtoupper((string) ($_redir['ip_proto'] ?? '')) . ' ' . $ports . ' → ' . ($_redir['lan_ip'] ?? '') . ':' . ($_redir['lan_port'] ?? '');
        $comment = trim((string) ($_redir['comment'] ?? ''));
        return str_replace(array('|', ';'), ' ', ($comment !== '') ? $comment . ' (' . $target . ')' : $target);
    }
    /**
     * Redirections de ports de la box (GET fw/redir/) : liste de choix "id|nom" (option vide en tête, triée par nom)
     * et noms des redirections activées. Retourne null si la box ne répond pas (listes et info inchangées).
     */
    public static function redir_list($Free_API)
    {
        $result = $Free_API->universal_get('universalAPI', null, null, 'fw/redir/', true, true, true);
        if (!is_array($result) || empty($result['success'])) {
            Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . __('Redirections de ports non disponibles', __FILE__) . ':/fg:');
            return null;
        }
        $labels = array();
        $active = array();
        foreach ((isset($result['result']) && is_array($result['result'])) ? $result['result'] : array() as $redir) {
            if (!isset($redir['id'])) continue;
            $labels[$redir['id']] = self::redirLabel($redir);
            if (!empty($redir['enabled'])) $active[] = $labels[$redir['id']];
        }
        natcasesort($labels);
        natcasesort($active);
        $list = '|' . __('-- Choisir --', __FILE__);
        foreach ($labels as $id => $label) {
            $list .= ';' . $id . '|' . $label;
        }
        return array('list' => $list, 'labels' => $labels, 'active' => implode(', ', $active));
    }
    /**
     * États des interrupteurs du widget Gestion réseau (incoming : connexions entrantes) : id => 0/1, relus sur la box.
     * Clé de cache Jeedom dédiée, lue et écrite directement (ni configuration d'une commande action, que Jeedom réenregistre
     * après l'exécution, ni cache de l'équipement) : l'état affiché après un clic est toujours celui relu sur la box.
     */
    public static function switchStates($_eqLogic, $_type)
    {
        if (!is_object($_eqLogic)) return array();
        $states = json_decode((string) cache::byKey('Freebox_OS::' . $_type . '_states::' . $_eqLogic->getId())->getValue(''), true);
        return is_array($states) ? $states : array();
    }
    /**
     * Mémorise les états des interrupteurs ; retourne true s'ils ont changé (ancien et nouvel état dans le log)
     */
    public static function setSwitchStates($_eqLogic, $_type, $_states)
    {
        $old = json_encode(self::switchStates($_eqLogic, $_type));
        $new = json_encode((object) $_states);
        if ($old === $new || ($old === '[]' && $new === '{}')) return false;
        cache::set('Freebox_OS::' . $_type . '_states::' . $_eqLogic->getId(), $new);
        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . __('États des interrupteurs du widget', __FILE__) . ' (' . $_type . ') ::/fg: ' . $old . ' → ' . $new);
        return true;
    }
    /**
     * Gestion réseau : listes des commandes "Activer / Désactiver redirection de port" et info "Redirections de ports actives"
     * mises à jour avec les redirections de la box (aussi appelée par la fenêtre "Outils réseau" après une modification).
     */
    public static function refresh_management_redir($_eqLogic, $Free_API = null)
    {
        if (!is_object($_eqLogic)) return;
        $redirs = self::redir_list($Free_API ?? new Free_API());
        if ($redirs === null) return;
        $changed = false;
        foreach (array('redir_on', 'redir_off') as $logicalId) {
            $cmd = $_eqLogic->getCmd('action', $logicalId);
            if (!is_object($cmd) || $cmd->getConfiguration('listValue', '') === $redirs['list']) continue;
            $cmd->setConfiguration('listValue', $redirs['list']);
            $cmd->save(true);
            $changed = true;
        }
        // Pas d'interrupteurs sur le widget Gestion réseau : redirections activées / désactivées dans la fenêtre "Outils réseau" ou par scénario
        Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . __('Redirections de ports', __FILE__) . ' ::/fg: ' . count($redirs['labels']) . ' - ' . __('actives', __FILE__) . ' : ' . ($redirs['active'] !== '' ? $redirs['active'] : '-') . ($changed ? ' - ' . __('liste mise à jour', __FILE__) : ''));
        $_eqLogic->checkAndUpdateCmd('redir_active', $redirs['active']);
    }
    /**
     * Nom d'une connexion entrante (fw/incoming) : nom connu du service (sinon son id), suivi du protocole et du port : "FTP (TCP 21)".
     */
    public static function incomingLabel($_incoming)
    {
        $name = self::incomingName($_incoming);
        $port = (string) ($_incoming['in_port'] ?? '');
        $detail = trim(self::incomingProto($_incoming) . ' ' . $port);
        return str_replace(array('|', ';'), ' ', ($detail !== '') ? $name . ' (' . $detail . ')' : $name);
    }
    /**
     * Nom d'un service des connexions entrantes : nom connu du plugin, sinon l'id donné par la box
     */
    public static function incomingName($_incoming)
    {
        $id = (string) ($_incoming['id'] ?? '');
        // Ids relevés sur une Freebox (fw/incoming, API v16)
        $known = array(
            'bittorrent-dht' => 'BitTorrent DHT',
            'bittorrent-main' => 'BitTorrent',
            'ftp' => 'FTP',
            'ftp_pasv' => __('FTP passif', __FILE__),
            'http' => __('Accès à distance à Freebox OS (HTTP)', __FILE__),
            'https' => __('Accès à distance à Freebox OS (HTTPS)', __FILE__),
            'ipsec_ike' => 'VPN IPsec (IKE)',
            'ipsec_nat' => 'VPN IPsec (NAT-T)',
            'openvpn_bridge' => __('VPN OpenVPN (bridge)', __FILE__),
            'openvpn_routed' => __('VPN OpenVPN (routé)', __FILE__),
            'pptp' => 'VPN PPTP',
            'wireguard' => 'VPN WireGuard',
        );
        return $known[$id] ?? $id;
    }
    /**
     * Protocole d'une connexion entrante : champ "type" de la box (tcp, udp, tcp_udp) affiché "TCP", "UDP", "TCP/UDP"
     */
    public static function incomingProto($_incoming)
    {
        return strtoupper(str_replace('_', '/', (string) ($_incoming['type'] ?? ($_incoming['port_type'] ?? ''))));
    }
    /**
     * Connexions entrantes de la box : liste de choix "id|nom" (option vide en tête, triée par nom), noms des services activés
     * et états id => 0/1. Retourne null si la box ne répond pas (listes et info inchangées).
     */
    public static function incoming_list($Free_API)
    {
        $result = $Free_API->incoming('GET');
        if ($result === false) {
            return null;
        }
        $labels = array();
        $active = array();
        $states = array();
        foreach ($result as $incoming) {
            if (!isset($incoming['id']) || !empty($incoming['readonly'])) continue; // service non modifiable : ignoré
            $labels[$incoming['id']] = self::incomingLabel($incoming);
            $states[$incoming['id']] = empty($incoming['enabled']) ? 0 : 1;
            if ($states[$incoming['id']] == 1) $active[] = $labels[$incoming['id']];
        }
        natcasesort($labels);
        natcasesort($active);
        ksort($states);
        $list = '|' . __('-- Choisir --', __FILE__);
        foreach ($labels as $id => $label) {
            $list .= ';' . $id . '|' . $label;
        }
        return array('list' => $list, 'labels' => $labels, 'active' => implode(', ', $active), 'states' => $states);
    }
    /**
     * Gestion réseau : listes "Activer / Désactiver connexion entrante", info "Connexions entrantes actives"
     * et états des interrupteurs du widget (Free_Refresh::switchStates).
     */
    public static function refresh_management_incoming($_eqLogic, $Free_API = null)
    {
        if (!is_object($_eqLogic) || !is_object($_eqLogic->getCmd('action', 'incoming_on'))) return;
        $incomings = self::incoming_list($Free_API ?? new Free_API());
        if ($incomings === null) return;
        $changed = false;
        foreach (array('incoming_on', 'incoming_off') as $logicalId) {
            $cmd = $_eqLogic->getCmd('action', $logicalId);
            if (!is_object($cmd) || $cmd->getConfiguration('listValue', '') === $incomings['list']) continue;
            $cmd->setConfiguration('listValue', $incomings['list']);
            $cmd->save(true);
            $changed = true;
        }
        // États des services (interrupteurs du widget) : clé de cache Jeedom dédiée, comme les redirections
        if (self::setSwitchStates($_eqLogic, 'incoming', $incomings['states'])) {
            $changed = true;
        }
        Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . __('Connexions entrantes', __FILE__) . ' ::/fg: ' . count($incomings['labels']) . ' - ' . __('actives', __FILE__) . ' : ' . ($incomings['active'] !== '' ? $incomings['active'] : '-') . ($changed ? ' - ' . __('liste mise à jour', __FILE__) : ''));
        $_eqLogic->checkAndUpdateCmd('incoming_active', $incomings['active']);
        if ($changed) {
            $_eqLogic->emptyCacheWidget();
            $_eqLogic->refreshWidget();
        }
    }
    // Gestion réseau : info "État Firewall IPv6" lue sur la box (connection/ipv6/config), aussi appelée après une modification de la fenêtre "Configuration IPv6"
    // $_config : configuration déjà lue (évite une seconde requête), sinon lue ici ; retourne la configuration (null si indisponible)
    public static function refresh_management_ipv6($_eqLogic, $Free_API = null, $_config = null)
    {
        if (!is_object($_eqLogic)) {
            return null;
        }
        if (!is_array($_config)) {
            if ($Free_API === null) {
                $Free_API = new Free_API();
            }
            $_config = $Free_API->universal_get('universalAPI', null, null, 'connection/ipv6/config/', true, true, false);
        }
        if (!is_array($_config) || !array_key_exists('ipv6_firewall', $_config)) {
            Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . __('Configuration IPv6 indisponible', __FILE__) . ':/fg:');
            return null;
        }
        $firewallCmd = $_eqLogic->getCmd('info', 'ipv6_firewall');
        if (is_object($firewallCmd)) {
            $value = !empty($_config['ipv6_firewall']) ? 1 : 0;
            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $firewallCmd->getName() . ' ::/fg: ' . $value); // comme les autres valeurs (refresh_VALUE)
            $_eqLogic->checkAndUpdateCmd($firewallCmd, $value);
        }
        return $_config;
    }
    private static function refresh_management($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null,  $para_Value_calcul = null, $para_Config_eq = null, $list = null)
    {
        // Mise à jour de la liste "Sélection Type de périphérique" (types de la box, triés par ordre alphabétique)
        $types = Free_CreateEq::createEq_management_types(null, true);
        $hostTypeCmd = $EqLogics->getCmd('action', 'host_type');
        if ($types['types'] !== '' && is_object($hostTypeCmd)) {
            $hostTypeList = '|' . __('-- Choisir --', __FILE__) . ';' . $types['types']; // option vide en tête, comme à la création
            if ($hostTypeCmd->getConfiguration('listValue', '') !== $hostTypeList) {
                $hostTypeCmd->setConfiguration('listValue', $hostTypeList);
                $hostTypeCmd->save(true);
                Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('Mise à jour de la liste des types de périphériques', __FILE__)) . ':/fg:');
            } else {
                Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('Liste des types de périphériques inchangée', __FILE__)) . ':/fg:');
            }
        }
        // Mise à jour de la liste "Sélection du contrôle parental" (sans création d'équipement)
        Free_CreateEq::createEq_parental(Freebox_OS::getlogicalinfo(), true); // actualisation de la liste des profils : aucune commande créée
        // Redirections de ports : listes "Activer / Désactiver redirection de port" et info "Redirections de ports actives"
        Free_Refresh::refresh_management_redir($EqLogics, $Free_API);
        // Connexions entrantes : listes "Activer / Désactiver connexion entrante" et info "Connexions entrantes actives"
        Free_Refresh::refresh_management_incoming($EqLogics, $Free_API);
        $search = $Free_API->universal_get('universalAPI', null, null, 'dhcp/static_lease/', true, true, true);
        $DHCP_list = null;
        $staticLeases = array(); // Adresses MAC avec une IP fixe
        if (isset($search['result'])) {
            //Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ Nettoyage : :/fg:');
            foreach ($search['result'] as $searchs) {
                $leaseMac = Free_Refresh::macKey($searchs['mac'] ?? '');
                if ($leaseMac !== '') {
                    $staticLeases[$leaseMac] = array('ip' => (string) ($searchs['ip'] ?? ''), 'comment' => (string) ($searchs['comment'] ?? ''));
                }
                if ($DHCP_list == null) {
                    $DHCP_list = $searchs['hostname'] . '(' . $searchs['ip'] . ')';
                } else {
                    $DHCP_list .= '|' . $searchs['hostname'] . '(' . $searchs['ip'] . ')';
                }
            }
            // Étape 1: Convertir la chaîne en tableau en utilisant explode()
            $tableau = explode('|', $DHCP_list);
            // Étape 2: Trier le tableau
            //sort($tableau, SORT_FLAG_CASE);
            // Étape 2: Trier le tableau par ordre alphabétique, en prenant en compte les chiffres
            // Étape 2: Trier le tableau en utilisant une fonction de comparaison personnalisée
            usort($tableau, function ($a, $b) {
                // Comparer les chaînes de manière naturelle, y compris les caractères spéciaux
                return strcmp($a, $b);
            });
            // Étape 3: Convertir le tableau trié en une chaîne séparée par |
            $DHCP_list = implode('|', $tableau);
        } else {
            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ Liste des appareils avec adresse IP fixe vide:/fg:');
        }
        // Configuration des commandes réseau (lue par la fenêtre outil réseau) : "Baux_statique" true si l'appareil a une IP fixe,
        // "Baux_statique_ip" / "Baux_statique_comment" : adresse et commentaire du bail
        // null = réponse sans liste (aucun bail statique) ; false = erreur, rien n'est modifié
        if ($search === null || (is_array($search) && !empty($search['success']))) {
            foreach (Free_Refresh::networkCmdsByMac() as $networkMac => $cmdList) {
                $isStatic = isset($staticLeases[$networkMac]);
                $leaseIp = $isStatic ? $staticLeases[$networkMac]['ip'] : '';
                $leaseComment = $isStatic ? $staticLeases[$networkMac]['comment'] : '';
                foreach ($cmdList as $networkCmd) {
                    if (
                        $networkCmd->getConfiguration('Baux_statique', false) !== $isStatic
                        || (string) $networkCmd->getConfiguration('Baux_statique_ip', '') !== $leaseIp || (string) $networkCmd->getConfiguration('Baux_statique_comment', '') !== $leaseComment
                    ) {
                        $networkCmd->setConfiguration('Baux_statique', $isStatic);
                        $networkCmd->setConfiguration('Baux_statique_ip', $leaseIp);
                        $networkCmd->setConfiguration('Baux_statique_comment', $leaseComment);
                        $networkCmd->save(true);
                        Free_API::log('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Bail statique', __FILE__)) . ' : ' . $networkCmd->getName() . ' : ' . ($isStatic ? 'true (' . $leaseIp . ($leaseComment !== '' ? ' - ' . $leaseComment : '') . ')' : 'false'));
                    }
                }
            }
        }
        $result = array(
            "list_DHCP" => $DHCP_list
        );
        $list = 'list_DHCP';
        $para_resultC = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultC, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        $result = $Free_API->universal_get('universalAPI', null, null, 'dhcp/config/', true, true, false);
        $list = 'ip_range_end,ip_range_start,gateway,sticky_assign,always_broadcast,ignore_out_of_range_hint';
        $para_resultC = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultC, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        // Firewall IPv6 (connection/ipv6/config) : info "État Firewall IPv6" (widget : section Configuration IPv6, en-tête sur mobile), rien de modifié si la box ne répond pas
        Free_Refresh::refresh_management_ipv6($EqLogics, $Free_API);
        // Widget redessiné (cache vidé) : listes, IP fixes, profils des appareils et firewall IPv6 peuvent avoir changé (configurations enregistrées sans rafraîchir l'affichage)
        $EqLogics->emptyCacheWidget();
        $EqLogics->refreshWidget();
    }
    // Adresse MAC sans séparateur ni casse : 64:C0:45:0A:89:A2, 64-c0-45-0a-89-a2 et 64c0450a89a2 donnent la même clé
    public static function macKey($mac)
    {
        $mac = strtoupper(preg_replace('/[^0-9a-f]/i', '', (string) $mac));
        return (strlen($mac) == 12) ? $mac : '';
    }
    // Commandes des équipements Réseau et Réseau invité, par adresse MAC (configuration mac_address, sinon logicalId ether-xx:xx:...)
    public static function networkCmdsByMac()
    {
        $networkCmds = array();
        $logicalinfo = Freebox_OS::getlogicalinfo();
        foreach (array($logicalinfo['networkID'], $logicalinfo['networkwifiguestID']) as $networkLogicalId) {
            $networkEq = eqLogic::byLogicalId($networkLogicalId, 'Freebox_OS');
            if (!is_object($networkEq)) {
                continue;
            }
            foreach ($networkEq->getCmd('info') as $networkCmd) {
                $networkMac = Free_Refresh::macKey($networkCmd->getConfiguration('mac_address', ''));
                if ($networkMac === '' && stripos($networkCmd->getLogicalId(), 'ether-') === 0) {
                    $networkMac = Free_Refresh::macKey(substr($networkCmd->getLogicalId(), 6));
                }
                if ($networkMac !== '') {
                    $networkCmds[$networkMac][] = $networkCmd;
                }
            }
        }
        return $networkCmds;
    }
    // $_rules : pauses planifiées (network_control/{id}/rules) lues aussi ; renvoie alors array('control' => profil, 'rules' => pauses triées par heure de début), sinon null
    private static function refresh_parental($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null,  $para_Value_calcul = null, $para_Config_eq = null, $_rules = false)
    {
        $result = $Free_API->universal_get('universalAPI', null, null, 'network_control/' . $EqLogics->getConfiguration('action'), true, true, true);
        $return = null;
        if (isset($result['result']['profile_id'])) {
            $rules = $Free_API->universal_get('universalAPI', null, null, 'network_control/' . $EqLogics->getConfiguration('action') . '/rules', true, true, false);
            if ($rules !== false) {
                // Profil sans pause : réponse sans "result"
                $rules = is_array($rules) ? $rules : array();
                usort($rules, function ($a, $b) {
                    return ((int) ($a['start_time'] ?? 0)) - ((int) ($b['start_time'] ?? 0));
                });
                if ($_rules) {
                    $return = array('control' => $result['result'], 'rules' => $rules);
                }
                // Commande "Pauses planifiées" : une ligne par pause (nom : horaires, jours), "(désactivée)" si besoin
                $days = array(__('lun', __FILE__), __('mar', __FILE__), __('mer', __FILE__), __('jeu', __FILE__), __('ven', __FILE__), __('sam', __FILE__), __('dim', __FILE__));
                $hour = function ($_seconds) {
                    $minutes = intdiv(((int) $_seconds) % 86400, 60);
                    return intdiv($minutes, 60) . 'h' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
                };
                $lines = array();
                foreach ($rules as $rule) {
                    $weekdays = array_slice(array_pad((array) ($rule['weekdays'] ?? array()), 8, false), 0, 8);
                    $selected = array_keys(array_filter(array_slice($weekdays, 0, 7)));
                    if (count($selected) == 7) {
                        $text = __('tous les jours', __FILE__);
                    } elseif ($selected == array(0, 1, 2, 3, 4)) {
                        $text = __('du lundi au vendredi', __FILE__);
                    } elseif ($selected == array(5, 6)) {
                        $text = __('le week-end', __FILE__);
                    } else {
                        $text = implode(', ', array_map(function ($_day) use ($days) {
                            return $days[$_day];
                        }, $selected));
                    }
                    if (!empty($weekdays[7])) {
                        $text .= ($text !== '' ? ' + ' : '') . __('vacances scolaires', __FILE__);
                    }
                    $lines[] = ($rule['name'] ?? '') . ' : ' . $hour($rule['start_time'] ?? 0) . ' - ' . $hour($rule['end_time'] ?? 0) . ' (' . $text . ')' . (empty($rule['enabled']) ? ' - ' . __('désactivée', __FILE__) : '');
                }
                $EqLogics->checkAndUpdateCmd('rules', empty($lines) ? __('Aucune pause planifiée', __FILE__) : implode('<br>', $lines));
            }
        }
        if (isset($result['result']['profile_id'])) {
            // Image du profil (profile_icon fourni par network_control) : mise à jour si elle a changé sur la box (fichier déjà téléchargé réutilisé sans nouvel appel)
            if (!empty($result['result']['profile_icon'])) {
                // Log : nom de l'image (liste de la commande "Icône du profil"), sinon fichier de la box
                $iconLabel = basename($result['result']['profile_icon']);
                $iconCmd = $EqLogics->getCmd('action', 'profile_icon');
                if (is_object($iconCmd) && preg_match('/profile_(\d+)\./', $iconLabel, $match)) {
                    foreach (explode(';', (string) $iconCmd->getConfiguration('listValue', '')) as $entry) {
                        $part = explode('|', $entry, 2);
                        if ((int) $part[0] === (int) $match[1] && isset($part[1])) {
                            $iconLabel = $part[1] . ' (' . $iconLabel . ')';
                            break;
                        }
                    }
                }
                Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Image du profil', __FILE__)) . ' ::/fg: ' . $iconLabel);
                $profileIcon = Free_CreateEq::downloadBoxImage($result['result']['profile_icon'], 'parental_', true);
                if ($profileIcon !== '' && $EqLogics->getConfiguration('profile_icon', '') !== $profileIcon) {
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour de l\'image du profil', __FILE__)) . ' ::/fg: ' . $profileIcon);
                    $EqLogics->setConfiguration('profile_icon', $profileIcon);
                    $EqLogics->save(true);
                }
            }
            $list = 'current_mode';
            // Traduction à faire
            //$para_Value = array('current_mode__denied' => __('l\'accès est refusé', __FILE__), 'current_mode__allowed' =>  __('l\'accès est autorisé', __FILE__), 'current_mode__webonly' =>  __('l\'accès est autorisé - Période vacances scolaires', __FILE__));
            $para_result = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
            Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_result, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
            $para_Value = null;
            // Autorisation / blocage temporaire en cours : heure de fin (timestamp), sinon 0 (chrono du widget)
            $overrideUntil = (int) ($result['result']['override_until'] ?? 0);
            $EqLogics->checkAndUpdateCmd('override_until', (!empty($result['result']['override']) && $overrideUntil > time()) ? $overrideUntil : 0);
            //_________
            //Export des données Macs et Vacances
            $resultPA = $result['result'];
            $para_resultP = array('nb' => 0, 1 => null, 2 => null, 3 => null);
            $list = 'cdayranges,macs';
            // --> Vacances
            $cdayranges = null;
            if (isset($resultPA['cdayranges'])) {
                if ($resultPA['cdayranges'] != null) {
                    // Une ligne par période : zone connue -> "Vacances scolaires - Zone X", sinon valeur brute de la box
                    $zones = array(':fr_school_holidays_a' => 'A', ':fr_school_holidays_b' => 'B', ':fr_school_holidays_c' => 'C', ':fr_school_holidays_corse' => 'Corse');
                    $holidays = array();
                    foreach ($resultPA['cdayranges'] as $cdayrange) {
                        if ($cdayrange == null) {
                            continue;
                        }
                        $holidays[] = isset($zones[$cdayrange]) ? (__('Vacances scolaires - Zone', __FILE__)) . ' ' . $zones[$cdayrange] : $cdayrange;
                    }
                    $cdayranges = implode('<br>', $holidays);
                }
                if ($cdayranges == null) {
                    $cdayranges =  (__('Aucune période de vacances associée au profil', __FILE__));
                }
            }
            // --> MAC
            $macs = null;
            if (isset($resultPA['macs'])) {
                // Commandes et noms des appareils connus dans les équipements réseau (Réseau et Réseau invité), par adresse MAC
                $profileName = $resultPA['profile_name'] ?? $EqLogics->getName();
                $networkCmds = Free_Refresh::networkCmdsByMac();
                $networkNames = array();
                foreach ($networkCmds as $networkMac => $cmdList) {
                    $networkNames[$networkMac] = $cmdList[0]->getName();
                }
                Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareils connus dans les équipements réseau', __FILE__)) . ' ::/fg: ' . count($networkNames));
                $profileMacs = array();
                if ($resultPA['macs'] != null) {
                    foreach ($resultPA['macs'] as $MAC) {
                        if (is_array($MAC)) {
                            $MAC = $MAC['mac'] ?? ($MAC['id'] ?? '');
                        }
                        $MAC = trim((string) $MAC);
                        $MAC_key = Free_Refresh::macKey($MAC);
                        if ($MAC_key !== '' && isset($networkNames[$MAC_key])) {
                            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Appareil trouvé dans l\'équipement réseau', __FILE__)) . ' ::/fg: ' . $networkNames[$MAC_key] . ' (' . $MAC . ')');
                            $MAC = $networkNames[$MAC_key] . ' (' . $MAC . ')';
                            $profileMacs[$MAC_key] = true;
                        }
                        if ($macs == null) {
                            $macs = $MAC;
                        } else {
                            $macs .= '<br>' . $MAC;
                        }
                    }
                } else {
                    $macs =  (__('Aucun appareil associé au profil', __FILE__));
                }
                // Configuration des commandes réseau (un appareil peut être dans plusieurs profils) :
                // "control_parental_list" : id du profil => nom ; "control_parental" : noms séparés par des virgules (fenêtre d'information de l'appareil)
                // Seul ce profil est ajouté ou retiré, les autres profils de l'appareil sont conservés
                $profileId = (string) $EqLogics->getConfiguration('action');
                $parentalChanged = false;
                foreach ($networkCmds as $networkMac => $cmdList) {
                    foreach ($cmdList as $networkCmd) {
                        $oldList = $networkCmd->getConfiguration('control_parental_list', array());
                        $parentalList = is_array($oldList) ? $oldList : array();
                        if (isset($profileMacs[$networkMac])) {
                            $parentalList[$profileId] = $profileName;
                        } else {
                            unset($parentalList[$profileId]);
                        }
                        natcasesort($parentalList);
                        $text = implode(', ', $parentalList);
                        if ($parentalList !== $oldList || $text !== (string) $networkCmd->getConfiguration('control_parental', '')) {
                            $networkCmd->setConfiguration('control_parental_list', $parentalList);
                            $networkCmd->setConfiguration('control_parental', $text);
                            $networkCmd->save(true);
                            $parentalChanged = true;
                        }
                    }
                }
                // Widget Gestion réseau redessiné : il affiche le profil de chaque appareil
                if ($parentalChanged) {
                    $management = eqLogic::byLogicalId(Freebox_OS::getlogicalinfo()['managementID'], 'Freebox_OS');
                    if (is_object($management)) {
                        $management->refreshWidget();
                    }
                }
            }
            $Value_calcul = array('cdayranges' => $cdayranges, 'macs' => $macs);
            Free_Refresh::refresh_VALUE($EqLogics, $resultPA, $list, $para_resultP, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul, $Value_calcul);
        } else {
            Freebox_OS::DisableEqLogic($EqLogics, false);
        }
        return $return;
    }
    private static function refresh_airmedia($EqLogics, $Free_API)
    {
        Free_Refresh::airmedia_config($EqLogics, $Free_API);
        // Players repris du cache (24 h), lus sur la box seulement si le cache est vide : relus par la commande Rafraîchir (Free_Update)
        Free_Refresh::airmedia_receivers($EqLogics, $Free_API);
    }
    /**
     * Serveur AirMedia de la Freebox : état (activé ou non) lu sur la box (airmedia/config/), mis dans la commande "Serveur AirMedia".
     * Le mot de passe n'est jamais renvoyé par la box (écriture seule).
     */
    public static function airmedia_config($EqLogics, $Free_API)
    {
        $config = $Free_API->universal_get('universalAPI', null, null, 'airmedia/config/', true, true, false);
        if (is_array($config) && isset($config['enabled'])) {
            $EqLogics->checkAndUpdateCmd('server_enabled', $config['enabled'] ? 1 : 0);
        }
    }
    /**
     * AirMedia : players lus sur la box ($_read à true : commande Rafraîchir, création) ou repris du cache (relus s'il est vide).
     * Met à jour les listes des commandes "Choix du Player AirMedia" et "Choix du Media" (types pris en charge par le player choisi : photo, vidéo),
     * efface le type de média choisi s'il n'est pas pris en charge par le player, redessine le widget si une liste change ($_widget à true).
     * Cache des players gardé 24 h : repris par le cron (5 min), utilisé par le widget pour les types de média de chaque player.
     * Choix mémorisés dans le cache Freebox_OS::airmedia_choice::<id de l'équipement> (Free_Update::update_airmedia).
     * Renvoie les players (tableau vide si la box ne répond pas).
     */
    public static function airmedia_receivers($EqLogics, $Free_API, $_read = false, $_widget = true)
    {
        $receivers = $_read ? null : cache::byKey('Freebox_OS::airmedia_receivers')->getValue(null);
        if (!is_array($receivers)) {
            $receivers = $Free_API->universal_get('universalAPI', null, null, 'airmedia/receivers', true, true, null);
            if (!is_array($receivers)) {
                return array();
            }
            cache::set('Freebox_OS::airmedia_receivers', $receivers, 86400);
        }
        $cacheKey = 'Freebox_OS::airmedia_choice::' . $EqLogics->getId();
        $choices = cache::byKey($cacheKey)->getValue(array());
        if (!is_array($choices)) {
            $choices = array();
        }
        $names = array();
        $media = array();
        foreach ($receivers as $receiver) {
            // Tous les players dans la liste ; sans photo ni vidéo (ex. enceintes : audio seul, refusé par la box "unimplemented") : liste des médias vide
            $names[] = $receiver['name'] . '|' . $receiver['name'];
            if ($receiver['name'] === ($choices['receiver'] ?? '')) {
                // Types acceptés par l'API pour un envoi : photo et vidéo
                foreach (array('photo' => __('Photo', __FILE__), 'video' => __('Vidéo', __FILE__)) as $type => $label) {
                    if (!empty($receiver['capabilities'][$type])) {
                        $media[$type] = $type . '|' . $label;
                    }
                }
            }
        }
        Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('Liste des Airmedia', __FILE__)) . ' : ' . implode(';', $names) . ' -- ' . (__('Médias', __FILE__)) . ' : ' . implode(';', $media));
        $changed = false;
        foreach (array('receivers' => implode(';', $names), 'media_type' => implode(';', $media)) as $logicalId => $list) {
            $cmd = $EqLogics->getCmd('action', $logicalId);
            if (is_object($cmd) && (string) $cmd->getConfiguration('listValue') !== $list) {
                $cmd->setConfiguration('listValue', $list);
                $cmd->save();
                $changed = true;
            }
        }
        if (($choices['media_type'] ?? '') !== '' && !isset($media[$choices['media_type']])) {
            $choices['media_type'] = '';
            cache::set($cacheKey, $choices, 0);
            $changed = true;
        }
        if ($changed && $_widget) {
            $EqLogics->refreshWidget();
        }
        return $receivers;
    }
    private static function refresh_connexion($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null)
    {
        $list = 'bandwidth_down,bandwidth_up,bytes_down,bytes_up,ipv4,ipv6,media,rate_down,rate_up,state';
        $result = $Free_API->universal_get('universalAPI', null, null, 'connection/', true, true, null);
        $para_resultC = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultC, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        if ($result != false) {
            foreach ($EqLogics->getCmd('info') as $Command) {
                if (is_object($Command)) {
                    switch ($Command->getLogicalId()) {
                        case "rx_max_rate_xdsl": // toute la partie 4G
                            Free_Refresh::refresh_connexion_4G($EqLogics, $Free_API);
                            break;
                        case "ping": // toute la partie CONFIG
                            Free_Refresh::refresh_connexion_Config($EqLogics, $Free_API);
                            break;
                        case "sfp_present": // toute la partie Fibre
                            Free_Refresh::refresh_connexion_FTTH($EqLogics, $Free_API);
                            break;
                    }
                }
            }
        }
    }

    private static function refresh_connexion_4G($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null)
    {

        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg:' . (__('Connexion 4G - xDSL', __FILE__)));
        $result = $Free_API->universal_get('universalAPI', null, null, 'connection/aggregation', true, true, true);

        $list = 'rx_max_rate,rx_used_rate,tx_max_rate,tx_used_rate';
        $para_LogicalId = array('rx_max_rate' => 'rx_max_rate_lte', 'rx_used_rate' => 'rx_used_rate_lte', 'tx_max_rate' => 'tx_max_rate_lte', 'tx_used_rate' => 'tx_used_rate_lte');
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg:' . (__(' Connexion 4G - xDSL / lte', __FILE__)));
        $para_result4 = array('nb' => 3, 1 => 'result', 2 => 'tunnel', 3 => 'lte');
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_result4, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, null);

        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success: ' . (__('Mise à jour', __FILE__)) . ' ::/fg: Connexion 4G - xDSL / xDSL');
        $para_LogicalId = array('rx_max_rate' => 'rx_max_rate_xdsl', 'rx_used_rate' => 'rx_used_rate_xdsl', 'tx_max_rate' => 'tx_max_rate_xdsl', 'tx_used_rate' => 'tx_used_rate_xdsl');
        $para_result4 = array('nb' => 3, 1 => 'result', 2 => 'tunnel', 3 => 'xdsl');
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_result4, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, null);
        $para_LogicalId = null;

        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg:' . (__('Connexion 4G - xDSL / Configuration', __FILE__)));
        $list = 'enabled';
        $para_LogicalId = array('enabled' => 'state');
        $para_result4 = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_result4, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        $para_LogicalId = null;
    }
    private static function refresh_connexion_Config($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null)
    {
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Configuration PING', __FILE__)));
        $list = 'ping,wol';
        $result =  $Free_API->universal_get('universalAPI', null, null, 'connection/config/', true, true, null);
        $para_resultCO = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultCO, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
    }

    private static function refresh_connexion_FTTH($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null)
    {
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Connexion FTTH', __FILE__)));
        $list = 'link_type,sfp_present,sfp_has_signal,sfp_alim_ok,sfp_pwr_tx,sfp_pwr_rx';
        $result =  $Free_API->universal_get('universalAPI', null, null, 'connection/ftth/', true, true, null);
        $para_resultFT = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultFT, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
    }

    private static function refresh_disk($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null)
    {
        $result = $Free_API->universal_get('universalAPI', null, null, 'storage/disk', true, true, null);
        $log_Erreur = 'AUCUN DISQUE';
        if ($result != false) {
            foreach ($result as $disks) {
                $list = 'temp,spinning';
                $para_LogicalId = array('temp' => $disks['id'] . '_temp', 'spinning' => $disks['id'] . '_spinning');
                $para_resultD = array('nb' => 0, 1 => null, 2 => null, 3 => null);
                Free_Refresh::refresh_VALUE($EqLogics, $disks, $list, $para_resultD, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
                $para_LogicalId = null;
                foreach ($disks['partitions'] as $partition) {
                    if ($partition['total_bytes'] != null) {
                        $value = $partition['used_bytes'] / $partition['total_bytes'];
                    } else {
                        $value = 0;
                    }
                    foreach ($EqLogics->getCmd('info') as $Cmd) {
                        if ($Cmd->getLogicalId() != $partition['id']) continue;
                        $EqLogics->checkAndUpdateCmd($partition['id'], $value);
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd->getName() . ' ::/fg: ' . $value);
                    }
                }
            }
        } else {
            Free_API::log('Freebox_OS', 'debug', ':fg-warning: ───▶︎ ' . $log_Erreur .  ':/fg:');
        }
        $log_Erreur = null;

        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: RAID');
        $Type_box = config::byKey('TYPE_FREEBOX', 'Freebox_OS');
        $log_Erreur = (__('Aucun disque RAID', __FILE__));
        if ($Type_box != 'fbxgw1r' && $Type_box != 'fbxgw2r') {
            $result = $Free_API->universal_get('universalAPI', null, null, 'storage/raid', true, true, null);
            if ($result != false) {
                foreach ($result as $disks) {
                    $list = 'state,sync_action,role,degraded';
                    $para_LogicalId = array('state' => $disks['id'] . '_state', 'sync_action' => $disks['id'] . '_sync_action', 'role' => $disks['id'] . '_role', 'degraded' => $disks['id'] . '_degraded');
                    $para_resultR = array('nb' => 0, 1 => null, 2 => null, 3 => null);
                    Free_Refresh::refresh_VALUE($EqLogics, $disks, $list, $para_resultR, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
                    $para_LogicalId = null;
                    if (isset($disks['members'])) {
                        foreach ($disks['members'] as $members_raid) {
                            foreach ($EqLogics->getCmd('info') as $Cmd) {
                                if ($Cmd->getLogicalId() != $members_raid['id'] . '_role') continue;
                                $EqLogics->checkAndUpdateCmd($members_raid['id'] . '_role', $members_raid['role']);
                                Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd->getName() . ' ::/fg: ' . $members_raid['role']);
                            }
                        }
                    }
                }
            } else {
                Free_API::log('Freebox_OS', 'debug', ':fg-warning: ───▶︎ ' . $log_Erreur .  ':/fg:');
            }
            $log_Erreur = null;
        }
    }

    private static function refresh_download($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null, $_planning = false)
    {
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('de la configuration', __FILE__)));
        $list = 'mode';
        $result = $Free_API->universal_get('universalAPI', null, null, 'downloads/config', true, true, true);
        $config = $result['result'] ?? null; // configuration complète (planning du bridage compris), renvoyée si $_planning
        $para_resultDO = array('nb' => 2, 1 => 'result', 2 => 'throttling', 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultDO, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);

        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('de l\'état', __FILE__)));
        $list = 'conn_ready,throttling_is_scheduled,nb_tasks,nb_tasks_downloading,nb_tasks_done,nb_rss,nb_rss_items_unread,rx_rate,tx_rate,nb_tasks_active,nb_tasks_stopped,nb_tasks_queued,nb_tasks_repairing,nb_tasks_extracting,nb_tasks_error,nb_tasks_checking';
        $para_Value_calcul  = array('rx_rate' => '_bcdiv_', 'tx_rate' => '_bcdiv_');
        $result = $Free_API->universal_get('universalAPI', null, null, 'downloads/stats', true, true, true);
        $para_resultDO = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultDO, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        $para_Value_calcul = null;
        return $_planning ? $config : null;
    }
    private static function refresh_LCD($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null, $_planning = false)
    {
        $list = 'orientation,orientation_forced,brightness,hide_wifi_key,led_strip_animation,led_strip_brightness,led_strip_enabled,hide_status_led,screensaver';
        $result = $Free_API->universal_get('universalAPI', null, null, 'lcd/config/', true, true, null);
        $para_Value = array('orientation__0' =>  __('Horizontal', __FILE__), 'orientation__90' => __('90 degrés', __FILE__), 'orientation__180' => __('180 degrés', __FILE__), 'orientation__270' => __('270 degrés', __FILE__), 'led_strip_animation__organic' => __('Organique', __FILE__), 'led_strip_animation__static' => __('Statique', __FILE__), 'led_strip_animation__breathing' => __('Respiration', __FILE__), 'led_strip_animation__rain' => __('Pluie', __FILE__), 'led_strip_animation__trail' => __('Chenillard', __FILE__), 'led_strip_animation__wave' => __('Vague', __FILE__), 'screensaver__disabled' => __('Toujours allumé', __FILE__), 'screensaver__on' => __('Activé', __FILE__), 'screensaver__night' => __('Activé la nuit', __FILE__));
        $para_resultDO = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultDO, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, null);

        // Planning du bandeau LED (ledstrip/planning, ledstrip/status) : seulement si la commande existe (box avec has_led_strip)
        // Grille (mapping, resolution, planning_mode) gardée en cache uniquement : relue par Free_Update::update_LCD et la fenêtre planning
        if (!is_object($EqLogics->getCmd('info', 'ledstrip_use_planning'))) {
            return null;
        }
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Planning du bandeau LED', __FILE__)));
        $planning = $Free_API->universal_get('universalAPI', null, null, 'ledstrip/planning', true, true, false);
        if (is_array($planning) && isset($planning['mapping'])) {
            cache::set('Freebox_OS::ledstrip_planning::' . $EqLogics->getId(), $planning, 86400);
            $EqLogics->checkAndUpdateCmd('ledstrip_use_planning', empty($planning['use_planning']) ? 0 : 1);
        } else {
            $planning = null;
        }
        // Prochain changement : timestamp en millisecondes, vide si le planning est désactivé
        $status = $Free_API->universal_get('universalAPI', null, null, 'ledstrip/status', true, true, false);
        if (is_array($status)) {
            $next = (!empty($status['use_planning']) && !empty($status['next_change'])) ? date('d/m/Y H:i', (int) floor($status['next_change'] / 1000)) : '';
            $EqLogics->checkAndUpdateCmd('ledstrip_next_change', $next);
        }
        return $_planning ? $planning : null;
    }

    private static function refresh_phone($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null,  $para_Value_calcul = null, $para_Config_eq = null)
    {
        // Durée d'un appel / message : "1h 2min 3s"
        $fmtDuree = function ($_duree) {
            $duree = (int) $_duree;
            if ($duree <= 0) {
                return '0s';
            }
            $h = intdiv($duree, 3600);
            $m = intdiv($duree % 3600, 60);
            $s = $duree % 60;
            $fmt = '';
            if ($h > 0) $fmt .= $h . 'h ';
            if ($m > 0) $fmt .= $m . 'min ';
            if ($s > 0) $fmt .= $s . 's';
            return trim($fmt);
        };
        // Appels du jour (call/log) puis messages vocaux (call/voicemail) : nombres et listes (une ligne par appel / message, séparées par <br>), false en cas d'erreur
        foreach (array('call' => 'missed,listmissed,missed_new,listmissed_new,accepted,listaccepted,accepted_new,listaccepted_new,outgoing,listoutgoing', 'voicemail' => 'voicemail_nb,voicemail_list,voicemail_list_new') as $_type => $list) {
            $voicemail = ($_type == 'voicemail');
            $log_Erreur = $voicemail ? __('Aucun message vocal', __FILE__) : __('Aucun appel', __FILE__);
            $result = $Free_API->universal_get('universalAPI', null, null, $voicemail ? 'call/voicemail/' : 'call/log/', true, true, true);
            if ($voicemail && $result === 'internal_error') {
                // Messagerie : erreur interne momentanée de la box (la liste revient quelques secondes plus tard) : un second essai après 1 s
                sleep(1);
                $result = $Free_API->universal_get('universalAPI', null, null, 'call/voicemail/', true, true, true);
            }
            if ($voicemail) {
                $retourFbx = array('voicemail_nb' => 0, 'voicemail_list' => "", 'voicemail_list_new' => "");
            } else {
                $retourFbx = array('missed' => 0, 'listmissed' => "", 'missed_new' => 0, 'listmissed_new' => "", 'accepted' => 0, 'listaccepted' => "", 'accepted_new' => 0, 'listaccepted_new' => "", 'outgoing' => 0, 'listoutgoing' => "", 'listoutgoing_new' => "");
            }

            // Liste vide : réponse sans liste (null, ex. journal vidé) : nombres à 0 et listes vides
            if ($result === null || (is_array($result) && !empty($result['success']) && !isset($result['result']))) {
                Free_API::log('Freebox_OS', 'debug', ':fg-info: ───▶︎ ' . $log_Erreur . ':/fg:');
            } elseif ($voicemail && $result === 'internal_error') {
                // Messagerie : "internal_error" = erreur interne de la box (API), pas une messagerie vide : valeurs gardées, sans ligne d'erreur
                $retourFbx = false;
                $log_Erreur = __('Messagerie vocale momentanément indisponible, valeurs conservées', __FILE__);
            } elseif (!is_array($result) || empty($result['success']) || !is_array($result['result'])) {
                // Erreur (false, 'service_down', success à false...) : commandes non mises à jour, refresh_VALUE écrit seulement "Aucun appel" / "Aucun message vocal" dans le log
                $retourFbx = false;
            } else {
                $timestampToday = mktime(0, 0, 0, date('n'), date('j'), date('Y'));
                Free_API::log('Freebox_OS', 'debug', '──────────▶︎:fg-success: ' . (__('Date et heure du jour', __FILE__)) . ' ::/fg: ' . date('d/m/Y', $timestampToday) . ' ' . date('H:i', $timestampToday) . ' (' . $timestampToday . ')');
                // Ajout d'une ligne à une liste
                $add = function ($_key, $_ligne) use (&$retourFbx) {
                    $retourFbx[$_key] .= ($retourFbx[$_key] === '' ? '' : '<br>') . $_ligne;
                };

                foreach ($result['result'] as $item) {
                    $jour = $voicemail ? $item['date'] : $item['datetime'];
                    $date = date('d/m/Y', $jour);
                    $time = date('H:i', $jour);
                    if ($voicemail) {
                        // Messages vocaux : tous, et les non lus à part
                        $name = "+" . ($item['country_code'] ?? '') . ($item['phone_number'] ?? '');
                        $id = $item['id'] ?? '';
                        $ligne = $name . ' ' . (__('à', __FILE__)) . ' ' . $time . ' ' . (__('de', __FILE__)) . ' ' . $fmtDuree($item['duration'] ?? 0);
                        $retourFbx['voicemail_nb']++;
                        if (($item['read'] ?? null) === false) {
                            $add('voicemail_list_new', $ligne);
                            Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Date et heure du message vocal non lu', __FILE__)) . ':/fg: :fg-warning:' . $name . ' (' . $id . ')::/fg: ' . $date . ' ' . $time . ' (' . $jour . ')');
                        }
                        $add('voicemail_list', $ligne);
                        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Date et heure du message vocal', __FILE__)) . ':/fg: :fg-warning:' . $name . ' (' . $id . ')::/fg: ' . $date . ' ' . $time . ' (' . $jour . ')');
                        continue;
                    }
                    // Appels : uniquement ceux du jour
                    if ($jour < $timestampToday) {
                        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Date et heure d\'appel avec l\'ID', __FILE__)) . ' ' . $item['id'] . '::/fg: ' . $date . ' ' . $time . ' (' . $jour . ')' . ' :fg-warning:' . (__('cet appel est exclu de la liste', __FILE__)) . ':/fg:');
                        continue;
                    }
                    Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Date et heure d\'appel avec l\'ID', __FILE__)) . ' ' . $item['id'] . '::/fg: ' . $date . ' ' . $time . ' (' . $jour . ')');
                    $name = (($item['name'] ?? null) == null) ? ($item['number'] ?? '') : $item['name'];
                    $isNew = (($item['new'] ?? false) == true);
                    $ligne = $name . ' ' . (__('à', __FILE__)) . ' ' . $time . ' ' . (__('de', __FILE__)) . ' ' . $fmtDuree($item['duration'] ?? 0);
                    $type = $item['type'] ?? '';
                    if ($type == 'missed' || $type == 'accepted') {
                        // Manqués / reçus : nouveaux appels d'un côté, les autres de l'autre
                        $key = $type . ($isNew ? '_new' : '');
                        $retourFbx[$key]++;
                        $add('list' . $key, $ligne);
                    } elseif ($type == 'outgoing') {
                        // Émis : tous, et les nouveaux à part
                        $retourFbx['outgoing']++;
                        $add('listoutgoing', $ligne);
                        if ($isNew) {
                            $add('listoutgoing_new', $ligne);
                        }
                    }
                }
            }
            $para_resultPH = array('nb' => 0, 1 => null, 2 => null, 3 => null);
            Free_Refresh::refresh_VALUE($EqLogics, $retourFbx, $list, $para_resultPH, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        }
        Free_Refresh::refresh_phone_contacts($EqLogics, $Free_API);
    }
    /**
     * Contacts de la Freebox (équipement Téléphone) : nombre et liste (une ligne par contact, séparées par <br>).
     * Retourne la liste des contacts lue sur la box (pour la fenêtre "Contacts"), 'insufficient_rights' ou false.
     * Droit "contacts" absent ou box sans réponse : commandes non modifiées.
     */
    public static function refresh_phone_contacts($EqLogic, $Free_API = null)
    {
        // Commandes Contacts absentes (droit non accordé lors de la recherche) ou droit retiré depuis : rien à lire
        if (!is_object($EqLogic) || !is_object($EqLogic->getCmd('info', 'contacts_nb')) || Free_API::hasRight('contacts') === false) {
            return false;
        }
        if ($Free_API === null) {
            $Free_API = new Free_API();
        }
        $contacts = $Free_API->contacts('GET');
        if ($contacts === 'insufficient_rights') {
            Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-warning:' . (__('Contacts', __FILE__)) . ' ::/fg: ' . (__('Droit "Accès aux contacts" non accordé à l\'application dans Freebox OS', __FILE__)));
            return $contacts;
        }
        if (!is_array($contacts)) {
            return false;
        }
        $lines = array();
        foreach (Free_Refresh::contactsSort($contacts) as $contact) {
            $numbers = array();
            foreach ($contact['numbers'] as $number) {
                $numbers[] = $number['number'] . ' (' . $number['label'] . ')';
            }
            // Balises retirées : liste affichée en texte par le widget du plugin, en HTML par les widgets du core
            $line = strip_tags($contact['name']);
            if (!empty($numbers)) {
                $line .= ' : ' . strip_tags(implode(', ', $numbers));
            }
            $lines[] = $line;
        }
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Contacts', __FILE__)) . ' ::/fg: ' . count($lines));
        $EqLogic->checkAndUpdateCmd('contacts_nb', count($lines));
        $EqLogic->checkAndUpdateCmd('contacts_list', implode('<br>', $lines));
        return $contacts;
    }
    /**
     * Contacts de la box simplifiés et triés par nom : id, name (nom affiché), company, numbers (number, type, label)
     */
    public static function contactsSort($_contacts)
    {
        $types = array('mobile' => __('Mobile', __FILE__), 'fixed' => __('Fixe', __FILE__), 'work' => __('Travail', __FILE__), 'fax' => __('Fax', __FILE__), 'other' => __('Autre', __FILE__));
        $list = array();
        foreach ($_contacts as $contact) {
            if (!isset($contact['id'])) continue;
            $name = trim((string) ($contact['display_name'] ?? ''));
            if ($name === '') {
                $name = trim(($contact['first_name'] ?? '') . ' ' . ($contact['last_name'] ?? ''));
            }
            if ($name === '') {
                $name = trim((string) ($contact['company'] ?? ''));
            }
            $numbers = array();
            foreach ((isset($contact['numbers']) && is_array($contact['numbers'])) ? $contact['numbers'] : array() as $number) {
                if (($number['number'] ?? '') === '') continue;
                $type = (string) ($number['type'] ?? 'other');
                $numbers[] = array('number' => (string) $number['number'], 'type' => $type, 'label' => $types[$type] ?? $type);
            }
            $list[] = array('id' => (int) $contact['id'], 'name' => ($name === '') ? '-' : $name, 'company' => (string) ($contact['company'] ?? ''), 'numbers' => $numbers);
        }
        usort($list, function ($_a, $_b) {
            return strnatcasecmp($_a['name'], $_b['name']);
        });
        return $list;
    }
    private static function refresh_network_global($EqLogics, $Free_API, $_network = 'LAN')
    {
        $value = null;
        $active_list = null;
        $active_listIP = null;
        $noactive_list = null;
        $_IsVisible = 'default';
        $_UpdateVisible = false;
        $IsVisible_option = true;
        $updateWidget = false;
        $mac_address = null;
        if ($_network == 'LAN') {
            $_networkinterface = 'pub';
        } else if ($_network == 'WIFIGUEST') {
            $_networkinterface = 'wifiguest';
        }
        $result_network_ping = $Free_API->universal_get('universalAPI', null, null, 'lan/browser/' . $_networkinterface, true, true, true);
        $result_network_DHCP = $Free_API->universal_get('universalAPI', null, null, 'dhcp/static_lease', true, true, true);
        $order_count_active = 100;
        $result_network = null;
        $order_count_noactive = 400;
        $activeById = array(); // état connecté par logicalId, pour le tri
        $visibilityChanged = false; // "Afficher uniquement les connectés" : widget à rafraîchir si une commande apparaît / disparaît
        // Case "Conserver les noms Jeedom" (UpdateName) : sinon les noms suivent ceux de la Freebox, comme au scan et via le WebSocket
        $updatename = ($EqLogics->getConfiguration('UpdateName') != 1);
        Free_API::log('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('Mise à jour des noms', __FILE__)) . ' ::/fg: ' . ($updatename ? __('actif', __FILE__) : __('non actif', __FILE__)));
        if ($EqLogics->getConfiguration('UpdateVisible') == true) {
            $_UpdateVisible = true;
            Free_API::log('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('État Option "Afficher uniquement les connectés"', __FILE__)) . ' = :/fg:' . $_UpdateVisible . ' :fg-info:───▶︎ ' . (__('Les équipements avec statut 0 ne seront pas affichés', __FILE__) . ':/fg:'));
        } else {
            $_UpdateVisible = false;
            Free_API::log('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('État Option "Afficher uniquement les connectés"', __FILE__)) . ' = :/fg:' . '0' . ' :fg-info:───▶︎ ' . (__('Les équipements avec statut 0 seront affichés', __FILE__) . ':/fg:'));
        }

        if (!isset($result_network_ping['result'])) {
            //  if (!$result_network_ping['success']) {
            Free_API::log('Freebox_OS', 'debug', '|:fg-warning: ───▶︎ ' . (__('RÉSULTAT Requête incorrecte ou pas d\'appareil trouvé', __FILE__)) . ':/fg:');
        } else {
            foreach ($EqLogics->getCmd('info') as $Command) {
                $result_network = $result_network_ping['result'];
                $_control_id = array_search($Command->getLogicalId(), array_column($result_network, 'id'), true);

                if ($_control_id  === false) {
                    if ($Command->getLogicalId() == 'host_info' || $Command->getLogicalId() == 'host_type_info' || $Command->getLogicalId() == 'method_info' || $Command->getLogicalId() == 'add_del_ip_info' || $Command->getLogicalId() == 'primary_name_info' || $Command->getLogicalId() == 'comment_info') {
                    } else {
                        Free_API::log('Freebox_OS', 'debug', '|:fg-warning: ───▶︎ ' . (__('Appareil non trouvé', __FILE__)) . ' : ' . $Command->getLogicalId() . ' => ' . (__('suppression', __FILE__))  . ':/fg:');
                        $Command->remove();
                    }
                }
                if (is_object($Command)) {
                    $Ipv6 = null;
                    $Ipv4 = null;
                    $wifiband = null;
                    foreach ($result_network as $result) {

                        $Cmd = $EqLogics->getCmd('info', $result['id']);
                        if ($Command->getLogicalId() != $result['id']) continue;
                        // Nom de l'appareil (nom de remplacement si primary_name est vide : jamais de nom de commande vide)
                        $result['primary_name'] = Free_CreateEq::createEq_network_CtrlName($result, 'Freebox_OS');

                        if (isset($result['access_point'])) {
                            $name_connectivity_type = $result['access_point']['connectivity_type'];
                        } else {
                            $name_connectivity_type = 'Wifi Ethernet ?';
                        }
                        if (isset($result['l3connectivities'])) {
                            foreach ($result['l3connectivities'] as $Ip) {
                                if ($Ip['active']) {
                                    if ($Ip['af'] == 'ipv4') {
                                        $Cmd->setConfiguration('IPV4', $Ip['addr']);
                                        $Ipv4 = $Ip['addr'];
                                    } else {
                                        $Cmd->setConfiguration('IPV6', $Ip['addr']);
                                        $Ipv6 = $Ip['addr'];
                                    }
                                }
                            }
                        }
                        if (isset($result['l2ident'])) {
                            $ident = $result['l2ident'];
                            if ($ident['type'] == 'mac_address') {
                                $mac_address = $ident['id'];
                                if (isset($result_network_DHCP['result'])) {
                                    foreach ($result_network_DHCP['result'] as $IP) {
                                        if ($IP['mac'] == $mac_address) {
                                            $Ipv4 = $IP['ip'];
                                            if ($active_listIP == null) {
                                                $active_listIP = $IP['hostname'] . '(' . $IP['ip'] . ')';
                                            } else {
                                                $active_listIP .= '|' . $IP['hostname'] . '(' . $IP['ip'] . ')';
                                            }
                                        }
                                    }
                                }
                            }
                        }
                        if (isset($result['access_point']['wifi_information'])) {
                            $wifiband = $result['access_point']['wifi_information']['band'];
                        }

                        $activeById[$result['id']] = (isset($result['active']) && $result['active'] == true);
                        if (isset($result['active'])) {
                            if ($result['active'] == true) {
                                $order = $order_count_active++;
                                if ($active_list == null) {
                                    $active_list = $result['primary_name'] . '(' . $mac_address . ')';
                                } else {
                                    $active_list .= '|' . $result['primary_name'] . '(' . $mac_address . ')';
                                }
                                $value = true;
                                $IsVisible_option = true;
                            } else {
                                $order = $order_count_noactive++;
                                $value = 0;
                                $IsVisible_option = false;
                                // Liste des non actifs
                                if ($noactive_list == null) {
                                    $noactive_list = $result['primary_name'] . ' (' . $mac_address . ')';
                                } else {
                                    $noactive_list .= '|' . $result['primary_name'] . ' (' . $mac_address . ')';
                                }
                            }
                        } else {
                            $value = 0;
                            $IsVisible_option = '0';
                        }

                        $Parameter = array(
                            "updatename" =>  $updatename,
                            "host_type" => $result['host_type'],
                            "IPV4" => $Ipv4,
                            "IPV6" => $Ipv6,
                            "mac_address" => $mac_address,
                            "order" => null, // ordre fixé après la boucle (tri par catégorie)
                            "repeatevent" => true,
                            "repeat" => true,
                            "UpdateVisible" => $_UpdateVisible,
                            "wifiband" =>  $wifiband,
                            "IsVisible_option" => $IsVisible_option
                        );
                        $wasVisible = (int) $Cmd->getIsVisible();
                        $EqLogics->AddCommand(Free_CreateEq::cleanHostName($result['primary_name']), $result['id'], 'info', 'binary', 'Freebox_OS::Network', null, null, $_IsVisible, 'default', 'default', 0, null, 0, 'default', 'default', null, '0', $updateWidget, true, null, null, null, null, null, null, null, null, null, null, null, $Parameter, $name_connectivity_type);
                        $EqLogics->checkAndUpdateCmd($Cmd, $value);
                        // Visibilité appliquée et enregistrée par AddCommand (UpdateVisible / IsVisible_option) :
                        // plus d'enregistrement ici, il réécrivait en base une copie de la commande lue avant AddCommand
                        if ($_UpdateVisible == true) {
                            if ($wasVisible !== (int) $IsVisible_option) {
                                $visibilityChanged = true;
                            }
                        }
                        break;
                    }
                }
            }
            // Étape 1: Convertir la chaîne en tableau en utilisant explode()
            $tableau = explode('|', $active_list);
            // Étape 2: Trier le tableau
            sort($tableau);
            // Étape 3: Convertir le tableau trié en une chaîne séparée par |
            $active_list = implode('|', $tableau);
            Free_API::log('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('Appareil(s) connecté(s)', __FILE__)) . ' ::/fg: ' . $active_list);
            // Étape 1: Convertir la chaîne en tableau en utilisant explode()
            $tableau = explode('|', $active_listIP);
            // Étape 2: Trier le tableau
            sort($tableau);
            // Étape 3: Convertir le tableau trié en une chaîne séparée par |
            $active_listIP = implode('|', $tableau);
            Free_API::log('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('Appareil(s) connecté(s) avec IP Fixe', __FILE__)) . ' ::/fg: ' . $active_listIP);
            // Étape 1: Convertir la chaîne en tableau en utilisant explode()
            $tableau = explode('|', $noactive_list);
            // Étape 2: Trier le tableau
            sort($tableau);
            // Étape 3: Convertir le tableau trié en une chaîne séparée par |
            $noactive_list = implode('|', $tableau);
            Free_API::log('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('Appareil(s) non connecté(s)', __FILE__)) . ' ::/fg: ' . $noactive_list);
            Free_Refresh::sortNetworkCmds($EqLogics, $activeById, true, $visibilityChanged);
        }
    }
    // Correspondances type de périphérique => catégorie / nom (lan/browser/types), gardées 24 h en cache
    // categories : nom traduit et icône de chaque catégorie de la box (widget Appareils connectés, fenêtre Outils réseau ; classe CSS fbxNet-cat-<catégorie> sur les tuiles)
    public static function networkTypesInfo()
    {
        $info = cache::byKey('Freebox_OS::types_info')->getValue(null);
        if (!is_array($info) || empty($info['name'])) {
            $result = Free_CreateEq::createEq_management_types(null, true);
            $info = array('category' => $result['category_by_type'] ?? array(), 'name' => $result['name_by_type'] ?? array());
        }
        // Noms et icônes des catégories (la box ne donne que le code, les noms des types sont traduits par la Freebox)
        $Category = array(
            'personal_device' => array('name' => __('Ordinateurs et appareils mobiles', __FILE__), 'icon' => 'fas fa-laptop'),
            'network' => array('name' => __('Réseau', __FILE__), 'icon' => 'fas fa-network-wired'),
            'multimedia' => array('name' => __('Multimédia', __FILE__), 'icon' => 'fas fa-tv'),
            'home' => array('name' => __('Maison', __FILE__), 'icon' => 'fas fa-home'),
            'other' => array('name' => __('Autres', __FILE__), 'icon' => 'fas fa-ellipsis-h')
        );
        return array(
            'category' => is_array($info['category'] ?? null) ? $info['category'] : array(),
            'name' => is_array($info['name'] ?? null) ? $info['name'] : array(),
            'categories' => $Category
        );
    }
    // Tri des commandes des appareils de l'équipement réseau : par catégorie, puis connectés d'abord, puis par nom (ordre à partir de 100)
    // $_logList = false : pas de liste détaillée dans les logs (appel depuis le WebSocket à chaque événement)
    // $_forceRefresh = true : widget rafraîchi même sans changement d'ordre (ex : visibilité modifiée par "Afficher uniquement les connectés")
    public static function sortNetworkCmds($EqLogics, $activeById = array(), $_logList = true, $_forceRefresh = false)
    {
        $typesInfo = Free_Refresh::networkTypesInfo();
        $categoryByType = $typesInfo['category'];
        $nameByType = $typesInfo['name'];
        $hosts = array();
        foreach ($EqLogics->getCmd('info') as $Cmd) {
            $hostType = (string) $Cmd->getConfiguration('host_type', '');
            if ($hostType === '' && (string) $Cmd->getConfiguration('mac_address', '') === '') {
                continue; // pas une commande d'appareil
            }
            // Type sans catégorie connue (ex : freebox_delta) : reste "Sans catégorie"
            $category = (string) ($categoryByType[$hostType] ?? '');
            if ((string) $Cmd->getConfiguration('host_category', '') !== $category) {
                $Cmd->setConfiguration('host_category', $category);
                $Cmd->save(true);
            }
            $hosts[] = array('category' => $category, 'type' => $hostType, 'active' => (isset($activeById[$Cmd->getLogicalId()]) ? $activeById[$Cmd->getLogicalId()] : ((int) $Cmd->execCmd() === 1)), 'name' => $Cmd->getName(), 'cmd' => $Cmd);
        }
        $collator = class_exists('Collator') ? new Collator('fr_FR') : null;
        $compare = function ($a, $b) use ($collator) {
            return ($collator !== null) ? $collator->compare($a, $b) : strnatcasecmp($a, $b);
        };
        usort($hosts, function ($a, $b) use ($compare) {
            // Sans catégorie : en dernier
            if (($a['category'] === '') != ($b['category'] === '')) {
                return ($a['category'] === '') ? 1 : -1;
            }
            $result = $compare($a['category'], $b['category']);
            if ($result != 0) {
                return $result;
            }
            // Dans une même catégorie : connectés d'abord, puis déconnectés
            if ($a['active'] !== $b['active']) {
                return $a['active'] ? -1 : 1;
            }
            return $compare($a['name'], $b['name']);
        });
        $order = 100;
        $changed = 0;
        foreach ($hosts as $host) {
            if ((int) $host['cmd']->getOrder() !== $order) {
                $host['cmd']->setOrder($order);
                $host['cmd']->save(true);
                $changed++;
            }
            $order++;
        }
        if ($changed > 0 || $_forceRefresh) {
            // save(true) ne vide pas le cache du widget : on force le rafraîchissement de l'affichage
            $EqLogics->refreshWidget();
        }
        Free_API::log('Freebox_OS', 'debug', '| ───▶︎ :fg-success:' . (__('Tri des appareils par catégorie', __FILE__)) . ' ::/fg: ' . count($hosts) . ' - ' . (__('ordre modifié', __FILE__)) . ' : ' . $changed);
        if (!$_logList) {
            return;
        }
        // Liste des appareils regroupés par catégorie puis par type (ordre du tri conservé dans chaque type)
        $categories = $typesInfo['categories'];
        $byCategory = array();
        foreach ($hosts as $host) {
            $categoryLabel = ($host['category'] !== '') ? ($categories[$host['category']]['name'] ?? $host['category']) : __('Sans catégorie', __FILE__);
            $typeLabel = ($host['type'] !== '') ? ($nameByType[$host['type']] ?? $host['type']) : __('Sans type', __FILE__);
            $byCategory[$categoryLabel][$typeLabel][] = $host['name'];
        }
        // Catégories par ordre alphabétique, "Sans catégorie" en dernier
        $noCategory = __('Sans catégorie', __FILE__);
        uksort($byCategory, function ($a, $b) use ($compare, $noCategory) {
            if (($a === $noCategory) != ($b === $noCategory)) {
                return ($a === $noCategory) ? 1 : -1;
            }
            return $compare($a, $b);
        });
        foreach ($byCategory as $categoryLabel => $types) {
            uksort($types, $compare);
            Free_API::log('Freebox_OS', 'debug', '| ───▶︎ :fg-info:' . $categoryLabel . ' (' . array_sum(array_map('count', $types)) . ')::/fg:');
            foreach ($types as $typeLabel => $names) {
                Free_API::log('Freebox_OS', 'debug', '|        ' . $categoryLabel . ' / ' . $typeLabel . ' (' . count($names) . ') : ' . implode('|', $names));
            }
        }
    }

    private static function refresh_netshare($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null,  $para_Value_calcul = null, $para_Config_eq = null)
    {
        $list = 'file_share_enabled,print_share_enabled,smbv2_enabled,workgroup,logon_enabled,logon_user';
        $result = $Free_API->universal_get('universalAPI', null, null, 'netshare/samba', true, true, false);
        $para_resultNET = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultNET, $para_LogicalId, $para_Value, $para_Config, $log_Erreur,  $para_Value_calcul, $para_Config_eq = null);

        $para_LogicalId = array('enabled' => 'mac_share_enabled');
        $list = 'enabled,server_type,guest_allow,login_name';
        $result = $Free_API->universal_get('universalAPI', null, null, 'netshare/afp', true, true, false);
        $para_resultNET = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultNET, $para_LogicalId, $para_Value, $para_Config, $log_Erreur,  $para_Value_calcul, $para_Config_eq = null);

        $para_LogicalId = array('enabled' => 'FTP_enabled');
        $list = 'enabled';
        $result = $Free_API->universal_get('universalAPI', null, null, 'ftp/config', true, true, false);
        $para_resultNET = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultNET, $para_LogicalId, $para_Value, $para_Config, $log_Erreur,  $para_Value_calcul, $para_Config_eq = null);

        // Serveur TFTP : état
        $para_LogicalId = array('enabled' => 'tftp_enabled');
        $list = 'enabled';
        $result = $Free_API->universal_get('universalAPI', null, null, 'tftp/config', true, true, false);
        $para_resultNET = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultNET, $para_LogicalId, $para_Value, $para_Config, $log_Erreur,  $para_Value_calcul, $para_Config_eq = null);
    }
    /**
     * Nom affiché d'un serveur VPN de la box (id de vpn/), sinon l'id
     */
    public static function vpnServerName($_id)
    {
        $names = array(
            'ipsec' => 'IPsec',
            'openvpn_bridge' => __('OpenVPN (bridge)', __FILE__),
            'openvpn_routed' => __('OpenVPN (routé)', __FILE__),
            'pptp' => 'PPTP',
            'wireguard' => 'WireGuard',
        );
        return $names[$_id] ?? (string) $_id;
    }
    /**
     * Serveur VPN (lecture seule) : état et connexions de chaque serveur (vpn/), total et utilisateurs connectés (vpn/connection/)
     */
    public static function refresh_vpn_server($EqLogics, $Free_API)
    {
        $result = $Free_API->universal_get('universalAPI', null, null, 'vpn/', true, true, true);
        if (!is_array($result) || empty($result['success'])) {
            Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . __('Serveur VPN non disponible', __FILE__) . ':/fg:');
            return;
        }
        $total = 0;
        $started = array();
        foreach ((isset($result['result']) && is_array($result['result'])) ? $result['result'] : array() as $server) {
            if (empty($server['name'])) continue;
            $count = (int) ($server['auth_connection_count'] ?? 0);
            $total += $count;
            if (($server['state'] ?? '') == 'started') $started[] = self::vpnServerName($server['name']);
            $EqLogics->checkAndUpdateCmd($server['name'] . '_state', (string) ($server['state'] ?? ''));
            $EqLogics->checkAndUpdateCmd($server['name'] . '_connections', $count);
        }
        $EqLogics->checkAndUpdateCmd('connection_count', $total);
        // Utilisateurs connectés : connexions authentifiées, une ligne par connexion (sans connexion : pas de "result")
        $users = array();
        $connections = $Free_API->universal_get('universalAPI', null, null, 'vpn/connection/', true, true, true);
        // Sans connexion, la box répond sans "result" : universal_get renvoie null, la liste est alors vidée
        if ($connections === null || (is_array($connections) && !empty($connections['success']))) {
            foreach ((is_array($connections) && isset($connections['result']) && is_array($connections['result'])) ? $connections['result'] : array() as $connection) {
                if (empty($connection['authenticated'])) continue;
                // Valeurs de la box échappées : la commande est affichée en HTML (lignes séparées par <br>)
                $users[] = htmlspecialchars(($connection['user'] ?? '?') . ' - ' . self::vpnServerName($connection['vpn'] ?? '') . ' (' . ($connection['src_ip'] ?? '?') . ' → ' . ($connection['local_ip'] ?? '?') . ')', ENT_QUOTES);
            }
            $EqLogics->checkAndUpdateCmd('users', implode('<br>', $users));
        }
        Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . __('Serveur VPN', __FILE__) . ' ::/fg: ' . __('démarrés', __FILE__) . ' : ' . (empty($started) ? '-' : implode(', ', $started)) . ' - ' . __('connexions', __FILE__) . ' : ' . $total);
    }
    /**
     * Client VPN (lecture seule) : état de la connexion de la box à un VPN externe (vpn_client/status)
     */
    public static function refresh_vpn_client($EqLogics, $Free_API)
    {
        $result = $Free_API->universal_get('universalAPI', null, null, 'vpn_client/status', true, true, true);
        if (!is_array($result) || empty($result['success']) || !isset($result['result']) || !is_array($result['result'])) {
            Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . __('Client VPN non disponible', __FILE__) . ':/fg:');
            return;
        }
        $status = $result['result'];
        $EqLogics->checkAndUpdateCmd('enabled', empty($status['enabled']) ? 0 : 1);
        $EqLogics->checkAndUpdateCmd('state', (string) ($status['state'] ?? ''));
        $EqLogics->checkAndUpdateCmd('active_vpn_description', (string) ($status['active_vpn_description'] ?? ''));
        $EqLogics->checkAndUpdateCmd('type', (string) ($status['type'] ?? ''));
        $EqLogics->checkAndUpdateCmd('ip', (string) ($status['IPv4']['ip_mask']['ip'] ?? ''));
        // Débits en octets/s : convertis en ko/s
        $EqLogics->checkAndUpdateCmd('rate_down', round(((float) ($status['stats']['rate_down'] ?? 0)) / 1000, 1));
        $EqLogics->checkAndUpdateCmd('rate_up', round(((float) ($status['stats']['rate_up'] ?? 0)) / 1000, 1));
        $EqLogics->checkAndUpdateCmd('last_up', !empty($status['last_up']) ? date('d/m/Y H:i:s', (int) $status['last_up']) : '');
        $EqLogics->checkAndUpdateCmd('last_error', (string) ($status['last_error'] ?? ''));
        Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . __('Client VPN', __FILE__) . ' ::/fg: ' . (empty($status['enabled']) ? __('désactivé', __FILE__) : ($status['state'] ?? '-')) . (!empty($status['active_vpn_description']) ? ' - ' . $status['active_vpn_description'] : ''));
    }
    public static function Free_removeLogicId($eqLogic, $cmdDell)
    {
        //  suppression fonction
        $cmd = $eqLogic->getCmd('info', $cmdDell);
        if (is_object($cmd)) {
            $cmd->remove();
        }
    }
    private static function refresh_system($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null, $_planning = false)
    {
        Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . (__('Récupération des valeurs du Système', __FILE__)));
        // Config réseau
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: LAN');
        $para_Config = array('name' => 'TYPE_FREEBOX_NAME', 'mode' => 'TYPE_FREEBOX_MODE');
        $list = 'ip,mode,name';
        $result =  $Free_API->universal_get('network', null, null, 'lan/config/', true, true, true);
        $para_resultSY = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultSY, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul, $para_Config_eq = null);
        $para_Config = null;

        //Config Lang
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('langue', __FILE__)));
        $list = 'lang';
        $result = $Free_API->universal_get('universalAPI', null, null, 'lang', true, true, null);
        // refresh_VALUE cherche la traduction sous la clé "champ__valeur" (ex : lang__ita)
        $para_Value = array();
        if (is_array($result) && isset($result['lang'])) {
            $para_Value['lang__' . $result['lang']] = Free_CreateEq::langLabel($result['lang']);
        }
        $para_resultSY = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultSY, $para_LogicalId, $para_Value, $para_Config, $log_Erreur,  $para_Value_calcul, $para_Config_eq = null);
        $para_Value = null;

        //Mise à jour
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('État', __FILE__)));
        $para_Value = array('state__initializing_' => (__('Le processus de mise à jour est en cours d\'initialisation', __FILE__)), 'state__upgrading' => (__('Le micrologiciel est en cours de mise à jour', __FILE__)), 'state__up_to_date' => (__('Le micrologiciel est à jour', __FILE__)), 'state__error' => (__('Une erreur s\'est produite pendant la mise à jour', __FILE__)));
        $list = 'state';
        $result = $Free_API->universal_get('universalAPI', null, null, 'update', true, true, null);
        $para_resultSY = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultSY, $para_LogicalId, $para_Value, $para_Config, $log_Erreur,  $para_Value_calcul, $para_Config_eq = null);

        // Système
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' : ' . (__('Autres', __FILE__)) .  ':/fg:');
        $list = 'name,pretty_name,wifi_type,has_standby,has_eco_wifi';
        $para_LogicalId = array('name' => 'model_name');
        $result = $Free_API->universal_get('universalAPI', null, null, 'system', true, true, null);
        $para_Config = array('has_eco_wifi' => 'FREEBOX_HAS_ECO_WFI');
        $para_resultSY = array('nb' => 1, 1 => 'model_info', 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultSY, $para_LogicalId, $para_Value, $para_Config, $log_Erreur,  $para_Value_calcul, $para_Config_eq = null);
        $para_LogicalId = null;

        $list = 'firmware_version,mac,uptime,board_name,info,serial,disk_status,usb3_enable';
        $para_Value_calcul  = array('uptime' => '_TIME_');
        $para_Config = array('board_name' => 'TYPE_FREEBOX', 'firmware_version' => 'TYPE_FIRMWARE');
        $para_Value = array('disk_status__not_detected_' => (__('Le disque n\'a pas été détecté', __FILE__)), 'disk_status__disabled' => (__('Le disque est désactivé', __FILE__)), 'disk_status__initializing' => (__('Le disque est en cours d\'initialisation', __FILE__)), 'disk_status__error' => (__('Le disque n\'a pas pu être monté', __FILE__)), 'disk_status__active' => (__('Le disque est prêt', __FILE__)));
        $para_resultSY = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultSY, $para_LogicalId, $para_Value, $para_Config, $log_Erreur,  $para_Value_calcul, $para_Config_eq = null);
        $para_Config = null;
        $para_Value_calcul = null;

        // Mise à jour Sensors / Fan / Expansions
        Free_Refresh::refresh_system_sensor($EqLogics, $result);

        // Mode de veille (standby/config, Système > Mode de veille de Freebox OS) : activation, type de mise en veille, grille vrai / faux (true = veille)
        // Seulement si la commande existe (box avec has_standby) ; configuration complète renvoyée si $_planning
        $planning = null;
        if (is_object($EqLogics->getCmd('info', 'use_planning'))) {
            Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Mode de veille', __FILE__)));
            $list = 'use_planning,planning_mode';
            $para_Value = array('planning_mode__suspend' => __('Veille totale', __FILE__), 'planning_mode__standby' => __('Veille totale', __FILE__), 'planning_mode__wifi_off' => __('Veille Wifi', __FILE__));
            $result = $Free_API->universal_get('universalAPI', null, null, 'standby/config', true, true, true);
            $planning = (is_array($result) && isset($result['result']['mapping'])) ? $result['result'] : null;
            $para_resultSY = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
            Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultSY, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
            $para_Value = null;
        }

        foreach ($EqLogics->getCmd('info') as $Cmd) {
            switch ($Cmd->getConfiguration('logicalId')) {
                case "4G":
                    Free_Refresh::refresh_system_4G($EqLogics, $Free_API, $para_LogicalId, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null);
                    break;
                default:
                    break;
            }
        }
        return $_planning ? $planning : null;
    }
    private  static function refresh_system_sensor($EqLogics, $result)
    {
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Capteurs', __FILE__)));
        foreach ($EqLogics->getCmd('info') as $Cmd) {
            foreach ($result['fans'] as $system) {
                if ($Cmd->getLogicalId('data') == $system['id']) {
                    if (isset($system['value'])) {
                        $EqLogics->checkAndUpdateCmd($system['id'], $system['value']);
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd->getName() . ' ::/fg: ' . $system['value'] . ' ' . $Cmd->getUnite());
                    }
                }
            }
        }
        foreach ($EqLogics->getCmd('info') as $Cmd) {
            foreach ($result['sensors'] as $system) {
                if ($Cmd->getLogicalId('data') == $system['id']) {
                    if (isset($system['value'])) {
                        $EqLogics->checkAndUpdateCmd($system['id'], $system['value']);
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd->getName() . ' ::/fg: ' . $system['value'] . ' ' . $Cmd->getUnite());
                    }
                }
            }
        }
        foreach ($EqLogics->getCmd('info') as $Cmd) {
            if (isset($result['expansions'])) {
                foreach ($result['expansions'] as $system) {
                    if ($Cmd->getLogicalId('data') == $system['slot']) {
                        if (isset($system['present'])) {
                            $EqLogics->checkAndUpdateCmd($system['slot'], $system['present']);
                            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd->getName() . ' ::/fg: ' . $system['present']);
                        }
                    }
                }
            } else {
                //Free_API::log('Freebox_OS', 'debug', ':fg-warning: ───▶︎ AUCUNE CARTE D\'EXTENSION' . ':/fg:');
            }
        }
    }
    private static function refresh_system_4G($EqLogics, $Free_API, $para_LogicalId, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null)
    {
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: 4G');

        $list = 'enabled,state';
        $para_LogicalId = array('enabled' => '4GStatut', 'state' => 'state_lte');
        $result = $Free_API->universal_get('universalAPI', null, null, 'connection/lte/aggregation', true, true, true);
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Connexion', __FILE__)) . ' 4G - xDSL / lte');
        $para_resultSY4 = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultSY4, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);

        $list = 'associated';
        $para_LogicalId = array('associated' => 'associated_lte');
        $para_resultSY4 = array('nb' => 2, 1 => 'result', 2 => 'radio', 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultSY4, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, 'radio', $para_Value_calcul);
        $para_LogicalId = null;
    }
    private static function refresh_titles_string($EqLogic, $data, $log_result, $Cmd, $logicalId_name = null, $_cmd_id = null, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null)
    {
        $_Alarm_mode_value = '0';
        $_Alarm_stat_value = '0';

        if ($data['name'] == 'state' && ($EqLogic->getConfiguration('type') == 'alarm_control' || $EqLogic->getConfiguration('type2') == 'alarm')) {

            $_Alarm_stat_value = '0';
            $_Alarm_enable_value = '1';
            $_Alarm_log = null;

            switch ($data['value']) {
                case 'alarm1_arming':
                    $_Alarm_mode_value = $EqLogic->getConfiguration('ModeAbsent');
                    $_Alarm_log = 'Mode 1 : Alarme principale (arming)';
                    break;
                case 'alarm1_armed':
                    $_Alarm_mode_value = $EqLogic->getConfiguration('ModeAbsent');
                    $_Alarm_log = 'Mode 1 : Alarme principale (armed)';
                    break;
                case 'alarm2_arming':
                    $_Alarm_mode_value = $EqLogic->getConfiguration('ModeNuit');
                    $_Alarm_log = 'Mode 2 : Alarme secondaire (arming)';
                    break;
                case 'alarm2_armed':
                    $_Alarm_mode_value = $EqLogic->getConfiguration('ModeNuit');
                    $_Alarm_log = 'Mode 2 : Alarme secondaire (armed)';
                    break;
                case 'alert':
                    $_Alarm_stat_value = '1';
                    $_Alarm_log = 'Alarme';
                    break;
                case 'alarm1_alert_timer':
                    $_Alarm_stat_value = '1';
                    $_Alarm_log = 'Alarme principale - timer';
                    break;
                case 'alarm2_alert_timer':
                    $_Alarm_stat_value = '1';
                    $_Alarm_log = 'Alarme secondaire - timer';
                    break;
                case 'idle':
                    $_Alarm_enable_value = '0';
                    $_Alarm_log = 'Alarme désactivée';
                    break;
                default:
                    $_Alarm_mode_value = '0';
                    $_Alarm_log = 'Aucun Mode';
                    break;
            }
            $result = array(
                "ALARM_state" => $_Alarm_stat_value,
                "ALARM_mode" => $_Alarm_mode_value,
                "ALARM_enable" => $_Alarm_enable_value,
            );
            if ($log_result == true) {
                Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour commande spécifique pour Homebridge', __FILE__)) . ' ::/fg: ' . $EqLogic->getConfiguration('type') . ' -- ' . $_Alarm_log);
            }
            $list = 'ALARM_state,ALARM_mode,ALARM_enable';
            //$para_LogicalId = array('ALARM_state' => 'ALARM_state', 'ALARM_mode' => 'ALARM_mode', 'ALARM_enable' => 'ALARM_enable');
            $para_resultC = array('nb' => 0, 1 => null, 2 => null, 3 => null);
            Free_Refresh::refresh_VALUE($EqLogic, $result, $list, $para_resultC, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul, $para_Config_eq);
        };

        $_value = null;
        if ($data['ui']['display'] == 'color' && $EqLogic->getConfiguration('action') == 'color_picker') {
            $_value = Free_Refresh::light_hs_to_hex($data['value']);
            if ($log_result == true) {
                Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Conversion couleur', __FILE__)) . ' ::/fg: ' . (__('valeur Box', __FILE__)) . ' = ' . $data['value'] . ' -- ' . (__('Couleur', __FILE__)) . ' = ' . $_value);
            }
        } else {
            if ($data['name'] == 'error' && ($EqLogic->getConfiguration('type') == 'alarm_control' || $EqLogic->getConfiguration('type2') == 'alarm')) {
                if ($data['value'] == null) {
                    $_value = 'Pas de message d\'erreur';
                    if ($log_result == true) {
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour commande spécifique Message erreur', __FILE__)) . ' ::/fg: '  . $EqLogic->getConfiguration('type') . ' -- ' . $data['value']);
                    }
                }
            } else {
                $_value = $data['value'];
            }
        }
        return $_value;
    }
    /**
     * Couleur d'une lampe Freebox (endpoint "hs") vers une couleur Jeedom #RRGGBB.
     * API : composantes H et S de la couleur HSV, H sur 16 bits et S sur 8 bits, soit (H << 8) | S.
     * La luminosité (V) est une commande séparée : la couleur est affichée à pleine luminosité.
     */
    public static function light_hs_to_hex($_value)
    {
        if (is_string($_value) && preg_match('/^#[0-9a-f]{6}$/i', $_value)) {
            return strtolower($_value);
        }
        if (!is_numeric($_value)) {
            return '#000000';
        }
        $_value = (int) $_value;
        $h = (($_value >> 8) & 0xFFFF) / 65536 * 360;
        $s = ($_value & 0xFF) / 255;
        $c = $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = 1 - $c;
        switch ((int) floor($h / 60) % 6) {
            case 0: $rgb = array($c, $x, 0); break;
            case 1: $rgb = array($x, $c, 0); break;
            case 2: $rgb = array(0, $c, $x); break;
            case 3: $rgb = array(0, $x, $c); break;
            case 4: $rgb = array($x, 0, $c); break;
            default: $rgb = array($c, 0, $x); break;
        }
        return sprintf('#%02x%02x%02x', round(($rgb[0] + $m) * 255), round(($rgb[1] + $m) * 255), round(($rgb[2] + $m) * 255));
    }

    /**
     * Couleur Jeedom #RRGGBB vers la valeur de l'endpoint "hs" d'une lampe Freebox : (H << 8) | S.
     */
    public static function light_hex_to_hs($_color)
    {
        $_color = ltrim(trim((string) $_color), '#');
        if (!preg_match('/^[0-9a-f]{6}$/i', $_color)) {
            return null;
        }
        $r = hexdec(substr($_color, 0, 2)) / 255;
        $g = hexdec(substr($_color, 2, 2)) / 255;
        $b = hexdec(substr($_color, 4, 2)) / 255;
        $max = max($r, $g, $b);
        $delta = $max - min($r, $g, $b);
        $h = 0;
        if ($delta > 0) {
            if ($max == $r) {
                $h = 60 * fmod(($g - $b) / $delta, 6);
            } elseif ($max == $g) {
                $h = 60 * ((($b - $r) / $delta) + 2);
            } else {
                $h = 60 * ((($r - $g) / $delta) + 4);
            }
        }
        if ($h < 0) {
            $h += 360;
        }
        $s = ($max > 0) ? $delta / $max : 0;
        $h16 = ((int) round($h / 360 * 65536)) & 0xFFFF;
        return ($h16 << 8) | (int) round($s * 255);
    }

    private static function refresh_titles_bool($EqLogic, $data, $log_result, $Cmd, $logicalId_name = null, $_cmd_id = null)
    {
        $_value = $data['value'];
        if ($log_result == true) {
            Log::add('Freebox_OS', 'debug', '───▶︎ ' . $logicalId_name . ' (' . $_cmd_id . ') = ' . $_value);
        }
        return $_value;
    }
    private static function refresh_titles_int($EqLogic, $data, $log_result, $Cmd, $logicalId_name = null, $_cmd_id = null)
    {
        if ($Cmd->getDisplay('invertBinary') == 1) {
            if ($data['value'] === $Cmd->getConfiguration('maxValue')) {
                $_value = $Cmd->getConfiguration('minValue');
            } else if ($data['value'] === $Cmd->getConfiguration('minValue')) {
                $_value = $Cmd->getConfiguration('maxValue');
            } else {
                $_value = ($Cmd->getConfiguration('maxValue') - $Cmd->getConfiguration('minValue')) - $data['value'];
            }
        } else {
            if ($data['value'] == null || $data['value'] == '') {
                $_value = '0';
            } else {
                $_value = $data['value'];
            }
        }
        if (($log_result == true & $data['name'] != 'pushed')) {
            Log::add('Freebox_OS', 'debug', '───▶︎ :fg-info:' . $logicalId_name . ' (' . $_cmd_id . ') =:/fg: ' . $_value . ' -- :fg-info:' . (__('valeur Box', __FILE__)) . ' =:/fg: ' . $data['value'] . ' -- :fg-info:' . (__('État Option Inverser', __FILE__)) . ' =:/fg: ' . $Cmd->getDisplay('invertBinary'));
        }
        return $_value;
    }
    private static function refresh_titles_global($EqLogics, $Free_API)
    {
        $boucle_num = 1; // 1 = Tiles - 2 = Node 
        $log_result = true;
        if (config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == 1) {
            $log_result = false; // actualisation toutes les 15 s (FreeboxGET) : pas de log détaillé
        }
        while ($boucle_num <= 2) {
            if ($boucle_num == 2) {
                $result = $Free_API->universal_get('universalAPI', null, null, 'home/nodes', false, false, null);
            } else if ($boucle_num == 1) {
                $result = $Free_API->universal_get('universalAPI', null, null, 'home/tileset/all', false, false, null);
            }

            foreach ($result as $node) {
                if ($boucle_num == 2) {
                    $_eq_type = $node['category'];
                    $_eq_data = $node['show_endpoints'];
                    $_eq_node = $node['id'];
                    $boucle_name = 'NODES';
                } else if ($boucle_num == 1) {
                    $_eq_type = $node['type'];
                    $_eq_data = $node['data'];
                    $_eq_node = $node['node_id'];
                    $boucle_name = 'TILESET';
                }
                if ($boucle_num == 1 && $_eq_type == 'camera') {
                } else {
                    $EqLogic = eqLogic::byLogicalId($_eq_node, 'Freebox_OS');
                    if (is_object($EqLogic)) {
                        if ($EqLogic->getIsEnable()) {
                            Free_API::log('Freebox_OS', 'debug', ':fg-info: ' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . $EqLogic->getName() . ' - :fg-info:' . (__('Boucle', __FILE__)) . ' ::/fg: ' . $boucle_name);
                            foreach ($_eq_data as $data) {
                                if ($boucle_num == 1) {
                                    $_cmd_id = $data['ep_id'];
                                    $cmd = $EqLogic->getCmd('info', $_cmd_id);
                                    if (is_object($cmd)) {
                                        Free_Refresh::refresh_titles_CMD($cmd, $EqLogic, $data, $_cmd_id, $log_result);
                                    }
                                } else {
                                    $_cmd_id = $data['id'];
                                    $cmd = $EqLogic->getCmd('info', $_cmd_id);
                                    if (is_object($cmd)) {
                                        if ($cmd->getConfiguration('TypeNode') == 'nodes') {
                                            if ($EqLogic->getConfiguration('type2') == 'pir' || $EqLogic->getConfiguration('type2') == 'kfb' || $EqLogic->getConfiguration('type2') == 'dws' || $EqLogic->getConfiguration('type2') == 'alarm' || $EqLogic->getConfiguration('type') == 'camera'  || $EqLogic->getConfiguration('type2') == 'basic_shutter' || $EqLogic->getConfiguration('type2') == 'opener' || $EqLogics['category'] == 'shutter'  || $EqLogic->getConfiguration('type') == 'light') {
                                                Free_Refresh::refresh_titles_CMD($cmd, $EqLogic, $data, $_cmd_id, $log_result);
                                            }
                                        } else {
                                            //Free_API::log('Freebox_OS', 'debug', '───▶︎ Aucune mise à jour avec la boucle : ' . $boucle_name);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $boucle_num++;
        }
    }
    private static function refresh_titles_remote($EqLogic, $data, $log_result, $Cmd)
    {
        $nb_pushed = count($data['history']);
        $nb_pushed_k = $nb_pushed - 1;
        $_value = $data['history'][$nb_pushed_k]['value'];
        $timestamp = $data['history'][$nb_pushed_k]['timestamp'];
        if ($log_result == true) {
            Free_API::log('Freebox_OS', 'debug', '───▶︎ :fg-info:' . '[' . $Cmd->getName() . ']' . ' :' . (__('Nb de valeurs enregistrées -1', __FILE__)) . ' =:/fg: ' . $nb_pushed_k . ' -- :fg-info:' . (__('Valeur historique récente', __FILE__)) . ' =:/fg: ' . $_value . ' [' . date("d/m/Y H:i:s", $timestamp) . ' - ' . $timestamp  . ']');
        }
        if ($Cmd->getConfiguration('history_remote') == $timestamp) {
            if ($log_result == true) {
                Free_API::log('Freebox_OS', 'debug', '───▶︎ :fg-info:' . (__('Pas de changement de la valeur de la télécommande', __FILE__)) . ':/fg:');
            }
        } else {
            $Cmd->setConfiguration('history_remote', $timestamp);
            $Cmd->save();
            if ($log_result == true) {
                Free_API::log('Freebox_OS', 'debug', '───▶︎ :fg-info:' . (__('Changement de la valeur nécessaire pour la télécommande', __FILE__)) . ':/fg:');
            }
            $EqLogic->checkAndUpdateCmd($Cmd, $_value);
        }
    }
    private static function refresh_titles_CMD($Cmd, $EqLogic, $data, $_cmd_id, $log_result)
    {
        if ($data['name'] == 'battery' || $data['name'] == 'battery_warning') {
            $_value = $data['value'];
            $EqLogic->batteryStatus($_value);
        }
        $logicalId_name = $Cmd->getName();
        $_cmd_id = $Cmd->getLogicalId();

        if ($data['name'] == 'pushed' & $EqLogic->getConfiguration('type') == 'alarm_remote') {
            Free_Refresh::refresh_titles_remote($EqLogic, $data, $log_result, $Cmd);
        } else {
            switch ($Cmd->getSubType()) {
                case 'numeric':
                    $_value = Free_Refresh::refresh_titles_int($EqLogic, $data, $log_result, $Cmd, $logicalId_name, $_cmd_id);
                    break;
                case 'string':
                    $_value = Free_Refresh::refresh_titles_string($EqLogic, $data, $log_result, $Cmd, $logicalId_name, $_cmd_id);
                    break;
                case 'binary':
                    $_value = Free_Refresh::refresh_titles_bool($EqLogic, $data, $log_result, $Cmd, $logicalId_name, $_cmd_id);
                    break;
            }
            if ($Cmd->getConfiguration('TypeNode') == 'nodes') { // 
                $_cmd_ep_id = $data['id'];
            } else {
                $_cmd_ep_id = $data['ep_id'];
            }
            $EqLogic->checkAndUpdateCmd($_cmd_ep_id, $_value);
            if ($Cmd->getName() == 'État Code PIN') {
                $_value = 'XXXXXXXXX';
            }
            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd->getName() . ' ::/fg: ' . str_replace(["\r", "\n"], "", $_value) . ' ' . $Cmd->getUnite());
        }
    }
    private static function refresh_titles($EqLogics, $Free_API)
    {
        $results = $Free_API->universal_get('tiles', $EqLogics->getLogicalId(), null, null, true, true, FALSE);
        $log_result = true;
        if (config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == 1) {
            $log_result = false; // actualisation toutes les 15 s (FreeboxGET) : pas de log détaillé
        }
        if ($results != false) {
            foreach ($results as $result) {
                foreach ($result['data'] as $data) {
                    $cmd = $EqLogics->getCmd('info', $data['ep_id']);
                    if (is_object($cmd)) {
                        Free_Refresh::refresh_titles_CMD($cmd, $EqLogics, $data, $data['ep_id'], $log_result);
                    } else {
                        $cmdaction = $EqLogics->getCmd('action', $data['ep_id']);
                    }
                }
            }
        }
        if ($EqLogics->getConfiguration('type2') === 'pir' || $EqLogics->getConfiguration('type2') === 'alarm' || $EqLogics->getConfiguration('type2') === 'dws' || $EqLogics->getConfiguration('type') === 'camera' || $EqLogics->getConfiguration('type2') === 'alarm' || $EqLogics->getConfiguration('type2') === 'kfb' || $EqLogics->getConfiguration('type2') === 'shutter' || $EqLogics->getConfiguration('type2') === 'basic_shutter') {
            if (isset($data['ep_id'])) {
                Free_Refresh::refresh_titles_nodes($EqLogics, $Free_API, $data['ep_id'], $log_result, $cmd);
            }
        }
    }
    private static function refresh_titles_nodes($EqLogics, $Free_API, $ep_id, $log_result, $Cmd)
    {
        $result = $Free_API->universal_get('universalAPI', null, null, 'home/nodes/' . $EqLogics->getLogicalId(), true, true, FALSE);
        if ($result != false || $result != NULL) {
            foreach ($result['show_endpoints'] as $Cmd) {
                foreach ($EqLogics->getCmd('info') as $Command) {
                    if ($Command->getLogicalId() === $Cmd['id'] && $Command->getConfiguration('TypeNode') === 'nodes') {
                        if ($Command->getConfiguration('info') === 'mouv_sensor') {
                            $_value = false;
                            if ($Cmd['value'] == false) {
                                $_value = true;
                            }
                        } else {
                            $_value = $Cmd['value'];
                            if ($Cmd['name'] === 'battery') {
                                $EqLogics->batteryStatus($_value);
                            }
                        }
                        $EqLogics->checkAndUpdateCmd($Cmd['id'], $_value);
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd['label'] . ' ::/fg: ' . str_replace(["\r", "\n"], "", $_value) . ' ');
                        break;
                    }
                }
            }
        }
    }
    // $_action à true (après une action) : liste des players et adresse IP non relues, seulement si la version de l'API du player est connue
    private static function refresh_player($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null, $_action = false)
    {
        $_action = $_action && $EqLogics->getConfiguration('player_API_VERSION', '_') != '_';
        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Le statut du Player est-il disponible', __FILE__)) . ' ? :/fg:: [  ' . $EqLogics->getConfiguration('player') . '  ]');
        $IP_update = null;
        $results_players = $_action ? array() : $Free_API->universal_get('universalAPI', null, null, 'player/', true, true, true);
        $results_players = $results_players['result'] ?? array();
        foreach ($results_players as $results_player) {
            if ($EqLogics->getConfiguration('player_MAC_ADDRESS') === $results_player['mac']) {
                Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('Player trouvé', __FILE__)) . ':/fg:');
                $list = 'mac,stb_type,device_model,api_version,api_available,reachable,last_time_reachable,uid';
                $para_resultTV = array('nb' => 0, 1 => null, 2 => null, 3 => null);
                $para_Value_calcul  = array('last_time_reachable' => '_TRANSLATE_DATE_');
                $Value_calcul = null;
                $para_Config_eq = array('api_version' => 'player_API_VERSION');
                Free_Refresh::refresh_VALUE($EqLogics, $results_player, $list, $para_resultTV, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul, $Value_calcul, $para_Config_eq);
                $results_player_ID = $results_player['mac'];
                $IP_update = true;
            }
        }
        if ($EqLogics->getConfiguration('player_API_VERSION') != '_') {
            $player_API_VERSION = $EqLogics->getConfiguration('player_API_VERSION');
            Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('La version API du player est disponible', __FILE__)) . ':/fg: : ' . $player_API_VERSION);
        } else {
            if (!isset($results_player['api_version'])) {
                Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . (__('La version API du player n\'est pas disponible', __FILE__)) . ':/fg: ' . Free_API::okNok(false));
            } else {
                $player_API_VERSION = $results_player['api_version'];
                Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . (__('La version API du player n\'est pas disponible, utilisation API par défaut', __FILE__)) . ':/fg: : ' . $player_API_VERSION);
            }
        }
        if ($EqLogics->getConfiguration('player') == 'OK' && $EqLogics->getConfiguration('player_MAC') === 'ID') {
            $results_playerID = $Free_API->universal_get('universalAPI', null, null, 'player/' . $EqLogics->getConfiguration('action') . '/api/' . $player_API_VERSION . '/status', true, true, false);
            if (isset($results_playerID['power_state'])) {
                Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('Le statut du Player est disponible', __FILE__)) . ':/fg:');
                //Status
                $list = 'power_state';
                $para_resultTV = array('nb' => 0, 1 => null, 2 => null, 3 => null);
                $result = $results_playerID;
                Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultTV, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
                //Application
                $list = 'package';
                $para_Value = array('package__fr.freebox.tv' => 'app:fr.freebox.tv', 'package__fr.freebox.replay' => 'vodservice://replay', 'package__com.netflix' => 'https://www.netflix.com', 'package__com.primevideo' => 'https://www.primevideo.com', 'package__com.youtube.tv' => 'https://www.youtube.com', 'package__fr.freebox.pvr' => 'pvr://', 'package__fr.freebox.radio' => 'app:fr.freebox.radio');
                if (isset($results_playerID['foreground_app'])) {
                    $result = $results_playerID['foreground_app'];
                    // Application inconnue de la liste "Lancer Application" : ajoutée (valeur app:<package>) et mémorisée sur l'équipement
                    $para_Value = Free_Refresh::player_apps($EqLogics, $result['package'] ?? '', $para_Value);
                    Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultTV, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
                }
                if (isset($results_playerID['player']['state'])) {
                    $resultTV = $results_playerID['player']['state'];
                } else {
                    $resultTV = array('playback_state' => (__('Arrêté ou non disponible', __FILE__)));
                    Free_API::log('Freebox_OS', 'debug', ':fg-warning:' . (__('Il n\'est pas possible de récupérer l\'état du player, forçage de la valeur', __FILE__)) . ' ::/fg: ' . $resultTV['playback_state']);
                }
                $list = 'playback_state';
                $para_resultTV = array('nb' => 0, 1 => null, 2 => null, 3 => null);
                // Codes de la liste "Contrôle player" (play, pause, stop) : le choix en cours est retrouvé dans la liste ; libellés affichés par le widget
                $para_Value = array('playback_state__paused' => 'pause', 'playback_state__stopped' => 'stop', 'playback_state__playing' => 'play');
                Free_Refresh::refresh_VALUE($EqLogics, $resultTV, $list, $para_resultTV, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
                // Sous-titres : actifs si une piste est choisie (subtitleIndex de 0 ou plus, -1 = aucun), inactifs hors lecture
                $subtitle = ((int) ($results_playerID['foreground_app']['context']['player']['subtitleIndex'] ?? -1) >= 0) ? 1 : 0;
                Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . __('Sous-titres', __FILE__) . ' : ' . $subtitle);
                $EqLogics->checkAndUpdateCmd('subtitle', $subtitle);
                if (isset($results_playerID['foreground_app']['context']['channel'])) {
                    $list = 'channelNumber,channelName';
                    $para_resultTV = array('nb' => 0, 1 => null, 2 => null, 3 => null);
                    $resultTV = $results_playerID['foreground_app']['context']['channel'];
                    Free_Refresh::refresh_VALUE($EqLogics, $resultTV, $list, $para_resultTV, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
                } else {
                    // Pas sur la TV (ex. Netflix) : chaîne vidée, pour ne pas afficher l'ancienne
                    Free_API::log('Freebox_OS', 'debug', ':fg-warning:' . (__('Il n\'est pas possible de récupérer', __FILE__)) . ' ::/fg: ' . 'Le numéro de la chaîne et son nom');
                    $EqLogics->checkAndUpdateCmd('channelName', '');
                    $EqLogics->checkAndUpdateCmd('channelNumber', '');
                }
                $results_player_info = $Free_API->universal_get('universalAPI', null, null, 'player/' . $EqLogics->getConfiguration('action') . '/api/' . $player_API_VERSION . '/control/volume', true, true, false);
                $list = 'volume,mute';
                $para_resultTV = array('nb' => 0, 1 => null, 2 => null, 3 => null);
                $result = $results_player_info;
                Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultTV, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
            } else {
                Free_API::log('Freebox_OS', 'debug', ':fg-info:' . (__('Le statut du Player n\'est pas disponible car le Player n\'est pas joignable', __FILE__)) . ':/fg:');
            }
        } else {
            Free_API::log('Freebox_OS', 'debug', ':fg-info:' . (__('Il n\'est pas possible de récupérer le statut du Player', __FILE__)) . ':/fg:');
        }
        if ($_action) {
            // Après une action : adresse IP et télécommande non relues
        } elseif (config::byKey('TYPE_FREEBOX_MODE', 'Freebox_OS') == 'router') {
            Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('BOX EN MODE ROUTER : Création de la commande Adresse IPV4 du player', __FILE__)) . ':/fg:');
            if ($IP_update == true) {
                // Récupération IP
                Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('Récupération de l\'adresse IP', __FILE__)) . ':/fg:');
                $_networkinterface = 'pub' . '/ether-' . $results_player_ID;
                $result_network_ping = $Free_API->universal_get('universalAPI', null, null, 'lan/browser/' . $_networkinterface, true, true, false);
                // Télécommande (protocole HID) : adresse et port annoncés par le player (info mdns "Service: hid"), le port change
                $hid = is_array($result_network_ping) ? Free_Remote::address($result_network_ping) : null;
                if ($hid !== null && $hid !== $EqLogics->getConfiguration('player_HID', '')) {
                    $EqLogics->setConfiguration('player_HID', $hid);
                    $EqLogics->save(true);
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . __('Adresse de la télécommande du player', __FILE__) . ' ::/fg: ' . $hid);
                }
                if (isset($result_network_ping['l3connectivities'])) {
                    $result_network_ping = $result_network_ping['l3connectivities'];
                    foreach ($result_network_ping as $result_network_IP) {
                        if ($result_network_IP['af'] == 'ipv4') {
                            $list = 'addr';
                            $para_Value_calcul  = null;
                            $para_resultTV = array('nb' => 0, 1 => null, 2 => null, 3 => null);
                            $Value_calcul = null;
                            //Free_API::log('Freebox_OS', 'debug', ':fg-success:───▶︎ ' . (__('Récupération de l\'adresse IP', __FILE__)) . ' : ' . $result_network_IP['af'] . ':/fg:');
                            Free_Refresh::refresh_VALUE($EqLogics, $result_network_IP, $list, $para_resultTV, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul, $Value_calcul, $para_Config_eq);
                        }
                    }
                } else {
                    Free_API::log('Freebox_OS', 'debug', ':fg-info:' . (__('Il n\'est pas possible de récupérer l\'adresse IP du Player', __FILE__)) . ':/fg:');
                }
            }
        } else {
            Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . (__('BOX EN MODE BRIDGE : Pas de récupération de l\'adresse IP', __FILE__)) . ':/fg:');
        }
    }
    private static function refresh_freeplug($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null)
    {
        $list = 'net_role,rx_rate,tx_rate,model,net_id,eth_port_status,has_network,eth_speed,eth_full_duplex,local,inactive';
        $para_Value = array('net_role__cco' => (__('Coordinateur', __FILE__)), 'net_role__pco' => (__('Coordinateur proxy', __FILE__)), 'net_role__sta' => (__('Station', __FILE__)));
        $result = $Free_API->universal_get('universalAPI', $EqLogics->getLogicalId(), null, 'freeplug', true, true, true);
        $para_resultFPL = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
        if (isset($result['result']['id'])) {
            Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultFPL, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        }
        $para_Value = null;
    }
    private static function refresh_VM($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null)
    {
        $list = 'enable_screen,disk_type,mac,memory,name,status,vcpus,bind_usb_ports,cloudinit_hostname,cloudinit_userdata,os';
        $log_Erreur =  (__('VM : Impossible de récupérer l’état de cette VM : La VM n’existe pas', __FILE__));
        $result = $Free_API->universal_get('universalAPI', $EqLogics->getConfiguration('action'), null, 'vm', true, true, true);
        $para_resultVM = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        $bind_usb_ports = null;
        if ($result === 'no_such_vm') {
            Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . $log_Erreur .  ':/fg:');
            Freebox_OS::DisableEqLogic($EqLogics, false);
        } else if ($result === 'invalid_api_version') {
            Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . $log_Erreur .  ':/fg: ' . (__('La version de l’API n’est pas compatible ou la box n’a pas encore fini de redémarrer', __FILE__) . ' ───▶︎ ' . (__('VM : pas de mise à jour', __FILE__))));
        } else {
            if (isset($result['success'])) {
                if ($result['success'] == true) {
                    $result = $result['result'];
                    if (isset($result['id'])) {
                        if ($result['bind_usb_ports'] != null) {
                            if (isset($result['bind_usb_ports'])) {
                                foreach ($result['bind_usb_ports'] as $USB) {
                                    if ($bind_usb_ports == null) {
                                        $bind_usb_ports = $USB;
                                    } else {
                                        $bind_usb_ports .= '<br>' . $USB;
                                    }
                                }
                            }
                        } else {
                            $bind_usb_ports = (__('Aucun port USB de connecté', __FILE__));
                        }
                        $Value_calcul = array('bind_usb_ports' => $bind_usb_ports);
                        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultVM, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul, $Value_calcul);
                        // cloud-init activé, chemins du disque et du CD-ROM (envoyés en base64 par la box)
                        $EqLogics->checkAndUpdateCmd('enable_cloudinit', !empty($result['enable_cloudinit']) ? 1 : 0);
                        $EqLogics->checkAndUpdateCmd('disk_path', !empty($result['disk_path']) ? (string) base64_decode($result['disk_path']) : '');
                        $EqLogics->checkAndUpdateCmd('cd_path', !empty($result['cd_path']) ? (string) base64_decode($result['cd_path']) : '');
                        // Adresse IP : appareil du réseau local ou du Wifi invité avec la même adresse MAC que la VM (méthode conseillée par l'API)
                        $ip = '';
                        $networkCmds = Free_Refresh::networkCmdsByMac();
                        foreach ($networkCmds[Free_Refresh::macKey($result['mac'] ?? '')] ?? array() as $hostCmd) {
                            if ((string) $hostCmd->getConfiguration('IPV4', '') !== '') {
                                $ip = (string) $hostCmd->getConfiguration('IPV4');
                                break;
                            }
                        }
                        $EqLogics->checkAndUpdateCmd('ipv4', $ip);
                        // Ressources de la box pour les VM (vm/info/) : mémoire et vCPU utilisés / total, USB déjà pris par une VM
                        $vmInfo = $Free_API->universal_get('universalAPI', null, null, 'vm/info/', true, true, false);
                        if (is_array($vmInfo)) {
                            foreach (array('total_memory', 'used_memory', 'total_cpus', 'used_cpus') as $key) {
                                if (isset($vmInfo[$key])) {
                                    $EqLogics->checkAndUpdateCmd($key, $vmInfo[$key]);
                                }
                            }
                            if (isset($vmInfo['usb_used'])) {
                                $EqLogics->checkAndUpdateCmd('usb_used', $vmInfo['usb_used'] ? 1 : 0);
                            }
                        }
                    }
                } else {
                    Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . $log_Erreur .  ':/fg: ' .  (__('VM : Impossible de faire la mise à jour', __FILE__)));
                }
            } else {
                Free_API::log('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . 'VM' .  ':/fg: : ' .  (__('Problème lors de la requête : impossible de faire la mise à jour de l\'équipement', __FILE__)));
            }
        }

        $log_Erreur = null;
    }
    private static function refresh_wifi($EqLogics, $Free_API, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $para_Config_eq = null, $_planning = false)
    {
        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Liste Noire / Blanche', __FILE__)));
        // Filtrage MAC du Wifi : listes blanche / noire (nom de l'appareil et commentaire, séparés par <br>) et liste brute (entries)
        // Requête commune ; null = succès sans "result" (aucun filtre MAC défini)
        $result = $Free_API->universal_get('universalAPI', null, null, 'wifi/mac_filter/', true, true, true);
        if ($result === null) {
            $result = array('success' => true);
        }
        if (!is_array($result) || empty($result['success'])) {
            // Erreur ou retour inattendu (false, chaîne d'erreur, 'service_down'...)
            $result = false;
        } elseif (isset($result['result']) && is_array($result['result'])) {
            $lists = array('whitelist' => '', 'blacklist' => '');
            $entries = array(); // array('mac' => ..., 'type' => whitelist|blacklist, 'comment' => ...)
            foreach ($result['result'] as $mac) {
                $type = $mac['type'] ?? '';
                if (!isset($lists[$type])) {
                    continue;
                }
                $comment = (string) ($mac['comment'] ?? '');
                if (!empty($mac['mac'])) {
                    $entries[] = array('mac' => $mac['mac'], 'type' => $type, 'comment' => $comment);
                }
                $lists[$type] .= ($lists[$type] === '' ? '' : '<br>') . ($mac['hostname'] ?? '') . (($comment !== '') ? ' - ' . $comment : '');
            }
            $result = $lists + array('entries' => $entries);
        } else {
            $empty = __('Vide', __FILE__);
            $result = array('blacklist' => $empty, 'whitelist' => $empty, 'entries' => array());
        }
        $list = 'blacklist,whitelist';
        $para_resultWI = array('nb' => 0, 1 => null, 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultWI, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        // Configuration des commandes réseau (lue par la fenêtre outil réseau) :
        // "Liste_blanche" / "Liste_noire" : true si l'adresse MAC est dans la liste ; "Liste_blanche_comment" / "Liste_noire_comment" : commentaire de l'entrée
        // false = erreur, rien n'est modifié
        if (is_array($result) && isset($result['entries'])) {
            $macFilter = array();
            foreach ($result['entries'] as $entry) {
                $entryMac = Free_Refresh::macKey($entry['mac']);
                if ($entryMac !== '') {
                    $macFilter[$entryMac][$entry['type']] = (string) ($entry['comment'] ?? '');
                }
            }
            foreach (Free_Refresh::networkCmdsByMac() as $networkMac => $cmdList) {
                $isWhite = isset($macFilter[$networkMac]['whitelist']);
                $isBlack = isset($macFilter[$networkMac]['blacklist']);
                $whiteComment = $isWhite ? $macFilter[$networkMac]['whitelist'] : '';
                $blackComment = $isBlack ? $macFilter[$networkMac]['blacklist'] : '';
                foreach ($cmdList as $networkCmd) {
                    if (
                        $networkCmd->getConfiguration('Liste_blanche', false) !== $isWhite || $networkCmd->getConfiguration('Liste_noire', false) !== $isBlack
                        || (string) $networkCmd->getConfiguration('Liste_blanche_comment', '') !== $whiteComment || (string) $networkCmd->getConfiguration('Liste_noire_comment', '') !== $blackComment
                    ) {
                        $networkCmd->setConfiguration('Liste_blanche', $isWhite);
                        $networkCmd->setConfiguration('Liste_noire', $isBlack);
                        $networkCmd->setConfiguration('Liste_blanche_comment', $whiteComment);
                        $networkCmd->setConfiguration('Liste_noire_comment', $blackComment);
                        $networkCmd->save(true);
                        Free_API::log('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Liste Noire / Blanche', __FILE__)) . ' : ' . $networkCmd->getName() . ' : whitelist = ' . ($isWhite ? 'true' : 'false') . ($whiteComment !== '' ? ' (' . $whiteComment . ')' : '') . ' - blacklist = ' . ($isBlack ? 'true' : 'false') . ($blackComment !== '' ? ' (' . $blackComment . ')' : ''));
                    }
                }
            }
        }

        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Economie Energie', __FILE__)));
        $result = $Free_API->universal_get('universalAPI', null, null, 'system', true, true, null);
        $list = 'has_eco_wifi';
        $para_resultWI = array('nb' => 1, 1 => 'model_info', 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultWI, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);


        // Planification du Wifi : ancienne API wifi/planning (activation, grille "on" / "off"), seulement pour les box sans mode de veille (commande créée par la variante wifi_planning)
        // Box avec mode de veille (standby/config) : géré par l'équipement Système (refresh_system) ; planning complet renvoyé si $_planning
        $planning = null;
        if (is_object($EqLogics->getCmd('info', 'use_planning'))) {
            Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Planning', __FILE__)));
            $list = 'use_planning';
            $result = $Free_API->universal_get('universalAPI', null, null, 'wifi/planning', true, true, true);
            $planning = $result['result'] ?? null;
            $para_resultWI = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
            Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultWI, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        }

        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Configuration', __FILE__)));
        $list = 'mac_filter_state,enabled,power_saving';
        $para_LogicalId = array('enabled' => 'wifiStatut');
        $result = $Free_API->universal_get('universalAPI', null, null, 'wifi/config', true, true, true);
        $para_resultWI = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultWI, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        $para_LogicalId = null;

        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: WPS');
        $list = 'enabled';
        $para_LogicalId = array('enabled' => 'wifiWPS');
        $result = $Free_API->universal_get('universalAPI', null, null, 'wifi/wps/config', true, true, true);
        $para_resultWI = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
        Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultWI, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
        $para_LogicalId = null;

        $API_version = config::byKey('FREEBOX_API', 'Freebox_OS');
        if ($API_version != 'v15') {
            Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: Steering Wifi');
            $list = 'steering_level';
            $result = $Free_API->universal_get('universalAPI', null, null, 'wifi/steering/config', true, true, true);
            $para_resultWI = array('nb' => 1, 1 => 'result', 2 => null, 3 => null);
            Free_Refresh::refresh_VALUE($EqLogics, $result, $list, $para_resultWI, $para_LogicalId, $para_Value, $para_Config, $log_Erreur, $para_Value_calcul);
            $para_LogicalId = null;
        } else {
            Free_API::log('Freebox_OS', 'warning', ':fg-warning:' . __('La version minimum de l\'API doit être en', __FILE__) . ' = v16 :/fg:───▶︎ ' . (__('La version actuelle de la box est', __FILE__)) . ' ' . $API_version);
        }

        Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Mise à jour', __FILE__)) . ' ::/fg: ' . (__('Status des Cartes', __FILE__)));
        $result_ap = $Free_API->universal_get('universalAPI', null, null, 'wifi/ap', true, true, true);
        $nb_card = count($result_ap['result']);
        $Card_value = null;
        $Card_id = null;
        if ($result_ap != false) {
            for ($k = 0; $k < $nb_card; $k++) {
                $Card_value = $result_ap['result'][$k]['status']['state'];
                $Card_id = $result_ap['result'][$k]['id'];
                $list_connect = '';
                foreach ($EqLogics->getCmd('info') as $Cmd) {
                    if ($Cmd->getLogicalId('data') == $Card_id) {
                        if ($Cmd->getConfiguration('WIFI_CARD') == 'CARD') {
                            $EqLogics->checkAndUpdateCmd($Card_id, $Card_value);
                            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd->getName() . ' ::/fg: ' . $Card_value);
                        }
                    }
                }
                $result_network = $Free_API->universal_get('universalAPI', null, null, 'wifi/ap/' . $Card_id . '/stations/', true, true, true);
                if (isset($result_network['result'])) {
                    $result_network = $result_network['result'];
                    foreach ($result_network as $resultband) {
                        if ($list_connect == '') {
                            $list_connect = $resultband['hostname'];
                        } else {
                            $list_connect .= '<br> ' . $resultband['hostname'];
                        }
                    }
                }
                $Card_id_band = 'list_' . $Card_id;
                foreach ($EqLogics->getCmd('info') as $Cmd) {
                    if ($Cmd->getLogicalId() == $Card_id_band) {
                        $EqLogics->checkAndUpdateCmd($Card_id_band, $list_connect);
                        Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd->getName() . ' ::/fg: ' . $list_connect);
                    }
                }
            }
        }
        return $_planning ? $planning : null;
    }
    /**
     * Clé de tri d'un libellé de la liste des applications : sans {{ }}, sans accents, en minuscules
     */
    public static function player_apps_sortKey($_label)
    {
        $label = preg_replace('/\{\{|\}\}/', '', (string) $_label); // accolades de traduction retirées
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label);
        return strtolower(trim(($ascii !== false && $ascii !== '') ? $ascii : $label));
    }
    /**
     * Applications du player : une application en cours absente de la liste "Lancer Application" (commande app) y est ajoutée,
     * avec la valeur app:<package> et un nom connu (sinon le nom du package). Les applications trouvées sont mémorisées sur
     * l'équipement (configuration player_apps) et remises dans la liste à chaque rafraîchissement, car le scan réécrit la liste.
     * Retourne $_para_Value complété (package__<package> => valeur de la liste), pour que l'info "Nom Application" suive la liste.
     */
    public static function player_apps($_eqLogic, $_package, $_para_Value)
    {
        $appCmd = $_eqLogic->getCmd('action', 'app');
        if (!is_object($appCmd)) return $_para_Value;
        $known = array(
            'com.apple.tv' => 'Apple TV',
            'com.disneyplus' => 'Disney+',
            'com.amazon.avod' => 'Prime vidéo',
            'com.canal.android.canal' => 'myCANAL',
            'fr.freebox.deezer' => 'Deezer',
            'fr.freebox.domotique' => __('Domotique', __FILE__),
            'fr.freebox.downloader' => __('Téléchargements', __FILE__),
            'fr.freebox.mediaplayer' => __('Lecteur multimédia', __FILE__),
            'fr.freebox.mevo' => __('Messagerie vocale', __FILE__),
            'fr.freebox.nucleus' => 'Free Ciné',
            'fr.freebox.settings' => __('Mes applications', __FILE__),
            'fr.freebox.vodlauncher' => 'Actu Free',
        );
        // Applications réservées à une box compatible avec la domotique (Delta) : jamais ajoutées sinon, et retirées si elles avaient été ajoutées
        $excluded = (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') === 'OK') ? array() : array('fr.freebox.domotique');
        $apps = $_eqLogic->getConfiguration('player_apps', array());
        if (!is_array($apps)) $apps = array();
        // Application connue : son nom remplace celui mémorisé (nom du package ou ancien nom)
        $renamed = false;
        foreach ($excluded as $appPackage) {
            if (!isset($apps[$appPackage])) continue;
            unset($apps[$appPackage]);
            $renamed = true;
        }
        foreach ($apps as $appPackage => $appLabel) {
            if (isset($known[$appPackage]) && $appLabel !== $known[$appPackage]) {
                $apps[$appPackage] = $known[$appPackage];
                $renamed = true;
            }
        }
        if ($renamed) {
            $_eqLogic->setConfiguration('player_apps', $apps);
            $_eqLogic->save(true);
        }
        $package = trim((string) $_package);
        $mapped = ($package === '') || isset($_para_Value['package__' . $package]);
        if (!$mapped && !isset($apps[$package]) && !in_array($package, $excluded, true)) {
            $apps[$package] = $known[$package] ?? $package;
            $_eqLogic->setConfiguration('player_apps', $apps);
            $_eqLogic->save(true);
            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . __('Nouvelle application ajoutée à la liste', __FILE__) . ' ::/fg: ' . $apps[$package] . ' (' . $package . ')');
        }
        // Liste de la commande : applications mémorisées absentes ajoutées, puis liste triée par ordre alphabétique des libellés
        $old = (string) $appCmd->getConfiguration('listValue', '');
        $entries = array();
        foreach (explode(';', $old) as $entry) {
            $part = explode('|', $entry, 2);
            if (trim($part[0]) !== '') $entries[trim($part[0])] = $part[1] ?? $part[0];
        }
        foreach ($excluded as $appPackage) {
            unset($entries['app:' . $appPackage]);
        }
        $added = array();
        foreach ($apps as $appPackage => $appLabel) {
            $value = 'app:' . $appPackage;
            $_para_Value['package__' . $appPackage] = $value;
            $label = str_replace(array('|', ';'), ' ', $appLabel);
            if (!isset($entries[$value])) $added[] = $appLabel;
            $entries[$value] = $label; // nom de la liste suivant celui mémorisé (nom connu repris)
        }
        uksort($entries, function ($_a, $_b) use ($entries) {
            return strnatcmp(self::player_apps_sortKey($entries[$_a]), self::player_apps_sortKey($entries[$_b]));
        });
        $list = implode(';', array_map(function ($_value, $_label) {
            return $_value . '|' . $_label;
        }, array_keys($entries), $entries));
        if ($list !== $old) {
            $appCmd->setConfiguration('listValue', $list);
            $appCmd->save();
            if (!empty($added)) Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . __('Liste des applications mise à jour', __FILE__) . ' : ' . implode(', ', $added));
            // Liste "Application" du widget redessinée sur le dashboard : cache du widget vidé (équipement enregistré avec save(true)) puis affichage rafraîchi
            $_eqLogic->emptyCacheWidget();
            $_eqLogic->refreshWidget();
        }
        return $_para_Value;
    }
    private  static function refresh_VALUE($EqLogics, $result, $list, $para_result = null, $para_LogicalId = null, $para_Value = null, $para_Config = null, $log_Erreur = null, $para_Value_calcul = null, $Value_calcul = null, $para_Config_eq = null)
    {
        if ($para_result['nb'] != 0) {
            if ($para_result['nb'] === 1) {
                if (isset($result)) {
                    $result = $result[$para_result[1]];
                    //Free_API::log('Freebox_OS', 'debug', ':fg-info:Niveau 1 ───▶︎ :/fg:' . $para_result[1]);
                }
            } else if ($para_result['nb'] === 2) {
                $result = $result[$para_result[1]][$para_result[2]];
                //Free_API::log('Freebox_OS', 'debug', ':fg-info:Niveau 2 ───▶︎ :/fg:' . $para_result[1] . '/' . $para_result[2]);
            } else if ($para_result['nb'] === 3) {
                $result = $result[$para_result[1]][$para_result[2]][$para_result[3]];
                //Free_API::log('Freebox_OS', 'debug', ':fg-info:Niveau 3 ───▶︎ :/fg:' . $para_result[1] . '/' . $para_result[2] . '/' . $para_result[3]);
            }
        }
        if ($result != false) {
            $fields = explode(',', $list);
            foreach ($EqLogics->getCmd('info') as $Cmd) {
                foreach ($fields as $fieldname) {
                    $fielLogicalId = $fieldname;
                    if ($para_LogicalId != null) { // Récupération du LogicalId si différent entre Jeedom et Freebox
                        if (isset($para_LogicalId[$fieldname])) {
                            $fielLogicalId = $para_LogicalId[$fieldname];
                            //Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ Remplacement Logicalid' . ' ::/fg: ' . $fielLogicalId);
                        }
                    }
                    if ($Cmd->getLogicalId('data') == $fielLogicalId) {
                        if (isset($result[$fieldname])) {
                            $value = $result[$fieldname];
                            if ($para_Value != null) { // Récupération de la valeur si différent entre Jeedom et Freebox
                                $fieldnameValue = $fieldname . '__' . $value;
                                if (isset($para_Value[$fieldnameValue])) {
                                    $value = $para_Value[$fieldname . '__' . $value];
                                    //Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ Remplacement Valeur' . ' ::/fg: ' . $value);
                                }
                            }
                            if ($para_Value_calcul != null) {
                                if (isset($para_Value_calcul[$fieldname])) {
                                    if ($para_Value_calcul[$fieldname] === '_TIME_') {
                                        $_uptime = $value;
                                        $_uptime = str_replace(' heure ', 'h ', $_uptime);
                                        $_uptime = str_replace(' heures ', 'h ', $_uptime);
                                        $_uptime = str_replace(' minute ', 'min ', $_uptime);
                                        $_uptime = str_replace(' minutes ', 'min ', $_uptime);
                                        $_uptime = str_replace(' secondes', 's', $_uptime);
                                        $_uptime = str_replace(' seconde', 's', $_uptime);
                                        $value = $_uptime;
                                        //Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ Calcul Temps' . ' ::/fg: ' . $value);
                                    }
                                    if ($para_Value_calcul[$fieldname] === '_TRANSLATE_DATE_') {
                                        $_jour = date('d.m.y', $value);
                                        $_time = date('H:i', $value);
                                        $value = $_jour . ' ' . $_time;
                                        //Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ Calcul Translate Date' . ' ::/fg: ' . $_jour);
                                    }
                                    if ($para_Value_calcul[$fieldname] === '_bcdiv_') {
                                        if (function_exists('bcdiv')) {
                                            $value = bcdiv($value, 1048576, 2);
                                        }
                                        //Log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ Calcul bcdiv' . ' ::/fg: ' . $value);
                                    }
                                }
                            }
                            if ($Value_calcul != null) {
                                if (isset($Value_calcul[$fieldname])) {
                                    $value = $Value_calcul[$fieldname];
                                }
                            }
                            if (is_bool($value)) { // true / false de la box : 1 / 0 (un false PHP s'affiche vide)
                                $value = $value ? 1 : 0;
                            }
                            $EqLogics->checkAndUpdateCmd($fielLogicalId, $value);
                            // cloud-init de la VM (clés SSH, utilisateurs) : contenu jamais écrit dans le log
                            Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . $Cmd->getName() . ' ::/fg: ' . (($Cmd->getLogicalId() == 'cloudinit_userdata' && $value != '') ? '***' : str_replace(["\r", "\n"], "", $value)) . ' ' . $Cmd->getUnite());

                            if ($para_Config != null) { // Mise à jour des paramètres Config
                                if (isset($para_Config[$fieldname])) {
                                    config::save($para_Config[$fieldname], $value, 'Freebox_OS');
                                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour de la configuration du Plugin', __FILE__)) . ' ::/fg: ' . $para_Config[$fieldname]);
                                }
                            }
                            if ($para_Config_eq != null) { // Mise à jour des paramètres Config de l'équipement
                                if (isset($para_Config_eq[$fieldname])) {
                                    if ($fieldname == 'api_version') {
                                        $value = 'v'  . $value;
                                        $value = strstr($value, '.', true);
                                    }
                                    $EqLogics->setConfiguration($para_Config_eq[$fieldname], $value);
                                    $EqLogics->save(true);
                                    Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Mise à jour de la configuration de l\'équipement', __FILE__)) . ' ::/fg: ' . $para_Config_eq[$fieldname] . ' avec la valeur ' . $value);
                                }
                            }
                            break;
                        }
                    }
                }
            }
        } else {
            if ($log_Erreur != null) {
                Free_API::log('Freebox_OS', 'debug', ':fg-warning: ───▶︎ ' . $log_Erreur .  ':/fg:');
            }
        }
    }
}
