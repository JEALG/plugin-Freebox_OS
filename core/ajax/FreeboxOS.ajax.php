<?php
try {
	require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
	require_once dirname(__FILE__) . '/../../core/php/Freebox_OS.inc.php';
	include_file('core', 'authentification', 'php');
	// Actions de lecture (fenêtre outil réseau ouverte depuis le widget) : tout utilisateur connecté ayant les droits sur l'équipement.
	// Toutes les autres actions (scans, modifications, réglages) : administrateur uniquement.
	$readActions = array('HostInfo', 'PortForwarding');
	$isAdmin = isConnect('admin');
	if (!isConnect() || (!$isAdmin && !in_array(init('action'), $readActions, true))) {
		throw new Exception(__('401 - Accès non autorisé', __FILE__));
	}
	ajax::init();
	$getCmd = function ($id) use ($isAdmin) {
		$cmd = cmd::byId($id);
		if (!is_object($cmd)) {
			throw new Exception(__('Commande introuvable : ', __FILE__) . $id);
		}
		// Non-admin : uniquement les équipements qu'il a le droit de voir
		if (!$isAdmin) {
			$eqLogic = $cmd->getEqLogic();
			if (!is_object($eqLogic) || !$eqLogic->hasRight('r')) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
		}
		return $cmd;
	};
	// Lit et vérifie les champs d'une redirection de port envoyés par la fenêtre « Gestion des ports ».
	$buildRedir = function ($lan_ip) {
		if (!filter_var($lan_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
			throw new Exception(__('IP de destination invalide', __FILE__));
		}
		$checkPort = function ($value, $label) {
			$port = filter_var($value, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 65535)));
			if ($port === false) {
				throw new Exception(__('Port invalide', __FILE__) . ' : ' . $label);
			}
			return $port;
		};
		$wan_port_start = $checkPort(init('wan_port_start'), __('Port de début', __FILE__));
		$wan_port_end = (trim(init('wan_port_end')) === '') ? $wan_port_start : $checkPort(init('wan_port_end'), __('Port de fin', __FILE__));
		if ($wan_port_end < $wan_port_start) {
			throw new Exception(__('Le port de fin doit être supérieur ou égal au port de début', __FILE__));
		}
		$lan_port = (trim(init('lan_port')) === '') ? $wan_port_start : $checkPort(init('lan_port'), __('Port de destination', __FILE__));
		$ip_proto = init('ip_proto');
		if (!in_array($ip_proto, array('tcp', 'udp'), true)) {
			throw new Exception(__('Protocole invalide', __FILE__));
		}
		$src_ip = trim(init('src_ip'));
		if ($src_ip === '') {
			$src_ip = '0.0.0.0'; // toutes les adresses
		} elseif (!filter_var($src_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
			throw new Exception(__('IP source invalide', __FILE__));
		}
		return array(
			'comment' => (string) init('comment'),
			'lan_port' => $lan_port,
			'wan_port_start' => $wan_port_start,
			'wan_port_end' => $wan_port_end,
			'lan_ip' => $lan_ip,
			'ip_proto' => $ip_proto,
			'src_ip' => $src_ip
		);
	};
	switch (init('action')) {
		case 'createCamera':
			Free_CreateTil::createTil('camera');
			ajax::success(true);
			break;
		case 'connect':
			ajax::success((new Free_API())->track_id());
			break;
		case 'ask_track_authorization':
			ajax::success((new Free_API())->ask_track_authorization());
			break;
		case 'UpdatePortForwarding':
			$Mac = $getCmd(init('id2'))->getConfiguration('mac_address', '00:00:00:00:00:00');
			// Suppression : les autres champs ne sont pas utilisés.
			$fields = (init('enabled') == 3) ? null : $buildRedir(trim(init('lan_ip')));
			if ((new Free_API())->PortForwarding(init('id'), "PUT", init('enabled'), $Mac, $fields) !== true) {
				throw new Exception(__('La Freebox a refusé la modification (voir le log du plugin)', __FILE__));
			}
			ajax::success(true);
			break;
		case 'PortForwarding':
			$cmd = $getCmd(init('id'));
			$Mac = $cmd->getConfiguration('mac_address', '00:00:00:00:00:00');
			ajax::success((new Free_API())->PortForwarding($cmd->getLogicalId(), "GET", null, $Mac, null, $cmd->getConfiguration('IPV4', null)));
			break;
		case 'AddPortForwarding':
			$cmd = $getCmd(init('id'));
			// IP de destination saisie, sinon celle de l'appareil
			$lan_ip = trim(init('lan_ip'));
			if ($lan_ip === '') {
				$lan_ip = $cmd->getConfiguration('IPV4', '');
				if (!filter_var($lan_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
					throw new Exception(__('Adresse IPv4 de l\'appareil inconnue', __FILE__));
				}
			}
			$redir = array('enabled' => true) + $buildRedir($lan_ip);
			if (!(new Free_API())->PortForwardingAdd($redir)) {
				throw new Exception(__('La Freebox a refusé la redirection (voir le log du plugin)', __FILE__));
			}
			ajax::success(true);
			break;
		case 'HostInfo':
			// Informations de l'appareil : lecture en direct sur la box, sinon valeurs enregistrées dans la commande.
			$cmd = $getCmd(init('id'));
			$logicalinfo = Freebox_OS::getlogicalinfo();
			$eqLogic = $cmd->getEqLogic();
			$interface = (is_object($eqLogic) && $eqLogic->getLogicalId() == $logicalinfo['networkwifiguestID']) ? 'wifiguest' : 'pub';
			$host = (new Free_API())->universal_get('network_ID', $cmd->getLogicalId(), null, $interface, true, false);
			if (!is_array($host) || !isset($host['id'])) {
				$host = array();
			}
			$formatDate = function ($timestamp) {
				return (is_numeric($timestamp) && $timestamp > 0) ? date('d/m/Y H:i:s', (int) $timestamp) : '';
			};
			$ipv4 = array();
			$ipv6 = array();
			foreach ($host['l3connectivities'] ?? array() as $ip) {
				if (empty($ip['addr']) || empty($ip['active'])) {
					continue;
				}
				if (($ip['af'] ?? '') == 'ipv4') {
					$ipv4[] = $ip['addr'];
				} else {
					$ipv6[] = $ip['addr'];
				}
			}
			if (empty($ipv4) && $cmd->getConfiguration('IPV4', '') != '') {
				$ipv4[] = $cmd->getConfiguration('IPV4');
			}
			if (empty($ipv6) && $cmd->getConfiguration('IPV6', '') != '') {
				$ipv6[] = $cmd->getConfiguration('IPV6');
			}
			$connection = '';
			$accessPoint = $host['access_point'] ?? array();
			if (($accessPoint['connectivity_type'] ?? '') == 'wifi') {
				$wifi = $accessPoint['wifi_information'] ?? array();
				$bands = array('2d4g' => '2,4 GHz', '5g' => '5 GHz', '6g' => '6 GHz', '60g' => '60 GHz');
				$details = array();
				if (!empty($wifi['ssid'])) {
					$details[] = $wifi['ssid'];
				}
				if (!empty($wifi['band'])) {
					$details[] = $bands[$wifi['band']] ?? $wifi['band'];
				}
				if (isset($wifi['signal']) && is_numeric($wifi['signal'])) {
					$details[] = $wifi['signal'] . ' dBm';
				}
				$connection = 'Wifi' . (empty($details) ? '' : ' (' . implode(' - ', $details) . ')');
			} elseif (($accessPoint['connectivity_type'] ?? '') == 'ethernet') {
				$connection = 'Ethernet';
			} elseif ($cmd->getConfiguration('wifiband', '') != '') {
				$connection = 'Wifi (' . $cmd->getConfiguration('wifiband') . ')';
			}
			// Types de périphériques proposés : liste de la commande « Sélection Type de périphérique » (Gestion réseau), format type|nom;type|nom
			$hostTypes = array();
			$managementEq = eqLogic::byLogicalId($logicalinfo['managementID'], 'Freebox_OS');
			$hostTypeCmd = is_object($managementEq) ? $managementEq->getCmd('action', 'host_type') : null;
			if (is_object($hostTypeCmd)) {
				foreach (explode(';', (string) $hostTypeCmd->getConfiguration('listValue', '')) as $item) {
					$item = explode('|', $item, 2);
					if ($item[0] !== '') {
						$hostTypes[] = array('type' => $item[0], 'name' => $item[1] ?? $item[0]);
					}
				}
			}
			// IP fixe (bail DHCP statique) : état, adresse et commentaire lus en direct, sinon configuration de la commande
			$staticLease = array(
				'enabled' => ($cmd->getConfiguration('Baux_statique', false) === true),
				'ip' => (string) $cmd->getConfiguration('Baux_statique_ip', ''),
				'comment' => (string) $cmd->getConfiguration('Baux_statique_comment', '')
			);
			$leaseMacHex = strtoupper(preg_replace('/[^0-9a-f]/i', '', (string) ($host['l2ident']['id'] ?? $cmd->getConfiguration('mac_address', ''))));
			if (strlen($leaseMacHex) == 12) {
				$leases = (new Free_API())->universal_get('universalAPI', null, null, 'dhcp/static_lease/', true, false, null);
				if (is_array($leases) || $leases === null) {
					$staticLease = array('enabled' => false, 'ip' => '', 'comment' => '');
					foreach ((is_array($leases) ? $leases : array()) as $lease) {
						if (strtoupper(preg_replace('/[^0-9a-f]/i', '', (string) ($lease['mac'] ?? ''))) === $leaseMacHex) {
							$staticLease = array('enabled' => true, 'ip' => (string) ($lease['ip'] ?? ''), 'comment' => (string) ($lease['comment'] ?? ''));
							break;
						}
					}
					// Équipement aligné sur l'état lu sur la box
					if (
						$cmd->getConfiguration('Baux_statique', false) !== $staticLease['enabled']
						|| (string) $cmd->getConfiguration('Baux_statique_ip', '') !== $staticLease['ip'] || (string) $cmd->getConfiguration('Baux_statique_comment', '') !== $staticLease['comment']
					) {
						$cmd->setConfiguration('Baux_statique', $staticLease['enabled']);
						$cmd->setConfiguration('Baux_statique_ip', $staticLease['ip']);
						$cmd->setConfiguration('Baux_statique_comment', $staticLease['comment']);
						$cmd->save(true);
					}
				}
			}
			// Filtrage MAC (listes blanche / noire) : état et commentaire lus en direct, sinon configuration de la commande
			$macFilter = array(
				'whitelist' => array('enabled' => ($cmd->getConfiguration('Liste_blanche', false) === true), 'comment' => (string) $cmd->getConfiguration('Liste_blanche_comment', '')),
				'blacklist' => array('enabled' => ($cmd->getConfiguration('Liste_noire', false) === true), 'comment' => (string) $cmd->getConfiguration('Liste_noire_comment', ''))
			);
			$macHex = strtoupper(preg_replace('/[^0-9a-f]/i', '', (string) ($host['l2ident']['id'] ?? $cmd->getConfiguration('mac_address', ''))));
			if (strlen($macHex) == 12) {
				$entries = (new Free_API())->universal_get('universalAPI', null, null, 'wifi/mac_filter/', true, false, null);
				if (is_array($entries) || $entries === null) {
					$macFilter['whitelist']['enabled'] = false;
					$macFilter['blacklist']['enabled'] = false;
					foreach ((is_array($entries) ? $entries : array()) as $entry) {
						$entryType = $entry['type'] ?? '';
						if (isset($macFilter[$entryType]) && strtoupper(preg_replace('/[^0-9a-f]/i', '', (string) ($entry['mac'] ?? ''))) === $macHex) {
							$macFilter[$entryType] = array('enabled' => true, 'comment' => (string) ($entry['comment'] ?? ''));
						}
					}
					// Équipement aligné sur l'état lu sur la box (sans attendre le rafraîchissement du Wifi)
					$save = false;
					foreach (array('whitelist' => 'Liste_blanche', 'blacklist' => 'Liste_noire') as $listType => $configKey) {
						if ($cmd->getConfiguration($configKey, false) !== $macFilter[$listType]['enabled'] || (string) $cmd->getConfiguration($configKey . '_comment', '') !== $macFilter[$listType]['comment']) {
							$cmd->setConfiguration($configKey, $macFilter[$listType]['enabled']);
							$cmd->setConfiguration($configKey . '_comment', $macFilter[$listType]['comment']);
							$save = true;
						}
					}
					if ($save) {
						$cmd->save(true);
					}
				}
			}
			// Profil du contrôle parental lu en direct (un seul profil par appareil) : équipement aligné, comme les listes ci-dessus
			$parentalId = '';
			if (!empty($host)) {
				$parentalList = array();
				if (!empty($host['network_control']['profile_id'])) {
					$parentalId = (string) $host['network_control']['profile_id'];
					$parentalList[$parentalId] = (string) ($host['network_control']['name'] ?? $parentalId);
				}
				if ($cmd->getConfiguration('control_parental_list', array()) != $parentalList || (string) $cmd->getConfiguration('control_parental', '') !== implode(', ', $parentalList)) {
					$cmd->setConfiguration('control_parental_list', $parentalList);
					$cmd->setConfiguration('control_parental', implode(', ', $parentalList));
					$cmd->save(true);
				}
			} else {
				$parentalList = $cmd->getConfiguration('control_parental_list', array());
				$parentalId = is_array($parentalList) && !empty($parentalList) ? (string) array_key_first($parentalList) : '';
			}
			$state = '';
			if (isset($host['active'])) {
				$state = $host['active'] ? __('Connecté', __FILE__) : __('Déconnecté', __FILE__);
			}
			// Icône téléchargée depuis la box lors de la recherche des types (data/img/icons/host_<type>.png)
			$hostType = preg_replace('/[^a-z0-9_]/i', '', (string) ($host['host_type'] ?? $cmd->getConfiguration('host_type', '')));
			$icon = '';
			if ($hostType !== '' && file_exists(__DIR__ . '/../../data/img/icons/host_' . $hostType . '.png')) {
				$icon = 'plugins/Freebox_OS/data/img/icons/host_' . $hostType . '.png';
			}
			// Profils du contrôle parental (liste de la commande "Sélection du contrôle parental" de Gestion réseau) : choix dans la fenêtre outil réseau
			$profiles = array();
			$management = eqLogic::byLogicalId('management', 'Freebox_OS');
			$profileCmd = is_object($management) ? $management->getCmd('action', 'profile_id') : null;
			if (is_object($profileCmd)) {
				foreach (explode(';', (string) $profileCmd->getConfiguration('listValue', '')) as $item) {
					$parts = explode('|', $item, 2);
					if (trim($parts[0]) !== '' && $parts[0] !== 'none') {
						$profiles[] = array('id' => $parts[0], 'name' => $parts[1] ?? $parts[0]);
					}
				}
			}
			ajax::success(array(
				'live' => !empty($host),
				'icon' => $icon,
				// Sans réponse de la box : valeur de la commande (1 = connecté)
				'active' => isset($host['active']) ? (bool) $host['active'] : ($cmd->execCmd() == 1),
				'name' => $host['primary_name'] ?? $cmd->getName(),
				'state' => $state,
				'host_type' => $host['host_type'] ?? $cmd->getConfiguration('host_type', ''),
				'host_category' => $cmd->getConfiguration('host_category', ''),
				'vendor' => $host['vendor_name'] ?? '',
				'mac' => $host['l2ident']['id'] ?? $cmd->getConfiguration('mac_address', ''),
				'ipv4' => $ipv4,
				'ipv6' => $ipv6,
				'connection' => $connection,
				// Profil de contrôle parental : réponse de la box, sinon configuration « control_parental » de la commande
				'host_types' => $hostTypes,
				'static_lease' => $staticLease['enabled'],
				'static_lease_ip' => $staticLease['ip'],
				'static_lease_comment' => $staticLease['comment'],
				'whitelist' => $macFilter['whitelist']['enabled'],
				'whitelist_comment' => $macFilter['whitelist']['comment'],
				'blacklist' => $macFilter['blacklist']['enabled'],
				'blacklist_comment' => $macFilter['blacklist']['comment'],
				'parental' => !empty($host['network_control']['name']) ? $host['network_control']['name'] : $cmd->getConfiguration('control_parental', ''),
				'parental_id' => $parentalId,
				'profiles' => $profiles,
				'first_activity' => $formatDate($host['first_activity'] ?? null),
				'last_activity' => $formatDate($host['last_activity'] ?? null),
				'last_reachable' => $formatDate($host['last_time_reachable'] ?? null)
			));
			break;
		case 'HostApply':
			// Fenêtre outil réseau : type, IP fixe, filtrage MAC, contrôle parental, Wake on LAN, faits par Free_Update::update_management (comme le widget Gestion réseau), sans passer par la file d'attente
			$cmd = $getCmd(init('id'));
			$management = eqLogic::byLogicalId('management', 'Freebox_OS');
			$start = is_object($management) ? $management->getCmd('action', 'start') : null;
			if (!is_object($start)) {
				throw new Exception(__('Équipement "Gestion réseau" absent : lancer la recherche des équipements', __FILE__));
			}
			$method = (string) init('method');
			if (!in_array($method, array('DEVICE', 'LEASE', 'MAC_FILTER', 'PROFILE', 'POST_WOL'), true)) {
				throw new Exception(__('Action inconnue', __FILE__) . ' : ' . $method);
			}
			$eqLogic = $cmd->getEqLogic();
			$choices = array(
				'host' => $cmd->getLogicalId(),
				'method' => $method,
				'interface' => (is_object($eqLogic) && $eqLogic->getLogicalId() == Freebox_OS::getlogicalinfo()['networkwifiguestID']) ? 'wifiguest' : 'pub'
			);
			foreach (array('host_type', 'profile_id', 'add_del_ip', 'comment', 'mac_filter') as $key) {
				$choices[$key] = trim((string) init($key));
			}
			// Même clé que Free_Update::update_management, puis "Modifier Appareil" exécuté tout de suite (mise à jour de Gestion réseau et de son widget comprise)
			cache::set('Freebox_OS::management_choice::' . $management->getId(), $choices, 86400);
			Free_Update::UpdateAction('start', 'action', $start->getName(), null, null, $management, array(), $start);
			ajax::success(true);
			break;
		case 'SearchTile':
			Free_CreateTil::createTil('homeadapters');
			$result = Free_CreateTil::createTil();
			ajax::success($result);
			break;
		case 'SearchParental':
			Free_CreateEq::createEq('parental');
			ajax::success(true);
			break;
		case 'SearchDebugTile':
			Free_CreateTil::createTil('Tiles_debug');
			ajax::success(true);
			break;
		case 'SearchTile_group':
			$result = array(
				"piece" => Free_CreateTil::createTil('Tiles_group'),
				"objects" => '<option value="">Default</option></select>',
				"config" => config::byKey('FREEBOX_PIECE', 'Freebox_OS', "")
			);
			ajax::success($result);
			break;
		case 'SearchArchi':
			Free_CreateEq::createEq();
			Free_CreateTV::createTV();
			ajax::success(true);
			break;
		case 'NetshareLogon':
			// Widget Partages réseau : accès authentifié : nom d'utilisateur et mot de passe (Windows : authentification activée en même temps) (administrateurs seulement : action hors $readActions)
			$eqLogic = eqLogic::byId(init('id'));
			if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'Freebox_OS' || $eqLogic->getLogicalId() != 'netshare') {
				throw new Exception(__('Équipement "Partages réseau" introuvable', __FILE__));
			}
			$user = trim((string) init('user'));
			$password = (string) init('password');
			if ($user === '') {
				throw new Exception(__('Indiquez le nom d\'utilisateur', __FILE__));
			}
			// Partages Windows (samba) : logon_enabled / logon_user / logon_password ; Partages Mac (afp) : enabled / login_name / login_password
			if (init('type') == 'windows') {
				$path = 'netshare/samba/';
				$data = array('logon_enabled' => true, 'logon_user' => $user);
				if ($password !== '') {
					$data['logon_password'] = $password;
				}
			} elseif (init('type') == 'mac') {
				$path = 'netshare/afp/';
				$data = array('login_name' => $user); // pas d'interrupteur d'authentification sur le Mac : seuls l'utilisateur et le mot de passe changent
				if ($password !== '') {
					$data['login_password'] = $password;
				}
			} else {
				throw new Exception(__('Partage inconnu', __FILE__));
			}
			$return = (new Free_API())->universal_put(null, 'universal_put', '', null, $path, 'PUT', $data);
			if ($return !== true) {
				throw new Exception(__('La Freebox a refusé la modification (voir le log du plugin)', __FILE__));
			}
			// Équipement relu : interrupteurs et utilisateur du widget mis à jour
			Free_Refresh::RefreshInformation($eqLogic->getId());
			ajax::success(true);
			break;
		case 'ManagementApply':
			// Widget Gestion réseau : choix mémorisés en une fois (comme les commandes select / message), puis « Modifier Appareil »
			$eqLogic = eqLogic::byId(init('id'));
			if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'Freebox_OS' || $eqLogic->getLogicalId() != 'management') {
				throw new Exception(__('Équipement Gestion réseau introuvable', __FILE__));
			}
			$start = $eqLogic->getCmd('action', 'start');
			if (!is_object($start)) {
				throw new Exception(__('Commande "Modifier Appareil" absente : relancer la recherche de Gestion réseau', __FILE__));
			}
			$choices = array();
			foreach (array('host', 'method', 'host_type', 'profile_id', 'add_del_ip', 'primary_name', 'comment', 'mac_filter') as $key) {
				$choices[$key] = trim((string) init($key));
			}
			if ($choices['host'] === '' || $choices['method'] === '') {
				throw new Exception(__('Choisissez un appareil et une action', __FILE__));
			}
			// Même clé que Free_Update::update_management
			cache::set('Freebox_OS::management_choice::' . $eqLogic->getId(), $choices, 86400);
			$start->execCmd();
			ajax::success(true);
			break;
		case 'Search':
			$Search = trim(init('search'));
			if ($Search == '') {
				// Sans valeur, createEq() lancerait la création complète de tous les équipements
				throw new Exception(__('Aucun type de recherche indiqué', __FILE__));
			}
			if ($Search == 'homeadapters') {
				Free_CreateTil::createTil('homeadapters_SP');
			} else {
				Free_CreateEq::createEq($Search);
			}
			ajax::success(true);
			break;
		case 'GetBox':
			$deamon = Freebox_OS::deamon_info();
			$Type_box = config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS');
			if ($deamon['state'] == 'ok' && $Type_box != 'OK') {
				Free_CreateEq::createEq('box');
			}
			$result = array(
				"Type_box" => config::byKey('TYPE_FREEBOX', 'Freebox_OS', "null"),
				"Type_box_name" => config::byKey('TYPE_FREEBOX_NAME', 'Freebox_OS', "null"),
				"Type_box_tiles" => config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS', "NOK")
			);
			ajax::success($result);
			break;
		case 'GetSetting':
			$result = array(
				"ip" => config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS'),
				"NameAPP" => config::byKey('FREEBOX_SERVER_APP_NAME', 'Freebox_OS'),
				"IdApp" => config::byKey('FREEBOX_SERVER_APP_ID', 'Freebox_OS'),
				"DeviceName" => config::byKey('FREEBOX_SERVER_DEVICE_NAME', 'Freebox_OS'),
				"Categorie" => config::byKey('defaultParentObject', 'Freebox_OS'),
				"LogLevel" => log::getLogLevel('Freebox_OS'),
				"API" => config::byKey('FREEBOX_API', 'Freebox_OS'),
			);
			ajax::success($result);
			break;
		case 'GetSettingTiles':
			$result = array(
				"CronTiles" => config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS'),
			);
			ajax::success($result);
			break;
		case 'ResetAPI':
			config::save('FREEBOX_API', '', 'Freebox_OS');
			Freebox_OS::FreeboxAPI();
			ajax::success(true);
			break;
		case 'SetSettingTiles':
			config::save('FREEBOX_TILES_CRON', init('cron_tiles'), 'Freebox_OS');
			Free_CreateTil::createTil('SetSettingTiles');
			ajax::success(true);
			break;
		case 'SetSetting':
			$ip = rtrim(trim(init('ip')), '/');
			if ($ip == '') {
				throw new Exception(__('L\'adresse de la Freebox ne peut pas être vide', __FILE__));
			}
			config::save('FREEBOX_SERVER_IP', $ip, 'Freebox_OS');
			config::save('defaultParentObject', init('Categorie'), 'Freebox_OS');
			ajax::success(true);
			break;
		case 'GetSessionData':
			// Démarrage du démon seulement s'il ne tourne pas : deamon_start() arrête d'abord les crons
			// et attend leur arrêt propre (plusieurs secondes), ce qui bloquait l'assistant à chaque passage sur l'étape « Droits »
			if (Freebox_OS::deamon_info()['state'] != 'ok') {
				Freebox_OS::deamon_start();
			}
			ajax::success((new Free_API())->getFreeboxOpenSessionData());
			break;
		case 'GetWebSocketStatus':
			ajax::success(Freebox_OS::getWebSocketStatus(init('type') == 'VM' ? 'VM' : 'LAN'));
			break;
		case 'GetRemoteAccess':
			ajax::success(Freebox_OS::getRemoteAccessUrl());
			break;
		case 'resetSetting':
			Freebox_OS::resetConfig();
			ajax::success(true);
			break;
		case 'sendToBdd':
			config::save('FREEBOX_SERVER_TRACK_ID', init('track_id'), 'Freebox_OS');
			config::save('FREEBOX_SERVER_APP_TOKEN', init('app_token'), 'Freebox_OS');
			ajax::success(true);
			break;
		case 'setRoomID':
			$data = init('data');
			if (!is_array($data)) {
				$data = []; // jQuery n'envoie pas 'data' si le tableau est vide
			}
			$defaultObject = config::byKey('defaultParentObject', 'Freebox_OS');
			$piecefinal = [];
			foreach ($data as $piece) {
				if (!is_array($piece) || empty($piece['PieceName'])) {
					continue;
				}
				$piecefinal[$piece['PieceName']] = !empty($piece['object_id']) ? $piece['object_id'] : $defaultObject;
			}
			config::save('FREEBOX_PIECE', $piecefinal, 'Freebox_OS');
			ajax::success($piecefinal);
			break;
		case 'setLogs':
			$loglevel = init('loglevel');
			if (!in_array($loglevel, ['debug', 'info', 'warning', 'error'], true)) {
				$loglevel = 'info';
			}
			log::add('Freebox_OS', $loglevel, init('logsText'));
			ajax::success();
			break;
	}
	throw new Exception(__('Aucune méthode correspondante à : ', __FILE__) . init('action'));
	/*     * *********Catch exception*************** */
} catch (Throwable $e) {
	ajax::error(displayException($e), $e->getCode());
}
