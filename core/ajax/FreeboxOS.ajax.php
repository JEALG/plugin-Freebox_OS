<?php
try {
	require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
	require_once dirname(__FILE__) . '/../../core/php/Freebox_OS.inc.php';
	include_file('core', 'authentification', 'php');
	// Actions de lecture (fenêtre outil réseau ouverte depuis le widget) : tout utilisateur connecté ayant les droits sur l'équipement.
	// Toutes les autres actions (scans, modifications, réglages) : administrateur uniquement.
	$readActions = array('HostInfo', 'PortForwarding', 'GetPlanning', 'ParentalRules', 'DMZ', 'Incoming', 'Traffic', 'Contacts', 'LanConfig', 'Ipv6Config');
	$isAdmin = isConnect('admin');
	if (!isConnect() || (!$isAdmin && !in_array(init('action'), $readActions, true))) {
		throw new Exception(__('401 - Accès non autorisé', __FILE__));
	}
	ajax::init();
	$getCmd = function ($id) use ($isAdmin) {
		$cmd = cmd::byId($id);
		// Uniquement les commandes du plugin Freebox_OS
		if (!is_object($cmd) || $cmd->getEqType_name() != 'Freebox_OS') {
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
	// Après une modification depuis la fenêtre "Gestion des ports" : listes "Activer / Désactiver redirection de port" et info "Redirections de ports actives" de Gestion réseau mises à jour
	$refreshRedir = function () {
		$management = eqLogic::byLogicalId(Freebox_OS::getlogicalinfo()['managementID'], 'Freebox_OS');
		if (is_object($management)) Free_Refresh::refresh_management_redir($management);
	};
	// Lit et vérifie les champs d'une redirection de port envoyés par la fenêtre "Gestion des ports".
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
			$refreshRedir();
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
			if (!(new Free_API())->PortForwarding(null, "POST", null, null, $redir)) {
				throw new Exception(__('La Freebox a refusé la redirection (voir le log du plugin)', __FILE__));
			}
			$refreshRedir();
			ajax::success(true);
			break;
		case 'Traffic':
			// Fenêtre "Trafic des appareils" (desktop/modal/traffic.php) ouverte depuis le widget Gestion réseau ; id = équipement Gestion réseau
			$management = eqLogic::byId(init('id'));
			if (!is_object($management) || $management->getEqType_name() != 'Freebox_OS' || $management->getLogicalId() != 'management' || (!$isAdmin && !$management->hasRight('r'))) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			$Free_API = new Free_API();
			$devices = array();
			$answered = false;
			foreach (array('pub', 'wifiguest') as $interface) {
				$result = $Free_API->universal_get('universalAPI', null, null, 'lan/browser/' . $interface, true, true, true);
				if (!is_array($result) || empty($result['success'])) continue; // réseau invité absent : ignoré
				$answered = true;
				foreach ((isset($result['result']) && is_array($result['result'])) ? $result['result'] : array() as $host) {
					$accessPoint = $host['access_point'] ?? array();
					if (!isset($accessPoint['tx_bytes'], $accessPoint['rx_bytes'])) continue; // pas de compteurs (appareil jamais vu sur un point d'accès)
					$ipv4 = '';
					foreach ($host['l3connectivities'] ?? array() as $ip) {
						if (($ip['af'] ?? '') == 'ipv4' && !empty($ip['addr'])) {
							$ipv4 = $ip['addr'];
							if (!empty($ip['active'])) break; // adresse active en priorité
						}
					}
					$type = $accessPoint['connectivity_type'] ?? '';
					$devices[] = array(
						'name' => $host['primary_name'] ?? ($host['l2ident']['id'] ?? ''),
						'ip' => $ipv4,
						'connection' => ($type == 'wifi') ? 'Wifi' : (($type == 'ethernet') ? 'Ethernet' : $type),
						'guest' => ($interface == 'wifiguest'),
						'active' => !empty($host['active']),
						// Compteurs vus du point d'accès : tx_bytes = reçu par l'appareil, rx_bytes = envoyé par l'appareil
						'received' => (float) $accessPoint['tx_bytes'],
						'sent' => (float) $accessPoint['rx_bytes'],
					);
				}
			}
			if (!$answered) {
				throw new Exception(__('Informations indisponibles', __FILE__) . ' (' . __('voir le log du plugin', __FILE__) . ')');
			}
			ajax::success($devices);
			break;
		case 'LanConfig':
			// Fenêtre "Réseau local" (desktop/modal/lan.php) ouverte depuis le widget Gestion réseau : configuration du réseau local (lecture seule) ; id = équipement Gestion réseau
			$management = eqLogic::byId(init('id'));
			if (!is_object($management) || $management->getEqType_name() != 'Freebox_OS' || $management->getLogicalId() != 'management' || (!$isAdmin && !$management->hasRight('r'))) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			$Free_API = new Free_API();
			$result = $Free_API->universal_get('universalAPI', null, null, 'lan/config/', true, true, true);
			if (!is_array($result) || empty($result['success']) || !isset($result['result']) || !is_array($result['result'])) {
				throw new Exception(__('Informations indisponibles', __FILE__));
			}
			$lan = $result['result'];
			$modes = array('router' => __('Routeur', __FILE__), 'bridge' => __('Bridge', __FILE__));
			// Serveur DHCP (dhcp/config) : null si la box ne répond pas (partie Mode réseau affichée quand même)
			$dhcpResult = $Free_API->universal_get('universalAPI', null, null, 'dhcp/config/', true, true, true);
			$dhcp = (is_array($dhcpResult) && !empty($dhcpResult['success']) && isset($dhcpResult['result']) && is_array($dhcpResult['result'])) ? $dhcpResult['result'] : null;
			ajax::success(array(
				'admin' => $isAdmin ? 1 : 0,
				'dhcp' => ($dhcp === null) ? null : array(
					'enabled' => !empty($dhcp['enabled']),
					'sticky_assign' => !empty($dhcp['sticky_assign']),
					'always_broadcast' => !empty($dhcp['always_broadcast']),
					'ignore_out_of_range_hint' => !empty($dhcp['ignore_out_of_range_hint']),
					'ip_range_start' => (string) ($dhcp['ip_range_start'] ?? ''),
					'ip_range_end' => (string) ($dhcp['ip_range_end'] ?? ''),
					'dns' => array_values(array_map('strval', (array) ($dhcp['dns'] ?? array()))),
					'boot_server' => (string) ($dhcp['boot_server'] ?? ''),
					'boot_file' => (string) ($dhcp['boot_file'] ?? ''),
					'options' => array_values(array_map(function ($_option) {
						return array('id' => (string) ($_option['id'] ?? ''), 'val' => (string) ($_option['val'] ?? ''));
					}, (array) ($dhcp['options'] ?? array()))),
				),
				'mode' => $modes[$lan['mode'] ?? ''] ?? (string) ($lan['mode'] ?? ''),
				'ip' => (string) ($lan['ip'] ?? ''),
				'local_domain' => (string) ($lan['local_domain'] ?? ''),
				'name' => (string) ($lan['name'] ?? ''),
				'name_dns' => (string) ($lan['name_dns'] ?? ''),
				'name_mdns' => (string) ($lan['name_mdns'] ?? ''),
				'name_netbios' => (string) ($lan['name_netbios'] ?? ''),
			));
			break;
		case 'Ipv6Config':
		case 'UpdateIpv6':
			// Fenêtre "Configuration IPv6" (desktop/modal/ipv6.php) ouverte depuis le widget Gestion réseau ; id = équipement Gestion réseau
			// Lecture : connection/ipv6/config (firewall, délégation de préfixe) et dhcpv6/config (serveur DHCPv6, DNS IPv6) ; modification : administrateur uniquement
			$management = eqLogic::byId(init('id'));
			if (!is_object($management) || $management->getEqType_name() != 'Freebox_OS' || $management->getLogicalId() != 'management' || (!$isAdmin && !$management->hasRight('r'))) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			$Free_API = new Free_API();
			$readIpv6 = function () use ($Free_API) {
				$ipv6 = $Free_API->universal_get('universalAPI', null, null, 'connection/ipv6/config/', true, true, false);
				$dhcpv6 = $Free_API->universal_get('universalAPI', null, null, 'dhcpv6/config/', true, true, false);
				return array(is_array($ipv6) ? $ipv6 : null, is_array($dhcpv6) ? $dhcpv6 : null);
			};
			list($ipv6, $dhcpv6) = $readIpv6();
			if ($ipv6 === null && $dhcpv6 === null) {
				throw new Exception(__('Informations indisponibles', __FILE__) . ' (' . __('voir le log du plugin', __FILE__) . ')');
			}
			if (init('action') == 'UpdateIpv6') {
				// Adresse IPv6 facultative : vide ou adresse valide
				$checkIp = function ($_value, $_label) {
					$_value = trim((string) $_value);
					if ($_value !== '' && !filter_var($_value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
						throw new Exception($_label . ' : ' . __('adresse IPv6 invalide', __FILE__));
					}
					return $_value;
				};
				// Réglage absent de la requête = inchangé (un interrupteur de la fenêtre n'envoie que son réglage)
				$param = function ($_key, $_current) {
					$value = init($_key, '');
					return ($value === '' || $value === null) ? (bool) $_current : ($value == 1);
				};
				$changed = false;
				if ($ipv6 !== null) {
					// Préfixes relus sur la box (jamais ceux envoyés par la fenêtre) : seul le Next Hop de chaque préfixe change
					$nextHops = init('next_hop', array());
					$nextHops = is_array($nextHops) ? array_values($nextHops) : array();
					$delegations = array();
					foreach (array_values((array) ($ipv6['delegations'] ?? array())) as $index => $delegation) {
						$delegations[] = array(
							'prefix' => (string) ($delegation['prefix'] ?? ''),
							'next_hop' => array_key_exists($index, $nextHops) ? $checkIp($nextHops[$index], __('Next Hop', __FILE__) . ' ' . ($delegation['prefix'] ?? '')) : (string) ($delegation['next_hop'] ?? ''),
						);
					}
					$data = array();
					$firewall = $param('firewall', !empty($ipv6['ipv6_firewall']));
					if ($firewall !== !empty($ipv6['ipv6_firewall'])) {
						$data['ipv6_firewall'] = $firewall;
					}
					// Firewall sur les préfixes secondaires : seulement si la box le propose, désactivé avec le firewall
					if (array_key_exists('ipv6_prefix_firewall', $ipv6)) {
						$prefixFirewall = $firewall && $param('prefix_firewall', !empty($ipv6['ipv6_prefix_firewall']));
						if ($prefixFirewall !== !empty($ipv6['ipv6_prefix_firewall'])) {
							$data['ipv6_prefix_firewall'] = $prefixFirewall;
						}
					}
					foreach ($delegations as $index => $delegation) {
						if ($delegation['next_hop'] !== (string) ($ipv6['delegations'][$index]['next_hop'] ?? '')) {
							$data['delegations'] = $delegations;
							break;
						}
					}
					if (!empty($data)) {
						Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . __('Configuration IPv6', __FILE__) . ' ::/fg: ' . implode(', ', array_keys($data)));
						if ($Free_API->universal_put(null, 'universal_put', null, null, 'connection/ipv6/config/', 'PUT', $data) !== true) {
							throw new Exception(__('La Freebox a refusé la modification (voir le log du plugin)', __FILE__));
						}
						$changed = true;
					}
				}
				if ($dhcpv6 !== null) {
					$data = array();
					$enabled = $param('dhcpv6', !empty($dhcpv6['enabled']));
					if (array_key_exists('enabled', $dhcpv6) && $enabled !== !empty($dhcpv6['enabled'])) {
						$data['enabled'] = $enabled;
					}
					if (array_key_exists('use_custom_dns', $dhcpv6) && init('custom_dns', '') !== '') {
						$customDns = (init('custom_dns') == 1);
						$oldDns = array_values(array_map('strval', (array) ($dhcpv6['dns'] ?? array())));
						$dns = $oldDns;
						if ($customDns) {
							$dns[0] = $checkIp(init('dns1'), __('Serveur DNS IPv6 primaire', __FILE__));
							$dns[1] = $checkIp(init('dns2'), __('Serveur DNS IPv6 secondaire', __FILE__));
							if ($dns[0] === '') {
								throw new Exception(__('Serveur DNS IPv6 primaire', __FILE__) . ' : ' . __('obligatoire avec les serveurs DNS IPv6 personnalisés', __FILE__));
							}
						}
						if ($customDns !== !empty($dhcpv6['use_custom_dns'])) {
							$data['use_custom_dns'] = $customDns;
						}
						if ($dns !== $oldDns) {
							$data['dns'] = $dns;
						}
					}
					if (!empty($data)) {
						Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . __('Configuration DHCPv6', __FILE__) . ' ::/fg: ' . implode(', ', array_keys($data)));
						if ($Free_API->universal_put(null, 'universal_put', null, null, 'dhcpv6/config/', 'PUT', $data) !== true) {
							throw new Exception(__('La Freebox a refusé la modification (voir le log du plugin)', __FILE__));
						}
						$changed = true;
					}
				}
				if ($changed) {
					list($ipv6, $dhcpv6) = $readIpv6(); // valeurs relues sur la box
				}
			}
			// Info "État Firewall IPv6" de Gestion réseau à jour ; widget redessiné (cache vidé, comme refresh_management_incoming) si l'état change
			// ou après une modification : nouvelle valeur prise dans la réponse de la box, pas relue sur la commande
			$firewallCmd = $management->getCmd('info', 'ipv6_firewall');
			$firewallBefore = is_object($firewallCmd) ? (string) $firewallCmd->execCmd() : '';
			if (Free_Refresh::refresh_management_ipv6($management, $Free_API, $ipv6) !== null && is_object($firewallCmd)) {
				$firewallAfter = !empty($ipv6['ipv6_firewall']) ? '1' : '0';
				if (init('action') == 'UpdateIpv6' || $firewallAfter !== $firewallBefore) {
					$management->emptyCacheWidget();
					$management->refreshWidget();
				}
			}
			ajax::success(array(
				'admin' => $isAdmin ? 1 : 0,
				'ipv6' => ($ipv6 === null) ? null : array(
					'firewall' => !empty($ipv6['ipv6_firewall']),
					'prefix_firewall' => array_key_exists('ipv6_prefix_firewall', $ipv6) ? !empty($ipv6['ipv6_prefix_firewall']) : null, // null : option absente de cette box
					'll' => (string) ($ipv6['ipv6ll'] ?? ''),
					'delegations' => array_values(array_map(function ($_delegation) {
						return array('prefix' => (string) ($_delegation['prefix'] ?? ''), 'next_hop' => (string) ($_delegation['next_hop'] ?? ''));
					}, (array) ($ipv6['delegations'] ?? array()))),
				),
				'dhcpv6' => ($dhcpv6 === null) ? null : array(
					'enabled' => array_key_exists('enabled', $dhcpv6) ? !empty($dhcpv6['enabled']) : null,
					'custom_dns' => array_key_exists('use_custom_dns', $dhcpv6) ? !empty($dhcpv6['use_custom_dns']) : null,
					'dns' => array_values(array_map('strval', (array) ($dhcpv6['dns'] ?? array()))),
				),
			));
			break;
		case 'UpdateDhcp':
			// Fenêtre "Réseau local" : option DHCP modifiable (comme les commandes On / Off de Gestion réseau), administrateur uniquement
			$management = eqLogic::byId(init('id'));
			if (!is_object($management) || $management->getEqType_name() != 'Freebox_OS' || $management->getLogicalId() != 'management') {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			$option = init('option');
			if (!in_array($option, array('sticky_assign', 'always_broadcast', 'ignore_out_of_range_hint'), true)) {
				throw new Exception(__('Option DHCP inconnue', __FILE__) . ' : ' . $option);
			}
			$enabled = (init('value') == 1);
			Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ ' . __('Option DHCP', __FILE__) . ' ::/fg: ' . $option . ' ───▶︎ ' . ($enabled ? 1 : 0));
			$Free_API = new Free_API();
			$result = $Free_API->universal_put($enabled, 'universalAPI', null, null, $option, null, 'dhcp/config/');
			if (!is_array($result) || empty($result['success'])) {
				throw new Exception(__('La Freebox a refusé la modification (voir le log du plugin)', __FILE__));
			}
			// Valeur relue dans la réponse de la box, info de Gestion réseau mise à jour (widget)
			$value = isset($result['result'][$option]) ? !empty($result['result'][$option]) : $enabled;
			$management->checkAndUpdateCmd($option, $value ? 1 : 0);
			ajax::success(array('option' => $option, 'value' => $value ? 1 : 0));
			break;
		case 'Incoming':
		case 'UpdateIncoming':
			// Fenêtre "Connexions entrantes" (desktop/modal/incoming.php) ouverte depuis le widget Gestion réseau ; id = équipement Gestion réseau
			$management = eqLogic::byId(init('id'));
			if (!is_object($management) || $management->getEqType_name() != 'Freebox_OS' || $management->getLogicalId() != 'management' || (!$isAdmin && !$management->hasRight('r'))) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			$Free_API = new Free_API();
			if (init('action') == 'UpdateIncoming') {
				if ($Free_API->incoming('PUT', trim(init('service')), init('enabled') == 1) !== true) {
					throw new Exception(__('La Freebox a refusé la modification de la connexion entrante', __FILE__) . ' (' . __('voir le log du plugin', __FILE__) . ')');
				}
				Free_Refresh::refresh_management_incoming($management, $Free_API); // commandes et widget mis à jour
				ajax::success(true);
			}
			$list = $Free_API->incoming('GET');
			if ($list === false) {
				throw new Exception(__('Connexions entrantes non disponibles (voir le log du plugin)', __FILE__));
			}
			$services = array();
			foreach ($list as $incoming) {
				if (!isset($incoming['id'])) continue;
				$services[] = array(
					'id' => (string) $incoming['id'],
					'name' => Free_Refresh::incomingName($incoming),
					'proto' => Free_Refresh::incomingProto($incoming),
					'port' => (string) ($incoming['in_port'] ?? ''),
					'enabled' => !empty($incoming['enabled']),
					'readonly' => !empty($incoming['readonly']),
					'running' => !empty($incoming['active']), // service en cours d'utilisation sur la box (lecture seule)
				);
			}
			usort($services, function ($_a, $_b) {
				return strnatcasecmp($_a['name'], $_b['name']);
			});
			ajax::success($services);
			break;
		case 'Contacts':
		case 'AddContact':
		case 'DeleteContact':
			// Fenêtre "Contacts" (desktop/modal/contacts.php) ouverte depuis le widget Téléphone ; id = équipement Téléphone
			// Lecture : tout utilisateur ayant les droits sur l'équipement ; ajout et suppression : administrateur uniquement ($readActions)
			$phone = eqLogic::byId(init('id'));
			if (!is_object($phone) || $phone->getEqType_name() != 'Freebox_OS' || $phone->getLogicalId() != 'phone' || (!$isAdmin && !$phone->hasRight('r'))) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			$Free_API = new Free_API();
			$Free_API->eqName = $phone->getName();
			if (init('action') == 'AddContact') {
				$first = trim((string) init('first_name'));
				$last = trim((string) init('last_name'));
				$company = trim((string) init('company'));
				$number = str_replace(array(' ', '.', '-', '(', ')'), '', trim((string) init('number')));
				if ($first === '' && $last === '' && $company === '') {
					throw new Exception(__('Saisir le prénom, le nom ou la société du contact', __FILE__));
				}
				if ($number !== '' && !preg_match('/^\+?[0-9]{2,20}$/', $number)) {
					throw new Exception(__('Numéro de téléphone invalide', __FILE__) . ' : ' . init('number'));
				}
				$result = $Free_API->contacts('POST', array('first_name' => $first, 'last_name' => $last, 'company' => $company, 'number' => $number, 'type' => init('type')));
				if (!is_int($result)) {
					throw new Exception($result);
				}
			} elseif (init('action') == 'DeleteContact') {
				if ($Free_API->contacts('DELETE', (int) init('contact')) !== true) {
					throw new Exception(__('La Freebox a refusé la suppression du contact', __FILE__) . ' (' . __('voir le log du plugin', __FILE__) . ')');
				}
			}
			// Liste relue sur la box, commandes "Nb Contacts" et "Liste des contacts" mises à jour
			$contacts = Free_Refresh::refresh_phone_contacts($phone, $Free_API);
			if ($contacts === false) {
				// Commandes Contacts absentes ou droit noté refusé : liste lue quand même (droit accordé depuis, ou message d'erreur)
				$contacts = $Free_API->contacts('GET');
			}
			if ($contacts === 'insufficient_rights') {
				throw new Exception(__('Droit "Accès aux contacts" non accordé à l\'application dans Freebox OS', __FILE__));
			}
			if (!is_array($contacts)) {
				throw new Exception(__('Contacts non disponibles (voir le log du plugin)', __FILE__));
			}
			ajax::success(Free_Refresh::contactsSort($contacts));
			break;
		case 'DMZ':
			// DMZ de la box (fenêtre outil réseau) : lecture pour tout utilisateur ayant les droits sur l'appareil
			$getCmd(init('id'));
			$dmz = (new Free_API())->DMZ('GET');
			if ($dmz === false) {
				throw new Exception(__('DMZ non disponible (voir le log du plugin)', __FILE__));
			}
			ajax::success($dmz);
			break;
		case 'UpdateDMZ':
			// Activation (IP obligatoire) ou désactivation de la DMZ : administrateur uniquement
			$getCmd(init('id'));
			$enabled = (init('enabled') == 1);
			$ip = trim(init('ip'));
			if ($enabled && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
				throw new Exception(__('Adresse IPv4 invalide', __FILE__) . ' : ' . $ip);
			}
			if ((new Free_API())->DMZ('PUT', $enabled, $enabled ? $ip : null) !== true) {
				throw new Exception(__('La Freebox a refusé la modification de la DMZ (voir le log du plugin)', __FILE__));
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
			$ssid = '';
			$accessPoint = $host['access_point'] ?? array();
			if (($accessPoint['connectivity_type'] ?? '') == 'wifi') {
				$wifi = $accessPoint['wifi_information'] ?? array();
				$bands = array('2d4g' => '2,4 GHz', '5g' => '5 GHz', '6g' => '6 GHz', '60g' => '60 GHz');
				$details = array();
				// Nom du réseau Wifi (SSID) renvoyé à part : masqué dans la fenêtre, oeil pour l'afficher
				$ssid = $wifi['ssid'] ?? '';
				if (!empty($wifi['band'])) {
					$details[] = $bands[$wifi['band']] ?? $wifi['band'];
				}
				if (isset($wifi['signal']) && is_numeric($wifi['signal'])) {
					$details[] = $wifi['signal'] . ' dBm';
				}
				$connection = 'Wifi' . (empty($details) ? '' : ' (' . implode(' - ', $details) . ')');
			} elseif (($accessPoint['connectivity_type'] ?? '') == 'ethernet') {
				// Vitesse du lien en Mb/s (ethernet_information.speed) : "Ethernet (1 Gb/s)"
				$speed = $accessPoint['ethernet_information']['speed'] ?? null;
				$connection = 'Ethernet' . (is_numeric($speed) && $speed > 0 ? ' (' . ($speed >= 1000 ? str_replace('.', ',', (string) round($speed / 1000, 1)) . ' Gb/s' : $speed . ' Mb/s') . ')' : '');
			} elseif ($cmd->getConfiguration('wifiband', '') != '') {
				$connection = 'Wifi (' . $cmd->getConfiguration('wifiband') . ')';
			}
			// Trafic depuis la connexion de l'appareil à son point d'accès (compteurs remis à zéro à chaque reconnexion) ;
			// compteurs vus du point d'accès : tx_bytes = envoyé à l'appareil (reçu par l'appareil), rx_bytes = envoyé par l'appareil
			$formatBytes = function ($_bytes) {
				$units = array('o', 'ko', 'Mo', 'Go', 'To');
				$value = (float) $_bytes;
				$unit = 0;
				while ($value >= 1000 && $unit < count($units) - 1) {
					$value /= 1000;
					$unit++;
				}
				return str_replace('.', ',', (string) round($value, $unit > 0 ? 1 : 0)) . ' ' . $units[$unit];
			};
			$traffic = '';
			if (isset($accessPoint['tx_bytes'], $accessPoint['rx_bytes']) && is_numeric($accessPoint['tx_bytes']) && is_numeric($accessPoint['rx_bytes'])) {
				$traffic = __('Reçu', __FILE__) . ' ' . $formatBytes($accessPoint['tx_bytes']) . ' - ' . __('Envoyé', __FILE__) . ' ' . $formatBytes($accessPoint['rx_bytes']);
			}
			// Types de périphériques proposés : liste de la commande "Sélection Type de périphérique" (Gestion réseau), format type|nom;type|nom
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
				// Commande historisée : clic sur l'icône de l'appareil = fenêtre Historique du core
				'historized' => ($cmd->getIsHistorized() == 1),
				'icon' => $icon,
				// Sans réponse de la box : valeur de la commande (1 = connecté)
				'active' => isset($host['active']) ? (bool) $host['active'] : ($cmd->execCmd() == 1),
				'name' => $host['primary_name'] ?? $cmd->getName(),
				'state' => $state,
				'host_type' => $host['host_type'] ?? $cmd->getConfiguration('host_type', ''),
				// Catégorie : nom traduit et icône (Free_Refresh::networkTypesInfo), sinon code de la box
				'host_category' => Free_Refresh::networkTypesInfo()['categories'][(string) $cmd->getConfiguration('host_category', '')]['name'] ?? $cmd->getConfiguration('host_category', ''),
				'host_category_icon' => Free_Refresh::networkTypesInfo()['categories'][(string) $cmd->getConfiguration('host_category', '')]['icon'] ?? '',
				'vendor' => $host['vendor_name'] ?? '',
				'mac' => $host['l2ident']['id'] ?? $cmd->getConfiguration('mac_address', ''),
				'ipv4' => $ipv4,
				'ipv6' => $ipv6,
				'connection' => $connection,
				'ssid' => $ssid,
				'traffic' => $traffic,
				// Profil de contrôle parental : réponse de la box, sinon configuration "control_parental" de la commande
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
			Free_Update::UpdateAction('start', 'action', null, $management, array(), $start);
			ajax::success(true);
			break;
		case 'GetPlanning':
		case 'SetPlanning':
			// Fenêtre planning (desktop/modal/planning.php) : mode de veille (system), Wifi, téléchargements ou bandeau LED (LCD), sous forme de grille 7 jours (contrôle parental : ParentalRules)
			// Lecture : tout utilisateur ayant les droits sur l'équipement ; modification : administrateur (contrôlé en début de fichier)
			$eqLogic = eqLogic::byId(init('id'));
			if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'Freebox_OS') {
				throw new Exception(__('Équipement introuvable', __FILE__) . ' : ' . init('id'));
			}
			if (!$isAdmin && !$eqLogic->hasRight('r')) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			// Lecture centralisée dans Free_Refresh (refresh_system / refresh_wifi / refresh_download / refresh_LCD), qui met aussi à jour les commandes
			$type = (string) init('type');
			if (!in_array($type, array('system', 'wifi', 'downloads', 'LCD'), true) || $eqLogic->getLogicalId() != $type) {
				throw new Exception(__('Planning inconnu', __FILE__) . ' : ' . $type);
			}
			$read = Free_Refresh::RefreshInformation($eqLogic->getId(), 'planning');
			$info = null; // information affichée sous le titre
			$controls = array(); // réglages affichés au-dessus de la grille (interrupteur, liste de choix)
			switch ($type) {
				case 'system':
				case 'wifi':
					// system : mode de veille standby/config lu par refresh_system (grille vrai / faux, true = veille), mapping[0] = lundi 0:00
					// wifi : ancienne planification wifi/planning lue par refresh_wifi (grille "on" / "off"), box sans mode de veille
					$planning = $read;
					if (!is_array($planning) || !isset($planning['mapping'])) {
						throw new Exception(($type == 'system') ? __('Mode de veille indisponible', __FILE__) : __('Planning Wifi indisponible', __FILE__));
					}
					$resolution = (int) $planning['resolution'];
					$mapping = ($type == 'system') ? array_map(function ($_slot) {
						return $_slot ? 'off' : 'on';
					}, $planning['mapping']) : $planning['mapping'];
					$states = ($type == 'system') ? array(
						array('value' => 'on', 'label' => __('Activé', __FILE__), 'color' => 'var(--fbxPlanning-wifi-on, rgb(76, 168, 52))'),
						array('value' => 'off', 'label' => __('En veille', __FILE__), 'color' => 'var(--fbxPlanning-wifi-off, var(--al-danger-color, rgb(190, 0, 0)))'),
					) : array(
						array('value' => 'on', 'label' => __('Wifi actif', __FILE__), 'color' => 'var(--fbxPlanning-wifi-on, rgb(76, 168, 52))'),
						array('value' => 'off', 'label' => __('Wifi en veille', __FILE__), 'color' => 'var(--fbxPlanning-wifi-off, var(--al-danger-color, rgb(190, 0, 0)))'),
					);
					$info = !empty($planning['use_planning']) ? __('Planning activé', __FILE__) : __('Planning désactivé : il ne sera pris en compte qu\'une fois activé', __FILE__);
					// Réglages affichés au-dessus de la grille : commandes Jeedom de l'équipement (exécutées par la fenêtre)
					$on = $eqLogic->getCmd('action', 'use_planningOn');
					$off = $eqLogic->getCmd('action', 'use_planningOff');
					if (is_object($on) && is_object($off)) {
						$controls[] = array('type' => 'toggle', 'label' => __('Planification', __FILE__), 'icon' => 'fas fa-calendar-alt', 'on' => $on->getId(), 'off' => $off->getId(), 'value' => !empty($planning['use_planning']));
					}
					// Type de mise en veille : liste de la commande "Choix Mode de veille planning" (sans "Désactiver la planification", déjà gérée par l'interrupteur)
					$mode = $eqLogic->getCmd('action', 'mode_planning');
					if (is_object($mode)) {
						$modeState = $eqLogic->getCmd('info', 'planning_mode');
						// Mode actuel : code lu dans standby/config, sinon commande info (code ou libellé)
						$current = (string) ($planning['planning_mode'] ?? (is_object($modeState) ? $modeState->execCmd() : ''));
						$list = array();
						$value = '';
						foreach (explode(';', (string) $mode->getConfiguration('listValue', '')) as $entry) {
							$part = explode('|', $entry, 2);
							if (trim($part[0]) === '' || $part[0] === 'off') {
								continue;
							}
							$list[] = array('value' => $part[0], 'label' => $part[1] ?? $part[0]);
							if ($current !== '' && (strcasecmp($current, $part[0]) == 0 || strcasecmp($current, (string) ($part[1] ?? '')) == 0)) {
								$value = $part[0];
							}
						}
						// Mode renvoyé par la box absent de la liste (ex. "standby") : ajouté pour rester affiché
						if ($value === '' && isset($planning['planning_mode']) && $current !== '') {
							$list[] = array('value' => $current, 'label' => $current);
							$value = $current;
						}
						if (!empty($list)) {
							$controls[] = array('type' => 'select', 'label' => __('Type de mise en veille', __FILE__), 'icon' => 'fas fa-moon', 'id' => $mode->getId(), 'list' => $list, 'value' => $value);
						}
					}
					break;
				case 'downloads':
					// downloads/config : throttling.schedule = 168 créneaux d'une heure, à partir du lundi 0:00
					$config = $read;
					if (!is_array($config) || !isset($config['throttling']['schedule'])) {
						throw new Exception(__('Planning des téléchargements indisponible', __FILE__));
					}
					$resolution = 24;
					$mapping = $config['throttling']['schedule'];
					$states = array(
						array('value' => 'normal', 'label' => __('Normal', __FILE__), 'color' => 'var(--fbxPlanning-dl-normal, rgb(150, 201, 39))'),
						array('value' => 'slow', 'label' => __('Lent', __FILE__), 'color' => 'var(--fbxPlanning-dl-slow, rgb(240, 160, 60))'),
						array('value' => 'hibernate', 'label' => __('Arrêt', __FILE__), 'color' => 'var(--fbxPlanning-dl-hibernate, rgb(220, 70, 60))'),
					);
					$info = (($config['throttling']['mode'] ?? '') == 'schedule') ? __('Mode Planning actif', __FILE__) : __('Mode Planning inactif : il ne sera pris en compte qu\'une fois ce mode choisi', __FILE__);
					break;
				case 'LCD':
					// ledstrip/planning (lu par refresh_LCD, gardé en cache) : grille vrai / faux, true = planning en vigueur (bandeau éteint), mapping[0] = lundi 0:00
					$planning = $read;
					if (!is_array($planning) || !isset($planning['mapping'])) {
						throw new Exception(__('Planning du bandeau LED indisponible', __FILE__));
					}
					$resolution = (int) $planning['resolution'];
					$mapping = array_map(function ($_slot) {
						return $_slot ? 'off' : 'on';
					}, $planning['mapping']);
					$states = array(
						array('value' => 'on', 'label' => __('Bandeau allumé', __FILE__), 'color' => 'var(--fbxPlanning-led-on, rgb(76, 168, 52))'),
						array('value' => 'off', 'label' => __('Bandeau éteint', __FILE__), 'color' => 'var(--fbxPlanning-led-off, var(--al-danger-color, rgb(190, 0, 0)))'),
					);
					$info = !empty($planning['use_planning']) ? __('Planning activé', __FILE__) : __('Planning désactivé : il ne sera pris en compte qu\'une fois activé', __FILE__);
					$on = $eqLogic->getCmd('action', 'ledstrip_use_planningOn');
					$off = $eqLogic->getCmd('action', 'ledstrip_use_planningOff');
					if (is_object($on) && is_object($off)) {
						$controls[] = array('type' => 'toggle', 'label' => __('Planification', __FILE__), 'icon' => 'fas fa-calendar-alt', 'on' => $on->getId(), 'off' => $off->getId(), 'value' => !empty($planning['use_planning']));
					}
					break;
				default:
					throw new Exception(__('Planning inconnu', __FILE__) . ' : ' . $type);
			}
			if ($resolution <= 0 || count($mapping) != 7 * $resolution) {
				throw new Exception(__('Planning reçu de la box invalide', __FILE__));
			}
			if (init('action') == 'GetPlanning') {
				ajax::success(array('type' => $type, 'name' => $eqLogic->getName(), 'resolution' => $resolution, 'states' => $states, 'mapping' => array_values($mapping), 'info' => $info, 'controls' => $controls));
			}

			// Enregistrement : grille complète envoyée par la fenêtre, contrôlée avant envoi à la box
			$new = json_decode((string) init('mapping'), true);
			$values = array_column($states, 'value');
			if (!is_array($new) || count($new) != 7 * $resolution || count(array_diff(array_unique($new), $values)) > 0) {
				throw new Exception(__('Planning envoyé invalide', __FILE__));
			}
			$new = array_values($new);
			Free_API::log('Freebox_OS', 'debug', ':fg-info:───▶︎ [' . __('Planning', __FILE__) . '] ::/fg: ' . $type . ' - ' . $eqLogic->getName());
			// Envoi centralisé dans Free_Update (update_wifi / update_download / update_LCD), suivi de la mise à jour des commandes
			$ok = Free_Update::UpdateAction('planning', 'action', null, $eqLogic, array('mapping' => $new), null);
			if ($ok !== true) {
				throw new Exception(__('La box a refusé le planning, voir le log du plugin', __FILE__));
			}
			ajax::success(true);
			break;
		case 'ParentalRules':
		case 'ParentalRuleSave':
		case 'ParentalRuleDelete':
		case 'ParentalHolidays':
			// Fenêtre des pauses planifiées d'un profil (desktop/modal/planning.parental.php) : règles network_control/{id}/rules et vacances du profil, comme dans Freebox OS
			// Lecture : tout utilisateur ayant les droits sur l'équipement ; modification : administrateur (contrôlé en début de fichier)
			$eqLogic = eqLogic::byId(init('id'));
			if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'Freebox_OS' || $eqLogic->getConfiguration('type') != 'parental') {
				throw new Exception(__('Profil du contrôle parental introuvable', __FILE__) . ' : ' . init('id'));
			}
			if (!$isAdmin && !$eqLogic->hasRight('r')) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			// Profil et pauses lus par Free_Refresh::refresh_parental (équipement mis à jour au passage)
			$planning = Free_Refresh::RefreshInformation($eqLogic->getId(), 'rules');
			if (!is_array($planning)) {
				throw new Exception(__('Pauses planifiées indisponibles (équipement désactivé ou profil introuvable sur la box)', __FILE__));
			}
			// Vacances scolaires du profil : une seule zone (comme dans Freebox OS), les autres jours particuliers (jours fériés) sont conservés
			$zones = array('a' => ':fr_school_holidays_a', 'b' => ':fr_school_holidays_b', 'c' => ':fr_school_holidays_c', 'corse' => ':fr_school_holidays_corse');
			$cdayranges = array();
			foreach ((array) ($planning['control']['cdayranges'] ?? array()) as $cdayrange) {
				foreach (explode(',', (string) $cdayrange) as $cday) {
					if (trim($cday) !== '') {
						$cdayranges[] = trim($cday);
					}
				}
			}
			$holidays = (string) (array_search(current(array_intersect($cdayranges, $zones)), $zones, true) ?: '');
			if (init('action') == 'ParentalRules') {
				ajax::success(array(
					'name' => $eqLogic->getName(),
					'rules' => $planning['rules'],
					'cdayranges' => !empty($cdayranges), // "Vacances scolaires" utilisable seulement si le profil a des jours particuliers
					'holidays' => $holidays, // zone des vacances scolaires (a, b, c, corse) ou vide
					'resolution' => (int) ($planning['control']['resolution'] ?? 288),
				));
			}
			if (init('action') == 'ParentalHolidays') {
				$zone = (string) init('holidays');
				if ($zone !== '' && !isset($zones[$zone])) {
					throw new Exception(__('Zone de vacances invalide', __FILE__) . ' : ' . $zone);
				}
				$control = $planning['control'];
				$control['cdayranges'] = array_values(array_diff($cdayranges, $zones));
				if ($zone !== '') {
					$control['cdayranges'][] = $zones[$zone];
				}
				// Envoi par Free_Update::update_parental, puis équipement relu (commande Vacances)
				if (Free_Update::UpdateAction('holidays', 'action', null, $eqLogic, array('control' => $control), null) !== true) {
					throw new Exception(__('La box a refusé les vacances, voir le log du plugin', __FILE__));
				}
				ajax::success(true);
			}
			$ruleId = trim((string) init('rule_id'));
			if ($ruleId !== '' && !ctype_digit($ruleId)) {
				throw new Exception(__('Pause invalide', __FILE__));
			}
			if (init('action') == 'ParentalRuleDelete') {
				if ($ruleId === '') {
					throw new Exception(__('Pause invalide', __FILE__));
				}
				// Suppression par Free_Update::update_parental, puis état du profil relu
				if (Free_Update::UpdateAction('rule_delete', 'action', null, $eqLogic, array('rule_id' => $ruleId), null) !== true) {
					throw new Exception(__('La box a refusé la suppression, voir le log du plugin', __FILE__));
				}
				ajax::success(true);
			}
			// Ajout / modification : heures en secondes multiples de 5 minutes (0 en fin = minuit), 8 jours (le 8e = vacances / jours particuliers)
			$name = trim((string) init('name'));
			$startTime = filter_var(init('start_time'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 0, 'max_range' => 86399)));
			$endTime = filter_var(init('end_time'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 0, 'max_range' => 86399)));
			$weekdays = json_decode((string) init('weekdays'), true);
			if ($name === '') {
				throw new Exception(__('Le nom de la pause est obligatoire', __FILE__));
			}
			// Noms en double interdits (la box les accepte) : contrôle à l'ajout et quand le nom est modifié, sans tenir compte des majuscules
			$nameKey = mb_strtolower($name);
			$currentName = null;
			foreach ($planning['rules'] as $item) {
				if ($ruleId !== '' && (string) ($item['id'] ?? '') === $ruleId) {
					$currentName = mb_strtolower(trim((string) ($item['name'] ?? '')));
				}
			}
			if ($currentName !== $nameKey) {
				foreach ($planning['rules'] as $item) {
					if ((string) ($item['id'] ?? '') !== $ruleId && mb_strtolower(trim((string) ($item['name'] ?? ''))) === $nameKey) {
						throw new Exception(__('Une pause porte déjà ce nom', __FILE__) . ' : ' . $name);
					}
				}
			}
			if ($startTime === false || $endTime === false || $startTime % 300 != 0 || $endTime % 300 != 0) {
				throw new Exception(__('Heures invalides (pas de 5 minutes)', __FILE__));
			}
			if ($startTime == $endTime) {
				throw new Exception(__('L\'heure de fin doit être différente de l\'heure de début', __FILE__));
			}
			if (!is_array($weekdays) || count($weekdays) != 8) {
				throw new Exception(__('Jours invalides', __FILE__));
			}
			$weekdays = array_map(function ($_day) {
				return (bool) $_day;
			}, array_values($weekdays));
			if (!in_array(true, $weekdays, true)) {
				throw new Exception(__('Choisissez au moins un jour', __FILE__));
			}
			$rule = array('name' => $name, 'start_time' => $startTime, 'end_time' => $endTime, 'weekdays' => $weekdays, 'enabled' => (init('enabled') == '1'));
			if ($ruleId === '') {
				$rule['mode'] = 'denied'; // pause = accès bloqué
				$ok = Free_Update::UpdateAction('rule_add', 'action', null, $eqLogic, array('rule' => $rule), null);
			} else {
				// Modification : règle actuelle de la box reprise (mode, id...), seuls les champs de la fenêtre changent
				$current = null;
				foreach ($planning['rules'] as $item) {
					if ((string) ($item['id'] ?? '') === $ruleId) {
						$current = $item;
					}
				}
				if ($current === null) {
					throw new Exception(__('Pause introuvable sur la box', __FILE__) . ' : ' . $ruleId);
				}
				$ok = Free_Update::UpdateAction('rule_update', 'action', null, $eqLogic, array('rule_id' => $ruleId, 'rule' => array_merge($current, $rule)), null);
			}
			// Envoi par Free_Update::update_parental, état du profil (mode en cours, prochain changement) relu ensuite
			if ($ok !== true) {
				throw new Exception(__('La box a refusé la pause, voir le log du plugin', __FILE__));
			}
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
		case 'ResetDisplay':
			// Page du plugin (administrateur) : affichage des équipements standards et de leurs commandes repris des fichiers JSON, sans requête vers la box
			ajax::success(Freebox_OS::resetDisplay());
			break;
		case 'SearchDebugTile':
			Free_CreateTil::createTil('Tiles_debug');
			ajax::success(true);
			break;
		// Pièces de la Freebox (Tiles) et objet Jeedom associé à chacune (étape Freebox Delta de l'assistant d'appairage)
		case 'SearchTile_group':
			// Erreur (box injoignable, pas de partie domotique...) : liste vide, sans bloquer l'assistant
			try {
				$pieces = Free_CreateTil::createTil('Tiles_group');
			} catch (Throwable $e) {
				Free_API::log('Freebox_OS', 'warning', __('Liste des pièces indisponible', __FILE__) . ' : ' . $e->getMessage());
				$pieces = array();
			}
			$config = config::byKey('FREEBOX_PIECE', 'Freebox_OS', array());
			$result = array(
				"piece" => is_array($pieces) ? array_values($pieces) : array(),
				"config" => is_array($config) ? $config : array()
			);
			ajax::success($result);
			break;
		case 'SearchArchi':
			// Recherche complète des équipements standards, players compris
			Free_CreateEq::createEq();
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
			// Widget Gestion réseau : choix mémorisés en une fois (comme les commandes select / message), puis "Modifier Appareil"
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
				"Airmedia" => config::byKey('FREEBOX_AIRMEDIA', 'Freebox_OS', 0),
				"LogLevel" => log::getLogLevel('Freebox_OS'),
				"API" => config::byKey('FREEBOX_API', 'Freebox_OS'),
				// Appairage fait : jeton d'application présent (vidé par Freebox_OS::resetAppairage) ; bloque le passage aux Droits si absent
				"hasToken" => config::byKey('FREEBOX_SERVER_APP_TOKEN', 'Freebox_OS') !== '',
			);
			ajax::success($result);
			break;
		case 'GetSettingTiles':
			$result = array(
				"CronTiles" => config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS'),
			);
			ajax::success($result);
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
			// Création de l'équipement Air Média lors de la recherche (fonctionnement aléatoire selon les players)
			config::save('FREEBOX_AIRMEDIA', (init('Airmedia') == 1) ? 1 : 0, 'Freebox_OS');
			// Connexion sécurisée active : nouvelle adresse testée, retour en HTTP si le certificat ne peut pas être vérifié
			// (adresse IP, autre nom...), sinon plus aucune requête ne passerait
			$httpsOff = '';
			if (Free_API::isHttps()) {
				$test = Free_API::testHttps();
				if (!$test['success']) {
					config::save('FREEBOX_HTTPS', 0, 'Freebox_OS');
					$httpsOff = $test['error'] . ($test['hint'] != '' ? ' - ' . $test['hint'] : '');
					Free_API::log('Freebox_OS', 'warning', __('Connexion sécurisée (HTTPS) désactivée, la Freebox ne répond pas en HTTPS avec cette adresse', __FILE__) . ' : ' . $httpsOff);
				}
			}
			ajax::success(array('https_off' => $httpsOff));
			break;
		// Connexion sécurisée (étape Sécurité de l'assistant d'appairage) : option, test (sans authentification), enregistrement
		case 'GetHttps':
			ajax::success(array(
				'https' => Free_API::isHttps() ? 1 : 0,
				'ip' => config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS'),
			));
			break;
		case 'TestHttps':
			ajax::success(Free_API::testHttps());
			break;
		case 'SetHttps':
			$enable = (init('https') == 1);
			// Activation seulement si le test réussit : sinon plus aucune requête ne passerait
			if ($enable) {
				$test = Free_API::testHttps();
				if (!$test['success']) {
					throw new Exception(__('Connexion sécurisée impossible', __FILE__) . ' : ' . $test['error'] . ($test['hint'] != '' ? ' - ' . $test['hint'] : ''));
				}
			}
			$changed = (Free_API::isHttps() !== $enable);
			config::save('FREEBOX_HTTPS', $enable ? 1 : 0, 'Freebox_OS');
			Free_API::log('Freebox_OS', 'info', '───▶︎ ' . __('Connexion sécurisée (HTTPS)', __FILE__) . ' : ' . ($enable ? __('activée', __FILE__) : __('désactivée', __FILE__)));
			// Démon relancé pour rouvrir le WebSocket avec le nouveau protocole
			$restart = false;
			if ($changed && Freebox_OS::deamon_info()['state'] == 'ok') {
				Freebox_OS::deamon_start();
				$restart = true;
			}
			ajax::success(array('https' => $enable ? 1 : 0, 'restart' => $restart));
			break;
		case 'SecurityAudit':
			// Diagnostic de sécurité de la box (étape Sécurité de l'appairage) : lecture seule, plusieurs requêtes à la box.
			// Chaque contrôle renvoie un statut (ok / warning / info / na) et, le cas échéant, une correction réutilisant les actions existantes
			// (fix.type 'incoming' = UpdateIncoming sur une ou plusieurs connexions entrantes ; 'ipv6_firewall' = UpdateIpv6 firewall=1).
			if (!$isAdmin) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			$Free_API = new Free_API();
			// Connexions entrantes (fw/incoming) indexées par id
			$incomingList = $Free_API->incoming('GET');
			$incoming = array();
			if (is_array($incomingList)) {
				foreach ($incomingList as $rule) {
					if (isset($rule['id'])) {
						$incoming[(string) $rule['id']] = array(
							'enabled' => !empty($rule['enabled']),
							'active' => !empty($rule['active']),
							'name' => Free_Refresh::incomingName($rule),
						);
					}
				}
			}
			$isEnabled = function ($_id) use ($incoming) {
				return isset($incoming[$_id]) && $incoming[$_id]['enabled'];
			};
			$isActive = function ($_id) use ($incoming) {
				return isset($incoming[$_id]) && $incoming[$_id]['active'];
			};
			$isPresent = function ($_id) use ($incoming) {
				return isset($incoming[$_id]);
			};
			$checks = array();

			// 1. Pare-feu IPv6 (connection/ipv6/config)
			$ipv6 = $Free_API->universal_get('universalAPI', null, null, 'connection/ipv6/config/', true, true, false);
			if (is_array($ipv6) && array_key_exists('ipv6_firewall', $ipv6)) {
				$fwOn = !empty($ipv6['ipv6_firewall']);
				$checks[] = array(
					'key' => 'ipv6_firewall', 'icon' => 'fas fa-shield-alt', 'label' => __('Pare-feu IPv6', __FILE__),
					'status' => $fwOn ? 'ok' : 'warning',
					'message' => $fwOn ? __('Le pare-feu IPv6 est activé.', __FILE__) : __('Le pare-feu IPv6 est désactivé : les appareils du réseau sont exposés en IPv6.', __FILE__),
					'fix' => $fwOn
						? array('type' => 'ipv6_firewall', 'enable' => 0, 'label' => __('Désactiver le pare-feu IPv6', __FILE__), 'tone' => 'risk', 'warn' => __('Vos appareils deviendront joignables depuis Internet en IPv6. À ne faire que si vous savez pourquoi.', __FILE__))
						: array('type' => 'ipv6_firewall', 'enable' => 1, 'label' => __('Activer le pare-feu IPv6', __FILE__), 'tone' => 'safe'),
				);
			} else {
				$checks[] = array('key' => 'ipv6_firewall', 'icon' => 'fas fa-shield-alt', 'label' => __('Pare-feu IPv6', __FILE__), 'status' => 'na', 'message' => __('Information indisponible (IPv6 non proposé par la box ou droits insuffisants).', __FILE__), 'fix' => null);
			}

			// 2. Accès distant Freebox OS (connexions entrantes http / https).
			// Avant de couper le HTTP : l'accès HTTPS distant de la box ET la liaison Jeedom↔Freebox (FREEBOX_HTTPS) doivent être en HTTPS, sinon risque de couper l'accès.
			$httpOn = $isEnabled('http');
			$httpsOn = $isEnabled('https');
			$jeedomHttps = Free_API::isHttps();
			if (!$httpOn && !$httpsOn) {
				$checks[] = array('key' => 'remote', 'icon' => 'fas fa-globe', 'label' => __('Accès distant Freebox OS', __FILE__), 'status' => 'ok', 'message' => __('Aucun accès distant ouvert.', __FILE__), 'fix' => null);
			} elseif ($httpOn && !$httpsOn) {
				// On ne propose jamais de couper le HTTP tant que le HTTPS distant n'est pas ouvert : on propose d'abord de l'activer.
				$checks[] = array('key' => 'remote', 'icon' => 'fas fa-globe', 'label' => __('Accès distant Freebox OS', __FILE__), 'status' => 'warning', 'message' => __('Accès HTTP (non sécurisé) ouvert, HTTPS fermé. Activez d\'abord le HTTPS.', __FILE__), 'fix' => array('type' => 'incoming', 'ids' => array('https'), 'enable' => 1, 'label' => __('Activer l\'accès HTTPS', __FILE__), 'tone' => 'safe'));
			} elseif ($httpOn && $httpsOn && !$jeedomHttps) {
				// HTTPS distant ouvert mais Jeedom joint encore la box en HTTP : on propose d'activer la connexion sécurisée (comme la section du haut), avant de pouvoir couper le HTTP.
				$checks[] = array('key' => 'remote', 'icon' => 'fas fa-globe', 'label' => __('Accès distant Freebox OS', __FILE__), 'status' => 'warning', 'message' => __('HTTP et HTTPS ouverts, mais Jeedom joint encore la box en HTTP. Activez la connexion sécurisée : vous pourrez ensuite couper le HTTP.', __FILE__), 'fix' => array('type' => 'jeedom_https', 'enable' => 1, 'label' => __('Activer la connexion sécurisée (HTTPS)', __FILE__), 'tone' => 'safe'));
			} elseif ($httpOn && $httpsOn) {
				$checks[] = array('key' => 'remote', 'icon' => 'fas fa-globe', 'label' => __('Accès distant Freebox OS', __FILE__), 'status' => 'warning', 'message' => __('HTTP et HTTPS ouverts. Le HTTP peut être fermé.', __FILE__), 'fix' => array('type' => 'incoming', 'ids' => array('http'), 'enable' => 0, 'label' => __('Désactiver l\'accès HTTP', __FILE__), 'tone' => 'safe'));
			} elseif (!$jeedomHttps) {
				// Accès distant déjà en HTTPS uniquement, mais la liaison Jeedom↔Freebox reste en HTTP : on propose d'activer la connexion sécurisée ici aussi.
				$checks[] = array('key' => 'remote', 'icon' => 'fas fa-globe', 'label' => __('Accès distant Freebox OS', __FILE__), 'status' => 'warning', 'message' => __('Accès distant en HTTPS, mais Jeedom joint la box en HTTP. Activez la connexion sécurisée.', __FILE__), 'fix' => array('type' => 'jeedom_https', 'enable' => 1, 'label' => __('Activer la connexion sécurisée (HTTPS)', __FILE__), 'tone' => 'safe'));
			} else {
				$checks[] = array('key' => 'remote', 'icon' => 'fas fa-globe', 'label' => __('Accès distant Freebox OS', __FILE__), 'status' => 'ok', 'message' => __('Accès distant en HTTPS uniquement, et Jeedom joint la box en HTTPS (sécurisé).', __FILE__), 'fix' => null);
			}

			// 3. Serveur FTP : distinguer le port autorisé (enabled) et le serveur en marche (active).
			$ftp = $Free_API->universal_get('universalAPI', null, null, 'ftp/config/', true, true, false);
			$ftpServer = is_array($ftp) && !empty($ftp['enabled']);
			$ftpEnabled = array_values(array_filter(array('ftp', 'ftp_pasv'), $isEnabled));
			$ftpActive = array_values(array_filter($ftpEnabled, $isActive));
				$ftpPresent = array_values(array_filter(array('ftp', 'ftp_pasv'), $isPresent));
				$ftpOpenFix = !empty($ftpPresent) ? array('type' => 'incoming', 'ids' => $ftpPresent, 'enable' => 1, 'label' => __('Ouvrir le FTP', __FILE__), 'tone' => 'risk', 'warn' => __('Le port FTP sera de nouveau accessible. À n\'ouvrir que si vous en avez besoin.', __FILE__)) : null;
			if (!empty($ftpActive)) {
				$checks[] = array('key' => 'ftp', 'icon' => 'fas fa-folder-open', 'label' => 'FTP', 'status' => 'warning', 'message' => __('Le port est ouvert.', __FILE__), 'fix' => array('type' => 'incoming', 'ids' => $ftpEnabled, 'enable' => 0, 'label' => __('Fermer le FTP', __FILE__), 'tone' => 'safe'));
			} elseif (!empty($ftpEnabled)) {
				$checks[] = array('key' => 'ftp', 'icon' => 'fas fa-folder-open', 'label' => 'FTP', 'status' => 'info', 'message' => __('Serveur arrêté. Le port s\'ouvrira si vous le démarrez.', __FILE__), 'fix' => array('type' => 'incoming', 'ids' => $ftpEnabled, 'enable' => 0, 'label' => __('Fermer le FTP', __FILE__), 'tone' => 'safe'));
			} elseif ($ftpServer) {
				$checks[] = array('key' => 'ftp', 'icon' => 'fas fa-folder-open', 'label' => 'FTP', 'status' => 'info', 'message' => __('Serveur activé, ports entrants fermés (accès local uniquement).', __FILE__), 'fix' => $ftpOpenFix);
			} else {
				$checks[] = array('key' => 'ftp', 'icon' => 'fas fa-folder-open', 'label' => 'FTP', 'status' => 'ok', 'message' => __('Fermé.', __FILE__), 'fix' => $ftpOpenFix);
			}

			// 4. Clients BitTorrent : ports autorisés / actifs + téléchargement en cours. L'orange est justifié si les ports sont actifs.
			$downloads = $Free_API->universal_get('universalAPI', null, null, 'downloads/', true, false, false);
			$activeStatuses = array('downloading', 'seeding', 'checking', 'starting', 'retry', 'repairing', 'extracting', 'stopping');
			$btDownloading = false;
			if (is_array($downloads)) {
				foreach ($downloads as $task) {
					if ((($task['type'] ?? '') === 'bt') && in_array($task['status'] ?? '', $activeStatuses, true)) {
						$btDownloading = true;
						break;
					}
				}
			}
			$btEnabled = array_values(array_filter(array('bittorrent-main', 'bittorrent-dht'), $isEnabled));
			$btActive = array_values(array_filter($btEnabled, $isActive));
				$btPresent = array_values(array_filter(array('bittorrent-main', 'bittorrent-dht'), $isPresent));
				$btOpenFix = !empty($btPresent) ? array('type' => 'incoming', 'ids' => $btPresent, 'enable' => 1, 'label' => __('Ouvrir BitTorrent', __FILE__), 'tone' => 'risk', 'warn' => __('Les ports BitTorrent seront de nouveau ouverts.', __FILE__)) : null;
			if (!empty($btActive)) {
				$btMsg = __('Les ports sont ouverts.', __FILE__) . ($btDownloading ? ' ' . __('Téléchargement en cours.', __FILE__) : '') . ' ' . __('Les fermer peut ralentir les prochains téléchargements.', __FILE__);
				$checks[] = array('key' => 'bittorrent', 'icon' => 'fas fa-download', 'label' => 'BitTorrent', 'status' => 'warning', 'message' => $btMsg, 'fix' => array('type' => 'incoming', 'ids' => $btEnabled, 'enable' => 0, 'label' => __('Fermer BitTorrent', __FILE__), 'tone' => 'safe'));
			} elseif (!empty($btEnabled)) {
				$checks[] = array('key' => 'bittorrent', 'icon' => 'fas fa-download', 'label' => 'BitTorrent', 'status' => 'info', 'message' => __('Client arrêté. Les ports s\'ouvriront au prochain téléchargement.', __FILE__), 'fix' => array('type' => 'incoming', 'ids' => $btEnabled, 'enable' => 0, 'label' => __('Fermer BitTorrent', __FILE__), 'tone' => 'safe'));
			} else {
				$checks[] = array('key' => 'bittorrent', 'icon' => 'fas fa-download', 'label' => 'BitTorrent', 'status' => 'ok', 'message' => __('Fermé.', __FILE__), 'fix' => $btOpenFix);
			}

			// 5. Serveurs VPN : distinguer port autorisé (enabled) et serveur en marche (active).
			// On liste TOUS les serveurs VPN proposés par la box (même ceux dont le port est fermé) avec leur état ; un bouton de fermeture par serveur dont le port est ouvert.
			$vpnIds = array('openvpn_routed', 'openvpn_bridge', 'ipsec_ike', 'ipsec_nat', 'wireguard');
			$vpnPresent = array_values(array_filter($vpnIds, function ($id) use ($incoming) {
				return isset($incoming[$id]);
			}));
			$vpnEnabled = array_values(array_filter($vpnIds, $isEnabled));
			$vpnActive = array_values(array_filter($vpnEnabled, $isActive));
			$vpnDetail = array();
			foreach ($vpnPresent as $id) {
				if (!$incoming[$id]['enabled']) {
					$state = __('port fermé', __FILE__);
				} elseif (!$incoming[$id]['active']) {
					$state = __('port ouvert, serveur arrêté', __FILE__);
				} else {
					$state = __('port ouvert, serveur en service', __FILE__);
				}
				$vpnDetail[] = $incoming[$id]['name'] . ' : ' . $state;
			}
			// PPTP : protocole ancien et non sûr. Intégré DANS la carte VPN (pas de carte séparée) ; jamais d'ouverture proposée, seulement la fermeture.
			$pptpInfo = null;
			if (isset($incoming['pptp'])) {
				$pptpOpen = !empty($incoming['pptp']['enabled']);
				$pptpInfo = array(
					'present' => true,
					'open' => $pptpOpen,
					'reco' => __('fermé, protocole ancien et non sûr', __FILE__),
					'warn' => __('PPTP n\'est plus sûr, utilisez plutôt WireGuard.', __FILE__),
					'closeFix' => $pptpOpen ? array('type' => 'incoming', 'ids' => array('pptp'), 'enable' => 0, 'label' => __('Fermer VPN PPTP', __FILE__), 'tone' => 'safe', 'warn' => __('Ce serveur VPN ne sera plus joignable depuis l\'extérieur, même démarré.', __FILE__)) : null,
				);
			}
			if (empty($vpnPresent) && $pptpInfo === null) {
				$checks[] = array('key' => 'vpn', 'icon' => 'fas fa-user-secret', 'label' => 'VPN', 'status' => 'na', 'message' => __('Aucun serveur VPN proposé par la box.', __FILE__), 'fix' => null);
			} else {
				// Un bouton par serveur présent (hors PPTP), dans les deux sens : fermer s'il est ouvert, ouvrir s'il est fermé.
				$vpnFixList = array();
				foreach ($vpnPresent as $id) {
					if ($incoming[$id]['enabled']) {
						$vpnFixList[] = array('type' => 'incoming', 'ids' => array($id), 'enable' => 0, 'name' => $incoming[$id]['name'], 'label' => __('Fermer', __FILE__) . ' ' . $incoming[$id]['name'], 'tone' => 'neutral', 'warn' => __('Ce serveur VPN ne sera plus joignable depuis l\'extérieur, même démarré.', __FILE__));
					} else {
						$vpnFixList[] = array('type' => 'incoming', 'ids' => array($id), 'enable' => 1, 'name' => $incoming[$id]['name'], 'label' => __('Ouvrir', __FILE__) . ' ' . $incoming[$id]['name'], 'tone' => 'risk', 'warn' => __('Ce serveur VPN sera joignable depuis l\'extérieur une fois démarré.', __FILE__));
					}
				}
				if (empty($vpnEnabled)) {
					$vpnStatus = 'ok';
					$vpnMsg = empty($vpnPresent) ? __('Aucun autre serveur VPN.', __FILE__) : __('Aucun port VPN ouvert.', __FILE__);
				} else {
					$vpnStatus = 'info';
					$vpnMsg = empty($vpnActive)
						? __('Les ports sont ouverts, mais aucun serveur VPN ne tourne. Fermez ceux que vous n\'utilisez pas.', __FILE__)
						: (count($vpnActive) . ' ' . __('serveur(s) VPN en service, port(s) ouvert(s).', __FILE__));
				}
				$checks[] = array('key' => 'vpn', 'icon' => 'fas fa-user-secret', 'label' => 'VPN', 'status' => $vpnStatus, 'message' => $vpnMsg, 'detail' => $vpnDetail, 'fix' => null, 'fixList' => $vpnFixList, 'pptp' => $pptpInfo);
			}

			// 6. DMZ : réglage le plus risqué (un appareil entièrement exposé depuis Internet)
			$dmz = $Free_API->DMZ('GET');
			if ($dmz === false) {
				$checks[] = array('key' => 'dmz', 'icon' => 'fas fa-bullseye', 'label' => 'DMZ', 'status' => 'na', 'message' => __('Information indisponible.', __FILE__), 'fix' => null);
			} elseif (!empty($dmz['enabled'])) {
				$checks[] = array('key' => 'dmz', 'icon' => 'fas fa-bullseye', 'label' => 'DMZ', 'status' => 'info', 'message' => __('Active', __FILE__) . ($dmz['ip'] !== '' ? ' (' . $dmz['ip'] . ')' : '') . '. ' . __('L\'appareil visé est entièrement exposé : le réglage le plus risqué.', __FILE__), 'fix' => array('type' => 'dmz', 'enable' => 0, 'label' => __('Désactiver la DMZ', __FILE__), 'tone' => 'safe'));
			} else {
				$checks[] = array('key' => 'dmz', 'icon' => 'fas fa-bullseye', 'label' => 'DMZ', 'status' => 'ok', 'message' => __('Désactivée.', __FILE__), 'fix' => null);
			}

			// 7. UPnP IGD : les appareils du réseau peuvent ouvrir des ports eux-mêmes. On indique combien de ports et par combien d'appareils, liste au clic.
			$upnp = $Free_API->universal_get('universalAPI', null, null, 'upnpigd/config/', true, true, false);
			if (is_array($upnp) && array_key_exists('enabled', $upnp)) {
				$upnpOn = !empty($upnp['enabled']);
				if ($upnpOn) {
					$upnpRedir = $Free_API->universal_get('universalAPI', null, null, 'upnpigd/redir/', true, false, false);
					$upnpPorts = 0;
					$upnpHosts = array();
					$upnpDetail = array();
					if (is_array($upnpRedir)) {
						foreach ($upnpRedir as $r) {
							if (array_key_exists('enabled', $r) && empty($r['enabled'])) {
								continue;
							}
							$upnpPorts++;
							$host = (string) ($r['host'] ?? ($r['lan_ip'] ?? ''));
							if ($host !== '') {
								$upnpHosts[$host] = true;
							}
							$proto = strtoupper((string) ($r['proto'] ?? ''));
							$port = (string) ($r['wan_port_start'] ?? ($r['wan_port'] ?? ''));
							$desc = (string) ($r['desc'] ?? '');
							$upnpDetail[] = trim($proto . ' ' . $port . ' → ' . $host . ($desc !== '' ? ' (' . $desc . ')' : ''));
						}
					}
					$upnpMsg = __('Activé', __FILE__) . ', ' . $upnpPorts . ' ' . __('port(s) ouvert(s) par', __FILE__) . ' ' . count($upnpHosts) . ' ' . __('appareil(s).', __FILE__);
					$checks[] = array('key' => 'upnpigd', 'icon' => 'fas fa-network-wired', 'label' => 'UPnP IGD', 'status' => 'warning', 'message' => $upnpMsg, 'detail' => $upnpDetail, 'fix' => array('type' => 'upnpigd', 'enable' => 0, 'label' => __('Désactiver l\'UPnP IGD', __FILE__), 'tone' => 'safe'));
				} else {
					$checks[] = array('key' => 'upnpigd', 'icon' => 'fas fa-network-wired', 'label' => 'UPnP IGD', 'status' => 'ok', 'message' => __('Désactivé.', __FILE__), 'detail' => array(), 'detailEmpty' => __('Aucune redirection UPnP active', __FILE__), 'fix' => array('type' => 'upnpigd', 'enable' => 1, 'label' => __('Activer l\'UPnP IGD', __FILE__), 'tone' => 'risk', 'warn' => __('Les appareils du réseau pourront de nouveau ouvrir des ports eux-mêmes.', __FILE__)));
				}
			} else {
				$checks[] = array('key' => 'upnpigd', 'icon' => 'fas fa-network-wired', 'label' => 'UPnP IGD', 'status' => 'na', 'message' => __('Information indisponible.', __FILE__), 'fix' => null);
			}

			// Information complémentaire : redirections de ports actives (choix de l'utilisateur, non modifiées automatiquement)
			$redir = $Free_API->universal_get('universalAPI', null, null, 'fw/redir/', true, false, false);
			$redirOpen = 0;
			$redirDetail = array();
			if (is_array($redir)) {
				foreach ($redir as $r) {
					if (empty($r['enabled'])) {
						continue;
					}
					$redirOpen++;
					$proto = strtoupper((string) ($r['ip_proto'] ?? ($r['proto'] ?? '')));
					$wps = (string) ($r['wan_port_start'] ?? '');
					$wpe = (string) ($r['wan_port_end'] ?? '');
					$wan = ($wpe !== '' && $wpe !== $wps) ? ($wps . '-' . $wpe) : $wps;
					$lanIp = (string) ($r['lan_ip'] ?? '');
					$lanPort = (string) ($r['lan_port'] ?? '');
					$dest = trim($lanIp . ($lanPort !== '' ? ':' . $lanPort : ''));
					$comment = (string) ($r['comment'] ?? '');
					$redirDetail[] = trim($proto . ' ' . $wan . ' â ' . $dest . ($comment !== '' ? ' (' . $comment . ')' : ''));
				}
			}
			$checks[] = array('key' => 'redir', 'icon' => 'fas fa-random', 'label' => __('Redirections de ports', __FILE__), 'status' => $redirOpen > 0 ? 'info' : 'ok', 'message' => $redirOpen > 0 ? ($redirOpen . ' ' . __('redirection(s) manuelle(s).', __FILE__) . ' ' . __('Vérifiez qu\'elles sont toutes voulues (les redirections créées par l\'UPnP ne sont pas comptées ici).', __FILE__)) : __('Aucune redirection manuelle.', __FILE__), 'detail' => $redirDetail, 'fix' => null);

			ajax::success(array('checks' => $checks));
			break;
		case 'SecurityFix':
			// Correction d'un contrôle du diagnostic de sécurité (confirmée côté interface) : autonome, ne dépend pas de l'équipement Gestion réseau
			// type 'ipv6_firewall' = activer le pare-feu IPv6 ; type 'incoming' = (dés)activer une ou plusieurs connexions entrantes (ids)
			if (!$isAdmin) {
				throw new Exception(__('401 - Accès non autorisé', __FILE__));
			}
			$Free_API = new Free_API();
			$type = init('type');
			if ($type == 'ipv6_firewall') {
				$enable = (init('enable', 1) == 1);
				if ($Free_API->universal_put(null, 'universal_put', null, null, 'connection/ipv6/config/', 'PUT', array('ipv6_firewall' => $enable)) !== true) {
					throw new Exception(__('La Freebox a refusé la modification (voir le log du plugin)', __FILE__));
				}
			} elseif ($type == 'incoming') {
				$ids = init('ids', array());
				$ids = is_array($ids) ? $ids : array();
				$enable = (init('enable') == 1);
				if (empty($ids)) {
					throw new Exception(__('Aucune connexion entrante indiquée', __FILE__));
				}
				foreach ($ids as $serviceId) {
					if ($Free_API->incoming('PUT', trim((string) $serviceId), $enable) !== true) {
						throw new Exception(__('La Freebox a refusé la modification de la connexion entrante', __FILE__) . ' (' . trim((string) $serviceId) . ')');
					}
				}
			} elseif ($type == 'dmz') {
				// Désactivation de la DMZ uniquement (l'activation exige une IP cible : laissée à la fenêtre réseau)
				if ($Free_API->DMZ('PUT', false) !== true) {
					throw new Exception(__('La Freebox a refusé la modification de la DMZ (voir le log du plugin)', __FILE__));
				}
			} elseif ($type == 'upnpigd') {
				$enable = (init('enable') == 1);
				if ($Free_API->universal_put(null, 'universal_put', null, null, 'upnpigd/config/', 'PUT', array('enabled' => $enable)) !== true) {
					throw new Exception(__('La Freebox a refusé la modification de l\'UPnP IGD (voir le log du plugin)', __FILE__));
				}
			} else {
				throw new Exception(__('Correction inconnue', __FILE__) . ' : ' . $type);
			}
			// Équipement Gestion réseau mis à jour s'il existe déjà (sinon ses commandes seront justes dès sa création)
			$management = null;
			foreach (eqLogic::byType('Freebox_OS') as $eq) {
				if ($eq->getLogicalId() == 'management') {
					$management = $eq;
					break;
				}
			}
			if (is_object($management)) {
				if ($type == 'incoming') {
					Free_Refresh::refresh_management_incoming($management, $Free_API);
				} elseif ($type == 'ipv6_firewall') {
					$ipv6After = $Free_API->universal_get('universalAPI', null, null, 'connection/ipv6/config/', true, true, false);
					if (is_array($ipv6After)) {
						Free_Refresh::refresh_management_ipv6($management, $Free_API, $ipv6After);
					}
				}
				$management->emptyCacheWidget();
				$management->refreshWidget();
			}
			ajax::success(true);
			break;
		case 'GetSessionData':
			// Démarrage du démon seulement s'il ne tourne pas : deamon_start() arrête d'abord les crons
			// et attend leur arrêt propre (plusieurs secondes), ce qui bloquait l'assistant à chaque passage sur l'étape "Droits"
			if (Freebox_OS::deamon_info()['state'] != 'ok') {
				Freebox_OS::deamon_start();
			}
			$sessionData = (new Free_API())->getFreeboxOpenSessionData();
			// Après la vérification des droits de l'appairage : nettoyage des commandes obsolètes en cas de migration matérielle (ex. passage à l'Ultra)
			Freebox_OS::cleanupHardwareMigrationCmd();
			ajax::success($sessionData);
			break;
		case 'GetWebSocketStatus':
			ajax::success(Freebox_OS::getWebSocketStatus(init('type') == 'VM' ? 'VM' : 'LAN'));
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
			// Objet vide : l'équipement ira dans l'objet par défaut du plugin (choisi à la création, donc toujours à jour)
			$piecefinal = [];
			foreach ($data as $piece) {
				if (!is_array($piece) || empty($piece['PieceName'])) {
					continue;
				}
				$piecefinal[$piece['PieceName']] = !empty($piece['object_id']) ? intval($piece['object_id']) : '';
			}
			config::save('FREEBOX_PIECE', $piecefinal, 'Freebox_OS');
			ajax::success($piecefinal);
			break;
		// AirMedia (fenêtre desktop/modal/airmedia.php) : dossiers et fichiers du disque de la Freebox (photos ou vidéos selon le type)
		case 'AirMediaLs':
			$path = (string) init('path');
			if ($path !== '' && !preg_match('#^[A-Za-z0-9+/=]+$#', $path)) {
				throw new Exception(__('Chemin invalide', __FILE__));
			}
			$type = init('type');
			$Free_API = new Free_API();
			// Racine : disques de la Freebox (partitions montées)
			if ($path === '') {
				$items = array();
				foreach (Free_Update::airmedia_disks($Free_API) as $disk) {
					$items[] = array('name' => $disk['name'], 'path' => $disk['path'], 'clear' => $disk['clear'], 'dir' => true, 'size' => 0);
				}
				if (empty($items)) {
					throw new Exception(__('Aucun disque disponible sur la Freebox', __FILE__));
				}
				ajax::success(array('path' => '', 'clear' => '/', 'items' => $items));
			}
			$list = Free_Update::airmedia_ls($Free_API, $path);
			if ($list === null) {
				throw new Exception(__('Lecture du disque de la Freebox impossible (droit "Accès au gestionnaire de fichiers" de l\'application dans Freebox OS ?)', __FILE__));
			}
			$items = array();
			foreach ((array) $list as $item) {
				$name = (string) ($item['name'] ?? '');
				if ($name === '.' || $name === '..') continue;
				$mime = (string) ($item['mimetype'] ?? '');
				$dir = (($item['type'] ?? '') === 'dir');
				// Fichiers : images pour une photo, vidéos pour une vidéo, les deux sans type choisi
				if (!$dir && !(($type !== 'video' && strpos($mime, 'image/') === 0) || ($type !== 'photo' && strpos($mime, 'video/') === 0))) continue;
				$items[] = array('name' => $name, 'path' => (string) $item['path'], 'clear' => base64_decode((string) $item['path']), 'dir' => $dir, 'size' => (int) ($item['size'] ?? 0));
			}
			usort($items, function ($a, $b) {
				return ($a['dir'] === $b['dir']) ? strnatcasecmp($a['name'], $b['name']) : ($a['dir'] ? -1 : 1);
			});
			ajax::success(array('path' => $path, 'clear' => base64_decode($path), 'items' => $items));
			break;
		// AirMedia : envoi d'un fichier de l'ordinateur ou du téléphone sur la Freebox (taille limitée par l'option de l'équipement), renvoie son chemin
		case 'AirMediaUpload':
			$eqLogic = eqLogic::byId(init('id'));
			if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'Freebox_OS' || $eqLogic->getLogicalId() != 'airmedia') {
				throw new Exception(__('Équipement Air Média introuvable', __FILE__));
			}
			$file = $_FILES['file'] ?? null;
			if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
				$error = is_array($file) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
				throw new Exception(in_array($error, array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true)
					? __('Fichier trop volumineux pour la configuration de PHP de Jeedom (upload_max_filesize / post_max_size)', __FILE__)
					: __('Aucun fichier reçu', __FILE__) . ' (' . $error . ')');
			}
			$maxSize = max(1, (int) $eqLogic->getConfiguration('airmediaMaxSize', 200));
			if ($file['size'] > $maxSize * 1048576) {
				throw new Exception(__('Fichier trop volumineux', __FILE__) . ' : ' . round($file['size'] / 1048576, 1) . ' Mo (' . __('maximum', __FILE__) . ' ' . $maxSize . ' Mo)');
			}
			$mime = (string) mime_content_type($file['tmp_name']);
			if (strpos($mime, 'image/') !== 0 && strpos($mime, 'video/') !== 0) {
				throw new Exception(__('Seules les photos et les vidéos peuvent être envoyées', __FILE__) . ' (' . $mime . ')');
			}
			set_time_limit(0);
			ajax::success(array('path' => Free_Update::airmedia_upload($eqLogic, $file['tmp_name'], $file['name'])));
			break;
		case 'setLogs':
			$loglevel = init('loglevel');
			if (!in_array($loglevel, ['debug', 'info', 'warning', 'error'], true)) {
				$loglevel = 'info';
			}
			Free_API::log('Freebox_OS', $loglevel, init('logsText'));
			ajax::success();
			break;
	}
	throw new Exception(__('Aucune méthode correspondante à : ', __FILE__) . init('action'));
	/*     * *********Catch exception*************** */
} catch (Throwable $e) {
	ajax::error(displayException($e), $e->getCode());
}
