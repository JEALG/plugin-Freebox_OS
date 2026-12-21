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
                                <td style="width: 40px;">{{Port de début}}</td>
                                <td style="width: 40px;">{{Port de Fin}}</td>
                                <td>{{Type}}</td>
                                <td>{{IP Destination}}</td>
                                <td style="width: 40px;">{{Port de destination}}</td>
                                <td>{{Commentaires}}</td>
                                <td></td>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                        <tfoot>
                            <tr class="newRedir">
                                <td></td>
                                <td></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="src_ip" placeholder="{{Toutes}}" /></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="wan_port_start" type="number" min="1" max="65535" style="min-width:110px;" placeholder="{{Port (1-65535)}}" /></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="wan_port_end" type="number" min="1" max="65535" style="min-width:110px;" placeholder="{{Vide = port de début}}" /></td>
                                <td>
                                    <select class="newRedirAttr form-control input-sm" data-l1key="ip_proto">
                                        <option value="tcp">TCP</option>
                                        <option value="udp">UDP</option>
                                    </select>
                                </td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="lan_ip" placeholder="{{IP de l'appareil}}" /></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="lan_port" type="number" min="1" max="65535" style="min-width:110px;" placeholder="{{Vide = port de début}}" /></td>
                                <td><input class="newRedirAttr form-control input-sm" data-l1key="comment" placeholder="{{Commentaire}}" /></td>
                                <td><a class="btn btn-sm btn-primary" data-action="AddPortForwarding"><i class="fas fa-plus-circle"></i> {{Ajouter}}</a></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </fieldset>
</form>

<style>
    /* Lecture seule : boutons grisés et non cliquables */
    #table_hostInfo a.btn.disabled,
    #table_redir a.btn.disabled {
        pointer-events: none;
    }

    /* Champs modifiables du tableau (type, listes blanche / noire, Wake on LAN) : une seule ligne,
       le champ prend la place restante et les boutons sont tous alignés à droite de leur case */
    #table_hostInfo .hostInfo_ctrl {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 5px;
    }

    #table_hostInfo .hostInfo_ctrl .hostInfo_field {
        flex: 1 1 auto;
        min-width: 80px;
        width: auto;
    }

    #table_hostInfo .hostInfo_ctrl .hostInfo_macFilter {
        flex: none;
        width: 75px;
    }

    #table_hostInfo .hostInfo_ctrl .hostInfo_ip {
        flex: none;
        width: 140px;
    }

    #table_hostInfo .hostInfo_ctrl .hostInfo_button {
        flex: none;
        min-width: 105px;
        margin: 0;
    }

    /* Boutons de validation : même couleur que le bouton "Appliquer" du widget Gestion réseau, texte normal */
    #table_hostInfo .btn-success,
    #table_redir .btn-success {
        border: 0;
        border-radius: 6px;
        font-size: 13px;
        background: rgb(150, 201, 39) !important;
        color: rgb(22, 26, 31) !important;
    }

    #outilReseau_tabs .tab-pane::after {
        content: '';
        display: table;
        clear: both;
    }

    #hostInfo_icon {
        margin: 5px 0 15px;
    }

    /* Carte de l'appareil : même présentation que le widget du dashboard (core/template/dashboard/cmd.info.binary.Network.html) */
    #hostInfo_icon {
        --fbxNet-line: rgba(var(--contrast-color, 128, 128, 128), .18);
        --fbxNet-soft: rgba(var(--contrast-color, 128, 128, 128), .07);
        --fbxNet-accent: var(--logo-primary-color, rgb(150, 201, 39));
    }

    #hostInfo_icon .hostInfo_card {
        position: relative;
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        width: 110px;
        height: 110px;
        padding: 8px 6px 6px;
        box-sizing: border-box;
        border: 1px solid var(--fbxNet-line);
        border-radius: 12px;
        background-color: var(--fbxNet-soft);
    }

    /* Connecté : bordure à la couleur du thème */
    #hostInfo_icon .hostInfo_card.hostInfo_on {
        border-color: var(--fbxNet-accent);
    }

    /* Zone de hauteur fixe : l'icône est toujours à la même hauteur, quel que soit le nom */
    #hostInfo_icon .hostInfo_iconBox {
        flex: none;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 64px;
    }

    #hostInfo_icon .hostInfo_card img {
        display: block;
        max-height: 60px;
        max-width: 84px;
    }

    #hostInfo_icon .hostInfo_card .hostInfo_fallback {
        font-size: 44px;
        opacity: .6;
    }

    /* Déconnecté : icône estompée */
    #hostInfo_icon .hostInfo_off img,
    #hostInfo_icon .hostInfo_off .hostInfo_fallback {
        opacity: .45;
    }

    /* Thème sombre : les icônes de la box (gris foncé) sont inversées pour rester visibles */
    body[data-theme*="Dark"] #hostInfo_icon .hostInfo_card img,
    body[data-theme*="dark"] #hostInfo_icon .hostInfo_card img {
        filter: invert(1);
    }

    #hostInfo_icon .hostInfo_name {
        margin-top: 5px;
        width: 100%;
        font-size: 11px;
        line-height: 1.15;
        text-align: center;
        word-break: break-word;
        /* 2 lignes maximum (nom complet au survol) */
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

<script>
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
                        $('#hostInfo_alert').showAlert({
                            message: data.result,
                            level: 'danger'
                        });
                        return;
                    }
                    $('#hostInfo_alert').showAlert({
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
        var ip = $.trim($('#hostInfo_leaseIp').val());
        if (!enabled && !hostInfoData.static_lease) {
            return;
        }
        if (enabled && !/^(25[0-5]|2[0-4]\d|1?\d?\d)(\.(25[0-5]|2[0-4]\d|1?\d?\d)){3}$/.test(ip)) {
            $('#hostInfo_alert').showAlert({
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

    function fillHostInfo(_info) {
        hostInfoData = _info;
        var type = _info.host_type || '';
        if (_info.host_category) {
            type += (type ? ' / ' : '') + _info.host_category;
        }
        var rows = [
            ['{{Nom}}', _info.name],
            ['{{État}}', _info.state],
            ['{{Adresse IPv4}}', _info.ipv4],
            ['{{Adresse IPv6}}', _info.ipv6],
            // Type de périphérique et Wake on LAN sur la même ligne, sous les listes blanche / noire
            ['{{Type}}', hostTypeSelect(_info, type)],
            ['{{Wake on LAN}}', wakeOnLanControl()],
            ['{{Adresse MAC}}', _info.mac],
            ['{{Fabricant}}', _info.vendor],
            ['{{Connexion}}', _info.connection],
            ['{{Contrôle parental}}', parentalSelect(_info)],
            ['{{Première activité}}', _info.first_activity],
            ['{{Dernière activité}}', _info.last_activity],
            ['{{Dernière joignabilité}}', _info.last_reachable],
            null
        ];
        // Tous les champs restent affichés (même disposition pour tous les équipements) : « - » si vide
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
                    $('#div_alert').showAlert({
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
            $('.EnregistrementDisplay').showAlert({
                message: '{{Le port de début est obligatoire}}',
                level: 'warning'
            });
            return;
        }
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
                    $('.EnregistrementDisplay').showAlert({
                        message: data.result,
                        level: 'danger'
                    });
                    return;
                }
                $('.EnregistrementDisplay').showAlert({
                    message: '{{Redirection ajoutée}}',
                    level: 'success'
                });
                row.find('input.newRedirAttr').val('');
                loadRedirTable();
            }
        });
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
        tr.append($('<td style="width:100px;">')
            .append($('<select style="width:100px;" class="redirPort form-control input-sm" data-l1key="enabled">')
                .append($('<option value="1">').text('{{Activer}}'))
                .append($('<option value="0">').text('{{Désactiver}}'))
                .append($('<option value="3">').text('{{Supprimer}}')))
        );

        tr.append($('<td>')
            .append($('<input class="redirPort form-control input-sm" data-l1key="src_ip" placeholder="{{Toutes}}"/>'))
        );
        tr.append($('<td style="width:150px;">')
            .append($('<input style="width:150px;" class="redirPort form-control input-sm" data-l1key="wan_port_start" placeholder="{{Port de début}}" type="number" min="1" max="65535"/>'))
        );
        tr.append($('<td style="width:150px;">')
            .append($('<input style="width:150px;" class="redirPort form-control input-sm" data-l1key="wan_port_end" placeholder="{{Port de fin}}" type="number" min="1" max="65535"/>'))
        );
        tr.append($('<td>')
            .append($('<select style="width:80px;" class="redirPort form-control input-sm" data-l1key="ip_proto">')
                .append($('<option value=tcp>').text('TCP'))
                .append($('<option value=udp>').text('UDP')))
        );
        tr.append($('<td>')
            .append($('<input class="redirPort form-control input-sm" data-l1key="lan_ip" placeholder="{{IP Destination}}"/>'))
        );
        tr.append($('<td>')
            .append($('<input class="redirPort form-control input-sm" data-l1key="lan_port" placeholder="{{Port de destination}}" type="number" min="1" max="65535"/>')));
        tr.append($('<td>')
            .append($('<input class="redirPort form-control input-sm" data-l1key="comment" placeholder="{{Commentaires}}"/>')));
        tr.append($('<td style="width:250px;">')
            .append($('<a class="btn btn-sm btn-success redirPort" data-action="UpdatePortForwarding">')
                .append($('<i class="fas fa-check">'))
                .append(' {{Appliquer}}')));
        $('#table_redir tbody').append(tr);
        tr.setValues(_cmd, '.redirPort');
        lockReadOnly(tr);
    }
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
        var params = {
            action: 'UpdatePortForwarding',
            id2: SelectEquipement
        };
        // Tous les champs de la ligne (id, enabled, src_ip, ports, ip_proto, lan_ip, comment)
        $(this).closest('.redir').find('.redirPort[data-l1key]').each(function() {
            params[$(this).attr('data-l1key')] = $(this).val();
        });
        $.ajax({
            type: 'POST',
            async: false,
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: params,
            dataType: 'json',
            global: false,
            error: function(request, status, error) {},
            success: function(data) {
                //console.log(data)
                if (data.state != 'ok') {
                    $('.EnregistrementDisplay').showAlert({
                        message: data.result,
                        level: 'danger'
                    });
                    return;
                } else {
                    if (data.result == true) {
                        $('.EnregistrementDisplay').showAlert({
                            message: '{{Commande envoyée avec succès}}',
                            level: 'success'
                        });
                        loadRedirTable();
                    }
                }

            }
        });
    });
</script>