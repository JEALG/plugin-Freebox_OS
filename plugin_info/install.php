<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
/**
 * Log de la mise à jour avec le masquage des données sensibles (Free_API::log : adresses MAC, IP, nom du réseau Wifi...).
 * Ancienne version de Free_API déjà chargée pendant la mise à jour (sans la fonction log) : log du core.
 */
function Freebox_OS_log($_level, $_message)
{
	if (class_exists('Freebox_OS') && method_exists('Free_API', 'log')) {
		Free_API::log('Freebox_OS', $_level, $_message);
	} else {
		log::add('Freebox_OS', $_level, $_message);
	}
}

function Freebox_OS_install()
{
	// Cron FreeboxPUT (mise à jour des commandes)
	Freebox_OS::cronCreate('FreeboxPUT');

	// true : première installation (HTTPS activé par défaut dans Freebox_OS_updateConfig)
	Freebox_OS_updateConfig(true);
}
function Freebox_OS_update()
{
	// Pas de clé API (aucune API plugin exposée) : purge d'une éventuelle clé héritée
	Freebox_OS_removeApiKey();

	// Variables du plugin, dont la version des équipements (FREEBOX_EQ_VERSION) : avant toute création ou mise à jour d'équipement
	Freebox_OS_updateConfig();

	// Chiffrement en base du jeton d'application (voir Freebox_OS::$_encryptConfigKey) : on relit puis réécrit la valeur.
	// Idempotent : un jeton déjà en clair est renvoyé tel quel par config::byKey, puis chiffré par config::save ;
	// un jeton déjà chiffré est déchiffré à la lecture puis rechiffré à l'écriture (pas de double chiffrement).
	$appToken = config::byKey('FREEBOX_SERVER_APP_TOKEN', 'Freebox_OS');
	if ($appToken !== '') {
		config::save('FREEBOX_SERVER_APP_TOKEN', $appToken, 'Freebox_OS');
	}

	// Anciens fichiers supprimés après la copie des nouveaux (pre_update s'exécute avec l'ancienne version du plugin)
	Freebox_OS_removeOldFiles();

	// Widgets recalculés avec les nouveaux fichiers du plugin (sinon le core garde l'ancien rendu en cache jusqu'à la sauvegarde de l'équipement)
	foreach (eqLogic::byType('Freebox_OS') as $eqLogic) {
		$eqLogic->emptyCacheWidget();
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
		Freebox_OS_log('error', '[Update] ' . __('Vérification de la compatibilité de la box impossible', __FILE__) . ' : ' . $e->getMessage());
	}

	// Cron Freebox_WebSocket (événements WebSocket)
	if (Freebox_OS::isWebSocketCompatible()) {
		Freebox_OS::cronCreate('Freebox_WebSocket');
	}
	Freebox_OS::cronDaemon('FreeboxAPI', 'remove');

	// Cron unique FreeboxUpdate : modifications des équipements (Freebox_OS_postUpdate) 2 min après la fin de la mise à jour, cron supprimé après son exécution.
	// Appelé chaque minute, il attend l'heure FREEBOX_UPDATE_AFTER (les crons de Jeedom sont arrêtés pendant une mise à jour du core : il part à leur redémarrage)
	config::save('FREEBOX_UPDATE_AFTER', time() + 120, 'Freebox_OS');
	$cron = cron::byClassAndFunction('Freebox_OS', 'FreeboxUpdate');
	if (!is_object($cron)) {
		$cron = new cron();
		$cron->setClass('Freebox_OS');
		$cron->setFunction('FreeboxUpdate');
		$cron->setSchedule('* * * * *');
		$cron->setTimeout('60');
	}
	$cron->setEnable(1);
	$cron->save();
	Freebox_OS_log('info', ' OK  ' . __('Création du cron', __FILE__) . ' FreeboxUpdate : ' . date('d/m/Y H:i', time() + 120));
	Freebox_OS_log('info', ':fg-warning:[Update] ' . __('Certaines fonctions seront mises à jour dans environ 2 minutes (modification des équipements, puis redémarrage du démon)', __FILE__) . ':/fg:');

	// Sécurité : si une clé API subsiste malgré la purge, la désactiver et la restreindre
	Freebox_OS_disableApiKey();
}
/**
 * Suite de la mise à jour : modifications des équipements, exécutées par le cron unique FreeboxUpdate (Freebox_OS::FreeboxUpdate) et pas pendant la mise à jour du plugin.
 */
function Freebox_OS_postUpdate()
{
	// Scans à relancer (message à l'utilisateur) : relus dans Freebox_OS_updateConfig(configuration déjà enregistrée par la mise à jour)
	$search = Freebox_OS_updateConfig();

	try {
		$plugin = plugin::byId('Freebox_OS');
		Freebox_OS_log('info', '| :fg-info:───▶︎ ' . __('Étape', __FILE__) . ' 1/3 ::/fg: ' . __('Mise à jour des nouveautés et corrections des commandes', __FILE__));
		Freebox_OS_removeConstantCalcul();
		Freebox_OS_log('info', '|  └───▶︎ ' . __('Début du nettoyage lors de la migration de box', __FILE__));
		if (config::byKey('TYPE_FREEBOX', 'Freebox_OS') == 'fbxgw9r') {
			foreach (
				array(
					// Amélioration - Suppression des commandes en cas de migration de Freebox de la Delta à l'Ultra
					'temp_cpu_cp_master',
					'temp_cpu_ap',
					'temp_cpu_cp_slave',
					'temp_hdd0', // Température disque dur
					'temp_t1',
					'temp_t2',
					'temp_t3',
					'fan1_speed',
					// Amélioration - Suppression des commandes en cas de migration de Freebox de la Révolution à l'Ultra
					'temp_cpum',
					'temp_cpub',
					'temp_sw',
					'tx_used_rate_xdsl',
					'rx_used_rate_xdsl',
					'rx_max_rate_xdsl'
				) as $oldId
			) {
				Freebox_OS_removeLogicId($oldId);
			}
		}
		// Gestion réseau : options DHCP "Basculer" remplacées par une commande On et une commande Off (créées par le scan),
		// choix mémorisés dans le cache (Free_Update::update_management) et plus dans des commandes info
		foreach (array('sticky_assignToggle', 'always_broadcastToggle', 'ignore_out_of_range_hintToggle', 'host_info', 'host_type_info', 'method_info', 'add_del_ip_info', 'primary_name_info', 'comment_info', 'profile_id_info', 'mac_filter_info') as $oldId) {
			Freebox_OS_removeLogicId($oldId, 'management');
		}
		// AirMedia : choix mémorisés dans le cache (Free_Update::update_airmedia) et plus dans des commandes info
		foreach (array('receivers_info', 'media_type_info', 'media_info', 'password_info') as $oldId) {
			Freebox_OS_removeLogicId($oldId, 'airmedia');
		}
		// Mode de veille : commandes de planification déplacées du Wifi vers le Système (même id : scénarios et historique conservés)
		Freebox_OS_moveWifiPlanningToSystem();
		// Lampes couleur : commande action "Couleur" passée du type curseur au type couleur du core
		Freebox_OS_updateLightColorCmd();
		// Types génériques : appliqués aux commandes déjà créées dont le type générique est vide (partie domotique non touchée)
		Freebox_OS_updateGenericTypes();
		Freebox_OS_log('info', '|  └───▶︎  OK  ' . __('Fin du nettoyage lors de la migration de box', __FILE__));
		Freebox_OS_log('info', '| :fg-info:───▶︎ ' . __('Étape', __FILE__) . ' 2/3 ::/fg: ' . __('Changement de nom de certains équipements', __FILE__));
		$eqLogics = eqLogic::byType($plugin->getId());
		// Commandes renommées : ancien logicalId => array(nouveau logicalId ou null, nouveau nom ou null)
		$renames = array(
			// Changement Id pour Wifi
			//'listblack' => array('blacklist', null),
		);
		// $renames vide : aucune modification
		if (!empty($renames)) {
			foreach ($eqLogics as $eqLogic) {
				foreach ($renames as $from => $rename) {
					Freebox_OS_updateLogicalId($eqLogic, $from, $rename[0], null, $rename[1]);
				}
			}
		}
		// Noms de commandes corrigés (fautes d'orthographe), même id : scénarios et historique conservés
		Freebox_OS_fixCmdNames();
		Freebox_OS_log('info', '|  └───▶︎  OK  ' . __('Fin du changement de nom de certains équipements', __FILE__));
		// Étape 3 : paramétrage de tous les équipements (version, groupe, template de widget), tiles compris
		Freebox_OS_log('info', '| :fg-info:───▶︎ ' . __('Étape', __FILE__) . ' 3/3 ::/fg: ' . __('Mise à jour du paramétrage des équipements', __FILE__));
		$eq_version = config::byKey('FREEBOX_EQ_VERSION', 'Freebox_OS');
		Freebox_OS::updateLogicalID($eq_version, $search);
		// Gestion réseau sans aucune commande affichée : affichage d'origine du plugin remis (fichiers JSON)
		Freebox_OS_resetEmptyDisplay();
		Freebox_OS_log('info', '|  └───▶︎  OK  ' . __('Fin de la mise à jour du paramétrage des équipements', __FILE__));

		//message::add('Freebox_OS', '{{Cette mise à jour nécessite de lancer les divers Scans afin de bénéficier des nouveautés et surtout des correctifs}}');
	} catch (Exception $e) {
		$e = print_r($e, 1);
		Freebox_OS_log('error', 'Freebox_OS update ERROR : ' . $e);
	}
}
function Freebox_OS_remove()
{
	foreach (array('RefreshToken', 'FreeboxPUT', 'FreeboxGET', 'Freebox_WebSocket', 'FreeboxAPI', 'FreeboxUpdate') as $function) {
		Freebox_OS::cronDaemon($function, 'remove');
	}
	config::remove('FREEBOX_UPDATE_AFTER', 'Freebox_OS');
	// Suppression Clef API
	Freebox_OS_removeApiKey();
}

// Fonctions préfixées par l'id du plugin : pas de conflit avec les mêmes fonctions d'un autre plugin chargées dans le même processus PHP
function Freebox_OS_updateLogicalId($eqLogic, $from, $to, $_historizeRound = null, $name = null, $unite = null)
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
// Suppression d'une commande sur tous les équipements, ou seulement sur l'équipement $eqLogicalId
// Commandes action liées à la commande supprimée : lien retiré
function Freebox_OS_removeLogicId($cmdDel, $eqLogicalId = null)
{
	$eqLogics = eqLogic::byType('Freebox_OS');
	foreach ($eqLogics as $eqLogic) {
		if ($eqLogicalId !== null && $eqLogic->getLogicalId() !== $eqLogicalId) {
			continue;
		}
		$cmd = $eqLogic->getCmd(null, $cmdDel);
		if (is_object($cmd)) {
			foreach ($eqLogic->getCmd('action') as $actionCmd) {
				if ((string) $actionCmd->getValue() === (string) $cmd->getId()) {
					$actionCmd->setValue('');
					$actionCmd->save(true);
				}
			}
			Freebox_OS_log('info', '|  :fg-info:└───▶︎ ' . __('Suppression de la commande', __FILE__) . ' ::/fg: ' . $cmd->getName() . ' (' . $cmdDel . ') - ' . $eqLogic->getName());
			$cmd->remove();
		}
	}
}

/**
 * Mode de veille (standby/config) géré par l'équipement Système : les commandes de planification de l'équipement Wifi
 * (use_planning, use_planningOn, use_planningOff, planning_mode, mode_planning) sont déplacées vers l'équipement Système.
 * Les commandes gardent leur id : scénarios, historiques et liens entre commandes restent valables.
 * Nom, ordre et liste des choix repris de core/config/json/cmd/system.json (traduits).
 * Seulement si la box a le mode de veille (commande has_standby du Système) ; une commande déjà présente dans le Système n'est pas déplacée
 * (la recherche des équipements standards supprimera celle du Wifi). Erreur sur une commande : elle reste dans le Wifi, la mise à jour continue.
 */
/**
 * Lampes couleur (tiles color_picker) : la commande action "Couleur" (LIGHT_SET_COLOR) était un curseur,
 * elle devient une commande couleur du core (#RRGGBB) et l'info "Etat Couleur" (LIGHT_COLOR) est convertie en #RRGGBB.
 */
function Freebox_OS_updateLightColorCmd()
{
	foreach (eqLogic::byType('Freebox_OS') as $eqLogic) {
		if ($eqLogic->getConfiguration('action') != 'color_picker') {
			continue;
		}
		foreach ($eqLogic->getCmd() as $cmd) {
			try {
				if ($cmd->getType() == 'action' && $cmd->getGeneric_type() == 'LIGHT_SET_COLOR' && $cmd->getSubType() != 'color') {
					Freebox_OS_log('info', '|  :fg-info:└───▶︎ ' . __('Commande couleur convertie au type Couleur', __FILE__) . ' ::/fg: ' . $cmd->getName() . ' - ' . $eqLogic->getName());
					$cmd->setSubType('color');
					$cmd->setConfiguration('minValue', '');
					$cmd->setConfiguration('maxValue', '');
					$cmd->save(true);
				} elseif ($cmd->getType() == 'info' && $cmd->getGeneric_type() == 'LIGHT_COLOR' && is_numeric($cmd->execCmd())) {
					$eqLogic->checkAndUpdateCmd($cmd, Free_Refresh::light_hs_to_hex($cmd->execCmd()));
				}
			} catch (Exception $e) {
				Freebox_OS_log('warning', '|  └───▶︎ ' . __('Commande couleur non convertie', __FILE__) . ' : ' . $cmd->getName() . ' (' . $e->getMessage() . ')');
			}
		}
	}
}

function Freebox_OS_moveWifiPlanningToSystem()
{
	$wifi = eqLogic::byLogicalId('wifi', 'Freebox_OS');
	$system = eqLogic::byLogicalId('system', 'Freebox_OS');
	if (!is_object($wifi) || !is_object($system) || !is_object($system->getCmd('info', 'has_standby'))) {
		return;
	}
	// Définitions des commandes dans system.json (même lecture que Freebox_OS::AddCommand_json)
	$path = __DIR__ . '/../core/config/json/cmd/system.json';
	$content = translate::exec((string) @file_get_contents($path), $path);
	$config = json_decode(preg_replace('/,(\s*[}\]])/', '$1', preg_replace('#^\s*//.*$#m', '', $content)), true);
	$defs = array();
	foreach ((array) ($config['commands'] ?? array()) as $c) {
		if (isset($c['logicalId'])) {
			$defs[$c['logicalId']] = $c;
		}
	}
	$order = 63;
	// Infos d'abord, puis actions (ordre de system.json)
	foreach (array('use_planning' => 'info', 'use_planningOn' => 'action', 'use_planningOff' => 'action', 'planning_mode' => 'info', 'mode_planning' => 'action') as $logicalId => $type) {
		$position = $order++;
		$cmd = $wifi->getCmd($type, $logicalId);
		if (!is_object($cmd) || is_object($system->getCmd($type, $logicalId))) {
			continue;
		}
		$oldName = $cmd->getName();
		try {
			$def = $defs[$logicalId] ?? array();
			$cmd->setEqLogic_id($system->getId());
			if (!empty($def['name'])) {
				$cmd->setName($def['name']);
			}
			$cmd->setOrder($def['freebox']['order'] ?? $position);
			if (!empty($def['configuration']['listValue'])) {
				$cmd->setConfiguration('listValue', $def['configuration']['listValue']);
			}
			$cmd->save();
			Freebox_OS_log('info', '|  :fg-info:└───▶︎ ' . __('Commande déplacée vers l\'équipement Système', __FILE__) . ' ::/fg: ' . $oldName . ' ───▶︎ ' . $cmd->getName());
		} catch (Throwable $e) {
			Freebox_OS_log('warning', '|  └───▶︎ ' . __('Commande non déplacée vers l\'équipement Système', __FILE__) . ' : ' . $oldName . ' (' . $e->getMessage() . ')');
		}
	}
	$wifi->refreshWidget();
	$system->refreshWidget();
}

// Anciens fichiers du plugin qui ne sont plus utilisés : chemins depuis la racine du plugin, à compléter à chaque suppression de fichier
// Appelée par Freebox_OS_update(), après la copie des nouveaux fichiers ; dossier vidé par la suppression retiré lui aussi
function Freebox_OS_removeOldFiles()
{
	$oldFiles = array(
		// Fichier de présentation du dépôt GitHub, inutile dans Jeedom
		'README.md',
		// AirMedia mobile
		'core/template/mobile/cmd.info.string.AirMedia_Recever.html',
		'core/template/mobile/cmd.action.message.AirMedia_Stop.html',
		'core/template/mobile/cmd.action.message.AirMedia_Start.html',
		// Formulaires d'actions de scénario
		'core/template/scenario/cmd.dhcp.html',
		'core/template/scenario/cmd.mac_filter.html',
		'core/template/scenario/cmd.port_forwarding.html',
		'core/template/scenario/cmd.WakeonLAN.html',
		// Ancien nom de la feuille de style commune des widgets et fenêtres (renommée desktop/css/Freebox_OS.css)
		'desktop/css/widget.css',
		// Création des players (déplacée dans Free_CreateEq::createEq_player)
		'core/class/Free_CreateTV.class.php',
	);
	// Widgets dédiés remplacés par le widget universel eqLogic_freebox.html,
	// et anciens noms des widgets d'équipement (renommés eqLogic_freebox, eqLogic_management, eqLogic_netshare)
	foreach (array('dashboard', 'mobile') as $version) {
		foreach (array('system', 'phone', 'downloads', 'connexion', 'wifi', 'lcd', 'disk', 'parental', 'freebox', 'management', 'netshare') as $name) {
			$oldFiles[] = 'core/template/' . $version . '/' . $name . '.html';
		}
	}
	$root = dirname(__FILE__) . '/../';
	foreach ($oldFiles as $oldFile) {
		if (!file_exists($root . $oldFile)) {
			continue;
		}
		unlink($root . $oldFile);
		Freebox_OS_log('debug', '| :fg-info:───▶︎ ' . __('Suppression du fichier', __FILE__) . ' ::/fg: ' . $oldFile);
		$dir = dirname($root . $oldFile);
		if (count(scandir($dir)) == 2) {
			rmdir($dir);
		}
	}
}
function Freebox_OS_updateConfig($_isInstall = false)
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
	// Valeurs par défaut : enregistrées seulement si la clé est vide
	$defaults = array(
		'FREEBOX_SERVER_IP' => 'mafreebox.freebox.fr',
		'FREEBOX_SERVER_APP_NAME' => 'Plugin Freebox OS',
		'FREEBOX_SERVER_APP_ID' => 'plugin.freebox.jeedom',
		'FREEBOX_API' => $FREEBOX_API,
		'FREEBOX_SERVER_DEVICE_NAME' => config::byKey('name'),
	);
	foreach ($defaults as $key => $value) {
		if (empty(config::byKey($key, 'Freebox_OS'))) {
			config::save($key, $value, 'Freebox_OS');
		}
	}
	// Connexion sécurisée (HTTPS) : activée à la première installation, HTTP conservé sur une installation existante
	// (elle s'active ensuite dans l'assistant d'appairage après un test)
	if (config::byKey('FREEBOX_HTTPS', 'Freebox_OS') === '') {
		config::save('FREEBOX_HTTPS', $_isInstall ? 1 : 0, 'Freebox_OS');
	}
	// Ancienne clé de configuration, plus utilisée
	config::remove('FREEBOX_REBOOT_DEAMON', 'Freebox_OS');
	// Création de l'équipement Air Média (option de l'assistant, fonctionnement aléatoire) : à la première installation non cochée,
	// pour une ancienne installation cochée seulement si l'équipement existe déjà
	if (config::byKey('FREEBOX_AIRMEDIA', 'Freebox_OS', 'none') === 'none') {
		config::save('FREEBOX_AIRMEDIA', is_object(eqLogic::byLogicalId('airmedia', 'Freebox_OS')) ? 1 : 0, 'Freebox_OS');
	}
	// Version de l'API par défaut : toujours celle du plugin
	if (config::byKey('FREEBOX_API_DEFAUT', 'Freebox_OS') != $FREEBOX_API) {
		config::save('FREEBOX_API_DEFAUT', $FREEBOX_API, 'Freebox_OS');
	}
	$version = 1;
	if (config::byKey('FREEBOX_CONFIG_V', 'Freebox_OS', 0) != $version) {
		Freebox_OS::resetConfig();
		config::save('FREEBOX_CONFIG_V', $version, 'Freebox_OS');
	}
	// Template de widget coché lors de la mise à jour si le scan du groupe est demandé et que son widget l'est aussi
	return array('standard' => $Search_standard, 'titles' => $Search_titles, 'parental' => $Search_parental, 'widget_standard' => $Search_standard && $widget_eq_standard, 'widget_parental' => $Search_parental && $widget_eq_parental, 'version_standard' => $Update_EQ_VERSION_standard, 'version_titles' => $Update_EQ_VERSION_titles, 'version_parental' => $Update_EQ_VERSION_parental);
}

// Noms de commandes corrigés (fautes d'orthographe) : la commande garde son id, ses scénarios et son historique
// Commande renommée seulement si elle porte encore l'ancien nom (suivi ou non d'un suffixe ajouté à la création, ex. " (Wifi)") : un nom choisi par l'utilisateur est conservé
function Freebox_OS_fixCmdNames()
{
	$names = array(
		'Appareils associées au profil' => 'Appareils associés au profil',
		'Marquer tous les messages vocaux comme lu' => 'Marquer tous les messages vocaux comme lus',
		'Nb de tâche(s) active' => 'Nb de tâche(s) active(s)',
		'Liste Mac Blanche' => 'Liste MAC Blanche',
		'Modele de Freebox' => 'Modèle de Freebox',
		'Status du disque' => 'Statut du disque',
		'Vider le journal d appels' => 'Vider le journal des appels',
		'Nb de message vocal' => 'Nb de messages vocaux',
		'Nb de flux RSS Non Lu' => 'Nb de flux RSS non lus',
		'langue de la Box' => 'Langue de la Box',
		'Choix du Media' => 'Choix du Média',
		'Status' => 'Statut',
		'Ip' => 'IP',
		'Mac' => 'MAC',
	);
	foreach (eqLogic::byType('Freebox_OS') as $eqLogic) {
		foreach ($eqLogic->getCmd() as $cmd) {
			$old = $cmd->getName();
			$new = null;
			foreach ($names as $from => $to) {
				if ($old === $from || strpos($old, $from . ' (') === 0 || strpos($old, $from . '(') === 0) {
					$new = $to . substr($old, strlen($from));
					break;
				}
			}
			// Afficheur LCD : ancienne faute dans le nom des commandes de luminosité ("Lumininosité" / "Luninosité")
			if ($new === null) {
				$fixed = str_replace(array('Lumininosité', 'Luninosité'), 'Luminosité', $old);
				if ($fixed !== $old) $new = $fixed;
			}
			// Accents sur les majuscules (27/12/2026) : Etat ───▶︎ État, Eteint, Eteindre, Economiseur, Ecran, Emis, Role (mots entiers, tiles compris)
			$base = ($new === null) ? $old : $new;
			$accent = preg_replace(array('/(?<!\p{L})Etat(?!\p{L})/u', '/(?<!\p{L})Eteint(?!\p{L})/u', '/(?<!\p{L})Eteindre(?!\p{L})/u', '/(?<!\p{L})Economiseur(?!\p{L})/u', '/(?<!\p{L})Ecran(?!\p{L})/u', '/(?<!\p{L})Emis(?!\p{L})/u', '/(?<!\p{L})Role Disque(?!\p{L})/u'), array('État', 'Éteint', 'Éteindre', 'Économiseur', 'Écran', 'Émis', 'Rôle Disque'), $base);
			if (is_string($accent) && $accent !== $base) $new = $accent;
			if ($new === null) continue;
			// Nom déjà utilisé par une autre commande de l'équipement : pas de renommage
			if (is_object(cmd::byEqLogicIdCmdName($eqLogic->getId(), $new))) {
				Freebox_OS_log('info', '|  :fg-warning:└───▶︎ ' . __('Faute d\'orthographe non corrigée', __FILE__) . ' ::/fg: ' . $eqLogic->getName() . ' : ' . $old . ' (' . __('nom déjà utilisé', __FILE__) . ' : ' . $new . ')');
				continue;
			}
			try {
				Freebox_OS_log('info', '|  :fg-info:└───▶︎ ' . __('Correction faute d\'orthographe', __FILE__) . ' ::/fg: ' . $eqLogic->getName() . ' : ' . $old . ' ───▶︎ ' . $new);
				$cmd->setName($new);
				$cmd->save(true);
			} catch (Exception $e) {
				Freebox_OS_log('info', '|  :fg-warning:└───▶︎ ' . __('Faute d\'orthographe non corrigée', __FILE__) . ' ::/fg: ' . $eqLogic->getName() . ' : ' . $old . ' (' . $e->getMessage() . ')');
			}
		}
	}
}

// Correction du 27/12/2026 : équipement Gestion réseau sans aucune commande affichée (hors Rafraichir) : affichage d'origine du plugin remis (widget vide sinon)
// Une seule commande affichée suffit pour garder les choix de l'utilisateur
function Freebox_OS_resetEmptyDisplay()
{
	$eqLogic = eqLogic::byLogicalId('management', 'Freebox_OS');
	if (!is_object($eqLogic)) return;
	foreach ($eqLogic->getCmd() as $cmd) {
		if ($cmd->getLogicalId() != 'refresh' && $cmd->getIsVisible() == 1) return;
	}
	Freebox_OS_log('info', '|  └───▶︎ ' . $eqLogic->getName() . ' : ' . __('aucune commande affichée, affichage d\'origine remis', __FILE__));
	Freebox_OS::resetDisplay($eqLogic);
}

// Correction du 27/12/2026 : formule de calcul réduite à un nombre (ex. "360", reste d'anciennes versions de la création des commandes) : la commande valait toujours ce nombre ; formule supprimée
// Seul un nombre seul est supprimé : une formule de l'utilisateur (avec #value#, une autre commande ou une fonction) est conservée
function Freebox_OS_removeConstantCalcul()
{
	foreach (eqLogic::byType('Freebox_OS') as $eqLogic) {
		foreach ($eqLogic->getCmd('info') as $cmd) {
			$calcul = trim((string) $cmd->getConfiguration('calculValueOffset', ''));
			if ($calcul !== '' && is_numeric($calcul)) {
				$cmd->setConfiguration('calculValueOffset', '');
				$cmd->save(true);
				Freebox_OS_log('info', '|  └───▶︎ ' . $eqLogic->getHumanName() . ' : ' . $cmd->getName() . ' : ' . __('formule de calcul incorrecte supprimée', __FILE__) . ' (' . $calcul . ')');
			}
		}
	}
}

/**
 * Types génériques (generic_type) des commandes : déclarés dans les fichiers core/config/json/cmd/*.json, ils ne sont posés
 * par le core qu'à la création de la commande. Cette migration les applique aux commandes déjà créées dont le type générique
 * est encore vide, sans jamais écraser un type générique existant (choix de l'utilisateur ou déjà correct).
 * La partie domotique (eq_group tiles / nodes / tiles_SP) n'est pas touchée.
 * Le type générique n'est posé que si le type et le sous-type de la commande sont identiques à ceux de la définition JSON.
 */
function Freebox_OS_updateGenericTypes()
{
	// Carte logicalId => array(generic_type, type, sous-type), lue dans les JSON du plugin
	$map = array();
	foreach (glob(__DIR__ . '/../core/config/json/cmd/*.json') as $path) {
		$content = translate::exec((string) @file_get_contents($path), $path);
		// Commentaires // seulement en début de ligne (comme Freebox_OS::AddCommand_json) : les // d'une URL sont conservés
		$config = json_decode(preg_replace('/,(\s*[}\]])/', '$1', preg_replace('#^\s*//.*$#m', '', $content)), true);
		foreach ((array) ($config['commands'] ?? array()) as $c) {
			if (empty($c['logicalId']) || empty($c['generic_type'])) {
				continue;
			}
			// logicalId avec marqueur dynamique (%id%...) : ignoré, la commande reçoit déjà son générique à sa création
			if (strpos($c['logicalId'], '%') !== false) {
				continue;
			}
			$map[$c['logicalId']] = array($c['generic_type'], $c['type'] ?? '', $c['subtype'] ?? '');
		}
	}
	if (empty($map)) {
		return;
	}
	$count = 0;
	foreach (eqLogic::byType('Freebox_OS') as $eqLogic) {
		// Partie domotique non touchée (tuiles et noeuds de la maison connectée)
		if (in_array($eqLogic->getConfiguration('eq_group'), array('tiles', 'nodes', 'tiles_SP'), true)) {
			continue;
		}
		foreach ($eqLogic->getCmd() as $cmd) {
			if (!isset($map[$cmd->getLogicalId()])) {
				continue;
			}
			// Type générique déjà renseigné : on ne touche pas
			if ((string) $cmd->getGeneric_type() !== '') {
				continue;
			}
			list($generic, $type, $subtype) = $map[$cmd->getLogicalId()];
			// Type et sous-type identiques à la définition JSON : pas de générique sur une commande de forme différente
			if ($cmd->getType() !== $type || $cmd->getSubType() !== $subtype) {
				continue;
			}
			try {
				$cmd->setGeneric_type($generic);
				$cmd->save(true);
				$count++;
				Freebox_OS_log('info', '|  :fg-info:└───▶︎ ' . __('Type générique ajouté', __FILE__) . ' ::/fg: ' . $eqLogic->getName() . ' : ' . $cmd->getName() . ' ───▶︎ ' . $generic);
			} catch (Exception $e) {
				Freebox_OS_log('warning', '|  └───▶︎ ' . __('Type générique non ajouté', __FILE__) . ' : ' . $cmd->getName() . ' (' . $e->getMessage() . ')');
			}
		}
	}
	Freebox_OS_log('info', '|  └───▶︎  OK  ' . __('Types génériques des commandes mis à jour', __FILE__) . ' : ' . $count);
}

// Purge d'une éventuelle clé API héritée (aucune API plugin exposée) : appelée au début de update et dans remove
function Freebox_OS_removeApiKey()
{
	$pluginId = basename(realpath(__DIR__ . '/..'));
	config::remove('api', $pluginId);
	config::remove("api::{$pluginId}::mode");
	config::remove("api::{$pluginId}::restricted");
}

// Sécurité : si une clé API subsiste malgré la purge, la désactiver et la restreindre
function Freebox_OS_disableApiKey()
{
	$pluginId = basename(realpath(__DIR__ . '/..'));
	if (config::byKey('api', $pluginId) !== '') {
		config::save("api::{$pluginId}::mode", 'disable');
		config::save("api::{$pluginId}::restricted", 1);
	}
}
