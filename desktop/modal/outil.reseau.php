<?php
// Fenêtre ouverte depuis le widget : lecture seule pour les utilisateurs non administrateurs
if (!isConnect()) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$readOnly = !isConnect('admin');
?>
<form class="form-horizontal">
    <fieldset>
        <div class="col-xs-12" id="hostInfo" style="margin-bottom:10px;">
            <legend style="padding-left:0;margin-left:0;"><i class="fas fa-info-circle icon_blue"></i> {{Informations de l'appareil}}</legend>
            <div id="hostInfo_alert"></div>
            <table class="table table-bordered table-condensed" id="table_hostInfo">
                <tbody>
                    <tr>
                        <td colspan="4" class="text-center">{{Chargement...}}</td>
                    </tr>
                </tbody>
            </table>
            <div class="text-center" id="hostInfo_icon"></div>
        </div>
        <div class="clearfix"></div>
        <ul class="nav nav-tabs expertModeVisible" role="tablist">
            <li class="active"><a href="#PortForwarding" role="tab" data-toggle="tab"><i class="fas fa-ethernet icon_blue"></i> {{Gestion des ports}}</a></li>
        </ul>
        <div class="tab-content" id="outilReseau_tabs">
            <div class="tab-pane active" id="PortForwarding">
                <br />
                <div class="EnregistrementDisplay">
                    <br />
                </div>
                <div class="table-responsive">
                    <table id="table_redir" class="table table-bordered table-condensed">
                        <thead>
                            <tr>
                                <td>{{ID}}</td>
                                <td style="width: 70px;">{{Activer}}</td>
                                <td>{{IP source}}</td>
                                <td>{{Port de début}}</td>
                                <td>{{Port de Fin}}</td>
                                <td>{{Type}}</td>
                                <td>{{IP Destination}}</td>
                                <td>{{Port de destination}}</td>
                                <td>{{Commentaires}}</td>
                                <td>{{Nom dans les scénarios}}</td>
                                <td></td>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                        <tfoot>
                            <tr class="newRedir">
                                <td></td>
                                <td></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="src_ip" style="min-width:120px;" placeholder="{{Toutes}}" /></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="wan_port_start" type="number" min="1" max="65535" style="width:90px;" placeholder="{{Port (1-65535)}}" /></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="wan_port_end" type="number" min="1" max="65535" style="width:90px;" placeholder="{{Vide = port de début}}" title="{{Vide = port de début}}" /></td>
                                <td>
                                    <select class="newRedirAttr form-control input-sm" data-l1key="ip_proto" style="min-width:80px;">
                                        <option value="tcp">TCP</option>
                                        <option value="udp">UDP</option>
                                    </select>
                                </td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="lan_ip" style="min-width:130px;" placeholder="{{IP de l'appareil}}" /></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="lan_port" type="number" min="1" max="65535" style="width:90px;" placeholder="{{Vide = port de début}}" title="{{Vide = port de début}}" /></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="comment" placeholder="{{Commentaire}}" /></td>
                                <td></td>
                                <td><a class="btn btn-sm btn-primary" data-action="AddPortForwarding" title="{{Ajouter}}"><i class="fas fa-plus-circle"></i></a></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <!-- Scénarios : commandes de Gestion réseau qui activent / désactivent une redirection existante -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> {{Dans un scénario, utiliser les commandes "Activer redirection de port" ou "Désactiver redirection de port" de l'équipement Gestion réseau, et choisir la redirection par son nom (colonne "Nom dans les scénarios"). L'info "Redirections de ports actives" donne les noms des redirections activées.}}
                </div>
            </div>
        </div>
    </fieldset>
</form>


<script>
    // Styles communs des widgets et de cette fenêtre (desktop/css/Freebox_OS.css), chargés une seule fois par page
    if (!document.getElementById('fbx-widget-css')) {
        var fbxCss = document.createElement('link');
        fbxCss.id = 'fbx-widget-css';
        fbxCss.rel = 'stylesheet';
        fbxCss.href = 'plugins/Freebox_OS/desktop/css/Freebox_OS.css?v=<?php echo (int) @filemtime(__DIR__ . '/../css/Freebox_OS.css'); ?>'; // version = date du fichier : nouveau style chargé après une mise à jour
        document.head.appendChild(fbxCss);
    }
    // Utilisateur non administrateur : affichage seul (aucune modification possible, refusée aussi côté serveur)
    var outilReseauReadOnly = <?php echo $readOnly ? 'true' : 'false'; ?>;
    // Même présentation pour tous : sans les droits, champs et boutons grisés
    function lockReadOnly(_el) {
        if (outilReseauReadOnly) {
            _el.find('input, select').addBack('input, select').prop('disabled', true);
            _el.find('.btn').addBack('.btn').addClass('disabled').attr('title', '{{Réservé aux administrateurs}}');
        }
        return _el;
    }
    if (outilReseauReadOnly) {
        $('#hostInfo').before($('<div class="alert alert-info col-xs-12">').append($('<i class="fas fa-lock">'), ' {{Lecture seule : les modifications sont réservées aux administrateurs}}'));
        lockReadOnly($('#table_redir tfoot'));
    }

    // Titre de la fenêtre (traduit ici : les templates de widget ne passent pas par les traductions du plugin)
    // On ne remplace que le texte du titre : innerHTML sur la barre de titre effaçait aussi l'icône > du core
    try {
        var titleBar = jeeDialog.get('#jee_modal', 'title');
        var titleText = '{{Paramètres de l\'appareil connecté}}';
        var titleSpan = titleBar.querySelector('span.title');
        if (titleSpan) {
            titleSpan.textContent = titleText;
        } else {
            // Sinon : remplacement du seul nœud texte, les icônes sont conservées
            var textNode = Array.from(titleBar.childNodes).find(function(node) {
                return node.nodeType === Node.TEXT_NODE;
            });
            if (textNode) {
                textNode.textContent = titleText;
            } else {
                titleBar.appendChild(document.createTextNode(titleText));
            }
        }
    } catch (e) {}

    function loadHostInfo() {
        $.ajax({
            type: 'POST',
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: {
                action: 'HostInfo',
                id: SelectEquipement
            },
            dataType: 'json',
            global: false,
            error: function(request, status, error) {
                $('#table_hostInfo tbody td').text('{{Informations indisponibles}}');
            },
            success: function(data) {
                if (data.state != 'ok') {
                    $('#table_hostInfo tbody td').text(data.result);
                    return;
                }
                fillHostInfo(data.result);
            }
        });
    }

    // Type de périphérique modifiable : liste des types de la box + bouton d'enregistrement (texte seul si la liste est absente)
    function hostTypeSelect(_info, _text) {
        if (!Array.isArray(_info.host_types) || _info.host_types.length == 0) {
            return _text;
        }
        var select = $('<select class="form-control input-sm hostInfo_field" id="hostInfo_type">');
        var found = false;
        _info.host_types.forEach(function(item) {
            select.append($('<option>').val(item.type).text(item.name));
            found = found || item.type == _info.host_type;
        });
        if (!found && _info.host_type) {
            select.prepend($('<option>').val(_info.host_type).text(_info.host_type));
        }
        select.val(_info.host_type || '');
        var button = $('<a class="btn btn-sm btn-success hostInfo_button" data-action="UpdateHostType">')
            .append($('<i class="fas fa-check">'), ' {{Appliquer}}');
        return $('<span class="hostInfo_ctrl">').append(select, button);
    }

    // Informations de l'appareil affichées (valeurs actuelles pour les confirmations)
    var hostInfoData = {};

    // Modification de l'appareil : faite par Gestion réseau (Free_Update::update_management), comme depuis son widget
    function hostApply(_params, _message, _confirm) {
        var send = function() {
            $.ajax({
                type: 'POST',
                url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                data: $.extend({
                    action: 'HostApply',
                    id: SelectEquipement
                }, _params),
                dataType: 'json',
                global: false,
                error: function(request, status, error) {
                    handleAjaxError(request, status, error, $('#hostInfo_alert'));
                },
                success: function(data) {
                    if (data.state != 'ok') {
                        jeedomUtils.showAlert({
                            message: data.result,
                            level: 'danger'
                        });
                        return;
                    }
                    jeedomUtils.showAlert({
                        message: _message,
                        level: 'success'
                    });
                    loadHostInfo();
                }
            });
        };
        if (_confirm) {
            jeeDialog.confirm(_confirm, function(result) {
                if (result) {
                    send();
                }
            });
            return;
        }
        send();
    }

    $('#table_hostInfo').on('click', '[data-action=UpdateHostType]', function() {
        hostApply({
            method: 'DEVICE',
            host_type: $('#hostInfo_type').val()
        }, '{{Type de périphérique modifié}}');
    });

    // Contrôle parental : profil de l'appareil (un seul profil par appareil) ou aucun profil
    function parentalSelect(_info) {
        if (!Array.isArray(_info.profiles) || _info.profiles.length == 0) {
            return _info.parental || '';
        }
        var select = $('<select class="form-control input-sm hostInfo_field" id="hostInfo_profile">')
            .append($('<option value="none">').text('{{Aucun profil}}'));
        _info.profiles.forEach(function(profile) {
            select.append($('<option>').val(profile.id).text(profile.name));
        });
        select.val(_info.parental_id || 'none');
        var button = $('<a class="btn btn-sm btn-success hostInfo_button" data-action="UpdateProfile">')
            .append($('<i class="fas fa-check">'), ' {{Appliquer}}');
        return $('<span class="hostInfo_ctrl">').append(select, button);
    }

    $('#table_hostInfo').on('click', '[data-action=UpdateProfile]', function() {
        var profile = $('#hostInfo_profile').val();
        var current = String(hostInfoData.parental_id || '');
        if (profile == (current || 'none')) {
            return;
        }
        // Déjà dans un autre profil : il en sera retiré
        var confirm = (current && profile != 'none') ? '{{Attention, cet appareil appartient déjà au profil}} "' + (hostInfoData.parental || current) + '". {{En l\'ajoutant il sera automatiquement retiré du profil auquel il appartient déjà. Voulez-vous continuer ?}}' : null;
        hostApply({
            method: 'PROFILE',
            profile_id: profile
        }, '{{Contrôle parental}} : {{modification enregistrée}}', confirm);
    });

    // Liste blanche / noire modifiable : Oui / Non + commentaire + bouton d'enregistrement
    function macFilterSelect(_list, _enabled, _comment) {
        var select = $('<select class="form-control input-sm hostInfo_macFilter">').attr('data-list', _list)
            .append($('<option value="1">').text('{{Oui}}'))
            .append($('<option value="0">').text('{{Non}}'))
            .val(_enabled ? '1' : '0');
        var comment = $('<input type="text" class="form-control input-sm hostInfo_field hostInfo_macFilterComment">')
            .attr('data-list', _list)
            .attr('placeholder', '{{Commentaire}}')
            .val(_comment || '')
            .prop('disabled', !_enabled);
        // Commentaire utile seulement si l'appareil est dans la liste
        select.on('change', function() {
            comment.prop('disabled', $(this).val() != '1');
        });
        var button = $('<a class="btn btn-sm btn-success hostInfo_button" data-action="UpdateMacFilter">').attr('data-list', _list)
            .append($('<i class="fas fa-check">'), ' {{Appliquer}}');
        return $('<span class="hostInfo_ctrl">').append(select, comment, button);
    }

    $('#table_hostInfo').on('click', '[data-action=UpdateMacFilter]', function() {
        var list = $(this).attr('data-list');
        var other = (list == 'whitelist') ? 'blacklist' : 'whitelist';
        var enabled = $('.hostInfo_macFilter[data-list=' + list + ']').val() == '1';
        // Retrait demandé alors que l'appareil n'est pas dans cette liste : rien à faire ("Aucune liste" le retirerait de l'autre)
        if (!enabled && !hostInfoData[list]) {
            return;
        }
        // Une seule liste par appareil : confirmation s'il est déjà dans l'autre liste (il en sera retiré)
        var confirm = (enabled && hostInfoData[other]) ? '{{Cet appareil est déjà dans la liste}} "' + (other == 'whitelist' ? '{{Liste blanche}}' : '{{Liste noire}}') + '". {{Il en sera retiré. Voulez-vous continuer ?}}' : null;
        hostApply({
            method: 'MAC_FILTER',
            mac_filter: enabled ? list : 'none',
            comment: enabled ? $('.hostInfo_macFilterComment[data-list=' + list + ']').val() : ''
        }, (list == 'whitelist' ? '{{Liste blanche}}' : '{{Liste noire}}') + ' : {{modification enregistrée}}', confirm);
    });

    // IP fixe (bail DHCP statique) : Oui / Non + adresse IPv4 + commentaire + bouton d'enregistrement
    function staticLeaseControl(_info) {
        // Adresse proposée : celle du bail, sinon l'IPv4 actuelle de l'appareil
        var currentIp = _info.static_lease_ip || ((Array.isArray(_info.ipv4) && _info.ipv4.length > 0) ? _info.ipv4[0] : '');
        var select = $('<select class="form-control input-sm hostInfo_macFilter" id="hostInfo_leaseEnabled">')
            .append($('<option value="1">').text('{{Oui}}'))
            .append($('<option value="0">').text('{{Non}}'))
            .val(_info.static_lease ? '1' : '0');
        var ip = $('<input type="text" class="form-control input-sm hostInfo_ip" id="hostInfo_leaseIp">')
            .attr('placeholder', '{{Adresse IPv4}}')
            .val(currentIp);
        var comment = $('<input type="text" class="form-control input-sm hostInfo_field" id="hostInfo_leaseComment">')
            .attr('placeholder', '{{Commentaire}}')
            .val(_info.static_lease_comment || '');
        var toggle = function() {
            var on = select.val() == '1';
            ip.prop('disabled', !on);
            comment.prop('disabled', !on);
        };
        select.on('change', toggle);
        toggle();
        var button = $('<a class="btn btn-sm btn-success hostInfo_button" data-action="UpdateStaticLease">')
            .append($('<i class="fas fa-check">'), ' {{Appliquer}}');
        return $('<span class="hostInfo_ctrl">').append(select, ip, comment, button);
    }

    $('#table_hostInfo').on('click', '[data-action=UpdateStaticLease]', function() {
        var enabled = $('#hostInfo_leaseEnabled').val() == '1';
        var ip = String($('#hostInfo_leaseIp').val() || '').trim();
        if (!enabled && !hostInfoData.static_lease) {
            return;
        }
        if (enabled && !/^(25[0-5]|2[0-4]\d|1?\d?\d)(\.(25[0-5]|2[0-4]\d|1?\d?\d)){3}$/.test(ip)) {
            jeedomUtils.showAlert({
                message: '{{Adresse IPv4 invalide}}',
                level: 'danger'
            });
            return;
        }
        // IP fixe déjà définie avec une autre adresse : confirmation avant de la remplacer
        var confirm = (enabled && hostInfoData.static_lease && hostInfoData.static_lease_ip && hostInfoData.static_lease_ip != ip) ? '{{Cet appareil a déjà l\'IP fixe}} "' + hostInfoData.static_lease_ip + '". {{Voulez-vous la remplacer ?}}' : null;
        hostApply({
            method: 'LEASE',
            add_del_ip: enabled ? ip : 'none',
            comment: enabled ? $('#hostInfo_leaseComment').val() : ''
        }, '{{IP fixe}} : {{modification enregistrée}}', confirm);
    });

    // Données sensibles (ex. nom du réseau Wifi) : 3 premiers caractères puis *, oeil pour afficher ou masquer le texte complet
    function secretMask(_text) {
        _text = String(_text);
        return _text.substr(0, 3) + new Array(Math.max(_text.length - 3, 3) + 1).join('*');
    }

    // Adresse MAC : 3 premiers octets gardés (fabricant), les 3 suivants masqués
    function macMask(_text) {
        _text = String(_text).trim();
        var masked = _text.replace(/([0-9a-f]{2}[:-]){2}[0-9a-f]{2}$/i, '**:**:**');
        // Autre format (sans séparateur...) : même masque que le nom du réseau Wifi
        return masked !== _text ? masked : secretMask(_text);
    }

    // _mac : masque et libellés de l'oeil pour une adresse MAC (sinon nom, ex. réseau Wifi)
    function secretField(_text, _mac) {
        var mask = _mac ? macMask : secretMask;
        var showTitle = _mac ? '{{Afficher}}' : '{{Afficher le nom complet}}';
        var hideTitle = _mac ? '{{Masquer}}' : '{{Masquer le nom}}';
        var text = $('<span>').text(mask(_text));
        var icon = $('<i class="fas fa-eye cursor" style="margin-left:6px;">').attr('title', showTitle);
        icon.on('click', function() {
            var show = icon.hasClass('fa-eye');
            icon.toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show).attr('title', show ? hideTitle : showTitle);
            text.text(show ? _text : mask(_text));
        });
        return $('<span>').append(text, icon);
    }

    function fillHostInfo(_info) {
        hostInfoData = _info;
        var rows = [
            ['{{Nom}}', _info.name],
            ['{{État}}', _info.state],
            ['{{Adresse IPv4}}', _info.ipv4],
            ['{{Adresse IPv6}}', _info.ipv6],
            // Type de périphérique et catégorie sur la même ligne, sous les listes blanche / noire
            ['{{Type}}', hostTypeSelect(_info, _info.host_type || '')],
            // Catégorie du type : nom traduit par le plugin (Free_Refresh::networkTypesInfo)
            ['{{Catégorie}}', _info.host_category ? $('<span>').append(_info.host_category_icon ? $('<i>').addClass(_info.host_category_icon).css('margin-right', '6px') : '', document.createTextNode(_info.host_category)) : ''],
            // Wake on LAN à côté de l'adresse MAC qu'il utilise
            // Adresse MAC masquée par défaut, oeil pour l'afficher
            ['{{Adresse MAC}}', _info.mac ? secretField(_info.mac, true) : _info.mac],
            ['{{Wake on LAN}}', wakeOnLanControl()],
            ['{{Fabricant}}', _info.vendor],
            // Nom du réseau Wifi (SSID) masqué, oeil pour l'afficher
            ['{{Connexion}}', _info.ssid ? $('<span>').append(document.createTextNode(_info.connection + ' - '), secretField(_info.ssid)) : _info.connection],
            ['{{Contrôle parental}}', parentalSelect(_info)],
            ['{{Première activité}}', _info.first_activity],
            ['{{Dernière activité}}', _info.last_activity],
            ['{{Dernière joignabilité}}', _info.last_reachable],
            // Données reçues / envoyées par l'appareil depuis sa connexion (compteurs de la box)
            ['{{Trafic depuis la connexion}}', _info.traffic],
            // DMZ de la box vers cet appareil : interrupteur + état
            ['{{DMZ}}', dmzControl()]
        ];
        // Tous les champs restent affichés (même disposition pour tous les équipements) : "-" si vide
        rows.forEach(function(row) {
            if (!row) {
                return;
            }
            if (Array.isArray(row[1]) ? row[1].length == 0 : (row[1] === undefined || row[1] === null || row[1] === '')) {
                row[1] = '-';
            }
        });
        // Ligne de deux informations (libellé + valeur, valeur sur plusieurs lignes si tableau)
        var makeRow = function(pair) {
            var tr = $('<tr>');
            pair.forEach(function(row) {
                if (!row) {
                    tr.append($('<td>'), $('<td>'));
                    return;
                }
                var value = $('<td>');
                // 3e élément à true : valeur sur toute la largeur du tableau
                if (row[2] === true) {
                    value.attr('colspan', 3);
                }
                if (row[1] instanceof jQuery) {
                    tr.append($('<td style="width:20%;font-weight:bold;">').text(row[0]), value.append(row[1]));
                    return;
                }
                (Array.isArray(row[1]) ? row[1] : [row[1]]).forEach(function(line, index) {
                    if (index > 0) {
                        value.append('<br/>');
                    }
                    value.append(document.createTextNode(line));
                });
                tr.append($('<td style="width:20%;font-weight:bold;">').text(row[0]), value);
            });
            return tr;
        };
        // Accès réseau, sous les adresses IP : IP fixe sur toute la largeur, puis listes blanche et noire
        var access = [
            [['{{IP fixe}}', staticLeaseControl(_info), true]],
            [['{{Liste blanche}}', macFilterSelect('whitelist', _info.whitelist, _info.whitelist_comment)], ['{{Liste noire}}', macFilterSelect('blacklist', _info.blacklist, _info.blacklist_comment)]]
        ];
        var tbody = $('#table_hostInfo tbody').empty();
        // Deux informations par ligne
        for (var i = 0; i < rows.length; i += 2) {
            if (i == 4) {
                access.forEach(function(pair) {
                    tbody.append(makeRow(pair));
                });
            }
            tbody.append(makeRow([rows[i], rows[i + 1]]));
        }
        lockReadOnly(tbody);
        fillDMZ();
        // Carte de l'appareil : icône (sinon icône par défaut) et nom dans le carré ; bordure colorée si connecté, icône estompée sinon
        var card = $('<div class="hostInfo_card">')
            .addClass(_info.active ? 'hostInfo_on' : 'hostInfo_off')
            .attr('title', (_info.name ? _info.name + ' - ' : '') + (_info.active ? '{{Connecté}}' : '{{Déconnecté}}'));
        var iconBox = $('<div class="hostInfo_iconBox">');
        if (_info.icon) {
            iconBox.append($('<img>').attr('src', _info.icon).attr('alt', _info.host_type || ''));
        } else {
            iconBox.append($('<i class="fas fa-laptop hostInfo_fallback">'));
        }
        card.append(iconBox);
        // Commande historisée : clic sur l'icône = fenêtre Historique du core (connexions / déconnexions de l'appareil)
        if (_info.historized) {
            iconBox.addClass('cursor').attr('title', '{{Historique}}').on('click', function() {
                jeeDialog.dialog({
                    id: 'md_cmdHistory',
                    title: '{{Historique}}',
                    contentUrl: 'index.php?v=d&modal=cmd.history&id=' + SelectEquipement
                });
            });
        }
        card.append($('<div class="hostInfo_name">').text(_info.name || ''));
        $('#hostInfo_icon').empty().append(card);
        if (!_info.live) {
            tbody.append($('<tr>').append($('<td colspan="4" class="text-center" style="font-style:italic;">').text('{{Box injoignable : informations enregistrées lors de la dernière mise à jour}}')));
        }
    }
    loadHostInfo();

    function loadRedirTable() {
        $.ajax({
            type: 'POST',
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: {
                action: 'PortForwarding',
                id: SelectEquipement
            },
            dataType: 'json',
            global: false,
            error: function(request, status, error) {},
            success: function(data) {
                if (data.state != 'ok') {
                    jeedomUtils.showAlert({
                        message: data.result,
                        level: 'danger'
                    });
                    return;
                }
                fillRedirTable(data.result)
            }
        });
    }
    loadRedirTable();

    $('#table_redir').on('click', '[data-action=AddPortForwarding]', function() {
        var row = $(this).closest('.newRedir');
        var params = {
            action: 'AddPortForwarding',
            id: SelectEquipement
        };
        row.find('.newRedirAttr').each(function() {
            params[$(this).attr('data-l1key')] = $(this).val();
        });
        if (params.wan_port_start == '') {
            jeedomUtils.showAlert({
                message: '{{Le port de début est obligatoire}}',
                level: 'warning'
            });
            return;
        }
        var send = function() {
        $.ajax({
            type: 'POST',
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: params,
            dataType: 'json',
            global: false,
            error: function(request, status, error) {
                handleAjaxError(request, status, error, $('.EnregistrementDisplay'));
            },
            success: function(data) {
                if (data.state != 'ok') {
                    jeedomUtils.showAlert({
                        message: data.result,
                        level: 'danger'
                    });
                    return;
                }
                jeedomUtils.showAlert({
                    message: '{{Redirection ajoutée}}',
                    level: 'success'
                });
                row.find('input.newRedirAttr').val('');
                loadRedirTable();
            }
        });
        };
        // IP de destination différente de celle de l'appareil : la redirection ne sera pas affichée dans cette fenêtre (redirections de l'appareil seulement)
        var deviceIp = (Array.isArray(hostInfoData.ipv4) && hostInfoData.ipv4.length > 0) ? String(hostInfoData.ipv4[0]) : '';
        var targetIp = String(params.lan_ip || '').trim();
        if (targetIp !== '' && deviceIp !== '' && targetIp !== deviceIp) {
            jeeDialog.confirm('{{L\'IP de destination}} "' + targetIp + '" {{n\'est pas celle de cet appareil}} (' + deviceIp + '). {{La redirection ne sera pas affichée dans cette fenêtre. Voulez-vous continuer ?}}', function(result) {
                if (result) {
                    send();
                }
            });
            return;
        }
        send();
    });
    $('.lanEqLogic[data-action=PortForwarding]').on('click', function() {
        loadRedirTable();
    });

    function fillRedirTable(_result) {
        $('#table_redir tbody').empty();
        if (!Array.isArray(_result) || _result.length == 0) {
            var colspan = $('#table_redir thead tr:first td').length;
            $('#table_redir tbody').append(
                $('<tr class="noRedir">').append(
                    $('<td class="text-center">').attr('colspan', colspan).text('{{Aucune redirection de port configurée}}')
                )
            );
            return;
        }
        _result.forEach(function(redir) {
            addRedirToTable(redir)
        });
    }

    function addRedirToTable(_cmd) {
        var tr = $('<tr class="redir">');
        tr.append($('<td style="width:30px;">')
            .append($('<input style="width:30px;" class="redirPort" data-l1key="id" disabled/>'))
        );
        // Activer : interrupteur appliqué tout de suite (champ caché "enabled" envoyé aussi par Appliquer)
        var enabledInput = $('<input type="hidden" class="redirPort" data-l1key="enabled"/>');
        var toggle = $('<button type="button" class="btn btn-default btn-sm redirToggle" role="switch">').append($('<i>'));
        tr.append($('<td style="width:70px;text-align:center;">').append(enabledInput, toggle));

        tr.append($('<td>')
            .append($('<input style="min-width:120px;" class="redirPort form-control input-sm" data-l1key="src_ip" placeholder="{{Toutes}}"/>'))
        );
        tr.append($('<td>')
            .append($('<input style="width:90px;" class="redirPort form-control input-sm" data-l1key="wan_port_start" placeholder="{{Port de début}}" type="number" min="1" max="65535"/>'))
        );
        tr.append($('<td>')
            .append($('<input style="width:90px;" class="redirPort form-control input-sm" data-l1key="wan_port_end" placeholder="{{Port de fin}}" type="number" min="1" max="65535"/>'))
        );
        tr.append($('<td>')
            .append($('<select style="width:80px;" class="redirPort form-control input-sm" data-l1key="ip_proto">')
                .append($('<option value=tcp>').text('TCP'))
                .append($('<option value=udp>').text('UDP')))
        );
        tr.append($('<td>')
            .append($('<input style="min-width:130px;" class="redirPort form-control input-sm" data-l1key="lan_ip" placeholder="{{IP Destination}}"/>'))
        );
        tr.append($('<td>')
            .append($('<input style="width:90px;" class="redirPort form-control input-sm" data-l1key="lan_port" placeholder="{{Port de destination}}" type="number" min="1" max="65535"/>')));
        tr.append($('<td>')
            .append($('<input class="redirPort form-control input-sm" data-l1key="comment" placeholder="{{Commentaires}}"/>')));
        // Nom de la redirection dans les listes des commandes "Activer / Désactiver redirection de port" (lecture seule, pas envoyé)
        tr.append($('<td style="font-style:italic;">').text(_cmd.label || ''));
        // Boutons avec icône seule (texte en infobulle) pour garder la ligne lisible
        tr.append($('<td style="white-space:nowrap;">')
            .append($('<a class="btn btn-sm btn-success redirPort" data-action="UpdatePortForwarding" title="{{Appliquer}}">')
                .append($('<i class="fas fa-check">')))
            .append(' ')
            .append($('<a class="btn btn-sm btn-danger redirPort" data-action="DeletePortForwarding" title="{{Supprimer}}">')
                .append($('<i class="fas fa-trash">'))));
        $('#table_redir tbody').append(tr);
        tr.setValues(_cmd, '.redirPort');
        paintRedirToggle(tr, _cmd.enabled == 1);
        lockReadOnly(tr);
    }

    // Interrupteur "Activer" d'une ligne : icône et champ caché "enabled"
    function paintRedirToggle(_tr, _on) {
        _tr.find('.redirPort[data-l1key=enabled]').val(_on ? '1' : '0');
        _tr.find('.redirToggle').attr('aria-checked', _on ? 'true' : 'false')
            .find('i').attr('class', _on ? 'fas fa-toggle-on icon_green' : 'fas fa-toggle-off');
    }

    // Envoi d'une ligne à la box (champs de la ligne ; _enabled : 1, 0 ou 3 = suppression), _done appelé si la box accepte
    function sendRedir(_tr, _enabled, _message, _done) {
        var params = {
            action: 'UpdatePortForwarding',
            id2: SelectEquipement
        };
        _tr.find('.redirPort[data-l1key]').each(function() {
            params[$(this).attr('data-l1key')] = $(this).val();
        });
        params.enabled = _enabled;
        $.ajax({
            type: 'POST',
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: params,
            dataType: 'json',
            global: false,
            error: function(request, status, error) {
                _tr.find('.redirToggle').css('opacity', '');
                handleAjaxError(request, status, error, $('.EnregistrementDisplay'));
            },
            success: function(data) {
                _tr.find('.redirToggle').css('opacity', '');
                if (data.state != 'ok' || data.result !== true) {
                    jeedomUtils.showAlert({
                        message: (data.state != 'ok') ? data.result : '{{La Freebox a refusé la modification (voir le log du plugin)}}',
                        level: 'danger'
                    });
                    return;
                }
                jeedomUtils.showAlert({
                    message: _message,
                    level: 'success'
                });
                if (_done) _done();
            }
        });
    }

    // Interrupteur : activation / désactivation envoyée tout de suite, bascule dès que la box accepte
    $('#table_redir').on('click', '.redirToggle', function() {
        if (outilReseauReadOnly) {
            return;
        }
        var tr = $(this).closest('.redir');
        var on = tr.find('.redirPort[data-l1key=enabled]').val() == '1';
        $(this).css('opacity', '.5');
        sendRedir(tr, on ? 0 : 1, on ? '{{Redirection désactivée}}' : '{{Redirection activée}}', function() {
            paintRedirToggle(tr, !on);
        });
    });

    // Suppression d'une redirection (confirmation)
    $('#table_redir').on('click', '.redirPort[data-action=DeletePortForwarding]', function() {
        var tr = $(this).closest('.redir');
        jeeDialog.confirm('{{Voulez-vous supprimer cette redirection de port ?}}', function(result) {
            if (result) {
                sendRedir(tr, 3, '{{Redirection supprimée}}', loadRedirTable);
            }
        });
    });
    // DMZ de la box : état lu sur la box ; adresse proposée = adresse de la DMZ, sinon IPv4 de cet appareil
    var dmzData = null;

    function deviceIpv4() {
        return (Array.isArray(hostInfoData.ipv4) && hostInfoData.ipv4.length > 0) ? String(hostInfoData.ipv4[0]) : '';
    }

    // Ligne "DMZ" du tableau d'informations : interrupteur (DMZ vers cet appareil) et état lu sur la box
    function dmzControl() {
        var toggle = $('<button type="button" class="btn btn-default btn-sm" id="dmz_toggle" role="switch">')
            .attr('title', '{{DMZ vers cet appareil}}').append($('<i class="fas fa-toggle-off">'));
        var state = $('<span id="dmz_state">').text(dmzData ? '' : '{{Chargement...}}');
        return $('<span class="hostInfo_ctrl">').append(toggle, state);
    }

    function fillDMZ() {
        if (!dmzData) {
            return;
        }
        var ip = dmzData.ip || '';
        var here = !!dmzData.enabled && ip !== '' && ip == deviceIpv4(); // DMZ active vers cet appareil
        var state = $('#dmz_state');
        if (dmzData.enabled) {
            state.text('{{Active vers}} ' + ip + (here ? ' ({{cet appareil}})' : ''));
        } else {
            state.text('{{Inactive}}');
        }
        $('#dmz_toggle').attr('aria-checked', here ? 'true' : 'false').css('opacity', '')
            .find('i').attr('class', here ? 'fas fa-toggle-on icon_green' : 'fas fa-toggle-off');
    }

    function loadDMZ() {
        $.ajax({
            type: 'POST',
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: {
                action: 'DMZ',
                id: SelectEquipement
            },
            dataType: 'json',
            global: false,
            error: function(request, status, error) {
                $('#dmz_state').text('{{Informations indisponibles}}');
            },
            success: function(data) {
                if (data.state != 'ok') {
                    $('#dmz_state').text(data.result);
                    return;
                }
                dmzData = data.result;
                fillDMZ();
            }
        });
    }
    loadDMZ();

    // Envoi à la box (activation vers _ip ou désactivation), puis relecture de l'état
    function sendDMZ(_enabled, _ip) {
        $('#dmz_toggle').css('opacity', '.5');
        $.ajax({
            type: 'POST',
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: {
                action: 'UpdateDMZ',
                id: SelectEquipement,
                enabled: _enabled ? 1 : 0,
                ip: _ip
            },
            dataType: 'json',
            global: false,
            error: function(request, status, error) {
                $('#dmz_toggle').css('opacity', '');
                handleAjaxError(request, status, error, $('.EnregistrementDisplay'));
            },
            success: function(data) {
                if (data.state != 'ok') {
                    $('#dmz_toggle').css('opacity', '');
                    jeedomUtils.showAlert({
                        message: data.result,
                        level: 'danger'
                    });
                    return;
                }
                jeedomUtils.showAlert({
                    message: '{{DMZ}} : {{modification enregistrée}}',
                    level: 'success'
                });
                loadDMZ();
            }
        });
    }

    // Interrupteur : DMZ vers cet appareil activée (appareil exposé à Internet) ou désactivée, toujours après confirmation
    $('#table_hostInfo').on('click', '#dmz_toggle', function() {
        if (!dmzData || $(this).hasClass('disabled')) {
            return;
        }
        var ip = deviceIpv4();
        if (dmzData.enabled && dmzData.ip == ip && ip !== '') {
            jeeDialog.confirm('{{La DMZ vers}} "' + ip + '" {{sera désactivée.}} {{Voulez-vous continuer ?}}', function(result) {
                if (result) {
                    sendDMZ(false, ip);
                }
            });
            return;
        }
        if (ip === '') {
            jeedomUtils.showAlert({
                message: '{{Adresse IPv4 de cet appareil inconnue}}',
                level: 'danger'
            });
            return;
        }
        var message = (dmzData.enabled && dmzData.ip) ? '{{La DMZ est déjà active vers}} "' + dmzData.ip + '". {{Elle sera remplacée par}} "' + ip + '". ' : '';
        jeeDialog.confirm(message + '{{Toutes les connexions entrantes non redirigées seront envoyées vers}} "' + ip + '" : {{cet appareil sera directement exposé à Internet.}} {{Voulez-vous continuer ?}}', function(result) {
            if (result) {
                sendDMZ(true, ip);
            }
        });
    });

    // Wake on LAN (ligne du tableau d'informations) : mot de passe facultatif + bouton Réveiller
    function wakeOnLanControl() {
        var input = $('<input type="text" class="form-control input-sm hostInfo_field" id="hostInfo_wolPassword">')
            .attr('placeholder', '{{Mot de passe (facultatif)}}');
        var button = $('<a class="btn btn-sm btn-success hostInfo_button" data-action="WakeOnLAN">')
            .append($('<i class="fas fa-user-clock">'), ' {{Réveiller}}');
        return $('<span class="hostInfo_ctrl">').append(input, button);
    }

    $('#table_hostInfo').on('click', '[data-action=WakeOnLAN]', function() {
        // Wake on LAN : le mot de passe passe par le commentaire (comme dans Gestion réseau)
        hostApply({
            method: 'POST_WOL',
            comment: $('#hostInfo_wolPassword').val()
        }, '{{Commande envoyée avec succès}}');
    });
    $('#table_redir').on('click', '.redirPort[data-action=UpdatePortForwarding]', function() {
        // Appliquer : tous les champs de la ligne, avec l'état de l'interrupteur
        var tr = $(this).closest('.redir');
        sendRedir(tr, tr.find('.redirPort[data-l1key=enabled]').val(), '{{Commande envoyée avec succès}}', loadRedirTable);
    });
</script>