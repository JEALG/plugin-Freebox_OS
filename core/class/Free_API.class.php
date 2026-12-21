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
            log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('Version API Non Défini Compatible avec la Freebox', __FILE__)) . ' : ' . $this->API_version);
        } else {
            $this->API_version = config::byKey('FREEBOX_API', 'Freebox_OS');
        }
    }

    public function track_id() //Doit correspondre a la donction "auth" de freboxsession.js homebridge freebox
    {
        try {
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = $this->serveur . '/api/' . $API_version . '/login/authorize/';
            $http = new com_http($_URL);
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
            log::add('Freebox_OS', 'error', '[Freebox TrackId] : ' . $e->getCode());
        }
    }

    public function ask_track_authorization()
    {
        try {
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = $this->serveur . '/api/' . $API_version . '/login/authorize/';
            $http = new com_http($_URL . $this->track_id);
            $result = $http->exec(30, 2);
            if (is_json($result)) {
                return json_decode($result, true);
            }
            return $result;
        } catch (Exception $e) {
            log::add('Freebox_OS', 'error', '[Freebox Autorisation] : ' . $e->getCode());
        }
    }

    public function getFreeboxPassword()
    {
        try {
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = $this->serveur . '/api/' . $API_version . '/login/';
            $http = new com_http($_URL);
            $json = $http->exec(30, 2);
            log::add('Freebox_OS', 'debug', ' OK  [Freebox Password]');
            $json_connect = json_decode($json, true);
            if (!is_array($json_connect) || empty($json_connect['success']) || !isset($json_connect['result']['challenge'])) {
                return false;
            }
            cache::set('Freebox_OS::Challenge', $json_connect['result']['challenge'], 0);
            return true;
        } catch (Exception $e) {
            log::add('Freebox_OS', 'error', '[Freebox Password] : ' . $e->getCode());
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
            $url = 'http://' . $this->serveur . '/api/' . $API_version . '/connection/';
            log::add('Freebox_OS', 'debug', '[Session Check] URL : ' . $url);
            // Requête GET authentifiée avec com_http.
            $http = new com_http($url);
            $http->setHeader(array(
                'Content-Type: application/json',
                'X-Fbx-App-Auth: ' . $token
            ));

            $content = $http->exec(15, 1);
            // Vérification du contenu reçu.
            if ($content === false || $content == '') {
                log::add('Freebox_OS', 'debug', ' KO  [Session Check] ' . (__('La réponse est vide', __FILE__)));
                return 'error';
            }
            // Décodage JSON.
            $result = json_decode($content, true);

            if (!is_array($result) || !isset($result['success'])) {
                log::add('Freebox_OS', 'warning', ' KO  [Session Check] ' . (__('La réponse est invalide', __FILE__)) . ' : ' . $content);
                return 'error';
            }
            // SESSION_TOKEN valide.
            if ($result['success'] === true) {
                cache::set('Freebox_OS::SessionCheck', $tokenHash, 300);
                log::add('Freebox_OS', 'debug', ' OK  [Session Check] ' . (__('Le token est valide', __FILE__)));
                return 'valid';
            }

            // SESSION_TOKEN invalide.
            if (isset($result['error_code']) && $result['error_code'] === 'auth_required') {
                $sessionCheck = cache::byKey('Freebox_OS::SessionCheck');
                if (is_object($sessionCheck)) {
                    $sessionCheck->remove();
                }
                log::add('Freebox_OS', 'debug', ' KO  [Session Check] ' . (__('Le token est invalide', __FILE__)));
                return 'invalid';
            }
            // Autre erreur Freebox.
            log::add('Freebox_OS', 'warning', '[Session Check] Échec : ' . json_encode($result));

            return 'error';
        } catch (Exception $e) {
            log::add('Freebox_OS', 'error', ' KO  [Session Check] : ' . $e->getMessage());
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
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = $this->serveur . '/api/' . $API_version . '/login/session/';
            $http = new com_http($_URL);
            $http->setPost(json_encode(array(
                'app_id' => $this->app_id,
                'app_version' =>  $API_version, // Ajout suivant fonction session Free homebridge
                'password' => hash_hmac('sha1', $challenge->getValue(''), $this->app_token)
            )));
            $json = $http->exec(30, 2);
            log::add('Freebox_OS', 'debug', ' OK  [Freebox Open Session]');
            $result = json_decode($json, true);

            if (!is_array($result) || empty($result['success']) || empty($result['result']['session_token'])) {
                $this->ErrorLoop++;
                $this->close_session();
                if ($this->ErrorLoop < 5) {
                    return $this->getFreeboxOpenSession();
                }
                log::add('Freebox_OS', 'debug', ' KO  [Freebox Etat Session]');
                return false;
            }
            $this->ErrorLoop = 0;
            cache::set('Freebox_OS::SessionToken', $result['result']['session_token'], 0);
            log::add('Freebox_OS', 'debug', ' OK  [Freebox Etat Session]');
            return true;
        } catch (Exception $e) {
            log::add('Freebox_OS', 'error', '[Freebox Open Session] : ' . $e->getCode());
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
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            };
            $_URL = $this->serveur . '/api/' . $API_version . '/login/session';
            $http = new com_http($_URL);
            $http->setPost(json_encode(array(
                'app_id' => $this->app_id,
                'password' => hash_hmac('sha1', $challenge->getValue(''), $this->app_token)
            )));
            $json = $http->exec(30, 2);
            log::add('Freebox_OS', 'debug', '[get Freebox Open Session Data] : ' . $json);
            $result = json_decode($json, true);
            return $result;
        } catch (Exception $e) {
            log::add('Freebox_OS', 'error', '[get Freebox Open Session Data] : ' . $e->getCode());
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
                log::add('Freebox_OS', 'error', ' KO  ' . '[Freebox Fetch] : ' . (__('Impossible de vérifier la session', __FILE__)));
                return false;
            }
            // Renouvellement si le token est invalide ou absent.
            if ($sessionStatus === 'invalid') {
                log::add('Freebox_OS', 'debug', ' KO  ' . (__('Le token est invalide', __FILE__)) . ' : ' .  (__('Renouvellement nécessaire', __FILE__)));
                $this->close_session();

                if ($this->getFreeboxOpenSession() === false) {
                    log::add('Freebox_OS', 'error', ' KO  ' . (__('Impossible de renouveler le Token', __FILE__)));
                    return false;
                }

                $session_token = cache::byKey('Freebox_OS::SessionToken');
                $token = is_object($session_token) ? $session_token->getValue('') : '';
                if ($token == '') {
                    log::add('Freebox_OS', 'error', ' KO  ' . '[Freebox Fetch] : ' . (__('Le Token est absent après renouvellement', __FILE__)));
                    return false;
                }

                cache::set('Freebox_OS::SessionCheck', hash('sha256', $token), 300);
                log::add('Freebox_OS', 'debug', ' OK  ' . (__('Le token a été renouvelé', __FILE__)));
            }
            // Récupération du token.
            $session_token = cache::byKey('Freebox_OS::SessionToken');
            $token = is_object($session_token) ? $session_token->getValue('') : '';
            if ($token == '') {
                log::add('Freebox_OS', 'error', ' KO  ' . '[Freebox Fetch] : ' . (__('Le Token est introuvable', __FILE__)));
                return false;
            }

            $url = 'http://' . $this->serveur . $api_url;

            if (!isset($Type_log['log_request'])) {
                $Type_log['log_request'] = true;
            }

            if ($Type_log['log_request'] != false) {
                $params_log = empty($params) ? '' : json_encode($params);
                $requetURL = '[Freebox Request Connexion] : ' . $method . ' ' . (__('sur l\'adresse', __FILE__)) . ' : ' . $url . $params_log;
                log::add('Freebox_OS', 'debug', $requetURL);
            }

            // Requête via com_http (core Jeedom).
            $_timeout = 60;
            $http = new com_http($url);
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
            $http->setCURLOPT($curlopt);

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
                log::add('Freebox_OS', 'debug', '[Freebox Request Result] : ' . str_replace(array("\r", "\n"), '', (string) $content));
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
                log::add('Freebox_OS', $msg['log_level'], $log_level_color_start . $msg['msg_box1'] . ' ───▶︎ ' . $log_level_color_end . (__('Code Erreur', __FILE__)) . ' = ' . $errCode);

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
                        log::add('Freebox_OS', 'error', ' KO  ' . (__('Impossible de renouveler le Token', __FILE__)));
                        return false;
                    }
                    log::add('Freebox_OS', $msg['log_level'], $msg['msg_box2'] . ' : ' . $errCode);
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
            log::add('Freebox_OS', 'error', '[Freebox Request] : ' . $e->getMessage());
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
                    log::add('Freebox_OS', 'debug', ':fg-warning: ───▶︎ ' . $rule['log'] . ':/fg: : ' . $api_url);
                }
                break;
            }
        }
        return $result;
    }

    public function close_session()
    {
        //log::add('Freebox_OS', 'debug', ' OK  ' . (__('Fermeture de la session', __FILE__)));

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
                log::add('Freebox_OS', 'debug', ' OK  ' . __('Aucune session à fermer', __FILE__));
                return;
            }
            $API_version = $this->API_version;
            if ($API_version == null) {
                $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
            }
            $_URL = $this->serveur . '/api/' . $API_version . '/login/logout/';
            $http = new com_http($_URL);
            $http->setHeader(array(
                'Content-Type: application/json',
                'X-Fbx-App-Auth: ' . $session_token->getValue('')
            ));
            $http->setPost(array());
            $json = $http->exec(5, 1);

            // Log de la réponse brute de la Freebox.
            log::add('Freebox_OS', 'debug', '[Freebox Close Session] : ' . $json);
            $result = json_decode($json, true);
            // Analyse du résultat de la fermeture.
            if (isset($result['success']) && $result['success'] === true) {
                log::add('Freebox_OS', 'debug', ' OK  ' . __('La session avec la FREEBOX est correctement fermée', __FILE__));
            } elseif (isset($result['error_code']) && $result['error_code'] === 'invalid_session') {
                log::add('Freebox_OS', 'debug', ' OK  ' . __('La session avec la FREEBOX est déjà fermée ou invalide', __FILE__));
            } else {
                log::add('Freebox_OS', 'warning', ' KO  ' . __('La fermeture de la session Freebox n’a pas été confirmée', __FILE__));
            }
            // Suppression du SESSION_TOKEN.
            $SessionToken = cache::byKey('Freebox_OS::SessionToken');
            if (is_object($SessionToken)) {
                $SessionToken->remove();
            }
            return $json;
        } catch (Exception $e) {
            log::add('Freebox_OS', 'debug', '[Freebox Close Session] : ' . $e->getCode() . ' ' . (__('ou session déjà fermée', __FILE__)));
        }
    }

    public function PortForwarding($id, $fonction = "GET", $active = null, $Mac = null, $fields = null, $lan_ip = null)
    {
        $id = strtoupper(str_replace("ether-", "", $id));
        log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('Lecture des ports', __FILE__)) . ' : ' . (__('Adresse Mac', __FILE__)) . ' : ' . $Mac . ' - ' . (__('FONCTION', __FILE__)) . ' ' . $fonction . ' - ' . (__('action', __FILE__)) . ' ' . $active);

        if ($fonction == "GET") {
            // Liste des redirections (requête commune universal_get)
            $PortForwarding = $this->universal_get('universalAPI', null, null, 'fw/redir/', true, true, true);
            // Erreur ou retour inattendu (false, chaîne d'erreur, 'service_down'...)
            if (!is_array($PortForwarding)) {
                log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('Aucune donnée', __FILE__)));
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
                        'comment' => $value['comment'] ?? null
                    ));
                }
            }
            log::add('Freebox_OS', 'debug', '───▶︎ ' . __('Redirections de ports', __FILE__) . ' : ' . count($result) . ' / ' . count($ports) . ' (MAC : ' . $Mac . ' - IP : ' . ($lan_ip ?: $hostIp) . ')');
            return $result;
        } elseif ($fonction == "PUT") {
            if ($active == 1 || $active == 0) {
                // $fields : autres champs à modifier (comment, lan_port, wan_port_start, wan_port_end, lan_ip, ip_proto, src_ip)
                $params = array("enabled" => ($active == 1));
                if (is_array($fields)) {
                    $params = $params + $fields;
                }
                // universal_put renvoie le champ « success » de la réponse
                return $this->universal_put(null, 'universal_put', $id, null, 'fw/redir/', 'PUT', $params) === true;
            } elseif ($active == 3) {
                return $this->universal_put(null, 'universal_put', $id, null, 'fw/redir/', 'DELETE', null) === true;
            }
        }
        return false;
    }
    /**
     * Crée une redirection de port (POST fw/redir/).
     *
     * @param array $redir enabled, comment, lan_port, wan_port_start, wan_port_end, lan_ip, ip_proto, src_ip
     * @return bool true si la Freebox a accepté la redirection
     */
    public function PortForwardingAdd($redir)
    {
        return $this->universal_put(null, 'universal_put', null, null, 'fw/redir/', 'POST', $redir) === true;
    }
    public function universal_get($update = 'wifi', $id = null, $boucle = 4, $update_type = 'config', $log_request = true, $log_result = true, $_onlyresult = false)
    {
        $API_version = $this->API_version;
        if ($API_version == null) {
            $API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
            log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('La version API est nulle mise en place version provisoire', __FILE__)) . ' : ' . $API_version);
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
                log::add('Freebox_OS', 'debug', ' KO  [universal_get] ' . __('Type de requête inconnu', __FILE__) . ' : ' . $update);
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
                log::add('Freebox_OS', 'debug', '───▶︎:fg-info: ' . $config_log . ' ::/fg: ' . $id);
            }
            if (!isset($result['result'])) {
                return null;
            }
            return ($_onlyresult == false) ? $result['result'] : $result;
        }
        // Réponse sans « success » : renvoyée telle quelle pour network_ID et api_version, sinon échec
        return ($update == "network_ID" || $update_type == "api_version") ? $result : false;
    }
    public function downloads_put($Etat)
    {
        // $Etat : 0 = arrêter, 1 = reprendre tous les téléchargements
        $status = array(0 => 'stopped', 1 => 'downloading');
        if (!isset($status[$Etat])) {
            return false;
        }
        // Liste des téléchargements (requête commune ; null = aucun téléchargement)
        $list = $this->universal_get('universalAPI', null, null, 'downloads/');
        if (!is_array($list)) {
            return false;
        }
        $success = false;
        foreach ($list as $download) {
            if (!isset($download['id'])) {
                continue;
            }
            $success = $this->universal_put(null, 'universal_put', $download['id'], null, 'downloads/', 'PUT', array('status' => $status[$Etat]));
        }
        // Résultat de la dernière mise à jour (comme avant)
        return ($success === true);
    }
    public function universal_put($parametre, $update = 'wifi', $id = null, $nodeId = null, $_options = null, $_status_cmd = null, $_options_2 = null)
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
            case 'parental':
                // Lecture du profil, modification du mode, puis renvoi du profil complet
                $config = 'api/' . $API_version . '/network_control/' . $id;
                $profile = $this->fetch('/' . $config);
                if (!is_array($profile) || !isset($profile['result']) || !is_array($profile['result'])) {
                    return false;
                }
                $profile = $profile['result'];
                if ($parametre == "denied") {
                    $profile['override_until'] = 0;
                    $profile['override'] = true;
                    $profile['override_mode'] = "denied";
                } else if ($parametre == "tempDenied") {
                    $profile['override_until'] = time() + $_options['select'];
                    $profile['override'] = true;
                    $profile['override_mode'] = ($_status_cmd == 'denied') ? "allowed" : "denied";
                } else {
                    $profile['override'] = false;
                }
                return $this->fetch('/' . $config, $profile, $fonction, $Type_log);
            case 'reboot':
                $config = 'api/' . $API_version . '/system/reboot';
                $fonction = "POST";
                break;
            case 'universalAPI':
                $config = 'api/' . $API_version . '/' . $_options_2;
                $cmd_config = $_options;
                break;
            case 'universal_put':
                // $_status_cmd : méthode HTTP (DELETE / PUT / device : avec l'id), sinon POST ; $_options_2 : données envoyées
                if ($_status_cmd == "DELETE" || $_status_cmd == "PUT" || $_status_cmd == "device") {
                    $config = 'api/' . $API_version . '/' . $_options . $id;
                    $fonction = $_status_cmd;
                } else {
                    $config = 'api/' . $API_version . '/' . $_options;
                    $fonction = "POST";
                }
                log::add('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . (__('Type de requête', __FILE__)) . ' ::/fg: ' . $fonction);
                $return = $this->fetch('/' . $config, $_options_2, $fonction, $Type_log);
                return (is_array($return) && isset($return['success'])) ? $return['success'] : $return;
            case 'VM':
                return $this->fetch('/api/' . $API_version . '/vm/' . $id . $_options_2, $parametre, "POST", $Type_log);
            case 'wifi':
                $config = 'api/' . $API_version . '/wifi/' . $_options;
                if ($_options == 'mac_filter') {
                    // Ajout (POST) ou modification / suppression d'une entrée du filtrage MAC
                    $fonction = $_options_2['function'];
                    log::add('Freebox_OS', 'debug', '───▶︎ ' . (__('Fonction', __FILE__)) . ' : ' . $fonction);
                    if ($fonction != 'POST') {
                        $id = $_options_2['mac_address'] . '-' . $_options_2['filter'];
                        $data = null;
                    } else {
                        $id = null;
                        $data = array("mac" => $_options_2['mac_address'], "type" => $_options_2['filter'], "comment" => $_options_2['comment']);
                    }
                    return $this->fetch('/' . $config . '/' . $id, $data, $fonction, $Type_log);
                }
                if ($_options == 'wps/start') {
                    $fonction = "POST";
                    $cmd_config = 'bssid';
                } else if ($_options == 'wps/stop') {
                    $fonction = "POST";
                    $cmd_config = 'session_id';
                } else if ($_options == 'config' && $_options_2 == 'mac_filter_state') {
                    $cmd_config = 'mac_filter_state';
                } else {
                    $cmd_config = 'enabled';
                }
                if ($_options == 'wifi') {
                    $config_log = (__('Mise à jour de : Etat du Wifi', __FILE__)) . ' ' . $_options;
                }
                break;
            case 'set_tiles':
                $config = 'api/' . $API_version . '/home/endpoints/';
                $cmd_config = 'enabled';
                $config_log = (__('Mise à jour de', __FILE__)) . ' : ';
                break;
        }
        if ($config === null) {
            log::add('Freebox_OS', 'debug', ' KO  [universal_put] ' . __('Type de requête inconnu', __FILE__) . ' : ' . $update);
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
            if ($_options != 'wps/stop') {
                $parametre = true;
            }
        }
        if ($update == 'set_tiles') {
            $return = $this->fetch('/' . $config . $nodeId . '/' . $id, $parametre, "PUT", $Type_log);
        } else {
            if ($config_log != null) {
                log::add('Freebox_OS', 'debug', '───▶︎ ' . $config_log . ' ' . (__('avec la valeur', __FILE__)) . ' : ' . $parametre);
            }
            $requet = ($cmd_config != null) ? array($cmd_config => $parametre) : null;
            $return = $this->fetch('/' . $config . '/', $requet, $fonction, $Type_log);
            if ($return === false) {
                return false;
            }
            if ($update == 'wifi') {
                return (is_array($return) && isset($return['result']['enabled'])) ? $return['result']['enabled'] : false;
            }
            return $return;
        }
    }

    public function nb_appel_absence()
    {
        // Outgoing
        $listNumber_outgoing = '';
        $listNumber_outgoing_new = '';
        // Missed
        $listNumber_missed = '';
        $listNumber_missed_new = '';
        // Accepted
        $listNumber_accepted = '';
        $listNumber_accepted_new = '';

        $result = $this->universal_get('universalAPI', null, null, 'call/log/', true, true, true);
        $retourFbx = array('missed' => 0, 'listmissed' => "", 'missed_new' => 0, 'listmissed_new' => "", 'accepted' => 0, 'listaccepted' => "", 'accepted_new' => 0, 'listaccepted_new' => "", 'outgoing' => 0, 'listoutgoing' => "", 'listoutgoing_new' => "");

        // Erreur ou retour inattendu (false, 'service_down', null...)
        if ($result === false || !is_array($result)) {
            return false;
        }
        // Pas de clé success : aucun appel
        if (!isset($result['success'])) {
            log::add('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . (__('AUCUN APPEL', __FILE__)) . ':/fg:');
            return $retourFbx;
        }
        // success à false : erreur
        if (!$result['success']) {
            return false;
        }

        $timestampToday = mktime(0, 0, 0, date('n'), date('j'), date('Y'));
        $dateToday = date('d/m/Y', $timestampToday);
        $timeToday = date('H:i', $timestampToday);
        log::add('Freebox_OS', 'debug', '──────────▶︎:fg-success: ' . (__('Date et heure du jour', __FILE__)) . ' ::/fg: ' . $dateToday . ' ' . $timeToday . ' (' . $timestampToday . ')');

        if (isset($result['result']) && is_array($result['result'])) {
            $nb_call = count($result['result']);
            // Outgoing
            $cptAppel_outgoing = 0;
            $cptAppel_outgoing_new = 0;
            // Missed
            $cptAppel_missed = 0;
            $cptAppel_missed_new = 0;
            // Accepted
            $cptAppel_accepted = 0;
            $cptAppel_accepted_new = 0;

            for ($k = 0; $k < $nb_call; $k++) {
                $call = $result['result'][$k];
                $jour = $call['datetime'];
                $date = date('d/m/Y', $jour);
                $time = date('H:i', $jour);

                if ($jour >= $timestampToday) {
                    log::add('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Date et heure d\'appel avec l\'ID', __FILE__)) . ' ' . $call['id'] . '::/fg: ' . $date . ' ' . $time . ' (' . $jour . ')');

                    $name = (($call['name'] ?? null) == null) ? ($call['number'] ?? '') : $call['name'];
                    $isNew = (($call['new'] ?? false) == true);
                    $ligne = $name . ' ' . (__('à', __FILE__)) . ' ' . $time . ' ' . (__('de', __FILE__)) . ' ' . $this->fmt_duree($call['duration'] ?? 0);

                    if ($call['type'] == 'missed') {
                        if ($isNew) {
                            // Uniquement les nouveaux appels
                            $cptAppel_missed_new++;
                            $listNumber_missed_new .= ($listNumber_missed_new === '' ? '' : '<br>') . $ligne;
                        } else {
                            // Ensemble des appels
                            $cptAppel_missed++;
                            $listNumber_missed .= ($listNumber_missed === '' ? '' : '<br>') . $ligne;
                        }
                    }
                    if ($call['type'] == 'accepted') {
                        if ($isNew) {
                            // Uniquement les nouveaux appels
                            $cptAppel_accepted_new++;
                            $listNumber_accepted_new .= ($listNumber_accepted_new === '' ? '' : '<br>') . $ligne;
                        } else {
                            // Ensemble des appels
                            $cptAppel_accepted++;
                            $listNumber_accepted .= ($listNumber_accepted === '' ? '' : '<br>') . $ligne;
                        }
                    }
                    if ($call['type'] == 'outgoing') {
                        $cptAppel_outgoing++;
                        if ($isNew) {
                            $cptAppel_outgoing_new++;
                            $listNumber_outgoing_new .= ($listNumber_outgoing_new === '' ? '' : '<br>') . $ligne;
                        }
                        $listNumber_outgoing .= ($listNumber_outgoing === '' ? '' : '<br>') . $ligne;
                    }
                } else {
                    log::add('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Date et heure d\'appel avec l\'ID', __FILE__)) . ' ' . $call['id'] . '::/fg: ' . $date . ' ' . $time . ' (' . $jour . ')' . ' :fg-warning:' . (__('cet appel est exclu de la liste', __FILE__)) . ':/fg:');
                }
            }
            $retourFbx = array('missed' => $cptAppel_missed, 'listmissed' => $listNumber_missed, 'missed_new' => $cptAppel_missed_new, 'listmissed_new' => $listNumber_missed_new, 'accepted' => $cptAppel_accepted, 'listaccepted' => $listNumber_accepted, 'accepted_new' => $cptAppel_accepted_new, 'listaccepted_new' => $listNumber_accepted_new, 'outgoing' => $cptAppel_outgoing, 'listoutgoing' => $listNumber_outgoing, 'listoutgoing_new' => $listNumber_outgoing_new);
        }
        return $retourFbx;
    }
    public function nb_voicemail()
    {
        //VoiceMail
        $cptAppel_Voicemail_nb = 0;
        $voicemail_list = '';
        $voicemail_list_new = '';

        $result = $this->universal_get('universalAPI', null, null, 'call/voicemail/', true, true, true);
        $retourFbx = array('voicemail_nb' => 0, 'voicemail_list' => "", 'voicemail_list_new' => "");

        // Erreur ou retour inattendu (false, 'service_down', null...)
        if ($result === false || !is_array($result)) {
            return false;
        }
        // Pas de clé success : aucun message vocal
        if (!isset($result['success'])) {
            log::add('Freebox_OS', 'debug', ':fg-warning:───▶︎ ' . (__('AUCUN MESSAGE VOCAL', __FILE__)) . ':/fg:');
            return $retourFbx;
        }
        // success à false : erreur
        if (!$result['success']) {
            return false;
        }

        $timestampToday = mktime(0, 0, 0, date('n'), date('j'), date('Y'));
        $dateToday = date('d/m/Y', $timestampToday);
        $timeToday = date('H:i', $timestampToday);
        log::add('Freebox_OS', 'debug', '──────────▶︎:fg-success: ' . (__('Date et heure du jour', __FILE__)) . ' ::/fg: ' . $dateToday . ' ' . $timeToday . ' (' . $timestampToday . ')');

        if (isset($result['result']) && is_array($result['result'])) {
            $cptAppel_Voicemail_nb = count($result['result']);
            for ($k = 0; $k < $cptAppel_Voicemail_nb; $k++) {
                $message = $result['result'][$k];
                $jour = $message['date'];
                $date = date('d/m/Y', $jour);
                $time = date('H:i', $jour);
                $name = "+" . ($message['country_code'] ?? '') . ($message['phone_number'] ?? '');
                $id = $message['id'] ?? '';
                $ligne = $name . ' ' . (__('à', __FILE__)) . ' ' . $time . ' ' . (__('de', __FILE__)) . ' ' . $this->fmt_duree($message['duration'] ?? 0);

                if (($message['read'] ?? null) === false) {
                    $voicemail_list_new .= ($voicemail_list_new === '' ? '' : '<br>') . $ligne;
                    log::add('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Date et heure du message vocal non lu', __FILE__)) . ':/fg: :fg-warning:' . $name . $id . ')::/fg: ' . $date . ' ' . $time . ' (' . $jour . ')');
                }
                $voicemail_list .= ($voicemail_list === '' ? '' : '<br>') . $ligne;
                log::add('Freebox_OS', 'debug', '──────────▶︎ :fg-success:' . (__('Date et heure du message vocal', __FILE__)) . ':/fg: :fg-warning:' . $name . $id . ')::/fg: ' . $date . ' ' . $time . ' (' . $jour . ')');
            }
        }

        $retourFbx = array('voicemail_nb' => $cptAppel_Voicemail_nb, 'voicemail_list' => $voicemail_list, 'voicemail_list_new' => $voicemail_list_new);
        return $retourFbx;
    }

    public function fmt_duree($duree)
    {
        $duree = (int) $duree;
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
    }

    public function mac_filter_list()
    {
        $whitelist = '';
        $blacklist = '';
        $entries = array(); // Liste brute : array('mac' => ..., 'type' => whitelist|blacklist, 'comment' => ...)
        // Requête commune ; null = succès sans « result » (aucun filtre MAC défini)
        $result = $this->universal_get('universalAPI', null, null, 'wifi/mac_filter/', true, true, true);
        if ($result === null) {
            $result = array('success' => true);
        }

        // Erreur ou retour inattendu (false, chaîne d'erreur, 'service_down'...)
        if (!is_array($result) || empty($result['success'])) {
            return false;
        }

        if (isset($result['result']) && is_array($result['result'])) {
            foreach ($result['result'] as $mac) {
                $name = $mac['hostname'] ?? '';
                $comment = '';
                if (($mac['comment'] ?? null) != null) {
                    $comment = " - " . $mac['comment'];
                }
                $type = $mac['type'] ?? '';
                if (!empty($mac['mac']) && ($type == 'whitelist' || $type == 'blacklist')) {
                    $entries[] = array('mac' => $mac['mac'], 'type' => $type, 'comment' => (string) ($mac['comment'] ?? ''));
                }
                if ($type == 'whitelist') {
                    $whitelist .= ($whitelist === '' ? '' : '<br>') . $name . $comment;
                }
                if ($type == 'blacklist') {
                    $blacklist .= ($blacklist === '' ? '' : '<br>') . $name . $comment;
                }
            }
            return array('blacklist' => $blacklist, 'whitelist' => $whitelist, 'entries' => $entries);
        }

        $empty = __('Vide', __FILE__);
        return array('blacklist' => $empty, 'whitelist' => $empty, 'entries' => array());
    }
}
