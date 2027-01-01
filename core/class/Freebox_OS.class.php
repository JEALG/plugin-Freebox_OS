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
	// Logs à part du plugin : le nom doit commencer par "Freebox_OS_" suivi de lettres seulement,
	// pour être listé dans les logs du plugin et suivre son niveau de log
	const LOG_WS = 'Freebox_OS_WS'; // WebSocket (Free_WS)
	const LOG_EQ = 'Freebox_OS_EQ'; // Recherche des équipements (Free_CreateEq)
	const LOG_TILES = 'Freebox_OS_Tiles'; // Recherche des équipements domotique (Free_CreateTil)
	const LOG_PARENTAL = 'Freebox_OS_Parental'; // Création des équipements du contrôle parental (Free_CreateEq::createEq_parental)
	// Log des fonctions de création d'équipements et de commandes (AddEqLogic_json, AddEqLogic, AddCommand_json, AddCommand) :
	// LOG_EQ pendant une recherche des équipements, log du plugin sinon (ex. commandes ajoutées par le rafraîchissement)
	public static $logCreate = 'Freebox_OS';
	// Valeur de "Afficher uniquement les connectés" avant l'enregistrement, lue en base dans preSave (préfixe _ : non enregistré en base)
	private $_oldUpdateVisible = null;
	// Clés de configuration du plugin chiffrees en base par le core : le jeton d'application de la box (secret durable)
	// config::save le chiffre, config::byKey le dechiffre de maniere transparente (voir la migration dans plugin_info/install.php)
	public static $_encryptConfigKey = array('FREEBOX_SERVER_APP_TOKEN');

	/*     * ***********************Methode static*************************** */
	// Dossiers exclus de la sauvegarde Jeedom : icônes des appareils réseau, téléchargées depuis la box à chaque scan
	public static function backupExclude()
	{
		return [
			'data/img/icons'
		];
	}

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
				'name' => __('Interrupteur État (Freebox_OS)', __FILE__),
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
				Free_API::log('Freebox_OS', 'debug', ' KO :fg-info:' . ' ' . (__('État du Démon', __FILE__)) . ':/fg:');
				Freebox_OS::deamon_start();
				$Free_API = new Free_API();
				$Free_API->getFreeboxOpenSession();
				$deamon_info = self::deamon_info();
				Free_API::log('Freebox_OS', 'debug', ' ' . strtoupper($deamon_info['state']) . ' :fg-info:' . ' ' . (__('Redémarrage du démon', __FILE__)) . ':/fg:');
			}
			foreach ($eqLogics as $eqLogic) {
				// AirMedia : fichier envoyé depuis le widget supprimé de la Freebox après 3 h (s'il ne l'a pas été par Arrêt ou un nouvel envoi)
				if ($eqLogic->getLogicalId() == 'airmedia') {
					Free_Update::airmedia_cleanup($eqLogic);
				}
				$autorefresh = $eqLogic->getConfiguration('autorefresh', '*/5 * * * *');
				try {
					$c = new Cron\CronExpression($autorefresh, new Cron\FieldFactory);

					if ($c->isDue() && $deamon_info['state'] == 'ok') {
						if ($eqLogic->getIsEnable()) {
							if (($eqLogic->getConfiguration('eq_group') == 'nodes' || $eqLogic->getConfiguration('eq_group') == 'tiles') && (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') == 'OK' && config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == 1)) {
							} else {
								Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-info:CRON ' . (__('pour l\'actualisation de', __FILE__)) . ' : ' .  $eqLogic->getName() . ':/fg: ◀︎───────────');
								Free_Refresh::RefreshInformation($eqLogic->getId());
								Free_API::log('Freebox_OS', 'debug', '───────────────────────────────────────────');
							}
						}
					}
					if ($deamon_info['state'] != 'ok' && config::byKey('deamonAutoMode', 'Freebox_OS') != 0) {
						Free_API::log('Freebox_OS', 'debug', '[WARNING] - ' . (__('PAS DE CRON pour l\'actualisation', __FILE__)) . ' ' . $eqLogic->getName() . ' ' . (__('à cause du Démon', __FILE__)) . ' : ' . $deamon_info['state']);
					}
				} catch (Exception $exc) {
					Free_API::log('Freebox_OS', 'debug', '[WARNING] - ' . __('L\'expression cron est non valide pour', __FILE__) . ' ' . $eqLogic->getHumanName() . ' : ' . $autorefresh . ' (' . (__('Il est conseillé d\'utiliser l\'assistant cron en cliquant sur "?"', __FILE__)) . ') ' . 'ou il y a problème dans le CRON');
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
		Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-info:CRON DAILY' . (__('pour l\'actualisation de l\'API', __FILE__)) . ' : ' . ':/fg: ◀︎───────────');
		$API_version = Freebox_OS::FreeboxAPI($type_Log = 'Debug');
		if ($API_version_OLD != $API_version) {
			message::add('Freebox_OS', __('L\'API de la Freebox a été mise à jour de la version', __FILE__) . ' ' . $API_version_OLD . __(' à la version', __FILE__) . ' ' . $API_version);
		}

		Free_API::log('Freebox_OS', 'debug', '───────────────────────────────────────────');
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
							Free_API::log('Freebox_OS', 'debug', ':fg-info:CRON ' . (__('Cron Actualisation pour l\'Ajout nouvelle commande pour l\'équipement', __FILE__)) . ' : ' . $eqLogic->getName() . ':/fg:');
							if ($_crondailyEq != null) {
								Free_CreateEq::createEq($_crondailyEq, false);
							}
							if ($_crondailyTil != null) {
								Free_CreateTil::createTil($_crondailyTil, false);
							}
						}
					} catch (Exception $e) {
						Free_API::log('Freebox_OS', 'error', '[WARNING] - ' . __('L\'expression Cron pour l\'"Ajout nouvelle commande" est non valide pour l\'équipement', __FILE__) . ' ' . $eqLogic->getHumanName() . ' : ' . $autorefresh_eqLogic . ', ' . (__('Il est conseillé d\'utiliser l\'assistant cron en cliquant sur "?"', __FILE__)));
					}
				}
				$_crondailyEq = null;
				$_crondailyTil = null;
			}
		} catch (Exception $exc) {
			Free_API::log('Freebox_OS', 'error', __('Erreur Cron Actualisation pour l\'Ajout nouvelle commande pour l\'équipement', __FILE__) . ' : ' . $eqLogic->getHumanName());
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
			Free_API::log('Freebox_OS', 'debug', ' KO  CRON FreeboxPUT introuvable');
			return $return;
		}
		// Le cron doit être activé et en cours d'exécution.
		// Démon arrêté (cron désactivé par deamon_stop) : état normal, pas de log (deamon_info est appelé toutes les 5 s par la page du plugin)
		if ($cron->getEnable() != 1) {
			return $return;
		}
		if (!$cron->running()) {
			Free_API::log('Freebox_OS', 'debug', ' KO  CRON FreeboxPUT - Enable : 1 - Running : 0');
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
	 * Cron unique FreeboxUpdate, créé par Freebox_OS_update (plugin_info/install.php) : modifications des équipements (Freebox_OS_postUpdate).
	 * Appelé chaque minute, il attend 2 min après la mise à jour (FREEBOX_UPDATE_AFTER), s'exécute une seule fois puis se supprime.
	 */
	public static function FreeboxUpdate()
	{
		if (time() < (int) config::byKey('FREEBOX_UPDATE_AFTER', 'Freebox_OS', 0)) {
			return;
		}
		// Cron supprimé avant les travaux : exécuté une seule fois, même en cas d'erreur
		$cron = cron::byClassAndFunction('Freebox_OS', 'FreeboxUpdate');
		if (is_object($cron)) {
			$cron->remove(false);
		}
		config::remove('FREEBOX_UPDATE_AFTER', 'Freebox_OS');
		Free_API::log('Freebox_OS', 'info', '┌── :fg-success: ' . __('Suite de la mise à jour du plugin', __FILE__) . ' :/fg:──');
		try {
			require_once __DIR__ . '/../../plugin_info/install.php';
			Freebox_OS_postUpdate();
		} catch (\Throwable $e) {
			Free_API::log('Freebox_OS', 'error', '[Update] ' . __('Suite de la mise à jour du plugin', __FILE__) . ' : ' . $e->getMessage());
		}
		// Redémarrage du démon (gestion automatique activée) : équipements et commandes modifiés relus par les crons du démon
		if (config::byKey('deamonAutoMode', 'Freebox_OS', 1) != 0 && self::deamonLaunchable()) {
			try {
				Free_API::log('Freebox_OS', 'info', '| ───▶︎ ' . __('Redémarrage du démon', __FILE__));
				self::deamon_start();
			} catch (\Throwable $e) {
				Free_API::log('Freebox_OS', 'error', '[Update] ' . __('Redémarrage du démon impossible', __FILE__) . ' : ' . $e->getMessage());
			}
		}
		Free_API::log('Freebox_OS', 'info', '└────────────────────');
	}
	/**
	 * Migration matérielle (ex. passage à l'Ultra, TYPE_FREEBOX fbxgw9r) : suppression des commandes de capteurs
	 * propres aux anciennes box (Delta, Révolution) qui n'existent plus sur la nouvelle ; les commandes action liées sont déliées.
	 * Appelée après la vérification des droits de l'appairage (étape Droits de l'assistant). Idempotente : rien si déjà nettoyé.
	 */
	public static function cleanupHardwareMigrationCmd()
	{
		if (config::byKey('TYPE_FREEBOX', 'Freebox_OS') != 'fbxgw9r') {
			return;
		}
		$oldIds = array(
			// Migration de la Delta à l'Ultra
			'temp_cpu_cp_master',
			'temp_cpu_ap',
			'temp_cpu_cp_slave',
			'temp_hdd0',
			'temp_t1',
			'temp_t2',
			'temp_t3',
			'fan1_speed',
			// Migration de la Révolution à l'Ultra
			'temp_cpum',
			'temp_cpub',
			'temp_sw',
			'tx_used_rate_xdsl',
			'rx_used_rate_xdsl',
			'rx_max_rate_xdsl'
		);
		$removed = 0;
		foreach (eqLogic::byType('Freebox_OS') as $eqLogic) {
			foreach ($oldIds as $cmdDel) {
				$cmd = $eqLogic->getCmd(null, $cmdDel);
				if (!is_object($cmd)) {
					continue;
				}
				// Commandes action liées à la commande supprimée : lien retiré
				foreach ($eqLogic->getCmd('action') as $actionCmd) {
					if ((string) $actionCmd->getValue() === (string) $cmd->getId()) {
						$actionCmd->setValue('');
						$actionCmd->save(true);
					}
				}
				Free_API::log('Freebox_OS', 'info', '───▶︎ ' . __('Migration de box : suppression de la commande', __FILE__) . ' : ' . $cmd->getName() . ' (' . $cmdDel . ') - ' . $eqLogic->getName());
				$cmd->remove();
				$removed++;
			}
		}
		if ($removed > 0) {
			Free_API::log('Freebox_OS', 'info', '───▶︎ :fg-success:' . __('Migration de box (Ultra) : nettoyage des commandes obsolètes terminé', __FILE__) . ':/fg: (' . $removed . ')');
		}
	}
	/**
	 * Récupère le cron démon $_function du plugin, ou le crée (activé) s'il n'existe pas.
	 */
	public static function cronCreate($_function)
	{
		$cron = cron::byClassAndFunction('Freebox_OS', $_function);
		if (!is_object($cron)) {
			cache::delete('Freebox_OS::cronStop::' . $_function);
			Free_API::log('Freebox_OS', 'debug', ' OK  ' . __('Création du cron', __FILE__) . ' ' . $_function);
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

	public static function cronDaemon($_function, $_action)
	{
		$stopKey = 'Freebox_OS::cronStop::' . $_function;
		switch ($_action) {
			case 'start':
				cache::delete($stopKey); // demande d'arrêt précédente effacée
				$cron = self::cronCreate($_function);
				$cron->setEnable(1);
				$cron->save();
				$cron->run();
				return true;
			case 'stopRequested':
				return cache::byKey($stopKey)->getValue(0) == 1;
			case 'exitIfStopRequested':
				if (cache::byKey($stopKey)->getValue(0) == 1) {
					Free_API::log('Freebox_OS', 'debug', ' OK  ' . __('Arrêt du cron', __FILE__) . ' ' . $_function);
					exit(0);
				}
				return false;
		}
		// stop / remove
		$cron = cron::byClassAndFunction('Freebox_OS', $_function);
		if (!is_object($cron)) {
			return false;
		}
		if ($cron->running()) {
			// 1. Demande d'arrêt : la fonction du démon termine elle-même son processus (exitIfStopRequested).
			//    Le cron reste activé pendant l'attente, sinon Jeedom ne rappelle plus la fonction et la demande n'est jamais lue.
			cache::set($stopKey, 1);
			$pid = (int) $cron->getPID();
			// Le processus existe-t-il encore (Linux : /proc/<pid>) ?
			$alive = function () use ($pid) {
				return $pid > 0 && file_exists('/proc/' . $pid);
			};
			// 2. Attente de la fin du processus (15 s au plus : Free_WS::run lit la demande toutes les 5 s)
			for ($i = 0; $i < 30 && $alive(); $i++) {
				usleep(500000);
			}
			if ($alive()) {
				Free_API::log('Freebox_OS', 'debug', ' KO  ' . __('Arrêt forcé du cron', __FILE__) . ' ' . $_function);
				$cron->halt();
			} else {
				// Processus terminé de lui-même : cron marqué arrêté, sans kill ("kill: No such process")
				Free_API::log('Freebox_OS', 'debug', ' OK  ' . __('Cron arrêté', __FILE__) . ' ' . $_function);
				$cron->setState('stop');
				$cron->setPID();
			}
		}
		if ($_action == 'remove') {
			// 3. Suppression du cron
			$cron->remove();
			cache::delete($stopKey);
		} elseif ($cron->getEnable() != 0) {
			// 3. Désactivé : Jeedom ne le relance pas (réactivé par start)
			$cron->setEnable(0);
			$cron->save();
		}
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
		self::cronDaemon('FreeboxPUT', 'start');

		// Démarrage du cron Freebox_WebSocket (événements WebSocket).
		if (self::isWebSocketCompatible()) {
			self::cronDaemon('Freebox_WebSocket', 'start');
		} elseif (self::cronDaemon('Freebox_WebSocket', 'remove')) {
			// Box non compatible (plus en mode routeur et sans VM) : suppression du cron s'il existe
			Free_API::log('Freebox_OS', 'debug', ' OK  ' . __('Suppression du cron Freebox_WebSocket (box non compatible)', __FILE__));
		}
		// Démarrage conditionnel du cron FreeboxGET (domotique).
		if (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') == 'OK' && config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == '1') {
			self::cronDaemon('FreeboxGET', 'start');
		}
	}

	public static function deamon_stop()
	{
		self::cronDaemon('FreeboxPUT', 'stop');
		cache::delete("Freebox_OS::actionlist");
		self::cronDaemon('Freebox_WebSocket', 'stop');
		// Toujours arrêté s'il existe (même si l'option domotique a été désactivée entre-temps)
		self::cronDaemon('FreeboxGET', 'stop');
		$Free_API = new Free_API();
		$Free_API->close_session();
	}

	public static function FreeboxPUT()
	{
		self::cronDaemon('FreeboxPUT', 'exitIfStopRequested');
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
				case "sticky_assignOn":
				case "sticky_assignOff":
				case "always_broadcastOn":
				case "always_broadcastOff":
				case "ignore_out_of_range_hintOn":
				case "ignore_out_of_range_hintOff":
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

		Free_API::log('Freebox_OS', 'debug', ':fg-info:' . (__('Action pour l\'action', __FILE__))  . ' : ' . ':/fg:' . $action[0]['Name'] . ' (' . $action[0]['LogicalId'] . ')' . $value_log . 'de l\'équipement : ' . $action[0]['NameEqLogic']);
		Free_Update::UpdateAction($action[0]['LogicalId'], $action[0]['SubType'], $action[0]['Config'], $action[0]['EqLogic'], $action[0]['Options'], $action[0]['This']);
		$action = cache::byKey("Freebox_OS::actionlist")->getValue();
		array_shift($action);
		cache::set("Freebox_OS::actionlist", $action);
	}
	public static function Freebox_WebSocket()
	{
		// Écoute des événements WebSocket ; rend la main à la déconnexion, le cron relance ensuite (reconnexion).
		Free_WS::run();
	}

	public static function getWebSocketTypes()
	{
		$websocket_type = config::byKey('WEBSOCKET_TYPE', 'Freebox_OS', '');
		if ($websocket_type === '') {
			return array();
		}
		return array_map('trim', explode('+', $websocket_type));
	}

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
		self::cronDaemon('FreeboxGET', 'exitIfStopRequested');
		try {
			Free_Refresh::RefreshInformation('Tiles_global');
			// Pause de 15 s entre deux mises à jour, par pas d'1 s : une demande d'arrêt est prise en compte aussitôt
			for ($i = 0; $i < 15; $i++) {
				sleep(1);
				self::cronDaemon('FreeboxGET', 'exitIfStopRequested');
			}
		} catch (Exception $exc) {
			Free_API::log('Freebox_OS', 'error', '[CRITICAL] - ' . __('Erreur du cron de mise à jour des tiles / nodes', __FILE__));
		}
	}
	public static function resetConfig()
	{
		Free_API::log('Freebox_OS', 'debug', ':fg-info: ───▶︎ ' . (__('Réinitialisation des paramètres standards', __FILE__))  . ':/fg:');
		config::save('FREEBOX_SERVER_IP', "mafreebox.freebox.fr", 'Freebox_OS');
		config::save('FREEBOX_HTTPS', 1, 'Freebox_OS');
		config::save('FREEBOX_SERVER_APP_NAME', "Plugin Freebox OS", 'Freebox_OS');
		config::save('FREEBOX_SERVER_APP_ID', "plugin.freebox.jeedom", 'Freebox_OS');
		config::save('FREEBOX_SERVER_DEVICE_NAME', config::byKey("name"), 'Freebox_OS');
		$API_version = config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS');
		config::save('FREEBOX_API', $API_version, 'Freebox_OS');
		Free_API::log('Freebox_OS', 'debug', ' OK  Réinitialisation');
		Free_API::log('Freebox_OS', 'debug', ':fg-info: ───▶︎ ' . (__('Réinitialisation du type de box', __FILE__)) . ':/fg:');
		config::save('TYPE_FREEBOX', '', 'Freebox_OS');
		config::save('TYPE_FREEBOX_NAME', "", 'Freebox_OS');
		config::save('TYPE_FREEBOX_TILES', "", 'Freebox_OS');
		config::remove('FREEBOX_RIGHTS', 'Freebox_OS'); // droits relus à l'étape Droits de l'appairage
		Free_API::log('Freebox_OS', 'debug', ' OK  Réinitialisation');
	}
	/**
	 * Réinitialise l'appairage : le démon est arrêté puis le jeton d'application et le track_id sont effacés.
	 * Le démon ne pourra redémarrer qu'après un nouvel appairage (autorisation physique sur la Freebox).
	 * Appelée par le verrou daté FREEBOX_APPAIRAGE_RESET de la mise à jour (plugin_info/install.php).
	 */
	public static function resetAppairage()
	{
		Free_API::log('Freebox_OS', 'info', ':fg-warning: ───▶︎ ' . (__('Réinitialisation de l\'appairage', __FILE__)) . ':/fg:');
		self::deamon_stop();
		config::save('FREEBOX_SERVER_TRACK_ID', '', 'Freebox_OS');
		config::save('FREEBOX_SERVER_APP_TOKEN', '', 'Freebox_OS'); // chiffré en base (voir self::$_encryptConfigKey)
		config::remove('FREEBOX_RIGHTS', 'Freebox_OS'); // droits relus à l'étape Droits du nouvel appairage
		message::add('Freebox_OS',  __('Un nouvel appairage est nécessaire', __FILE__));
		Free_API::log('Freebox_OS', 'info', ' OK  ' . __('Un nouvel appairage est nécessaire', __FILE__));
	}
	/**
	 * Désactive l'équipement $EqLogic (s'il est donné) et, avec $TILES, supprime le cron global de la domotique (FreeboxGET).
	 */
	public static function DisableEqLogic($EqLogic, $TILES = false)
	{
		if (is_object($EqLogic)) {
			Free_API::log('Freebox_OS', 'debug', ':fg-info: ───▶︎ ' . (__('Désactivation de', __FILE__)) . ' : ' . $EqLogic->getname() . ':/fg:');
			$EqLogic->setIsEnable(0);
			$EqLogic->save(true);
		}
		if ($TILES == true && self::cronDaemon('FreeboxGET', 'remove')) {
			Free_API::log('Freebox_OS', 'debug', ':fg-info: ───▶︎ ' . (__('Suppression du cron global des tiles', __FILE__))  . ':/fg:');
		}
	}
	/**
	 * Crée ou met à jour l'équipement décrit dans core/config/json/eq/<$_file>.json (voir AddEqLogic), et le renvoie.
	 * Fichier : JSON avec commentaires ; lignes commençant par // et virgules avant } ou ] retirées avant la lecture.
	 * Textes entre doubles accolades traduits par translate::exec avec les traductions du fichier
	 * (core/i18n, clé plugins/Freebox_OS/core/config/json/eq/<fichier>.json, remplie par l'outil de traduction des plugins).
	 * Clés nommées traduites vers les paramètres d'AddEqLogic (clé absente = valeur par défaut) :
	 * - name : nom ; logicalId ; category : catégorie (ex. default, multimedia) ; room : id de l'objet (objet par défaut du plugin)
	 * - freebox (réglages propres au plugin) : tiles (false) : équipement de la domotique ou à identifiant sur la box ; direct (false) : enregistrement direct, sans preSave / postSave
	 * - display : widgetTmpl (false) : "Template de widget" coché à la création (widget dédié)
	 * - configuration : autorefresh : cron d'actualisation (toutes les 5 minutes) ; group : regroupement (system) ; type ; action ;
	 *   logicalID_equip : identifiant sur la box ; player ; playerConfig : configuration des players
	 * Renvoie l'équipement, ou null si le fichier est illisible.
	 */
	public static function AddEqLogic_json($_file, $_values = array())
	{
		$path = dirname(__DIR__) . '/config/json/eq/' . $_file . '.json';
		$content = translate::exec((string) @file_get_contents($path), $path);
		// Valeurs remplacées ($_values) : %clé% remplacé par la valeur (équipements créés par Freeplug...)
		foreach ($_values as $key => $value) {
			$content = str_replace('%' . $key . '%', substr(json_encode((string) $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1), $content);
		}
		// Commentaires (lignes //) puis virgules en fin de liste retirés : JSON standard
		$content = preg_replace('/,(\s*[}\]])/', '$1', preg_replace('#^\s*//.*$#m', '', $content));
		$e = json_decode($content, true);
		if (!is_array($e) || empty($e['name']) || empty($e['logicalId'])) {
			Free_API::log(self::$logCreate, 'error', __('Fichier de description de l\'équipement illisible', __FILE__) . ' : core/config/json/eq/' . $_file . '.json');
			return null;
		}
		// Blocs display (affichage), configuration et freebox (tiles, direct : propres au plugin)
		$d = (isset($e['display']) && is_array($e['display'])) ? $e['display'] : array();
		$cf = (isset($e['configuration']) && is_array($e['configuration'])) ? $e['configuration'] : array();
		$fb = (isset($e['freebox']) && is_array($e['freebox'])) ? $e['freebox'] : array();
		// Valeur absente ou vide : null (valeur par défaut d'AddEqLogic)
		$get = function ($_src, $_key) {
			return (isset($_src[$_key]) && $_src[$_key] !== '' && $_src[$_key] !== array()) ? $_src[$_key] : null;
		};
		return self::AddEqLogic(
			$e['name'],
			$e['logicalId'],
			$get($e, 'category'),
			!empty($fb['tiles']),
			$get($cf, 'type'),
			$get($cf, 'action'),
			$get($cf, 'logicalID_equip'),
			$get($cf, 'autorefresh'),
			$get($e, 'room'),
			$get($cf, 'player'),
			$get($cf, 'group') ?? 'system',
			!empty($fb['direct']),
			$get($cf, 'playerConfig'),
			!empty($d['widgetTmpl'])
		);
	}
	public static function AddEqLogic($Name, $_logicalId, $category = null, $tiles = false, $eq_type = null, $eq_action = null, $logicalID_equip = null, $_autorefresh = null, $_Room = null, $Player = null, $eq_group = 'system', $type_save = false, $Player_CONFIG = null, $widgetTmpl = false)
	{
		$EqLogic = self::byLogicalId($_logicalId, 'Freebox_OS');
		Free_API::log(self::$logCreate, 'debug', '| :fg-info:' . (__('Création Équipement', __FILE__)) . ' : :/fg:' . $Name . ' ── LogicalID : ' . $_logicalId . ' ── ' . (__('Catégorie', __FILE__)) . ' : ' . $category . ' ── ' . (__('Équipement Type', __FILE__)) . ' : ' . $eq_type . ' ── Logical ID Equip : ' . $logicalID_equip . ' ── Cron : ' . $_autorefresh . ' ── ' . (__('Objet', __FILE__)) . ' : ' . $_Room . ' ── ' . (__('Regroupement', __FILE__)) . ' : ' . $eq_group);
		// 1. Création seulement (choix de l'utilisateur conservés ensuite) :
		if (!is_object($EqLogic)) {
			$EqLogic = new Freebox_OS();
			$EqLogic->setLogicalId($_logicalId);
			$EqLogic->setEqType_name('Freebox_OS');
			//    - objet : $_Room, sinon objet par défaut du plugin (configuration defaultParentObject)
			// Fonction NON désactiver A TRAITER => Pose des soucis chez certain utilisateurs (Voir Fil d'actualité du Plugin)
			$defaultRoom = intval(($_Room == null) ? config::byKey('defaultParentObject', 'Freebox_OS', '', true) : $_Room);
			if ($defaultRoom != null) {
				$EqLogic->setObject_id($defaultRoom);
			}
			//    - actif, masqué, nom, catégorie, cron d'actualisation ($_autorefresh, sinon toutes les 5 minutes)
			$EqLogic->setIsEnable(1);
			$EqLogic->setIsVisible(0);
			$EqLogic->setName($Name);
			if ($category != null) {
				$EqLogic->setcategory($category, 1);
			}
			$EqLogic->setConfiguration('autorefresh', ($_autorefresh != null) ? $_autorefresh : '*/5 * * * *');
			//    - type ($eq_type, équipements $tiles), regroupement ($eq_group)
			if ($tiles === true) {
				$EqLogic->setConfiguration('type', $eq_type);
			}
			if ($eq_group != null) {
				$EqLogic->setConfiguration('eq_group', $eq_group);
			}
			//    - "Ajout des nouvelles commandes" chaque nuit pour Appareils connectés, Wifi invité, Disques et homeadapters
			if (in_array($_logicalId, array('network', 'networkwifiguest', 'disk', 'homeadapters'), true)) {
				$EqLogic->setConfiguration('autorefresh_eqLogic', '2 1 * * *');
			}
			//    - nom déjà pris : "doublon" et un nombre ajoutés au nom
			try {
				$EqLogic->save();
			} catch (Exception $e) {
				$EqLogic->setName($EqLogic->getName() . ' doublon ' . rand(0, 9999));
				$EqLogic->save();
			}
		}
		// 2. À chaque appel :
		//    - logicalId et version de l'équipement (FREEBOX_EQ_VERSION)
		$EqLogic->setConfiguration('logicalID', $_logicalId);
		$EqLogic->setConfiguration('VersionLogicalID', config::byKey('FREEBOX_EQ_VERSION', 'Freebox_OS'));
		//    - équipements $tiles : type (type2 pour les capteurs, alarmes, volets, ouvrants et prises), action ($eq_action),
		//      identifiant sur la box pour les profils parental, players et VM ($logicalID_equip), regroupement
		if ($tiles === true) {
			if (!in_array($eq_type, array('pir', 'kfb', 'dws', 'alarm', 'basic_shutter', 'shutter', 'opener', 'plug'), true)) {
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
			$type = $EqLogic->getConfiguration('type', $eq_type);
			if (in_array($type, array('parental', 'player', 'VM'), true)) {
				$EqLogic->setConfiguration('action', ($type === 'VM') ? strval($logicalID_equip) : $logicalID_equip);
			}
			if ($eq_group != null) {
				$EqLogic->setConfiguration('eq_group', $eq_group);
			}
		}
		//    - players ($Player, $Player_CONFIG) : adresse MAC, version de l'API, action
		if ($Player != null) {
			$EqLogic->setConfiguration('player', $Player);
			if ($Player_CONFIG != null) {
				if ($Player_CONFIG['player_ID_MAC'] != null) {
					$EqLogic->setConfiguration('player_MAC', $Player_CONFIG['player_ID_MAC']);
				}
				$EqLogic->setConfiguration('player_API_VERSION', $Player_CONFIG['player_API_VERSION']);
				if ($eq_action != null && $Player_CONFIG['player_ID_MAC'] != $eq_action) {
					$EqLogic->setConfiguration('action', $eq_action);
				}
				if ($Player_CONFIG['player_MAC_ADDRESS'] != null) {
					$EqLogic->setConfiguration('player_MAC_ADDRESS', $Player_CONFIG['player_MAC_ADDRESS']);
				}
				Free_API::log(self::$logCreate, 'debug', '| :fg-info:───▶︎ ' . (__('Configuration spécifique pour les players', __FILE__)) .  ' : :/fg:' . $Player_CONFIG['player_ID_MAC'] . ' / ' . $Player_CONFIG['player_API_VERSION']);
			}
		}
		//    - $widgetTmpl à true : "Template de widget" coché si jamais enregistré (display widgetTmpl, même case que la configuration avancée du core)
		if ($widgetTmpl && $EqLogic->getDisplay('widgetTmpl', '') === '') {
			$EqLogic->setDisplay('widgetTmpl', 1);
		}
		// 3. Enregistrement : $type_save à true = enregistrement direct, sans preSave / postSave
		$EqLogic->save($type_save != false);
		return $EqLogic;
	}

	public static function templateWidget()
	{
		return Free_Template::getTemplate();
	}
	// Réinitialisation de l'affichage (bouton de la page du plugin), sans aucune requête vers la box :
	// équipements standards visibles avec le widget du plugin, affichage des commandes existantes repris des fichiers core/config/json/cmd
	// (icône, widget, visibilité, retours à la ligne, icône et nom, nom affiché, inversion du binaire, paramètres) ; ordre inchangé.
	// Commandes absentes des fichiers (appareils du réseau, commandes créées par le code) inchangées. Log du plugin seulement.
	const DISPLAY_FILES = array(
		'airmedia' => array('airmedia'),
		'connexion' => array('connexion', 'connexion_4G', 'connexion_FTTH'),
		'disk' => array('disk', 'disk_RAID', 'disk_RAID_member', 'disk_partition'),
		'downloads' => array('downloads'),
		'freeplug' => array('freeplug'),
		'LCD' => array('LCD', 'LCD_ledstrip'),
		'management' => array('management', 'management_host'),
		'netshare' => array('netshare'),
		'network' => array('network'),
		'networkwifiguest' => array('network'),
		'parental' => array('parental'),
		'phone' => array('phone'),
		'player' => array('player'),
		'system' => array('system', 'system_4G', 'system_sensor'),
		'VM' => array('VM'),
		'vpn_client' => array('vpn_client'),
		'vpn_server' => array('vpn_server', 'vpn_server_item'),
		'wifi' => array('wifi', 'wifi_ap', 'wifi_bss'),
	);
	// $_eqLogic : un seul équipement (ex. mise à jour du plugin), sinon tous les équipements standards (bouton "Réinitialiser l'affichage")
	public static function resetDisplay($_eqLogic = null)
	{
		Free_API::log('Freebox_OS', 'info', '┌── ' . __('Réinitialisation de l\'affichage des équipements standards', __FILE__));
		$files = array();
		$nbEq = 0;
		$nbCmd = 0;
		foreach (is_object($_eqLogic) ? array($_eqLogic) : eqLogic::byType('Freebox_OS') as $eqLogic) {
			// Équipements standards : tous sauf ceux de la domotique (tiles, nodes)
			if (in_array($eqLogic->getConfiguration('eq_group'), array('tiles', 'nodes'), true)) continue;
			$nbEq++;
			$changes = array();
			if ($eqLogic->getIsVisible() != 1) $changes[] = __('rendu visible', __FILE__);
			if ($eqLogic->getDisplay('widgetTmpl', 1) != 1) $changes[] = __('widget du plugin', __FILE__);
			if (!empty($changes)) {
				$eqLogic->setIsVisible(1);
				$eqLogic->setDisplay('widgetTmpl', 1);
				$eqLogic->save(true);
			}
			// Définitions des commandes de l'équipement (même clé que le widget : type pour les profils, VM, players et Freeplug)
			$key = in_array($eqLogic->getConfiguration('type'), array('parental', 'VM', 'player', 'freeplug'), true) ? $eqLogic->getConfiguration('type') : $eqLogic->getLogicalId();
			$definitions = array();
			foreach (self::DISPLAY_FILES[$key] ?? array() as $file) {
				$files[$file] = $files[$file] ?? self::displayDefinitions($file);
				$definitions = array_merge($definitions, $files[$file]);
			}
			$modified = array();
			foreach ($eqLogic->getCmd() as $cmd) {
				$definition = self::displayMatch($cmd, $definitions);
				if ($definition === null) continue;
				self::applyDisplay($cmd, $definition);
				if ($cmd->getChanged()) {
					$cmd->save(true);
					$modified[] = $cmd->getName();
				}
			}
			$nbCmd += count($modified);
			if (!empty($modified)) {
				$changes[] = count($modified) . ' ' . __('commande(s) modifiée(s)', __FILE__);
			}
			if (!empty($changes)) {
				Free_API::log('Freebox_OS', 'info', '|  ───▶︎ ' . $eqLogic->getName() . ' : ' . implode(', ', $changes));
				foreach ($modified as $name) {
					Free_API::log('Freebox_OS', 'debug', '|      :fg-warning:───▶︎ ' . __('Affichage réinitialisé', __FILE__) . ' ::/fg: ' . $name);
				}
			}
			$eqLogic->emptyCacheWidget(); // rendu recalculé même sans modification (ex. après la copie de nouveaux fichiers du plugin)
			$eqLogic->refreshWidget();
		}
		Free_API::log('Freebox_OS', 'info', '└── ' . __('Fin de la réinitialisation de l\'affichage', __FILE__) . ' : ' . $nbEq . ' ' . __('équipement(s)', __FILE__) . ', ' . $nbCmd . ' ' . __('commande(s) modifiée(s)', __FILE__));
		return array('eq' => $nbEq, 'cmd' => $nbCmd);
	}
	// Fichier de commandes lu pour la réinitialisation : une entrée par commande (variantes fusionnées, elles ne changent pas l'affichage),
	// logicalId avec valeurs remplacées (%id%...) transformé en motif
	private static function displayDefinitions($_file)
	{
		$content = (string) @file_get_contents(dirname(__DIR__) . '/config/json/cmd/' . $_file . '.json');
		$config = json_decode(preg_replace('/,(\s*[}\]])/', '$1', preg_replace('#^\s*//.*$#m', '', $content)), true);
		$result = array();
		foreach ((is_array($config) ? ($config['commands'] ?? array()) : array()) as $c) {
			foreach ((array) ($c['freebox']['variant_cmd'] ?? array()) as $variant) {
				if (is_array($variant)) $c = array_replace_recursive($c, $variant);
			}
			$logicalId = (string) ($c['logicalId'] ?? '');
			if ($logicalId === '') continue;
			$literal = preg_replace('/%[a-z_]+%/', '', $logicalId);
			$result[] = array(
				'pattern' => '/^' . str_replace('%%', '.+', preg_replace('/%[a-z_]+%/', '%%', preg_quote($logicalId, '/'))) . '$/',
				'exact' => ($literal === $logicalId),
				'literal' => strlen($literal),
				'type' => $c['type'] ?? 'info',
				'subtype' => $c['subtype'] ?? 'binary',
				'unit' => (string) ($c['unit'] ?? ''),
				'cmd' => $c,
			);
		}
		return $result;
	}
	// Définition d'une commande existante : même type et logicalId ; plusieurs possibles (ex. capteurs %id%) : logicalId exact, puis le plus précis, même sous-type, même unité
	private static function displayMatch($_cmd, $_definitions)
	{
		$best = null;
		$bestScore = -1;
		foreach ($_definitions as $definition) {
			if ($definition['type'] != $_cmd->getType() || !preg_match($definition['pattern'], (string) $_cmd->getLogicalId())) continue;
			$score = ($definition['exact'] ? 10000 : 0) + $definition['literal'] * 10 + (($definition['subtype'] == $_cmd->getSubType()) ? 2 : 0) + (($definition['unit'] == (string) $_cmd->getUnite()) ? 1 : 0);
			if ($score > $bestScore) {
				$best = $definition['cmd'];
				$bestScore = $score;
			}
		}
		return $best;
	}
	// Affichage d'une commande repris de sa définition (mêmes règles qu'AddCommand à la création) ; réglage absent : valeur par défaut
	private static function applyDisplay($_cmd, $_c)
	{
		$d = (isset($_c['display']) && is_array($_c['display'])) ? $_c['display'] : array();
		$cf = (isset($_c['configuration']) && is_array($_c['configuration'])) ? $_c['configuration'] : array();
		// Réglage écrit seulement s'il diffère (valeur absente = valeur par défaut du core) : commande enregistrée et comptée seulement si l'affichage change
		$display = function ($_key, $_value, $_default) use ($_cmd) {
			if ((string) $_cmd->getDisplay($_key, $_default) !== (string) $_value) {
				$_cmd->setDisplay($_key, $_value);
			}
		};
		if (!empty($d['icon'])) {
			$display('icon', '<i class="' . $d['icon'] . '"></i>', '');
		}
		$template = !empty($_c['template']) ? $_c['template'] : 'default';
		foreach (array('dashboard', 'mobile') as $version) {
			if ($_cmd->getTemplate($version, 'default') !== $template) {
				$_cmd->setTemplate($version, $template);
			}
		}
		$visible = ($_c['visible'] ?? true) ? 1 : 0;
		if ((int) $_cmd->getIsVisible() !== $visible) {
			$_cmd->setIsVisible($visible);
		}
		$display('forceReturnLineBefore', empty($d['lineBefore']) ? 0 : 1, 0);
		$display('forceReturnLineAfter', empty($d['lineAfter']) ? 0 : 1, 0);
		$display('showIconAndNamedashboard', empty($d['iconName']) ? 0 : 1, 0);
		$display('showIconAndNamemobile', empty($d['iconName']) ? 0 : 1, 0);
		$display('showNameOndashboard', empty($d['hideName']) ? 1 : 0, 1);
		$display('showNameOnmobile', empty($d['hideName']) ? 1 : 0, 1);
		if ($_cmd->getSubType() == 'binary') {
			$display('invertBinary', (!empty($d['invertBinary']) || ($_cmd->getType() == 'info' && !empty($cf['invertSlide']))) ? 1 : 0, 0);
		}
		if (!empty($d['parameters']) && is_array($d['parameters']) && $_cmd->getDisplay('parameters', array()) != $d['parameters']) {
			$_cmd->setDisplay('parameters', $d['parameters']);
		}
	}
	public function AddCommand_json($_file, $order = 0, $_variants = array(), $_values = array())
	{
		$path = dirname(__DIR__) . '/config/json/cmd/' . $_file . '.json';
		$content = translate::exec((string) @file_get_contents($path), $path);
		// Valeurs remplacées ($_values) : %clé% remplacé par la valeur (commandes créées par disque, partition, RAID...)
		foreach ($_values as $key => $value) {
			$content = str_replace('%' . $key . '%', substr(json_encode((string) $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1), $content);
		}
		// Commentaires (lignes //) puis virgules en fin de liste retirés : JSON standard
		$content = preg_replace('/,(\s*[}\]])/', '$1', preg_replace('#^\s*//.*$#m', '', $content));
		$config = json_decode($content, true);
		if (!is_array($config) || !isset($config['commands']) || !is_array($config['commands'])) {
			Free_API::log(self::$logCreate, 'error', __('Fichier de description des commandes illisible', __FILE__) . ' : core/config/json/cmd/' . $_file . '.json');
			return array();
		}
		$cmds = array();
		// Bloc freebox du fichier (réglages propres au plugin) : forceDisplay pour toutes les commandes
		$fileFreebox = (isset($config['freebox']) && is_array($config['freebox'])) ? $config['freebox'] : array();
		foreach ($config['commands'] as $c) {
			// Variantes demandées ($_variants, freebox.variant_cmd de la commande) : leurs valeurs remplacent celles de la commande, tous blocs compris
			foreach ($_variants as $variant) {
				if (isset($c['freebox']['variant_cmd'][$variant]) && is_array($c['freebox']['variant_cmd'][$variant])) {
					$c = array_replace_recursive($c, $c['freebox']['variant_cmd'][$variant]);
				}
			}
			// Blocs display (affichage), configuration et freebox (create, forceDisplay, order, wifiCard, variant_cmd)
			$d = (isset($c['display']) && is_array($c['display'])) ? $c['display'] : array();
			$cf = (isset($c['configuration']) && is_array($c['configuration'])) ? $c['configuration'] : array();
			$fb = (isset($c['freebox']) && is_array($c['freebox'])) ? $c['freebox'] : array();
			if (isset($fb['create']) && !$fb['create']) {
				continue;
			}
			// Valeur absente ou vide : null (AddCommand ne change rien)
			$get = function ($_src, $_key) {
				return (isset($_src[$_key]) && $_src[$_key] !== '' && $_src[$_key] !== array()) ? $_src[$_key] : null;
			};
			// Ordre imposé (freebox.order) : les commandes suivantes continuent à partir de cette valeur
			if (isset($fb['order']) && is_numeric($fb['order'])) {
				$order = (int) $fb['order'];
			}
			// Info liée : commande de ce fichier, sinon info existante de l'équipement (autre fichier) ; freebox.wifiCard : état d'une carte Wifi (CARD)
			$link = 'default';
			if (!empty($fb['wifiCard'])) {
				$link = 'CARD';
			} elseif ($get($c, 'link') !== null) {
				$link = $cmds[$c['link']] ?? $this->getCmd('info', $c['link']);
				if (!is_object($link)) {
					$link = 'default';
				}
			}
			$cmds[$c['logicalId']] = $this->AddCommand(
				$c['name'],
				$c['logicalId'],
				$get($c, 'type') ?? 'info',
				$get($c, 'subtype') ?? 'binary',
				$get($c, 'template'),
				$get($c, 'unit'),
				$get($c, 'generic_type'),
				(($c['visible'] ?? true) ? 1 : 0),
				$link,
				$get($cf, 'linkLogicalId') ?? 'default',
				empty($d['invertBinary']) ? null : 1,
				$get($d, 'icon'),
				empty($d['lineBefore']) ? 0 : 1,
				$get($cf, 'min') ?? 'default',
				$get($cf, 'max') ?? 'default',
				$order++,
				empty($c['historized']) ? '0' : '1',
				!empty($fb['forceDisplay'] ?? $fileFreebox['forceDisplay'] ?? false),
				$cf['repeat'] ?? true,
				null,
				empty($d['iconName']) ? null : true,
				null,
				$get($cf, 'calcul'),
				$get($cf, 'historizeRound'),
				empty($d['hideName']) ? null : 'NONAME',
				empty($cf['invertSlide']) ? null : 1,
				$get($cf, 'request'),
				null,
				empty($d['lineAfter']) ? null : 1,
				$get($cf, 'listValue'),
				false,
				null,
				null,
				$get($d, 'parameters'),
				empty($cf['invertBinary']) ? null : 1
			);
		}
		return $cmds;
	}
	public function AddCommand($Name, $_logicalId, $Type = 'info', $SubType = 'binary', $Template = null, $unite = null, $generic_type = null, $IsVisible = 1, $link_I = 'default', $link_logicalId = 'default',  $invertBinary_display = '0', $icon = null, $forceLineB = '0', $valuemin = 'default', $valuemax = 'default', $_order = null, $IsHistorized = '0', $forceIcone_widget = false, $repeatevent = 'never', $_logicalId_slider = null, $_iconname = null, $_home_config_eq = null, $_calculValueOffset = null, $_historizeRound = null, $_noiconname = null, $invertSlide = null, $request = null, $_eq_type_home = null, $forceLineA = null, $listValue = null, $updatenetwork = false, $name_connectivity_type = null, $listValue_Update = null, $_display_parameters = null, $invertBinary_config = null, $PARATemplate = null)
	{
		if ($listValue_Update == true) {
			Free_API::log(self::$logCreate, 'debug', '| :fg-info:' . (__('Création Commande', __FILE__)) . ' : :/fg:' . $Name . ' ── LogicalID : ' . $_logicalId . ' ── ' . (__('Mise à jour de la liste de choix avec les valeurs', __FILE__)) . ' : ' . $listValue . ':/fg:');
		} else if ($updatenetwork == false) {
			Free_API::log(self::$logCreate, 'debug', '| :fg-info:' . (__('Création Commande', __FILE__)) . ' : :/fg:' . $Name . ' ── ' . (__("Type / SubType", __FILE__)) . ' : '  . $Type . '/' . $SubType . ' ── LogicalID : ' . $_logicalId . ' ──  Template Widget / Ligne : ' . $Template . '/' . $forceLineB . ' ── ' . (__('Type de générique', __FILE__)) . ' : ' . $generic_type . ' ── ' . (__('Inverser Affichage', __FILE__)) . ' : '  .  $invertBinary_display . ' ── ' . (__('Inverser Valeur Binaire', __FILE__)) . ' : '  .  $invertBinary_config . ' ── ' . (__('Icône', __FILE__)) . ' : ' . $icon . ' ── ' . (__('Min/Max', __FILE__)) . ' : ' . $valuemin . '/' . $valuemax . ' ── Calcul/Arrondi : ' . $_calculValueOffset . '/' . $_historizeRound . ' ── ' . (__('Ordre', __FILE__)) . ' : ' . $_order);
		}
		$isNumeric = ($SubType == 'numeric' || ($Type == 'action' && $SubType == 'slider'));
		$Cmd = $this->getCmd($Type, $_logicalId);
		$isNew = !is_object($Cmd);
		// 1. Création seulement (choix de l'utilisateur conservés ensuite) :
		if ($isNew) {
			$Cmd = new Freebox_OSCmd();
			$Cmd->setLogicalId($_logicalId);
			$Cmd->setEqLogic_id($this->getId());
			//    - nom unique sur l'équipement : type de connexion ($name_connectivity_type), puis logicalId, puis compteur
			$VerifName = $Name;
			if ($name_connectivity_type != null) {
				if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $VerifName))) {
					$VerifName = $VerifName . ' (' . $name_connectivity_type . ')';
				}
				if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $VerifName))) {
					$VerifName = $VerifName . ' (' . $name_connectivity_type . ' - ' . $_logicalId . ')';
				}
			}
			$count = 0;
			while (is_object(cmd::byEqLogicIdCmdName($this->getId(), $VerifName))) {
				$count++;
				$VerifName = $Name . '(' . $count . ')';
			}
			$Cmd->setName($VerifName);
			//    - type, sous-type, unité (commandes numériques et curseurs)
			$Cmd->setType($Type);
			$Cmd->setSubType($SubType);
			if ($isNumeric && $unite != null) {
				$Cmd->setUnite($unite);
			}
			//    - paramètres optionnels du widget ($PARATemplate avec un template, remplacés par $_display_parameters)
			if ($Template != null && $PARATemplate != null) {
				$Cmd->setDisplay('parameters', $PARATemplate);
			}
			if ($_display_parameters != null) {
				$Cmd->setDisplay('parameters', $_display_parameters);
			}
			//    - historique ($IsHistorized, jamais pour une commande string) et "Afficher les statistiques" (Dashboard et mobile), cochée seulement si la commande est historisée
			if ($SubType != 'string' && $IsHistorized != null) {
				$Cmd->setIsHistorized($IsHistorized);
			}
			if ($Type == 'info') {
				$stats = ($SubType != 'string' && $IsHistorized == 1) ? 1 : 0;
				$Cmd->setDisplay('showStatsOndashboard', $stats);
				$Cmd->setDisplay('showStatsOnmobile', $stats);
			}
			//    - inversions : affichage du binaire ($invertBinary_display), valeur du binaire ($invertBinary_config), sens du curseur ($invertSlide)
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
			//    - nom masqué sur le widget ($_noiconname), formule de calcul ($_calculValueOffset), arrondi de l'historique ($_historizeRound), requête ($request), ordre ($_order)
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
			if ($_order != null) {
				$Cmd->setOrder($_order);
			}
		}
		// 2. Création, ou commande existante avec $forceIcone_widget à true (ex. changement de box) :
		//    icône, template, visibilité, retours à la ligne avant / après, icône et nom ($_iconname)
		if ($isNew || $forceIcone_widget == true) {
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
				$Cmd->setDisplay('showIconAndNamemobile', 1);
			}
		}

		// 3. À chaque appel :
		//    - Homebridge ($_home_config_eq : SetModeAbsent, SetModeNuit, mouv_sensor), modifie aussi l'équipement, enregistré seulement dans ce cas
		if ($_home_config_eq != null) { // Compatibilité Homebridge
			if ($_home_config_eq == 'SetModeAbsent') {
				$this->setConfiguration('SetModePresent', "NOT");
				$this->setConfiguration('ModeAbsent', $Name);
				Free_API::log(self::$logCreate, 'debug', '| :fg-info:───▶︎ ' . (__('Paramétrage du Mode Homebridge', __FILE__)) . ' Set Mode ::/fg: SetModePresent => NOT' . ' -- ' . (__('Paramétrage du Mode Homebridge Set Mode', __FILE__)) . ' : ' . $_home_config_eq);
			} else if ($_home_config_eq == 'SetModeNuit') {
				$this->setConfiguration('ModeNuit', $Name);
				Free_API::log(self::$logCreate, 'debug', '| :fg-info:───▶︎ ' . (__('Paramétrage du Mode Homebridge', __FILE__)) . ' Set Mode ::/fg: SetModePresent => NOT' . ' -- ' . (__('Paramétrage du Mode Homebridge Set Mode', __FILE__)) . ' : ' . $_home_config_eq);
			} else if ($_home_config_eq == 'mouv_sensor') {
				$this->setConfiguration('info', $_home_config_eq);
				if ($invertBinary_config != null  && $SubType == 'binary') { //Correction pour prise en compte fonction Core
					Free_API::log(self::$logCreate, 'debug', '| ───▶︎ ' . (__('Application Correctif pour prendre en compte fonction Core pour la commande', __FILE__)) . ' : ' . $Name . ' - ' . (__('Type de capteur', __FILE__)) . ' :' . $_home_config_eq);
					$Cmd->setConfiguration('invertBinary', $invertBinary_config);
					$Cmd->setDisplay('invertBinary', $invertBinary_display);
				}
				$Cmd->setConfiguration('info', $_home_config_eq);
			}
		}
		//    - type de node ($_eq_type_home), type générique, logicalId du curseur ($_logicalId_slider), carte Wifi ($link_I = 'CARD')
		if ($_eq_type_home != null) { // Node
			$Cmd->setConfiguration('TypeNode', $_eq_type_home);
		}
		if ($generic_type != null) {
			$Cmd->setGeneric_type($generic_type);
		}
		if ($_logicalId_slider != null && $link_I != 'CARD') { // logical Id spécial Slider
			$Cmd->setConfiguration('logicalId_slider', $link_I);
		} else if ($link_I === 'CARD') {
			$Cmd->setConfiguration('WIFI_CARD', $link_I);
		}
		//    - répétition des valeurs identiques : $repeatevent à true ou 'never' = "jamais", sinon "toujours"
		if ($Type == 'info') {
			$Cmd->setConfiguration('repeatEventManagement', ($repeatevent === true || $repeatevent === 'never') ? 'never' : 'always');
		}
		//    - min / max ('default' : inchangés), action liée à son info d'état ($link_I objet), logicalId lié ($link_logicalId, 'DELETE' pour le retirer)
		if ($isNumeric) {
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
			$Cmd->setConfiguration('logicalId', ($link_logicalId == 'DELETE') ? null : $link_logicalId);
		}
		// Mise à jour des noms de la commande pour WIFI
		//    - nom Wifi ($link_I = 'CARD') : nom de la box, avec le logicalId si une autre commande porte déjà ce nom
		if ($link_I == 'CARD' && $Name != $Cmd->getName()) {
			Free_API::log(self::$logCreate, 'debug', '| ───▶︎ :fg-info:' . (__('Nom différent sur la Freebox pour la commande Wifi', __FILE__)) . ' ::/fg: ' . $Name . ':fg-info: -- ' . (__('Nom de la commande Jeedom', __FILE__)) . ' ::/fg: ' . $Cmd->getName());
			if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $Name))) {
				$VerifName = $Name .  ' - (' . $_logicalId . ')';
				Free_API::log(self::$logCreate, 'debug', '|  :fg-warning:└───▶︎  ' . __('Une commande porte déjà ce nom', __FILE__) . ' ::/fg: ' . $VerifName);
			} else {
				$VerifName  = $Name;
				Free_API::log(self::$logCreate, 'debug', '|  :fg-success:└───▶︎  ' . __('Aucune commande ne porte ce nom, changement du nom OK', __FILE__) . ' ::/fg: ' . $VerifName);
			}
			$Cmd->setName($VerifName);
		}

		// Mise à jour des noms de la commande pour le Network
		//    - appareils réseau ($updatenetwork) : nom de la box si "Conserver les noms Jeedom" n'est pas coché (type de connexion ou adresse MAC,
		//      puis logicalId si le nom est déjà pris), visibilité selon "Afficher uniquement les connectés", IP, MAC, type, catégorie, bande Wifi, ordre
		if ($updatenetwork != false) {
			if ($updatenetwork['updatename'] == true && $Name != $Cmd->getName()) {
				Free_API::log(self::$logCreate, 'debug', '| ───▶︎ :fg-info:' . (__('Nom différent sur la Freebox', __FILE__)) . ' ::/fg: ' . $Name . ':fg-info: -- ' . (__('Nom de la commande Jeedom', __FILE__)) . ' ::/fg: ' . $Cmd->getName());
				if (!is_object(cmd::byEqLogicIdCmdName($this->getId(), $Name))) {
					$VerifName = $Name;
					Free_API::log(self::$logCreate, 'debug', '|  :fg-success:└───▶︎  ' . __('Aucune commande ne porte ce nom, changement du nom OK', __FILE__) . ' ::/fg: ' . $VerifName);
				} else if ($name_connectivity_type != 'Wifi Ethernet ?') {
					$VerifName = $Name . ' (' . ucwords($name_connectivity_type)  . ')';
					Free_API::log(self::$logCreate, 'debug', '|  :fg-warning:└───▶︎  ' . __('Une commande porte déjà ce nom donc ajout du type de connexion', __FILE__) . ' ::/fg: ' . $VerifName);
				} else {
					$VerifName = $Name . ' (' . $updatenetwork['mac_address'] . ')';
					Free_API::log(self::$logCreate, 'debug', '|  :fg-warning:└───▶︎  ' . __('Une commande porte déjà ce nom donc ajout de l\'adresse MAC', __FILE__) . ' ::/fg: ' . $VerifName);
				}
				if (!in_array($Cmd->getName(), array($VerifName, $Name . '(Wifi)', $Name . '(Ethernet)'), true) && is_object(cmd::byEqLogicIdCmdName($this->getId(), $VerifName))) {
					$VerifName = $VerifName . ' - (' . $_logicalId . ')';
				}
				$Cmd->setName($VerifName);
			}
			if (isset($updatenetwork['UpdateVisible']) && $updatenetwork['UpdateVisible'] == true) {
				$Cmd->setIsVisible(($updatenetwork['IsVisible_option'] == 0) ? 0 : 1);
			}
			$Cmd->setConfiguration('host_type', $updatenetwork['host_type']);
			if (isset($updatenetwork['host_category'])) {
				$Cmd->setConfiguration('host_category', $updatenetwork['host_category']);
			}
			if (isset($updatenetwork['repeatevent']) && $repeatevent == $updatenetwork['repeatevent'] && $Type == 'info') {
				$Cmd->setConfiguration('repeatEventManagement', 'never');
			}
			$Cmd->setConfiguration('IPV4', $updatenetwork['IPV4']);
			$Cmd->setConfiguration('IPV6', $updatenetwork['IPV6']);
			if (isset($updatenetwork['UpdateVisible']) && $updatenetwork['wifiband'] != null) {
				$Cmd->setConfiguration('wifiband', $updatenetwork['wifiband']);
			}
			$Cmd->setConfiguration('mac_address', $updatenetwork['mac_address']);
			$Cmd->setConfiguration('invertBinary', 0); //│===============================> Correction Bug du 14.01.2024
			if ($updatenetwork['order'] != null) {
				$Cmd->setOrder($updatenetwork['order']);
			}
		}
		//    - liste de choix ($listValue) ; $listValue_Update à true : seul le log de la liste de choix est écrit
		if ($listValue != null) {
			$Cmd->setConfiguration('listValue', $listValue);
		}
		// 4. Un seul enregistrement de la commande, seulement si elle est nouvelle ou modifiée (getChanged du core) : les appareils du réseau
		//    repassent ici à chaque actualisation, un enregistrement systématique écrivait toutes leurs commandes en base à chaque fois
		//    Homebridge : id de la commande écrit sur l'équipement après l'enregistrement
		if ($isNew || $Cmd->getChanged()) {
			$Cmd->save();
		}
		if ($_home_config_eq == 'SetModeAbsent' || $_home_config_eq == 'SetModeNuit') {
			$this->setConfiguration($_home_config_eq, $Cmd->getId() . "|" . $Name);
		}
		if ($_home_config_eq != null) {
			$this->save(true);
		}

		// 5. Commande "Rafraichir" de l'équipement créée si elle n'existe pas (logicalId refresh ou nom "Rafraichir")
		if (!is_object($this->getCmd(null, 'refresh')) && !is_object(cmd::byEqLogicIdCmdName($this->getId(), __('Rafraichir', __FILE__)))) {
			$refresh = new Freebox_OSCmd();
			$refresh->setLogicalId('refresh');
			$refresh->setIsVisible(1);
			$refresh->setName(__('Rafraichir', __FILE__));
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

	/**
	 * Widget universel (template "eqLogic_freebox") : description de l'équipement, dessinée par le template.
	 * En-tête (icône ou image, titre, sous-titre, badge) puis parties, chacune avec des éléments :
	 * info (une ou plusieurs valeurs, barre facultative), toggle, select, slider, message (saisie de texte), buttons, list (liste dépliable), keys (touches de télécommande).
	 * Valeurs : {id, value} de la commande info, suivies en direct par le template ; choix gardés dans le cache (ex. AirMedia) : value, redessiné par refreshWidget.
	 * Seules les commandes visibles sont reprises (case "Afficher" de la commande).
	 */
	private function widgetDescription($_key, $_version = 'dashboard')
	{
		// Commande visible (ou toute commande avec $_any), sinon null
		$cmd = function ($_type, $_logicalId, $_any = false) {
			$cmd = $this->getCmd($_type, $_logicalId);
			return (is_object($cmd) && ($_any || $cmd->getIsVisible() == 1)) ? $cmd : null;
		};
		// Référence d'une info pour le widget : id, valeur, hist (historisée : clic sur la valeur = fenêtre Historique du core)
		$ref = function ($_cmd) {
			if (!is_object($_cmd)) return null;
			$ref = array('id' => $_cmd->getId(), 'value' => trim((string) $_cmd->execCmd()));
			if ($_cmd->getIsHistorized() == 1) $ref['hist'] = 1;
			return $ref;
		};
		// Liste d'une commande select : "code|libellé;code|libellé"
		$listValue = function ($_cmd) {
			$list = array();
			foreach (explode(';', (string) $_cmd->getConfiguration('listValue', '')) as $entry) {
				$part = explode('|', $entry, 2);
				if (trim($part[0]) !== '') {
					$list[] = array('value' => $part[0], 'label' => $part[1] ?? $part[0]);
				}
			}
			return $list;
		};
		// Ligne d'info : une valeur (options : unit, map, round, prefix, alert), hideEmpty / hideZero / bar dans $_item
		$info = function ($_logicalId, $_label, $_icon = '', $_part = array(), $_item = array()) use ($cmd, $ref) {
			$info = $cmd('info', $_logicalId);
			if (!is_object($info)) return null;
			return array_merge(array('type' => 'info', 'label' => $_label, 'icon' => $_icon, 'parts' => array(array_merge(array('ref' => $ref($info), 'unit' => $info->getUnite()), $_part))), $_item);
		};
		// Interrupteur : info d'état + commandes On / Off visibles
		$toggle = function ($_state, $_on, $_off, $_label, $_icon) use ($cmd, $ref) {
			$state = $cmd('info', $_state, true);
			$on = $cmd('action', $_on);
			$off = $cmd('action', $_off);
			if (!is_object($state) || !is_object($on) || !is_object($off)) return null;
			return array('type' => 'toggle', 'label' => $_label, 'icon' => $_icon, 'ref' => $ref($state), 'on' => $on->getId(), 'off' => $off->getId());
		};
		// Liste de choix : commande select visible + info d'état (code ou libellé)
		$select = function ($_action, $_state, $_label, $_icon, $_placeholder = null) use ($cmd, $ref, $listValue) {
			$action = $cmd('action', $_action);
			$state = ($_state !== null) ? $cmd('info', $_state, true) : null;
			if (!is_object($action) || ($_state !== null && !is_object($state))) return null;
			$list = $listValue($action);
			if (empty($list)) return null;
			return array('type' => 'select', 'label' => $_label, 'icon' => $_icon, 'id' => $action->getId(), 'ref' => $ref($state), 'list' => $list, 'placeholder' => $_placeholder);
		};
		// Saisie de texte : commande message visible, envoyée à la validation (Entrée ou sortie du champ) ; $_value : texte affiché (choix mémorisé), $_secret : mot de passe jamais affiché
		$message = function ($_action, $_label, $_icon, $_placeholder = null, $_value = '', $_secret = false) use ($cmd) {
			$action = $cmd('action', $_action);
			if (!is_object($action)) return null;
			return array('type' => 'message', 'label' => $_label, 'icon' => $_icon, 'id' => $action->getId(), 'value' => $_secret ? '' : (string) $_value, 'secret' => $_secret, 'placeholder' => $_placeholder);
		};
		// Curseur : commande slider visible + info d'état
		$slider = function ($_action, $_state, $_label, $_icon) use ($cmd, $ref) {
			$action = $cmd('action', $_action);
			$state = $cmd('info', $_state, true);
			if (!is_object($action) || !is_object($state)) return null;
			return array('type' => 'slider', 'label' => $_label, 'icon' => $_icon, 'id' => $action->getId(), 'ref' => $ref($state), 'min' => (float) $action->getConfiguration('minValue', 0), 'max' => (float) $action->getConfiguration('maxValue', 100), 'unit' => $state->getUnite());
		};
		// Bouton : commande action visible ; style start (vert), warning (orange), danger / block (rouge) ou vide
		// $_when : array('ref' => info, 'values' => états) : bouton grisé quand l'info vaut un autre état
		$button = function ($_action, $_icon, $_label, $_style = '', $_confirm = null, $_when = null) use ($cmd) {
			$action = $cmd('action', $_action);
			return is_object($action) ? array('id' => $action->getId(), 'icon' => $_icon, 'label' => $_label, 'style' => $_style, 'confirm' => $_confirm, 'when' => ($_when !== null && $_when['ref'] !== null) ? $_when : null) : null;
		};
		$buttons = function ($_items, $_vertical = false) {
			$_items = array_values(array_filter($_items));
			return empty($_items) ? null : array('type' => 'buttons', 'vertical' => $_vertical, 'items' => $_items);
		};
		// Liste dépliable : lignes (séparées par <br>), nombre (commandes ou nombre de lignes), état facultatif
		$list = function ($_label, $_icon, $_lines, $_counts = null, $_state = null, $_empty = array()) {
			$_lines = array_values(array_filter($_lines, function ($_line) {
				return $_line['ref'] !== null;
			}));
			$_counts = ($_counts === null) ? null : array_values(array_filter($_counts));
			if (empty($_lines) && empty($_counts) && $_state === null) return null;
			return array('type' => 'list', 'label' => $_label, 'icon' => $_icon, 'lines' => $_lines, 'counts' => $_counts, 'state' => $_state, 'empty' => $_empty);
		};
		// $_fold : éléments suivant le premier repliés par défaut (clic sur le premier pour les déplier)
		// $_style : classe fbx-<style> de la partie (ex. remote : télécommande, touches rondes sur fond sombre)
		$section = function ($_title, $_items, $_tools = array(), $_fold = false, $_style = '') {
			return array('title' => $_title, 'items' => array_values(array_filter($_items)), 'tools' => array_values(array_filter($_tools)), 'fold' => $_fold, 'style' => $_style);
		};
		$yesNo = array('1' => __('Oui', __FILE__), '0' => __('Non', __FILE__));
		$head = array('icon' => '', 'img' => '', 'title' => '', 'sub' => array(), 'badge' => null);
		$sections = array();

		switch ($_key) {
			case 'system':
				// En-tête : nom de la Freebox, modèle, version du firmware
				$name = $ref($cmd('info', 'name'));
				$model = $cmd('info', 'pretty_name');
				if (!is_object($model) || trim((string) $model->execCmd()) === '') $model = $cmd('info', 'model_name');
				$firmware = $ref($cmd('info', 'firmware_version'));
				$head = array('icon' => 'fas fa-server', 'title' => ($name !== null && $name['value'] !== '') ? $name['value'] : __('Système', __FILE__), 'sub' => array(array('ref' => $ref($model))), 'badge' => ($firmware !== null) ? array('parts' => array(array('ref' => $firmware)), 'color' => 'info', 'title' => __('Version du firmware', __FILE__)) : null);
				$sections[] = $section('', array(
					$info('uptime', __('Allumée depuis', __FILE__), '', array(), array('hideEmpty' => true)),
					$info('ip', __('IP', __FILE__), '', array(), array('hideEmpty' => true, 'secret' => true)),
					$info('mode', __('Mode', __FILE__), '', array(), array('hideEmpty' => true)),
					$info('disk_status', __('Disque', __FILE__), '', array(), array('hideEmpty' => true)),
					$info('state', __('Mise à jour', __FILE__), '', array(), array('hideEmpty' => true)),
				));
				// Capteurs : commandes info en °C (températures) puis en tr/min (ventilateurs)
				$sensors = array();
				foreach (array('°C' => 'fas fa-thermometer-half', 'tr/min' => 'fas fa-fan') as $unit => $icon) {
					foreach ($this->getCmd('info') as $sensor) {
						if ($sensor->getUnite() == $unit && $sensor->getIsVisible() == 1) {
							$sensors[] = $info($sensor->getLogicalId(), $sensor->getName(), $icon);
						}
					}
				}
				$sections[] = $section(__('Capteurs', __FILE__), $sensors);
				// Mode de veille (standby/config, Système > Mode de veille de Freebox OS) : interrupteur, type de mise en veille et fenêtre du planning en grille (desktop/modal/planning.php)
				if (is_object($cmd('info', 'use_planning'))) {
					$standbyTool = array('icon' => 'fas fa-calendar-alt', 'style' => 'planning', 'label' => __('Planning du mode de veille', __FILE__), 'modal' => 'planning&type=system&id=' . $this->getId(), 'width' => 900, 'height' => 560);
					$sections[] = $section(__('Mode de veille', __FILE__), array(
						$toggle('use_planning', 'use_planningOn', 'use_planningOff', __('Planification', __FILE__), 'fas fa-calendar-alt'),
						$select('mode_planning', 'planning_mode', __('Type de mise en veille', __FILE__), 'fas fa-moon'),
					), array($standbyTool));
				}
				// Langue : drapeau de la langue choisie à côté de la liste (images SVG intégrées, code de langue de la box => image)
				$lang = $select('avalaible', 'lang', __('Langue', __FILE__), 'fas fa-language');
				if ($lang !== null) {
					$flags = array(
						'fra' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 3 2"><path fill="#0055A4" d="M0 0h1v2H0z"/><path fill="#fff" d="M1 0h1v2H1z"/><path fill="#EF4135" d="M2 0h1v2H2z"/></svg>',
						'ita' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 3 2"><path fill="#009246" d="M0 0h1v2H0z"/><path fill="#fff" d="M1 0h1v2H1z"/><path fill="#CE2B37" d="M2 0h1v2H2z"/></svg>',
						'eng' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 30"><clipPath id="c"><path d="M30 15h30v15zv15H0zH0V0zV0h30z"/></clipPath><path fill="#012169" d="M0 0h60v30H0z"/><path stroke="#fff" stroke-width="6" d="M0 0l60 30m0-30L0 30"/><path stroke="#C8102E" stroke-width="4" clip-path="url(#c)" d="M0 0l60 30m0-30L0 30"/><path stroke="#fff" stroke-width="10" d="M30 0v30M0 15h60"/><path stroke="#C8102E" stroke-width="6" d="M30 0v30M0 15h60"/></svg>',
					);
					foreach ($lang['list'] as $entry) {
						if (isset($flags[$entry['value']])) {
							$lang['flags'][$entry['value']] = 'data:image/svg+xml;base64,' . base64_encode($flags[$entry['value']]);
						}
					}
				}
				$sections[] = $section('', array(
					$lang,
					$toggle('4GStatut', '4GOn', '4GOff', __('4G', __FILE__), 'fas fa-broadcast-tower'),
					$buttons(array($button('reboot', 'fas fa-sync', __('Redémarrer', __FILE__), 'warning', __('Redémarrer la Freebox ? La connexion Internet et le réseau seront coupés pendant le redémarrage.', __FILE__)))),
				));
				break;

			case 'phone':
				$head = array('icon' => 'fas fa-phone-alt', 'title' => __('Téléphone', __FILE__), 'sub' => array(array('text' => __('Appels du jour et messagerie vocale', __FILE__))), 'badge' => array(
					'sum' => array_values(array_filter(array(
						// Infos des nouveaux appels et messages : masquées par défaut (case "Afficher"), reprises si le groupe est affiché
						($r = $ref($cmd('info', 'missed') ? $cmd('info', 'missed_new', true) : null)) ? array('ref' => $r) : null,
						($r = $ref($cmd('info', 'accepted') ? $cmd('info', 'accepted_new', true) : null)) ? array('ref' => $r) : null,
						($r = $ref($cmd('info', 'voicemail_nb') ? $cmd('info', 'voicemail_list_new', true) : null)) ? array('ref' => $r, 'lines' => true) : null,
					))),
					'color' => 'danger',
					'hideZero' => true,
					'title' => __('Nouveaux appels et messages non lus', __FILE__),
				));
				// Groupes d'appels : nombre (déjà vus + nouveaux), lignes nouvelles en gras
				$calls = array();
				foreach (
					array(
						'missed' => array(__('Manqués', __FILE__), 'icon techno-phone1 icon_red'),
						'accepted' => array(__('Reçus', __FILE__), 'icon techno-phone3 icon_blue'),
						'outgoing' => array(__('Émis', __FILE__), 'icon techno-phone2 icon_green'),
					) as $type => $group
				) {
					// Groupe affiché si son nombre d'appels est visible ; listes et nouveaux appels (masqués par défaut) repris avec lui
					if ($cmd('info', $type) === null) continue;
					$lines = array(array('ref' => $ref($cmd('info', 'list' . $type, true)), 'bold' => false));
					$counts = array($ref($cmd('info', $type)));
					if ($type != 'outgoing') {
						array_unshift($lines, array('ref' => $ref($cmd('info', 'list' . $type . '_new', true)), 'bold' => true));
						$counts[] = $ref($cmd('info', $type . '_new', true));
					}
					$calls[] = $list($group[0], $group[1], $lines, $counts);
				}
				$sections[] = $section(__('Appels du jour', __FILE__), $calls, array(
					$button('phone_read_call', 'fab fa-readme', __('Tout marquer comme lu', __FILE__)),
					$button('phone_dell_call', 'fas fa-trash', __('Vider le journal d\'appels', __FILE__), 'danger', __('Vider le journal d\'appels de la Freebox ?', __FILE__)),
				));
				$sections[] = $section(__('Messagerie vocale', __FILE__), array(
					// Listes des messages (masquées par défaut) reprises si le nombre de messages est visible
					$cmd('info', 'voicemail_nb') ? $list(__('Messages vocaux', __FILE__), 'fas fa-voicemail icon_blue', array(array('ref' => $ref($cmd('info', 'voicemail_list', true)), 'bold' => $ref($cmd('info', 'voicemail_list_new', true)))), array($ref($cmd('info', 'voicemail_nb')))) : null,
				), array(
					$button('voicemail_call', 'fab fa-readme', __('Marquer tous les messages vocaux comme lus', __FILE__)),
					$button('voicemail_dell', 'fas fa-trash', __('Effacer tous les messages vocaux', __FILE__), 'danger', __('Effacer tous les messages vocaux de la Freebox ?', __FILE__)),
				));
				// Contacts de la Freebox : liste dépliable et fenêtre "Contacts de la Freebox" (Dashboard : recherche, ajout, suppression)
				$contactsTool = array('icon' => 'fas fa-address-book', 'label' => __('Contacts de la Freebox', __FILE__), 'modal' => 'contacts&id=' . $this->getId(), 'width' => 820, 'height' => 640);
				$contactList = $list(__('Contacts', __FILE__), 'fas fa-address-book icon_blue', array(array('ref' => $ref($cmd('info', 'contacts_list')), 'bold' => false)), array($ref($cmd('info', 'contacts_nb'))));
				if ($contactList !== null) {
					$sections[] = $section(__('Contacts', __FILE__), array($contactList), array($contactsTool));
				}
				break;

			case 'downloads':
				$downloading = $ref($cmd('info', 'nb_tasks_downloading'));
				$head = array('icon' => 'fas fa-download', 'title' => __('Téléchargements', __FILE__), 'sub' => array(
					array('ref' => $ref($cmd('info', 'conn_ready')), 'map' => array('1' => __('Connexion prête', __FILE__), '0' => __('Connexion indisponible', __FILE__))),
					array('ref' => $ref($cmd('info', 'throttling_is_scheduled')), 'map' => array('1' => __('Planning actif', __FILE__), '0' => '')),
				), 'badge' => ($downloading !== null) ? array('sum' => array(array('ref' => $downloading)), 'color' => 'info', 'hideZero' => true, 'title' => __('Téléchargements en cours', __FILE__)) : null);
				// Vitesses : barre de remplissage par rapport au débit max de la ligne (équipement Connexion)
				$connexion = eqLogic::byLogicalId('connexion', 'Freebox_OS');
				$speeds = array();
				foreach (array('rx_rate' => array('bandwidth_down', __('Réception', __FILE__), 'fas fa-arrow-down icon_green', false), 'tx_rate' => array('bandwidth_up', __('Émission', __FILE__), 'fas fa-arrow-up icon_blue', true)) as $rate => $item) {
					$max = is_object($connexion) ? $connexion->getCmd('info', $item[0]) : null;
					$speeds[] = $info($rate, $item[1], $item[2], array(), is_object($max) ? array('bar' => array('rate' => true, 'up' => $item[3], 'maxRef' => $ref($max), 'maxUnit' => $max->getUnite())) : array());
				}
				$sections[] = $section(__('Vitesses', __FILE__), $speeds);
				// Tâches : le total toujours affiché, détail replié dessous (clic sur le total), lignes à 0 masquées
				$tasks = array($info('nb_tasks', __('Total', __FILE__)));
				foreach (
					array(
						'nb_tasks_active' => __('Actives', __FILE__),
						'nb_tasks_downloading' => __('En cours', __FILE__),
						'nb_tasks_queued' => __('En attente', __FILE__),
						'nb_tasks_checking' => __('En vérification', __FILE__),
						'nb_tasks_extracting' => __('En extraction', __FILE__),
						'nb_tasks_repairing' => __('En réparation', __FILE__),
						'nb_tasks_stopped' => __('Stoppées', __FILE__),
						'nb_tasks_error' => __('En erreur', __FILE__),
						'nb_tasks_done' => __('Terminées', __FILE__),
					) as $task => $label
				) {
					$tasks[] = $info($task, $label, '', array(), array('hideZero' => true));
				}
				$sections[] = $section(__('Tâches', __FILE__), $tasks, array(), true);
				$sections[] = $section(__('Flux RSS', __FILE__), array(
					$info('nb_rss', __('Flux', __FILE__)),
					$info('nb_rss_items_unread', __('Non lus', __FILE__), '', array(), array('hideZero' => true)),
				));
				$sections[] = $section('', array(
					$select('mode_download', 'mode', __('Mode', __FILE__), 'fas fa-rocket'),
					$buttons(array(
						$button('start_dl', 'fas fa-play', __('Tout reprendre', __FILE__), 'start'),
						$button('stop_dl', 'fas fa-stop', __('Tout arrêter', __FILE__), 'danger'),
					)),
				));
				break;

			case 'connexion':
				$head = array('icon' => 'fas fa-tachometer-alt', 'title' => __('Connexion Internet', __FILE__), 'sub' => array(array('ref' => $ref($cmd('info', 'media')), 'upper' => true)), 'badge' => null);
				$state = $ref($cmd('info', 'state'));
				if ($state !== null) {
					$head['badge'] = array('parts' => array(array('ref' => $state)), 'colors' => array(
						'up' => array(__('Connectée', __FILE__), 'success'),
						'down' => array(__('Déconnectée', __FILE__), 'danger'),
						'going_up' => array(__('Connexion en cours', __FILE__), 'default'),
						'going_down' => array(__('Déconnexion en cours', __FILE__), 'default'),
					));
				}
				// Débits : valeur actuelle, maximum de la ligne et barre de remplissage
				$rates = array();
				foreach (array('rate_down' => array('bandwidth_down', __('Descendant', __FILE__), 'fas fa-arrow-down icon_green', false), 'rate_up' => array('bandwidth_up', __('Montant', __FILE__), 'fas fa-arrow-up icon_blue', true)) as $rate => $item) {
					$current = $cmd('info', $rate);
					if (!is_object($current)) continue;
					$max = $cmd('info', $item[0]);
					$parts = array(array('ref' => $ref($current), 'unit' => $current->getUnite()));
					if (is_object($max)) {
						$parts[] = array('ref' => $ref($max), 'unit' => $max->getUnite(), 'prefix' => __('max', __FILE__) . ' ');
					}
					$rates[] = array('type' => 'info', 'label' => $item[1], 'icon' => $item[2], 'parts' => $parts, 'bar' => is_object($max) ? array('rate' => true, 'max' => 1, 'up' => $item[3]) : null);
				}
				$sections[] = $section(__('Débits', __FILE__), $rates);
				$sections[] = $section(__('Volumes', __FILE__), array(
					$info('bytes_down', __('Reçu', __FILE__), 'fas fa-arrow-down icon_green'),
					$info('bytes_up', __('Émis', __FILE__), 'fas fa-arrow-up icon_blue'),
				));
				$sections[] = $section(__('Adresses', __FILE__), array(
					$info('ipv4', __('IPv4', __FILE__), '', array(), array('secret' => true)),
					$info('ipv6', __('IPv6', __FILE__), '', array(), array('secret' => true)),
				));
				$sections[] = $section(__('Fibre', __FILE__), array(
					$info('link_type', __('Type', __FILE__)),
					$info('sfp_present', __('Module présent', __FILE__), '', array('map' => $yesNo)),
					$info('sfp_has_signal', __('Signal', __FILE__), '', array('map' => $yesNo)),
					$info('sfp_alim_ok', __('Alimentation', __FILE__), '', array('map' => $yesNo)),
					$info('sfp_pwr_rx', __('Puissance reçue', __FILE__)),
					$info('sfp_pwr_tx', __('Puissance transmise', __FILE__)),
				));
				$sections[] = $section(__('4G - xDSL', __FILE__), array(
					$info('tx_used_rate_xdsl', __('Descendant', __FILE__), 'fas fa-arrow-down icon_green'),
					$info('rx_used_rate_xdsl', __('Montant', __FILE__), 'fas fa-arrow-up icon_blue'),
					$info('tx_max_rate_xdsl', __('Descendant (max)', __FILE__)),
					$info('rx_max_rate_xdsl', __('Montant (max)', __FILE__)),
				));
				$sections[] = $section(__('Options', __FILE__), array(
					$info('ping', __('Réponse au ping', __FILE__), '', array('map' => $yesNo)),
					$info('wol', __('Proxy Wake on LAN', __FILE__), '', array('map' => $yesNo)),
				));
				break;

			case 'wifi':
				// Cartes Wifi : état de la carte et appareils connectés (commande "list_<carte>")
				$cardStates = array(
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
				);
				$cards = array();
				$devices = array();
				foreach ($this->getCmd('info') as $card) {
					if ($card->getConfiguration('WIFI_CARD') != 'CARD' || $card->getIsVisible() != 1) continue;
					$stations = $ref($cmd('info', 'list_' . $card->getLogicalId()));
					if ($stations !== null) $devices[] = array('ref' => $stations, 'lines' => true);
					$cards[] = $list(trim(str_replace(__('État Wifi', __FILE__), '', $card->getName())), 'fas fa-broadcast-tower icon_blue', array(array('ref' => $stations, 'bold' => false)), null, array('ref' => $ref($card), 'map' => $cardStates));
				}
				$head = array('icon' => 'fas fa-wifi', 'title' => __('Wifi', __FILE__), 'sub' => array(), 'badge' => empty($devices) ? null : array('sum' => $devices, 'color' => 'info', 'title' => __('Appareils connectés', __FILE__)));
				// Redémarrage du Wifi (bouton orange, avec confirmation) : actif seulement quand le Wifi est activé
				$wifiState = $ref($cmd('info', 'wifiStatut', true));
				$sections[] = $section('', array(
					$toggle('wifiStatut', 'wifiStatutOn', 'wifiStatutOff', __('Wifi', __FILE__), 'fas fa-wifi'),
					$toggle('power_saving', 'power_savingOn', 'power_savingOff', __('Mode Éco-WiFi', __FILE__), 'fas fa-leaf'),
					$buttons(array($button('wifiRestart', 'fas fa-sync', __('Redémarrer le Wifi', __FILE__), 'warning', __('Redémarrer le Wifi ? Les appareils connectés en Wifi seront coupés quelques secondes.', __FILE__), array('ref' => $wifiState, 'values' => array('1'))))),
				));
				// Planification du Wifi (ancienne API wifi/planning, box sans mode de veille ; sinon mode de veille dans l'équipement Système)
				if (is_object($cmd('info', 'use_planning'))) {
					// Outil : fenêtre du planning Wifi en grille (desktop/modal/planning.php), avec le même réglage
					$planningTool = array('icon' => 'fas fa-calendar-alt', 'style' => 'planning', 'label' => __('Planning Wifi', __FILE__), 'modal' => 'planning&type=wifi&id=' . $this->getId(), 'width' => 900, 'height' => 560);
					$sections[] = $section(__('Planification', __FILE__), array($toggle('use_planning', 'use_planningOn', 'use_planningOff', __('Planification', __FILE__), 'fas fa-calendar-alt')), array($planningTool));
				}
				$sections[] = $section(__('Cartes Wifi', __FILE__), $cards);
				$sections[] = $section('', array(
					$select('mode_steering_level', 'steering_level', __('Steering', __FILE__), 'fas fa-random'),
				));
				// WPS : état, une commande de démarrage par réseau (vert), arrêt de toutes les sessions (rouge Jeedom)
				$wps = array();
				$wpsState = $cmd('info', 'wifiWPS', true);
				if (is_object($wpsState)) {
					$wpsButtons = array();
					foreach ($this->getCmd('action') as $action) {
						if ($action->getLogicalId() != 'wifiSessionWPSOff' && $action->getValue() == $wpsState->getId() && $action->getIsVisible() == 1) {
							$wpsButtons[] = array('id' => $action->getId(), 'icon' => 'fas fa-link', 'label' => preg_match('/\((.*)\)/', $action->getName(), $match) ? $match[1] : $action->getName(), 'style' => 'start', 'confirm' => null, 'secret' => true); // nom du réseau Wifi masqué (oeil)
						}
					}
					$wpsButtons[] = $button('wifiSessionWPSOff', 'fas fa-unlink', __('Arrêter', __FILE__), 'danger');
					$wpsButtons = $buttons($wpsButtons, true);
					if ($wpsButtons !== null) {
						$wps = array(
							array('type' => 'info', 'label' => __('Session', __FILE__), 'icon' => 'fas fa-link', 'parts' => array(array('ref' => $ref($wpsState), 'map' => array('1' => __('En cours', __FILE__), '0' => __('Aucune', __FILE__))))),
							$wpsButtons,
						);
					}
				}
				$sections[] = $section(__('WPS', __FILE__), $wps);
				// Filtrage MAC : la Freebox renvoie "Vide" quand aucun filtre n'est défini
				$empty = array_values(array_unique(array('Vide', __('Vide', __FILE__))));
				$sections[] = $section(__('Filtrage MAC', __FILE__), array(
					$select('mode_mac_filter', 'mac_filter_state', __('Mode', __FILE__), 'fas fa-filter'),
					$list(__('Liste blanche', __FILE__), 'fas fa-list-alt', array(array('ref' => $ref($cmd('info', 'whitelist')), 'bold' => false)), null, null, $empty),
					$list(__('Liste noire', __FILE__), 'far fa-list-alt', array(array('ref' => $ref($cmd('info', 'blacklist')), 'bold' => false)), null, null, $empty),
				));
				break;

			case 'LCD':
				$head = array('icon' => 'fas fa-tv', 'title' => __('Afficheur LCD', __FILE__), 'sub' => array(), 'badge' => null);
				$sections[] = $section(__('Écran', __FILE__), array(
					$slider('brightness_action', 'brightness', __('Luminosité', __FILE__), 'fas fa-adjust'),
					$select('orientation', 'orientation', __('Orientation', __FILE__), 'fas fa-sync-alt'),
					$toggle('orientation_forced', 'orientation_forcedOn', 'orientation_forcedOff', __('Forcer l\'orientation', __FILE__), 'fas fa-lock'),
					$toggle('hide_wifi_key', 'hide_wifi_keyOn', 'hide_wifi_keyOff', __('Cacher la clé Wifi', __FILE__), 'fas fa-key'),
					$select('screensaver_action', 'screensaver', __('Économiseur d\'écran', __FILE__), 'fas fa-moon'),
				));
				$sections[] = $section(__('Bandeau LED', __FILE__), array(
					$toggle('led_strip_enabled', 'led_strip_enabledOn', 'led_strip_enabledOff', __('Bandeau LED', __FILE__), 'fas fa-lightbulb'),
					$select('led_strip_animation_action', 'led_strip_animation', __('Animation', __FILE__), 'fas fa-magic'),
					$slider('led_strip_brightness_action', 'led_strip_brightness', __('Luminosité', __FILE__), 'fas fa-adjust'),
					$toggle('hide_status_led', 'hide_status_ledOn', 'hide_status_ledOff', __('Éteindre la LED de façade', __FILE__), 'fas fa-power-off'),
				));
				// Planning du bandeau LED : interrupteur, prochain changement et fenêtre du planning en grille (desktop/modal/planning.php)
				$ledPlanning = $toggle('ledstrip_use_planning', 'ledstrip_use_planningOn', 'ledstrip_use_planningOff', __('Planification', __FILE__), 'fas fa-calendar-alt');
				if ($ledPlanning !== null) {
					$ledTool = array('icon' => 'fas fa-calendar-alt', 'style' => 'planning', 'label' => __('Planning LED', __FILE__), 'modal' => 'planning&type=LCD&id=' . $this->getId(), 'width' => 900, 'height' => 560);
					$sections[] = $section(__('Planning du bandeau LED', __FILE__), array($ledPlanning, $info('ledstrip_next_change', __('Prochain changement', __FILE__), 'far fa-clock', array(), array('hideEmpty' => true))), array($ledTool));
				}
				break;

			case 'airmedia':
				// Choix locaux dans le widget (rien n'est envoyé au choix) : player, média, URL, mot de passe, envoyés dans l'ordre au clic sur Lecture / Arrêt
				// Valeurs affichées : derniers choix mémorisés (cache, Free_Update::update_airmedia) ; players du cache (Free_Refresh::airmedia_receivers) : pas de lecture de la box ici
				$choices = cache::byKey('Freebox_OS::airmedia_choice::' . $this->getId())->getValue(array());
				if (!is_array($choices)) $choices = array();
				$receiver = $choices['receiver'] ?? '';
				// Types de média de chaque player (photo, vidéo : types acceptés par l'API pour un envoi) et players protégés par un mot de passe
				$mediaLists = array();
				$protected = array();
				foreach ((array) cache::byKey('Freebox_OS::airmedia_receivers')->getValue(array()) as $item) {
					if (!isset($item['name'])) continue;
					// Players sans photo ni vidéo : liste des médias vide (ligne Média grisée, "Aucun média pris en charge")
					foreach (array('photo' => __('Photo', __FILE__), 'video' => __('Vidéo', __FILE__)) as $type => $label) {
						if (!empty($item['capabilities'][$type])) $mediaLists[$item['name']][] = array('value' => $type, 'label' => $label);
					}
					if (!empty($item['password_protected'])) $protected[] = $item['name'];
				}
				$head = array('icon' => 'fas fa-play-circle', 'title' => __('Air Média', __FILE__), 'sub' => array(array('text' => $receiver)), 'badge' => null);
				$choose = __('-- Choisir --', __FILE__);
				$receivers = $select('receivers', null, __('Player', __FILE__), 'fas fa-tv', $choose);
				if ($receivers !== null) $receivers += array('value' => $receiver, 'local' => 'receiver');
				$mediaCmd = $cmd('action', 'media_type');
				$media = is_object($mediaCmd) ? array(
					'type' => 'select',
					'label' => __('Média', __FILE__),
					'icon' => 'fas fa-photo-video',
					'id' => $mediaCmd->getId(),
					'ref' => null,
					'list' => array(),
					'placeholder' => $choose,
					'value' => $choices['media_type'] ?? '',
					'local' => 'media_type',
					'listBy' => array('input' => 'receiver', 'lists' => (object) $mediaLists),
					'emptyText' => __('Aucun média pris en charge', __FILE__)
				) : null;
				$url = $message('media', __('URL', __FILE__), 'fas fa-file-export', 'http://...', $choices['media'] ?? '');
				// Bouton "Choisir un fichier" (Dashboard) : fichier du disque de la Freebox ou envoyé depuis cet appareil (desktop/modal/airmedia.php), chemin mis dans le champ
				if ($url !== null) $url += array(
					'local' => 'media',
					'placeholderBy' => array('input' => 'media_type', 'map' => array('photo' => __('/Disque dur/Photos/photo.jpg', __FILE__), 'video' => 'http://...')),
					// Droit "explorer" (accès aux fichiers de la Freebox) refusé : pas de bouton
					'tools' => (Free_API::hasRight('explorer') === false) ? array() : array(array('icon' => 'fas fa-folder-open', 'label' => __('Choisir un fichier', __FILE__), 'modal' => 'airmedia&id=' . $this->getId(), 'modalInputs' => array('media_type' => 'type'), 'width' => 700, 'height' => 560))
				);
				// Mot de passe : jamais affiché, ligne visible pour un player protégé (ou sans player choisi), envoyé seulement s'il est saisi
				$password = $message('password', __('Mot de passe', __FILE__), 'fas fa-key', (($choices['password'] ?? '') !== '') ? __('Mot de passe enregistré', __FILE__) : __('Mot de passe du player', __FILE__), '', true);
				if ($password !== null) $password += array('local' => 'password', 'showBy' => array('input' => 'receiver', 'values' => $protected));
				// Envoi au clic : choix locaux (commandes action), puis Lecture / Arrêt
				// required : choix obligatoire, rien n'est envoyé s'il est vide (message missing)
				$send = array();
				foreach (array('receiver' => array('receivers', 'select'), 'media_type' => array('media_type', 'select'), 'media' => array('media', 'message'), 'password' => array('password', 'message')) as $input => $item) {
					$action = $cmd('action', $item[0]);
					if (is_object($action)) $send[] = array('input' => $input, 'id' => $action->getId(), 'option' => $item[1], 'skipEmpty' => ($input === 'password'), 'required' => ($input !== 'password'));
				}
				$start = $button('start', 'fas fa-play', __('Lecture', __FILE__), 'start');
				$stop = $button('stop', 'fas fa-stop', __('Arrêt', __FILE__), 'danger');
				if ($start !== null) $start += array('send' => $send, 'missing' => __('Choisir le player, le média et saisir l\'URL (ou le chemin de la photo)', __FILE__));
				// Arrêt : player et type de média seulement
				if ($stop !== null) $stop += array('send' => array_slice($send, 0, 2), 'missing' => __('Choisir le player et le média', __FILE__));
				$sections[] = $section('', array($receivers, $media, $url, $password, $buttons(array($start, $stop))));
				// Serveur AirMedia de la Freebox : interrupteur et mot de passe (envoyé à la validation, jamais affiché)
				$serverPassword = $message('server_password', __('Mot de passe', __FILE__), 'fas fa-key', __('Nouveau mot de passe', __FILE__), '', true);
				$server = $section(__('Serveur AirMedia de la Freebox', __FILE__), array($toggle('server_enabled', 'server_enabledOn', 'server_enabledOff', __('Serveur AirMedia', __FILE__), 'fas fa-broadcast-tower'), $serverPassword));
				if (!empty($server['items'])) $sections[] = $server;
				break;

			case 'freeplug':
				// En-tête : modèle en sous-titre, badge du rôle sur le réseau CPL (coordinateur, station)
				$role = $ref($cmd('info', 'net_role'));
				$head = array('icon' => 'fas fa-plug', 'title' => __('Freeplug', __FILE__), 'sub' => array(array('ref' => $ref($cmd('info', 'model')))), 'badge' => ($role !== null) ? array('parts' => array(array('ref' => $role)), 'color' => 'info', 'title' => __('Rôle sur le réseau CPL', __FILE__)) : null);
				$connected = array('1' => __('Connecté', __FILE__), '0' => __('Déconnecté', __FILE__));
				// Port Ethernet : état puis vitesse sur la même ligne (ex. "Connecté · 1000 Mb/s")
				$ethernet = $info('eth_port_status', __('Port Ethernet', __FILE__), 'fas fa-ethernet', array('map' => array('up' => __('Connecté', __FILE__), 'down' => __('Déconnecté', __FILE__), 'unknown' => __('Inconnu', __FILE__)), 'alert' => 'down'));
				$speed = $cmd('info', 'eth_speed');
				if ($ethernet !== null && is_object($speed)) $ethernet['parts'][] = array('ref' => $ref($speed), 'unit' => $speed->getUnite());
				// Débits : -1 quand la box ne les connaît pas (ligne masquée)
				$sections[] = $section('', array(
					$info('has_network', __('Réseau CPL', __FILE__), 'fas fa-network-wired', array('map' => $connected, 'alert' => '0')),
					$ethernet,
					$info('local', __('Branché sur la Freebox', __FILE__), 'fas fa-server', array('map' => $yesNo)),
					$info('rx_rate', __('Réception', __FILE__), 'fas fa-arrow-down icon_green', array('map' => array('-1' => '')), array('hideEmpty' => true)),
					$info('tx_rate', __('Émission', __FILE__), 'fas fa-arrow-up icon_blue', array('map' => array('-1' => '')), array('hideEmpty' => true)),
					$info('inactive', __('Inactif depuis', __FILE__), 'far fa-clock', array(), array('hideEmpty' => true)),
					$buttons(array($button('reset', 'fas fa-sync', __('Redémarrer', __FILE__), 'warning', __('Redémarrer le Freeplug ? Les appareils branchés dessus seront coupés pendant le redémarrage.', __FILE__)))),
				));
				break;

			case 'vpn_server':
				// Serveur VPN (lecture seule) : une ligne par serveur (état traduit, connexions), puis les utilisateurs connectés
				$total = $ref($cmd('info', 'connection_count', true));
				$head = array('icon' => 'fas fa-user-shield', 'title' => __('VPN Serveur', __FILE__), 'sub' => array(array('text' => __('Lecture seule', __FILE__))), 'badge' => ($total !== null) ? array('parts' => array(array('ref' => $total)), 'color' => 'info', 'title' => __('Connexions VPN', __FILE__)) : null);
				$serverState = array('stopped' => __('Arrêté', __FILE__), 'starting' => __('Démarrage', __FILE__), 'started' => __('Démarré', __FILE__), 'stopping' => __('Arrêt en cours', __FILE__), 'error' => __('Erreur', __FILE__));
				$servers = array();
				$stateCmds = array_filter($this->getCmd('info'), function ($_cmd) {
					return substr($_cmd->getLogicalId(), -6) == '_state';
				});
				usort($stateCmds, function ($a, $b) {
					return (int) $a->getOrder() - (int) $b->getOrder();
				});
				foreach ($stateCmds as $stateCmd) {
					$id = substr($stateCmd->getLogicalId(), 0, -6);
					$row = $info($stateCmd->getLogicalId(), Free_Refresh::vpnServerName($id), 'fas fa-shield-alt', array('map' => $serverState, 'alert' => 'error'));
					$connections = $cmd('info', $id . '_connections');
					// Connexions du serveur sur la même ligne (ex. "Démarré · 2")
					if ($row !== null && is_object($connections)) $row['parts'][] = array('ref' => $ref($connections), 'unit' => __('connexion(s)', __FILE__));
					$servers[] = $row;
				}
				$sections[] = $section(__('Serveurs', __FILE__), $servers);
				$sections[] = $section('', array(
					$list(__('Utilisateurs connectés', __FILE__), 'fas fa-users', array(array('ref' => $ref($cmd('info', 'users')), 'bold' => false)), array($total)),
				));
				break;

			case 'vpn_client':
				// Client VPN (lecture seule) : connexion de la box à un VPN externe ; codes de la box traduits
				$head = array('icon' => 'fas fa-cloud', 'title' => __('VPN Client', __FILE__), 'sub' => array(array('ref' => $ref($cmd('info', 'active_vpn_description', true)))), 'badge' => null);
				$sections[] = $section('', array(
					$info('enabled', __('Client VPN', __FILE__), 'fas fa-power-off', array('map' => array('1' => __('Activé', __FILE__), '0' => __('Désactivé', __FILE__)))),
					$info('state', __('Connexion', __FILE__), 'fas fa-plug', array('map' => array('waiting_wan' => __('En attente de la connexion Internet', __FILE__), 'going_up' => __('Connexion en cours', __FILE__), 'up' => __('Connecté', __FILE__), 'going_down' => __('Déconnexion en cours', __FILE__), 'down' => __('Déconnecté', __FILE__)), 'alert' => 'down')),
					$info('type', __('Type de VPN', __FILE__), 'fas fa-tag', array('map' => array('pptp' => 'PPTP', 'openvpn' => 'OpenVPN', 'wireguard' => 'WireGuard')), array('hideEmpty' => true)),
					$info('ip', __('Adresse IP VPN', __FILE__), 'fas fa-network-wired', array(), array('hideEmpty' => true)),
					$info('rate_down', __('Débit descendant', __FILE__), 'fas fa-arrow-down icon_green'),
					$info('rate_up', __('Débit montant', __FILE__), 'fas fa-arrow-up icon_blue'),
					$info('last_up', __('Dernière connexion', __FILE__), 'far fa-clock', array(), array('hideEmpty' => true)),
					$info('last_error', __('Dernière erreur', __FILE__), 'fas fa-exclamation-triangle icon_orange', array('map' => array(
						'none' => '',
						'internal' => __('Erreur interne', __FILE__),
						'authentication_failed' => __('Identifiants incorrects', __FILE__),
						'auth_failed' => __('Identifiants incorrects', __FILE__),
						'resolv_failed' => __('Nom du serveur introuvable', __FILE__),
						'connect_timeout' => __('Délai de connexion dépassé', __FILE__),
						'connect_failed' => __('Échec de la connexion', __FILE__),
						'setup_control_failed' => __('Échec de la négociation PPTP', __FILE__),
						'setup_call_failed' => __('Échec de la session PPTP', __FILE__),
						'protocol' => __('Erreur de protocole', __FILE__),
						'remote_terminated' => __('Connexion fermée par le serveur distant', __FILE__),
						'remote_disconnect' => __('Connexion fermée par le serveur distant', __FILE__),
					)), array('hideEmpty' => true)),
				));
				break;

			case 'player':
				// Télécommande : l'API du player n'a pas de touches (flèches, OK, menu) : chaînes (ouverture de "tv:?channel=N"), volume, mute, lecture (mediactrl), applications
				// En-tête : état de la lecture en sous-titre, badge Allumé / Veille
				$power = $ref($cmd('info', 'power_state'));
				// Sous-titre : état de la lecture (codes play / pause / stop), puis numéro et nom de la chaîne en cours (vides hors de la TV)
				$playback = array('play' => __('Lecture', __FILE__), 'pause' => __('Pause', __FILE__), 'stop' => __('Arrêt', __FILE__));
				$head = array('icon' => 'fas fa-tv', 'title' => __('Player TV', __FILE__), 'sub' => array_values(array_filter(array(
					($r = $ref($cmd('info', 'playback_state'))) ? array('ref' => $r, 'map' => $playback) : null,
					($r = $ref($cmd('info', 'channelNumber', true))) ? array('ref' => $r, 'map' => array('0' => ''), 'prefix' => __('Chaîne', __FILE__) . ' ') : null,
					($r = $ref($cmd('info', 'channelName'))) ? array('ref' => $r) : null,
				))), 'badge' => ($power !== null) ? array('parts' => array(array('ref' => $power)), 'colors' => array('running' => array(__('Allumé', __FILE__), 'success'), 'standby' => array(__('Veille', __FILE__), 'warning')), 'title' => __('État du player', __FILE__)) : null);
				// Touches des chaînes : commande action visible + son info d'état (même règle que les curseurs)
				$channel = $cmd('action', 'channel');
				$channelState = $cmd('info', 'channelNumber', true);
				$empty = array('empty' => true);
				// Touche + / - : valeur de l'info plus le pas, dans les limites de la commande (envoyée comme un curseur)
				$delta = function ($_action, $_state, $_step, $_icon, $_label) use ($ref, $empty) {
					if (!is_object($_action) || !is_object($_state)) return $empty;
					return array('id' => $_action->getId(), 'icon' => $_icon, 'label' => $_label, 'delta' => array('ref' => $ref($_state), 'step' => $_step, 'min' => (float) $_action->getConfiguration('minValue', 0), 'max' => (float) $_action->getConfiguration('maxValue', 100)));
				};
				// Chiffres : numéro de chaîne saisi, envoyé par OK ou 2 secondes après le dernier chiffre
				$digit = function ($_number) use ($channel, $empty) {
					return is_object($channel) ? array('digit' => (string) $_number, 'text' => (string) $_number) : $empty;
				};
				$muteOn = $cmd('action', 'muteOn');
				$muteOff = $cmd('action', 'muteOff');
				$muteState = $cmd('info', 'mute', true);
				$mute = (is_object($muteOn) && is_object($muteOff) && is_object($muteState)) ? array('icon' => 'fas fa-volume-mute', 'label' => __('Mute', __FILE__), 'ref' => $ref($muteState), 'on' => $muteOn->getId(), 'off' => $muteOff->getId()) : null;
				// Disponibilité du player en premier (sous l'en-tête)
				// Disponible sur le réseau et API disponible sur la même ligne ("Oui · API Oui"), API seule si l'info réseau est masquée
				$available = $info('reachable', __('Disponible sur le réseau', __FILE__), 'fas fa-wifi', array('map' => $yesNo));
				$apiInfo = $cmd('info', 'api_available');
				if ($available !== null && is_object($apiInfo)) {
					$available['parts'][] = array('ref' => $ref($apiInfo), 'map' => array('1' => 'API ' . $yesNo['1'], '0' => 'API ' . $yesNo['0']));
				} elseif ($available === null) {
					$available = $info('api_available', __('API disponible', __FILE__), 'fas fa-plug', array('map' => $yesNo));
				}
				$sections[] = $section('', array(
					$available,
					$info('last_time_reachable', __('Disponible depuis le', __FILE__), 'far fa-clock', array(), array('hideEmpty' => true)),
					$info('addr', __('Adresse IP', __FILE__), 'fas fa-network-wired', array(), array('hideEmpty' => true)),
				));
				// Télécommande : touches rondes sur fond sombre (section de style remote), dans l'ordre de la télécommande Freebox :
				// mute et power, écran, pavé numérique entre les capsules du volume et des chaînes, touches de couleur, croix de navigation, lecture
				// Touches de navigation (EN TEST) : commande "Touche télécommande" (Free_Remote), touches de la méthode active seulement
				// (HTTP si le code télécommande est saisi, sinon HID si le player a annoncé son adresse) ; touches de couleur : HTTP seulement
				$remoteKey = $cmd('action', 'remote_key');
				$http = preg_replace('/\D/', '', (string) $this->getConfiguration('player_remote_code', '')) !== '';
				$navigable = is_object($remoteKey) && ($http || $this->getConfiguration('player_HID', '') !== '');
				$all = Free_Remote::keys();
				$nav = function ($_code, $_icon, $_text = null) use ($remoteKey, $all, $http, $navigable, $empty) {
					$key = $all[$_code] ?? null;
					if (!$navigable || $key === null || ($http ? $key[4] : $key[0]) === null) return $empty;
					$entry = array('id' => $remoteKey->getId(), 'label' => $key[3], 'options' => array('select' => $_code));
					if ($_icon !== '') $entry['icon'] = $_icon;
					if ($_text !== null) $entry['text'] = $_text;
					return $entry;
				};
				// Touches de lecture : seulement les commandes de la liste "Contrôle player" (commande mediactrl), plusieurs icônes séparées par |
				$mediactrl = $cmd('action', 'mediactrl');
				$codes = is_object($mediactrl) ? array_map(function ($_entry) {
					return trim($_entry['value']);
				}, $listValue($mediactrl)) : array();
				$media = function ($_code, $_icon, $_label) use ($mediactrl, $codes, $empty) {
					return in_array($_code, $codes, true) ? array('id' => $mediactrl->getId(), 'icon' => $_icon, 'label' => $_label, 'options' => array('select' => $_code)) : $empty;
				};
				// Touche allumée (animée) quand l'info $_state vaut 1 (ex. CC : sous-titres actifs)
				$lit = function ($_key, $_state) use ($cmd, $ref) {
					$state = $ref($cmd('info', $_state, true));
					return (empty($_key['empty']) && $state !== null) ? $_key + array('state' => $state) : $_key;
				};
				// Rangée gardée si au moins une touche ; $_compact : cases vides retirées et une colonne par touche
				$keys = function ($_keys, $_cols, $_extra = array(), $_compact = false) {
					if ($_compact) $_keys = array_values(array_filter($_keys, function ($_key) {
						return empty($_key['empty']);
					}));
					$active = array_filter($_keys, function ($_key) {
						return empty($_key['empty']) && !isset($_key['caption']);
					});
					if (empty($active)) return null;
					return array_merge(array('type' => 'keys', 'cols' => $_compact ? count($_keys) : $_cols, 'keys' => $_keys), $_extra);
				};
				// Volume + / - (pas de 5) à gauche des chiffres, chaînes + / - à droite : capsules (+ en haut, nom au milieu, - en bas)
				$volUp = $delta($cmd('action', 'volume'), $cmd('info', 'volume', true), 5, 'fas fa-plus', __('Monter le volume', __FILE__));
				$volDown = $delta($cmd('action', 'volume'), $cmd('info', 'volume', true), -5, 'fas fa-minus', __('Baisser le volume', __FILE__));
				$chUp = $delta($channel, $channelState, 1, 'fas fa-plus', __('Chaîne suivante', __FILE__));
				$chDown = $delta($channel, $channelState, -1, 'fas fa-minus', __('Chaîne précédente', __FILE__));
				$caption = function ($_key, $_text) use ($empty) {
					return empty($_key['empty']) ? array('caption' => $_text) : $empty;
				};
				// Haut (top) ou bas (bottom) d'une capsule
				$cap = function ($_key, $_part) {
					return empty($_key['empty']) ? $_key + array('cap' => $_part) : $_key;
				};
				$muteKey = ($mute !== null) ? array('icon' => $mute['icon'], 'label' => $mute['label'], 'toggle' => array('ref' => $mute['ref'], 'on' => $mute['on'], 'off' => $mute['off'])) : $empty;
				// Écran : numéro et nom de la chaîne en cours, ou numéro en cours de saisie
				$screenParts = array_map(function ($_ref) {
					return array('ref' => $_ref, 'map' => array('0' => ''));
				}, array_values(array_filter(array($ref($channelState), $ref($cmd('info', 'channelName'))))));
				// Touche power : couleurs du bouton Arrêter (rouge), allumée et animée comme les sous-titres quand le player est allumé (power_state = running) ;
				// reste active quand le player n'est pas allumé (pour le rallumer)
				$powerKey = $nav('power', 'fas fa-power-off');
				if (empty($powerKey['empty'])) {
					$powerKey['keep'] = true;
					$powerKey['style'] = 'danger';
					if ($power !== null) $powerKey += array('state' => $power, 'stateValue' => 'running');
				}
				// Touche redémarrer à côté de la touche power (commande reboot, avec confirmation)
				$rebootCmd = $cmd('action', 'reboot');
				$rebootKey = is_object($rebootCmd) ? array('id' => $rebootCmd->getId(), 'icon' => 'fas fa-sync icon_orange', 'label' => __('Redémarrer', __FILE__), 'confirm' => __('Redémarrer le player ?', __FILE__)) : $empty;
				// Deux colonnes sur le Dashboard (widget plus large que haut) : à gauche power, écran, chiffres, touches de couleur et options de lecture ;
				// à droite navigation, Free, retour / menu / info, lecture et applications (première rangée de droite marquée newcol, ignorée sur mobile)
				$left = array_values(array_filter(array(
					$keys(array($muteKey, $powerKey, $rebootKey), 3, array(), true),
					$keys(array(
						$cap($volUp, 'top'),
						$digit(1),
						$digit(2),
						$digit(3),
						$cap($chUp, 'top'),
						$caption($volUp, 'VOL'),
						$digit(4),
						$digit(5),
						$digit(6),
						$caption($chUp, 'CH'),
						$cap($volDown, 'bottom'),
						$digit(7),
						$digit(8),
						$digit(9),
						$cap($chDown, 'bottom'),
						$empty,
						is_object($channel) ? array('back' => true, 'icon' => 'fas fa-backspace', 'label' => __('Effacer', __FILE__)) : $empty,
						$digit(0),
						is_object($channel) ? array('enter' => true, 'text' => 'OK', 'label' => __('Changer de chaîne', __FILE__)) : $empty,
						$empty,
					), 5, array('screen' => array('parts' => $screenParts), 'digits' => is_object($channel) ? array('id' => $channel->getId(), 'max' => (float) $channel->getConfiguration('maxValue', 3500), 'length' => 4, 'delay' => 2000) : null)),
					$keys(array($nav('red', 'fas fa-circle icon_red'), $nav('green', 'fas fa-circle icon_green'), $nav('yellow', 'fas fa-circle icon_yellow'), $nav('blue', 'fas fa-circle icon_blue')), 4),
					$keys(array(
						$media('record', 'fas fa-circle icon_red', __('Enregistrement', __FILE__)),
						$media('select_audio_track', 'fas fa-headphones', __('Piste audio', __FILE__)),
						$lit($media('select_srt_track', 'fas fa-closed-captioning', __('Sous-titres', __FILE__)), 'subtitle'),
						$media('select_stream', 'fas fa-sliders-h', __('Qualité du flux', __FILE__)),
					), 4, array(), true),
				)));
				$right = array_values(array_filter(array(
					$keys(array(
						$empty,
						$nav('up', 'fas fa-caret-up'),
						$empty,
						$nav('left', 'fas fa-caret-left'),
						$nav('ok', '', 'OK'),
						$nav('right', 'fas fa-caret-right'),
						$empty,
						$nav('down', 'fas fa-caret-down'),
						$empty,
					), 3, array('style' => 'dpad')),
					// Touche Free seule sur sa ligne, en grande capsule
					$keys(array($nav('free', '', 'Free')), 1, array('style' => 'free'), true),
					$keys(array($nav('back', 'fas fa-undo-alt'), $nav('menu', 'fas fa-bars'), $nav('info', 'fas fa-info')), 3, array(), true),
					$keys(array(
						$media('prev', 'fas fa-step-backward', __('Précédent', __FILE__)),
						$media('play_pause', 'fas fa-play|fas fa-pause', __('Lecture - Pause', __FILE__)),
						$media('next', 'fas fa-step-forward', __('Suivant', __FILE__)),
						$nav('rewind', 'fas fa-backward'),
						$media('stop', 'fas fa-stop', __('Stop', __FILE__)),
						$nav('forward', 'fas fa-forward'),
					), 3),
				)));
				if (!empty($left) && !empty($right)) $right[0]['newcol'] = true;
				$remote = $section('', array_merge($left, $right), array(), false, 'remote');
				// Player pas allumé (info power_state différente de running) : touches désactivées, sauf power
				if ($power !== null) $remote['off'] = array('ref' => $power, 'value' => 'running');
				$sections[] = $remote;
				// Application : "Freebox TV" au lieu du libellé de la commande ("Allumer la TV avec la dernière chaîne"), qui décrit l'action et pas l'application en cours
				$app = $select('app', 'package', __('Application', __FILE__), 'fas fa-th', __('-- Choisir --', __FILE__));
				if ($app !== null) {
					foreach ($app['list'] as $index => $entry) {
						if (trim($entry['value']) === 'app:fr.freebox.tv') $app['list'][$index]['label'] = __('Freebox TV', __FILE__);
					}
					// Applications trouvées au rafraîchissement (configuration player_apps) : ajoutées si absentes de la liste de la commande
					$values = array_map(function ($_entry) {
						return trim($_entry['value']);
					}, $app['list']);
					$apps = $this->getConfiguration('player_apps', array());
					foreach ((is_array($apps) ? $apps : array()) as $appPackage => $appLabel) {
						if (!in_array('app:' . $appPackage, $values, true)) $app['list'][] = array('value' => 'app:' . $appPackage, 'label' => $appLabel);
					}
					// Liste triée par ordre alphabétique des libellés affichés
					usort($app['list'], function ($_a, $_b) {
						return strnatcmp(Free_Refresh::player_apps_sortKey($_a['label']), Free_Refresh::player_apps_sortKey($_b['label']));
					});
				}
				// Volume : capsule VOL de la télécommande (pas de curseur en double)
				// Applications : liste déroulante sous la télécommande (pas de touches : gain de place)
				$sections[] = $section('', array($app));
				break;

			case 'disk':
				$head = array('icon' => 'fas fa-hdd', 'title' => __('Disques', __FILE__), 'sub' => array(), 'badge' => null);
				$disks = array();
				$partitions = array();
				$raids = array();
				$members = array();
				foreach ($this->getCmd('info') as $item) {
					if ($item->getIsVisible() != 1) continue;
					$id = (string) $item->getLogicalId();
					// Numéro de série entre crochets dans le nom de la commande
					$serial = preg_match('/\[(.*)\]/', $item->getName(), $match) ? $match[1] : '';
					if (preg_match('/^(.+)_(temp|spinning)$/', $id, $match)) {
						$disks[$match[1]]['label'] = __('Disque', __FILE__) . ' ' . (($serial !== '') ? $serial : $match[1]);
						$disks[$match[1]][$match[2]] = ($match[2] == 'temp') ? array('ref' => $ref($item), 'unit' => $item->getUnite()) : array('ref' => $ref($item), 'map' => array('1' => __('En rotation', __FILE__), '0' => __('À l\'arrêt', __FILE__)));
					} elseif (preg_match('/^(.+)_(state|sync_action|degraded)$/', $id, $match)) {
						$raids[$match[1]]['label'] = preg_match('/^Raid (.+) (state|sync_action|degraded)$/', $item->getName(), $name) ? $name[1] : $match[1];
						$raids[$match[1]][$match[2]] = array('ref' => $ref($item));
					} elseif (preg_match('/_role$/', $id)) {
						$members[] = array('type' => 'info', 'label' => trim(str_replace('État Rôle Disque', '', $item->getName())), 'icon' => 'fas fa-hdd', 'parts' => array(array('ref' => $ref($item))));
					} elseif ($item->getUnite() == '%') {
						// Partition : occupation en %, barre orange à 75 %, rouge à 90 %
						$partitions[] = array('type' => 'info', 'label' => $item->getName(), 'icon' => '', 'parts' => array(array('ref' => $ref($item), 'unit' => '%', 'round' => true)), 'bar' => array('rate' => false, 'max' => 100, 'warn' => 75, 'full' => 90));
					}
				}
				$diskItems = array();
				foreach ($disks as $disk) {
					$diskItems[] = array('type' => 'info', 'label' => $disk['label'], 'icon' => 'fas fa-hdd icon_blue', 'parts' => array_values(array_filter(array($disk['temp'] ?? null, $disk['spinning'] ?? null))));
				}
				$raidItems = array();
				foreach ($raids as $raid) {
					$parts = array();
					if (isset($raid['state'])) $parts[] = $raid['state'];
					if (isset($raid['sync_action'])) $parts[] = $raid['sync_action'] + array('map' => array('idle' => ''));
					if (isset($raid['degraded'])) $parts[] = $raid['degraded'] + array('map' => array('1' => __('Dégradé', __FILE__), '0' => __('OK', __FILE__)), 'alert' => '1');
					$raidItems[] = array('type' => 'info', 'label' => $raid['label'], 'icon' => 'fas fa-layer-group icon_blue', 'parts' => $parts);
				}
				$sections[] = $section(__('Disques', __FILE__), $diskItems);
				$sections[] = $section(__('Partitions', __FILE__), $partitions);
				$sections[] = $section(__('RAID', __FILE__), array_merge($raidItems, $members));
				break;

			case 'parental':
				$icon = (string) $this->getConfiguration('profile_icon', '');
				$head = array('icon' => ($icon === '') ? 'fas fa-child' : '', 'img' => $icon, 'title' => $this->getName(), 'sub' => array(array('text' => __('Contrôle parental', __FILE__))), 'badge' => null);
				// Choix de l'image du profil (commande "Icône du profil") : clic sur l'image de l'en-tête, images déjà téléchargées seulement (recherche du contrôle parental)
				$pickCmd = $cmd('action', 'profile_icon');
				if (is_object($pickCmd)) {
					$pick = array();
					foreach ($listValue($pickCmd) as $entry) {
						$file = sprintf('parental_profile_%02d_', (int) $entry['value']) . Free_CreateEq::CARD_STYLE . '_card.png';
						if (file_exists(__DIR__ . '/../../data/img/icons/' . $file)) {
							$pick[] = array('value' => trim($entry['value']), 'label' => $entry['label'], 'img' => 'plugins/Freebox_OS/data/img/icons/' . $file);
						}
					}
					if (!empty($pick)) $head['pick'] = array('id' => $pickCmd->getId(), 'label' => __('Changer l\'image du profil', __FILE__), 'list' => $pick);
				}
				$state = $ref($cmd('info', 'current_mode'));
				if ($state !== null) {
					$head['badge'] = array('parts' => array(array('ref' => $state)), 'colors' => array(
						'allowed' => array(__('Autorisé', __FILE__), 'success'),
						'denied' => array(__('Bloqué', __FILE__), 'danger'),
						'webonly' => array(__('Navigation web uniquement', __FILE__), 'warning'),
					));
				}
				// Durée choisie dans le widget (sans envoi), puis Autoriser / Bloquer : mode temporaire de cette durée, sans durée : mode permanent
				$duration = $select('tempDenied', null, __('Durée', __FILE__), 'fas fa-user-clock', __('Sans limite', __FILE__));
				// Grisés selon l'état : Autoriser si bloqué ou navigation web uniquement, Bloquer si autorisé ou navigation web uniquement
				$allowed = $button('allowed', 'fas fa-user-check', __('Autoriser', __FILE__), 'start', null, array('ref' => $state, 'values' => array('denied', 'webonly')));
				$denied = $button('denied', 'fas fa-user-lock', __('Bloquer', __FILE__), 'block', null, array('ref' => $state, 'values' => array('allowed', 'webonly')));
				if ($duration !== null) {
					$duration['local'] = 'duration';
					if ($allowed !== null) $allowed['temp'] = array('id' => $duration['id'], 'input' => 'duration', 'mode' => 'allowed');
					if ($denied !== null) $denied['temp'] = array('id' => $duration['id'], 'input' => 'duration', 'mode' => 'denied');
				}
				// Bouton "Pauses planifiées" : fenêtre des pauses du profil (desktop/modal/planning.parental.php), lecture seule pour les non-administrateurs
				$planning = array('icon' => 'fas fa-calendar-alt', 'style' => 'planning', 'label' => __('Pauses planifiées', __FILE__), 'modal' => 'planning.parental&id=' . $this->getId(), 'width' => 780, 'height' => 720);
				$sections[] = $section(__('Accès', __FILE__), array($duration, $buttons(array($allowed, $denied))), array($planning));
				// Chrono de l'autorisation / du blocage temporaire (commande masquée, affichée seulement pendant le mode temporaire)
				$until = $cmd('info', 'override_until', true);
				if (is_object($until)) {
					$sections[count($sections) - 1]['items'][] = array('type' => 'info', 'label' => __('Temps restant', __FILE__), 'icon' => 'fas fa-hourglass-half', 'parts' => array(array('ref' => $ref($until), 'countdown' => true)), 'hideEmpty' => true);
				}
				// Texte de la Freebox quand la liste est vide : ligne ignorée
				$sections[] = $section('', array(
					$list(__('Appareils', __FILE__), 'fas fa-laptop', array(array('ref' => $ref($cmd('info', 'macs')), 'bold' => false)), null, null, array('Aucun appareil associé au profil', __('Aucun appareil associé au profil', __FILE__))),
					$list(__('Vacances', __FILE__), 'fas fa-umbrella-beach', array(array('ref' => $ref($cmd('info', 'cdayranges')), 'bold' => false)), null, null, array('Aucune période de vacances associée au profil', __('Aucune période de vacances associée au profil', __FILE__))),
					$list(__('Pauses planifiées', __FILE__), 'fas fa-calendar-alt', array(array('ref' => $ref($cmd('info', 'rules')), 'bold' => false, 'flag' => array('off' => array_values(array_unique(array(' - désactivée', ' - ' . __('désactivée', __FILE__)))), 'iconOff' => 'fas fa-times icon_red', 'iconOn' => 'fas fa-check fbx-ok'))), null, null, array('Aucune pause planifiée', __('Aucune pause planifiée', __FILE__))),
				));
				break;

			case 'VM':
				// En-tête : nom de la VM, système d'exploitation, état (badge)
				$head = array('icon' => 'fas fa-cube', 'title' => $this->getName(), 'sub' => array(array('ref' => $ref($cmd('info', 'os')))), 'badge' => null);
				$state = $ref($cmd('info', 'status', true));
				if ($state !== null) {
					$head['badge'] = array('parts' => array(array('ref' => $state)), 'colors' => array(
						'running' => array(__('En marche', __FILE__), 'success'),
						'stopped' => array(__('Arrêtée', __FILE__), 'danger'),
						'starting' => array(__('Démarrage', __FILE__), 'warning'),
						'stopping' => array(__('Arrêt en cours', __FILE__), 'warning'),
					));
				}
				$sections[] = $section('', array(
					$info('vcpus', __('CPU(s)', __FILE__), 'fas fa-microchip'),
					$info('memory', __('Mémoire', __FILE__), 'fas fa-memory'),
					$info('disk_type', __('Type de disque', __FILE__), 'fas fa-hdd', array(), array('hideEmpty' => true)),
					$info('enable_screen', __('Écran virtuel', __FILE__), 'fas fa-desktop', array('map' => $yesNo)),
					$info('mac', __('Mac', __FILE__), 'fas fa-ethernet', array('upper' => true), array('hideEmpty' => true)),
					$info('ipv4', __('Adresse IP', __FILE__), 'fas fa-network-wired', array(), array('hideEmpty' => true)),
					$info('cloudinit_hostname', __('Nom d\'hôte', __FILE__), 'fas fa-tag', array(), array('hideEmpty' => true)),
				));
				// Ressources de la box pour les VM (communes à toutes les VM) : "utilisé / total", sans barre
				$resources = array();
				foreach (array(array('used_memory', 'total_memory', __('Mémoire', __FILE__), 'fas fa-memory'), array('used_cpus', 'total_cpus', __('vCPU', __FILE__), 'fas fa-microchip')) as $item) {
					$used = $cmd('info', $item[0]);
					$total = $cmd('info', $item[1], true);
					if (!is_object($used) || !is_object($total)) continue;
					$resources[] = array('type' => 'info', 'label' => $item[2], 'icon' => $item[3], 'sep' => ' / ', 'parts' => array(array('ref' => $ref($used)), array('ref' => $ref($total), 'unit' => $total->getUnite())));
				}
				if (!empty($resources)) $sections[] = $section(__("Ressources de la box (toutes les VM)", __FILE__), $resources);
				// Ports USB : texte de la box quand aucun port n'est connecté ignoré
				$sections[] = $section('', array(
					$list(__('Ports USB', __FILE__), 'fab fa-usb', array(array('ref' => $ref($cmd('info', 'bind_usb_ports')), 'bold' => false)), null, null, array('Aucun port USB de connecté', __('Aucun port USB de connecté', __FILE__))),
				));
				$sections[] = $section('', array(
					$buttons(array(
						// Grisés selon l'état : Démarrer si arrêtée, Arrêter (propre, ACPI) si en marche
						$button('start', 'fas fa-play', __('Démarrer', __FILE__), 'start', null, array('ref' => $state, 'values' => array('stopped'))),
						$button('powerbutton', 'fas fa-power-off', __('Arrêter', __FILE__), 'danger', __('Arrêter proprement la VM ? Le système de la VM va s\'arrêter lui-même.', __FILE__), array('ref' => $state, 'values' => array('running'))),
					)),
					// Actions immédiates sans arrêt propre du système (API : reset et stop "without any safety") : Redémarrer si en marche,
					// Forcer l'arrêt si en marche ou bloquée pendant l'arrêt (stopping)
					$buttons(array(
						$button('restart', 'fas fa-sync', __('Redémarrer', __FILE__), 'warning', __('Redémarrer la VM ? Le redémarrage est immédiat, sans arrêt propre du système de la VM : risque de perte de données.', __FILE__), array('ref' => $state, 'values' => array('running'))),
						$button('stop', 'fas fa-stop', __('Forcer l\'arrêt', __FILE__), 'danger', __('Forcer l\'arrêt de la VM ? C\'est l\'équivalent d\'une coupure de courant : risque de perte de données.', __FILE__), array('ref' => $state, 'values' => array('running', 'stopping'))),
					)),
				));
				break;
		}
		return array(
			'head' => $head,
			// Parties sans élément masquées
			'sections' => array_values(array_filter($sections, function ($_section) {
				return !empty($_section['items']);
			})),
			// Boutons réservés aux administrateurs ; VM : option de l'équipement pour les autoriser aux autres utilisateurs
			'admin' => (isConnect('admin') || ($_key == 'VM' && $this->getConfiguration('vmUserControl', 0) == 1)) ? 1 : 0,
			'txt' => array(
				'readOnly' => __('Réservé aux administrateurs', __FILE__),
				'showSecret' => __('Afficher le nom complet', __FILE__),
				'hideSecret' => __('Masquer le nom', __FILE__),
			),
		);
	}

	public function toHtml($_version = 'dashboard')
	{
		// Widget dédié sur le Dashboard et le mobile, s'il est activé sur l'équipement (option "Template de widget", la même que dans la configuration avancée du core : display widgetTmpl)
		// Profils du contrôle parental, VM, players et Freeplug : un équipement par profil / VM / player / Freeplug (logicalId "parental_<id>" / "VM_<id>" / "player_<id>" / id du Freeplug), même widget pour tous
		$logicalId = in_array($this->getConfiguration('type'), array('parental', 'VM', 'player', 'freeplug'), true) ? $this->getConfiguration('type') : $this->getLogicalId();
		if (!in_array($logicalId, array('management', 'netshare', 'system', 'phone', 'downloads', 'connexion', 'wifi', 'LCD', 'disk', 'parental', 'VM', 'network', 'networkwifiguest', 'airmedia', 'player', 'freeplug', 'vpn_server', 'vpn_client'), true) || $this->getDisplay('widgetTmpl', 1) != 1 || !in_array(jeedom::versionAlias($_version), array('dashboard', 'mobile'), true)) {
			return parent::toHtml($_version);
		}
		$replace = $this->preToHtml($_version);
		if (!is_array($replace)) {
			return $replace;
		}
		// Version du style commun (date du fichier) : le navigateur charge le nouveau desktop/css/Freebox_OS.css après une mise à jour au lieu de garder l'ancien en cache
		$replace['#fbx_css_v#'] = (int) @filemtime(__DIR__ . '/../../desktop/css/Freebox_OS.css');
		$replace['#fbx_remote_css_v#'] = (int) @filemtime(__DIR__ . '/../../desktop/css/Freebox_OS_remote.css'); // télécommande du player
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

		// Appareils connectés (réseau local et Wifi invité) : appareils visibles regroupés par catégorie, dans l'ordre des commandes (Free_Refresh::sortNetworkCmds)
		if ($logicalId == 'network' || $logicalId == 'networkwifiguest') {
			$typesInfo = Free_Refresh::networkTypesInfo();
			$showIpv4 = $this->getConfiguration('IPV4', 1) != 0;
			$showIpv6 = $this->getConfiguration('IPV6', 1) != 0;
			$cmds = $this->getCmd('info');
			usort($cmds, function ($a, $b) {
				return (int) $a->getOrder() - (int) $b->getOrder();
			});
			// Option "Afficher uniquement les connectés" : appareils déconnectés masqués (commande non visible), comptés dans le total de leur catégorie
			$onlyActive = $this->getConfiguration('UpdateVisible') == true;
			$groups = array();
			foreach ($cmds as $cmd) {
				if ($cmd->getSubType() != 'binary' || ($cmd->getIsVisible() != 1 && !$onlyActive)) continue;
				$category = (string) $cmd->getConfiguration('host_category', '');
				if (!isset($groups[$category])) {
					$groups[$category] = array('hidden' => 0, 'cat' => $category, 'name' => ($category === '') ? __('Sans catégorie', __FILE__) : ($typesInfo['categories'][$category]['name'] ?? $category), 'icon' => $typesInfo['categories'][$category]['icon'] ?? 'fas fa-sitemap', 'devices' => array());
				}
				if ($cmd->getIsVisible() != 1) {
					$groups[$category]['hidden']++;
					continue;
				}
				$groups[$category]['devices'][] = array(
					'id' => $cmd->getId(),
					'name' => $cmd->getName(),
					'type' => (string) $cmd->getConfiguration('host_type', ''),
					'ipv4' => $showIpv4 ? (string) $cmd->getConfiguration('IPV4', '') : '',
					'ipv6' => $showIpv6 ? (string) $cmd->getConfiguration('IPV6', '') : '',
					'on' => ($cmd->execCmd() == 1) ? 1 : 0,
				);
			}
			$search = $visibleCmd('action', 'search');
			$data = array(
				// Catégories sans appareil affiché retirées
				'groups' => array_values(array_filter($groups, function ($_group) {
					return !empty($_group['devices']);
				})),
				'search' => is_object($search) ? array('id' => $search->getId(), 'label' => $search->getName()) : null,
				'admin' => isConnect('admin') ? 1 : 0,
				'txt' => array(
					'on' => __('Connecté', __FILE__),
					'off' => __('Déconnecté', __FILE__),
					'empty' => __('Aucun appareil à afficher', __FILE__),
					'searchStarted' => __('Recherche des nouveaux appareils lancée : le widget sera mis à jour à la fin de la recherche', __FILE__),
					'readOnly' => __('Réservé aux administrateurs', __FILE__),
				),
			);
			// Largeur automatique de Jeedom trop étroite : 6 tuiles par ligne
			if ($replace['#width#'] == '230px') {
				$replace['#width#'] = '440px';
			}
			$replace['#net_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'eqLogic_network', 'Freebox_OS')));
		}

		// Widget universel (template "eqLogic_freebox") : Système, Téléphone, Téléchargements, Freebox débits, Wifi, Afficheur LCD, Disques, Contrôle parental, VM, Air Média, Player TV, Freeplug, Serveur VPN, Client VPN
		if (in_array($logicalId, array('system', 'phone', 'downloads', 'connexion', 'wifi', 'LCD', 'disk', 'parental', 'VM', 'airmedia', 'player', 'freeplug', 'vpn_server', 'vpn_client'), true)) {
			$data = $this->widgetDescription($logicalId, jeedom::versionAlias($_version));
			$replace['#fbx_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'eqLogic_freebox', 'Freebox_OS')));
		}

		// Partages réseau, regroupés comme dans Freebox OS (Partages Windows, Partages Mac, FTP) : un interrupteur par réglage (commande info + commandes Activer / Désactiver)
		if ($logicalId == 'netshare') {
			$switches = array();
			$active = 0;
			$shares = 0;
			foreach (
				array(
					'file_share_enabled' => array('windows', true, 'fas fa-folder-open', __('Partage de fichiers', __FILE__)),
					'print_share_enabled' => array('windows', true, 'fas fa-print', __('Partage d\'imprimante', __FILE__)),
					'smbv2_enabled' => array('windows', false, 'fab fa-creative-commons-share', __('SMB2 - SMB3', __FILE__)),
					'logon_enabled' => array('windows', false, 'fas fa-key', __('Authentification', __FILE__)),
					'mac_share_enabled' => array('mac', true, 'fas fa-folder-open', __('Partage de fichiers', __FILE__)),
					'guest_allow' => array('mac', false, 'fab fa-slideshare', __('Accès invité', __FILE__)),
					'FTP_enabled' => array('ftp', true, 'fas fa-handshake', __('Serveur FTP', __FILE__)),
					'tftp_enabled' => array('tftp', true, 'fas fa-server', __('Serveur TFTP', __FILE__)),
				) as $option => $item
			) {
				$state = $this->getCmd('info', $option);
				$on = $visibleCmd('action', $option . 'On');
				$off = $visibleCmd('action', $option . 'Off');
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
			foreach (
				array(
					'windows' => array('workgroup' => __('Groupe de travail', __FILE__), 'logon_user' => __('Utilisateur', __FILE__)),
					'mac' => array('login_name' => __('Utilisateur', __FILE__)),
				) as $group => $infos
			) {
				// Toutes les infos du groupe sur une seule ligne
				$parts = array();
				foreach ($infos as $info => $label) {
					$cmd = $visibleCmd('info', $info);
					$value = is_object($cmd) ? trim((string) $cmd->execCmd()) : '';
					if ($value !== '') {
						// Info historisée : clic sur la valeur = fenêtre Historique du core (Dashboard)
						$parts[] = $esc($label) . ' : ' . (($cmd->getIsHistorized() == 1) ? '<span class="history cursor" data-cmd_id="' . $cmd->getId() . '">' . $esc($value) . '</span>' : $esc($value));
					}
				}
				$replace['#share_' . $group . '#'] = empty($parts) ? '' : '<span class="fbxS-muted">' . implode(' · ', $parts) . '</span>';
			}
			// Partages actifs / partages (en-tête)
			$replace['#share_badge#'] = $esc($active . ' / ' . $shares);
			foreach (
				array(
					'title' => __('Partages réseau', __FILE__),
					'badge' => __('Partages actifs', __FILE__),
					'windows' => __('Partages Windows', __FILE__),
					'mac' => __('Partages Mac', __FILE__),
					'finder' => __('Icône finder', __FILE__),
					'ftp' => __('FTP', __FILE__),
					'tftp' => __('TFTP', __FILE__),
				) as $key => $text
			) {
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
			return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'eqLogic_netshare', 'Freebox_OS')));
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
		// Liste "valeur|libellé;valeur|libellé" d'une commande select, sans l'option vide "-- Choisir --"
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

		// Appareils : liste de la commande "Sélection appareil connecté", complétée par les commandes des équipements réseau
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
				// Pas encore de liste (ancien format) : profils retrouvés par leur nom ("control_parental", noms séparés par des virgules)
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

		// Options DHCP : état (info binaire) et commandes On / Off
		$dhcp = array();
		foreach (
			array(
				'sticky_assign' => __('Assignation IP fixe par machine', __FILE__),
				'always_broadcast' => __('Forcer la réponse en broadcast', __FILE__),
				'ignore_out_of_range_hint' => __('Ignorer les requêtes hors de la plage', __FILE__),
			) as $option => $label
		) {
			$state = $cmdId('info', $option);
			$on = is_object($visibleCmd('action', $option . 'On')) ? $cmdId('action', $option . 'On') : '';
			$off = is_object($visibleCmd('action', $option . 'Off')) ? $cmdId('action', $option . 'Off') : '';
			if ($state !== '' && $on !== '' && $off !== '') {
				$dhcp[] = array('state' => $state, 'on' => $on, 'off' => $off, 'value' => ($cmdValue($option) == 1) ? 1 : 0, 'label' => $label);
			}
		}
		// Redirections de ports : pas sur le widget (fenêtre "Outils réseau" d'un appareil, ou commandes "Activer / Désactiver redirection de port" en scénario)
		// Connexions entrantes : un interrupteur par service (commandes "Activer / Désactiver connexion entrante" visibles, valeur = id)
		$incoming = null;
		$incomingOn = $visibleCmd('action', 'incoming_on');
		$incomingOff = $visibleCmd('action', 'incoming_off');
		if (is_object($incomingOn) && is_object($incomingOff)) {
			$incomingStates = Free_Refresh::switchStates($this, 'incoming'); // états relus sur la box (Free_Refresh::refresh_management_incoming)
			// modal : fenêtre "Connexions entrantes" du Dashboard (desktop/modal/incoming.php) ; list : interrupteurs du mobile
			$incoming = array('on' => $incomingOn->getId(), 'off' => $incomingOff->getId(), 'modal' => 'incoming&id=' . $this->getId(), 'list' => array());
			foreach ($selectList('incoming_on') as $item) {
				$incoming['list'][] = array('id' => $item['v'], 'label' => $item['l'], 'value' => (is_array($incomingStates) && !empty($incomingStates[$item['v']])) ? 1 : 0);
			}
		}
		// Firewall IPv6 (commande "État Firewall IPv6" visible et déjà lue) : 1 actif, 0 inactif, sinon null
		$firewallCmd = $visibleCmd('info', 'ipv6_firewall');
		$firewallValue = is_object($firewallCmd) ? $firewallCmd->execCmd() : null;
		$firewallState = ($firewallValue === null || $firewallValue === '') ? null : (($firewallValue == 1) ? 1 : 0);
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
			'incoming' => $incoming,
			// Fenêtre "Trafic des appareils" du Dashboard (desktop/modal/traffic.php)
			'traffic' => array('modal' => 'traffic&id=' . $this->getId()),
			// Fenêtre "Réseau local" du Dashboard (desktop/modal/lan.php) : mode réseau, adresse IP de la box (masquée), domaine local, noms
			'lan' => array('modal' => 'lan&id=' . $this->getId()),
			// Fenêtre "Configuration IPv6" du Dashboard (desktop/modal/ipv6.php) : firewall, délégation de préfixe, DHCPv6 et DNS IPv6
			// firewall : état de la commande "État Firewall IPv6" affiché au-dessus du bouton (null : commande masquée, absente ou pas encore lue)
			'ipv6' => array('modal' => 'ipv6&id=' . $this->getId(), 'firewall' => $firewallState, 'firewallCmd' => is_object($firewallCmd) ? $firewallCmd->getId() : ''),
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
				'noIncoming' => __('Aucune connexion entrante', __FILE__),
				'incomingOpen' => __('Voir et modifier les connexions entrantes', __FILE__),
				'incomingTitle' => __('Connexions entrantes', __FILE__),
				'trafficOpen' => __('Voir le trafic des appareils', __FILE__),
				'trafficTitle' => __('Trafic des appareils', __FILE__),
				'lanOpen' => __('Voir la configuration du réseau local', __FILE__),
				'lanTitle' => __('Réseau local / Mode réseau', __FILE__),
				'ipv6Open' => __('Voir et modifier la configuration IPv6', __FILE__),
				'ipv6Title' => __('Connexion Internet / Configuration IPv6', __FILE__),
				'firewall' => __('Firewall IPv6', __FILE__),
				'firewallOn' => __('Actif', __FILE__),
				'firewallOff' => __('Inactif', __FILE__),
			),
		);
		$range = is_object($visibleCmd('info', 'ip_range_start')) ? $cmdValue('ip_range_start') : '';
		// Infos de l'en-tête : une ligne chacune (plage DHCP, passerelle) ; la valeur ne se coupe jamais (passe sous le libellé si besoin)
		// Info historisée : clic sur la valeur = fenêtre Historique du core (Dashboard)
		$history = function ($_cmd) {
			return (is_object($_cmd) && $_cmd->getIsHistorized() == 1) ? ' history cursor" data-cmd_id="' . $_cmd->getId() : '';
		};
		$lines = array();
		if ($range != '') {
			$lines[__('Plage DHCP', __FILE__)] = array($range . ' – ' . $cmdValue('ip_range_end'), $visibleCmd('info', 'ip_range_start'));
		}
		if (is_object($visibleCmd('info', 'gateway')) && $cmdValue('gateway') != '') {
			$lines[__('Passerelle', __FILE__)] = array($cmdValue('gateway'), $visibleCmd('info', 'gateway'));
		}
		// Firewall IPv6 : Actif / Inactif dans l'en-tête du mobile seulement (Dashboard : section "Configuration IPv6", au-dessus du bouton)
		if (jeedom::versionAlias($_version) == 'mobile' && $firewallState !== null) {
			$lines[__('Firewall IPv6', __FILE__)] = array(($cmdValue('ipv6_firewall') == 1) ? __('Actif', __FILE__) : __('Inactif', __FILE__), $firewallCmd);
		}
		$replace['#mgt_sub#'] = '';
		foreach ($lines as $label => $line) {
			$replace['#mgt_sub#'] .= '<span class="fbxM-muted">' . $esc($label) . ' : <span class="fbxM-value' . $history($line[1]) . '">' . $esc($line[0]) . '</span></span>';
		}
		$replace['#mgt_badge#'] = is_object($leasesCmd) ? '<span class="label label-info' . $history($leasesCmd) . '">' . $esc(sprintf(__('%d IP fixes', __FILE__), ($leases === '') ? 0 : count(explode('|', $leases)))) . '</span>' : '';
		foreach (
			array(
				'title' => __('Gestion réseau', __FILE__),
				'device' => __('Appareil', __FILE__),
				'search' => __('Rechercher : nom, adresse MAC ou IP', __FILE__),
				'action' => __('Action', __FILE__),
				'apply' => __('Appliquer', __FILE__),
				'dhcp' => __('Options DHCP', __FILE__),
				'incoming' => __('Connexions entrantes', __FILE__),
				'traffic' => __('Trafic des appareils', __FILE__),
				'lan' => __('Réseau local', __FILE__),
				'ipv6' => __('Configuration IPv6', __FILE__),
			) as $key => $text
		) {
			$replace['#txt_' . $key . '#'] = $esc($text);
		}
		// Pas de # dans les valeurs : template_replace remplacerait ce qui ressemble à une clé
		$replace['#mgt_data#'] = $esc(str_replace('#', '\\u0023', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
		return $this->postToHtml($_version, template_replace($replace, getTemplate('core', jeedom::versionAlias($_version), 'eqLogic_management', 'Freebox_OS')));
	}

	public function preSave()
	{
		switch ($this->getLogicalId()) {
			case 'network':
			case 'networkwifiguest':
				// Ancienne valeur de "Afficher uniquement les connectés" (comparée dans postAjax), gardée si l'équipement est enregistré plusieurs fois avant
				if ($this->_oldUpdateVisible === null) {
					$old = self::byId($this->getId());
					$this->_oldUpdateVisible = is_object($old) ? (bool) $old->getConfiguration('UpdateVisible') : null;
				}
				break;
		}
	}

	public function postSave()
	{
		if ($this->getConfiguration('eq_group') === 'tiles') {
			if ($this->getConfiguration('type') === 'alarm_control') {
				Free_API::log('Freebox_OS', 'debug', '──────────▶︎ :fg-warning: ' . (__('SAUVEGARDE : Mise à jour des paramétrages spécifiques pour Homebridge', __FILE__))  . ' ::/fg: ' . $this->getName() . '/' . $this->getConfiguration('type'));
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
								Free_API::log('Freebox_OS', 'debug', '| ───▶︎ ' . (__('Mode', __FILE__)) . ' : ' . $_home_config_eq . '(' . (__('Commande', __FILE__))  . ' : ' . $Cmd->getName() . ')');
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

		// Rafraîchissement après enregistrement (équipement désactivé : RefreshInformation ne le met pas à jour), sauf tiles gérés par le cron global
		// et sauf équipement sans commande info (premier enregistrement à la création : commandes pas encore créées, appel API inutile)
		if (count($this->getCmd('info')) > 0 && !(($this->getConfiguration('eq_group') == 'nodes' || $this->getConfiguration('eq_group') == 'tiles') && (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') == 'OK' && config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == 1))) {
			Free_Refresh::RefreshInformation($this->getId());
			Free_API::log('Freebox_OS', 'debug', '───────────────────────────────────────────');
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

	// Après l'enregistrement depuis la page de l'équipement : appelé par le core une fois les commandes de la page enregistrées
	// (dans postSave, la visibilité des commandes serait remplacée par les cases "Afficher" chargées avec la page)
	public function postAjax()
	{
		// Équipements réseau : option "Afficher uniquement les connectés" modifiée
		$updateVisible = (bool) $this->getConfiguration('UpdateVisible');
		if (($this->getLogicalId() == 'network' || $this->getLogicalId() == 'networkwifiguest') && $this->_oldUpdateVisible !== null && $this->_oldUpdateVisible !== $updateVisible) {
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
			Free_API::log('Freebox_OS', 'debug', '───▶︎ ' . __('Afficher uniquement les connectés', __FILE__) . ' : ' . ($updateVisible ? __('actif', __FILE__) : __('non actif', __FILE__)) . ' - ' . __('commandes modifiées', __FILE__) . ' : ' . $changed);
		}
		$this->_oldUpdateVisible = null;
		// Widget redessiné : cache du widget vidé (commandes enregistrées en direct avec save(true)) puis affichage rafraîchi,
		// options de l'équipement (Template de widget, affichage IP, Afficher uniquement les connectés...) prises en compte sans recharger la page
		$this->emptyCacheWidget();
		$this->refreshWidget();
	}

	public function preUpdate()
	{
		if (!$this->getIsEnable()) return;
		if (config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS') == 1 && $this->getConfiguration('eq_group') == 'tiles') {
			Free_API::log('Freebox_OS', 'debug', '| ───▶︎ CRON : ' . (__('Pas de vérification car Cron global tiles actif', __FILE__)));
		} else {
			if ($this->getConfiguration('autorefresh') == '') {
				Free_API::log('Freebox_OS', 'error', '[CRITICAL] CRON : ' . (__('Le temps de rafraîchissement est vide pour l\'équipement', __FILE__)) . ' : ' . $this->getName() . ' ' . $this->getConfiguration('autorefresh'));
				throw new Exception(__('Le champ "Temps de rafraîchissement (cron)" ne peut être vide', __FILE__) . ' : ' . $this->getName());
			}
		}
	}

	public function postUpdate() {}

	public function preRemove() {}

	public function postRemove() {}
	public static function getConfigForCommunity()
	{
		$box = "Box [" . config::byKey('TYPE_FREEBOX', 'Freebox_OS') . '] ; Box_name [' . config::byKey('TYPE_FREEBOX_NAME', 'Freebox_OS') . ']';
		$box_Firmware = "Firmware [" . config::byKey('TYPE_FIRMWARE', 'Freebox_OS') . ']';
		$box_mode = (__('Mode Réseau', __FILE__)) . ' [' . config::byKey('TYPE_FREEBOX_MODE', 'Freebox_OS') . ']';
		$IP = "IP Box [" . config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS') . ']';
		$HTTPS = "HTTPS [" . (Free_API::isHttps() ? 'OK' : 'NOK') . ']';
		$ligne1 = $box . ' ; ' . $box_Firmware . ' ; ' . $box_mode . ' ; ' . $IP . ' ; ' . $HTTPS;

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

		// Niveau de log du plugin (Logs et surveillance) : niveau effectif, "défaut" si le plugin suit le niveau général de Jeedom
		$logConfig = config::byKey('log::level::Freebox_OS');
		$logDefault = is_array($logConfig) && !empty($logConfig['default']);
		$ligne5 = (__('Niveau log', __FILE__)) . ' [' . log::convertLogLevel(log::getLogLevel('Freebox_OS')) . ($logDefault ? ' - ' . __('défaut', __FILE__) : '') . ']';

		// Droits de l'application (FREEBOX_RIGHTS, lus à l'appairage et à chaque session)
		$rights = Free_API::rightsText();
		$ligne6 = (__('Droits', __FILE__)) . ' [' . (($rights !== '') ? $rights : __('non vérifiés', __FILE__)) . ']';

		$FreeboxInfo = '<br>```<br>' . $ligne1 . '<br>' . $ligne2 . '<br>' . $ligne3 . '<br>' . $ligne4 . '<br>' . $ligne5 . '<br>' . $ligne6 . '<br>```	';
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
	public static function FreeboxAPI($type_Log = 'info', $checkBox = true)
	{
		Free_API::log('Freebox_OS', $type_Log, '┌── :fg-success: ' . (__('Check Version API de la Freebox', __FILE__)) . ' :/fg:──');
		Free_API::log('Freebox_OS', $type_Log, '|:fg-warning: ' . (__('Il est possible d\'avoir le message suivant dans les messages : API NON COMPATIBLE : Version d\'API inconnue', __FILE__)) . ' :/fg:');
		$Free_API = new Free_API();
		// Réponse brute non écrite dans le log : identifiant unique de la box (uid), domaine et port de l'accès à distance
		$result = $Free_API->universal_get('universalAPI', null, null, 'api_version', true, false, true);
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Nom du type de Box', __FILE__)) . ' ::/fg: ' . ($result['box_model_name'] ?? ''));
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ API URL ::/fg: ' . ($result['api_base_url'] ?? ''));
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Modele de la Box', __FILE__)) . ' ::/fg: ' . ($result['box_model'] ?? ''));
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Type de box', __FILE__)) . ' ::/fg: ' . ($result['device_type'] ?? ''));
		// Données sensibles : seulement OK / NOK (en couleur)
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Https disponible', __FILE__)) . ' ::/fg: ' . Free_API::okNok(!empty($result['https_available'])));
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ Port https ::/fg: ' . Free_API::okNok(!empty($result['https_port'])));
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ API domaine ::/fg: ' . Free_API::okNok(!empty($result['api_domain'])));
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ API version ::/fg: ' . ($result['api_version'] ?? ''));
		self::saveRemoteAccess($result);
		$API_version = 'v'  . $result['api_version'];
		$API_version = strstr($API_version, '.', true);
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Version actuelle dans la base', __FILE__)) . ' ::/fg: ' . config::byKey('FREEBOX_API', 'Freebox_OS'));
		config::save('FREEBOX_API', $API_version, 'Freebox_OS');
		Free_API::log('Freebox_OS', $type_Log, '| :fg-info:───▶︎ ' . (__('Mise à jour de Version dans la base', __FILE__)) . ' ::/fg: ' . config::byKey('FREEBOX_API', 'Freebox_OS'));
		Free_API::log('Freebox_OS', $type_Log, '└────────────────────');
		// $checkBox = false : l'appelant (scan complet) vérifie lui-même la compatibilité de la box
		if ($checkBox) {
			Free_CreateEq::createEq('box', true, 'Debug');
		}
		return $API_version;
	}
	public static function updateLogicalID($eq_version, $_search = array())
	{
		$eqLogics = eqLogic::byType('Freebox_OS');
		$logicalinfo = Freebox_OS::getlogicalinfo();
		// Scans demandés dans Freebox_OS_updateConfig (install.php) : les équipements de ces groupes gardent leur version jusqu'au scan
		// (AddEqLogic écrit alors la nouvelle version) et un seul message par scan est ajouté
		$scans = array(
			'standard' => array('groups' => array('system'), 'message' => __('Équipements standards : relancer le scan des équipements standards pour créer les nouvelles commandes et mettre à jour les équipements', __FILE__)),
			'parental' => array('groups' => array('parental_controls'), 'message' => __('Contrôle parental : relancer le scan du contrôle parental pour mettre à jour les équipements', __FILE__)),
			'titles' => array('groups' => array('tiles', 'tiles_SP', 'nodes'), 'message' => __('Équipements Tiles : relancer le scan des Tiles pour créer les nouvelles commandes et mettre à jour les équipements', __FILE__)),
		);
		$messages = array();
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
			// Option "Widget dédié" (configuration dedicatedWidget) remplacée par la case "Template de widget" du core (display widgetTmpl) :
			// avant les contrôles de version, pour tous les équipements
			if ($eqLogic->getConfiguration('dedicatedWidget', '') !== '') {
				if ($eqLogic->getDisplay('widgetTmpl', '') === '') {
					$eqLogic->setDisplay('widgetTmpl', ($eqLogic->getConfiguration('dedicatedWidget') == 1) ? 1 : 0);
				}
				$eqLogic->setConfiguration('dedicatedWidget', null);
				$eqLogic->save(true);
				Free_API::log('Freebox_OS', 'info', '|  :fg-info:└───▶︎ ' . __('Template de widget', __FILE__) . ' ::/fg: ' . $eqLogic->getName() . ' ───▶︎ ' . $eqLogic->getDisplay('widgetTmpl'));
			}
			$oldVersion = $eqLogic->getConfiguration('VersionLogicalID', 0);
			if ($oldVersion == $eq_version) continue;
			// Version inchangée pour les groupes dont $Update_EQ_VERSION_xxx vaut false dans Freebox_OS_updateConfig (install.php)
			foreach ($scans as $key => $info) {
				if (isset($_search['version_' . $key]) && !$_search['version_' . $key] && in_array($eqLogic->getConfiguration('eq_group'), $info['groups'], true)) continue 2;
			}

			Free_API::log('Freebox_OS', 'info', '|  :fg-info:└───▶︎ ' . __('Mise à jour de l\'équipement', __FILE__) . ' ::/fg: ' . $eqLogic->getLogicalId() . ' - ' . $eqLogic->getName());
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
			// Scan demandé pour le groupe de l'équipement (players et VM compris dans "system") : version inchangée, message à l'utilisateur
			$scan = null;
			foreach ($scans as $key => $info) {
				if (!empty($_search[$key]) && in_array($eqLogic->getConfiguration('eq_group'), $info['groups'], true)) {
					$scan = $key;
					break;
				}
			}
			if ($scan !== null) {
				$eqLogic->setConfiguration('VersionLogicalID', $oldVersion);
				// Template de widget coché si demandé pour ce scan ($Search_xxx et $widget_eq_xxx à true dans Freebox_OS_updateConfig), pour les équipements qui en ont un
				// et seulement si la case n'a jamais été enregistrée (un choix de l'utilisateur, coché ou décoché, est conservé)
				$widgetId = in_array($eqLogic->getConfiguration('type'), array('parental', 'VM', 'player', 'freeplug'), true) ? $eqLogic->getConfiguration('type') : $eqLogic->getLogicalId();
				if (!empty($_search['widget_' . $scan]) && $eqLogic->getDisplay('widgetTmpl', '') === '' && in_array($widgetId, array('management', 'netshare', 'system', 'phone', 'downloads', 'connexion', 'wifi', 'LCD', 'disk', 'parental', 'VM', 'airmedia', 'player', 'freeplug', 'vpn_server', 'vpn_client'), true)) {
					$eqLogic->setDisplay('widgetTmpl', 1);
					Free_API::log('Freebox_OS', 'info', '|  :fg-info:└───▶︎ ' . __('Template de widget activé', __FILE__) . ' ::/fg: ' . $eqLogic->getLogicalId() . ' - ' . $eqLogic->getName());
				}
			}
			$eqLogic->save(true);
			if ($scan !== null) {
				if (!isset($messages[$scan])) {
					$messages[$scan] = true;
					message::add('Freebox_OS', $scans[$scan]['message']);
				}
				Free_API::log('Freebox_OS', 'info', '|  :fg-info:└───▶︎ ' . __('Version conservée en attente du scan', __FILE__) . ' V' . $oldVersion . ' ::/fg: ' . $eqLogic->getLogicalId() . ' - ' . $eqLogic->getName());
			} else {
				Free_API::log('Freebox_OS', 'info', '|  :fg-info:└───▶︎ ' . __('Passage en version', __FILE__) . ' V' . $eq_version . ' ::/fg: ' . $eqLogic->getLogicalId() . ' - ' . $eqLogic->getName());
			}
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
		//Free_API::log('Freebox_OS', 'debug', '********************  Action pour l\'action : ' . $this->getName());
		$array = cache::byKey("Freebox_OS::actionlist")->getValue();
		if (!is_array($array)) {
			$array = [];
		}
		$update = array(
			'This' => $this,
			'LogicalId' => $this->getLogicalId(),
			'SubType' => $this->getSubType(),
			'Name' => $this->getName(),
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
