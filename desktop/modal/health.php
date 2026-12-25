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

if (!isConnect('admin')) {
	throw new Exception('{{401 - Accès non autorisé}}');
}

// État du démon : une seule lecture pour toute la page (auparavant relu pour chaque équipement)
$deamon_info = Freebox_OS::deamon_info();
$deamonOk = ($deamon_info['state'] == 'ok');

// Comparaison de noms (ordre alphabétique français, sinon ordre naturel insensible à la casse)
$collator = class_exists('Collator') ? new Collator('fr_FR') : null;
$compare = function ($a, $b) use ($collator) {
	$a = (string) $a;
	$b = (string) $b;
	return $collator ? $collator->compare($a, $b) : strnatcasecmp($a, $b);
};

// Âge de la dernière communication : texte relatif + niveau de couleur
$ageOf = function ($date) {
	$time = ($date != '') ? strtotime($date) : false;
	if ($time === false) {
		return array('-', 'default');
	}
	$diff = max(0, time() - $time);
	if ($diff < 60) {
		$text = $diff . ' s';
	} elseif ($diff < 3600) {
		$text = floor($diff / 60) . ' min';
	} elseif ($diff < 86400) {
		$text = floor($diff / 3600) . ' h';
	} else {
		$text = floor($diff / 86400) . ' j';
	}
	$level = ($diff < 3600) ? 'success' : (($diff < 86400) ? 'warning' : 'danger');
	return array('{{il y a}} ' . $text, $level);
};

// Équipements regroupés par objet (objets par ordre alphabétique, "Aucun objet" en dernier), puis par nom
$groups = array();
$counts = array('total' => 0, 'ok' => 0, 'nok' => 0, 'disabled' => 0, 'battery' => 0);
$nokNames = array();
foreach (Freebox_OS::byType('Freebox_OS') as $eqLogic) {
	$object = $eqLogic->getObject();
	$key = is_object($object) ? $object->getName() : '';
	if (!isset($groups[$key])) {
		$groups[$key] = array(
			'icon' => is_object($object) ? $object->getDisplay('icon', '<i class="far fa-object-group"></i>') : '<i class="fas fa-question-circle"></i>',
			'eqLogics' => array()
		);
	}
	$groups[$key]['eqLogics'][] = $eqLogic;
}
uksort($groups, function ($a, $b) use ($compare) {
	if (($a === '') != ($b === '')) {
		return ($a === '') ? 1 : -1;
	}
	return $compare($a, $b);
});
foreach ($groups as &$group) {
	usort($group['eqLogics'], function ($a, $b) use ($compare) {
		return $compare($a->getName(), $b->getName());
	});
}
unset($group);

// Lignes du tableau, calculées avant l'affichage pour pouvoir présenter le résumé en tête
$rows = array();
foreach ($groups as $objectName => $group) {
	$rows[] = array('object' => ($objectName === '') ? '{{Aucun objet}}' : $objectName, 'icon' => $group['icon'], 'count' => count($group['eqLogics']));
	foreach ($group['eqLogics'] as $eqLogic) {
		$counts['total']++;
		$enabled = ($eqLogic->getIsEnable() == 1);
		$type = $eqLogic->getConfiguration('type');
		$type2 = $eqLogic->getConfiguration('type2');

		// Icône : type2 puis type (sauf homeadapters : logicalId), sinon icône par défaut
		$imgDir = __DIR__ . '/../../core/img/';
		$icon = 'default';
		if ($type != 'homeadapters' && $type != null) {
			if ($type2 != '' && file_exists($imgDir . $type2 . '.png') && file_exists($imgDir . $type . '.png')) {
				$icon = $type2;
			} elseif (file_exists($imgDir . $type . '.png')) {
				$icon = $type;
			}
		} elseif (file_exists($imgDir . $eqLogic->getLogicalId() . '.png')) {
			$icon = $eqLogic->getLogicalId();
		}

		// Statut
		if (!$enabled) {
			$counts['disabled']++;
			$status = array('{{Désactivé}}', 'warning');
		} elseif ($eqLogic->getStatus('state') == 'nok') {
			$counts['nok']++;
			$nokNames[] = $eqLogic->getHumanName();
			$status = array('{{NOK}}', 'danger');
		} else {
			$counts['ok']++;
			$status = array('{{OK}}', 'success');
		}

		// Batterie : vide = secteur ; capteur d'alarme sans valeur = N/A
		$battery = $eqLogic->getStatus('battery');
		if ($battery === '' || $battery === null) {
			$battery = ($type == 'alarm_sensor') ? 'N/A' : '';
		}
		if ($battery === '') {
			$batteryHtml = '<span class="label label-primary" title="{{Secteur}}"><i class="fas fa-plug"></i></span>';
		} elseif (is_numeric($battery)) {
			$level = ($battery < 20) ? 'danger' : (($battery < 60) ? 'warning' : 'success');
			if ($battery < 20) {
				$counts['battery']++;
			}
			$batteryHtml = '<span class="label label-' . $level . '">' . (int) $battery . '%</span>';
		} else {
			$batteryHtml = '<span class="label label-warning">' . htmlspecialchars($battery) . '</span>';
		}

		$lastCom = $eqLogic->getStatus('lastCommunication');
		// Image : profil téléchargé depuis la box pour le contrôle parental, sinon image du plugin
		$image = 'plugins/Freebox_OS/core/img/' . $icon . '.png';
		$profileIcon = (string) $eqLogic->getConfiguration('profile_icon', '');
		if ($type == 'parental' && $profileIcon !== '' && file_exists(__DIR__ . '/../../../../' . $profileIcon)) {
			$image = $profileIcon;
		}
		$rows[] = array(
			'eqLogic' => $eqLogic,
			'enabled' => $enabled,
			'icon' => $icon,
			'image' => $image,
			'type' => ($type2 != '') ? $type . ' / ' . $type2 : $type,
			'status' => $status,
			'battery' => $batteryHtml,
			'lastCom' => $lastCom,
			'age' => $ageOf($lastCom)
		);
	}
}

// Infos de la Freebox (valeurs enregistrées en configuration : aucun appel à la box, ouverture immédiate)
$remoteUrl = '';
if (trim(config::byKey('FREEBOX_API_DOMAIN', 'Freebox_OS')) != '' && config::byKey('FREEBOX_HTTPS_AVAILABLE', 'Freebox_OS') == 1) {
	$remoteUrl = 'https://' . config::byKey('FREEBOX_API_DOMAIN', 'Freebox_OS') . ':' . config::byKey('FREEBOX_HTTPS_PORT', 'Freebox_OS');
}
$pluginVersion = '';
try {
	$update = update::byLogicalId('Freebox_OS');
	if (is_object($update)) {
		$pluginVersion = $update->getLocalVersion();
	}
} catch (Exception $e) {
}
$boxInfo = array(
	array('{{Box}}', config::byKey('TYPE_FREEBOX_NAME', 'Freebox_OS')),
	array('{{Adresse}}', config::byKey('FREEBOX_SERVER_IP', 'Freebox_OS')),
	array('{{Version API}}', config::byKey('FREEBOX_API', 'Freebox_OS')),
	array('{{Connexion sécurisée (HTTPS)}}', Free_API::isHttps() ? '{{Oui}}' : '{{Non}}'),
	array('{{Mode réseau}}', config::byKey('TYPE_FREEBOX_MODE', 'Freebox_OS')),
	array('{{Application}}', config::byKey('FREEBOX_SERVER_APP_NAME', 'Freebox_OS')),
	array('{{Domotique}}', (config::byKey('TYPE_FREEBOX_TILES', 'Freebox_OS') == 'OK') ? '{{Oui}}' : '{{Non}}'),
	array('{{Accès à distance}}', ($remoteUrl != '') ? '<a href="' . htmlspecialchars($remoteUrl) . '" target="_blank">' . htmlspecialchars($remoteUrl) . '</a>' : '{{Non disponible}}', true),
	array('{{Version du plugin}}', $pluginVersion),
);

// Log : résumé de la santé à l'ouverture de la fenêtre
log::add('Freebox_OS', 'debug', '┌── :fg-success:' . __('Santé', __FILE__) . ':/fg: ──');
log::add('Freebox_OS', 'debug', '| :fg-info:───▶︎ ' . __('Démon', __FILE__) . ' ::/fg: ' . Free_API::okNok($deamonOk));
log::add('Freebox_OS', 'debug', '| :fg-info:───▶︎ ' . __('Équipements', __FILE__) . ' ::/fg: ' . $counts['total'] . ' - OK : ' . $counts['ok'] . ' - NOK : ' . $counts['nok'] . ' - ' . __('Désactivés', __FILE__) . ' : ' . $counts['disabled'] . ' - ' . __('Batterie faible', __FILE__) . ' : ' . $counts['battery']);
if (count($nokNames) > 0) {
	log::add('Freebox_OS', 'debug', '| :fg-warning:───▶︎ ' . __('Équipements NOK', __FILE__) . ' ::/fg: ' . implode(', ', $nokNames));
}
log::add('Freebox_OS', 'debug', '└────────────────────');

$colspan = 9;
?>
<form class="form-horizontal" id="md_healthFreebox">
	<fieldset>
		<div class="col-xs-12" style="margin-bottom:10px;">
			<legend style="padding-left:0;margin-left:0;"><i class="fas fa-info-circle icon_blue"></i> {{Freebox}}</legend>
			<div class="alert <?php echo $deamonOk ? 'alert-success' : 'alert-danger'; ?>" style="margin-bottom:10px;">
				<i class="fas <?php echo $deamonOk ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
				<?php echo $deamonOk ? '{{Démon : OK}}' : '{{Démon : NOK, les équipements ne sont plus mis à jour}}'; ?>
			</div>
			<table class="table table-bordered table-condensed">
				<tbody>
					<?php
					// Deux informations par ligne, "-" si vide (même présentation que la page outil réseau)
					for ($i = 0; $i < count($boxInfo); $i += 2) {
						echo '<tr>';
						foreach (array($boxInfo[$i], $boxInfo[$i + 1] ?? null) as $info) {
							if ($info === null) {
								echo '<td></td><td></td>';
								continue;
							}
							$value = ($info[1] === '' || $info[1] === null) ? '-' : (!empty($info[2]) ? $info[1] : htmlspecialchars($info[1]));
							echo '<td style="width:20%;font-weight:bold;">' . $info[0] . '</td><td>' . $value . '</td>';
						}
						echo '</tr>';
					}
					?>
				</tbody>
			</table>
		</div>
		<div class="clearfix"></div>

		<div class="col-xs-12">
			<legend style="padding-left:0;margin-left:0;"><i class="fas fa-medkit icon_blue"></i> {{Équipements}}</legend>
			<div style="margin-bottom:10px;">
				<span class="label label-info" style="font-size:1em;">{{Total}} : <?php echo $counts['total']; ?></span>
				<span class="label label-success" style="font-size:1em;">{{OK}} : <?php echo $counts['ok']; ?></span>
				<span class="label label-<?php echo $counts['nok'] > 0 ? 'danger' : 'default'; ?>" style="font-size:1em;">{{NOK}} : <?php echo $counts['nok']; ?></span>
				<span class="label label-<?php echo $counts['disabled'] > 0 ? 'warning' : 'default'; ?>" style="font-size:1em;">{{Désactivés}} : <?php echo $counts['disabled']; ?></span>
				<span class="label label-<?php echo $counts['battery'] > 0 ? 'danger' : 'default'; ?>" style="font-size:1em;">{{Batterie faible}} : <?php echo $counts['battery']; ?></span>
				<input class="form-control input-sm pull-right" id="in_healthSearch" placeholder="{{Rechercher}}" style="width:250px;" />
			</div>
			<div class="table-responsive">
				<table class="table table-bordered table-condensed" id="table_healthFreebox_OS">
					<thead>
						<tr>
							<td style="width:45px;"></td>
							<td>{{Équipement}}</td>
							<td class="hidden-xs">{{ID}}</td>
							<td>{{LogicalId}}</td>
							<td>{{Type d'équipement}}</td>
							<td>{{Type d'action}}</td>
							<td>{{Statut}}</td>
							<td>{{Batterie}}</td>
							<td>{{Dernière communication}}</td>
						</tr>
					</thead>
					<tbody>
						<?php
						if ($counts['total'] == 0) {
							echo '<tr><td colspan="' . $colspan . '" class="text-center">{{Aucun équipement}}</td></tr>';
						}
						foreach ($rows as $row) {
							// Ligne d'en-tête d'objet
							if (isset($row['object'])) {
								echo '<tr class="healthObject"><td colspan="' . $colspan . '" style="font-weight:bold;">' . $row['icon'] . ' ' . htmlspecialchars($row['object']) . ' <span class="text-muted">(' . $row['count'] . ')</span></td></tr>';
								continue;
							}
							$eqLogic = $row['eqLogic'];
							$disabled = $row['enabled'] ? '' : ' disableCard';
							$created = $eqLogic->getConfiguration('createtime');
							echo '<tr class="healthEq">';
							echo '<td class="text-center' . $disabled . '"><img src="' . $row['image'] . '" height="35" width="35" alt=""' . ((strpos($row['image'], 'data/img/icons/') !== false && substr($row['image'], -9) !== '_card.png') ? ' style="background-color:#f4f4f4;border-radius:6px;padding:2px;"' : '') . ' /></td>';
							echo '<td><a href="' . $eqLogic->getLinkToConfiguration() . '" style="text-decoration:none;">' . htmlspecialchars($eqLogic->getName()) . '</a>'
								. ($created != '' ? '<br/><small class="text-muted hidden-xs">{{Créé le}} ' . htmlspecialchars($created) . '</small>' : '') . '</td>';
							echo '<td class="hidden-xs">' . $eqLogic->getId() . '</td>';
							echo '<td>' . (($eqLogic->getConfiguration('logicalID') != '') ? htmlspecialchars($eqLogic->getConfiguration('logicalID')) : '-') . '</td>';
							echo '<td>' . (($row['type'] != '') ? htmlspecialchars($row['type']) : '-') . '</td>';
							echo '<td>' . (($eqLogic->getConfiguration('action') != '') ? htmlspecialchars($eqLogic->getConfiguration('action')) : '-') . '</td>';
							echo '<td><span class="label label-' . $row['status'][1] . '" style="font-size:1em;">' . $row['status'][0] . '</span></td>';
							echo '<td>' . $row['battery'] . '</td>';
							echo '<td><span class="label label-' . $row['age'][1] . '" style="font-size:1em;" title="' . htmlspecialchars($row['lastCom']) . '">' . $row['age'][0] . '</span></td>';
							echo '</tr>';
						}
						?>
					</tbody>
				</table>
			</div>
		</div>
	</fieldset>
</form>

<style>
	#table_healthFreebox_OS td {
		vertical-align: middle;
	}

	#table_healthFreebox_OS tr.healthObject td {
		background-color: rgba(var(--contrast-color, 128, 128, 128), .07);
	}

	#table_healthFreebox_OS .label {
		cursor: default;
	}
</style>

<script>
	// Recherche : filtre les équipements et masque les objets sans résultat
	$('#in_healthSearch').on('keyup', function() {
		var search = $(this).val().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
		var header = null;
		var visible = 0;
		$('#table_healthFreebox_OS tbody tr').each(function() {
			var tr = $(this);
			if (tr.hasClass('healthObject')) {
				if (header) {
					header.toggle(visible > 0);
				}
				header = tr;
				visible = 0;
				return;
			}
			if (!tr.hasClass('healthEq')) {
				return;
			}
			var text = tr.text().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
			var show = (search == '' || text.indexOf(search) >= 0 || (header && header.text().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').indexOf(search) >= 0));
			tr.toggle(show);
			if (show) {
				visible++;
			}
		});
		if (header) {
			header.toggle(visible > 0);
		}
	});
</script>
