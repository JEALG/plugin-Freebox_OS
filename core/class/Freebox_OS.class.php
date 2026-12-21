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
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
require_once dirname(__FILE__) . '/../../core/php/Freebox_OS.inc.php';

class Freebox_OS extends eqLogic
{
	/*     * *************************Attributs****************************** */
	// Valeur de « Afficher uniquement les connectés » avant l'enregistrement depuis la page (préfixe _ : non enregistré en base)
	private $_oldUpdateVisible = null;
	// Enregistrement depuis la page de l'équipement : rafraîchissement fait une seule fois dans postAjax (pas à chaque save)
	private $_ajaxSave = false;

	/*     * ***********************Methode static*************************** */
	public static function deadCmd()
	{
		$return = array();
		foreach (eqLogic::byType('Freebox_OS') as $Freebox_OS) {
			foreach ($Freebox_OS->getCmd() as $cmd) {
				preg_match_all("/#([0-9]*)#/", $cmd->getConfiguration('infoName', ''), $matches);
				foreach ($matches[1] as $cmd_id) {
					if (!cmd::byId(str_replace('#', '', $cmd_id))) {
						$return[] = array('detail' => __('Freebox_OS', __FILE__) . ' ' . $Freebox_OS->getHumanName() . ' ' . __('dans la commande', __FILE__) . ' ' . $cmd->getName(), 'help' => __('Nom Information', __FILE__), 'who' => '#' . $cmd_id . '#');
					}
				}
				preg_match_all("/#([0-9]*)#/", $cmd->getConfiguration('calcul', ''), $matches);
				foreach ($matches[1] as $cmd_id) {
					if (!cmd::byId(str_replace('#', '', $cmd_id))) {
						$return[] = array('detail' => __('Freebox_OS', __FILE__) . ' ' . $Freebox_OS->getHumanName() . ' ' . __('dans la commande', __FILE__) . ' ' . $cmd->getName(), 'help' => __('Calcul', __FILE__), 'who' => '#' . $cmd_id . '#');
					}
				}
			}
		}
		return $return;
	}
	public static $_widgetPossibility = array('custom' => true);
	public static function pluginGenericTypes()
	{
		$generics = array(
			'SWITCH_STATE' => array( //capitalise without space
				'name' => __('Interrupteur Etat (Freebox_OS)', __FILE__),
				'familyid' => 'Switch', //No space here
				'family' => __('Interrupteur', __FILE__),
				'type' => 'Info',
				'subtype' => array('binary', 'numeric')
			),
			'SWITCH_ON' => array( //capitalise without space
				'name' => __('Interrupteur Bouton On (Freebox_OS)', __FILE__),
				'familyid' => 'Switch', //No space here
				'family' => __('Interrupteur', __FILE__),
				'type' => 'Action',
				'homebridge_type' => true
			),
			'SWITCH_OFF' => array( //capitalise without space
				'name' => __('Interrupteur Bouton Off (Freebox_OS)', __FILE__),
				'familyid' => 'Switch', //No space here
				'family' => __('Interrupteur', __FILE__),
				'type' => 'Action',
				'subtype' => array('other')
			)
		);
		return $generics;
	}
	public static function cron()
	{
		$eqLogics = eqLogic::byType('Freebox_OS');
		$deamon_info = self::deamon_info();
		if ($deamon_info['launchable'] == 'ok') {
			if ($deamon_info['state'] != 'ok' && config::byKey('deamonAutoMode', 'Freebox_OS') != 0) {
				log::add('Freebox_OS', 'debug', ' KO :fg-info:' . ' ' . (__('Etat du Démon', __FILE__)) . ':/fg:');
				Freebox_OS::deamon_start();
				$Free_API = new Free_API();
				$Free_API->getFreeboxOpenSession();
				$deamon_info = self::deamon_info();
				log::add('Freebox_OS', 'debug', ' ' . strtoupper($deamon_info['state']) . ' :fg-info:' . ' ' . (__('Redémarrage du démon', __FILE__)) . ':/fg:');
			}
			foreach ($eqLogics as $eqLogic) {
				$autorefresh = $eqLogic->getConfiguration('autorefresh', '*/5 * * * *');
				try {
					$c = new Cron\CronExpression($autorefresh, new Cron\FieldFactory);

					if ($c->isDue() && $deamon_info['state'] == 'ok') {
						if ($eqLogic->getIsEnable()) {
							if (($eqLogic->getConfiguration('eq_group') == 'nodes' || $eqLogic->getConfiguration('eq_group') == 'tiles') && (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') == 'OK' && config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == 1)) {
							} else {
								log::add('Freebox_OS', 'debug', '──────────▶︎ :fg-info:CRON ' . (__('pour l\'actualisation de', __FILE__)) . ' : ' .  $eqLogic->getName() . ':/fg: ◀︎───────────');
								Free_Refresh::RefreshInformation($eqLogic->getId());
								log::add('Freebox_OS', 'debug', '───────────────────────────────────────────');
							}
						}
					}
					if ($deamon_info['state'] != 'ok' && config::byKey('deamonAutoMode', 'Freebox_OS') != 0) {
						log::add('Freebox_OS', 'debug', '[WARNING] - ' . (__('PAS DE CRON pour l\'actualisation', __FILE__)) . ' ' . $eqLogic->getName() . ' ' . (__('à cause du Démon', __FILE__)) . ' : ' . $deamon_info['state']);
					}
				} catch (Exception $exc) {
					log::add('Freebox_OS', 'debug', '[WARNING] - ' . __('L\'expression cron est non valide pour', __FILE__) . ' ' . $eqLogic->getHumanName() . ' : ' . $autorefresh . ' (' . (__('Il est conseillé d\'utiliser l\'assistant cron en cliquant sur "?"', __FILE__)) . ') ' . 'ou il y a problème dans le CRON');
				}
				if ($eqLogic->getLogicalId() == 'network' || $eqLogic->getLogicalId() == 'networkwifiguest' || $eqLogic->getLogicalId() == 'disk' || $eqLogic->getLogicalId() == 'homeadapters') {
					if ($eqLogic->getIsEnable()) {
						if ($deamon_info['state'] == 'ok') {
							Freebox_OS::cron_autorefresh_eqLogic($eqLogic, $deamon_info);
						}
					}
				}
			}
		}
	}
	// Fonction exécutée automatiquement tous les jours par Jeedom
	public static function cronDaily()
	{
		$API_version_OLD = config::byKey('FREEBOX_API', 'Freebox_OS');
		log::add('Freebox_OS', 'debug', '──────────▶︎ :fg-info:CRON DAILY' . (__('pour l\'actualisation de l\'API', __FILE__)) . ' : ' . ':/fg: ◀︎───────────');
		$API_version = Freebox_OS::FreeboxAPI($type_Log = 'Debug');
		if ($API_version_OLD != $API_version) {
			message::add('Freebox_OS', __('L\'API de la Freebox a été mis à jour de la version', __FILE__) . ' ' . $API_version_OLD . __(' à la version', __FILE__) . ' ' . $API_version);
		}

		log::add('Freebox_OS', 'debug', '───────────────────────────────────────────');
	}

	public static function cron_autorefresh_eqLogic($eqLogic, $deamon_info)
	{
		$_crondailyEq = null;
		$_crondailyTil = null;
		$autorefresh_eqLogic = $eqLogic->getConfiguration('autorefresh_eqLogic');
		try {
			if ($autorefresh_eqLogic != null) {
				switch ($eqLogic->getLogicalId()) {
					case 'network':
					case 'networkwifiguest':
						if (config::byKey('TYPE_FREEBOX_MODE', 'Freebox_OS') == 'router') {
							$_crondailyEq = $eqLogic->getLogicalId();
						}
						break;
					case 'disk':
						$_crondailyEq = $eqLogic->getLogicalId();
						break;
					case 'homeadapters':
						$_crondailyTil = 'homeadapters_SP';
						break;
				}
				if ($_crondailyEq != null or $_crondailyTil != null) {
					try {
						$cron = new Cron\CronExpression($autorefresh_eqLogic, new Cron\FieldFactory);
						if ($cron->isDue()) {
							log::add('Freebox_OS', 'debug', ':fg-info:CRON ' . (__('Cron Actualisation pour l\'Ajout nouvelle commande pour l\'équipement', __FILE__)) . ' : ' . $eqLogic->getName() . ':/fg:');
							if ($_crondailyEq != null) {
								Free_CreateEq::createEq($_crondailyEq, false);
							}
							if ($_crondailyTil != null) {
								Free_CreateTil::createTil($_crondailyTil, false);
							}
						}
					} catch (Exception $e) {
						log::add('Freebox_OS', 'error', '[WARNING] - ' . __('L\'expression Cron pour l\'"Ajout nouvelle commande" est non valide pour l\'équipement', __FILE__) . ' ' . $eqLogic->getHumanName() . ' : ' . $autorefresh_eqLogic . ', ' . (__('Il est conseillé d\'utiliser l\'assistant cron en cliquant sur "?"', __FILE__)));
					}
				}
				$_crondailyEq = null;
				$_crondailyTil = null;
			}
		} catch (Exception $exc) {
			log::add('Freebox_OS', 'error', __('Erreur Cron Actualisation pour l\'Ajout nouvelle commande pour l\'équipement', __FILE__) . ' : ' . $eqLogic->getHumanName());
		}
	}

	/**
	 * Configuration suffisante pour démarrer le démon (IP, token et identifiant de l'application).
	 */
	private static function deamonLaunchable()
	{
		return trim(config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS')) != '' && config::byKey('FREEBOX_SERVER_APP_TOKEN', 'Freebox_OS') != '' && trim(config::byKey('FREEBOX_SERVER_APP_ID', 'Freebox_OS')) != '';
	}

	public static function deamon_info()
	{
		$return = array();
		$return['log'] = 'Freebox_OS';
		// Vérification de la configuration.
		$return['launchable'] = self::deamonLaunchable() ? 'ok' : 'nok';
		$return['state'] = 'nok';
		// Vérification du cron FreeboxPUT.
		$cron = cron::byClassAndFunction('Freebox_OS', 'FreeboxPUT');
		if (!is_object($cron)) {
			log::add('Freebox_OS', 'debug', ' KO  CRON FreeboxPUT introuvable');
			return $return;
		}
		// Le cron doit être activé et en cours d'exécution.
		if ($cron->getEnable() != 1 || !$cron->running()) {
			log::add('Freebox_OS', 'debug', ' KO  CRON FreeboxPUT - Enable : ' . $cron->getEnable() . ' - Running : ' . ($cron->running() ? '1' : '0'));
			return $return;
		}
		$return['state'] = 'ok';
		return $return;
	}

	/**
	 * Délai entre deux passages des crons démons du plugin (en secondes, null = valeur par défaut de Jeedom).
	 */
	private static $cronSleepTime = array(
		'FreeboxPUT' => null,
		'Freebox_WebSocket' => 10, // délai avant reconnexion
		'FreeboxGET' => 1
	);
	/**
	 * Récupère le cron démon $_function du plugin, ou le crée (activé) s'il n'existe pas.
	 */
	public static function cronCreate($_function)
	{
		$cron = cron::byClassAndFunction('Freebox_OS', $_function);
		if (!is_object($cron)) {
			cache::delete('Freebox_OS::cronStop::' . $_function);
			log::add('Freebox_OS', 'debug', ' OK  ' . __('Création du cron', __FILE__) . ' ' . $_function);
			$cron = new cron();
			$cron->setClass('Freebox_OS');
			$cron->setFunction($_function);
			$cron->setDeamon(1);
			if (isset(self::$cronSleepTime[$_function])) {
				$cron->setDeamonSleepTime(self::$cronSleepTime[$_function]);
			}
			$cron->setEnable(1);
			$cron->setSchedule('* * * * *');
			$cron->setTimeout('1440');
			$cron->save();
		}
		return $cron;
	}
	/**
	 * Active et lance le cron démon $_function du plugin (créé s'il n'existe pas).
	 */
	public static function cronStart($_function)
	{
		cache::delete('Freebox_OS::cronStop::' . $_function); // demande d'arrêt précédente effacée
		$cron = self::cronCreate($_function);
		$cron->setEnable(1);
		$cron->save();
		$cron->run();
	}
	/**
	 * Arrêt demandé pour le cron $_function (lu par les boucles bloquantes, ex. Free_WS::run, pour s'arrêter d'elles-mêmes).
	 */
	public static function cronStopRequested($_function)
	{
		return cache::byKey('Freebox_OS::cronStop::' . $_function)->getValue(0) == 1;
	}
	/**
	 * À appeler par les fonctions des crons démons : si l'arrêt est demandé, le processus se termine de lui-même
	 * (le démon Jeedom rappelle la fonction en boucle : sans cela, seul un kill l'arrête).
	 */
	public static function cronExitIfStopRequested($_function)
	{
		if (self::cronStopRequested($_function)) {
			log::add('Freebox_OS', 'debug', ' OK  ' . __('Arrêt du cron', __FILE__) . ' ' . $_function);
			exit(0);
		}
	}
	/**
	 * Arrête le cron $_function du plugin s'il existe (arrêt forcé s'il tourne encore après 3 s).
	 */
	public static function cronStop($_function)
	{
		$cron = cron::byClassAndFunction('Freebox_OS', $_function);
		if (!is_object($cron)) {
			return;
		}
		if ($cron->running()) {
			// 1. Demande d'arrêt : la fonction du démon termine elle-même son processus (cronExitIfStopRequested).
			//    Le cron reste activé pendant l'attente, sinon Jeedom ne rappelle plus la fonction et la demande n'est jamais lue.
			cache::set('Freebox_OS::cronStop::' . $_function, 1);
			$pid = (int) $cron->getPID();
			// 2. Attente de la fin du processus (15 s au plus : Free_WS::run lit la demande toutes les 5 s)
			for ($i = 0; $i < 30 && self::cronProcessAlive($pid); $i++) {
				usleep(500000);
			}
			if (self::cronProcessAlive($pid)) {
				log::add('Freebox_OS', 'debug', ' KO  ' . __('Arrêt forcé du cron', __FILE__) . ' ' . $_function);
				$cron->halt();
			} else {
				// Processus terminé de lui-même : cron marqué arrêté, sans kill (« kill: No such process »)
				log::add('Freebox_OS', 'debug', ' OK  ' . __('Cron arrêté', __FILE__) . ' ' . $_function);
				$cron->setState('stop');
				$cron->setPID();
			}
		}
		// 3. Désactivé : Jeedom ne le relance pas (réactivé par cronStart)
		if ($cron->getEnable() != 0) {
			$cron->setEnable(0);
			$cron->save();
		}
	}
	/**
	 * Le processus $_pid existe-t-il encore (Linux : /proc/<pid>) ?
	 */
	private static function cronProcessAlive($_pid)
	{
		return $_pid > 0 && file_exists('/proc/' . $_pid);
	}
	/**
	 * Arrête et supprime le cron $_function du plugin. Retourne true si un cron a été supprimé.
	 */
	public static function cronRemove($_function)
	{
		$cron = cron::byClassAndFunction('Freebox_OS', $_function);
		if (!is_object($cron)) {
			return false;
		}
		self::cronStop($_function); // arrêt seulement s'il tourne
		$cron->remove();
		cache::delete('Freebox_OS::cronStop::' . $_function);
		return true;
	}

	public static function deamon_start($_debug = false)
	{
		// Configuration seule (pas deamon_info : déjà appelé par le core juste avant, son log apparaîtrait deux fois)
		if (!self::deamonLaunchable()) {
			throw new Exception(__('Veuillez vérifier la configuration', __FILE__));
		}
		// Arrêt des anciennes tâches et fermeture de la session.
		self::deamon_stop();
		// Démarrage du cron FreeboxPUT (envoi des actions vers la box).
		self::cronStart('FreeboxPUT');

		// Démarrage du cron Freebox_WebSocket (événements WebSocket).
		if (self::isWebSocketCompatible()) {
			self::cronStart('Freebox_WebSocket');
		} elseif (self::cronRemove('Freebox_WebSocket')) {
			// Box non compatible (plus en mode routeur et sans VM) : suppression du cron s'il existe
			log::add('Freebox_OS', 'debug', ' OK  ' . __('Suppression du cron Freebox_WebSocket (box non compatible)', __FILE__));
		}
		// Démarrage conditionnel du cron FreeboxGET (domotique).
		if (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') == 'OK' && config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == '1') {
			self::cronStart('FreeboxGET');
		}
	}

	public static function deamon_stop()
	{
		self::cronStop('FreeboxPUT');
		cache::delete("Freebox_OS::actionlist");
		self::cronStop('Freebox_WebSocket');
		// Toujours arrêté s'il existe (même si l'option domotique a été désactivée entre-temps)
		self::cronStop('FreeboxGET');
		$Free_API = new Free_API();
		$Free_API->close_session();
	}

	public static function FreeboxPUT()
	{
		self::cronExitIfStopRequested('FreeboxPUT');
		$action = cache::byKey("Freebox_OS::actionlist")->getValue();
		if (!is_array($action)) {
			return;
		}
		if (!isset($action[0])) {
			return;
		}
		if ($action[0] == '') {
			return;
		}
		$value_log = ' ';
		if ($action[0]['LogicalIdEqLogic'] == 'management') {
			switch ($action[0]['LogicalId']) {
				case "sticky_assignToggle":
				case "always_broadcastToggle":
				case "ignore_out_of_range_hintToggle":
					break;
				case 'host':
				case 'host_mac':
				case 'host_type':
				case 'profile_id':
				case 'method':
				case 'mac_filter':
					$value_log = ' : ' . ($action[0]['Options']['select'] ?? '') . ' - ';
					break;
				case 'start':
					$value_log = ' ';
					break;
				default:
					$value_log = ' : ' . ($action[0]['Options']['message'] ?? '') . ' - ';
					break;
			}
		}

		log::add('Freebox_OS', 'debug', ':fg-info:' . (__('Action pour l\'action', __FILE__))  . ' : ' . ':/fg:' . $action[0]['Name'] . ' (' . $action[0]['LogicalId'] . ')' . $value_log . 'de l\'équipement : ' . $action[0]['NameEqLogic']);
		Free_Update::UpdateAction($action[0]['LogicalId'], $action[0]['SubType'], $action[0]['Name'], $action[0]['Value'], $action[0]['Config'], $action[0]['EqLogic'], $action[0]['Options'], $action[0]['This']);
		$action = cache::byKey("Freebox_OS::actionlist")->getValue();
		array_shift($action);
		cache::set("Freebox_OS::actionlist", $action);
	}
	public static function Freebox_WebSocket()
	{
		// Écoute des événements WebSocket ; rend la main à la déconnexion, le cron relance ensuite (reconnexion).
		Free_WS::run();
	}
	/**
	 * Types WebSocket gérés par la box : array('LAN'), array('VM'), array('LAN', 'VM') ou array().
	 * Lus dans WEBSOCKET_TYPE, rempli par le scan (Free_CreateEq::createEq_Type_Box), obligatoire après la mise à jour.
	 */
	public static function getWebSocketTypes()
	{
		$websocket_type = config::byKey('WEBSOCKET_TYPE', 'Freebox_OS', '');
		if ($websocket_type === '') {
			return array();
		}
		return array_map('trim', explode('+', $websocket_type));
	}
	/**
	 * État du WebSocket pour un type (LAN ou VM), affiché sur la page des équipements concernés.
	 * status : incompatible (box non compatible pour ce type), stopped (démon / tâche arrêtés), disconnected, connected.
	 */
	public static function getWebSocketStatus($_type = 'LAN')
	{
		$result = array('status' => 'incompatible', 'since' => null, 'last' => null, 'reason' => '');
		if (!in_array($_type, self::getWebSocketTypes())) {
			return $result;
		}
		$cron = cron::byClassAndFunction('Freebox_OS', 'Freebox_WebSocket');
		if (!is_object($cron) || !$cron->running()) {
			$result['status'] = 'stopped';
			return $result;
		}
		$status = cache::byKey(Free_WS::STATUS_KEY)->getValue(null);
		// Connecté seulement si un signe de vie récent a été enregistré (sinon la connexion est perdue ou en cours)
		if (is_array($status) && !empty($status['connected']) && (time() - (int) $status['last']) <= Free_WS::DEAD_TIMEOUT + Free_WS::STATUS_INTERVAL) {
			$result['status'] = 'connected';
		} else {
			$result['status'] = 'disconnected';
			$result['reason'] = is_array($status) ? (string) ($status['reason'] ?? '') : '';
		}
		if (is_array($status)) {
			$result['since'] = !empty($status['since']) ? date('d/m/Y H:i:s', $status['since']) : null;
			$result['last'] = !empty($status['last']) ? date('d/m/Y H:i:s', $status['last']) : null;
		}
		return $result;
	}
	/** Rafraîchissement des équipements réseau quand le WebSocket LAN est disponible (2 fois par heure) */
	const NETWORK_CRON_WEBSOCKET = '*/30 * * * *';
	// Version des équipements (VersionLogicalID) : mise à la création, comparée par updateLogicalID lors de la mise à jour du plugin
	const EQ_VERSION = '2.2';

	/**
	 * Cron de rafraîchissement par défaut des équipements réseau : espacé si le WebSocket LAN met déjà à jour en temps réel.
	 */
	public static function networkDefaultCron()
	{
		return in_array('LAN', self::getWebSocketTypes()) ? self::NETWORK_CRON_WEBSOCKET : '*/5 * * * *';
	}

	/**
	 * Mise à jour du plugin : cron des équipements réseau ramené à 2 fois par heure maximum si le WebSocket LAN est disponible
	 * (un cron déjà moins fréquent, choisi par l'utilisateur, est conservé).
	 */
	public static function updateNetworkCron()
	{
		if (!in_array('LAN', self::getWebSocketTypes())) {
			return;
		}
		$logicalinfo = self::getlogicalinfo();
		foreach (array($logicalinfo['networkID'], $logicalinfo['networkwifiguestID']) as $logicalId) {
			$eqLogic = eqLogic::byLogicalId($logicalId, 'Freebox_OS');
			if (!is_object($eqLogic)) {
				continue;
			}
			$autorefresh = $eqLogic->getConfiguration('autorefresh', '*/5 * * * *');
			// Nombre d'exécutions sur une heure
			$runs = 0;
			try {
				$cron = new Cron\CronExpression($autorefresh, new Cron\FieldFactory);
				$date = new DateTime('today 00:00');
				for ($i = 0; $i < 60; $i++) {
					if ($cron->isDue($date)) {
						$runs++;
					}
					$date->modify('+1 minute');
				}
			} catch (Exception $e) {
				$runs = 60; // expression invalide : remplacée
			}
			if ($runs > 2) {
				$eqLogic->setConfiguration('autorefresh', self::NETWORK_CRON_WEBSOCKET);
				$eqLogic->save(true);
				log::add('Freebox_OS', 'debug', '│ ' . __('WebSocket actif : rafraîchissement espacé pour', __FILE__) . ' ' . $eqLogic->getName() . ' : ' . $autorefresh . ' ───▶︎ ' . self::NETWORK_CRON_WEBSOCKET);
			}
		}
	}

	/**
	 * La box peut-elle utiliser le WebSocket (au moins un type LAN ou VM).
	 * Utilisé par install.php (mise à jour) et deamon_start pour créer ou supprimer le cron Freebox_WebSocket.
	 */
	public static function isWebSocketCompatible()
	{
		return !empty(self::getWebSocketTypes());
	}
	public static function FreeboxGET()
	{
		self::cronExitIfStopRequested('FreeboxGET');
		try {
			Free_Refresh::RefreshInformation('Tiles_global');
			// Pause de 15 s entre deux mises à jour, par pas d'1 s : une demande d'arrêt est prise en compte aussitôt
			for ($i = 0; $i < 15; $i++) {
				sleep(1);
				self::cronExitIfStopRequested('FreeboxGET');
			}
		} catch (Exception $exc) {
			log::add('Freebox_OS', 'error', '[CRITICAL] - ' . __('ERREUR CRON UPDATE TILES/NODE ', __FILE__));
		}
	}
	public static function resetConfig()
	{
		log::add('Freebox_OS', 'debug', ':fg-info: ───▶︎ ' . (__('RESET DES PARAMETRES STANDARDS', __FILE__))  . ':/fg:');
		config::save('FREEBOX_SERVER_IP', "mafreebox.freebox.fr", 'Freebox_OS');
		config::save('FREEBOX_SERVER_APP_NAME', "Plugin Freebox OS", 'Freebox_OS');
		config::save('FREEBOX_SERVER_APP_ID', "plugin.freebox.jeedom", 'Freebox_OS');
		config::save('FREEBOX_SERVER_DEVICE_NAME', config::byKey("name"), 'Freebox_OS');
		$API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
		config::save('FREEBOX_API', $API_version, 'Freebox_OS');
		log::add('Freebox_OS', 'debug', 'RESET [  OK  ]');
		config::save('FREEBOX_REBOOT_DEAMON', FALSE, 'Freebox_OS');
		log::add('Freebox_OS', 'debug', ':fg-info: ───▶︎ ' . (__('RESET DU TYPE DE BOX', __FILE__)) . ':/fg:');
		config::save('TYPE_FREEBOX', '', 'Freebox_OS');
		config::save('TYPE_FREEBOX_NAME', "", 'Freebox_OS');
		config::save('TYPE_FREEBOX_TILES', "", 'Freebox_OS');
		log::add('Freebox_OS', 'debug', 'RESET [  OK  ]');
	}
	public static function EqLogic_ID($Name, $_logicalId)
	{
		$EqLogic = self::byLogicalId($_logicalId, 'Freebox_OS');
		log::add('Freebox_OS', 'debug', '───▶︎ Name : ' . $Name . ' -- LogicalID : ' . $_logicalId);
		return $EqLogic;
	}
	public static function DisableEqLogic($EqLogic, $TILES = false)
	{
		$logicalinfo = Freebox_OS::getlogicalinfo();
		if ($EqLogic != null) {
			log::add('Freebox_OS', 'debug', ':fg-info: ───▶︎ ' . (__('DESACTIVATION DE', __FILE__)) . ' : ' . $EqLogic->getname() . ':/fg:');
			if (!is_object($EqLogic->getLogicalId())) {
				$EqLogic->setIsEnable(0);
				$EqLogic->save(true);
				//log::add('Freebox_OS', 'debug', '[  OK  ] - FIN DE DESACTIVATION DE : ' . $EqLogic->getname());
			}
		}
		if ($TILES == true) {
			if (self::cronRemove('FreeboxGET')) {
				log::add('Freebox_OS', 'debug', ':fg-info: ───▶︎ ' . (__('SUPPRESSION CRON GLOBAL TITLES', __FILE__))  . ':/fg:');
			}
		}
	}
	public static function AddEqLogic($Name, $_logicalId, $category = null, $tiles = false, $eq_type = null, $eq_action = null, $logicalID_equip = null, $_autorefresh = null, $_Room = null, $Player = null, $eq_group = 'system', $type_save = false, $Player_CONFIG = null)
	{
		$EqLogic = self::byLogicalId($_logicalId, 'Freebox_OS');
		log::add('Freebox_OS', 'debug', ':fg-info:| ' . (__('Création Équipement', __FILE__)) . ' : :/fg:' . $Name . ' ── LogicalID : ' . $_logicalId . ' ── ' . (__('Catégorie', __FILE__)) . ' : ' . $category . ' ── ' . (__('Équipement Type', __FILE__)) . ' : ' . $eq_type . ' ── Logical ID Equip : ' . $logicalID_equip . ' ── Cron : ' . $_autorefresh . ' ── ' . (__('Objet', __FILE__)) . ' : ' . $_Room . ' ── ' . (__('Regroupement', __FILE__)) . ' : ' . $eq_group);
		if (!is_object($EqLogic)) {
			$EqLogic = new Freebox_OS();
			$EqLogic->setLogicalId($_logicalId);
			if ($_Room == null) {
				$defaultRoom = intval(config::byKey('defaultParentObject', "Freebox_OS", '', true));
			} else {
				// Fonction NON désactiver A TRAITER => Pose des soucis chez certain utilisateurs (Voir Fil d'actualité du Plugin)
				$defaultRoom = intval($_Room);
			}

			if ($defaultRoom != null) {
				$EqLogic->setObject_id($defaultRoom);
			}
			$EqLogic->setEqType_name('Freebox_OS');
			$EqLogic->setIsEnable(1);
			$EqLogic->setIsVisible(0);
			$EqLogic->setName($Name);
			if ($category != null) {
				$EqLogic->setcategory($category, 1);
			}

			if ($_autorefresh != null) {
				$EqLogic->setConfiguration('autorefresh', $_autorefresh);
			} else {
				$EqLogic->setConfiguration('autorefresh', '*/5 * * * *');
			}
			if ($tiles === true) {
				$EqLogic->setConfiguration('type', $eq_type);
				$EqLogic->setConfiguration('action', $eq_action);
				if ($EqLogic->getConfiguration('type', $eq_type) == 'parental' || $EqLogic->getConfiguration('type', $eq_type) == 'player') {
					$EqLogic->setConfiguration('action', $logicalID_equip);
				}
			}
			if ($eq_group != null) {
				$EqLogic->setConfiguration('eq_group', $eq_group);
			}

			if ($_logicalId === 'network' || $_logicalId === 'networkwifiguest' || $_logicalId == 'disk' || $_logicalId === 'homeadapters') {
				$EqLogic->setConfiguration('autorefresh_eqLogic', '2 1 * * *');
			}
			try {
				$EqLogic->save();
			} catch (Exception $e) {
				$EqLogic->setName($EqLogic->getName() . ' doublon ' . rand(0, 9999));
				$EqLogic->save();
			}
		}
		$EqLogic->setConfiguration('logicalID', $_logicalId);
		// Version de l'équipement écrite pour tous les équipements, à la création comme à chaque recherche
		$EqLogic->setConfiguration('VersionLogicalID', self::EQ_VERSION);
		$_autorefresh_actuel = $EqLogic->getConfiguration('autorefresh');

		if ($tiles === true) {
			if ($eq_type != 'pir' && $eq_type != 'kfb' && $eq_type != 'dws' && $eq_type != 'alarm' && $eq_type != 'basic_shutter' && $eq_type != 'shutter'  && $eq_type != 'opener' && $eq_type != 'plug') {
				$EqLogic->setConfiguration('type', $eq_type);
			} else {
				$EqLogic->setConfiguration('type2', $eq_type);
				if ($eq_type === 'pir') {
					$EqLogic->setConfiguration('info', 'mouv_sensor');
				}
			}
			if ($eq_action != null) {
				$EqLogic->setConfiguration('action', $eq_action);
			}
			if ($EqLogic->getConfiguration('type', $eq_type) === 'parental' || $EqLogic->getConfiguration('type', $eq_type) === 'player') {
				$EqLogic->setConfiguration('action', $logicalID_equip);
			}
			if ($EqLogic->getConfiguration('type', $eq_type) === 'VM') {
				$id_vm = strval($logicalID_equip);
				$EqLogic->setConfiguration('action', $id_vm);
			}
			if ($eq_group != null) {
				$EqLogic->setConfiguration('eq_group', $eq_group);
			}
		}
		if ($Player != null) {
			$EqLogic->setConfiguration('player', $Player);
			if ($Player_CONFIG != null) {
				if ($Player_CONFIG['player_ID_MAC'] != null) {
					$EqLogic->setConfiguration('player_MAC', $Player_CONFIG['player_ID_MAC']);
				}
				$EqLogic->setConfiguration('player_API_VERSION', $Player_CONFIG['player_API_VERSION']);
				if ($Player_CONFIG['player_ID_MAC'] !=  $eq_action) {
					if ($eq_action != null) {
						$EqLogic->setConfiguration('action', $eq_action);
					}
				}
				if ($Player_CONFIG['player_MAC_ADDRESS'] != null) {
					$EqLogic->setConfiguration('player_MAC_ADDRESS', $Player_CONFIG['player_MAC_ADDRESS']);
				}
				log::add('Freebox_OS', 'debug', ':fg-info:| ───▶︎ ' . (__('Configuration spécifique pour les players', __FILE__)) .  ' : :/fg:' . $Player_CONFIG['player_ID_MAC'] . ' / ' . $Player_CONFIG['player_API_VERSION']);
			}
		}
		if ($type_save == false) {
			$EqLogic->save();
		} else {
			$EqLogic->save(true);
		}
		return $EqLogic;
	}

	public static function templateWidget()
	{
		return Free_Template::getTemplate();
	}

	public function AddCommand($Name, $_logicalId, $Type = 'info', $SubType = 'binary', $Template = null, $unite = null, $generic_type = null, $IsVisible = 1, $link_I = 'default', $link_logicalId = 'default',  $invertBinary_display = '0', $icon = null, $forceLineB = '0', $valuemin = 'default', $valuemax = 'default', $_order = null, $IsHistorized = '0', $forceIcone_widget = false, $repeatevent = 'never', $_logicalId_slider = null, $_iconname = null, $_home_config_eq = null, $_calculValueOffset = null, $_historizeRound = null, $_noiconname = null, $invertSlide = null, $request = null, $_eq_type_home = null, $forceLineA = null, $listValue = null, $updatenetwork = false, $name_connectivity_type = null, $listValue_Update = null, $_display_parameters = null, $invertBinary_config = null, $PARATemplate = null)
	{
		if ($listValue_Update == true) {
			log::add('Freebox_OS', 'debug', ':fg-info:| ' . (__('Création Commande', __FILE__)) . ' : :/fg:' . $Name . ' ── LogicalID : ' . $_logicalId . ' ── ' . (__('Mise à jour de la liste de choix avec les valeurs', __FILE__)) . ' : ' . $listValue . ':/fg:');
		} else if ($updatenetwork != false) {
		} else {
			log::add('Freebox_OS', 'debug', ':fg-info:| ' . (__('Création Commande', __FILE__)) . ' : :/fg:' . $Name . ' ── ' . (__("Type / SubType", __FILE__)) . ' : '  . $Type . '/' . $SubType . ' ── LogicalID : ' . $_logicalId . ' ──  Template Widget / Ligne : ' . $Template . '/' . $forceLineB . ' ── ' . (__('Type de générique', __FILE__)) . ' : ' . $generic_type . ' ── ' . (__('Inverser Affichage', __FILE__)) . ' : '  .  $invertBinary_display . ' ── ' . (__('Inverser Valeur Binaire', __FILE__)) . ' : '  .  $invertBinary_config . ' ── ' . (__('Icône', __FILE__)) . ' : ' . $icon . ' ── ' . (__('Min/Max', __FILE__)) . ' : ' . $valuemin . '/' . $valuemax . ' ── Calcul/Arrondi : ' . $_calculValueOffset . '/' . $_historizeRound . ' ── ' . (__('Ordre', __FILE__)) . ' : ' . $_order);
		}
		$Cmd = $this->getCmd($Type, $_logicalId);
		if (!is_object($Cmd)) {
			$VerifName = $Name;
			$Cmd = new Freebox_OSCmd();
			$Cmd->setId(null);
			$Cmd->setLogicalId($_logicalId);
			$Cmd->setEqLogic_id($this->getId());
			$count = 0;
			if ($name_connectivity_type != null) {
				if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $VerifName))) {
					$VerifName = $VerifName . ' (' . $name_connectivity_type . ')';
				}
				if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $VerifName))) {
					$VerifName = $VerifName . ' (' . $name_connectivity_type . ' - ' . $_logicalId . ')';
				}
			}
			while (is_object(cmd::byEqLogicIdCmdName($this->getId(), $VerifName))) {
				$count++;
				$VerifName = $Name . '(' . $count . ')';
			}
			$Cmd->setName($VerifName);

			$Cmd->setType($Type);
			$Cmd->setSubType($SubType);
			if ($SubType == 'numeric' || ($Type == 'action' && $SubType == 'slider')) {
				if ($unite != null) {
					$Cmd->setUnite($unite);
				}
				if ($valuemin != 'default') {
					$Cmd->setConfiguration('minValue', $valuemin);
				}
				if ($valuemax != 'default') {
					$Cmd->setConfiguration('maxValue', $valuemax);
				}
			}
			$Cmd->save();

			if ($Template != null) {
				$Cmd->setTemplate('dashboard', $Template);
				$Cmd->setTemplate('mobile', $Template);
				if ($PARATemplate != null) {
					$Cmd->setDisplay('parameters', $PARATemplate);
					log::add('Freebox_OS', 'debug', ':fg-info:| ' . (__('Création Commande', __FILE__)) . ' : :/fg:' . 'TEST');
				}
			}
			$Cmd->setIsVisible($IsVisible);
			if ($SubType != 'string') {
				if ($IsHistorized != null) {
					$Cmd->setIsHistorized($IsHistorized);
				}
			}
			if ($invertBinary_display != null && $SubType == 'binary') {
				$Cmd->setDisplay('invertBinary', 1);
			}
			if ($invertBinary_config != null) {
				$Cmd->setConfiguration('invertBinary', 1);
			}
			if ($invertSlide != null) {
				if ($Type == 'action') {
					$Cmd->setConfiguration('invertslide', 1);
				} else {
					$Cmd->setDisplay('invertBinary', 1);
				}
			}
			if ($icon != null) {
				$Cmd->setDisplay('icon', '<i class="' . $icon . '"></i>');
			}
			if ($forceLineB != null) {
				$Cmd->setDisplay('forceReturnLineBefore', 1);
			}
			if ($forceLineA != null) {
				$Cmd->setDisplay('forceReturnLineAfter', 1);
			}
			if ($_iconname != null) {
				$Cmd->setDisplay('showIconAndNamedashboard', 1);
				$Cmd->setDisplay('showIconAndNamemobile', 1);
				//$Cmd->setDisplay('title_disable', true);
			}
			if ($_display_parameters != null) {
				$Cmd->setDisplay('parameters', $_display_parameters);
				$Cmd->save();
			}
			if ($_noiconname != null) {
				$Cmd->setDisplay('showNameOndashboard', 0);
				$Cmd->setDisplay('showNameOnmobile', 0);
			}
			if ($_calculValueOffset != null) {
				$Cmd->setConfiguration('calculValueOffset', $_calculValueOffset);
			}
			if ($_historizeRound != null) {
				$Cmd->setConfiguration('historizeRound', $_historizeRound);
			}

			if ($request != null) {
				$Cmd->setConfiguration('request', $request);
			}

			if ($SubType == 'numeric' || ($Type == 'action' && $SubType == 'slider')) {
				if ($unite != null) {
					$Cmd->setUnite($unite);
				}
				if ($valuemin != 'default') {
					$Cmd->setConfiguration('minValue', $valuemin);
				}
				if ($valuemax != 'default') {
					$Cmd->setConfiguration('maxValue', $valuemax);
				}
			}

			$Cmd->save();
			if ($_order != null) {
				$Cmd->setOrder($_order);
			}
		}

		if ($_home_config_eq != null) { // Compatibilité Homebridge
			if ($_home_config_eq == 'SetModeAbsent') {
				$this->setConfiguration($_home_config_eq, $Cmd->getId() . "|" . $Name);
				$this->setConfiguration('SetModePresent', "NOT");
				$this->setConfiguration('ModeAbsent', $Name);
				log::add('Freebox_OS', 'debug', '| :fg-info:───▶︎ ' . (__('Paramétrage du Mode Homebridge', __FILE__)) . ' Set Mode ::/fg: SetModePresent => NOT' . ' -- ' . (__('Paramétrage du Mode Homebridge Set Mode', __FILE__)) . ' : ' . $_home_config_eq);
				//log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Paramétrage du Mode Homebridge', __FILE__)) . ' Set Mode : SetModePresent => NOT' . ' -- ' . (__('Paramétrage du Mode Homebridge Set Mode', __FILE__)) . ' : ' . $_home_config_eq);
			} else if ($_home_config_eq == 'SetModeNuit') {
				$this->setConfiguration($_home_config_eq, $Cmd->getId() . "|" . $Name);
				$this->setConfiguration('ModeNuit', $Name);
				log::add('Freebox_OS', 'debug', '| :fg-info:───▶︎ ' . (__('Paramétrage du Mode Homebridge', __FILE__)) . ' Set Mode ::/fg: SetModePresent => NOT' . ' -- ' . (__('Paramétrage du Mode Homebridge Set Mode', __FILE__)) . ' : ' . $_home_config_eq);
				//log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Paramétrage du Mode Homebridge Set Mode', __FILE__)) . ' : ' . $_home_config_eq);
			} else if ($_home_config_eq == 'mouv_sensor') {
				$this->setConfiguration('info', $_home_config_eq);
				if ($invertBinary_config != null  && $SubType == 'binary') { //Correction pour prise en compte fonction Core
					log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Application Correctif pour prendre en compte fonction Core pour la commande', __FILE__)) . ' : ' . $Name . ' - ' . (__('Type de capteur', __FILE__)) . ' :' . $_home_config_eq);
					$Cmd->setConfiguration('invertBinary', $invertBinary_config);
					$Cmd->setDisplay('invertBinary', $invertBinary_display);
				}
				$Cmd->setConfiguration('info', $_home_config_eq);
			}
		}
		if ($_eq_type_home != null) { // Node
			$Cmd->setConfiguration('TypeNode', $_eq_type_home);
		}
		$this->save(true);
		if ($generic_type != null) {
			$Cmd->setGeneric_type($generic_type);
		}
		if ($_logicalId_slider != null && $link_I != 'CARD') { // logical Id spécial Slider
			$Cmd->setConfiguration('logicalId_slider', $link_I);
		} else {
			if ($link_I === 'CARD') {
				$Cmd->setConfiguration('WIFI_CARD', $link_I);
			}
		}
		if ($Type == 'info') {
			if ($repeatevent === true || $repeatevent === 'never') {
				$Cmd->setConfiguration('repeatEventManagement', 'never');
			} else {
				$Cmd->setConfiguration('repeatEventManagement', 'always');
			}
		}
		if ($SubType == 'numeric' || ($Type == 'action' && $SubType == 'slider')) {
			if ($valuemin != 'default') {
				$Cmd->setConfiguration('minValue', $valuemin);
			}
			if ($valuemax != 'default') {
				$Cmd->setConfiguration('maxValue', $valuemax);
			}
		}
		if (is_object($link_I) && $Type == 'action') {
			$Cmd->setValue($link_I->getId());
		}
		if ($link_logicalId != 'default') {
			if ($link_logicalId == 'DELETE') {
				$Cmd->setConfiguration('logicalId', NULL);
			} else {
				$Cmd->setConfiguration('logicalId', $link_logicalId);
			}
		}
		// Mise à jour des noms de la commande pour WIFI
		if ($link_I == 'CARD') {
			if ($Name != $Cmd->getName()) {
				log::add('Freebox_OS', 'debug', '| ───▶︎ :fg-info:' . (__('Nom différent sur la Freebox pour la commande Wifi', __FILE__)) . ' ::/fg: ' . $Name . ':fg-info: -- ' . (__('Nom de la commande Jeedom', __FILE__)) . ' ::/fg: ' . $Cmd->getName());
				if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $Name))) {
					$VerifName = $Name .  ' - (' . $_logicalId . ')';
					log::add('Freebox_OS', 'debug', '|  :fg-warning:└───▶︎  ' . __('Une commande porte déjà ce nom', __FILE__) . ' ::/fg: ' . $VerifName);
				} else {
					$VerifName  = $Name;
					log::add('Freebox_OS', 'debug', '|  :fg-success:└───▶︎  ' . __('Aucune commande ne porte ce nom, changement du nom  OK', __FILE__) . ' ::/fg: ' . $VerifName);
				}
				if ($VerifName != $Cmd->getName()) {
					$Cmd->setName($VerifName);
					$Cmd->save();
				}
			}
		}

		// Mise à jour des noms de la commande pour le Network
		if ($updatenetwork != false) {
			if ($updatenetwork['updatename'] == true) {
				if ($Name != $Cmd->getName()) {
					log::add('Freebox_OS', 'debug', '| ───▶︎ :fg-info:' . (__('Nom différent sur la Freebox', __FILE__)) . ' ::/fg: ' . $Name . ':fg-info: -- ' . (__('Nom de la commande Jeedom', __FILE__)) . ' ::/fg: ' . $Cmd->getName());
					if ($name_connectivity_type != 'Wifi Ethernet ?') {
						if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $Name))) {
							$VerifName = $Name . ' (' . ucwords($name_connectivity_type)  . ')';
							log::add('Freebox_OS', 'debug', '|  :fg-warning:└───▶︎  ' . __('Une commande porte déjà ce nom donc ajout du type de connection', __FILE__) . ' ::/fg: ' . $VerifName);
						} else {
							$VerifName = $Name;
							log::add('Freebox_OS', 'debug', '|  :fg-success:└───▶︎  ' . __('Aucune commande ne porte ce nom, changement du nom OK', __FILE__) . ' ::/fg: ' . $VerifName);
						}
					} else {
						if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $Name))) {
							$VerifName = $Name . ' (' . $updatenetwork['mac_address'] . ')';
							log::add('Freebox_OS', 'debug', '|  :fg-warning:└───▶︎  ' . __('Une commande porte déjà ce nom donc ajout de l\'adresse MAC', __FILE__) . ' ::/fg: ' . $VerifName);
						} else {
							$VerifName = $Name;
							log::add('Freebox_OS', 'debug', '|  :fg-success:└───▶︎  ' . __('Aucune commande ne porte ce nom, changement du nom OK', __FILE__) . ' ::/fg: ' . $VerifName);
						}
					}
					$Name_wifi = $Name . '(Wifi)';
					$Name_ethernet = $Name . '(Ethernet)';


					if ($VerifName === $Cmd->getName() || $Name_wifi === $Cmd->getName() || $Name_ethernet === $Cmd->getName()) {
						$Cmd->setName($VerifName);
						$Cmd->save();
					} else {
						if ($name_connectivity_type != null) {
							if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $Name))) {
								$Name = $VerifName;
							}
						}
						if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $VerifName))) {
							$VerifName = $VerifName . ' - (' . $_logicalId . ')';
						}
						if ($VerifName != $Cmd->getName()) {
							$Cmd->setName($VerifName);
							$Cmd->save();
						}
					}
				}
			}
			if (isset($updatenetwork['UpdateVisible']) && $updatenetwork['UpdateVisible'] == true) {
				if ($updatenetwork['IsVisible_option'] == 0) {
					$Cmd->setIsVisible(0);
					$Cmd->save();
				} else {
					$Cmd->setIsVisible(1);
					$Cmd->save();
				}
			}
			$Cmd->setConfiguration('host_type', $updatenetwork['host_type']);
			if (isset($updatenetwork['host_category'])) {
				$Cmd->setConfiguration('host_category', $updatenetwork['host_category']);
			}
			if (isset($updatenetwork['repeatevent'])) {
				if ($repeatevent == $updatenetwork['repeatevent'] && $Type == 'info') {
					$Cmd->setConfiguration('repeatEventManagement', 'never');
				}
			}
			$Cmd->setConfiguration('IPV4', $updatenetwork['IPV4']);
			$Cmd->setConfiguration('IPV6', $updatenetwork['IPV6']);
			if (isset($updatenetwork['UpdateVisible'])) {
				if ($updatenetwork['wifiband'] !=  null) {
					$Cmd->setConfiguration('wifiband', $updatenetwork['wifiband']);
				}
			}
			$Cmd->setConfiguration('mac_address', $updatenetwork['mac_address']);
			$Cmd->setConfiguration('invertBinary', 0); //│===============================> Correction Bug du 14.01.2024
			if ($updatenetwork['order'] != null) {
				$Cmd->setOrder($updatenetwork['order']);
			}
		}
		// Mise à jour des noms de la commande pour le Wifi en cas de changement de box		
		if ($forceIcone_widget == true) {
			if ($icon != null) {
				$Cmd->setDisplay('icon', '<i class="' . $icon . '"></i>');
			}
			if ($Template != null) {
				$Cmd->setTemplate('dashboard', $Template);
				$Cmd->setTemplate('mobile', $Template);
			}
			$Cmd->setIsVisible($IsVisible);

			if ($forceLineB != null) {
				$Cmd->setDisplay('forceReturnLineBefore', 1);
			}
			if ($forceLineA != null) {
				$Cmd->setDisplay('forceReturnLineAfter', 1);
			}

			if ($_iconname != null) {
				$Cmd->setDisplay('showIconAndNamedashboard', 1);
			}
		}
		if ($listValue != null) {
			$Cmd->setConfiguration('listValue', $listValue);
		}

		$Cmd->save();

		// Création de la commande refresh
		$createRefreshCmd  = true;
		$refresh = $this->getCmd(null, 'refresh');
		if (!is_object($refresh)) {
			$refresh = cmd::byEqLogicIdCmdName($this->getId(), __('Rafraichir', __FILE__));
			if (is_object($refresh)) {
				$createRefreshCmd = false;
			}
		}
		if ($createRefreshCmd) {
			if (!is_object($refresh)) {
				$refresh = new Freebox_OSCmd();
				$refresh->setLogicalId('refresh');
				$refresh->setIsVisible(1);
				$refresh->setName(__('Rafraichir', __FILE__));
			}
			$refresh->setType('action');
			$refresh->setSubType('other');
			$refresh->setEqLogic_id($this->getId());
			$refresh->save();
		}
		return $Cmd;
	}
	/*     * *********************Méthodes d'instance************************* */
	public function preInsert() {}

	public function postInsert() {}

	public function toHtml($_version = 'dashboard')
	{
		// Widget dédié : Gestion réseau, Partages réseau et Système, sur le Dashboard et le mobile, s'il est activé sur l'équipement (option "Widget dédié")
		$widgetOption = array('management' => 'widgetManagement', 'netshare' => 'widgetNetshare', 'system' => 'widgetSystem', 'phone' => 'widgetPhone', 'downloads' => 'widgetDownloads', 'connexion' => 'widgetConnexion', 'wifi' => 'widgetWifi', 'LCD' => 'widgetLCD', 'disk' => 'widgetDisk', 'parental' => 'widgetParental');
		// Profils du contrôle parental : un équipement par profil (logicalId "parental_<id>"), même widget pour tous
		$logicalId = ($this->getConfiguration('type') == 'parental') ? 'parental' : $this->getLogicalId();
		if (!isset($widgetOption[$logicalId]) || $this->getConfiguration($widgetOption[$logicalId], 1) != 1 || !in_array(jeedom::versionAlias($_version), array('dashboard', 'mobile'), true)) {
			return parent::toHtml($_version);
		}
		$replace = $this->preToHtml($_version);
		if (!is_array($replace)) {
			return $replace;
		}
		// Bouton Rafraîchir toujours affiché, que la commande "refresh" soit visible ou non
		$refreshCmd = $this->getCmd('action', 'refresh');
		$replace['#refresh_id#'] = is_object($refreshCmd) ? $refreshCmd->getId() : '';
		$esc = function ($_text) {
			return htmlspecialchars((string) $_text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		};
		// Commande affichée dans le widget seulement si elle est visible (case "Afficher" de la commande)
		$visibleCmd = function ($_type, $_logicalId) {
			$cmd = $this->getCmd($_type, $_logicalId);
			return (is_object($cmd) && $cmd->getIsVisible() == 1) ? $cmd : null;
		};

		// Système : infos principales, capteurs (températures, ventilateurs), 4G et redémarrage
		// Contrôle parental : état du profil, autoriser / bloquer, autoriser ou bloquer temporairement, appareils et vacances du profil
		if ($logicalId == 'parental') {
			$state = $visibleCmd('info', 'current_mode');
			$buttons = array();
			foreach (array('allowed' => array('fas fa-user-check', __('Autoriser', __FILE__), 'fbxR-start'), 'denied' => array('fas fa-user-lock', __('Bloquer', __FILE__), 'fbxR-stop')) as $action => $button) {
				$cmd = $visibleCmd('action', $action);
				if (is_object($cmd)) {
					$buttons[] = array('id' => $cmd->getId(), 'icon' => $button[0], 'label' => $button[1], 'class' => $button[2]);
				}
			}
			$temp = null;
			$tempCmd = $visibleCmd('action', 'tempDenied');
			if (is_object($tempCmd)) {
				$list = array();
				foreach (explode(';', (string) $tempCmd->getConfiguration('listValue', '')) as $entry) {
					if ($entry === '') continue;
					$part = explode('|', $entry, 2);
					$list[] = array('value' => $part[0], 'label' => $part[1] ?? $part[0]);
				}
				if (!empty($list)) {
					$temp = array('id' => $tempCmd->getId(), 'list' => $list);
				}
			}
			$lists = array();
			foreach (array(
				'macs' => array(__('Appareils', __FILE__), 'fas fa-laptop', __('Aucun appareil associé au profil', __FILE__)),
				'cdayranges' => array(__('Vacances', __FILE__), 'fas fa-umbrella-beach', __('Aucune période de Vacances associées au profil', __FILE__)),
			) as $info => $item) {
				$cmd = $visibleCmd('info', $info);
				if (is_object($cmd)) {
					// Texte de la Freebox quand la liste est vide : ligne ignorée
					$lists[] = array('id' => $cmd->getId(), 'value' => (string) $cmd->execCmd(), 'label' => $item[0], 'icon' => $item[1], 'empty' => array_values(array_unique(array($item[2], __($item[2], 'core/class/Free_Refresh.class.php')))));
				}
			}
			$data = array(
				'state' => is_object($state) ? array('id' => $state->getId(), 'value' => (string) $state->execCmd()) : null,
				'buttons' => $buttons,
				'temp' => $temp,
				'lists' => $lists,
				'admin' => isConnect('admin') ? 1 : 0,
				'txt' => array(
					'states' => array(
						'allowed' => __('Autorisé', __FILE__),
						'denied' => __('Bloqué', __FILE__),
						'webonly' => __('Navigation web uniquement', __FILE__),
					),
					'tempAllow' => __('Autoriser pendant', __FILE__),
					'tempDeny' => __('Bloquer pendant', __FILE__),
					'choose' => __('-- Choisir --', __FILE__),
					'readOnly' => __('Réservé aux administrateurs', __FILE__),
				),
			);
			$icon = (string) $this->getConfiguration('profile_icon', '');
			$replace['#parental_icon#'] = ($icon !== '') ? '<img src="' . $esc($icon) . '" alt="">' : '<i class="fas fa-child"></i>';
			$replace['#txt_title#'] = $esc($this->getName());
			$replace['#txt_sub#'] = $esc(__('Contrôle parental', __FILE__));
			$replace['#parental_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'parental', 'Freebox_OS')));
		}
		// Disques : température et rotation de chaque disque, occupation des partitions, état des RAID
		if ($logicalId == 'disk') {
			$disks = array();
			$partitions = array();
			$raids = array();
			$members = array();
			foreach ($this->getCmd('info') as $cmd) {
				if ($cmd->getIsVisible() != 1) continue;
				$id = (string) $cmd->getLogicalId();
				$item = array('id' => $cmd->getId(), 'value' => (string) $cmd->execCmd());
				// Numéro de série ou nom entre crochets / après "Raid" dans le nom de la commande
				$serial = preg_match('/\[(.*)\]/', $cmd->getName(), $match) ? $match[1] : '';
				if (preg_match('/^(.+)_(temp|spinning)$/', $id, $match)) {
					$disks[$match[1]]['label'] = ($serial !== '') ? $serial : $match[1];
					$disks[$match[1]][$match[2]] = $item + array('unit' => $cmd->getUnite());
				} elseif (preg_match('/^(.+)_(state|sync_action|degraded)$/', $id, $match)) {
					$raids[$match[1]]['label'] = preg_match('/^Raid (.+) (state|sync_action|degraded)$/', $cmd->getName(), $name) ? $name[1] : $match[1];
					$raids[$match[1]][$match[2]] = $item;
				} elseif (preg_match('/^(.+)_role$/', $id)) {
					$members[] = $item + array('label' => trim(str_replace('Etat Role Disque', '', $cmd->getName())));
				} elseif ($cmd->getUnite() == '%') {
					$partitions[] = $item + array('label' => $cmd->getName());
				}
			}
			$data = array(
				'disks' => array_values($disks),
				'partitions' => $partitions,
				'raids' => array_values($raids),
				'members' => $members,
				'txt' => array(
					'disk' => __('Disque', __FILE__),
					'spinning' => __('En rotation', __FILE__),
					'stopped' => __('À l\'arrêt', __FILE__),
					'degraded' => __('Dégradé', __FILE__),
					'ok' => __('OK', __FILE__),
				),
			);
			$replace['#txt_title#'] = $esc(__('Disques', __FILE__));
			$replace['#txt_disks#'] = $esc(__('Disques', __FILE__));
			$replace['#txt_partitions#'] = $esc(__('Partitions', __FILE__));
			$replace['#txt_raid#'] = $esc(__('RAID', __FILE__));
			$replace['#disk_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'disk', 'Freebox_OS')));
		}
		// Afficheur LCD : écran (luminosité, clé Wifi, orientation) et bandeau LED (allumage, animation, luminosité, LED de façade)
		if ($logicalId == 'LCD') {
			// Interrupteur : info d'état + commandes On / Off visibles
			$toggle = function ($_info, $_label, $_icon) use ($visibleCmd) {
				$state = $this->getCmd('info', $_info);
				$on = $visibleCmd('action', $_info . 'On');
				$off = $visibleCmd('action', $_info . 'Off');
				if (!is_object($state) || !is_object($on) || !is_object($off)) return null;
				return array('type' => 'toggle', 'label' => $_label, 'icon' => $_icon, 'state' => $state->getId(), 'on' => $on->getId(), 'off' => $off->getId(), 'value' => ($state->execCmd() == 1) ? 1 : 0);
			};
			// Liste : commande select visible (code|libellé) + info d'état
			$select = function ($_action, $_info, $_label, $_icon) use ($visibleCmd) {
				$action = $visibleCmd('action', $_action);
				$state = $this->getCmd('info', $_info);
				if (!is_object($action) || !is_object($state)) return null;
				$list = array();
				foreach (explode(';', (string) $action->getConfiguration('listValue', '')) as $entry) {
					if ($entry === '') continue;
					$part = explode('|', $entry, 2);
					$list[] = array('value' => $part[0], 'label' => $part[1] ?? $part[0]);
				}
				return empty($list) ? null : array('type' => 'select', 'label' => $_label, 'icon' => $_icon, 'id' => $action->getId(), 'state' => $state->getId(), 'value' => trim((string) $state->execCmd()), 'list' => $list);
			};
			// Curseur : commande slider visible + info d'état
			$slider = function ($_action, $_info, $_label, $_icon) use ($visibleCmd) {
				$action = $visibleCmd('action', $_action);
				$state = $this->getCmd('info', $_info);
				if (!is_object($action) || !is_object($state)) return null;
				return array('type' => 'slider', 'label' => $_label, 'icon' => $_icon, 'id' => $action->getId(), 'state' => $state->getId(), 'value' => (float) $state->execCmd(), 'min' => (float) $action->getConfiguration('minValue', 0), 'max' => (float) $action->getConfiguration('maxValue', 100), 'unit' => $state->getUnite());
			};
			$sections = array(
				array('title' => __('Écran', __FILE__), 'items' => array_values(array_filter(array(
					$slider('brightness_action', 'brightness', __('Luminosité', __FILE__), 'fas fa-adjust'),
					$select('orientation', 'orientation', __('Orientation', __FILE__), 'fas fa-sync-alt'),
					$toggle('orientation_forced', __('Forcer l\'orientation', __FILE__), 'fas fa-lock'),
					$toggle('hide_wifi_key', __('Cacher la clé Wifi', __FILE__), 'fas fa-key'),
				)))),
				array('title' => __('Bandeau LED', __FILE__), 'items' => array_values(array_filter(array(
					$toggle('led_strip_enabled', __('Bandeau LED', __FILE__), 'fas fa-lightbulb'),
					$select('led_strip_animation_action', 'led_strip_animation', __('Animation', __FILE__), 'fas fa-magic'),
					$slider('led_strip_brightness_action', 'led_strip_brightness', __('Luminosité', __FILE__), 'fas fa-adjust'),
					$toggle('hide_status_led', __('Éteindre la LED de façade', __FILE__), 'fas fa-power-off'),
				)))),
			);
			$data = array(
				'sections' => array_values(array_filter($sections, function ($_section) {
					return !empty($_section['items']);
				})),
				'admin' => isConnect('admin') ? 1 : 0,
				'txt' => array('readOnly' => __('Réservé aux administrateurs', __FILE__)),
			);
			$replace['#txt_title#'] = $esc(__('Afficheur LCD', __FILE__));
			$replace['#lcd_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'lcd', 'Freebox_OS')));
		}
		// Wifi : interrupteurs (Wifi, planning, Éco-WiFi), cartes avec leurs appareils connectés, modes (veille, steering), WPS et filtrage MAC
		if ($logicalId == 'wifi') {
			// Choix : liste d'une commande select (code|libellé) et valeur de son info
			$select = function ($_action, $_info, $_label, $_icon) use ($visibleCmd) {
				$selectCmd = $visibleCmd('action', $_action);
				$infoCmd = $this->getCmd('info', $_info);
				if (!is_object($selectCmd) || !is_object($infoCmd)) return null;
				$list = array();
				foreach (explode(';', (string) $selectCmd->getConfiguration('listValue', '')) as $entry) {
					if ($entry === '') continue;
					$part = explode('|', $entry, 2);
					$list[] = array('value' => $part[0], 'label' => $part[1] ?? $part[0]);
				}
				return empty($list) ? null : array('id' => $selectCmd->getId(), 'state' => $infoCmd->getId(), 'value' => trim((string) $infoCmd->execCmd()), 'list' => $list, 'label' => $_label, 'icon' => $_icon);
			};
			$toggles = array();
			foreach (array(
				'wifiStatut' => array('wifiStatutOn', 'wifiStatutOff', __('Wifi', __FILE__), 'fas fa-wifi'),
				'use_planning' => array('use_planningOn', 'use_planningOff', __('Planification', __FILE__), 'fas fa-calendar-alt'),
				'power_saving' => array('power_savingOn', 'power_savingOff', __('Mode Éco-WiFi', __FILE__), 'fas fa-leaf'),
			) as $info => $toggle) {
				$state = $this->getCmd('info', $info);
				$on = $visibleCmd('action', $toggle[0]);
				$off = $visibleCmd('action', $toggle[1]);
				if (is_object($state) && is_object($on) && is_object($off)) {
					$toggles[] = array('label' => $toggle[2], 'icon' => $toggle[3], 'state' => $state->getId(), 'on' => $on->getId(), 'off' => $off->getId(), 'value' => ($state->execCmd() == 1) ? 1 : 0);
				}
			}
			// Cartes Wifi : état de la carte et liste des appareils connectés (commande "list_<carte>")
			$cards = array();
			foreach ($this->getCmd('info') as $cmd) {
				if ($cmd->getConfiguration('WIFI_CARD') != 'CARD' || $cmd->getIsVisible() != 1) continue;
				$list = $visibleCmd('info', 'list_' . $cmd->getLogicalId());
				$cards[] = array(
					'label' => trim(str_replace(__('Etat Wifi', __FILE__), '', $cmd->getName())),
					'state' => array('id' => $cmd->getId(), 'value' => (string) $cmd->execCmd()),
					'list' => is_object($list) ? array('id' => $list->getId(), 'value' => (string) $list->execCmd()) : null,
				);
			}
			// WPS : état, une commande de démarrage par réseau, arrêt de toutes les sessions
			$wps = null;
			$wpsState = $this->getCmd('info', 'wifiWPS');
			if (is_object($wpsState)) {
				$wpsOn = array();
				foreach ($this->getCmd('action') as $cmd) {
					if ($cmd->getLogicalId() != 'wifiSessionWPSOff' && $cmd->getValue() == $wpsState->getId() && $cmd->getIsVisible() == 1) {
						$wpsOn[] = array('id' => $cmd->getId(), 'label' => preg_match('/\((.*)\)/', $cmd->getName(), $match) ? $match[1] : $cmd->getName());
					}
				}
				$wpsOff = $visibleCmd('action', 'wifiSessionWPSOff');
				if (!empty($wpsOn) || is_object($wpsOff)) {
					$wps = array('state' => array('id' => $wpsState->getId(), 'value' => (string) $wpsState->execCmd()), 'on' => $wpsOn, 'off' => is_object($wpsOff) ? $wpsOff->getId() : '');
				}
			}
			$macLists = array();
			foreach (array('whitelist' => __('Liste blanche', __FILE__), 'blacklist' => __('Liste noire', __FILE__)) as $info => $label) {
				$cmd = $visibleCmd('info', $info);
				if (is_object($cmd)) {
					$macLists[] = array('label' => $label, 'icon' => ($info == 'whitelist') ? 'fas fa-list-alt' : 'far fa-list-alt', 'list' => array('id' => $cmd->getId(), 'value' => (string) $cmd->execCmd()));
				}
			}
			$data = array(
				'toggles' => $toggles,
				'cards' => $cards,
				'selects' => array_values(array_filter(array(
					$select('mode_planning', 'planning_mode', __('Veille planifiée', __FILE__), 'fas fa-moon'),
					$select('mode_steering_level', 'steering_level', __('Steering', __FILE__), 'fas fa-random'),
				))),
				'wps' => $wps,
				'macLists' => $macLists,
				'admin' => isConnect('admin') ? 1 : 0,
				'txt' => array(
					'devices' => __('Appareils connectés', __FILE__),
					// Liste vide : la Freebox renvoie "Vide" (Free_API::mac_filter_list)
					'empty' => array_values(array_unique(array('Vide', __('Vide', __FILE__)))),
					'wps' => __('WPS', __FILE__),
					'wpsOn' => __('Session WPS en cours', __FILE__),
					'wpsOff' => __('Aucune session WPS', __FILE__),
					'wpsStop' => __('Arrêter', __FILE__),
					'readOnly' => __('Réservé aux administrateurs', __FILE__),
					'states' => array(
						'active' => __('Actif', __FILE__),
						'disabled' => __('Désactivé', __FILE__),
						'disabled_planning' => __('Désactivé (planification)', __FILE__),
						'disabled_power_saving' => __('Désactivé (Éco-WiFi)', __FILE__),
						'no_active_bss' => __('Aucun réseau actif', __FILE__),
						'starting' => __('Démarrage', __FILE__),
						'scanning' => __('Recherche', __FILE__),
						'acs' => __('Choix du canal', __FILE__),
						'ht_scan' => __('Recherche', __FILE__),
						'dfs' => __('Recherche radar (DFS)', __FILE__),
						'no_param' => __('Non configuré', __FILE__),
						'bad_param' => __('Configuration incorrecte', __FILE__),
						'failed' => __('Erreur', __FILE__),
					),
				),
			);
			$replace['#txt_title#'] = $esc(__('Wifi', __FILE__));
			$replace['#txt_cards#'] = $esc(__('Cartes Wifi', __FILE__));
			$replace['#txt_mac#'] = $esc(__('Filtrage MAC', __FILE__));
			$replace['#wifi_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'wifi', 'Freebox_OS')));
		}
		// Freebox débits : état, débits (avec le maximum de la ligne), volumes, adresses, fibre et 4G - xDSL
		if ($logicalId == 'connexion') {
			$item = function ($_logicalId, $_label, $_kind = 'text', $_icon = '') use ($visibleCmd) {
				$cmd = $visibleCmd('info', $_logicalId);
				return is_object($cmd) ? array('id' => $cmd->getId(), 'label' => $_label, 'kind' => $_kind, 'icon' => $_icon, 'value' => (string) $cmd->execCmd(), 'unit' => $cmd->getUnite()) : null;
			};
			$list = function ($_items) {
				return array_values(array_filter($_items));
			};
			// Débits : valeur actuelle et maximum de la ligne (barre de remplissage)
			$rates = array();
			foreach (array(
				'rate_down' => array('bandwidth_down', __('Descendant', __FILE__), 'fas fa-arrow-down icon_green'),
				'rate_up' => array('bandwidth_up', __('Montant', __FILE__), 'fas fa-arrow-up icon_blue'),
			) as $rate => $info) {
				$current = $item($rate, $info[1], 'rate', $info[2]);
				if ($current !== null) {
					$max = $item($info[0], '');
					$current['max'] = $max;
					$rates[] = $current;
				}
			}
			$sections = array(
				array('title' => __('Volumes', __FILE__), 'items' => $list(array(
					$item('bytes_down', __('Reçu', __FILE__), 'text', 'fas fa-arrow-down icon_green'),
					$item('bytes_up', __('Émis', __FILE__), 'text', 'fas fa-arrow-up icon_blue'),
				))),
				array('title' => __('Adresses', __FILE__), 'items' => $list(array(
					$item('ipv4', __('IPv4', __FILE__)),
					$item('ipv6', __('IPv6', __FILE__)),
				))),
				array('title' => __('Fibre', __FILE__), 'items' => $list(array(
					$item('link_type', __('Type', __FILE__)),
					$item('sfp_present', __('Module présent', __FILE__), 'bool'),
					$item('sfp_has_signal', __('Signal', __FILE__), 'bool'),
					$item('sfp_alim_ok', __('Alimentation', __FILE__), 'bool'),
					$item('sfp_pwr_rx', __('Puissance reçue', __FILE__)),
					$item('sfp_pwr_tx', __('Puissance transmise', __FILE__)),
				))),
				array('title' => __('4G - xDSL', __FILE__), 'items' => $list(array(
					$item('tx_used_rate_xdsl', __('Descendant', __FILE__), 'text', 'fas fa-arrow-down icon_green'),
					$item('rx_used_rate_xdsl', __('Montant', __FILE__), 'text', 'fas fa-arrow-up icon_blue'),
					$item('tx_max_rate_xdsl', __('Descendant (max)', __FILE__)),
					$item('rx_max_rate_xdsl', __('Montant (max)', __FILE__)),
				))),
				array('title' => __('Options', __FILE__), 'items' => $list(array(
					$item('ping', __('Réponse au ping', __FILE__), 'bool'),
					$item('wol', __('Proxy Wake on LAN', __FILE__), 'bool'),
				))),
			);
			$data = array(
				'rates' => $rates,
				'sections' => array_values(array_filter($sections, function ($_section) {
					return !empty($_section['items']);
				})),
				'state' => $item('state', ''),
				'media' => $item('media', ''),
				'txt' => array(
					'rates' => __('Débits', __FILE__),
					'max' => __('max', __FILE__),
					'yes' => __('Oui', __FILE__),
					'no' => __('Non', __FILE__),
					'states' => array(
						'up' => __('Connectée', __FILE__),
						'down' => __('Déconnectée', __FILE__),
						'going_up' => __('Connexion en cours', __FILE__),
						'going_down' => __('Déconnexion en cours', __FILE__),
					),
				),
			);
			$replace['#txt_title#'] = $esc(__('Connexion Internet', __FILE__));
			$replace['#cnx_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'connexion', 'Freebox_OS')));
		}
		// Téléchargements : vitesses, tâches, flux RSS, mode de téléchargement et reprise / arrêt de tous les téléchargements
		if ($logicalId == 'downloads') {
			$info = function ($_logicalId, $_label, $_icon = '') use ($visibleCmd) {
				$cmd = $visibleCmd('info', $_logicalId);
				return is_object($cmd) ? array('id' => $cmd->getId(), 'label' => $_label, 'icon' => $_icon, 'value' => (string) $cmd->execCmd(), 'unit' => $cmd->getUnite()) : null;
			};
			$rates = array_values(array_filter(array(
				$info('rx_rate', __('Réception', __FILE__), 'fas fa-arrow-down icon_green'),
				$info('tx_rate', __('Émission', __FILE__), 'fas fa-arrow-up icon_blue'),
			)));
			// Tâches : le total toujours affiché, les autres lignes seulement si elles ne sont pas à 0
			$tasks = array_values(array_filter(array(
				$info('nb_tasks', __('Total', __FILE__)),
				$info('nb_tasks_active', __('Actives', __FILE__)),
				$info('nb_tasks_downloading', __('En cours', __FILE__)),
				$info('nb_tasks_queued', __('En attente', __FILE__)),
				$info('nb_tasks_checking', __('En vérification', __FILE__)),
				$info('nb_tasks_extracting', __('En extraction', __FILE__)),
				$info('nb_tasks_repairing', __('En réparation', __FILE__)),
				$info('nb_tasks_stopped', __('Stoppées', __FILE__)),
				$info('nb_tasks_error', __('En erreur', __FILE__)),
				$info('nb_tasks_done', __('Terminées', __FILE__)),
			)));
			$rss = array_values(array_filter(array(
				$info('nb_rss', __('Flux RSS', __FILE__)),
				$info('nb_rss_items_unread', __('Non lus', __FILE__)),
			)));
			// Mode : liste de la commande "Choix Mode Téléchargement" (code|libellé), valeur courante = info "mode"
			$mode = null;
			$modeInfo = $this->getCmd('info', 'mode');
			$modeSelect = $visibleCmd('action', 'mode_download');
			if (is_object($modeInfo) && is_object($modeSelect)) {
				$modeList = array();
				foreach (explode(';', (string) $modeSelect->getConfiguration('listValue', '')) as $entry) {
					if ($entry === '') continue;
					$part = explode('|', $entry, 2);
					$modeList[] = array('value' => $part[0], 'label' => $part[1] ?? $part[0]);
				}
				if (!empty($modeList)) {
					$mode = array('id' => $modeSelect->getId(), 'state' => $modeInfo->getId(), 'value' => trim((string) $modeInfo->execCmd()), 'list' => $modeList);
				}
			}
			$buttons = array();
			foreach (array('start_dl' => array('fas fa-play', __('Tout reprendre', __FILE__)), 'stop_dl' => array('fas fa-stop', __('Tout arrêter', __FILE__))) as $action => $button) {
				$cmd = $visibleCmd('action', $action);
				if (is_object($cmd)) {
					$buttons[] = array('id' => $cmd->getId(), 'icon' => $button[0], 'label' => $button[1], 'class' => ($action == 'start_dl') ? 'fbxD-start' : 'fbxD-stop');
				}
			}
			$downloading = $visibleCmd('info', 'nb_tasks_downloading');
			$ready = $visibleCmd('info', 'conn_ready');
			$planning = $visibleCmd('info', 'throttling_is_scheduled');
			$data = array(
				'rates' => $rates,
				'tasks' => $tasks,
				'rss' => $rss,
				'mode' => $mode,
				'buttons' => $buttons,
				'badge' => is_object($downloading) ? array('id' => $downloading->getId(), 'value' => (string) $downloading->execCmd()) : null,
				'ready' => is_object($ready) ? array('id' => $ready->getId(), 'value' => (string) $ready->execCmd()) : null,
				'planning' => is_object($planning) ? array('id' => $planning->getId(), 'value' => (string) $planning->execCmd()) : null,
				'admin' => isConnect('admin') ? 1 : 0,
				'txt' => array(
					'mode' => __('Mode', __FILE__),
					'badge' => __('Téléchargements en cours', __FILE__),
					'ready' => __('Connexion prête', __FILE__),
					'notReady' => __('Connexion indisponible', __FILE__),
					'planning' => __('Planning actif', __FILE__),
					'readOnly' => __('Réservé aux administrateurs', __FILE__),
				),
			);
			$replace['#txt_title#'] = $esc(__('Téléchargements', __FILE__));
			$replace['#txt_rates#'] = $esc(__('Vitesses', __FILE__));
			$replace['#txt_tasks#'] = $esc(__('Tâches', __FILE__));
			$replace['#txt_rss#'] = $esc(__('Flux RSS', __FILE__));
			$replace['#dl_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'downloads', 'Freebox_OS')));
		}
		// Téléphone : appels du jour (manqués, reçus, émis) et messagerie vocale, avec leurs actions
		if ($logicalId == 'phone') {
			$cmds = array();
			foreach (array('missed', 'listmissed', 'missed_new', 'listmissed_new', 'accepted', 'listaccepted', 'accepted_new', 'listaccepted_new', 'outgoing', 'listoutgoing', 'voicemail_nb', 'voicemail_list', 'voicemail_list_new') as $info) {
				$cmd = $visibleCmd('info', $info);
				if (is_object($cmd)) {
					$cmds[$info] = array('id' => $cmd->getId(), 'value' => (string) $cmd->execCmd());
				}
			}
			$actions = array();
			foreach (array('phone_read_call', 'phone_dell_call', 'voicemail_call', 'voicemail_dell') as $action) {
				$cmd = $visibleCmd('action', $action);
				if (is_object($cmd)) {
					$actions[$action] = $cmd->getId();
				}
			}
			$data = array(
				'cmds' => $cmds,
				'actions' => $actions,
				'admin' => isConnect('admin') ? 1 : 0,
				'txt' => array(
					'missed' => __('Manqués', __FILE__),
					'accepted' => __('Reçus', __FILE__),
					'outgoing' => __('Émis', __FILE__),
					'voicemail' => __('Messages vocaux', __FILE__),
					'read' => __('Tout marquer comme lu', __FILE__),
					'dellCall' => __('Vider le journal d\'appels', __FILE__),
					'dellCallConfirm' => __('Vider le journal d\'appels de la Freebox ?', __FILE__),
					'readVoicemail' => __('Marquer tous les messages vocaux comme lus', __FILE__),
					'dellVoicemail' => __('Effacer tous les messages vocaux', __FILE__),
					'dellVoicemailConfirm' => __('Effacer tous les messages vocaux de la Freebox ?', __FILE__),
					'readOnly' => __('Réservé aux administrateurs', __FILE__),
					'news' => __('Nouveaux appels et messages non lus', __FILE__),
				),
			);
			$replace['#txt_title#'] = $esc(__('Téléphone', __FILE__));
			$replace['#txt_sub#'] = $esc(__('Appels du jour et messagerie vocale', __FILE__));
			$replace['#txt_calls#'] = $esc(__('Appels du jour', __FILE__));
			$replace['#txt_voicemail#'] = $esc(__('Messagerie vocale', __FILE__));
			$replace['#phone_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'phone', 'Freebox_OS')));
		}
		if ($logicalId == 'system') {
			$infoValue = function ($_logicalId) use ($visibleCmd) {
				$cmd = $visibleCmd('info', $_logicalId);
				return is_object($cmd) ? trim((string) $cmd->execCmd()) : '';
			};
			$infos = array();
			foreach (array(
				'uptime' => __('Allumée depuis', __FILE__),
				'ip' => __('IP', __FILE__),
				'mode' => __('Mode', __FILE__),
				'disk_status' => __('Disque', __FILE__),
				'state' => __('Mise à jour', __FILE__),
			) as $info => $label) {
				$cmd = $visibleCmd('info', $info);
				if (is_object($cmd)) {
					$infos[] = array('id' => $cmd->getId(), 'label' => $label, 'value' => trim((string) $cmd->execCmd()));
				}
			}
			// Capteurs : commandes info en °C (températures) puis en tr/min (ventilateurs)
			$sensors = array();
			foreach (array('°C' => 'fas fa-thermometer-half', 'tr/min' => 'fas fa-fan') as $unit => $icon) {
				foreach ($this->getCmd('info') as $cmd) {
					if ($cmd->getUnite() == $unit && $cmd->getIsVisible() == 1) {
						$sensors[] = array('id' => $cmd->getId(), 'label' => $cmd->getName(), 'value' => $cmd->execCmd(), 'unit' => $unit, 'icon' => $icon);
					}
				}
			}
			$toggles = array();
			$state4G = $this->getCmd('info', '4GStatut');
			$on4G = $visibleCmd('action', '4GOn');
			$off4G = $visibleCmd('action', '4GOff');
			if (is_object($state4G) && is_object($on4G) && is_object($off4G)) {
				$toggles[] = array('label' => __('4G', __FILE__), 'icon' => 'fas fa-broadcast-tower', 'state' => $state4G->getId(), 'on' => $on4G->getId(), 'off' => $off4G->getId(), 'value' => ($state4G->execCmd() == 1) ? 1 : 0);
			}
			// Langue de la Freebox : liste de la commande "Choix Langue" (code|libellé), valeur courante = libellé de l'info "lang"
			$lang = null;
			$langInfo = $this->getCmd('info', 'lang');
			$langSelect = $visibleCmd('action', 'avalaible');
			if (is_object($langInfo) && is_object($langSelect)) {
				$langList = array();
				foreach (explode(';', (string) $langSelect->getConfiguration('listValue', '')) as $entry) {
					if ($entry === '') continue;
					$part = explode('|', $entry, 2);
					$langList[] = array('value' => $part[0], 'label' => $part[1] ?? $part[0]);
				}
				if (!empty($langList)) {
					$lang = array('id' => $langSelect->getId(), 'state' => $langInfo->getId(), 'value' => trim((string) $langInfo->execCmd()), 'list' => $langList);
				}
			}
			$reboot = $visibleCmd('action', 'reboot');
			$data = array(
				'infos' => $infos,
				'lang' => $lang,
				'sensors' => $sensors,
				'toggles' => $toggles,
				'reboot' => is_object($reboot) ? $reboot->getId() : '',
				'admin' => isConnect('admin') ? 1 : 0,
				'txt' => array(
					'lang' => __('Langue', __FILE__),
					'reboot' => __('Redémarrer', __FILE__),
					'rebootConfirm' => __('Redémarrer la Freebox ? La connexion Internet et le réseau seront coupés pendant le redémarrage.', __FILE__),
					'readOnly' => __('Réservé aux administrateurs', __FILE__),
				),
			);
			// En-tête : nom de la Freebox, modèle, version du firmware
			$name = $infoValue('name');
			$model = ($infoValue('pretty_name') !== '') ? $infoValue('pretty_name') : $infoValue('model_name');
			$replace['#sys_title#'] = $esc(($name !== '') ? $name : __('Système', __FILE__));
			$replace['#sys_sub#'] = ($model !== '') ? '<span class="fbxY-muted">' . $esc($model) . '</span>' : '';
			$firmware = $infoValue('firmware_version');
			$replace['#sys_badge#'] = ($firmware !== '') ? '<span class="label label-info" title="' . $esc(__('Version du firmware', __FILE__)) . '">' . $esc($firmware) . '</span>' : '';
			$replace['#txt_sensors#'] = $esc(__('Capteurs', __FILE__));
			$replace['#sys_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'system', 'Freebox_OS')));
		}

		// Partages réseau, regroupés comme dans Freebox OS (Partages Windows, Partages Mac, FTP) : un interrupteur par réglage (commande info + commandes Activer / Désactiver)
		if ($logicalId == 'netshare') {
			$switches = array();
			$active = 0;
			$shares = 0;
			foreach (array(
				'file_share_enabled' => array('windows', true, 'fas fa-folder-open', __('Partage de fichiers', __FILE__)),
				'print_share_enabled' => array('windows', true, 'fas fa-print', __('Partage d\'imprimante', __FILE__)),
				'smbv2_enabled' => array('windows', false, 'fab fa-creative-commons-share', __('SMB2 - SMB3', __FILE__)),
				'logon_enabled' => array('windows', false, 'fas fa-key', __('Authentification', __FILE__)),
				'mac_share_enabled' => array('mac', true, 'fas fa-folder-open', __('Partage de fichiers', __FILE__)),
				'guest_allow' => array('mac', false, 'fab fa-slideshare', __('Accès invité', __FILE__)),
				'FTP_enabled' => array('ftp', true, 'fas fa-handshake', __('Serveur FTP', __FILE__)),
				'tftp_enabled' => array('tftp', true, 'fas fa-server', __('Serveur TFTP', __FILE__)),
			) as $option => $item) {
				$state = $this->getCmd('info', $option);
				$on = $visibleCmd('action', $option . 'On');
				$off = $visibleCmd('action', $option . 'Off');
				// Une seule commande "Basculer" (Serveur TFTP) : utilisée pour activer et désactiver
				$toggle = $visibleCmd('action', $option . 'Toggle');
				if (is_object($toggle)) {
					$on = $toggle;
					$off = $toggle;
				}
				if (!is_object($state) || !is_object($on) || !is_object($off)) {
					continue;
				}
				$value = ($state->execCmd() == 1) ? 1 : 0;
				if ($item[1]) {
					$shares++;
					$active += $value;
				}
				$switches[] = array('key' => $option, 'group' => $item[0], 'share' => $item[1], 'icon' => $item[2], 'label' => $item[3], 'state' => $state->getId(), 'on' => $on->getId(), 'off' => $off->getId(), 'value' => $value);
			}
			// Icône finder (Partages Mac) : liste de la commande "Choix Icône finder", valeur actuelle de la commande info
			$finder = array('id' => '', 'value' => '', 'list' => array());
			$finderSelect = $visibleCmd('action', 'server_type_select');
			$finderInfo = $this->getCmd('info', 'server_type');
			if (is_object($finderSelect)) {
				$finder['id'] = $finderSelect->getId();
				$finder['state'] = is_object($finderInfo) ? $finderInfo->getId() : '';
				$finder['value'] = is_object($finderInfo) ? strtolower(trim((string) $finderInfo->execCmd())) : '';
				foreach (explode(';', (string) $finderSelect->getConfiguration('listValue', '')) as $item) {
					$parts = explode('|', $item, 2);
					if (trim($parts[0]) !== '') {
						$finder['list'][] = array('v' => $parts[0], 'l' => $parts[1] ?? $parts[0]);
					}
				}
			}
			// Infos sous le titre : Partages Windows (groupe de travail, utilisateur), Partages Mac (utilisateur)
			foreach (array(
				'windows' => array('workgroup' => __('Groupe de travail', __FILE__), 'logon_user' => __('Utilisateur', __FILE__)),
				'mac' => array('login_name' => __('Utilisateur', __FILE__)),
			) as $group => $infos) {
				// Toutes les infos du groupe sur une seule ligne
				$parts = array();
				foreach ($infos as $info => $label) {
					$cmd = $visibleCmd('info', $info);
					$value = is_object($cmd) ? trim((string) $cmd->execCmd()) : '';
					if ($value !== '') {
						$parts[] = $esc($label) . ' : ' . $esc($value);
					}
				}
				$replace['#share_' . $group . '#'] = empty($parts) ? '' : '<span class="fbxS-muted">' . implode(' · ', $parts) . '</span>';
			}
			// Partages actifs / partages (en-tête)
			$replace['#share_badge#'] = $esc($active . ' / ' . $shares);
			foreach (array(
				'title' => __('Partages réseau', __FILE__),
				'badge' => __('Partages actifs', __FILE__),
				'windows' => __('Partages Windows', __FILE__),
				'mac' => __('Partages Mac', __FILE__),
				'finder' => __('Icône finder', __FILE__),
				'ftp' => __('FTP', __FILE__),
				'tftp' => __('TFTP', __FILE__),
			) as $key => $text) {
				$replace['#txt_' . $key . '#'] = $esc($text);
			}
			$text = array(
				'noPrint' => __('Indisponible avec SMB2 - SMB3', __FILE__),
				'smbConfirm' => __('Le partage d\'imprimante n\'est pas possible avec SMB2 - SMB3 : il sera désactivé. Voulez-vous continuer ?', __FILE__),
				'readOnly' => __('Réservé aux administrateurs', __FILE__),
				'logonWindows' => __('Accès authentifié : Partages Windows', __FILE__),
				'logonMac' => __('Accès authentifié : Partages Mac', __FILE__),
				'logon' => __('Authentification', __FILE__),
				'user' => __('Nom d\'utilisateur', __FILE__),
				'password' => __('Mot de passe', __FILE__),
				'keepPassword' => __('Vide : mot de passe inchangé', __FILE__),
				'noUser' => __('Indiquez le nom d\'utilisateur', __FILE__),
				'cancel' => __('Annuler', __FILE__),
				'apply' => __('Appliquer', __FILE__),
			);
			// Accès authentifié (nom d'utilisateur et mot de passe) : administrateurs seulement, les autres utilisateurs ont le widget en lecture seule
			$users = array();
			foreach (array('windows' => 'logon_user', 'mac' => 'login_name') as $group => $info) {
				$cmd = $this->getCmd('info', $info);
				$users[$group] = is_object($cmd) ? trim((string) $cmd->execCmd()) : '';
			}
			$replace['#share_data#'] = $esc(str_replace('#', '\\u0023', json_encode(array('switches' => $switches, 'finder' => $finder, 'users' => $users, 'admin' => isConnect('admin') ? 1 : 0, 'txt' => $text), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'netshare', 'Freebox_OS')));
		}
		// Largeur automatique de Jeedom trop étroite pour le widget
		if ($replace['#width#'] == '230px') {
			$replace['#width#'] = '360px';
		}
		$cmdId = function ($_type, $_logicalId) {
			$cmd = $this->getCmd($_type, $_logicalId);
			return is_object($cmd) ? $cmd->getId() : '';
		};
		$cmdValue = function ($_logicalId) {
			$cmd = $this->getCmd('info', $_logicalId);
			return is_object($cmd) ? $cmd->execCmd() : '';
		};
		// Liste « valeur|libellé;valeur|libellé » d'une commande select, sans l'option vide « -- Choisir -- »
		$selectList = function ($_logicalId) {
			$list = array();
			$cmd = $this->getCmd('action', $_logicalId);
			if (!is_object($cmd)) {
				return $list;
			}
			foreach (explode(';', (string) $cmd->getConfiguration('listValue', '')) as $item) {
				$parts = explode('|', $item, 2);
				if (trim($parts[0]) !== '') {
					$list[] = array('v' => $parts[0], 'l' => $parts[1] ?? $parts[0]);
				}
			}
			return $list;
		};

		// Appareils : liste de la commande « Sélection appareil connecté », complétée par les commandes des équipements réseau
		$known = array();
		$logicalinfo = self::getlogicalinfo();
		foreach (array($logicalinfo['networkID'], $logicalinfo['networkwifiguestID']) as $networkLogicalId) {
			$networkEq = eqLogic::byLogicalId($networkLogicalId, 'Freebox_OS');
			if (!is_object($networkEq)) {
				continue;
			}
			foreach ($networkEq->getCmd('info') as $networkCmd) {
				$known[$networkCmd->getLogicalId()] = $networkCmd;
				// Aussi par adresse MAC (sans séparateur ni casse) si l'identifiant ne correspond pas
				$mac = strtolower(preg_replace('/[^0-9a-f]/i', '', (string) $networkCmd->getConfiguration('mac_address', '')));
				if (strlen($mac) == 12 && !isset($known['mac:' . $mac])) {
					$known['mac:' . $mac] = $networkCmd;
				}
			}
		}
		$hosts = array();
		foreach ($selectList('host') as $host) {
			// Libellé de la liste : nom seul (adresse MAC affichée sous la liste)
			$name = trim(preg_replace('/\s*\(\s*[0-9A-Fa-f:]{17}\)\s*$/', '', $host['l']));
			$item = array('v' => $host['v'], 'l' => ($name !== '') ? $name : $host['l'], 'name' => $name, 'mac' => strtoupper(substr($host['v'], -17)));
			$mac = strtolower(preg_replace('/[^0-9a-f]/i', '', substr($host['v'], -17)));
			$networkCmd = $known[$host['v']] ?? ($known['mac:' . $mac] ?? null);
			if (is_object($networkCmd)) {
				$item['cmd'] = $networkCmd->getId(); // commande de l'appareil : lecture en direct par le widget (HostInfo)
				$item['on'] = ($networkCmd->execCmd() == 1) ? 1 : 0;
				$item['type'] = (string) $networkCmd->getConfiguration('host_type', '');
				$item['ip'] = (string) $networkCmd->getConfiguration('IPV4', '');
				$item['lease'] = ($networkCmd->getConfiguration('Baux_statique', false) === true) ? (string) $networkCmd->getConfiguration('Baux_statique_ip', '') : '';
				$item['comment'] = (string) $networkCmd->getConfiguration('Baux_statique_comment', '');
				// Filtrage MAC de l'appareil (configuration mise à jour par le rafraîchissement Wifi, voir Free_Refresh::refresh_wifi)
				$item['macFilter'] = ($networkCmd->getConfiguration('Liste_blanche', false) === true) ? 'whitelist' : (($networkCmd->getConfiguration('Liste_noire', false) === true) ? 'blacklist' : '');
				$item['macFilterComment'] = (string) $networkCmd->getConfiguration(($item['macFilter'] === 'blacklist') ? 'Liste_noire_comment' : 'Liste_blanche_comment', '');
				// Profils parentaux de l'appareil (id => nom), mis à jour par le rafraîchissement de chaque profil (Free_Refresh::refresh_parental)
				$profiles = $networkCmd->getConfiguration('control_parental_list', array());
				$item['profiles'] = is_array($profiles) ? array_map('strval', array_keys($profiles)) : array();
				// Pas encore de liste (ancien format) : profils retrouvés par leur nom (« control_parental », noms séparés par des virgules)
				if (empty($item['profiles']) && (string) $networkCmd->getConfiguration('control_parental', '') !== '') {
					$item['profileNames'] = array_map('trim', explode(',', (string) $networkCmd->getConfiguration('control_parental', '')));
				}
			}
			$hosts[] = $item;
		}

		// Noms en double : adresse MAC ajoutée au libellé pour les distinguer
		$count = array_count_values(array_map(function ($_host) {
			return mb_strtolower($_host['l']);
		}, $hosts));
		foreach ($hosts as &$item) {
			if ($count[mb_strtolower($item['l'])] > 1) {
				$item['l'] .= ' (' . $item['mac'] . ')';
			}
		}
		unset($item);

		// Options DHCP : état (info binaire) et commande « Basculer »
		$dhcp = array();
		foreach (array(
			'sticky_assign' => __('Assignation IP fixe par machine', __FILE__),
			'always_broadcast' => __('Forcer la réponse en broadcast', __FILE__),
			'ignore_out_of_range_hint' => __('Ignorer les requêtes hors de la plage', __FILE__),
		) as $option => $label) {
			$state = $cmdId('info', $option);
			$toggle = is_object($visibleCmd('action', $option . 'Toggle')) ? $cmdId('action', $option . 'Toggle') : '';
			if ($state !== '' && $toggle !== '') {
				$dhcp[] = array('state' => $state, 'toggle' => $toggle, 'value' => ($cmdValue($option) == 1) ? 1 : 0, 'label' => $label);
			}
		}
		$leasesCmd = $visibleCmd('info', 'list_DHCP');
		$leases = is_object($leasesCmd) ? trim((string) $leasesCmd->execCmd()) : '';

		$data = array(
			'hosts' => $hosts,
			// Ancienne action "Modifier le type de Périphérique / IP" jamais proposée (liste pas encore mise à jour par une recherche)
			'methods' => array_values(array_filter($selectList('method'), function ($_method) {
				return $_method['v'] !== 'IP_DEVICE';
			})),
			'types' => $selectList('host_type'),
			'profiles' => $selectList('profile_id'),
			'macFilters' => $selectList('mac_filter'),
			'dhcp' => $dhcp,
			'txt' => array(
				'choose' => __('-- Choisir --', __FILE__),
				'apply' => __('Appliquer', __FILE__),
				'connected' => __('Connecté', __FILE__),
				'disconnected' => __('Déconnecté', __FILE__),
				'lease' => __('IP fixe', __FILE__),
				'noLease' => __('Pas d\'IP fixe', __FILE__),
				'keep' => __('Vide : valeur actuelle', __FILE__),
				'name' => __('Nom', __FILE__),
				'type' => __('Type', __FILE__),
				'ip' => __('Adresse IP', __FILE__),
				'comment' => __('Commentaire', __FILE__),
				'password' => __('Mot de passe (facultatif)', __FILE__),
				'profile' => __('Profil du contrôle parental', __FILE__),
				'noField' => __('Aucune donnée à saisir pour cette action', __FILE__),
				'noHost' => __('Choisissez d\'abord un appareil', __FILE__),
				'noMethod' => __('Choisissez une action', __FILE__),
				'badIp' => __('Adresse IPv4 invalide', __FILE__),
				'noProfile' => __('Choisissez un profil', __FILE__),
				'inProfile' => __('Profils', __FILE__),
				'noProfileLeft' => __('Aucun profil disponible pour cette action', __FILE__),
				'removeProfile' => __('Aucun profil (supprimer du profil actuel)', __FILE__),
				'leaseAction' => __('IP fixe', __FILE__),
				'leaseAdd' => __('Ajouter une IP fixe', __FILE__),
				'leaseChange' => __('Modifier l\'IP fixe', __FILE__),
				'leaseRemove' => __('Aucune IP fixe (supprimer l\'IP fixe)', __FILE__),
				'moveLeaseConfirm' => __('Attention, cet appareil a déjà l\'IP fixe "%s". Elle sera remplacée par la nouvelle adresse. Voulez-vous continuer ?', __FILE__),
				'macFilter' => __('Liste du filtrage MAC', __FILE__),
				'noMacFilter' => __('Pas de filtrage MAC', __FILE__),
				'noMacFilterChoice' => __('Choisissez une liste', __FILE__),
				'moveMacConfirm' => __('Attention, cet appareil est déjà dans la "%s". En l\'ajoutant il sera automatiquement retiré de cette liste. Voulez-vous continuer ?', __FILE__),
				'moveConfirm' => __('Attention, cet appareil appartient déjà au profil "%s". En l\'ajoutant il sera automatiquement retiré du profil auquel il appartient déjà. Voulez-vous ajouter cet appareil au profil ?', __FILE__),
				'noParental' => __('Aucun profil parental', __FILE__),
				'sent' => __('Envoyé à la Freebox', __FILE__),
			),
		);
		$range = is_object($visibleCmd('info', 'ip_range_start')) ? $cmdValue('ip_range_start') : '';
		// Infos de l'en-tête : une ligne chacune (plage DHCP, passerelle) ; la valeur ne se coupe jamais (passe sous le libellé si besoin)
		$lines = array();
		if ($range != '') {
			$lines[__('Plage DHCP', __FILE__)] = $range . ' – ' . $cmdValue('ip_range_end');
		}
		if (is_object($visibleCmd('info', 'gateway')) && $cmdValue('gateway') != '') {
			$lines[__('Passerelle', __FILE__)] = $cmdValue('gateway');
		}
		$replace['#mgt_sub#'] = '';
		foreach ($lines as $label => $value) {
			$replace['#mgt_sub#'] .= '<span class="fbxM-muted">' . $esc($label) . ' : <span class="fbxM-value">' . $esc($value) . '</span></span>';
		}
		$replace['#mgt_badge#'] = is_object($leasesCmd) ? '<span class="label label-info">' . $esc(sprintf(__('%d IP fixes', __FILE__), ($leases === '') ? 0 : count(explode('|', $leases)))) . '</span>' : '';
		foreach (array(
			'title' => __('Gestion réseau', __FILE__),
			'device' => __('Appareil', __FILE__),
			'search' => __('Rechercher : nom, adresse MAC ou IP', __FILE__),
			'action' => __('Action', __FILE__),
			'apply' => __('Appliquer', __FILE__),
			'dhcp' => __('Options DHCP', __FILE__),
		) as $key => $text) {
			$replace['#txt_' . $key . '#'] = $esc($text);
		}
		// Pas de # dans les valeurs : template_replace remplacerait ce qui ressemble à une clé
		$replace['#mgt_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
		return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'management', 'Freebox_OS')));
	}

	public function preSave()
	{
		switch ($this->getLogicalId()) {
			case 'AirPlay':
				$Free_API = new Free_API();
				$parametre["enabled"] = $this->getIsEnable();
				$parametre["password"] = $this->getConfiguration('password');
				$Free_API->airmedia('config', $parametre, null);
				break;
		}
	}

	public function postSave()
	{
		if ($this->getConfiguration('eq_group') === 'tiles') {
			if ($this->getConfiguration('type') === 'alarm_control') {
				log::add('Freebox_OS', 'debug', '──────────▶︎ :fg-warning: ' . (__('SAUVEGARDE : Mise à jour des paramètrages spécifiques pour Homebridge', __FILE__))  . ' ::/fg: ' . $this->getName() . '/' . $this->getConfiguration('type'));
				foreach ($this->getCmd('action') as $Cmd) {
					if (is_object($Cmd)) {
						switch ($Cmd->getLogicalId()) {
							case "1":
								$_home_config_eq = 'SetModeAbsent';
								$_home_mode = 'ModeAbsent';
								break;
							case "2":
								$_home_config_eq = 'SetModeNuit';
								$_home_mode = 'ModeNuit';
								break;
						}
						if (isset($_home_config_eq)) {
							if ($_home_config_eq != null) {
								log::add('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Mode', __FILE__)) . ' : ' . $_home_config_eq . '(' . (__('Commandee', __FILE__))  . ' : ' . $Cmd->getName() . ')');
								$this->setConfiguration($_home_mode, $Cmd->getName());
								$this->save(true);
								$this->setConfiguration($_home_config_eq, $Cmd->getId() . "|" . $Cmd->getName());
								$this->save(true);
								if ($_home_config_eq == 'SetModeAbsent') {
									$this->setConfiguration('SetModePresent', "NOT");
								} else {
									$this->setConfiguration($_home_config_eq, $Cmd->getId() . "|" . $Cmd->getName());
								}

								$_home_config_eq = null;
							}
						}
					}
				}
			}
		}

		// Depuis la page de l'équipement, le core peut enregistrer plusieurs fois : rafraîchissement unique dans postAjax
		if (!$this->_ajaxSave) {
			$this->refreshAfterSave();
		}

		$createRefreshCmd = true;
		$refresh = $this->getCmd(null, 'refresh');
		if (!is_object($refresh)) {
			$refresh = cmd::byEqLogicIdCmdName($this->getId(), __('Rafraichir', __FILE__));
			if (is_object($refresh)) {
				$createRefreshCmd = false;
			}
		}
		if ($createRefreshCmd) {
			if (!is_object($refresh)) {
				$refresh = new Freebox_OSCmd();
				$refresh->setLogicalId('refresh');
				$refresh->setIsVisible(1);
				$refresh->setName(__('Rafraichir', __FILE__));
			}
			$refresh->setType('action');
			$refresh->setSubType('other');
			$refresh->setEqLogic_id($this->getId());
			$refresh->save();
		}
	}

	public function preUpdate()
	{
		if (!$this->getIsEnable()) return;
		if (config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == 1 && $this->getConfiguration('eq_group') == 'tiles') {
			log::add('Freebox_OS', 'debug', '| ───▶︎ CRON : ' . (__('Pas de vérification car Cron global titles actif', __FILE__)));
		} else {
			if ($this->getConfiguration('autorefresh') == '') {
				log::add('Freebox_OS', 'error', '[CRITICAL] CRON : ' . (__('Temps de rafraichissement est vide pour l\'équipement', __FILE__)) . ' : ' . $this->getName() . ' ' . $this->getConfiguration('autorefresh'));
				throw new Exception(__('Le champ "Temps de rafraichissement (cron)" ne peut être vide', __FILE__) . ' : ' . $this->getName());
			}
		}
	}

	public function postUpdate() {}

	// Appelé par le core avant l'application des valeurs de la page : mémorise l'ancienne valeur de l'option
	public function preAjax()
	{
		$this->_oldUpdateVisible = (bool) $this->getConfiguration('UpdateVisible');
		$this->_ajaxSave = true;
	}

	// Rafraîchissement après enregistrement (sauf tiles gérés par le cron global)
	private function refreshAfterSave()
	{
		if (!$this->getIsEnable()) {
			return;
		}
		if (($this->getConfiguration('eq_group') == 'nodes' || $this->getConfiguration('eq_group') == 'tiles') && (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') == 'OK' && config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == 1)) {
			return;
		}
		Free_Refresh::RefreshInformation($this->getId());
		log::add('Freebox_OS', 'debug', '───────────────────────────────────────────');
	}

	// Appelé par le core après l'enregistrement de l'équipement et de ses commandes
	public function postAjax()
	{
		// Un seul rafraîchissement pour l'enregistrement depuis la page (postSave l'a laissé passer)
		$this->_ajaxSave = false;
		$this->refreshAfterSave();
		if ($this->getLogicalId() != 'network' && $this->getLogicalId() != 'networkwifiguest') {
			return;
		}
		$updateVisible = (bool) $this->getConfiguration('UpdateVisible');
		if ($this->_oldUpdateVisible === null || $this->_oldUpdateVisible === $updateVisible) {
			return;
		}
		// Option cochée : seuls les appareils connectés restent visibles ; décochée : tous les appareils redeviennent visibles
		$changed = 0;
		foreach ($this->getCmd('info') as $cmd) {
			if ((string) $cmd->getConfiguration('host_type', '') === '' && (string) $cmd->getConfiguration('mac_address', '') === '') {
				continue; // pas une commande d'appareil
			}
			$visible = $updateVisible ? (((int) $cmd->execCmd() === 1) ? 1 : 0) : 1;
			if ((int) $cmd->getIsVisible() !== $visible) {
				$cmd->setIsVisible($visible);
				$cmd->save(true);
				$changed++;
			}
		}
		log::add('Freebox_OS', 'debug', '───▶︎ ' . __('Afficher uniquement les connectés', __FILE__) . ' : ' . ($updateVisible ? __('actif', __FILE__) : __('non actif', __FILE__)) . ' - ' . __('commandes modifiées', __FILE__) . ' : ' . $changed);
		$this->refreshWidget();
	}

	public function preRemove() {}

	public function postRemove() {}
	public static function getConfigForCommunity()
	{
		$box = "Box [" . config::byKey('TYPE_FREEBOX', 'Freebox_OS') . '] ; Box_name [' . config::byKey('TYPE_FREEBOX_NAME', 'Freebox_OS') . ']';
		$box_Firmware = "Firmware [" . config::byKey('TYPE_FIRMWARE', 'Freebox_OS') . ']';
		$box_mode = (__('Mode Réseau', __FILE__)) . ' [' . config::byKey('TYPE_FREEBOX_MODE', 'Freebox_OS') . ']';
		$IP = "IP Box [" . config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS') . ']';
		$ligne1 = $box . ' ; ' . $box_Firmware . ' ; ' . $box_mode . ' ; ' . $IP;

		$Name = (__('Nom', __FILE__)) . ' [' . config::byKey('FREEBOX_SERVER_DEVICE_NAME', 'Freebox_OS') . ']';
		$API = "API [" . config::byKey('FREEBOX_API', 'Freebox_OS') . ']';
		$tiles = (__('Box compatible avec la domotique', __FILE__)) . ' [' . config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') . ']';
		$tiles_cron = (__('Cron pour la domotique', __FILE__)) . ' [' .  config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') . ']';
		$VM = (__('Box compatible avec les VM', __FILE__)) . ' [' . config::byKey('FREEBOX_VM', 'Freebox_OS') . ']';
		$ligne2 = $Name . ' ; ' . $API . ' ; ' . $tiles . ' ; ' . $tiles_cron . ' ; ' . $VM;

		$SEARCH_EQ = "EQ [" . config::byKey('SEARCH_EQ', 'Freebox_OS') . ']';
		$SEARCH_TILES = "Tiles [" . config::byKey('SEARCH_TILES', 'Freebox_OS') . ']';
		$SEARCH_PARENTAL = (__('Parental', __FILE__)) . ' [' . config::byKey('SEARCH_PARENTAL', 'Freebox_OS') . ']';
		$ligne3 = 'Scans : ' . $SEARCH_EQ . ' ; ' . $SEARCH_TILES . ' ; ' . $SEARCH_PARENTAL;

		$WFI_ECO =  __('Box compatible avec le mode Eco Wifi', __FILE__) .  ' [' . config::byKey('FREEBOX_HAS_ECO_WFI', 'Freebox_OS') . ']';
		$LCD_LED_RD =  __('Box compatible avec les LED rouges', __FILE__) .  ' [' . config::byKey('FREEBOX_LED_RD', 'Freebox_OS') . ']';
		$LCD_TEXTE =  __('Box compatible avec l\'orientation du texte sur l\'afficheur', __FILE__) .  ' [' . config::byKey('FREEBOX_LCD_TEXTE', 'Freebox_OS') . ']';
		$WEBSOCKET = __('Box compatible avec le WebSocket', __FILE__) . ' [' . config::byKey('WEBSOCKET', 'Freebox_OS') . '] ; Type [' . config::byKey('WEBSOCKET_TYPE', 'Freebox_OS') . ']';
		$ligne4 = $WFI_ECO . ' ; ' . $LCD_LED_RD . ' ; ' . $LCD_TEXTE . ' ; ' . $WEBSOCKET;

		$FreeboxInfo = '<br>```<br>' . $ligne1 . '<br>' . $ligne2 . '<br>' . $ligne3 . '<br>' . $ligne4 . '<br>```	';
		return $FreeboxInfo;
	}

	/*     * **********************Getteur Setteur*************************** */

	public static function getlogicalinfo()
	{
		return array(
			'4GID' => '4G',
			'4GName' => '4G',
			'airmediaID' => 'airmedia',
			'airmediaName' => 'Air Média',
			'connexionID' => 'connexion',
			'connexionName' => (__('Freebox débits', __FILE__)),
			'diskID' => 'disk',
			'diskName' => (__('Disque Dur', __FILE__)),
			'downloadsID' => 'downloads',
			'downloadsName' => (__('Téléchargements', __FILE__)),
			'freeplugID' => 'freeplug',
			'freeplugName' => 'Freeplug',
			'homeadaptersID' => 'homeadapters',
			'homeadaptersName' => 'Home Adapters',
			'LCDID' => 'LCD',
			'LCDName' => (__('Afficheur LCD', __FILE__)),
			'managementID' => 'management',
			'managementName' => (__('Gestion réseau', __FILE__)),
			'networkID' => 'network',
			'networkName' => (__('Appareils connectés', __FILE__)),
			'netshareID' => 'netshare',
			'netshareName' => (__('Partage Windows - Mac', __FILE__)),
			'networkwifiguestID' => 'networkwifiguest',
			'networkwifiguestName' => (__('Appareils connectés Wifi Invité', __FILE__)),
			'notificationID' => 'notification',
			'notificationName' => (__('Notification', __FILE__)),
			'parentalID' => 'parental',
			'parentalName' => 'Parental',
			'phoneID' => 'phone',
			'phoneName' => (__('Téléphone', __FILE__)),
			'playerID' => 'player',
			'playerName' => 'Player',
			'systemID' => 'system',
			'systemName' => (__('Système', __FILE__)),
			'VMID' => 'VM',
			'VMName' => 'VM',
			'wifiID' => 'wifi',
			'wifiName' => (__('Wifi', __FILE__)),
			'wifiguestID' => 'wifiguest',
			'wifiguestName' => (__('Wifi Invité', __FILE__)),
			'wifimmac_filter' => 'Wifi Filtrage Adresse Mac',
			'wifiWPSID' => 'wifiWPS',
			'wifiWPSName' => 'Wifi WPS',
			'wifiAPID' => 'wifiAP',
			'wifiAPName' => 'Wifi Access Points',
			'wifistandbyName' => (__('Planification Wifi', __FILE__)),
			'wifi_steering' => (__('Steering Wifi', __FILE__)),
			'wifiECOName' => (__('Mode Eco Wifi', __FILE__))
		);
	}
	// Mémorise les infos d'accès à distance renvoyées par api_version (domaine + port https)
	public static function saveRemoteAccess($result)
	{
		if (!is_array($result)) {
			return;
		}
		config::save('FREEBOX_API_DOMAIN', (string) ($result['api_domain'] ?? ''), 'Freebox_OS');
		config::save('FREEBOX_HTTPS_PORT', (string) ($result['https_port'] ?? ''), 'Freebox_OS');
		config::save('FREEBOX_HTTPS_AVAILABLE', !empty($result['https_available']) ? 1 : 0, 'Freebox_OS');
	}
	// URL de l'interface Freebox OS à distance (vide si l'accès https à distance n'est pas disponible)
	public static function getRemoteAccessUrl()
	{
		if (trim(config::byKey('FREEBOX_API_DOMAIN', 'Freebox_OS')) == '') {
			self::saveRemoteAccess((new Free_API())->universal_get('universalAPI', null, null, 'api_version', true, true, true));
		}
		$domain = trim(config::byKey('FREEBOX_API_DOMAIN', 'Freebox_OS'));
		$port = trim(config::byKey('FREEBOX_HTTPS_PORT', 'Freebox_OS'));
		if ($domain == '' || $port == '' || config::byKey('FREEBOX_HTTPS_AVAILABLE', 'Freebox_OS') != 1) {
			return '';
		}
		return 'https://' . $domain . ':' . $port;
	}
	public static function FreeboxAPI($type_Log = 'info', $checkBox = true)
	{
		log::add('Freebox_OS', $type_Log, '┌── :fg-success: ' . (__('Check Version API de la Freebox', __FILE__)) . ' :/fg:──');
		log::add('Freebox_OS', $type_Log, '|:fg-warning: ' . (__('Il est possible d\'avoir le message suivant dans les messages : API NON COMPATIBLE : Version d\'API inconnue', __FILE__)) . ' :/fg:');
		$Free_API = new Free_API();
		$result = $Free_API->universal_get('universalAPI', null, null, 'api_version', true, true, true);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Nom du type de Box', __FILE__)) . ' ::/fg: ' . $result['box_model_name']);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ API URL ::/fg: ' . $result['api_base_url']);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ Port https ::/fg: ' . $result['https_port']);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Nom de la Box', __FILE__)) . ' ::/fg: ' . $result['device_name']);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Https disponible', __FILE__)) . ' ::/fg: ' . $result['https_available']);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Modele de la Box', __FILE__)) . ' ::/fg: ' . $result['box_model']);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Type de box', __FILE__)) . ' ::/fg: ' . $result['device_type']);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ API domaine ::/fg: ' . $result['api_domain']);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ API version ::/fg: ' . $result['api_version']);
		self::saveRemoteAccess($result);
		$API_version = 'v'  . $result['api_version'];
		$API_version = strstr($API_version, '.', true);
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Version actuelle dans la base', __FILE__)) . ' ::/fg: ' . config::byKey('FREEBOX_API', 'Freebox_OS'));
		config::save('FREEBOX_API', $API_version, 'Freebox_OS');
		log::add('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Mise à jour de Version dans la base', __FILE__)) . ' ::/fg: ' . config::byKey('FREEBOX_API', 'Freebox_OS'));
		log::add('Freebox_OS', $type_Log, '└────────────────────');
		// $checkBox = false : l'appelant (scan complet) vérifie lui-même la compatibilité de la box
		if ($checkBox) {
			Free_CreateEq::createEq('box', true, 'Debug');
		}
		return $API_version;
	}
	public static function updateLogicalID($eq_version, $_update = false)
	{
		$eqLogics = eqLogic::byType('Freebox_OS');
		$logicalinfo = Freebox_OS::getlogicalinfo();
		$parentalMessage = false; // message "relancer la recherche du contrôle parental" ajouté une seule fois
		$standardMessage = false; // message "relancer le scan des équipements standards" ajouté une seule fois
		if ($eq_version == 2) {
			if (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') == 'OK') {
				if (!is_object(config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS'))) {
					config::save('FREEBOX_TILES_CRON', init(1), 'Freebox_OS');
					Free_CreateTil::createTil('SetSettingTiles');
				}
			}
		}
		foreach ($eqLogics as $eqLogic) {
			if ($eqLogic->getConfiguration('type') === 'alarm_control') {
				$type_eq = 'alarm_control';
			} else if ($eqLogic->getConfiguration('type') === 'camera') {
				$type_eq = 'camera';
			} else if ($eqLogic->getConfiguration('type') === 'freeplug') {
				$type_eq = 'freeplug';
			} else if ($eqLogic->getConfiguration('type') === 'parental') {
				$type_eq = 'parental_controls';
			} else if ($eqLogic->getConfiguration('type') === 'player') {
				$type_eq = 'player';
			} else if ($eqLogic->getConfiguration('type') === 'VM') {
				$type_eq = 'VM';
			} else {
				$type_eq = $eqLogic->getLogicalId();
			}
			if ($eqLogic->getConfiguration('VersionLogicalID', 0) == $eq_version) continue;

			log::add('Freebox_OS', 'debug', '│ Fonction updateLogicalID : Update eqLogic : ' . $eqLogic->getLogicalId() . ' - ' . $eqLogic->getName());
			switch ($type_eq) {
				case 'airmedia':
					$eqLogic->setLogicalId($logicalinfo['airmediaID']);
					//$eqLogic->setName($logicalinfo['airmediaName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'alarm_control':
					// Update spécifique pour l'alarme
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'tiles');
					//$eqLogic->save();
					break;
				case 'camera':
					// Update spécifique pour les caméras
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'nodes');
					break;
				case 'connexion':
					$eqLogic->setLogicalId($logicalinfo['connexionID']);
					//$eqLogic->setName($logicalinfo['connexionName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'disk':
					$eqLogic->setLogicalId($logicalinfo['diskID']);
					//$eqLogic->setName($logicalinfo['diskName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'downloads':
					$eqLogic->setLogicalId($logicalinfo['downloadsID']);
					//$eqLogic->setName($logicalinfo['downloadsName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'freeplug':
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'homeadapters':
					$eqLogic->setLogicalId($logicalinfo['homeadaptersID']);
					//$eqLogic->setName($logicalinfo['homeadaptersName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'tiles_SP');
					break;
				case 'parental_controls':
					//Pour les contrôles parentaux
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					// Un seul message pour tous les profils
					if (!$parentalMessage) {
						$parentalMessage = true;
						message::add('Freebox_OS', __('Contrôle parental : relancer le scan du contrôle parental pour mettre à jour les équipements', __FILE__));
					}
					$eqLogic->setConfiguration('eq_group', 'parental_controls');
					break;
				case 'phone':
					$eqLogic->setLogicalId($logicalinfo['phoneID']);
					//$eqLogic->setName($logicalinfo['phoneName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'player':
					//Pour les players
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'management':
					$eqLogic->setLogicalId($logicalinfo['managementID']);
					//$eqLogic->setName($logicalinfo['networkName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'network':
					$eqLogic->setLogicalId($logicalinfo['networkID']);
					//$eqLogic->setName($logicalinfo['networkName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'netshare':
					$eqLogic->setLogicalId($logicalinfo['netshareID']);
					//$eqLogic->setName($logicalinfo['netshareName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'networkwifiguest':
					$eqLogic->setLogicalId($logicalinfo['networkwifiguestID']);
					//$eqLogic->setName($logicalinfo['networkwifiguestName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'LCD':
					$eqLogic->setLogicalId($logicalinfo['LCDID']);
					//$eqLogic->setName($logicalinfo['LCDName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'system':
					$eqLogic->setLogicalId($logicalinfo['systemID']);
					//$eqLogic->setName($logicalinfo['systemName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'VM':
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				case 'wifi':
					$eqLogic->setLogicalId($logicalinfo['wifiID']);
					//$eqLogic->setName($logicalinfo['wifiName']);
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					$eqLogic->setConfiguration('eq_group', 'system');
					break;
				default:
					$eqLogic->setConfiguration('eq_group', 'tiles');
					$eqLogic->setConfiguration('VersionLogicalID', $eq_version);
					break;
			}
			$eqLogic->save(true);
			// Équipements standards (groupe "system", hors players et VM) : un seul message pour relancer leur scan (nouvelles commandes et widgets)
			if (!$standardMessage && $eqLogic->getConfiguration('eq_group') == 'system' && !in_array($type_eq, array('player', 'VM'), true)) {
				$standardMessage = true;
				message::add('Freebox_OS', __('Équipements standards : relancer le scan des équipements standards pour créer les nouvelles commandes et mettre à jour les équipements', __FILE__));
			}
			log::add('Freebox_OS', 'debug', '│ ' . (__('Fonction passe en version en', __FILE__)) . ' V' . $eq_version  . ' - ' . (__('Pour', __FILE__)) . ' : ' . $eqLogic->getLogicalId() . ' - ' . $eqLogic->getName());
			//if (!$_update) $eqLogic->setName($eqName);

		}
	}
}

class Freebox_OSCmd extends cmd
{
	public function dontRemoveCmd()
	{
		if ($this->getLogicalId() == 'refresh') {
			return true;
		}
		return false;
	}
	public function execute($_options = array())
	{
		//log::add('Freebox_OS', 'debug', '********************  Action pour l\'action : ' . $this->getName());
		$array = cache::byKey("Freebox_OS::actionlist")->getValue();
		if (!is_array($array)) {
			$array = [];
		}
		$update = array(
			'This' => $this,
			'LogicalId' => $this->getLogicalId(),
			'SubType' => $this->getSubType(),
			'Name' => $this->getName(),
			'Value' => $this->getvalue(),
			'Config' => $this->getConfiguration('logicalId'),
			'EqLogic' => $this->getEqLogic(),
			'NameEqLogic' => $this->getEqLogic()->getName(),
			'LogicalIdEqLogic' => $this->getEqLogic()->getLogicalId(),
			'Options' => $_options,
		);

		array_push($array, $update);
		cache::set("Freebox_OS::actionlist", $array);
	}
}
