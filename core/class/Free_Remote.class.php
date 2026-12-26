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

/**
 * Télécommande du player (flèches, OK, retour, menu, power, touches de couleur...) : l'API Freebox OS ne permet pas d'envoyer ces touches.
 * Deux méthodes, EN TEST (détail des envois dans le log, debug) :
 *   - HTTP : télécommande réseau du player, GET http://<adresse du player>/pub/remote_control?code=<code>&key=<touche>
 *     Code télécommande (8 chiffres) du player : Réglages > Système > Informations > "Code télécommande réseau", saisi dans l'équipement (player_remote_code).
 *     Utilisée si le code est saisi.
 *   - HID : protocole Foils HID du player (paquets UDP, trames RUDP), sans code : le plugin se déclare comme une télécommande puis envoie les touches.
 *     Adresse et port du service (le port change) repris de la Freebox par Free_Refresh::refresh_player
 *     (lan/browser, info mdns "Service: hid"), gardés dans la configuration player_HID de l'équipement ("ip:port").
 *     Une connexion par touche : connexion, déclaration de la télécommande, touche appuyée puis relâchée, fermeture.
 * Players Revolution, Devialet, Delta, Crystal ; pas les players Android TV (Pop, Ultra, Mini 4K).
 */
class Free_Remote
{
    // Trames RUDP : commandes (APP + commande Foils HID pour les messages de la télécommande) et options
    const RUDP_NOOP = 0;
    const RUDP_CLOSE = 1;
    const RUDP_CONN_REQ = 2;
    const RUDP_CONN_RSP = 3;
    const RUDP_PING = 4;
    const RUDP_PONG = 5;
    const RUDP_APP = 0x10;
    const OPT_RELIABLE = 1;
    const OPT_ACK = 2;
    const OPT_RETRANSMITTED = 4;
    // Commandes Foils HID
    const HID_DEVICE_NEW = 0;
    const HID_DATA = 5;
    const DEVICE_VERSION = 0x100;
    // Rapports de la télécommande (numéro du rapport = cible de la touche)
    const REPORT_KEYBOARD = 2;
    const REPORT_CONSUMER = 3;
    const REPORT_SYSTEM = 4;

    private $socket = null;
    private $local = 0; // compteur des paquets fiables envoyés
    private $unreliable = 0; // compteur des paquets non fiables envoyés depuis le dernier paquet fiable
    private $remote = null; // dernier paquet fiable reçu du player (accusé dans nos paquets)

    /**
     * Touches : code de la commande "Touche télécommande" => array(rapport, code HID, bits, libellé, nom de la touche en HTTP).
     * Codes des tables HID standard (clavier, consumer), raccourcis des applications : codes 0xF01 à 0xF0B de Free.
     * Rapport null : touche HTTP seulement ; nom HTTP null : touche HID seulement.
     */
    public static function keys()
    {
        $K = self::REPORT_KEYBOARD;
        $C = self::REPORT_CONSUMER;
        $S = self::REPORT_SYSTEM;
        $keys = array(
            'power' => array($C, 0x30, 16, __('Power', __FILE__), 'power'),
            'up' => array($K, 0x52, 8, __('Haut', __FILE__), 'up'),
            'down' => array($K, 0x51, 8, __('Bas', __FILE__), 'down'),
            'left' => array($K, 0x50, 8, __('Gauche', __FILE__), 'left'),
            'right' => array($K, 0x4F, 8, __('Droite', __FILE__), 'right'),
            'ok' => array($K, 0x28, 8, __('OK', __FILE__), 'ok'),
            'back' => array($C, 0x204, 16, __('Retour', __FILE__), 'back'),
            'menu' => array($C, 0x40, 16, __('Menu', __FILE__), null),
            'info' => array($C, 0x209, 16, __('Info', __FILE__), 'info'),
            'free' => array($C, 0x18F, 16, __('Free', __FILE__), 'home'),
            'search' => array($C, 0x221, 16, __('Rechercher', __FILE__), null),
            'av' => array($C, 0x63, 16, __('AV', __FILE__), 'swap'),
            'vol_up' => array($C, 0xE9, 16, __('Volume +', __FILE__), 'vol_inc'),
            'vol_down' => array($C, 0xEA, 16, __('Volume -', __FILE__), 'vol_dec'),
            'mute' => array($C, 0xE2, 16, __('Mute', __FILE__), 'mute'),
            'ch_up' => array($C, 0x9C, 16, __('Chaîne +', __FILE__), 'prgm_inc'),
            'ch_down' => array($C, 0x9D, 16, __('Chaîne -', __FILE__), 'prgm_dec'),
            'play_pause' => array($C, 0xCD, 16, __('Lecture - Pause', __FILE__), 'play'),
            'play' => array($C, 0xB0, 16, __('Lecture', __FILE__), 'play'),
            'pause' => array($C, 0xB1, 16, __('Pause', __FILE__), 'play'),
            'stop' => array($C, 0xB7, 16, __('Stop', __FILE__), null),
            'record' => array($C, 0xB2, 16, __('Enregistrement', __FILE__), 'rec'),
            'rewind' => array($C, 0xB4, 16, __('Retour rapide', __FILE__), 'bwd'),
            'forward' => array($C, 0xB3, 16, __('Avance rapide', __FILE__), 'fwd'),
            'prev' => array($C, 0xB6, 16, __('Précédent', __FILE__), 'prev'),
            'next' => array($C, 0xB5, 16, __('Suivant', __FILE__), 'next'),
            'backspace' => array($K, 0x2A, 8, __('Effacer', __FILE__), null),
            // Navigation de type télécommande (consumer Menu Up / Down / Left / Right / Pick / Escape), HID seulement,
            // pour les écrans où les flèches du clavier restent dans un champ de saisie (ex. clavier virtuel de Disney+)
            'menu_up' => array($C, 0x42, 16, __('Navigation Haut', __FILE__), null),
            'menu_down' => array($C, 0x43, 16, __('Navigation Bas', __FILE__), null),
            'menu_left' => array($C, 0x44, 16, __('Navigation Gauche', __FILE__), null),
            'menu_right' => array($C, 0x45, 16, __('Navigation Droite', __FILE__), null),
            'menu_pick' => array($C, 0x41, 16, __('Navigation OK', __FILE__), null),
            'menu_escape' => array($C, 0x46, 16, __('Navigation Retour', __FILE__), null),
            'context' => array($S, 0x08, 8, __('Menu contextuel', __FILE__), null),
            'sleep' => array($S, 0x02, 8, __('Mise en veille', __FILE__), null),
            'wakeup' => array($S, 0x04, 8, __('Réveil', __FILE__), null),
            'tv' => array($C, 0xF01, 16, __('TV', __FILE__), 'tv'),
            'replay' => array($C, 0xF02, 16, __('Replay', __FILE__), 'replay'),
            'vod' => array($C, 0xF03, 16, __('Vidéoclub', __FILE__), 'vod'),
            'guide' => array($C, 0xF04, 16, __('Guide TV', __FILE__), 'epg'),
            'records' => array($C, 0xF05, 16, __('Enregistrements', __FILE__), 'records'),
            'files' => array($C, 0xF06, 16, __('Fichiers', __FILE__), 'media'),
            'youtube' => array($C, 0xF07, 16, __('YouTube', __FILE__), 'youtube'),
            'radio' => array($C, 0xF08, 16, __('Radios', __FILE__), 'radios'),
            'canal' => array($C, 0xF09, 16, __('Canal VOD', __FILE__), 'canalvod'),
            'pip' => array($C, 0xF0A, 16, __('Incrustation d\'image', __FILE__), 'pip'),
            'netflix' => array($C, 0xF0B, 16, __('Netflix', __FILE__), 'netflix'),
            // Touches de couleur et touches de la télécommande réseau sans code HID connu : HTTP seulement
            'red' => array(null, null, null, __('Rouge', __FILE__), 'red'),
            'green' => array(null, null, null, __('Vert', __FILE__), 'green'),
            'yellow' => array(null, null, null, __('Jaune', __FILE__), 'yellow'),
            'blue' => array(null, null, null, __('Bleu', __FILE__), 'blue'),
            'list' => array(null, null, null, __('Liste', __FILE__), 'list'),
            'options' => array(null, null, null, __('Options', __FILE__), 'options'),
            'mail' => array(null, null, null, __('Mail', __FILE__), 'mail'),
            'help' => array(null, null, null, __('Aide', __FILE__), 'help'),
        );
        // Chiffres : pavé numérique du clavier (1 à 9 = 0x59 à 0x61, 0 = 0x62), même nom en HTTP
        for ($i = 0; $i <= 9; $i++) {
            $keys[(string) $i] = array($K, ($i == 0) ? 0x62 : 0x58 + $i, 8, (string) $i, (string) $i);
        }
        return $keys;
    }

    // Liste de la commande "Touche télécommande" : "code|libellé;code|libellé"
    public static function listValue()
    {
        $list = array();
        foreach (self::keys() as $code => $key) {
            $list[] = $code . '|' . $key[3];
        }
        return implode(';', $list);
    }

    // Adresse du service de la télécommande ("ip:port") dans la réponse lan/browser d'un appareil (info mdns "Service: hid", ex. "192.168.1.20:24322 (udp)"), sinon null
    public static function address($_host)
    {
        $service = $_host['info']['mdns']['Service: hid'] ?? '';
        return preg_match('/^(\d{1,3}(?:\.\d{1,3}){3}):(\d+)/', (string) $service, $match) ? $match[1] . ':' . $match[2] : null;
    }

    /**
     * Touche $_key (code de la liste) envoyée au player de l'équipement : true si le player l'a reçue.
     * HTTP si le code télécommande est saisi dans l'équipement, sinon HID.
     */
    public static function press($_eqLogic, $_key)
    {
        $keys = self::keys();
        $_key = trim((string) $_key);
        if (!isset($keys[$_key])) {
            Free_API::log('Freebox_OS', 'warning', '[Télécommande] ' . __('Touche inconnue', __FILE__) . ' : ' . $_key);
            return false;
        }
        $key = $keys[$_key];
        $code = preg_replace('/\D/', '', (string) $_eqLogic->getConfiguration('player_remote_code', ''));
        if ($code !== '') {
            return self::pressHttp($_eqLogic, $_key, $key, $code);
        }
        return self::pressHid($_eqLogic, $_key, $key);
    }

    // Télécommande réseau du player : GET /pub/remote_control sur l'adresse IPv4 du player (commande "Adresse IPV4 du player", sinon adresse HID), sinon hd1.freebox.fr
    private static function pressHttp($_eqLogic, $_key, $key, $_code)
    {
        if ($key[4] === null) {
            Free_API::log('Freebox_OS', 'warning', '[Télécommande] ' . __('Touche non disponible avec le code télécommande (HTTP)', __FILE__) . ' : ' . $key[3]);
            return false;
        }
        $addr = $_eqLogic->getCmd('info', 'addr');
        $host = is_object($addr) ? trim((string) $addr->execCmd()) : '';
        if ($host === '') {
            $host = strstr((string) $_eqLogic->getConfiguration('player_HID', ''), ':', true) ?: 'hd1.freebox.fr';
        }
        $url = 'http://' . $host . '/pub/remote_control?code=' . $_code . '&key=' . rawurlencode($key[4]);
        Free_API::log('Freebox_OS', 'debug', '┌── :fg-success:[Télécommande HTTP] ' . __('Touche', __FILE__) . ' ' . $key[3] . ' (' . $key[4] . ') :/fg:──');
        Free_API::log('Freebox_OS', 'debug', '| ───▶︎ GET ' . str_replace('code=' . $_code, 'code=********', $url));
        // Requête com_http (core Jeedom), sans relance ni exception : code HTTP 0 si le player ne répond pas
        $http = new com_http($url);
        $http->setNoReportError(true);
        $response = (string) $http->exec(3, 1);
        $code = (int) $http->getHttpCode();
        $status = ($code > 0) ? 'HTTP ' . $code : __('pas de réponse', __FILE__);
        Free_API::log('Freebox_OS', 'debug', '| ◀︎─── ' . $status . (($response !== '') ? ' : ' . substr(str_replace(array("\r", "\n"), ' ', $response), 0, 200) : ''));
        if ($code !== 200) {
            Free_API::log('Freebox_OS', 'warning', '[Télécommande] ' . $_eqLogic->getName() . ' : ' . __('Touche refusée par le player (code télécommande, adresse ou player non compatible)', __FILE__) . ' : ' . $status);
            Free_API::log('Freebox_OS', 'debug', '└── KO  ' . __('Touche non envoyée', __FILE__));
            return false;
        }
        Free_API::log('Freebox_OS', 'debug', '└── OK  ' . __('Touche envoyée', __FILE__));
        return true;
    }

    // Protocole Foils HID (UDP)
    private static function pressHid($_eqLogic, $_key, $key)
    {
        if ($key[0] === null) {
            Free_API::log('Freebox_OS', 'warning', '[Télécommande] ' . __('Touche disponible seulement avec le code télécommande (saisi dans l\'équipement)', __FILE__) . ' : ' . $key[3]);
            return false;
        }
        $address = (string) $_eqLogic->getConfiguration('player_HID', '');
        if (!preg_match('/^([\d.]+):(\d+)$/', $address, $match)) {
            Free_API::log('Freebox_OS', 'warning', '[Télécommande] ' . __('Adresse de la télécommande du player inconnue : cliquer sur Rafraîchir dans l\'équipement (player compatible, box en mode routeur), ou saisir le code télécommande', __FILE__) . ' : ' . $_eqLogic->getName());
            return false;
        }
        Free_API::log('Freebox_OS', 'debug', '┌── :fg-success:[Télécommande HID] ' . __('Touche', __FILE__) . ' ' . $key[3] . ' (' . $_key . ') ───▶︎ ' . $address . ' :/fg:──');
        $hid = new self();
        try {
            $hid->connect($match[1], (int) $match[2]);
            $hid->deviceNew();
            // Touche appuyée puis relâchée (code 0), relâchée même si l'appui n'a pas été accusé (sinon le player la croit restée appuyée)
            try {
                $hid->data($key[0], $key[1], $key[2]);
            } finally {
                $hid->data($key[0], 0, $key[2]);
            }
            Free_API::log('Freebox_OS', 'debug', '└── OK  ' . __('Touche envoyée', __FILE__));
            return true;
        } catch (Exception $e) {
            Free_API::log('Freebox_OS', 'warning', '[Télécommande] ' . $_eqLogic->getName() . ' : ' . $e->getMessage());
            Free_API::log('Freebox_OS', 'debug', '└── KO  ' . __('Touche non envoyée', __FILE__));
            return false;
        } finally {
            $hid->close();
        }
    }

    // Connexion : demande de connexion (3 essais), le player répond par une acceptation
    private function connect($_ip, $_port)
    {
        $this->socket = @stream_socket_client('udp://' . $_ip . ':' . $_port, $errno, $errstr, 2);
        if (!$this->socket) {
            throw new Exception(__('Connexion UDP impossible', __FILE__) . ' : ' . $errstr);
        }
        stream_set_blocking($this->socket, false);
        $this->local = random_int(0, 0xFFFF);
        for ($try = 0; $try < 3; $try++) {
            $this->write(self::RUDP_CONN_REQ, self::OPT_RELIABLE, pack('N', 0), true, $try > 0);
            $deadline = microtime(true) + 1.0;
            while (($packet = $this->read($deadline)) !== null) {
                if ($packet['cmd'] == self::RUDP_CONN_RSP) {
                    Free_API::log('Freebox_OS', 'debug', '| ───▶︎ ' . __('Connexion acceptée par le player', __FILE__));
                    return;
                }
            }
        }
        throw new Exception(__('Pas de réponse du player à la demande de connexion (port changé ou player non compatible)', __FILE__));
    }

    // Déclaration de la télécommande : nom, numéro de série, version, description des touches (descripteur HID)
    private function deviceNew()
    {
        $descriptor = self::descriptor();
        $padded = str_pad($descriptor, (int) ceil(strlen($descriptor) / 4) * 4, "\0");
        $size = 112; // nom 64 + série 32 + 8 champs de 16 bits
        $device = pack('a64a32nnnnnnnn', 'Jeedom Freebox_OS', 'jeedom', 0, self::DEVICE_VERSION, $size, strlen($descriptor), $size + strlen($padded), 0, $size + strlen($padded), 0);
        $this->reliable(self::RUDP_APP + self::HID_DEVICE_NEW, pack('NN', 0, 0) . $device . $padded);
        // Messages du player après la déclaration (ouverture de la télécommande) : accusés par read
        $deadline = microtime(true) + 0.3;
        while ($this->read($deadline) !== null);
    }

    // Touche : rapport (cible), code sur 16 bits (petit-boutiste) ou 8 bits
    private function data($_report, $_code, $_bits)
    {
        $this->reliable(self::RUDP_APP + self::HID_DATA, pack('NN', 0, $_report) . (($_bits == 16) ? pack('v', $_code) : pack('C', $_code)));
    }

    private function close()
    {
        if ($this->socket) {
            if ($this->remote !== null) {
                $this->write(self::RUDP_CLOSE, 0, '', false);
            }
            fclose($this->socket);
            $this->socket = null;
        }
    }

    // Paquet fiable : renvoyé jusqu'à 5 fois (1 s d'attente chacun) tant que le player ne l'a pas accusé
    private function reliable($_cmd, $_payload)
    {
        for ($try = 0; $try < 6; $try++) {
            $this->write($_cmd, self::OPT_RELIABLE, $_payload, true, $try > 0);
            $deadline = microtime(true) + 1.0;
            while (($packet = $this->read($deadline)) !== null) {
                if (($packet['opt'] & self::OPT_ACK) && $packet['ack'] == $this->local) {
                    return;
                }
            }
        }
        throw new Exception(__('Le player n\'a pas accusé réception', __FILE__) . ' (' . __('commande', __FILE__) . ' 0x' . dechex($_cmd) . ')');
    }

    // En-tête RUDP (8 octets) : commande, options, dernier paquet fiable reçu, compteur fiable, compteur non fiable ; $_retry : même numéro, option renvoi
    private function write($_cmd, $_opt, $_payload, $_reliable, $_retry = false)
    {
        if ($_reliable && !$_retry) {
            $this->local = ($this->local + 1) & 0xFFFF;
            $this->unreliable = 0;
        } elseif (!$_reliable) {
            $this->unreliable = ($this->unreliable + 1) & 0xFFFF;
        }
        if ($_retry) $_opt |= self::OPT_RETRANSMITTED;
        if ($this->remote !== null) $_opt |= self::OPT_ACK;
        $packet = pack('CCnnn', $_cmd, $_opt, $this->remote ?? 0, $this->local, $_reliable ? 0 : $this->unreliable) . $_payload;
        fwrite($this->socket, $packet);
        Free_API::log('Freebox_OS', 'debug', '| ───▶︎ ' . __('Envoyé', __FILE__) . ' : ' . bin2hex($packet));
    }

    // Paquet reçu avant $_deadline (null sinon) ; accuse les paquets fiables du player (NOOP) et répond à ses PING
    private function read($_deadline)
    {
        $wait = $_deadline - microtime(true);
        if ($wait <= 0) return null;
        $read = array($this->socket);
        $write = $except = null;
        if (!@stream_select($read, $write, $except, (int) $wait, (int) (($wait - (int) $wait) * 1000000))) return null;
        $data = fread($this->socket, 2048);
        if ($data === false || strlen($data) < 8) return null;
        Free_API::log('Freebox_OS', 'debug', '| ◀︎─── ' . __('Reçu', __FILE__) . ' : ' . bin2hex($data));
        $packet = unpack('Ccmd/Copt/nack/nrel/nunrel', $data);
        if ($packet['opt'] & self::OPT_RELIABLE) {
            $this->remote = $packet['rel'];
            if ($packet['cmd'] != self::RUDP_CONN_RSP) $this->write(self::RUDP_NOOP, 0, '', false);
        }
        if ($packet['cmd'] == self::RUDP_PING) $this->write(self::RUDP_PONG, 0, '', false);
        return $packet;
    }

    /**
     * Descripteur HID de la télécommande : 3 rapports
     *   - 2 clavier : une touche, code sur 8 bits (flèches, OK, chiffres, effacer)
     *   - 3 consumer : une touche, code sur 16 bits (power, retour, menu, volume, lecture, raccourcis Free 0xF01 à 0xF0B)
     *   - 4 système : 8 bits (mise en veille, réveil, menu contextuel)
     */
    private static function descriptor()
    {
        return pack(
            'C*',
            // Clavier (rapport 2)
            0x05, 0x01, 0x09, 0x06, 0xA1, 0x01, 0x85, self::REPORT_KEYBOARD,
            0x05, 0x07, 0x15, 0x00, 0x26, 0xFF, 0x00, 0x19, 0x00, 0x2A, 0xFF, 0x00,
            0x75, 0x08, 0x95, 0x01, 0x81, 0x00, 0xC0,
            // Consumer (rapport 3)
            0x05, 0x0C, 0x09, 0x01, 0xA1, 0x01, 0x85, self::REPORT_CONSUMER,
            0x15, 0x00, 0x26, 0xFF, 0x0F, 0x19, 0x00, 0x2A, 0xFF, 0x0F,
            0x75, 0x10, 0x95, 0x01, 0x81, 0x00, 0xC0,
            // Système (rapport 4) : usages 0x81 à 0x88, un bit chacun
            0x05, 0x01, 0x09, 0x80, 0xA1, 0x01, 0x85, self::REPORT_SYSTEM,
            0x19, 0x81, 0x29, 0x88, 0x15, 0x00, 0x25, 0x01,
            0x75, 0x01, 0x95, 0x08, 0x81, 0x02, 0xC0
        );
    }
}
