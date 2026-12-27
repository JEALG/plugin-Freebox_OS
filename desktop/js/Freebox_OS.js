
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

/*
* Permet la réorganisation des commandes dans l'équipement
*/
$("#table_cmd").sortable({axis: "y", cursor: "move", items: ".cmd", placeholder: "ui-state-highlight", tolerance: "intersect", forcePlaceholderSize: true});

/*
* Fonction spécifique Freebox
*/

$('.cmdAction[data-action=add]').on('click', function() {
	addCmdToTable()
	$('.cmd:last .cmdAttr[data-l1key=type]').trigger('change')
	jeeFrontEnd.modifyWithoutSave = true
  })

$('body').off('Freebox_OS::camera').on('Freebox_OS::camera', function (_event, _options) {
	var camera = JSON.parse(_options);

	//bootbox.confirm("{{Une caméra Freebox a été détectée (<b>" + camera.name + "</b>)<br>Voulez-vous l’ajouter au Plugin Caméra ?}}", function (result) {
		//if (result) {
			$.ajax({
				type: 'POST',
				url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
				data: {
					action: 'createCamera',
					name: camera.name,
					id: camera.id,
					room: camera.room,
					url: camera.url
				},
				dataType: 'json',
				global: true,
				error: function (request, status, error) {},
				success: function (data) {
					if (data.state != 'ok') {
						jeedomUtils.showAlert({
							message: data.result,
							level: 'danger'
						});
						return;
					}
					var cameraName = $('<div>').text(camera.name).html(); // échappe le nom venant de la Freebox
					jeedomUtils.showAlert({
						message: '{{La caméra}} ( <b>' + cameraName + '</b> ) {{a été ajoutée avec succès}}',
						level: 'success'
					});
					window.location.reload();
				}
			});
		//}
	//});
});

$('.authentification').on('click', function () {
    jeeDialog.dialog({
        // Fenêtre propre à l'assistant : sa hauteur est ajustée au contenu de l'étape,
        // ce réglage ne doit pas toucher la fenêtre jee_modal partagée avec le core
        id: 'md_fbxPair',
        title: '{{Authentification Freebox}}',
        // Taille adaptée à l'assistant (contenu limité à 1100 px de large)
        width: Math.min(1160, window.innerWidth - 40),
        height: Math.min(940, window.innerHeight - 40),
        contentUrl: 'index.php?v=d&plugin=Freebox_OS&modal=authentification'
    });
})

$('.health').on('click', function () {
    jeeDialog.dialog({
        id: 'jee_modal',
        title: '{{Santé Freebox}}',
        width: Math.min(1500, window.innerWidth - 40),
        height: Math.min(870, window.innerHeight - 40),
        contentUrl: 'index.php?v=d&plugin=Freebox_OS&modal=health'
    });
})

// Recherche lancée depuis la page du plugin (équipements standards, contrôle parental) : page rechargée à la fin dans tous les cas
// (réponse en erreur ou délai dépassé : la recherche a pu se terminer côté serveur, les nouveaux équipements s'affichent quand même)
function freeboxSearch(_action, _startMessage, _errorMessage) {
	jeedomUtils.showAlert({
		message: _startMessage,
		level: 'warning'
	});
	$.ajax({
		type: 'POST',
		async: true,
		url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
		data: {
			action: _action
		},
		dataType: 'json',
		global: false,
		error: function (request, status, error) {
			jeedomUtils.showAlert({
				message: _errorMessage,
				level: 'danger'
			});
			setTimeout(function () {
				window.location.reload();
			}, 3000);
		},
		success: function (data) {
			if (data.state != 'ok') {
				jeedomUtils.showAlert({
					message: _errorMessage + ' : ' + data.result,
					level: 'danger'
				});
				setTimeout(function () {
					window.location.reload();
				}, 3000);
				return;
			}
			// Réinitialisation de l'affichage : résultat affiché avant le rechargement de la page
			if (_action == 'ResetDisplay' && data.result && data.result.eq !== undefined) {
				jeedomUtils.showAlert({
					message: '{{Affichage réinitialisé}} : ' + data.result.eq + ' {{équipement(s)}}, ' + data.result.cmd + ' {{commande(s) modifiée(s)}}',
					level: 'success'
				});
				setTimeout(function () {
					window.location.reload();
				}, 2500);
				return;
			}
			// Message de succès visible avant le rechargement de la page
			jeedomUtils.showAlert({
				message: '{{Opération réalisée avec succès.}}',
				level: 'success'
			});
			setTimeout(function () {
				window.location.reload();
			}, 2500);
		}
	});
}

$('.eqLogicAction[data-action=eqlogic_standard]').on('click', function () {
	freeboxSearch('SearchArchi', '{{Recherche des Équipements standards}}', '{{Erreur recherche des Équipements standards}}');
});

$('.eqLogicAction[data-action=control_parental]').on('click', function () {
	freeboxSearch('SearchParental', '{{Recherche Contrôle Parental}}', '{{Erreur recherche Contrôle Parental}}');
});

// Réinitialisation de l'affichage des équipements standards (après confirmation)
$('.eqLogicAction[data-action=reset_display]').on('click', function () {
	jeeDialog.confirm('{{Afficher tous les équipements standards et remettre l affichage d origine de leurs commandes (icônes, widgets, visibilité, ordre) ? Les réglages d affichage faits sur ces commandes seront perdus.}}', function (result) {
		if (!result) return;
		freeboxSearch('ResetDisplay', '{{Réinitialisation de l affichage en cours}}', '{{Erreur lors de la réinitialisation de l affichage}}');
	});
});

$('.eqLogicAction[data-action=search_debugTile]').on('click', function () {
	jeedomUtils.showAlert({
		message: '{{Recherche Debug Tiles}}',
		level: 'warning'
	});
	$.ajax({
		type: 'POST',
		async: true,
		url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
		data: {
			action: 'SearchDebugTile'
		},
		dataType: 'json',
		global: false,
		error: function (request, status, error) {
			jeedomUtils.showAlert({
				message: '{{Erreur recherche Debug Tiles}}',
				level: 'danger'
			});
		},
		success: function (data) {
			jeedomUtils.showAlert({
				message: "{{Opération réalisée avec succès. Vous pouvez télécharger les logs}}",
				level: 'success'

			});
			setTimeout(function () {
				window.location.reload();
			}, 2500);
		}
	});

});

$('.eqLogicAction[data-action=tile]').on('click', function () {
	jeedomUtils.showAlert({
		message: '{{Recherche des Tiles}}',
		level: 'warning'
	});
	$.ajax({
		type: 'POST',
		async: true,
		url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
		data: {
			action: 'SearchTile'
		},
		dataType: 'json',
		global: false,
		error: function (request, status, error) {
			jeedomUtils.showAlert({
				message: '{{Erreur recherche des Tiles}}',
				level: 'danger'
			});
		},
		success: function (data) {
			jeedomUtils.showAlert({
				message: "{{Opération réalisée avec succès. Appuyez sur Ctrl + F5 (sur Mac CMD + R) si votre écran ne s'est pas actualisé}}",
				level: 'success'

			});
			if (!data.result) {
				//window.location.reload();
			}
		}
	});

});

$('.Equipement').on('click', function () {
	jeedomUtils.showAlert({
		message: '{{Recherche des commandes}}',
		level: 'warning'
	});
	$.ajax({
		type: 'POST',
		async: true,
		url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
		data: {
			action: 'Search',
			search: $('.eqLogicAttr[data-l1key=configuration][data-l2key=logicalID]').value()
		},
		dataType: 'json',
		global: false,
		error: function (request, status, error) {
			jeedomUtils.showAlert({
				message: '{{Erreur recherche des commandes}}',
				level: 'danger'
			});

		},
		success: function (data) {
			jeedomUtils.showAlert({
				message: "{{Opération réalisée avec succès.}}",
				level: 'success'

			});
			setTimeout(function () {
				location.reload();
			}, 2500);
		}
	});
});

$('.eqLogicAttr[data-l1key=configuration][data-l2key=logicalID]').on('change', function () {
	$icon = $('.eqLogicAttr[data-l1key=configuration][data-l2key=logicalID]').value();
	$icon_type = $('.eqLogicAttr[data-l1key=configuration][data-l2key=type]').value();
	$icon_type2 = $('.eqLogicAttr[data-l1key=configuration][data-l2key=type2]').value();
	setupCron($icon,$icon_type);
	switch ($icon) {
		case 'airmedia':
		case 'connexion':
		case 'downloads':
		case 'homeadapters':
		case 'LCD':
		case 'system':
		case 'disk':
		case 'phone':
		case 'wifi':
		case 'player':
		case 'management':
		case 'network':
		case 'netshare':
		case 'networkwifiguest':
		case 'vpn_server':
		case 'vpn_client':
			$('#img_device').attr("src", 'plugins/Freebox_OS/core/img/' + $icon + '.png');
			break;
		default:
			$('#img_device').attr("src", 'plugins/Freebox_OS/core/img/' + $icon_type + '.png');
			break;
	}
});
$('.eqLogicAttr[data-l1key=configuration][data-l2key=type2]').on('change', function () {
	$icon_type2 = $('.eqLogicAttr[data-l1key=configuration][data-l2key=type2]').value();
	$icon_type = $('.eqLogicAttr[data-l1key=configuration][data-l2key=type]').value();
	switch ($icon_type2) {
		case 'kfb':
			$('#img_device').attr("src", 'plugins/Freebox_OS/core/img/' + $icon_type + '.png');
			break;
		case 'dws':
		case 'plug':
		case 'opener':
		case 'basic_shutter':
		case 'shutter':
			$('#img_device').attr("src", 'plugins/Freebox_OS/core/img/' + $icon_type2 + '.png');
			break;
	}

});

//setupPage();
/*
* Fonction permettant l'affichage des commandes dans l'équipement
*/
function addCmdToTable(_cmd) {
	if (!isset(_cmd)) {
		var _cmd = {};
	}
	if (!isset(_cmd.configuration)) {
		_cmd.configuration = {};
	}
	if (init(_cmd.logicalId) == 'refresh') {
		return;
	}
	var template = $('.eqLogicAttr[data-l1key=configuration][data-l2key=logicalID]').value();
	switch (template) {
		case 'airmedia':
		case 'connexion':
		case 'disk':
		case 'downloads':
		case 'homeadapters':
		case 'LCD':
		case 'network':
		case 'netshare':
		case 'management':
		case 'networkwifiguest':
		case 'system':
		case 'wifi':
		case 'phone':
			$('.Equipement').show();
			break;
		default:
			$('.Equipement').hide();
			break;
	}
	var tr = '<tr class="cmd" data-cmd_id="' + init(_cmd.id) + '">';
	tr += '<td class="hidden-xs">'
	tr += '<span class="cmdAttr" data-l1key="id"></span>'
	tr += '</td>'
	tr += '<td>'
	tr += '<div class="input-group">'
	tr += '<input class="cmdAttr form-control input-sm roundedLeft" data-l1key="name" placeholder="{{Nom de la commande}}">'
	tr += '<span class="input-group-btn"><a class="cmdAction btn btn-sm btn-default" data-l1key="chooseIcon" title="{{Choisir une icône}}"><i class="fas fa-icons"></i></a></span>'
	tr += '<span class="cmdAttr input-group-addon roundedRight" data-l1key="display" data-l2key="icon" style="font-size:19px;padding:0 5px 0 0!important;"></span>'
	tr += '</div>'
	tr += '<select class="cmdAttr form-control input-sm" data-l1key="value" style="display:none;margin-top:5px;" title="{{Commande information liée}}">'
	tr += '<option value="">{{Aucune}}</option>'
	tr += '</select>'
	tr += '</td>'
	tr += '<td>'
	tr += '<span class="type" type="' + init(_cmd.type) + '">' + jeedom.cmd.availableType() + '</span>'
	tr += '<span class="subType" subType="' + init(_cmd.subType) + '"></span>'
	tr += '</td>'
	tr += '<td>'
	tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked/>{{Afficher}}</label> '
	tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized" checked/>{{Historiser}}</label> '
	tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="display" data-l2key="invertBinary"/>{{Inverser}}</label> '
	if ((init(_cmd.type) == 'action' && init(_cmd.subType) == 'slider')) {
		tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="configuration" data-l2key="invertslide"/>{{Inverser Curseur}}</label> ';
	}
	tr += '<div style="margin-top:7px;">'
	tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="minValue" placeholder="{{Min}}" title="{{Min}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
	tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="maxValue" placeholder="{{Max}}" title="{{Max}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
	tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="unite" placeholder="{{Unité}}" title="{{Unité}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
	tr += '</div>'
	tr += '</td>'
	tr += '<td>';
	tr += '<span class="cmdAttr" data-l1key="htmlstate"></span>';
	tr += '</td>';
	tr += '<td>'
	if (is_numeric(_cmd.id)) {
		tr += '<a class="btn btn-default btn-xs cmdAction" data-action="configure" title="{{Configuration avancée}}"><i class="fas fa-cogs"></i></a> '
		tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fas fa-rss"></i> {{Tester}}</a>'
	}
	tr += '<i class="fas fa-minus-circle pull-right cmdAction cursor" data-action="remove" title="{{Supprimer la commande}}"></i></td>'
	tr += '</tr>'
	
	$('#table_cmd tbody').append(tr)
	var tr = $('#table_cmd tbody tr').last()
	jeedom.eqLogic.buildSelectCmd({
		id: $('.eqLogicAttr[data-l1key=id]').value(),
		filter: { type: 'info' },
		error: function (error) {
			jeedomUtils.showAlert({ message: error.message, level: 'danger' })
		},
		success: function (result) {
			tr.find('.cmdAttr[data-l1key=value]').append(result)
			tr.setValues(_cmd, '.cmdAttr')
			jeedom.cmd.changeType(tr, init(_cmd.subType))
		}
	})
}

function setupCron($icon, $icon_type) {
	$.ajax({
		type: "POST",
		url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
		data: {
			action: "GetSettingTiles",
		},
		dataType: 'json',
		error: function (request, status, error) {
			handleAjaxError(request, status, error);
		},
		success: function (data) {
			let cronTiles = data.result.CronTiles;
			if ($icon_type === 'VM' || $icon_type === 'parental' || $icon_type === 'player' || $icon_type === 'freeplug') {
				$icon = $icon_type;
			}
			// Affichage par défaut
			$('.WS_STATUS').hide();
			$('.IPV').hide();
			$('.VM_CONTROL').hide();
			$('.AIRMEDIA_SIZE').hide();
			$('.PLAYER_REMOTE').hide();
			$('.ADD_EQLOGIC').hide();
			$('#CRON_TILES').show();
			$('#CRON_TILES_INFO').hide();
			switch ($icon) {
				case 'network':
				case 'networkwifiguest':
					$('.IPV').show();
					$('.ADD_EQLOGIC').show();
					showWebSocketStatus('LAN');
					break;
				case 'disk':
					$('.ADD_EQLOGIC').show();
					break;
				case 'homeadapters':
					$('.ADD_EQLOGIC').show();
					break;
				case 'airmedia':
					$('.AIRMEDIA_SIZE').show();
					break;
				case 'player':
					$('.PLAYER_REMOTE').show();
					break;
				case 'freeplug':
				case 'parental':
				case 'netshare':
				case 'system':
				case 'phone':
				case 'downloads':
				case 'connexion':
				case 'wifi':
				case 'LCD':
				case 'management':
					// Équipements standards : affichage par défaut
					break;
				case 'VM':
					$('.VM_CONTROL').show();
					showWebSocketStatus('VM');
					break;
				default:
					// Tiles : cron propre masqué si le cron global des tiles est actif
					if (cronTiles == "1") {
						$('#CRON_TILES').hide();
						$('#CRON_TILES_INFO').show();
					}
					break;
			}
		}
	});
}

// État du WebSocket (LAN : appareils réseau, VM : machines virtuelles) sur la page de l'équipement
function showWebSocketStatus(type) {
	$('.WS_STATUS').show();
	$('#span_wsStatus').attr('class', 'label label-default').text('{{Chargement...}}');
	$('#span_wsStatusInfo').text('');
	$.ajax({
		type: "POST",
		url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
		data: {
			action: "GetWebSocketStatus",
			type: type
		},
		dataType: 'json',
		global: false,
		error: function () {
			$('#span_wsStatus').attr('class', 'label label-default').text('{{Inconnu}}');
		},
		success: function (data) {
			if (data.state != 'ok') {
				$('#span_wsStatus').attr('class', 'label label-default').text('{{Inconnu}}');
				return;
			}
			var ws = data.result;
			var label = {
				connected: ['label-success', '{{Actif}}'],
				disconnected: ['label-warning', '{{Déconnecté}}'],
				stopped: ['label-danger', '{{Arrêté}}'],
				incompatible: ['label-default', '{{Non disponible}}']
			}[ws.status] || ['label-default', '{{Inconnu}}'];
			var info = '';
			switch (ws.status) {
				case 'connected':
					info = '{{Connecté depuis le}} ' + ws.since;
					break;
				case 'disconnected':
					info = '{{Reconnexion en cours}}' + (ws.reason ? ' (' + ws.reason + ')' : '');
					break;
				case 'stopped':
					info = '{{Le démon est arrêté}}';
					break;
				case 'incompatible':
					info = (type == 'LAN') ? '{{Box non compatible ou en mode bridge : relancer le scan des équipements standards}}' : '{{Box non compatible avec les VM}}';
					break;
			}
			$('#span_wsStatus').attr('class', 'label ' + label[0]).text(label[1]);
			$('#span_wsStatusInfo').text(info);
		}
	});
}

// Appelé par le core après l'affichage de l'équipement : image du profil pour les contrôles parentaux
function printEqLogic(_eqLogic) {
	$('#img_device').removeClass('freeboxOS_profileRaw');
	if (_eqLogic && _eqLogic.configuration && _eqLogic.configuration.type === 'parental' && _eqLogic.configuration.profile_icon) {
		var icon = _eqLogic.configuration.profile_icon;
		$('#img_device').attr('src', icon);
		// Image brute (sans cadre généré) : fond clair (style dans desktop/php/Freebox_OS.php)
		if (icon.slice(-9) !== '_card.png') {
			$('#img_device').addClass('freeboxOS_profileRaw');
		}
	}
}
