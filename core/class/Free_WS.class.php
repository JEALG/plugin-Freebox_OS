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
 * Client WebSocket de l'API Freebox (ws/event), en PHP natif (sans dépendance).
 *
 * Utilisé par le cron démon Freebox_WebSocket : Free_WS::run() ouvre la connexion,
 * s'abonne aux événements puis les traite jusqu'à une coupure.
 * Le cron relance ensuite run() (reconnexion).
 */
class Free_WS
{
    /** Événements réseau suivis uniquement si la box est en mode routeur */
    const EVENTS = array('lan_host_l3addr_reachable', 'lan_host_l3addr_unreachable');
    /** Événements suivis uniquement si la box est compatible avec les VM */
    const EVENTS_VM = array('vm_state_changed', 'vm_disk_task_done');
    /** Taille maximale d'un message (doc Freebox : 1 Mo) */
    const MAX_SIZE = 1048576;
    /** Intervalle d'envoi d'un ping (secondes) */
    const PING_INTERVAL = 30;
    /** Délai sans aucune donnée reçue avant de considérer la connexion perdue (secondes) */
    const DEAD_TIMEOUT = 90;
    /** Clé de cache de l'état de la connexion (lu par Freebox_OS::getWebSocketStatus) */
    const STATUS_KEY = 'Freebox_OS::ws_status';
    /** Intervalle minimal d'écriture de l'état en cache (secondes) */
    const STATUS_INTERVAL = 30;

    private $socket = null;
    private $buffer = '';
    private $fragments = '';
    private $lastReceived = 0;

    /* ------------------------------------------------------------------ */
    /*  Boucle principale (appelée par le cron démon)                       */
    /* ------------------------------------------------------------------ */

    public static function run()
    {
        Freebox_OS::cronDaemon('Freebox_WebSocket', 'exitIfStopRequested'); // arrêt en cours : pas de nouvelle connexion
        $ws = new Free_WS();
        try {
            $events = self::getEvents();
            if (empty($events)) {
                // Aucun événement compatible avec la box : inutile d'ouvrir la connexion
                log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Aucun événement compatible avec la box', __FILE__));
                return;
            }
            $ws->connect(self::getSessionToken());
            $ws->send(json_encode(array('action' => 'register', 'events' => $events)));
            log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Connecté, abonnement aux événements', __FILE__) . ' : ' . implode(', ', $events));
            $connectedAt = time();
            self::saveStatus(true, $connectedAt, $events);
            // (Re)connexion : rafraîchissement complet des équipements réseau pour rattraper les événements manqués pendant la coupure
            if (in_array('LAN', Freebox_OS::getWebSocketTypes())) {
                self::resyncNetwork();
            }
            $lastStatus = time();

            $lastPing = time();
            while (true) {
                // Arrêt demandé par Freebox_OS::cronDaemon (stop) : sortie propre (sans kill du processus)
                if (Freebox_OS::cronDaemon('Freebox_WebSocket', 'stopRequested')) {
                    log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Arrêt demandé', __FILE__));
                    break;
                }
                $message = $ws->receive(5);
                if ($message !== null) {
                    // Messages reçus de la box : comme tout le WebSocket, log à part Freebox_OS::LOG_WS (même niveau de log que le plugin, listé dans les logs du plugin)
                    log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Reçu', __FILE__) . ' : ' . str_replace(array("\r", "\n"), ' ', $message));
                    // "one json per line" : un message peut contenir plusieurs lignes JSON
                    foreach (explode("\n", $message) as $line) {
                        $line = trim($line);
                        if ($line === '') {
                            continue;
                        }
                        $data = json_decode($line, true);
                        if (is_array($data)) {
                            self::handle($data);
                        } else {
                            log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Message non JSON ignoré', __FILE__) . ' : ' . $line);
                        }
                    }
                }
                if (time() - $ws->lastReceived > self::DEAD_TIMEOUT) {
                    throw new Exception(__('Aucune réponse de la Freebox', __FILE__));
                }
                if (time() - $lastPing >= self::PING_INTERVAL) {
                    $ws->sendFrame(0x9, 'ping');
                    $lastPing = time();
                }
                // État "connecté" rafraîchi régulièrement (preuve que la connexion est vivante)
                if (time() - $lastStatus >= self::STATUS_INTERVAL) {
                    self::saveStatus(true, $connectedAt, $events);
                    $lastStatus = time();
                }
            }
        } catch (Throwable $e) {
            log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Déconnecté', __FILE__) . ' : ' . $e->getMessage());
            self::saveStatus(false, null, array(), $e->getMessage());
        }
        $ws->close();
        // Sortie de la boucle sur demande d'arrêt : fin du processus (sinon le démon Jeedom rappellerait run())
        Freebox_OS::cronDaemon('Freebox_WebSocket', 'exitIfStopRequested');
    }

    /**
     * Rafraîchissement des équipements réseau actifs (appelé à chaque connexion du WebSocket).
     */
    private static function resyncNetwork()
    {
        $logicalinfo = Freebox_OS::getlogicalinfo();
        foreach (array($logicalinfo['networkID'], $logicalinfo['networkwifiguestID']) as $logicalId) {
            $eqLogic = eqLogic::byLogicalId($logicalId, 'Freebox_OS');
            if (!is_object($eqLogic) || !$eqLogic->getIsEnable()) {
                continue;
            }
            try {
                log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Resynchronisation après connexion', __FILE__) . ' : ' . $eqLogic->getName());
                Free_Refresh::RefreshInformation($eqLogic->getId());
            } catch (Throwable $e) {
                log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Resynchronisation impossible', __FILE__) . ' : ' . $e->getMessage());
            }
        }
    }

    /**
     * État de la connexion en cache : connecté ou non, depuis quand, dernier signe de vie, événements suivis.
     */
    public static function saveStatus($connected, $connectedAt = null, $events = array(), $reason = '')
    {
        cache::set(self::STATUS_KEY, array(
            'connected' => $connected,
            'since' => $connected ? $connectedAt : time(),
            'last' => time(),
            'events' => $events,
            'reason' => $reason
        ), 0);
    }

    /**
     * Événements auxquels s'abonner selon les capacités de la box.
     */
    private static function getEvents()
    {
        $events = array();
        // WEBSOCKET_TYPE : LAN (box en mode routeur) et/ou VM (box compatible VM)
        $types = Freebox_OS::getWebSocketTypes();
        if (in_array('LAN', $types)) {
            $events = array_merge($events, self::EVENTS);
        }
        if (in_array('VM', $types)) {
            $events = array_merge($events, self::EVENTS_VM);
        }
        return $events;
    }

    /**
     * Jeton de session de Free_API (renouvelé si nécessaire).
     */
    private static function getSessionToken()
    {
        $Free_API = new Free_API();
        $status = $Free_API->checkSessionToken();
        if ($status === 'invalid' && $Free_API->getFreeboxOpenSession() === false) {
            throw new Exception(__('Impossible d\'ouvrir une session Freebox', __FILE__));
        }
        if ($status === 'error') {
            throw new Exception(__('Impossible de vérifier la session Freebox', __FILE__));
        }
        $session_token = cache::byKey('Freebox_OS::SessionToken');
        $token = is_object($session_token) ? $session_token->getValue('') : '';
        if ($token == '') {
            throw new Exception(__('Le Token est introuvable', __FILE__));
        }
        return $token;
    }

    /* ------------------------------------------------------------------ */
    /*  Traitement des messages                                             */
    /* ------------------------------------------------------------------ */

    private static function handle($data)
    {
        $action = $data['action'] ?? '';
        if ($action === 'register') {
            if (($data['success'] ?? false) === true) {
                log::add(Freebox_OS::LOG_WS, 'debug', ' OK  [WebSocket] ' . __('Abonnement accepté', __FILE__));
            } else {
                // Session refusée : on force la vérification du token à la prochaine connexion
                cache::delete('Freebox_OS::SessionCheck');
                throw new Exception(__('Abonnement refusé', __FILE__) . ' : ' . ($data['error_code'] ?? '') . ' ' . ($data['msg'] ?? ''));
            }
            return;
        }
        if ($action !== 'notification') {
            return;
        }
        // La Freebox découpe le nom de l'événement en source (préfixe) + event (suffixe)
        $event = ($data['source'] ?? '') . '_' . ($data['event'] ?? '');
        $result = (isset($data['result']) && is_array($data['result'])) ? $data['result'] : array();
        switch ($event) {
            case 'lan_host_l3addr_reachable':
            case 'lan_host_l3addr_unreachable':
                self::updateLanHost($result, $event === 'lan_host_l3addr_reachable', $data);
                break;
            case 'vm_state_changed':
                self::updateVm($result, $data);
                break;
            case 'vm_disk_task_done':
                // Fin d'une tâche disque (création / redimensionnement) : le résultat ne contient pas l'id de la VM
                log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Tâche disque VM terminée', __FILE__) . ' : ' . ($result['type'] ?? '') . ' - JSON : ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                break;
            default:
                log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Événement non géré', __FILE__) . ' : ' . $event);
        }
    }

    /**
     * Présence d'un appareil (LanHost) dans les équipements "Appareils connectés" et "Wifi Invité".
     */
    // Meilleure adresse d'une famille (ipv4 / ipv6) : active, puis joignable, puis la plus récente
    private static function bestAddress($host, $af)
    {
        $address = null;
        $bestScore = -1;
        $bestActivity = -1;
        foreach (($host['l3connectivities'] ?? array()) as $l3) {
            if (($l3['af'] ?? '') !== $af || empty($l3['addr'])) {
                continue;
            }
            $score = !empty($l3['active']) ? 2 : (!empty($l3['reachable']) ? 1 : 0);
            $activity = (int) ($l3['last_activity'] ?? 0);
            if ($score > $bestScore || ($score === $bestScore && $activity > $bestActivity)) {
                $address = $l3['addr'];
                $bestScore = $score;
                $bestActivity = $activity;
            }
        }
        return $address;
    }

    // Nouveau nom de commande d'après le nom Freebox (mêmes règles que le scan), ou null si inchangé
    private static function networkCmdName($eqLogic, $cmd, $host, $mac)
    {
        // Nom de l'appareil (nom de remplacement si primary_name est vide)
        $name = Free_CreateEq::createEq_network_CtrlName($host, Freebox_OS::LOG_WS);
        if ($name === '') {
            return null;
        }
        $current = $cmd->getName();
        // Nom déjà correct (éventuellement avec le suffixe de connexion ajouté lors d'un doublon)
        if ($current === $name || strpos($current, $name . ' (') === 0 || $current === $name . '(Wifi)' || $current === $name . '(Ethernet)') {
            return null;
        }
        $isTaken = function ($candidate) use ($eqLogic, $cmd) {
            $other = cmd::byEqLogicIdCmdName($eqLogic->getId(), $candidate);
            return is_object($other) && $other->getId() != $cmd->getId();
        };
        $newName = $name;
        if ($isTaken($newName)) {
            // Doublon : ajout du type de connexion, sinon de l'adresse MAC, puis de l'identifiant
            $connectivity = $host['access_point']['connectivity_type'] ?? null;
            $suffix = ($connectivity != null) ? ucwords($connectivity) : (($mac != null) ? $mac : $host['id']);
            $newName = $name . ' (' . $suffix . ')';
            if ($isTaken($newName)) {
                $newName .= ' - (' . $host['id'] . ')';
            }
        }
        return ($newName !== $current) ? $newName : null;
    }

    private static function updateLanHost($host, $reachableEvent, $data = array())
    {
        if (empty($host['id'])) {
            log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Événement réseau sans identifiant d\'appareil, ignoré', __FILE__) . ' - JSON : ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            return;
        }
        // Entrée fantôme de la box (MAC 00:00:00:00:00:00, sans nom) : ignorée sans message
        if (($host['l2ident']['id'] ?? '') === '00:00:00:00:00:00' || $host['id'] === 'ether-00:00:00:00:00:00') {
            return;
        }
        // "active" reflète l'état global de l'appareil (une adresse peut disparaître sans qu'il soit déconnecté)
        $active = isset($host['active']) ? (bool) $host['active'] : $reachableEvent;
        // Adresses de l'appareil : priorité à l'adresse active, puis joignable, puis la plus récente
        $ipv4 = self::bestAddress($host, 'ipv4');
        $ipv6 = self::bestAddress($host, 'ipv6');
        // Autres infos de la fiche envoyée par la Freebox (mêmes champs que le rafraîchissement périodique)
        $mac = (($host['l2ident']['type'] ?? '') === 'mac_address') ? ($host['l2ident']['id'] ?? null) : null;
        $wifiband = $host['access_point']['wifi_information']['band'] ?? null;
        $category = null;
        if (!empty($host['host_type'])) {
            $typesInfo = Free_Refresh::networkTypesInfo();
            $category = (string) ($typesInfo['category'][$host['host_type']] ?? '');
        }
        $logicalinfo = Freebox_OS::getlogicalinfo();
        $found = false;
        foreach (array($logicalinfo['networkID'], $logicalinfo['networkwifiguestID']) as $eqLogicalId) {
            $eqLogic = eqLogic::byLogicalId($eqLogicalId, 'Freebox_OS');
            if (!is_object($eqLogic) || !$eqLogic->getIsEnable()) {
                log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] ' . __('Équipement absent ou désactivé', __FILE__) . ' : ' . $eqLogicalId);
                continue;
            }
            $cmd = $eqLogic->getCmd('info', $host['id']);
            if (!is_object($cmd)) {
                continue;
            }
            $found = true;
            $save = false;
            if ($ipv4 !== null && $cmd->getConfiguration('IPV4') != $ipv4) {
                $cmd->setConfiguration('IPV4', $ipv4);
                $save = true;
            }
            // Nom de la commande : suit le nom de la Freebox, sauf si "Mise à jour des noms" est désactivée sur l'équipement
            if ($eqLogic->getConfiguration('UpdateName') != 1) {
                $newName = self::networkCmdName($eqLogic, $cmd, $host, $mac);
                if ($newName !== null) {
                    log::add(Freebox_OS::LOG_WS, 'debug', ':fg-info:[WebSocket]:/fg: ' . __('Nom différent sur la Freebox', __FILE__) . ' : ' . $cmd->getName() . ' ───▶︎ ' . $newName);
                    $cmd->setName($newName);
                    $save = true;
                }
            }
            if ($ipv6 !== null && $cmd->getConfiguration('IPV6') != $ipv6) {
                $cmd->setConfiguration('IPV6', $ipv6);
                $save = true;
            }
            if (!empty($host['host_type']) && $cmd->getConfiguration('host_type') != $host['host_type']) {
                $cmd->setConfiguration('host_type', $host['host_type']);
                $save = true;
            }
            if ($category !== null && (string) $cmd->getConfiguration('host_category', '') !== $category) {
                $cmd->setConfiguration('host_category', $category);
                $save = true;
            }
            if ($mac !== null && $cmd->getConfiguration('mac_address') != $mac) {
                $cmd->setConfiguration('mac_address', $mac);
                $save = true;
            }
            if ($wifiband !== null && $cmd->getConfiguration('wifiband') != $wifiband) {
                $cmd->setConfiguration('wifiband', $wifiband);
                $save = true;
            }
            // Option "Afficher uniquement les connectés"
            $visibilityChanged = false;
            if ($eqLogic->getConfiguration('UpdateVisible') == true && $cmd->getIsVisible() != ($active ? 1 : 0)) {
                $cmd->setIsVisible($active ? 1 : 0);
                $save = true;
                $visibilityChanged = true;
            }
            if ($save) {
                $cmd->save();
            }
            $wasActive = ((int) $cmd->execCmd() === 1);
            $eqLogic->checkAndUpdateCmd($cmd, $active ? 1 : 0);
            // Changement d'état (ou de catégorie) : reclassement "connectés d'abord" sans attendre le cron
            if ($wasActive !== $active || $save) {
                // Commande masquée / affichée : widget rafraîchi même si l'ordre ne change pas
                Free_Refresh::sortNetworkCmds($eqLogic, array($host['id'] => $active), false, $visibilityChanged);
            }
            log::add(Freebox_OS::LOG_WS, 'debug', ':fg-info:[WebSocket]:/fg::fg-success: ' . ($host['primary_name'] ?? $host['id']) . ' ::/fg:  ' . ($active ? __('connecté', __FILE__) : __('déconnecté', __FILE__)) . ($ipv4 !== null ? ' (' . $ipv4 . ')' : '') . ' - JSON : ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        if (!$found) {
            // Appareil sans commande (nouvel appareil, ou équipement désactivé) : pas de création automatique
            log::add(Freebox_OS::LOG_WS, 'info', '[WebSocket] ' . __('Nouvel appareil détecté, lancer Recherche des commandes pour les appareils connectés et/ou Appareils connectés Wifi Invité', __FILE__) . ' : ' . ($host['primary_name'] ?? '') . ' (' . $host['id'] . ')' . ($ipv4 !== null ? ' - ' . $ipv4 : '') . ' - JSON : ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
    }

    /**
     * Changement d'état d'une VM : actualisation de son équipement.
     */
    private static function updateVm($vm, $data = array())
    {
        if (!isset($vm['id'])) {
            return;
        }
        $eqLogic = eqLogic::byLogicalId('VM_' . $vm['id'], 'Freebox_OS');
        if (!is_object($eqLogic)) {
            // VM sans équipement : pas de création automatique
            log::add(Freebox_OS::LOG_WS, 'info', '[WebSocket] ' . __('Nouvelle VM détectée, Relancer le Scan - équipements standards', __FILE__) . ' : ID ' . $vm['id'] . ' - JSON : ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            return;
        }
        if (!$eqLogic->getIsEnable()) {
            return;
        }
        log::add(Freebox_OS::LOG_WS, 'debug', '[WebSocket] VM ' . $eqLogic->getName() . ' : ' . ($vm['status'] ?? '') . ' - JSON : ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        // Pas de GET vm/{id} : mise à jour directe des commandes info avec les valeurs reçues (ex. status)
        foreach ($vm as $logicalId => $value) {
            if ($logicalId === 'id' || is_array($value)) {
                continue;
            }
            if (is_object($eqLogic->getCmd('info', $logicalId))) {
                $eqLogic->checkAndUpdateCmd($logicalId, $value);
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Envoi d'un fichier sur le disque de la Freebox (ws/upload)          */
    /* ------------------------------------------------------------------ */

    /**
     * Envoie le fichier local $_file dans le dossier $_dirname (chemin en clair) de la Freebox, sous le nom $_filename (fichier existant remplacé).
     * Séquence de l'API : upload_start, contenu en trames binaires, upload_finalize. Exception en cas d'erreur (fichier partiel annulé).
     */
    public static function upload($_file, $_dirname, $_filename)
    {
        $ws = new self();
        $started = false;
        try {
            $ws->connect(self::getSessionToken(), 'upload');
            $ws->send(json_encode(array('action' => 'upload_start', 'request_id' => 1, 'size' => filesize($_file), 'dirname' => base64_encode($_dirname), 'filename' => $_filename, 'force' => 'overwrite')));
            $ws->uploadAnswer('upload_start', 30);
            $started = true;
            $handle = fopen($_file, 'rb');
            if ($handle === false) {
                throw new Exception(__('Lecture du fichier impossible', __FILE__));
            }
            // Contenu par morceaux de 512 Ko, sans attendre la réponse de chacun (réponses lues au fil de l'envoi)
            while (!feof($handle)) {
                $chunk = fread($handle, 524288);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $ws->sendFrame(0x2, $chunk);
                while (($message = $ws->receive(0)) !== null) {
                    $ws->uploadCheck($message);
                }
            }
            fclose($handle);
            $ws->send(json_encode(array('action' => 'upload_finalize', 'request_id' => 1)));
            $ws->uploadAnswer('upload_finalize', 120);
        } catch (Throwable $e) {
            if ($started && is_resource($ws->socket)) {
                try {
                    $ws->send(json_encode(array('action' => 'upload_cancel', 'request_id' => 1)));
                } catch (Throwable $e2) {
                    // connexion déjà coupée
                }
            }
            $ws->close();
            throw new Exception(__('Envoi du fichier sur la Freebox impossible', __FILE__) . ' : ' . $e->getMessage());
        }
        $ws->close();
    }

    /**
     * Réponse de la Freebox pendant un envoi : exception si elle signale une erreur, sinon le message décodé.
     */
    private function uploadCheck($_message)
    {
        $answer = json_decode($_message, true);
        if (is_array($answer) && isset($answer['success']) && $answer['success'] === false) {
            throw new Exception(($answer['msg'] ?? '') . ' (' . ($answer['error_code'] ?? '') . ')');
        }
        return is_array($answer) ? $answer : array();
    }

    /**
     * Attend la réponse à l'action $_action (au plus $_timeout secondes), les réponses aux morceaux envoyés (upload_data) sont ignorées.
     */
    private function uploadAnswer($_action, $_timeout)
    {
        $end = time() + $_timeout;
        while (time() < $end) {
            $message = $this->receive(max(1, $end - time()));
            if ($message === null) {
                continue;
            }
            $answer = $this->uploadCheck($message);
            if (($answer['action'] ?? '') === $_action) {
                return $answer;
            }
        }
        throw new Exception(__('Pas de réponse de la Freebox', __FILE__) . ' (' . $_action . ')');
    }

    /* ------------------------------------------------------------------ */
    /*  Protocole WebSocket (RFC 6455)                                      */
    /* ------------------------------------------------------------------ */

    /**
     * Ouverture du socket et échange d'ouverture (HTTP Upgrade) : ws/event (événements) ou ws/upload (envoi de fichier).
     */
    private function connect($token, $_path = 'event')
    {
        $server = trim(config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS'));
        if ($server === '') {
            throw new Exception(__('L\'adresse de la Freebox n\'est pas configurée', __FILE__));
        }
        $host = $server;
        // Connexion sécurisée (option de l'assistant d'appairage) : TLS sur le port 443, certificat vérifié (core/config/certificat/freebox_ca.pem)
        $https = Free_API::isHttps();
        $port = $https ? 443 : 80;
        if (preg_match('/^(.+):(\d+)$/', $server, $m)) {
            $host = $m[1];
            $port = (int) $m[2];
        }
        $API_version = config::byKey('FREEBOX_API', 'Freebox_OS');
        if ($API_version == '') {
            $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
        }

        if ($https) {
            $context = stream_context_create(array('ssl' => array(
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => trim($host, '[]'),
                'cafile' => Free_API::caFile(),
                'SNI_enabled' => true,
            )));
            $this->socket = @stream_socket_client('ssl://' . $host . ':' . $port, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
        } else {
            $this->socket = @stream_socket_client('tcp://' . $host . ':' . $port, $errno, $errstr, 10);
        }
        if (!$this->socket) {
            throw new Exception(__('Connexion impossible', __FILE__) . ' ' . $host . ':' . $port . ' : ' . $errstr . ' (' . $errno . ')');
        }
        stream_set_timeout($this->socket, 10);

        $key = base64_encode(random_bytes(16));
        $request = 'GET /api/' . $API_version . '/ws/' . $_path . ' HTTP/1.1' . "\r\n"
            . 'Host: ' . $host . "\r\n"
            . 'Upgrade: websocket' . "\r\n"
            . 'Connection: Upgrade' . "\r\n"
            . 'Sec-WebSocket-Key: ' . $key . "\r\n"
            . 'Sec-WebSocket-Version: 13' . "\r\n"
            . 'X-Fbx-App-Auth: ' . $token . "\r\n"
            . "\r\n";
        $this->write($request);

        // Lecture des en-têtes de réponse
        $response = '';
        while (strpos($response, "\r\n\r\n") === false) {
            $chunk = fread($this->socket, 1024);
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->socket);
                throw new Exception(__('Pas de réponse à l\'ouverture', __FILE__) . (!empty($meta['timed_out']) ? ' (timeout)' : ''));
            }
            $response .= $chunk;
            if (strlen($response) > 16384) {
                throw new Exception(__('Réponse d\'ouverture invalide', __FILE__));
            }
        }
        list($headers, $this->buffer) = explode("\r\n\r\n", $response, 2);
        $statusLine = strtok($headers, "\r\n");
        if (!preg_match('#^HTTP/1\.[01] 101#', $statusLine)) {
            // Refus (souvent session expirée) : on force la vérification du token à la prochaine connexion
            cache::delete('Freebox_OS::SessionCheck');
            throw new Exception(__('Ouverture refusée par la Freebox', __FILE__) . ' : ' . $statusLine);
        }
        $accept = base64_encode(sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true));
        if (!preg_match('/^Sec-WebSocket-Accept:\s*(\S+)/mi', $headers, $m) || $m[1] !== $accept) {
            throw new Exception(__('Clé Sec-WebSocket-Accept invalide', __FILE__));
        }
        $this->lastReceived = time();
    }

    /**
     * Attend un message texte complet (au plus $timeout secondes).
     *
     * @return string|null Message reçu, ou null si rien n'est arrivé
     */
    private function receive($timeout)
    {
        $message = $this->parseFrames();
        if ($message !== null) {
            return $message;
        }
        $read = array($this->socket);
        $write = null;
        $except = null;
        $ready = @stream_select($read, $write, $except, $timeout);
        if ($ready === false) {
            throw new Exception('stream_select');
        }
        if ($ready === 0) {
            return null;
        }
        $data = fread($this->socket, 65536);
        if ($data === false || $data === '') {
            if (feof($this->socket)) {
                throw new Exception(__('Connexion fermée par la Freebox', __FILE__));
            }
            return null;
        }
        // Données déjà reçues mais pas encore lues (en TLS, déchiffrées par OpenSSL sans être signalées par stream_select) : lues sans attendre
        stream_set_blocking($this->socket, false);
        while (($more = fread($this->socket, 65536)) !== false && $more !== '') {
            $data .= $more;
        }
        stream_set_blocking($this->socket, true);
        $this->lastReceived = time();
        $this->buffer .= $data;
        return $this->parseFrames();
    }

    /**
     * Extrait les trames complètes du tampon.
     * Répond aux ping, gère la fermeture et les messages fragmentés.
     *
     * @return string|null Premier message texte complet, ou null
     */
    private function parseFrames()
    {
        while (true) {
            $available = strlen($this->buffer);
            if ($available < 2) {
                return null;
            }
            $b1 = ord($this->buffer[0]);
            $b2 = ord($this->buffer[1]);
            $fin = ($b1 & 0x80) !== 0;
            $opcode = $b1 & 0x0F;
            $masked = ($b2 & 0x80) !== 0;
            $length = $b2 & 0x7F;
            $offset = 2;
            if ($length === 126) {
                if ($available < 4) {
                    return null;
                }
                $length = unpack('n', substr($this->buffer, 2, 2))[1];
                $offset = 4;
            } elseif ($length === 127) {
                if ($available < 10) {
                    return null;
                }
                $length = unpack('J', substr($this->buffer, 2, 8))[1];
                $offset = 10;
            }
            if ($length > self::MAX_SIZE) {
                throw new Exception(__('Message trop grand', __FILE__) . ' : ' . $length);
            }
            $mask = '';
            if ($masked) {
                if ($available < $offset + 4) {
                    return null;
                }
                $mask = substr($this->buffer, $offset, 4);
                $offset += 4;
            }
            if ($available < $offset + $length) {
                return null; // trame incomplète : on attend la suite
            }
            $payload = (string) substr($this->buffer, $offset, $length);
            $this->buffer = (string) substr($this->buffer, $offset + $length);
            if ($masked) {
                $payload = $payload ^ substr(str_repeat($mask, intdiv($length, 4) + 1), 0, $length);
            }

            switch ($opcode) {
                case 0x9: // ping
                    $this->sendFrame(0xA, $payload);
                    break;
                case 0xA: // pong
                    break;
                case 0x8: // fermeture
                    $this->sendFrame(0x8, substr($payload, 0, 2));
                    throw new Exception(__('Fermeture demandée par la Freebox', __FILE__));
                case 0x1: // texte
                case 0x2: // binaire
                    if ($fin) {
                        return $payload;
                    }
                    $this->fragments = $payload;
                    break;
                case 0x0: // suite d'un message fragmenté
                    $this->fragments .= $payload;
                    if (strlen($this->fragments) > self::MAX_SIZE) {
                        throw new Exception(__('Message trop grand', __FILE__));
                    }
                    if ($fin) {
                        $message = $this->fragments;
                        $this->fragments = '';
                        return $message;
                    }
                    break;
            }
        }
    }

    /**
     * Envoie un message texte.
     */
    private function send($text)
    {
        $this->sendFrame(0x1, $text);
    }

    /**
     * Envoie une trame (masquée, obligatoire du client vers le serveur).
     */
    private function sendFrame($opcode, $payload)
    {
        $length = strlen($payload);
        $frame = chr(0x80 | $opcode);
        if ($length < 126) {
            $frame .= chr(0x80 | $length);
        } elseif ($length < 65536) {
            $frame .= chr(0x80 | 126) . pack('n', $length);
        } else {
            $frame .= chr(0x80 | 127) . pack('J', $length);
        }
        $mask = random_bytes(4);
        $frame .= $mask;
        if ($length > 0) {
            $frame .= $payload ^ substr(str_repeat($mask, intdiv($length, 4) + 1), 0, $length);
        }
        $this->write($frame);
    }

    private function write($data)
    {
        $total = strlen($data);
        $written = 0;
        while ($written < $total) {
            $n = @fwrite($this->socket, substr($data, $written));
            if ($n === false || $n === 0) {
                throw new Exception(__('Écriture impossible sur la connexion', __FILE__));
            }
            $written += $n;
        }
    }

    private function close()
    {
        if (is_resource($this->socket)) {
            try {
                $this->sendFrame(0x8, pack('n', 1000));
            } catch (Throwable $e) {
                // connexion déjà coupée
            }
            fclose($this->socket);
        }
        $this->socket = null;
        $this->buffer = '';
        $this->fragments = '';
    }
}
