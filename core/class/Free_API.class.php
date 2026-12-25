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
            log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('Version API Non Défini Compatible avec la Freebox', __FILE__)) . ' : ' . $this->API_version);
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
            'api_domain' => '',
            'https_port' => '',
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
        log::add('Freebox_OS', 'debug', '[HTTPS] GET ' . $result['url'] . ' ───▶︎ ' . (($content === false) ? 'KO : ' . $error : 'HTTP ' . ($info['http_code'] ?? '') . ' (' . $result['time'] . ')'));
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
        $result['api_domain'] = (string) ($json['api_domain'] ?? '');
        $result['https_port'] = (string) ($json['https_port'] ?? '');
        $result['box_model'] = (string) ($json['box_model_name'] ?? ($json['box_model'] ?? ''));
        $result['success'] = true;
        return $result;
    }

    public function track_id() // Doit correspondre à la fonction "auth" de freeboxSession.js (homebridge freebox)
    {
        try {
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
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
            log::add(Freebox_OS::$logCreate, 'error', '[Freebox TrackId] : ' . $e->getCode());
        }
    }

    public function ask_track_authorization()
    {
        try {
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/authorize/';
            $http = self::http($_URL . $this->track_id);
            $result = $http->exec(30, 2);
            if (is_json($result)) {
                return json_decode($result, true);
            }
            return $result;
        } catch (Exception $e) {
            log::add(Freebox_OS::$logCreate, 'error', '[Freebox Autorisation] : ' . $e->getCode());
        }
    }

    public function getFreeboxPassword()
    {
        try {
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/';
            $http = self::http($_URL);
            $json = $http->exec(30, 2);
            log::add(Freebox_OS::$logCreate, 'debug', ' OK  [Freebox Password]');
            $json_connect = json_decode($json, true);
            if (!is_array($json_connect) || empty($json_connect['success']) || !isset($json_connect['result']['challenge'])) {
                return false;
            }
            cache::set('Freebox_OS::Challenge', $json_connect['result']['challenge'], 0);
            return true;
        } catch (Exception $e) {
            log::add(Freebox_OS::$logCreate, 'error', '[Freebox Password] : ' . $e->getCode());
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
            log::add(Freebox_OS::$logCreate, 'debug', '[Session Check] URL : ' . $url);
            // Requête GET authentifiée avec com_http.
            $http = self::http($url);
            $http->setHeader(array(
                'Content-Type: application/json',
                'X-Fbx-App-Auth: ' . $token
            ));

            $content = $http->exec(15, 1);
            // Vérification du contenu reçu.
            if ($content === false || $content == '') {
                log::add(Freebox_OS::$logCreate, 'debug', ' KO  [Session Check] ' . (__('La réponse est vide', __FILE__)));
                return 'error';
            }
            // Décodage JSON.
            $result = json_decode($content, true);

            if (!is_array($result) || !isset($result['success'])) {
                log::add(Freebox_OS::$logCreate, 'warning', ' KO  [Session Check] ' . (__('La réponse est invalide', __FILE__)) . ' : ' . $content);
                return 'error';
            }
            // SESSION_TOKEN valide.
            if ($result['success'] === true) {
                cache::set('Freebox_OS::SessionCheck', $tokenHash, 300);
                log::add(Freebox_OS::$logCreate, 'debug', ' OK  [Session Check] ' . (__('Le token est valide', __FILE__)));
                return 'valid';
            }

            // SESSION_TOKEN invalide.
            if (isset($result['error_code']) && $result['error_code'] === 'auth_required') {
                $sessionCheck = cache::byKey('Freebox_OS::SessionCheck');
                if (is_object($sessionCheck)) {
                    $sessionCheck->remove();
                }
                log::add(Freebox_OS::$logCreate, 'debug', ' KO  [Session Check] ' . (__('Le token est invalide', __FILE__)));
                return 'invalid';
            }
            // Autre erreur Freebox.
            log::add(Freebox_OS::$logCreate, 'warning', '[Session Check] Échec : ' . json_encode($result));

            return 'error';
        } catch (Exception $e) {
            log::add(Freebox_OS::$logCreate, 'error', ' KO  [Session Check] : ' . $e->getMessage());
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
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/session/';
            $http = self::http($_URL);
            $http->setPost(json_encode(array(
                'app_id' => $this->app_id,
                'app_version' =>  $API_version, // Ajout suivant fonction session Free homebridge
                'password' => hash_hmac('sha1', $challenge->getValue(''), $this->app_token)
            )));
            $json = $http->exec(30, 2);
            log::add(Freebox_OS::$logCreate, 'debug', ' OK  [Freebox Open Session]');
            $result = json_decode($json, true);

            if (!is_array($result) || empty($result['success']) || empty($result['result']['session_token'])) {
                $this->ErrorLoop++;
                $this->close_session();
                if ($this->ErrorLoop < 5) {
                    return $this->getFreeboxOpenSession();
                }
                log::add(Freebox_OS::$logCreate, 'debug', ' KO  [Freebox Etat Session]');
                return false;
            }
            $this->ErrorLoop = 0;
            cache::set('Freebox_OS::SessionToken', $result['result']['session_token'], 0);
            log::add(Freebox_OS::$logCreate, 'debug', ' OK  [Freebox Etat Session]');
            return true;
        } catch (Exception $e) {
            log::add(Freebox_OS::$logCreate, 'error', '[Freebox Open Session] : ' . $e->getCode());
            return false;
        }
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
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = self::baseUrl() . '/api/' . $API_version . '/login/session';
            $http = self::http($_URL);
            $http->setPost(json_encode(array(
                'app_id' => $this->app_id,
                'password' => hash_hmac('sha1', $challenge->getValue(''), $this->app_token)
            )));
            $json = $http->exec(30, 2);
            log::add(Freebox_OS::$logCreate, 'debug', '[get Freebox Open Session Data] : ' . $json);
            $result = json_decode($json, true);
            return $result;
        } catch (Exception $e) {
            log::add(Freebox_OS::$logCreate, 'error', '[get Freebox Open Session Data] : ' . $e->getCode());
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
                log::add(Freebox_OS::$logCreate, 'error', ' KO  ' . '[Freebox Fetch] : ' . (__('Impossible de vérifier la session', __FILE__)));
                return false;
            }
            // Renouvellement si le token est invalide ou absent.
            if ($sessionStatus === 'invalid') {
                log::add(Freebox_OS::$logCreate, 'debug', ' KO  ' . (__('Le token est invalide', __FILE__)) . ' : ' .  (__('Renouvellement nécessaire', __FILE__)));
                $this->close_session();

                if ($this->getFreeboxOpenSession() === false) {
                    log::add(Freebox_OS::$logCreate, 'error', ' KO  ' . (__('Impossible de renouveler le Token', __FILE__)));
                    return false;
                }

                $session_token = cache::byKey('Freebox_OS::SessionToken');
                $token = is_object($session_token) ? $session_token->getValue('') : '';
                if ($token == '') {
                    log::add(Freebox_OS::$logCreate, 'error', ' KO  ' . '[Freebox Fetch] : ' . (__('Le Token est absent après renouvellement', __FILE__)));
                    return false;
                }

                cache::set('Freebox_OS::SessionCheck', hash('sha256', $token), 300);
                log::add(Freebox_OS::$logCreate, 'debug', ' OK  ' . (__('Le token a été renouvelé', __FILE__)));
            }
            // Récupération du token.
            $session_token = cache::byKey('Freebox_OS::SessionToken');
            $token = is_object($session_token) ? $session_token->getValue('') : '';
            if ($token == '') {
                log::add(Freebox_OS::$logCreate, 'error', ' KO  ' . '[Freebox Fetch] : ' . (__('Le Token est introuvable', __FILE__)));
                return false;
            }

            $url = self::baseUrl() . $api_url;

            if (!isset($Type_log['log_request'])) {
                $Type_log['log_request'] = true;
            }

            if ($Type_log['log_request'] != false) {
                $params_log = empty($params) ? '' : json_encode($params);
                $requetURL = '[Freebox Request Connexion] : ' . $method . ' ' . (__('sur l\'adresse', __FILE__)) . ' : ' . $url . $params_log;
                log::add(Freebox_OS::$logCreate, 'debug', $requetURL);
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
                return '[WARNING] ' . (__('Erreur de connexion cURL vers', __FILE__)) . ' ' .
                    $this->serveur . $api_url . ' : ' . $e->getMessage();
            }

            if (!isset($Type_log['log_result'])) {
                $Type_log['log_result'] = true;
            }
            if ($Type_log['log_result'] != false) {
                log::add(Freebox_OS::$logCreate, 'debug', '[Freebox Request Result] : ' . str_replace(array("\r", "\n"), '', (string) $content));
            }

            $result = json_decode($content, true);

            if (!is_array($result)) {
                return false;
            }

            if (isset($result['success']) && $result['success'] === false) {
                $errCode = isset($result['error_code']) ? $result['error_code'] : null;
                $msg = self::msg_box($errCode, isset($result['msg']) ? $result['msg'] : '', $api_url);
                $log_level_color_start = '';
                $log_level_color_end = '';
                if ($msg['log_level'] === 'Debug') {
                    $log_level_color_start = ':fg-warning: ───▶︎ ';
                    $log_level_color_end = ':/fg:';
                }
                // Requête entre parenthèses (ex. api/v16/airmedia/receivers) et nom de l'équipement, pour retrouver la requête en erreur
                log::add(Freebox_OS::$logCreate, $msg['log_level'], $log_level_color_start . $msg['msg_box1'] . ' (' . ltrim($api_url, '/') . ') ───▶︎ ' . $log_level_color_end . (($this->eqName !== '') ? $this->eqName . ' : ' : '') . (__('Code Erreur', __FILE__)) . ' = ' . $errCode);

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
                        log::add(Freebox_OS::$logCreate, 'error', ' KO  ' . (__('Impossible de renouveler le Token', __FILE__)));
                        return false;
                    }
                    log::add(Freebox_OS::$logCreate, $msg['log_level'], $msg['msg_box2'] . ' : ' . $errCode);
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
            log::add(Freebox_OS::$logCreate, 'error', '[Freebox Request] : ' . $e->getMessage());
            return false;
        }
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
                'text2'  => __('[Redémarrage session Terminée à cause de l\'erreur]', __FILE__),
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
                    'url'   => array('/connection/aggregation'),
                    'text'  => __('Aucun module 4G détecté', __FILE__),
                    'level' => 'Debug',
                ),
                array(
                    'url'   => array('/network_control/'),
                    'text'  => __('Pas de contrôle de parental existant avec ce profil', __FILE__),
                    'level' => 'Debug',
                ),
                array(
                    'text'  => __('ID invalide ou ID de règle invalide', __FILE__),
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
            'insufficient_rights' => array('text' => __('Erreur Autorisation : Les autorisations de votre application ne vous permettent pas d\'accéder à cette API', __FILE__)),
            'missing_right' => array('text' => __('Erreur Autorisation : Les autorisations de votre application ne vous permettent pas d\'accéder à cette API', __FILE__)),
            'denied_from_external_ip' => array('text' => __('Erreur Accès : Vous essayez d\'obtenir un Token d\'application depuis une adresse IP distante', __FILE__)),
            'new_apps_denied' => array('text' => __('Erreur Application : L\'application a été désactivé', __FILE__)),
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
                if (isset($rule['log'])) {
                    log::add(Freebox_OS::$logCreate, 'debug', ':fg-warning: ───▶︎ ' . $rule['log'] . ':/fg: : ' . $api_url);
                }
                break;
            }
        }
        return $result;
    }

    public function close_session()
    {
        //log::add(Freebox_OS::$logCreate, 'debug', ' OK  ' . (__('Fermeture de la session', __FILE__)));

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
                log::add(Freebox_OS::$logCreate, 'debug', ' OK  ' . __('Aucune session à fermer', __FILE__));
                return;
            }
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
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
            log::add(Freebox_OS::$logCreate, 'debug', ((isset($result['success']) && $result['success'] === true) ? ' OK  ' : '') . '[Freebox Close Session] : ' . $json);
            // Analyse du résultat de la fermeture.
            if (isset($result['success']) && $result['success'] === true) {
                log::add(Freebox_OS::$logCreate, 'debug', ' OK  ' . __('La session avec la FREEBOX est correctement fermée', __FILE__));
            } elseif (isset($result['error_code']) && $result['error_code'] === 'invalid_session') {
                log::add(Freebox_OS::$logCreate, 'debug', ' OK  ' . __('La session avec la FREEBOX est déjà fermée ou invalide', __FILE__));
            } else {
                log::add(Freebox_OS::$logCreate, 'warning', ' KO  ' . __('La fermeture de la session Freebox n’a pas été confirmée', __FILE__));
            }
            // Suppression du SESSION_TOKEN.
            $SessionToken = cache::byKey('Freebox_OS::SessionToken');
            if (is_object($SessionToken)) {
                $SessionToken->remove();
            }
            return $json;
        } catch (Exception $e) {
            log::add(Freebox_OS::$logCreate, 'debug', '[Freebox Close Session] : ' . $e->getCode() . ' ' . (__('ou session déjà fermée', __FILE__)));
        }
    }

    public function PortForwarding($id, $fonction = "GET", $active = null, $Mac = null, $fields = null, $lan_ip = null)
    {
        $id = strtoupper(str_replace("ether-", "", $id));
        log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('Lecture des ports', __FILE__)) . ' : ' . (__('Adresse Mac', __FILE__)) . ' : ' . $Mac . ' - ' . (__('fonction', __FILE__)) . ' ' . $fonction . ' - ' . (__('action', __FILE__)) . ' ' . $active);

        if ($fonction == "GET") {
            // Liste des redirections (requête commune universal_get)
            $PortForwarding = $this->universal_get('universalAPI', null, null, 'fw/redir/', true, true, true);
            // Erreur ou retour inattendu (false, chaîne d'erreur, 'service_down'...)
            if (!is_array($PortForwarding)) {
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('Aucune donnée', __FILE__)));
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
            log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Redirections de ports', __FILE__) . ' : ' . count($result) . ' / ' . count($ports) . ' (MAC : ' . $Mac . ' - IP : ' . ($lan_ip ?: $hostIp) . ')');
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
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Connexions entrantes', __FILE__) . ' : ' . __('Aucune donnée', __FILE__));
                return false;
            }
            return (isset($result['result']) && is_array($result['result'])) ? $result['result'] : array();
        }
        log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . __('Connexions entrantes', __FILE__) . ' : ' . $_id . ' ───▶︎ ' . ($_enabled ? 1 : 0));
        return $this->universal_put(null, 'universal_put', $_id, null, 'fw/incoming/', 'PUT', array('enabled' => (bool) $_enabled)) === true;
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
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ DMZ : ' . __('Aucune donnée', __FILE__));
                return false;
            }
            $dmz = (isset($result['result']) && is_array($result['result'])) ? $result['result'] : array();
            return array('enabled' => !empty($dmz['enabled']), 'ip' => (string) ($dmz['ip'] ?? ''));
        }
        $params = array('enabled' => (bool) $_enabled);
        if ($_ip !== null && $_ip !== '') {
            $params['ip'] = $_ip;
        }
        log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ DMZ : ' . ($_enabled ? __('activation', __FILE__) . ' ───▶︎ ' . $_ip : __('désactivation', __FILE__)));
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
            log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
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
                log::add(Freebox_OS::$logCreate, 'debug', ' KO  [universal_get] ' . __('Type de requête inconnu', __FILE__) . ' : ' . $update);
                return false;
        }
        $Type_log = array("log_request" => $log_request, "log_result" => $log_result);
        $result = $this->fetch('/' . $config, null, "GET", $Type_log);
        if ($result === 'auth_required') {
            // Session renouvelée par fetch : on relance une fois
            $result = $this->fetch('/' . $config, null, "GET", $Type_log);
        }
        if ($result === false || $result === 'service_down' || $result === 'no_such_vm' || $result === 'invalid_api_version') {
            return $result;
        }
        if (isset($result['success'])) {
            if ($config_log != null && $id != null && $id != '/all' && $log_request == true) {
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎:fg-info: ' . $config_log . ' ::/fg: ' . $id);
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
                log::add(Freebox_OS::$logCreate, 'debug', ':fg-info:───▶︎ ' . (__('Type de requête', __FILE__)) . ' ::/fg: ' . $fonction);
                $return = $this->fetch('/' . $config, $_options_2, $fonction, $Type_log);
                return (is_array($return) && isset($return['success'])) ? $return['success'] : $return;
            case 'set_tiles':
                $config = 'api/' . $API_version . '/home/endpoints/';
                $cmd_config = 'enabled';
                $config_log = (__('Mise à jour de', __FILE__)) . ' : ';
                break;
        }
        if ($config === null) {
            log::add(Freebox_OS::$logCreate, 'debug', ' KO  [universal_put] ' . __('Type de requête inconnu', __FILE__) . ' : ' . $update);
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
                log::add(Freebox_OS::$logCreate, 'debug', '───▶︎ ' . $config_log . ' ' . (__('avec la valeur', __FILE__)) . ' : ' . $parametre);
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
