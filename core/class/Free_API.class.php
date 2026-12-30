<?php

class Free_API
{
    private $ErrorLoop = 0;
    private $serveur;
    private $app_id;
    private $app_name;
    private $app_version;
    private $device_name;
    private $track_id;
    private $app_token;
    private $API_version;
    // Nom de l'équipement traité (refresh, action), ajouté au log d'une erreur de requête
    public $eqName = '';

    public function __construct()
    {
        $this->serveur = trim(config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS'));
        $this->app_id = trim(config::byKey('FREEBOX_SERVER_APP_ID', 'Freebox_OS'));
        $this->app_name = trim(config::byKey('FREEBOX_SERVER_APP_NAME', 'Freebox_OS'));
        $this->app_version = trim(config::byKey('FREEBOX_SERVER_APP_VERSION', 'Freebox_OS'));
        $this->device_name = trim(config::byKey('FREEBOX_SERVER_DEVICE_NAME', 'Freebox_OS'));
        $this->track_id = config::byKey('FREEBOX_SERVER_TRACK_ID', 'Freebox_OS');
        $this->app_token = config::byKey('FREEBOX_SERVER_APP_TOKEN', 'Freebox_OS');
        $this->API_version = config::byKey('FREEBOX_API', 'Freebox_OS');
        // Gestion API
        $Config_KEY = config::byKey('FREEBOX_API', 'Freebox_OS');
        if (empty($Config_KEY)) {
            $this->API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
            Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('Version API non définie, compatible avec la Freebox', __FILE__)) . ' : ' . $this->API_version);
        } else {
            $this->API_version = config::byKey('FREEBOX_API', 'Freebox_OS');
        }
    }

    /**
     * Connexion sécurisée (HTTPS, option de l'assistant d'appairage) : adresse https://<adresse de la box>,
     * certificat vérifié avec les autorités de certification Freebox et Iliadbox (core/config/certificat/freebox_ca.pem)
     */
    public static function isHttps()
    {
        return (string) config::byKey('FREEBOX_HTTPS', 'Freebox_OS', '0') === '1';
    }

    public static function caFile()
    {
        return realpath(__DIR__ . '/../config/certificat/freebox_ca.pem');
    }

    // Adresse de la box avec le protocole (http:// ou https://), sans / final
    public static function baseUrl()
    {
        return (self::isHttps() ? 'https://' : 'http://') . rtrim(trim(config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS')), '/');
    }

    // Options cURL de vérification du certificat (vide en HTTP)
    public static function sslOptions()
    {
        if (!self::isHttps()) {
            return array();
        }
        return array(
            CURLOPT_CAINFO => self::caFile(),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        );
    }

    // Requête com_http vers la box : en HTTPS, vérification du certificat (désactivée par défaut dans com_http)
    public static function http($_url, $_curlopt = array())
    {
        $http = new com_http($_url);
        if (self::isHttps()) {
            $http->setNoSslCheck(false);
        }
        $http->setCURLOPT($_curlopt + self::sslOptions());
        return $http;
    }

    /**
     * Test de la connexion sécurisée (assistant d'appairage) : GET https://<adresse>/api_version (sans authentification),
     * certificat vérifié avec core/config/certificat/freebox_ca.pem, quelle que soit l'option enregistrée
     */
    public static function testHttps()
    {
        $server = rtrim(trim(config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS')), '/');
        $result = array(
            'success' => false,
            'url' => 'https://' . $server . '/api_version',
            'error' => '',
            'hint' => '',
            'subject' => '',
            'issuer' => '',
            'expire' => '',
            'tls' => '',
            'time' => '',
            'box_model' => '',
        );
        $host = trim(preg_replace('/:\d+$/', '', $server), '[]');
        if ($server === '') {
            $result['error'] = __('L\'adresse de la Freebox n\'est pas configurée', __FILE__);
            return $result;
        }
        if (self::caFile() === false) {
            $result['error'] = __('Fichier des certificats introuvable', __FILE__) . ' : core/config/certificat/freebox_ca.pem';
            return $result;
        }
        $curl = curl_init($result['url']);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CAINFO => self::caFile(),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CERTINFO => true,
        ));
        $content = curl_exec($curl);
        $info = curl_getinfo($curl);
        $error = curl_error($curl);
        curl_close($curl);
        $result['time'] = round(($info['total_time'] ?? 0) * 1000) . ' ms';
        Free_API::log('Freebox_OS', 'debug', '[HTTPS] GET ' . self::maskString($result['url']) . ' ───▶︎ ' . (($content === false) ? 'KO : ' . $error : 'HTTP ' . ($info['http_code'] ?? '') . ' (' . $result['time'] . ')'));
        if ($content === false) {
            $result['error'] = $error;
            if (filter_var($host, FILTER_VALIDATE_IP)) {
                $result['hint'] = __('Avec une adresse IP, le certificat ne peut pas être vérifié : utilisez l\'adresse mafreebox.freebox.fr', __FILE__);
            } elseif (stripos($error, 'certificate') !== false || stripos($error, 'SSL') !== false) {
                $result['hint'] = __('Le certificat présenté n\'est pas celui de la Freebox : vérifiez l\'adresse de la box', __FILE__);
            } else {
                $result['hint'] = __('La Freebox ne répond pas en HTTPS : vérifiez l\'adresse et que Jeedom est sur le réseau de la box', __FILE__);
            }
            return $result;
        }
        // Certificat de la box (premier de la chaîne)
        $cert = $info['certinfo'][0] ?? array();
        $cn = function ($_dn) {
            return preg_match('/CN\s*=\s*([^,\/]+)/', (string) $_dn, $m) ? trim($m[1]) : (string) $_dn;
        };
        $result['subject'] = $cn($cert['Subject'] ?? '');
        $result['issuer'] = $cn($cert['Issuer'] ?? '');
        $result['expire'] = (string) ($cert['Expire date'] ?? '');
        $json = json_decode((string) $content, true);
        if (!is_array($json) || !isset($json['api_version'])) {
            $result['error'] = __('Réponse invalide de la Freebox', __FILE__) . ' (HTTP ' . ($info['http_code'] ?? '') . ')';
            return $result;
        }
        // Domaine et port d'accès à distance non renvoyés à la page (inutilisés, données sensibles)
        $result['box_model'] = (string) ($json['box_model_name'] ?? ($json['box_model'] ?? ''));
        $result['success'] = true;
        return $result;
    }

    public function track_id() // Doit correspondre à la fonction "auth" de freeboxSession.js (homebridge freebox)
    {
        $res = $this->requestTrackId();
        if (self::boxReached($res)) {
            return $res;
        }
        /*
         * Garde-fou appairage : le protocole configuré (http/https) ne joint pas la box au tout premier authorize.
         * Deux cas réels : box servant l'API uniquement en HTTPS, ou Jeedom distant dont l'accès HTTP de la box est fermé.
         * On tente alors l'autre protocole et on mémorise celui qui répond, sinon on restaure le réglage initial.
         * N'est déclenché qu'à l'appairage (track_id n'est appelé que par l'action "connect"), jamais en fonctionnement.
         */
        $https = self::isHttps();
        config::save('FREEBOX_HTTPS', $https ? 0 : 1, 'Freebox_OS');
        $alt = $this->requestTrackId();
        if (self::boxReached($alt)) {
            Free_API::log(Freebox_OS::$logCreate, 'info', '───▶︎ ' . (__('Garde-fou appairage : la box ne répond pas en', __FILE__)) . ' ' . ($https ? 'HTTPS' : 'HTTP') . ', ' . (__('bascule en', __FILE__)) . ' ' . ($https ? 'HTTP' : 'HTTPS'));
            return $alt;
        }
        config::save('FREEBOX_HTTPS', $https ? 1 : 0, 'Freebox_OS');
        return $res;
    }

    // Réponse exploitable de la box (un JSON avec une clé success, que l'autorisation soit accordée ou refusée) : le protocole joint bien la box
    private static function boxReached($res)
    {
        return is_array($res) && array_key_exists('success', $res);
    }

    private function requestTrackId()
    {
        try {
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle, mise en place d\'une version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/authorize/';
            $http = self::http($_URL);
            $http->setPost(
                json_encode(
                    array(
                        'app_id' => $this->app_id,
                        'app_name' => $this->app_name,
                        'app_version' => $this->app_version,
                        'device_name' => $this->device_name
                    )
                )
            );
            $result = $http->exec(30, 2);
            if (is_json($result)) {
                return json_decode($result, true);
            }
            return $result;
        } catch (Exception $e) {
            Free_API::log(Freebox_OS::$logCreate, 'error', '[Freebox TrackId] : ' . $e->getCode());
        }
    }

    public function ask_track_authorization()
    {
        try {
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle, mise en place d\'une version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/authorize/';
            $http = self::http($_URL . $this->track_id);
            $result = $http->exec(30, 2);
            if (is_json($result)) {
                return json_decode($result, true);
            }
            return $result;
        } catch (Exception $e) {
            Free_API::log(Freebox_OS::$logCreate, 'error', '[Freebox Autorisation] : ' . $e->getCode());
        }
    }

    public function getFreeboxPassword()
    {
        try {
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle, mise en place d\'une version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/';
            $http = self::http($_URL);
            $json = $http->exec(30, 2);
            Free_API::log(Freebox_OS::$logCreate, 'debug', ' OK  [Freebox Password]');
            $json_connect = json_decode($json, true);
            if (!is_array($json_connect) || empty($json_connect['success']) || !isset($json_connect['result']['challenge'])) {
                return false;
            }
            cache::set('Freebox_OS::Challenge', $json_connect['result']['challenge'], 0);
            return true;
        } catch (Exception $e) {
            Free_API::log(Freebox_OS::$logCreate, 'error', '[Freebox Password] : ' . $e->getCode());
            return false;
        }
    }

    public function checkSessionToken()
    {
        try {
            $API_version = $this->API_version;
            // Récupération du SESSION_TOKEN.
            $session_token = cache::byKey('Freebox_OS::SessionToken');
            $token = is_object($session_token) ? $session_token->getValue('') : '';

            if ($token == '') {
                return 'invalid';
            }
            // Empreinte du token.
            $tokenHash = hash('sha256', $token);

            // Vérification du cache (5 minutes).
            $sessionCheck = cache::byKey('Freebox_OS::SessionCheck');
            $checkedHash = is_object($sessionCheck) ? $sessionCheck->getValue('') : '';

            if ($checkedHash === $tokenHash) {
                return 'valid';
            }
            // Endpoint de vérification.
            $url = self::baseUrl() . '/api/' . $API_version . '/connection/';
            Free_API::log(Freebox_OS::$logCreate, 'debug', '[Session Check] URL : ' . $url);
            // Requête GET authentifiée avec com_http.
            $http = self::http($url);
            $http->setHeader(array(
                'Content-Type: application/json',
                'X-Fbx-App-Auth: ' . $token
            ));

            $content = $http->exec(15, 1);
            // Vérification du contenu reçu.
            if ($content === false || $content == '') {
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' KO  [Session Check] ' . (__('La réponse est vide', __FILE__)));
                return 'error';
            }
            // Décodage JSON.
            $result = json_decode($content, true);

            if (!is_array($result) || !isset($result['success'])) {
                Free_API::log(Freebox_OS::$logCreate, 'warning', ' KO  [Session Check] ' . (__('La réponse est invalide', __FILE__)));
                return 'error';
            }
            // SESSION_TOKEN valide.
            if ($result['success'] === true) {
                cache::set('Freebox_OS::SessionCheck', $tokenHash, 300);
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' OK  [Session Check] ' . (__('Le token est valide', __FILE__)));
                return 'valid';
            }

            // SESSION_TOKEN invalide.
            if (isset($result['error_code']) && $result['error_code'] === 'auth_required') {
                $sessionCheck = cache::byKey('Freebox_OS::SessionCheck');
                if (is_object($sessionCheck)) {
                    $sessionCheck->remove();
                }
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' KO  [Session Check] ' . (__('Le token est invalide', __FILE__)));
                return 'invalid';
            }
            // Autre erreur Freebox.
            Free_API::log(Freebox_OS::$logCreate, 'warning', '[Session Check] Échec : ' . ($result['error_code'] ?? '') . ' ' . ($result['msg'] ?? ''));

            return 'error';
        } catch (Exception $e) {
            Free_API::log(Freebox_OS::$logCreate, 'error', ' KO  [Session Check] : ' . $e->getMessage());
            return 'error';
        }
    }

    public function getFreeboxOpenSession()
    {
        try {
            $challenge = cache::byKey('Freebox_OS::Challenge');
            if (!is_object($challenge) || $challenge->getValue('') == '') {
                if ($this->getFreeboxPassword() === false)
                    return false;
                $challenge = cache::byKey('Freebox_OS::Challenge');
            }
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle, mise en place d\'une version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/session/';
            $http = self::http($_URL);
            $http->setPost(json_encode(array(
                'app_id' => $this->app_id,
                'app_version' =>  $API_version, // Ajout suivant fonction session Free homebridge
                'password' => hash_hmac('sha1', $challenge->getValue(''), $this->app_token)
            )));
            $json = $http->exec(30, 2);
            Free_API::log(Freebox_OS::$logCreate, 'debug', ' OK  [Freebox Open Session]');
            $result = json_decode($json, true);

            if (!is_array($result) || empty($result['success']) || empty($result['result']['session_token'])) {
                $this->ErrorLoop++;
                $this->close_session();
                if ($this->ErrorLoop < 5) {
                    return $this->getFreeboxOpenSession();
                }
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' KO  [Freebox État Session]');
                return false;
            }
            $this->ErrorLoop = 0;
            cache::set('Freebox_OS::SessionToken', $result['result']['session_token'], 0);
            self::savePermissions($result);
            Free_API::log(Freebox_OS::$logCreate, 'debug', ' OK  [Freebox État Session]');
            return true;
        } catch (Exception $e) {
            Free_API::log(Freebox_OS::$logCreate, 'error', '[Freebox Open Session] : ' . $e->getCode());
            return false;
        }
    }

    /**
     * Droits de l'application (permissions de la réponse login/session) mémorisés dans FREEBOX_RIGHTS :
     * tableau droit => 1 (accordé) ou 0 (refusé), lu à l'appairage (étape Droits) et à chaque ouverture de session.
     * Utilisé par la recherche des équipements (ex. contacts du Téléphone) et par les infos Community.
     */
    public static function savePermissions($_result)
    {
        if (!is_array($_result) || empty($_result['success']) || !isset($_result['result']['permissions']) || !is_array($_result['result']['permissions'])) {
            return;
        }
        $rights = array();
        foreach ($_result['result']['permissions'] as $right => $granted) {
            $rights[(string) $right] = ($granted === true) ? 1 : 0;
        }
        ksort($rights);
        $old = config::byKey('FREEBOX_RIGHTS', 'Freebox_OS', array());
        if (!is_array($old) || $old != $rights) {
            config::save('FREEBOX_RIGHTS', $rights, 'Freebox_OS');
            Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Droits de l\'application mis à jour', __FILE__) . ' : ' . self::rightsText($rights, true));
        }
    }

    /**
     * Droit $_right de l'application : true (accordé), false (refusé) ou null (inconnu : droits jamais lus).
     */
    public static function hasRight($_right)
    {
        $rights = config::byKey('FREEBOX_RIGHTS', 'Freebox_OS', array());
        if (!is_array($rights) || !isset($rights[$_right])) {
            return null;
        }
        return $rights[$_right] == 1;
    }

    /**
     * Recherche des équipements : false si le droit $_right est refusé à l'application (droit inconnu : création autorisée, comme avant),
     * avec un avertissement dans le log $_log ($_name : équipement ou commandes non créés).
     */
    public static function rightAllowsCreate($_right, $_name, $_log = null)
    {
        if (self::hasRight($_right) !== false) {
            return true;
        }
        Free_API::log(($_log !== null) ? $_log : Freebox_OS::$logCreate, 'warning', '| :fg-warning:───▶︎ ' . $_name . ' ───▶︎ ' . __('Pas de création', __FILE__) . ':/fg: : ' . __('droit de l\'application non accordé dans Freebox OS', __FILE__) . ' (' . $_right . ')');
        return false;
    }

    /**
     * OK (vert) / NOK (rouge) pour les logs : donnée sensible remplacée par son seul état
     */
    // Données sensibles dans les logs (réponses de la box, paramètres des requêtes, messages du WebSocket) : masquées avant l'écriture, par maskLog
    //    - secrets (mots de passe, clés, tokens, challenge, ports d'accès à distance) : ***
    //    - adresse MAC : 3 premiers octets gardés (fabricant) ; IPv4 locale : 3 premiers nombres ; IPv4 publique : x.x.x.x ; IPv6 : premier groupe seulement
    //    - domaine d'accès à distance (xxx.fbxos.fr) ; numéros de série, uid, identifiants, numéros de téléphone : 3 premiers caractères (maskText)
    //    - nom du réseau Wifi (SSID) : *** partout, y compris dans les noms de commandes (ex. "WPS (nom du réseau)")
    //    - VPN (serveurs, connexions, client) : OK / NOK seulement
    // VM : cloudinit_userdata contient les clés SSH et la configuration des utilisateurs
    const MASK_SECRET_KEYS = array('password', 'passwd', 'pass', 'key', 'psk', 'token', 'app_token', 'session_token', 'challenge', 'password_salt', 'secret', 'private_key', 'https_port', 'remote_access_port', 'api_port', 'cloudinit_userdata');
    // Numéros de série des appareils du réseau (upnp serialNumber), identifiants, numéros de téléphone
    const MASK_TEXT_KEYS = array('api_domain', 'remote_domain', 'serial', 'serial_number', 'serialnumber', 'sfp_serial', 'uid', 'login', 'login_name', 'logon_user', 'user', 'username', 'phone_number', 'caller_number');
    // Clés masquées en plus pour certaines requêtes : noms des profils du contrôle parental, journal d'appels et contacts (noms, numéros),
    // ports ouverts depuis Internet (fw/incoming : accès à distance http / https, FTP, VPN...) ; clé précédée de ! = *** (sinon 3 premiers caractères)
    const MASK_URL_KEYS = array('profile' => array('name'), 'network_control' => array('profile_name'), 'call/log' => array('name', 'number'), 'contact' => array('display_name', 'first_name', 'last_name', 'company', 'number', 'notes', 'birthday'), 'number' => array('number'), 'fw/incoming' => array('!in_port'), 'ftp/config' => array('!port_ctrl', '!port_data'));

    // Log du plugin : toutes les lignes passent par ici (remplace log::add) pour masquer les données sensibles (maskString : MAC, IP, domaine d'accès à distance)
    // Masquage fait seulement si la ligne est écrite (niveau du log), pour ne rien coûter en temps normal
    public static function log($_log, $_level, $_message)
    {
        $levels = array('debug' => 100, 'info' => 200, 'notice' => 250, 'warning' => 300, 'error' => 400, 'alert' => 500);
        if (($levels[strtolower((string) $_level)] ?? 400) < log::getLogLevel($_log)) {
            return;
        }
        log::add($_log, $_level, self::maskString((string) $_message));
    }
    public static function maskLog($_data, $_url = '')
    {
        if (!is_array($_data)) {
            $decoded = json_decode((string) $_data, true);
            if (!is_array($decoded)) {
                return self::maskString((string) $_data);
            }
            $_data = $decoded;
        }
        $url = '/' . ltrim((string) $_url, '/');
        if (preg_match('#/vpn(_client)?/#', $url)) {
            return self::okNok(!empty($_data['success'])) . ' (' . __('VPN : contenu masqué', __FILE__) . ')';
        }
        $extraKeys = array();
        foreach (self::MASK_URL_KEYS as $path => $keys) {
            if (preg_match('#/' . preg_quote($path, '#') . '(/|$|\?)#', $url)) {
                $extraKeys = array_merge($extraKeys, $keys);
            }
        }
        return json_encode(self::maskValue($_data, '', $extraKeys), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    private static function maskValue($_value, $_key, $_extraKeys)
    {
        if (is_array($_value)) {
            foreach ($_value as $key => $value) {
                // Liste (clé numérique) : règle de la clé parente
                $_value[$key] = self::maskValue($value, is_string($key) ? strtolower($key) : $_key, $_extraKeys);
            }
            return $_value;
        }
        if ($_value === null || is_bool($_value) || $_value === '') {
            return $_value;
        }
        if (in_array($_key, self::MASK_SECRET_KEYS, true) || in_array('!' . $_key, $_extraKeys, true) || preg_match('/(password|passwd|token|secret|_key$)/', $_key)) {
            return '***';
        }
        // Nom du réseau Wifi : toute clé "ssid" ou "xxx_ssid" (ex. custom_key_ssid = réseau invité), retenu pour être masqué aussi dans les autres lignes du log
        if (preg_match('/(^|_)ssid$/', $_key)) {
            self::addSsid($_value);
            return '***';
        }
        if (in_array($_key, self::MASK_TEXT_KEYS, true) || in_array($_key, $_extraKeys, true)) {
            return self::maskText($_value);
        }
        return is_string($_value) ? self::maskString($_value) : $_value;
    }
    // Texte libre (URL, message, valeur) : adresses MAC, IP et domaine d'accès à distance masqués
    public static function maskString($_text)
    {
        $_text = (string) $_text;
        // Noms des réseaux Wifi déjà vus (réponses de la box) : *** partout (ex. nom de commande "WPS (nom du réseau)")
        foreach (self::ssidList() as $ssid) {
            $_text = str_replace($ssid, '***', $_text);
        }
        // Valeur IPv6 entière (préfixe /xx gardé)
        $parts = explode('/', $_text, 2);
        if (strpos($parts[0], ':') !== false && filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return strtok($parts[0], ':') . ':****' . (isset($parts[1]) ? '/' . $parts[1] : '');
        }
        // Domaines d'accès à distance : xxx.fbxos.fr (API), xxx.freeboxos.fr (accès à distance, FTP)
        $_text = preg_replace('/\b[a-z0-9-]+\.(fbxos|freeboxos)\.fr(:\d+)?/i', '***.$1.fr', $_text);
        // IPv6 dans un texte (ex. services mdns "2a01:...%17:443 (tcp)") : premier groupe seulement ; MAC et heures (3 groupes) non valides en IPv6
        // Pas collée à une lettre : "core::badge" ou "core::button" (templates de widget) ne sont pas des adresses
        $_text = preg_replace_callback('/(?<![0-9A-Za-z_:])[0-9A-Fa-f]{0,4}(?::[0-9A-Fa-f]{0,4}){2,7}(?![0-9A-Za-z_])/', function ($_match) {
            // Au moins 2 groupes non vides : "::" seul (ex. balise de couleur "::/fg:" du log) n'est pas une adresse à masquer
            if (count(array_filter(explode(':', $_match[0]), 'strlen')) < 2 || !filter_var($_match[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return $_match[0];
            }
            return strtok($_match[0], ':') . ':****';
        }, $_text);
        $_text = preg_replace('/\b([0-9A-Fa-f]{2}([:-])[0-9A-Fa-f]{2}\2[0-9A-Fa-f]{2})\2[0-9A-Fa-f]{2}\2[0-9A-Fa-f]{2}\2[0-9A-Fa-f]{2}\b/', '$1$2**$2**$2**', $_text);
        // Adresse MAC sans séparateur dans un nom (12 caractères, ex. "HueSyncBox-C4299604190A", "9009d048ccb1") ou identifiant EUI-64 dérivé (16 caractères, ex. "Miele-001D63FFFEC7D09C") :
        // 6 premiers caractères gardés (fabricant), chiffres et lettres obligatoires
        $_text = preg_replace_callback('/(?<![0-9A-Za-z])([0-9A-Fa-f]{6})([0-9A-Fa-f]{6}|[0-9A-Fa-f]{10})(?![0-9A-Za-z])/', function ($_match) {
            if (!preg_match('/[0-9]/', $_match[0]) || !preg_match('/[A-Fa-f]/', $_match[0])) {
                return $_match[0];
            }
            return $_match[1] . str_repeat('*', strlen($_match[2]));
        }, $_text);
        // Numéro de la ligne dans l'identifiant d'un message vocal (ex. 20261225_211719_r0399079823.au) : 3 premiers chiffres puis *
        $_text = preg_replace_callback('/(\d{8}_\d{6}_r)(0[1-9]\d{8})(?=\.au)/', function ($_match) {
            return $_match[1] . self::maskText($_match[2]);
        }, $_text);
        // Numéros de téléphone (journal d'appels, messages vocaux, contacts) : 3 premiers caractères puis *
        // international (+33662249149) ; national à 10 chiffres commençant par 0, avec ou sans espaces / points (0662249149, 06 62 24 91 49) : avant les IPv4
        $_text = preg_replace_callback('/(?<![0-9A-Za-z+])(\+\d{8,15}|0[1-9](?:[ .]?\d{2}){4})(?![0-9])/', function ($_match) {
            return self::maskText($_match[1]);
        }, $_text);
        return preg_replace_callback('/\b(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})\b/', function ($_match) {
            if (!filter_var($_match[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || in_array($_match[1], array('0', '127', '255'), true)) {
                return $_match[0]; // masques de sous-réseau, adresses standards
            }
            if (!filter_var($_match[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $_match[1] . '.' . $_match[2] . '.' . $_match[3] . '.x'; // IP locale
            }
            return 'x.x.x.x'; // IP publique
        }, $_text);
    }
    // Noms des réseaux Wifi à masquer dans les logs : lus une fois par processus dans le cache, complétés à chaque SSID reçu de la box
    private static $ssids = null;
    private static function ssidList()
    {
        if (self::$ssids === null) {
            $list = cache::byKey('Freebox_OS::ssids')->getValue(array());
            self::$ssids = is_array($list) ? $list : array();
        }
        return self::$ssids;
    }
    // SSID retenu (4 caractères minimum : un nom trop court masquerait des mots ordinaires du log)
    public static function addSsid($_ssid)
    {
        $_ssid = (string) $_ssid;
        if (mb_strlen($_ssid) < 4 || $_ssid === '***') {
            return;
        }
        $list = self::ssidList();
        if (!in_array($_ssid, $list, true)) {
            $list[] = $_ssid;
            // Nom le plus long d'abord ("Maison 5G" avant "Maison")
            usort($list, function ($_a, $_b) {
                return mb_strlen($_b) - mb_strlen($_a);
            });
            self::$ssids = $list;
            cache::set('Freebox_OS::ssids', $list);
        }
    }
    // Donnée sensible dans les logs : 3 premiers caractères puis * (même masque que l'oeil des widgets et des fenêtres)
    public static function maskText($_text)
    {
        $_text = (string) $_text;
        return mb_substr($_text, 0, 3) . str_repeat('*', max(mb_strlen($_text) - 3, 3));
    }
    public static function okNok($_ok)
    {
        return $_ok ? ':fg-success:OK:/fg:' : ':fg-danger:NOK:/fg:';
    }

    /**
     * Droits mémorisés en texte : "calls OK, contacts NOK..." (vide si jamais lus), en couleur (okNok) pour les logs si $_log.
     */
    public static function rightsText($_rights = null, $_log = false)
    {
        $rights = ($_rights === null) ? config::byKey('FREEBOX_RIGHTS', 'Freebox_OS', array()) : $_rights;
        if (!is_array($rights) || empty($rights)) {
            return '';
        }
        $text = array();
        foreach ($rights as $right => $granted) {
            $text[] = $right . ' ' . ($_log ? self::okNok($granted == 1) : ($granted == 1 ? 'OK' : 'NOK')); // couleurs seulement dans les logs (pas dans le texte pour le forum)
        }
        return implode(', ', $text);
    }

    public function getFreeboxOpenSessionData()
    {
        try {
            // Challenge toujours redemandé : celui en cache peut appartenir à la session du démon et ne plus être valable
            if ($this->getFreeboxPassword() === false) {
                return false;
            }
            $challenge = cache::byKey('Freebox_OS::Challenge');
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle, mise en place d\'une version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/session';
            $http = self::http($_URL);
            $http->setPost(json_encode(array(
                'app_id' => $this->app_id,
                'password' => hash_hmac('sha1', $challenge->getValue(''), $this->app_token)
            )));
            $json = $http->exec(30, 2);
            $result = json_decode($json, true);
            // Réponse non écrite (jeton de session, challenge) : état de la session et droits en OK / NOK
            Free_API::log(Freebox_OS::$logCreate, 'debug', '[get Freebox Open Session Data] : ' . self::okNok(is_array($result) && !empty($result['success'])) . ((is_array($result) && !empty($result['error_code'])) ? ' (' . $result['error_code'] . ')' : '') . ((is_array($result) && isset($result['result']['permissions'])) ? ' - ' . __('Droits', __FILE__) . ' : ' . self::rightsText(array_map(function ($_granted) {
                return ($_granted === true) ? 1 : 0;
            }, (array) $result['result']['permissions']), true) : ''));
            self::savePermissions($result);
            return $result;
        } catch (Exception $e) {
            Free_API::log(Freebox_OS::$logCreate, 'error', '[get Freebox Open Session Data] : ' . $e->getCode());
        }
    }

    public function fetch($api_url, $params = array(), $method = 'GET', $Type_log = false)
    {
        try {
            if (!is_array($Type_log)) {
                $Type_log = array();
            }
            // Vérification du SESSION_TOKEN.
            $sessionStatus = $this->checkSessionToken();
            if ($sessionStatus === 'error') {
                Free_API::log(Freebox_OS::$logCreate, 'error', ' KO  ' . '[Freebox Fetch] : ' . (__('Impossible de vérifier la session', __FILE__)));
                return false;
            }
            // Renouvellement si le token est invalide ou absent.
            if ($sessionStatus === 'invalid') {
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' KO  ' . (__('Le token est invalide', __FILE__)) . ' : ' .  (__('Renouvellement nécessaire', __FILE__)));
                $this->close_session();

                if ($this->getFreeboxOpenSession() === false) {
                    Free_API::log(Freebox_OS::$logCreate, 'error', ' KO  ' . (__('Impossible de renouveler le Token', __FILE__)));
                    return false;
                }

                $session_token = cache::byKey('Freebox_OS::SessionToken');
                $token = is_object($session_token) ? $session_token->getValue('') : '';
                if ($token == '') {
                    Free_API::log(Freebox_OS::$logCreate, 'error', ' KO  ' . '[Freebox Fetch] : ' . (__('Le Token est absent après renouvellement', __FILE__)));
                    return false;
                }

                cache::set('Freebox_OS::SessionCheck', hash('sha256', $token), 300);
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' OK  ' . (__('Le token a été renouvelé', __FILE__)));
            }
            // Récupération du token.
            $session_token = cache::byKey('Freebox_OS::SessionToken');
            $token = is_object($session_token) ? $session_token->getValue('') : '';
            if ($token == '') {
                Free_API::log(Freebox_OS::$logCreate, 'error', ' KO  ' . '[Freebox Fetch] : ' . (__('Le Token est introuvable', __FILE__)));
                return false;
            }

            $url = self::baseUrl() . $api_url;

            if (!isset($Type_log['log_request'])) {
                $Type_log['log_request'] = true;
            }

            // Log en Debug seulement : masquage (Free_API::maskLog) fait uniquement si le log est écrit
            $logDebug = (log::getLogLevel(Freebox_OS::$logCreate) <= 100);
            if ($Type_log['log_request'] != false && $logDebug) {
                // Adresse et paramètres masqués (Free_API::maskLog) : mots de passe, clés, adresses MAC et IP
                $params_log = empty($params) ? '' : self::maskLog($params, $api_url);
                $requetURL = '[Freebox Request Connexion] : ' . $method . ' ' . (__('sur l\'adresse', __FILE__)) . ' : ' . self::maskString($url) . $params_log;
                Free_API::log(Freebox_OS::$logCreate, 'debug', $requetURL);
            }

            // Requête via com_http (core Jeedom).
            $_timeout = 60;
            $http = self::http($url);
            $http->setHeader(array('Content-Type: application/json', 'X-Fbx-App-Auth: ' . $token));

            $curlopt = array(CURLOPT_CONNECTTIMEOUT => $_timeout);
            if ($method == 'POST') {
                $curlopt[CURLOPT_POST] = true;
            }
            if (in_array($method, array('DELETE', 'PUT', 'POST', 'GET'))) {
                $curlopt[CURLOPT_CUSTOMREQUEST] = $method;
            }
            if ($params) {
                $curlopt[CURLOPT_POSTFIELDS] = json_encode($params);
            }
            $http->setCURLOPT($curlopt + self::sslOptions());

            // Une seule tentative pour les écritures, pour éviter de rejouer une action.
            $maxRetry = ($method == 'GET') ? 2 : 1;
            try {
                $content = $http->exec($_timeout, $maxRetry);
            } catch (Exception $e) {
                // Message écrit dans les logs par l'appelant : adresse de la box (domaine d'accès à distance, IP) masquée
                return '[WARNING] ' . (__('Erreur de connexion cURL vers', __FILE__)) . ' ' .
                    self::maskString($this->serveur . $api_url . ' : ' . $e->getMessage());
            }

            if (!isset($Type_log['log_result'])) {
                $Type_log['log_result'] = true;
            }
            if ($Type_log['log_result'] != false && $logDebug) {
                Free_API::log(Freebox_OS::$logCreate, 'debug', '[Freebox Request Result] : ' . self::maskLog(str_replace(array("\r", "\n"), '', (string) $content), $api_url));
            }

            $result = json_decode($content, true);

            if (!is_array($result)) {
                return false;
            }

            if (isset($result['success']) && $result['success'] === false) {
                $errCode = isset($result['error_code']) ? $result['error_code'] : null;
                $msg = self::msg_box($errCode, isset($result['msg']) ? $result['msg'] : '', $api_url);
                // Téléphonie (journal d'appels, messagerie vocale, contacts) : erreurs en Debug, jamais dans le centre des messages
                if (self::isPhoneUrl($api_url)) {
                    $msg['log_level'] = 'Debug';
                }
                $log_level_color_start = '';
                $log_level_color_end = '';
                if ($msg['log_level'] === 'Debug') {
                    $log_level_color_start = ':fg-warning: ───▶︎ ';
                    $log_level_color_end = ':/fg:';
                }
                // Requête entre parenthèses (ex. api/v16/airmedia/receivers) et nom de l'équipement, pour retrouver la requête en erreur ; rien pour un cas normal (silent)
                if (empty($msg['silent'])) Free_API::log(Freebox_OS::$logCreate, $msg['log_level'], $log_level_color_start . self::maskString($msg['msg_box1']) . ' (' . self::maskString(ltrim($api_url, '/')) . ') ───▶︎ ' . $log_level_color_end . (($this->eqName !== '') ? $this->eqName . ' : ' : '') . (__('Code Erreur', __FILE__)) . ' = ' . $errCode);

                if ($msg['return_result'] === false) {
                    return false;
                } elseif ($msg['return_result'] == 'auth_required') {
                    // Invalidation du contrôle du token.
                    $sessionCheck = cache::byKey('Freebox_OS::SessionCheck');
                    if (is_object($sessionCheck)) {
                        $sessionCheck->remove();
                    }
                    $this->close_session();
                    if ($this->getFreeboxOpenSession() === false) {
                        Free_API::log(Freebox_OS::$logCreate, 'error', ' KO  ' . (__('Impossible de renouveler le Token', __FILE__)));
                        return false;
                    }
                    Free_API::log(Freebox_OS::$logCreate, $msg['log_level'], $msg['msg_box2'] . ' : ' . $errCode);
                    // La requête initiale n'est pas rejouée.
                    return 'auth_required';
                } elseif ($msg['return_result'] == 'result') {
                    if ($msg['error_code'] != null) {
                        return $msg['error_code'];
                    }
                    return $result;
                }
            }
            return $result;
        } catch (Exception $e) {
            Free_API::log(Freebox_OS::$logCreate, self::isPhoneUrl($api_url) ? 'debug' : 'error', '[Freebox Request] : ' . self::maskString($e->getMessage()));
            return false;
        }
    }

    // Requête de la téléphonie : journal d'appels et messagerie vocale (call/...), contacts (contact/...)
    private static function isPhoneUrl($_api_url)
    {
        return (bool) preg_match('#(^|/)(call|contact)/#', (string) $_api_url);
    }
    private static function msg_box($error_code, $msg = null, $api_url = null)
    {
        $api_url = (string) $api_url;
        $msg = trim((string) $msg);
        $log_level = 'Error';
        $rules = array(
            'not_found' => array(
                array('url' => array('/home/nodes/', '/home/tileset/'), 'text' => __('Pas d\'équipement domotique avec cet ID', __FILE__), 'level' => 'Error'),
                array('url' => array('/storage/'), 'text' => __('Pas de disque ou de partition avec cet ID', __FILE__), 'level' => 'Error'),
                array('text' => __('Pas d\'équipement avec cet ID', __FILE__), 'level' => 'Debug'),
            ),
            'exist' => array(
                array('url' => array('/wifi/mac_filter/'), 'text' => __('Impossible d’ajouter une entrée de filtrage MAC : Entrée déjà existante', __FILE__)),
            ),
            // AirMedia : envoi d'un média à un player
            'http' => array(
                array('url' => array('/airmedia/receivers/'), 'text' => __('Erreur AirMedia : la Freebox n\'a pas pu lire l\'URL. Elle doit pointer directement vers un fichier vidéo (ex. .mp4, .mov), pas vers une page web (ex. YouTube)', __FILE__)),
            ),
            'unimplemented' => array(
                array('url' => array('/airmedia/receivers/'), 'text' => __('Erreur AirMedia : ce player ne prend pas en charge ce type de média', __FILE__)),
            ),
            'unsupported_media' => array(
                array('url' => array('/airmedia/receivers/'), 'text' => __('Erreur AirMedia : ce player ne prend pas en charge le format de ce fichier', __FILE__)),
            ),
            'unauthorized' => array(
                array('url' => array('/airmedia/receivers/'), 'text' => __('Erreur AirMedia : ce player demande un mot de passe (mot de passe absent ou incorrect)', __FILE__)),
            ),
            // bad_target : code absent de la documentation de l'API (renvoyé par exemple pour une Apple TV)
            'bad_target' => array(
                array('url' => array('/airmedia/receivers/'), 'text' => __('Erreur AirMedia : ce player refuse l\'envoi de la Freebox. Voir la FAQ du plugin (AirMedia)', __FILE__)),
            ),
            'unknown_target' => array(
                array('url' => array('/airmedia/receivers/'), 'text' => __('Erreur AirMedia : player introuvable (éteint ou hors de portée)', __FILE__)),
            ),
            // internal : code absent de la documentation de l'API, renvoyé par la Freebox au hasard pour la liste des players AirMedia (log en debug)
            'internal' => array(
                array('url' => array('/airmedia/'), 'text' => __('Erreur AirMedia : erreur interne de la Freebox, players AirMedia indisponibles pour le moment', __FILE__), 'level' => 'Debug'),
            ),
            'auth_required' => array(
                'text'   => __('[Redémarrage session à cause de l\'erreur]', __FILE__),
                'text2'  => __('[Redémarrage session terminée à cause de l\'erreur]', __FILE__),
                'return' => 'auth_required',
                'level'  => 'Debug',
            ),
            'nosta' => array(
                array(
                    'url' => array('/freeplug/'),
                    'text' => __('Pas de Freeplug avec cet identifiant', __FILE__),
                    'level'  => 'Debug'
                ),
            ),
            'no_such_vm' => array(
                'text'   => __('Erreur VM : La VM n\'existe pas ou l\'application n\'est pas compatible avec la box', __FILE__),
                'return' => 'result',
            ),
            'nohost' => array(
                'text'   => __('Pas d\'appareil connecté avec cette adresse MAC', __FILE__),
                'level'  => 'Debug',
            ),
            'nodev' => array(
                array(
                    'url'  => array('/lan/browser/'),
                    'text' => __('Interface réseau : Interface invalide ou adresse MAC introuvable', __FILE__),
                ),
                array(
                    'text' => __('Erreur de la modification de l\'hôte', __FILE__),
                ),
            ),
            'inval' => array(
                array('url' => array('/lan/browser/'), 'text' => __('Modification réseau : Paramètre invalide', __FILE__)),
                array('text' => __('Erreur de la modification de l\'hôte', __FILE__)),
            ),
            'service_down' => array(
                'text'   => __('Pas d\'accès à internet', __FILE__),
                'level'  => 'Debug',
                'return' => 'result',
            ),
            'internal_error' => array(
                array(
                    'url'   => array('/lan/browser/pub', 'lan/browser/wifiguest', '/dhcp/static_lease'),
                    'text'  => __('Erreur interne de la Freebox sur la partie Network, il est conseillé de la redémarrer.', __FILE__),
                    'level' => 'Debug',
                ),
                array(
                    'url'   => array('/call/voicemail'),
                    'text'  => __('Messagerie vocale indisponible sur la Freebox (aucun message ou messagerie non activée)', __FILE__),
                    'level' => 'Debug',
                    'return' => 'result', // "internal_error" renvoyé à Free_Refresh::refresh_phone : valeurs conservées
                    'silent' => true, // pas de ligne d'erreur : Free_Refresh::refresh_phone écrit seulement "Messagerie vocale momentanément indisponible"
                ),
                array(
                    'text'  => __('Erreur interne de la Freebox', __FILE__),
                    'level' => 'Debug',
                ),
            ),
            'noent' => array(
                array(
                    'url'   => array('/dhcp/static_lease/'),
                    'text'  => __('Modification réseau : Impossible de récupérer la liste des baux statiques DHCP : Pas d\'entrée avec cet identifiant', __FILE__),
                    'level' => 'Error',
                ),
                array(
                    'url'   => array('/connection/aggregation', '/connection/lte/aggregation'),
                    'text'  => __('Aucun module 4G détecté', __FILE__),
                    'level' => 'Debug',
                ),
                array(
                    'url'   => array('/network_control/'),
                    'text'  => __('Pas de contrôle parental existant avec ce profil', __FILE__),
                    'level' => 'Debug',
                ),
                array(
                    'text'  => __('ID invalide ou ID de règle invalide', __FILE__),
                    'level' => 'Debug',
                ),
            ),
            // Fonction absente sur ce modèle de box (ex. bandeau LED sur une box sans bandeau)
            'notsupp' => array(
                array(
                    'text'  => __('Fonction non supportée par cette Freebox', __FILE__),
                    'level' => 'Debug',
                ),
            ),
            'invalid_api_version' => array(
                array(
                    'url'    => array('/player/'),
                    'text'   => __('La version de l\'API n\'est pas compatible', __FILE__),
                    'level'  => 'Debug',
                    'return' => 'result',
                    'log'    => __('Annulation du message d\'erreur pour le Player avec la version de l\'API', __FILE__),
                ),
                array(
                    'text'   => __('La version de l\'API n\'est pas compatible', __FILE__),
                    'return' => 'result',
                ),
            ),
            'insufficient_rights' => array(
                // Contacts : droit facultatif, erreur renvoyée à l'appelant (fenêtre et widget Téléphone) sans message d'erreur à chaque actualisation
                array(
                    'url'    => array('/contact', '/number/'),
                    'text'   => __('Droit "Accès aux contacts" non accordé à l\'application dans Freebox OS', __FILE__),
                    'level'  => 'Debug',
                    'return' => 'result',
                ),
                array('text' => __('Erreur Autorisation : Les autorisations de votre application ne vous permettent pas d\'accéder à cette API', __FILE__)),
            ),
            'missing_right' => array('text' => __('Erreur Autorisation : Les autorisations de votre application ne vous permettent pas d\'accéder à cette API', __FILE__)),
            'denied_from_external_ip' => array('text' => __('Erreur Accès : Vous essayez d\'obtenir un Token d\'application depuis une adresse IP distante', __FILE__)),
            'new_apps_denied' => array('text' => __('Erreur Application : L\'application a été désactivée', __FILE__)),
            'apps_denied' => array('text' => __('Erreur Application : L\'accès à l\'API depuis les applications a été désactivé', __FILE__)),
            'invalid_token' => array('text' => __('Erreur : Le Token que vous essayez d\'utiliser est non valide ou a été révoqué', __FILE__)),
            'pending_token' => array('text' => __('Erreur : Le Token que vous essayez d\'utiliser n\'a pas encore été validé par l\'utilisateur', __FILE__)),
            'invalid_request' => array('text' => __('Requête non valide : Impossible d\'analyser JSON', __FILE__)),
            'ratelimited' => array('text' => __('Trop d\'erreurs d\'authentification ont été commises depuis votre adresse IP', __FILE__)),
        );
        $result = array(
            'msg_box1'      => ($msg !== '') ? $msg : __('[Message inconnu]', __FILE__),
            'msg_box2'      => null,
            'return_result' => false,
            'error_code'    => $error_code,
            'log_level'     => $log_level,
        );

        $entry = $rules[$error_code] ?? array();
        if (isset($entry['text'])) {
            $entry = array($entry);
        }

        foreach ($entry as $rule) {
            $urlOk = empty($rule['url']);
            foreach ($rule['url'] ?? array() as $needle) {
                if (strpos($api_url, $needle) !== false) {
                    $urlOk = true;
                    break;
                }
            }
            if ($urlOk) {
                $result['msg_box1']      = $rule['text'];
                $result['msg_box2']      = $rule['text2'] ?? null;
                $result['log_level']     = $rule['level'] ?? $result['log_level'];
                $result['return_result'] = $rule['return'] ?? false;
                $result['silent']        = !empty($rule['silent']);
                if (isset($rule['log'])) {
                    Free_API::log(Freebox_OS::$logCreate, 'debug', ':fg-warning: ───▶︎ ' . $rule['log'] . ':/fg: : ' . $api_url);
                }
                break;
            }
        }
        return $result;
    }

    public function close_session()
    {
        //Free_API::log(Freebox_OS::$logCreate, 'debug', ' OK  ' . (__('Fermeture de la session', __FILE__)));

        try {
            // Suppression du challenge.
            $Challenge = cache::byKey('Freebox_OS::Challenge');
            if (is_object($Challenge)) {
                $Challenge->remove();
            }
            // Suppression du cache de vérification du SESSION_TOKEN.
            $SessionCheck = cache::byKey('Freebox_OS::SessionCheck');
            if (is_object($SessionCheck)) {
                $SessionCheck->remove();
            }
            // Récupération du SESSION_TOKEN.
            $session_token = cache::byKey('Freebox_OS::SessionToken');
            if (!is_object($session_token) || $session_token->getValue('') == '') {
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' OK  ' . __('Aucune session à fermer', __FILE__));
                return;
            }
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle, mise en place d\'une version provisoire', __FILE__)) . ' : ' . $API_version);
            }
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/logout/';
            $http = self::http($_URL);
            $http->setHeader(array(
                'Content-Type: application/json',
                'X-Fbx-App-Auth: ' . $session_token->getValue('')
            ));
            $http->setPost(array());
            $json = $http->exec(5, 1);

            $result = json_decode($json, true);
            // Log de la réponse brute de la Freebox (" OK  " devant si la fermeture est confirmée)
            Free_API::log(Freebox_OS::$logCreate, 'debug', ((isset($result['success']) && $result['success'] === true) ? ' OK  ' : '') . '[Freebox Close Session] : ' . $json);
            // Analyse du résultat de la fermeture.
            if (isset($result['success']) && $result['success'] === true) {
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' OK  ' . __('La session avec la FREEBOX est correctement fermée', __FILE__));
            } elseif (isset($result['error_code']) && $result['error_code'] === 'invalid_session') {
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' OK  ' . __('La session avec la FREEBOX est déjà fermée ou invalide', __FILE__));
            } else {
                Free_API::log(Freebox_OS::$logCreate, 'warning', ' KO  ' . __('La fermeture de la session Freebox n’a pas été confirmée', __FILE__));
            }
            // Suppression du SESSION_TOKEN.
            $SessionToken = cache::byKey('Freebox_OS::SessionToken');
            if (is_object($SessionToken)) {
                $SessionToken->remove();
            }
            return $json;
        } catch (Exception $e) {
            Free_API::log(Freebox_OS::$logCreate, 'debug', '[Freebox Close Session] : ' . $e->getCode() . ' ' . (__('ou session déjà fermée', __FILE__)));
        }
    }

    public function PortForwarding($id, $fonction = "GET", $active = null, $Mac = null, $fields = null, $lan_ip = null)
    {
        $id = strtoupper(str_replace("ether-", "", $id));
        Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('Lecture des ports', __FILE__)) . ' : ' . (__('Adresse Mac', __FILE__)) . ' : ' . $Mac . ' - ' . (__('fonction', __FILE__)) . ' ' . $fonction . ' - ' . (__('action', __FILE__)) . ' ' . $active);

        if ($fonction == "GET") {
            // Liste des redirections (requête commune universal_get)
            $PortForwarding = $this->universal_get('universalAPI', null, null, 'fw/redir/', true, true, true);
            // Erreur ou retour inattendu (false, chaîne d'erreur, 'service_down'...)
            if (!is_array($PortForwarding)) {
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('Aucune donnée', __FILE__)));
                return false;
            }
            $result = array();
            $ports = (isset($PortForwarding['result']) && is_array($PortForwarding['result'])) ? $PortForwarding['result'] : array();
            $hostIp = null; // IPv4 de l'hôte connue de la Freebox (host.l3connectivities)
            foreach ($ports as $value) {
                // Redirection de l'appareil : même adresse MAC (sans tenir compte de la casse) ou même IP de destination
                $sameMac = strcasecmp((string) ($value['host']['l2ident']['id'] ?? ''), (string) $Mac) === 0;
                $sameIp = ($lan_ip != null && ($value['lan_ip'] ?? null) === $lan_ip);
                if ($sameMac || $sameIp) {
                    if ($hostIp === null) {
                        foreach (($value['host']['l3connectivities'] ?? array()) as $l3) {
                            if (($l3['af'] ?? '') === 'ipv4' && !empty($l3['addr'])) {
                                $hostIp = $l3['addr'];
                                break;
                            }
                        }
                    }
                    $enabled = "0";
                    if (($value['enabled'] ?? false) == true) $enabled = "1";
                    array_push($result, array(
                        'id' => $value['id'] ?? null,
                        'enabled' => $enabled,
                        'src_ip' => $value['src_ip'] ?? null,
                        'wan_port_start' => $value['wan_port_start'] ?? null,
                        'wan_port_end' => $value['wan_port_end'] ?? null,
                        'ip_proto' => $value['ip_proto'] ?? null,
                        'lan_ip' => $value['lan_ip'] ?? null,
                        'lan_port' => $value['lan_port'] ?? null,
                        'comment' => $value['comment'] ?? null,
                        'label' => Free_Refresh::redirLabel($value) // nom de la redirection dans les commandes "Activer / Désactiver redirection de port"
                    ));
                }
            }
            Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Redirections de ports', __FILE__) . ' : ' . count($result) . ' / ' . count($ports) . ' (MAC : ' . self::maskString($Mac) . ' - IP : ' . self::maskString($lan_ip ?: $hostIp) . ')');
            return $result;
        } elseif ($fonction == "PUT") {
            if ($active == 1 || $active == 0) {
                // $fields : autres champs à modifier (comment, lan_port, wan_port_start, wan_port_end, lan_ip, ip_proto, src_ip)
                $params = array("enabled" => ($active == 1));
                if (is_array($fields)) {
                    $params = $params + $fields;
                }
                // universal_put renvoie le champ "success" de la réponse
                return $this->universal_put(null, 'universal_put', $id, null, 'fw/redir/', 'PUT', $params) === true;
            } elseif ($active == 3) {
                return $this->universal_put(null, 'universal_put', $id, null, 'fw/redir/', 'DELETE', null) === true;
            }
        } elseif ($fonction == "POST") {
            // Création d'une redirection, $fields : enabled, comment, lan_port, wan_port_start, wan_port_end, lan_ip, ip_proto, src_ip
            return $this->universal_put(null, 'universal_put', null, null, 'fw/redir/', 'POST', $fields) === true;
        }
        return false;
    }
    /**
     * Connexions entrantes de la box (fw/incoming/) : GET = liste des services (id, enabled, active, type, in_port, readonly...) ou false si la box ne répond pas ;
     * PUT = service $_id activé ou désactivé ($_enabled), retourne true si la box accepte.
     */
    public function incoming($_method = 'GET', $_id = null, $_enabled = null)
    {
        if ($_method == 'GET') {
            $result = $this->universal_get('universalAPI', null, null, 'fw/incoming/', true, true, true);
            if (!is_array($result) || empty($result['success'])) {
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Connexions entrantes', __FILE__) . ' : ' . __('Aucune donnée', __FILE__));
                return false;
            }
            return (isset($result['result']) && is_array($result['result'])) ? $result['result'] : array();
        }
        Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Connexions entrantes', __FILE__) . ' : ' . $_id . ' ───▶︎ ' . ($_enabled ? 1 : 0));
        return $this->universal_put(null, 'universal_put', $_id, null, 'fw/incoming/', 'PUT', array('enabled' => (bool) $_enabled)) === true;
    }
    /**
     * Contacts de la Freebox (API contact, droit "contacts" de l'application, facultatif).
     * GET : liste des contacts (array, numéros compris), 'insufficient_rights' si le droit manque, false si la box ne répond pas.
     * POST : création ($_data : first_name, last_name, company, number, type), retourne l'id du contact, ou un message d'erreur (texte).
     * DELETE : suppression du contact $_data (id), retourne true si la box accepte.
     * Résultats jamais écrits dans le log (photos en base64 et données personnelles).
     */
    public function contacts($_method = 'GET', $_data = null)
    {
        $api = '/api/' . $this->API_version . '/';
        $noResult = array('log_request' => true, 'log_result' => false);
        if ($_method == 'GET') {
            $result = $this->fetch($api . 'contact/?limit=-1', null, 'GET', $noResult);
            if ($result === 'insufficient_rights' || $result === 'missing_right') {
                return 'insufficient_rights';
            }
            if (!is_array($result) || empty($result['success'])) {
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Contacts', __FILE__) . ' : ' . __('Aucune donnée', __FILE__));
                return false;
            }
            return (isset($result['result']) && is_array($result['result'])) ? $result['result'] : array();
        }
        if ($_method == 'DELETE') {
            Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Contacts', __FILE__) . ' : ' . __('suppression du contact', __FILE__) . ' ' . (int) $_data);
            $result = $this->fetch($api . 'contact/' . (int) $_data, null, 'DELETE', $noResult);
            return is_array($result) && !empty($result['success']);
        }
        // Création : contact puis son numéro
        $first = trim((string) ($_data['first_name'] ?? ''));
        $last = trim((string) ($_data['last_name'] ?? ''));
        $company = trim((string) ($_data['company'] ?? ''));
        $display = trim($first . ' ' . $last);
        if ($display === '') {
            $display = $company;
        }
        Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Contacts', __FILE__) . ' : ' . __('création du contact', __FILE__));
        $result = $this->fetch($api . 'contact/', array('display_name' => $display, 'first_name' => $first, 'last_name' => $last, 'company' => $company), 'POST', $noResult);
        if ($result === 'insufficient_rights' || $result === 'missing_right') {
            return __('Droit "Accès aux contacts" non accordé à l\'application dans Freebox OS', __FILE__);
        }
        if (!is_array($result) || empty($result['success']) || !isset($result['result']['id'])) {
            return __('La Freebox a refusé la création du contact', __FILE__) . ' (' . __('voir le log du plugin', __FILE__) . ')';
        }
        $id = (int) $result['result']['id'];
        $number = trim((string) ($_data['number'] ?? ''));
        if ($number !== '') {
            $type = in_array($_data['type'] ?? '', array('fixed', 'mobile', 'work', 'fax', 'other'), true) ? $_data['type'] : 'mobile';
            $result = $this->fetch($api . 'number/', array('contact_id' => $id, 'number' => $number, 'type' => $type, 'is_default' => true), 'POST', $noResult);
            if (!is_array($result) || empty($result['success'])) {
                return __('Contact créé, mais la Freebox a refusé le numéro', __FILE__) . ' (' . __('voir le log du plugin', __FILE__) . ')';
            }
        }
        return $id;
    }
    /**
     * DMZ de la box (fw/dmz/) : GET = array('enabled' => bool, 'ip' => texte) ou false si la box ne répond pas ;
     * PUT = activation ($_enabled true + $_ip) ou désactivation ($_enabled false, IP gardée), retourne true si la box accepte.
     */
    public function DMZ($_method = 'GET', $_enabled = null, $_ip = null)
    {
        if ($_method == 'GET') {
            $result = $this->universal_get('universalAPI', null, null, 'fw/dmz/', true, true, true);
            if (!is_array($result) || empty($result['success'])) {
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ DMZ : ' . __('Aucune donnée', __FILE__));
                return false;
            }
            $dmz = (isset($result['result']) && is_array($result['result'])) ? $result['result'] : array();
            return array('enabled' => !empty($dmz['enabled']), 'ip' => (string) ($dmz['ip'] ?? ''));
        }
        $params = array('enabled' => (bool) $_enabled);
        if ($_ip !== null && $_ip !== '') {
            $params['ip'] = $_ip;
        }
        Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ DMZ : ' . ($_enabled ? __('activation', __FILE__) . ' ───▶︎ ' . $_ip : __('désactivation', __FILE__)));
        return $this->universal_put(null, 'universal_put', null, null, 'fw/dmz/', 'PUT', $params) === true;
    }
    /**
     * Relais d'un fichier du disque de la Freebox ($_path : chemin en base64, API dl) vers le client de la requête en cours (player AirMedia).
     * Requête partielle (Range) transmise à la Freebox pour l'avance rapide, en-têtes utiles et contenu renvoyés au fil de la lecture.
     */
    public function stream_file($_path)
    {
        $status = $this->checkSessionToken();
        if ($status === 'error' || ($status === 'invalid' && $this->getFreeboxOpenSession() === false)) {
            return false;
        }
        $token = cache::byKey('Freebox_OS::SessionToken')->getValue('');
        if ($token == '') {
            return false;
        }
        $headers = array('X-Fbx-App-Auth: ' . $token);
        if (!empty($_SERVER['HTTP_RANGE'])) {
            $headers[] = 'Range: ' . $_SERVER['HTTP_RANGE'];
        }
        $curl = curl_init(self::baseUrl() . '/api/' . $this->API_version . '/dl/' . $_path);
        curl_setopt_array($curl, self::sslOptions() + array(
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_NOBODY => (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD'),
            CURLOPT_HEADERFUNCTION => function ($_curl, $_line) {
                if (preg_match('#^HTTP/\S+\s+(\d+)#', $_line, $match)) {
                    http_response_code((int) $match[1]);
                } elseif (preg_match('/^(Content-Type|Content-Length|Content-Range|Accept-Ranges|Last-Modified):/i', $_line)) {
                    header(trim($_line));
                }
                return strlen($_line);
            },
            CURLOPT_WRITEFUNCTION => function ($_curl, $_data) {
                echo $_data;
                flush();
                return strlen($_data);
            },
        ));
        $result = curl_exec($curl);
        curl_close($curl);
        return $result !== false;
    }

    public function universal_get($update = 'wifi', $id = null, $boucle = 4, $update_type = 'config', $log_request = true, $log_result = true, $_onlyresult = false)
    {
        $API_version = $this->API_version;
        if ($API_version == null) {
            $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
            Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle, mise en place d\'une version provisoire', __FILE__)) . ' : ' . $API_version);
        }
        if ($id != null) {
            $id = '/' . $id;
        } else if ($update == 'tiles') {
            $id = '/all';
        }
        $config_log = null;
        switch ($update) {
            case 'network':
                $config = 'api/' . $API_version . '/' . $update_type;
                break;
            case 'universalAPI':
                // api_version est servi à la racine, sans préfixe api/vX
                $config = ($update_type == 'api_version') ? $update_type : 'api/' . $API_version . '/' . $update_type . $id;
                break;
            case 'network_ID':
                $config = 'api/' . $API_version . '/lan/browser/' . $update_type . $id;
                break;
            case 'tiles':
                $config = 'api/' . $API_version . '/home/tileset' . $id;
                $config_log = 'Traitement de la Mise à jour de l\'id ';
                break;
            default:
                Free_API::log(Freebox_OS::$logCreate, 'debug', ' KO  [universal_get] ' . __('Type de requête inconnu', __FILE__) . ' : ' . $update);
                return false;
        }
        $Type_log = array("log_request" => $log_request, "log_result" => $log_result);
        $result = $this->fetch('/' . $config, null, "GET", $Type_log);
        if ($result === 'auth_required') {
            // Session renouvelée par fetch : on relance une fois
            $result = $this->fetch('/' . $config, null, "GET", $Type_log);
        }
        if ($result === false || $result === 'service_down' || $result === 'no_such_vm' || $result === 'invalid_api_version' || $result === 'internal_error') {
            return $result;
        }
        if (isset($result['success'])) {
            if ($config_log != null && $id != null && $id != '/all' && $log_request == true) {
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎:fg-info: ' . $config_log . ' ::/fg: ' . $id);
            }
            if (!isset($result['result'])) {
                return null;
            }
            return ($_onlyresult == false) ? $result['result'] : $result;
        }
        // Réponse sans "success" : renvoyée telle quelle pour network_ID et api_version, sinon échec
        return ($update == "network_ID" || $update_type == "api_version") ? $result : false;
    }
    public function universal_put($parametre, $update = 'universal_put', $id = null, $nodeId = null, $_options = null, $_status_cmd = null, $_options_2 = null)
    {
        $API_version = $this->API_version;
        $fonction = "PUT";
        $config = null;
        $config_log = null;
        $cmd_config = null;
        if ($id != null) {
            $id = $id . '/';
        }
        $Type_log = array("log_request" => true, "log_result" => true);
        switch ($update) {
            case 'universalAPI':
                $config = 'api/' . $API_version . '/' . $_options_2;
                $cmd_config = $_options;
                break;
            case 'universal_put':
                // $_status_cmd : méthode HTTP (DELETE / PUT / device : avec l'id), sinon POST ; $_options_2 : données envoyées
                // Téléchargements sans id : modification appliquée à chaque téléchargement (ex. tout arrêter / tout reprendre avec status)
                if ($_options == 'downloads/' && $id == null && $_status_cmd == 'PUT') {
                    $list = $this->universal_get('universalAPI', null, null, 'downloads/');
                    if (!is_array($list)) {
                        return false; // erreur ou aucun téléchargement
                    }
                    $success = false;
                    foreach ($list as $download) {
                        if (isset($download['id'])) {
                            $success = $this->universal_put(null, 'universal_put', $download['id'], null, 'downloads/', 'PUT', $_options_2);
                        }
                    }
                    // Résultat de la dernière mise à jour
                    return ($success === true);
                }
                if ($_status_cmd == "DELETE" || $_status_cmd == "PUT" || $_status_cmd == "device") {
                    $config = 'api/' . $API_version . '/' . $_options . $id;
                    $fonction = $_status_cmd;
                } else {
                    $config = 'api/' . $API_version . '/' . $_options;
                    $fonction = "POST";
                }
                Free_API::log(Freebox_OS::$logCreate, 'debug', ':fg-info:───▶︎ ' . (__('Type de requête', __FILE__)) . ' ::/fg: ' . $fonction);
                $return = $this->fetch('/' . $config, $_options_2, $fonction, $Type_log);
                return (is_array($return) && isset($return['success'])) ? $return['success'] : $return;
            case 'set_tiles':
                $config = 'api/' . $API_version . '/home/endpoints/';
                $cmd_config = 'enabled';
                $config_log = (__('Mise à jour de', __FILE__)) . ' : ';
                break;
        }
        if ($config === null) {
            Free_API::log(Freebox_OS::$logCreate, 'debug', ' KO  [universal_put] ' . __('Type de requête inconnu', __FILE__) . ' : ' . $update);
            return false;
        }
        // Conversion des valeurs 0 / 1 en booléens attendus par la Freebox
        if (isset($parametre['value_type'])) {
            if ($parametre['value_type'] === 'bool' && $parametre['value'] === 1) {
                $parametre['value'] = 'true';
            } elseif ($parametre['value_type'] === 'bool' && $parametre['value'] === 0) {
                $parametre['value'] = 'false';
            }
        } elseif ($parametre == '0') {
            $parametre = false;
        } elseif ($parametre == '1') {
            $parametre = true;
        }
        if ($update == 'set_tiles') {
            $return = $this->fetch('/' . $config . $nodeId . '/' . $id, $parametre, "PUT", $Type_log);
        } else {
            if ($config_log != null) {
                Free_API::log(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . $config_log . ' ' . (__('avec la valeur', __FILE__)) . ' : ' . $parametre);
            }
            $requet = ($cmd_config != null) ? array($cmd_config => $parametre) : null;
            $return = $this->fetch('/' . $config . '/', $requet, $fonction, $Type_log);
            if ($return === false) {
                return false;
            }
            return $return;
        }
    }

}
