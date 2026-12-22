<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
function Freebox_OS_install()
{
	//Clef API    
	jeedom::getApiKey('Freebox_OS');
	$pluginId = basename(realpath(__DIR__ . '/..'));
	config::save("api::{$pluginId}::mode", 'disable');
	config::save("api::{$pluginId}::restricted", 1);

	// Cron FreeboxPUT (mise à jour des commandes)
	Freebox_OS::cronCreate('FreeboxPUT');

	updateConfig();
}
function Freebox_OS_update()
{
	// Clef API
	jeedom::getApiKey('Freebox_OS');
	$pluginId = basename(realpath(__DIR__ . '/..'));
	config::save("api::{$pluginId}::mode", 'disable');
	config::save("api::{$pluginId}::restricted", 1);

	// Variables du plugin, dont la version des équipements (FREEBOX_EQ_VERSION) : avant toute création ou mise à jour d'équipement
	// $search : scans à relancer après la mise à jour (message à l'utilisateur)
	$search = updateConfig();

	// Anciens fichiers supprimés après la copie des nouveaux (pre_update s'exécute avec l'ancienne version du plugin)
	// Anciens widgets qui ne sont plus utilisés (AirMedia mobile, formulaires d'actions de scénario, widgets dédiés)
	$template = dirname(__FILE__) . '/../core/template/';
	$oldFiles = array(
		'mobile/cmd.info.string.AirMedia_Recever.html',
		'mobile/cmd.action.message.AirMedia_Stop.html',
		'mobile/cmd.action.message.AirMedia_Start.html',
		'scenario/cmd.dhcp.html',
		'scenario/cmd.mac_filter.html',
		'scenario/cmd.port_forwarding.html',
		'scenario/cmd.WakeonLAN.html'
	);
	// Widgets dédiés remplacés par le widget universel eqLogic_freebox.html,
	// et anciens noms des widgets d'équipement (renommés eqLogic_freebox, eqLogic_management, eqLogic_netshare)
	foreach (array('dashboard', 'mobile') as $version) {
		foreach (array('system', 'phone', 'downloads', 'connexion', 'wifi', 'lcd', 'disk', 'parental', 'freebox', 'management', 'netshare') as $name) {
			$oldFiles[] = $version . '/' . $name . '.html';
		}
	}
	foreach ($oldFiles as $oldFile) {
		if (file_exists($template . $oldFile)) {
			unlink($template . $oldFile);
		}
	}
	if (is_dir($template . 'scenario') && count(scandir($template . 'scenario')) == 2) {
		rmdir($template . 'scenario');
	}
	// Ancien nom de la feuille de style commune des widgets et fenêtres (renommée desktop/css/Freebox_OS.css)
	$oldCss = dirname(__FILE__) . '/../desktop/css/widget.css';
	if (file_exists($oldCss)) {
		unlink($oldCss);
	}

	// Anciens crons
	Freebox_OS::cronDaemon('RefreshToken', 'remove');

	// Cron FreeboxPUT (mise à jour des commandes)
	Freebox_OS::cronCreate('FreeboxPUT');

	// Vérification de la compatibilité de la box (remplit notamment WEBSOCKET / WEBSOCKET_TYPE)
	try {
		class_exists('Freebox_OS'); // charge Freebox_OS.class.php, qui inclut Free_CreateEq via Freebox_OS.inc.php
		Free_CreateEq::createEq('box', true, 'debug');
	} catch (Exception $e) {
		log::add('Freebox_OS', 'error', '[Update] ' . __('Vérification de la compatibilité de la box impossible', __FILE__) . ' : ' . $e->getMessage());
	}

	// Cron Freebox_WebSocket (événements WebSocket)
	if (Freebox_OS::isWebSocketCompatible()) {
		Freebox_OS::cronCreate('Freebox_WebSocket');
	}
	Freebox_OS::cronDaemon('FreeboxAPI', 'remove');

	try {
		$plugin = plugin::byId('Freebox_OS');
		log::add('Freebox_OS', 'debug', '│ ' . (__('Mise à jour Plugin', __FILE__)));

		/*$WifiEX = 0;
		foreach (eqLogic::byLogicalId('Wifi', 'Freebox_OS', true) as $eqLogic) {
			$WifiEX = 1;
			log::add('Freebox_OS', 'debug', '│ Etape 1/3 : Migration Wifi déjà faite (' . $WifiEX . ')');
		}
		if ($WifiEX != 1) {
			$Wifi = Freebox_OS::AddEqLogic('Wifi', 'wifi', 'default', false, null, null);
			$link_IA = $Wifi->getId();
			log::add('Freebox_OS', 'debug', '│ Etape 1/3 : Création Equipement WIFI -- ID N° : ' . $link_IA);
		}*/

		log::add('Freebox_OS', 'debug', '│ ' . (__('Étape', __FILE__)) . ' 1/3 : ' . (__('Mise à jour des nouveautées + corrections des commandes', __FILE__)));


		log::add('Freebox_OS', 'debug', '[WARNING] - ' . (__('DEBUT DE NETTOYAGE LORS MIGRATION DE BOX', __FILE__)));
		if (config::byKey('TYPE_FREEBOX', 'Freebox_OS') == 'fbxgw9r') {
			// Amélioration - Suppression des commandes en cas de migration de freebox de la delta a l'ultra
			removeLogicId('temp_cpu_cp_master');
			removeLogicId('temp_cpu_ap');
			removeLogicId('temp_cpu_cp_slave');
			removeLogicId('temp_hdd0'); // Température disque Dur
			removeLogicId('temp_t1');
			removeLogicId('temp_t2');
			removeLogicId('temp_t3');
			removeLogicId('fan1_speed');
			// Amélioration - Suppression des commandes en cas de migration de freebox de la revolution a l'ultra
			removeLogicId('temp_cpum');
			removeLogicId('temp_cpub');
			removeLogicId('temp_sw');
			removeLogicId('tx_used_rate_xdsl');
			removeLogicId('rx_used_rate_xdsl');
			removeLogicId('rx_max_rate_xdsl');
		}
		log::add('Freebox_OS', 'debug', '[  OK  ] - ' . (__('FIN DE NETTOYAGE LORS MIGRATION DE BOX', __FILE__)));

		log::add('Freebox_OS', 'debug', '│ ' . (__('Étape', __FILE__)) . ' 2/3 : ' . (__('Changement de nom de certains équipements', __FILE__)));
		$eqLogics = eqLogic::byType($plugin->getId());
		foreach ($eqLogics as $eqLogic) {
			// Changement Id pour Wifi
			UpdateLogicalId($eqLogic, 'listblack', 'blacklist', null);
			UpdateLogicalId($eqLogic, 'listwhite', 'whitelist', null);
			UpdateLogicalId($eqLogic, 'wifimac_filter_state', 'mac_filter_state', null);
			UpdateLogicalId($eqLogic, 'wifiPlanning', 'use_planning', null);
			//Changement Téléphonie 20240725
			UpdateLogicalId($eqLogic, 'nbmissed', 'missed', null);
			UpdateLogicalId($eqLogic, 'nbaccepted', 'accepted', null);
			UpdateLogicalId($eqLogic, 'nboutgoing', 'outgoing', null);
			//Changement Nom Support Mode Éco-WiFi 20250111
			UpdateLogicalId($eqLogic, 'has_eco_wifi', null, null, __('Support Mode Éco-WiFi', __FILE__));
			UpdateLogicalId($eqLogic, 'planning_mode', null, null, __('Etat Mode de veille planning', __FILE__));
			UpdateLogicalId($eqLogic, 'wifiPlanningOn', 'use_planningOn', null, null);
			UpdateLogicalId($eqLogic, 'wifiPlanningOff', 'use_planningOff', null, null);
			UpdateLogicalId($eqLogic, 'wifiOn', 'wifiStatutOn', null, null);
			UpdateLogicalId($eqLogic, 'wifiOff', 'wifiStatutOff', null, null);
			// Option "Widget dédié" (configuration dedicatedWidget) remplacée par la case "Template de widget" du core (display widgetTmpl)
			if ($eqLogic->getConfiguration('dedicatedWidget', '') !== '') {
				if ($eqLogic->getDisplay('widgetTmpl', '') === '') {
					$eqLogic->setDisplay('widgetTmpl', ($eqLogic->getConfiguration('dedicatedWidget') == 1) ? 1 : 0);
				}
				$eqLogic->setConfiguration('dedicatedWidget', null);
				$eqLogic->save(true);
				log::add('Freebox_OS', 'debug', '│ ' . __('Template de widget', __FILE__) . ' : ' . $eqLogic->getName() . ' ───▶︎ ' . $eqLogic->getDisplay('widgetTmpl'));
			}
		}
		$eq_version = config::byKey('FREEBOX_EQ_VERSION', 'Freebox_OS');
		Freebox_OS::updateLogicalID($eq_version, $search);
		log::add('Freebox_OS', 'debug', '│ ' . (__('Étape', __FILE__)) . ' 3/3 : ' . (__('Mise à jour du paramétrage Plugin tiles', __FILE__)));
		if ($eq_version === '2') {
			/* CRON GLOBAL TITLES
			if (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') == 'OK') {
				$Config_KEY = config::byKey('FREEBOX_TILES_CRON', 'Freebox_OS');
				if (empty($Config_KEY)) {
					config::save('FREEBOX_TILES_CRON', '1', 'Freebox_OS');
					Free_CreateTil::createTil('SetSettingTiles');
				}
			}*/
			/* UPDATE CMD BY CMD
			$Config_KEY = config::byKey('FREEBOX_TILES_CmdbyCmd', 'Freebox_OS');
			if (empty($Config_KEY)) {
				config::save('FREEBOX_TILES_CmdbyCmd', '1', 'Freebox_OS');
			}*/
		}

		//message::add('Freebox_OS', '{{Cette mise nécessite de lancer les divers Scans afin de bénéficier des nouveautés et surtout des correctifs}}');
	} catch (Exception $e) {
		$e = print_r($e, 1);
		log::add('Freebox_OS', 'error', 'Freebox_OS update ERROR : ' . $e);
	}
}
function Freebox_OS_remove()
{
	foreach (array('RefreshToken', 'FreeboxPUT', 'FreeboxGET', 'Freebox_WebSocket', 'FreeboxAPI') as $function) {
		Freebox_OS::cronDaemon($function, 'remove');
	}
	// Suppression Clef API
	$pluginId = basename(realpath(__DIR__ . '/..'));
	config::remove('api', $pluginId);
	config::remove("api::{$pluginId}::mode");
	config::remove("api::{$pluginId}::restricted");
}

function updateLogicalId($eqLogic, $from, $to, $_historizeRound = null, $name = null, $unite = null)
{
	$Cmd = $eqLogic->getCmd(null, $from);
	if (is_object($Cmd)) {
		if ($to != null) {
			$Cmd->setLogicalId($to);
		}
		if ($_historizeRound != null) {
			$Cmd->setConfiguration('historizeRound', $_historizeRound);
		}
		if ($name != null) {
			$Cmd->setName($name);
		}
		if ($unite != null) {
			if ($unite == 'DELETE') {
				$unite = null;
			}
			$Cmd->setUnite($unite);
		}
		$Cmd->save(true);
	}
}
function removeLogicId($cmdDel)
{
	$eqLogics = eqLogic::byType('Freebox_OS');
	foreach ($eqLogics as $eqLogic) {
		$cmd = $eqLogic->getCmd(null, $cmdDel);
		if (is_object($cmd)) {
			$cmd->remove();
		}
	}
}

function updateConfig()
{
	//Info version API 	
	$FREEBOX_API = 'v16';
	// Scans à relancer lors de la mise à jour (message si des équipements du groupe changent de version) : valeurs à changer si nécessaire
	// $Update_EQ_VERSION_xxx à false : version des équipements du groupe (VersionLogicalID) inchangée lors de la mise à jour
	$Search_standard = true;
	$widget_eq_standard = true;
	$Update_EQ_VERSION_standard = true;

	$Search_titles = false;
	$Search_titles_eqlogic = false;
	$Update_EQ_VERSION_titles = false;

	$Search_parental = true;
	$widget_eq_parental = true;
	$Update_EQ_VERSION_parental = true;
	$EQ_VERSION = '2.4';

	// Version des équipements (VersionLogicalID) : écrite à la création et à chaque recherche, comparée par updateLogicalID lors de la mise à jour du plugin
	config::save('FREEBOX_EQ_VERSION', $EQ_VERSION, 'Freebox_OS');
	$Config_KEY = 'FREEBOX_SERVER_IP';
	$Config_value = 'mafreebox.freebox.fr';
	$Config = config::byKey($Config_KEY, 'Freebox_OS');
	if (empty($Config)) {
		config::save($Config_KEY, $Config_value, 'Freebox_OS');
	}
	$Config_KEY = 'FREEBOX_SERVER_APP_NAME';
	$Config_value = 'Plugin Freebox OS';
	$Config = config::byKey($Config_KEY, 'Freebox_OS');
	if (empty($Config)) {
		config::save($Config_KEY, $Config_value, 'Freebox_OS');
	}
	$Config_KEY = 'FREEBOX_SERVER_APP_ID';
	$Config_value = 'plugin.freebox.jeedom';
	$Config = config::byKey($Config_KEY, 'Freebox_OS');
	if (empty($Config)) {
		config::save($Config_KEY, $Config_value, 'Freebox_OS');
	}
	$Config_KEY = 'FREEBOX_API';
	$Config_value = $FREEBOX_API;
	$Config = config::byKey($Config_KEY, 'Freebox_OS');
	if (empty($Config)) {
		config::save($Config_KEY, $Config_value, 'Freebox_OS');
	}
	$Config_KEY = 'FREEBOX_API_DEFAUT';
	$Config_value = $FREEBOX_API;
	$Config = config::byKey($Config_KEY, 'Freebox_OS');
	if (empty($Config)) {
		config::save($Config_KEY, $Config_value, 'Freebox_OS');
	}
	if (config::byKey($Config, 'Freebox_OS', 0) != $$Config_value) {
		config::save($Config_KEY, $Config_value, 'Freebox_OS');
	}
	$Config_KEY = 'FREEBOX_SERVER_DEVICE_NAME';
	$Config_value = config::byKey("name");
	$Config = config::byKey($Config_KEY, 'Freebox_OS');
	if (empty($Config)) {
		config::save($Config_KEY, $Config_value, 'Freebox_OS');
	}
	$Config_KEY = 'FREEBOX_REBOOT_DEAMON';
	$Config_value = FALSE;
	$Config = config::byKey($Config_KEY, 'Freebox_OS');
	if (empty($Config)) {
		config::save($Config_KEY, $Config_value, 'Freebox_OS');
	}
	$version = 1;
	if (config::byKey('FREEBOX_CONFIG_V', 'Freebox_OS', 0) != $version) {
		Freebox_OS::resetConfig();
		config::save('FREEBOX_CONFIG_V', $version, 'Freebox_OS');
	}
	// Template de widget coché lors de la mise à jour si le scan du groupe est demandé et que son widget l'est aussi
	return array('standard' => $Search_standard, 'titles' => $Search_titles, 'parental' => $Search_parental, 'widget_standard' => $Search_standard && $widget_eq_standard, 'widget_parental' => $Search_parental && $widget_eq_parental, 'version_standard' => $Update_EQ_VERSION_standard, 'version_titles' => $Update_EQ_VERSION_titles, 'version_parental' => $Update_EQ_VERSION_parental);
}
