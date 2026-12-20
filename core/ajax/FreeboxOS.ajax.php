<?php
try {
	require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
	require_once dirname(__FILE__) . '/../../core/php/Freebox_OS.inc.php';
	include_file('core', 'authentification', 'php');
	if (!isConnect('admin')) {
		throw new Exception(__('401 - Accès non autorisé', __FILE__));
	}
	ajax::init();
	$getCmd = function ($id) {
		$cmd = cmd::byId($id);
		if (!is_object($cmd)) {
			throw new Exception(__('Commande introuvable : ', __FILE__) . $id);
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
			$result = (new Free_API())->PortForwardingAdd($redir);
			if ($result === false) {
				throw new Exception(__('La Freebox a refusé la redirection (voir le log du plugin)', __FILE__));
			}
			ajax::success($result);
			break;
		case 'WakeOnLAN':
			$Mac = $getCmd(init('id'))->getConfiguration('mac_address', '00:00:00:00:00:00');
			$option = array(
				"mac" => $Mac,
				"password" => init('password')
			);
			ajax::success((new Free_API())->universal_put(null, 'universal_put', $Mac, null, 'lan/wol/pub/', null, $option));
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
			Freebox_OS::deamon_start();
			ajax::success((new Free_API())->getFreeboxOpenSessionData());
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
