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
            <?php if (!$readOnly) { ?>
                <li><a href="#WakeOnLAN" role="tab" data-toggle="tab"><i class="fas fa-network-wired icon_blue"></i> {{Wake on LAN}}</a></li>
            <?php } ?>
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
                        <tfoot<?php echo $readOnly ? ' style="display:none;"' : ''; ?>>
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
            <div class="tab-pane" id="WakeOnLAN">
                <br />
                <div class="EnregistrementDisplaywakeonlan">
                    <br />
                </div>
                <div class="col-lg-7">
                    <form class="form-horizontal">
                        <fieldset>
                            <div class="form-group ">
                                <label class="col-sm-3 control-label">{{Mot de Passe}}</label>
                                <div class="col-xs-11 col-sm-7">
                                    <input type="text" class="eqLogicAttr form-control redirPort" data-l1key="password" placeholder="{{Password}}" />
                                </div>
                            </div>
                            <div class="form-group ">
                                <label class="col-sm-3 control-label">{{Envoyer la commande}}</label>
                                <div class="col-xs-11 col-sm-7">
                                    <a class="btn btn-sm btn-success lanEqLogic" data-action="wakeonlan"><i class="fas fa-check-circle"></i> {{Réveiller}}
                                    </a>
                                </div>
                            </div>
                        </fieldset>
                    </form>
                </div>
            </div>
        </div>
    </fieldset>
</form>

<style>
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
    if (outilReseauReadOnly) {
        $('#hostInfo').before($('<div class="alert alert-info col-xs-12">').append($('<i class="fas fa-lock">'), ' {{Lecture seule : les modifications sont réservées aux administrateurs}}'));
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
        if (outilReseauReadOnly || !Array.isArray(_info.host_types) || _info.host_types.length == 0) {
            return _text;
        }
        var select = $('<select class="form-control input-sm" id="hostInfo_type" style="display:inline-block;width:200px;">');
        var found = false;
        _info.host_types.forEach(function(item) {
            select.append($('<option>').val(item.type).text(item.name));
            found = found || item.type == _info.host_type;
        });
        if (!found && _info.host_type) {
            select.prepend($('<option>').val(_info.host_type).text(_info.host_type));
        }
        select.val(_info.host_type || '');
        var button = $('<a class="btn btn-sm btn-success" style="margin-left:5px;" data-action="UpdateHostType">')
            .append($('<i class="fas fa-check-circle">'), ' {{Modifier}}');
        return $('<span>').append(select, button);
    }

    $('#table_hostInfo').on('click', '[data-action=UpdateHostType]', function() {
        $.ajax({
            type: 'POST',
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: {
                action: 'UpdateHostType',
                id: SelectEquipement,
                host_type: $('#hostInfo_type').val()
            },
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
                    message: '{{Type de périphérique modifié}}',
                    level: 'success'
                });
                loadHostInfo();
            }
        });
    });

    // Liste blanche / noire modifiable : Oui / Non + bouton d'enregistrement
    function macFilterSelect(_list, _enabled) {
        if (outilReseauReadOnly) {
            return _enabled ? '{{Oui}}' : '{{Non}}';
        }
        var select = $('<select class="form-control input-sm hostInfo_macFilter" style="display:inline-block;width:200px;">').attr('data-list', _list)
            .append($('<option value="1">').text('{{Oui}}'))
            .append($('<option value="0">').text('{{Non}}'))
            .val(_enabled ? '1' : '0');
        var button = $('<a class="btn btn-sm btn-success" style="margin-left:5px;" data-action="UpdateMacFilter">').attr('data-list', _list)
            .append($('<i class="fas fa-check-circle">'), ' {{Modifier}}');
        return $('<span>').append(select, button);
    }

    $('#table_hostInfo').on('click', '[data-action=UpdateMacFilter]', function() {
        var list = $(this).attr('data-list');
        $.ajax({
            type: 'POST',
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: {
                action: 'UpdateMacFilter',
                id: SelectEquipement,
                list: list,
                enabled: $('.hostInfo_macFilter[data-list=' + list + ']').val()
            },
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
                    message: (list == 'whitelist' ? '{{Liste blanche}}' : '{{Liste noire}}') + ' : {{modification enregistrée}}',
                    level: 'success'
                });
                loadHostInfo();
            }
        });
    });

    function fillHostInfo(_info) {
        var type = _info.host_type || '';
        if (_info.host_category) {
            type += (type ? ' / ' : '') + _info.host_category;
        }
        var rows = [
            ['{{Nom}}', _info.name],
            ['{{État}}', _info.state],
            ['{{Adresse IPv4}}', _info.ipv4],
            ['{{Adresse IPv6}}', _info.ipv6],
            ['{{Adresse MAC}}', _info.mac],
            ['{{Fabricant}}', _info.vendor],
            ['{{Type}}', hostTypeSelect(_info, type)],
            ['{{Connexion}}', _info.connection],
            ['{{Contrôle parental}}', _info.parental],
            ['{{Première activité}}', _info.first_activity],
            ['{{Dernière activité}}', _info.last_activity],
            ['{{Dernière joignabilité}}', _info.last_reachable]
        ];
        // Tous les champs restent affichés (même disposition pour tous les équipements) : « - » si vide
        rows.forEach(function(row) {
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
        // Accès réseau, sous les adresses IP : IP fixe sur une ligne, listes blanche et noire sur la suivante
        var access = [
            [['{{IP fixe}}', _info.static_lease ? '{{Oui}}' : '{{Non}}'], null],
            [['{{Liste blanche}}', macFilterSelect('whitelist', _info.whitelist)], ['{{Liste noire}}', macFilterSelect('blacklist', _info.blacklist)]]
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
                .append($('<i class="fas fa-check-circle">'))
                .append(' {{Mise à jour}}')));
        $('#table_redir tbody').append(tr);
        tr.setValues(_cmd, '.redirPort');
        if (outilReseauReadOnly) {
            tr.find('.redirPort').prop('disabled', true);
            tr.find('[data-action=UpdatePortForwarding]').remove();
        }
    }
    $('.lanEqLogic[data-action=wakeonlan]').on('click', function() {
        $.ajax({
            type: 'POST',
            async: false,
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: {
                action: 'WakeOnLAN',
                id: SelectEquipement,
                password: $('.redirPort[data-l1key=password]').val(),
            },
            dataType: 'json',
            global: false,
            error: function(request, status, error) {},
            success: function(data) {
                if (data.state != 'ok') {
                    $('.EnregistrementDisplaywakeonlan').showAlert({
                        message: data.result,
                        level: 'danger'
                    });
                    return;
                } else {
                    if (data.result == true) {
                        $('.EnregistrementDisplaywakeonlan').showAlert({
                            message: '{{Commande envoyée avec succès}}',
                            level: 'success'
                        });
                    } else if (data.result != true) {
                        $('.EnregistrementDisplaywakeonlan').showAlert({
                            message: '{{Wake on LAN}} : ' + data.result,
                            level: 'warning'
                        });
                    }
                }
            }
        });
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