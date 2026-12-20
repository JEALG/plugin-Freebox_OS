<?php
if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
?>
<form class="form-horizontal">
    <fieldset>
        <ul class="nav nav-tabs expertModeVisible" role="tablist">
            <li class="active"><a href="#PortForwarding" role="tab" data-toggle="tab">{{Gestion des ports}}</a></li>
            <li><a href="#WakeOnLAN" role="tab" data-toggle="tab">{{Wake on LAN}}</a></li>
        </ul>
        <div class="tab-content">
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

<script>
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