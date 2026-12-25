<?php
// Fenêtre "Réseau local", ouverte depuis le widget Gestion réseau : mode réseau et serveur DHCP de la box
// Lecture seule, sauf les options DHCP déjà modifiables par les commandes de Gestion réseau (administrateurs) ; adresse IP de la box masquée par défaut, oeil pour l'afficher
// Ouverture : index.php?v=d&plugin=Freebox_OS&modal=lan&id=<id de l'équipement Gestion réseau>
if (!isConnect()) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
?>
<div id="fbxLan">
    <legend><i class="fas fa-sitemap icon_blue"></i> {{Mode réseau}}</legend>
    <table class="table table-bordered table-condensed" id="fbxLan_mode">
        <tbody>
            <tr>
                <td colspan="4" class="text-center">{{Chargement...}}</td>
            </tr>
        </tbody>
    </table>
    <legend><i class="fas fa-server icon_blue"></i> {{Nom d'hôte}}</legend>
    <table class="table table-bordered table-condensed" id="fbxLan_names">
        <tbody></tbody>
    </table>
    <div id="fbxLan_dhcp" style="display:none;">
        <legend><i class="fas fa-network-wired icon_blue"></i> {{Serveur DHCP}}</legend>
        <table class="table table-bordered table-condensed" id="fbxLan_dhcpServer">
            <tbody></tbody>
        </table>
        <legend><i class="fas fa-globe icon_blue"></i> {{DNS}}</legend>
        <table class="table table-bordered table-condensed" id="fbxLan_dns">
            <tbody></tbody>
        </table>
        <legend><i class="fas fa-hdd icon_blue"></i> {{Démarrage par TFTP}}</legend>
        <table class="table table-bordered table-condensed" id="fbxLan_tftp">
            <tbody></tbody>
        </table>
        <legend><i class="fas fa-list icon_blue"></i> {{Liste des options DHCP}}</legend>
        <table class="table table-bordered table-condensed" id="fbxLan_options">
            <thead>
                <tr>
                    <th>{{Option}}</th>
                    <th>{{Valeur}}</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<script>
    (function() {
        var managementId = <?php echo json_encode((string) init('id')); ?>;
        var routerIp = ''; // adresse IP de la box : masquée partout dans la fenêtre (mode réseau, DNS, TFTP, options DHCP)

        // Adresse IP masquée : 3 premiers caractères puis *, oeil pour afficher ou masquer l'adresse complète
        function secretMask(_text) {
            _text = String(_text);
            return _text.substr(0, 3) + new Array(Math.max(_text.length - 3, 3) + 1).join('*');
        }

        function secretField(_text) {
            var text = $('<span>').text(secretMask(_text));
            var icon = $('<i class="fas fa-eye cursor" style="margin-left:6px;">').attr('title', '{{Afficher}}');
            icon.on('click', function() {
                var show = icon.hasClass('fa-eye');
                icon.toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show).attr('title', show ? '{{Masquer}}' : '{{Afficher}}');
                text.text(show ? _text : secretMask(_text));
            });
            return $('<span>').append(text, icon);
        }

        // Texte contenant l'adresse IP de la box (adresse entière : 192.168.1.1 ne correspond pas à 192.168.1.10)
        function hasRouterIp(_text) {
            if (routerIp === '') {
                return false;
            }
            var escaped = routerIp.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            return new RegExp('(^|[^0-9.])' + escaped + '($|[^0-9])').test(String(_text));
        }

        // Libellé / valeur sur 4 colonnes : deux informations par ligne ("-" si vide)
        function fill(_table, _rows) {
            var tbody = $(_table + ' tbody').empty();
            var tr = null;
            _rows.forEach(function(row, index) {
                var value = (row[1] === '' || row[1] === null || row[1] === undefined) ? '-' : row[1];
                if (typeof value === 'string' && hasRouterIp(value)) {
                    value = secretField(value);
                }
                if (index % 2 == 0) {
                    tr = $('<tr>');
                    tbody.append(tr);
                }
                tr.append($('<td style="width:25%;font-weight:bold;">').text(row[0]), (typeof value === 'object') ? $('<td style="width:25%;">').append(value) : $('<td style="width:25%;">').text(value)); // texte de la box jamais interprété en HTML
            });
            // Nombre impair : cases vides pour garder 4 colonnes
            if (_rows.length % 2 == 1) {
                tr.append($('<td>'), $('<td>'));
            }
        }

        // Option DHCP modifiable : bascule comme dans le widget Gestion réseau (verte activée, grise désactivée), envoyée au clic ;
        // administrateurs seulement (sinon grisée)
        function dhcpSwitch(_option, _value, _admin) {
            var button = $('<a class="cursor" role="switch" style="font-size:20px;line-height:1;">');
            var icon = $('<i>');
            button.append(icon);
            var current = 0;
            var paint = function(_on) {
                current = _on ? 1 : 0;
                button.attr('aria-checked', _on ? 'true' : 'false');
                icon.attr('class', _on ? 'fas fa-toggle-on icon_green' : 'fas fa-toggle-off');
            };
            paint(!!_value);
            if (!_admin) {
                button.removeClass('cursor').css({opacity: .5, cursor: 'not-allowed'}).attr('title', '{{Réservé aux administrateurs}}');
                return button;
            }
            button.on('click', function() {
                if (button.hasClass('fbx-wait')) {
                    return;
                }
                button.addClass('fbx-wait').css('opacity', .5);
                $.ajax({
                    type: 'POST',
                    url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                    data: {
                        action: 'UpdateDhcp',
                        id: managementId,
                        option: _option,
                        value: current ? 0 : 1
                    },
                    dataType: 'json',
                    global: false,
                    error: function() {
                        button.removeClass('fbx-wait').css('opacity', '');
                        jeedomUtils.showAlert({message: '{{Erreur de communication avec Jeedom}}', level: 'danger'});
                    },
                    success: function(data) {
                        button.removeClass('fbx-wait').css('opacity', '');
                        if (data.state != 'ok') {
                            jeedomUtils.showAlert({message: data.result, level: 'danger'});
                            return;
                        }
                        paint(data.result.value == 1); // valeur relue dans la réponse de la box
                    }
                });
            });
            return button;
        }

        function message(_text) {
            $('#fbxLan_mode tbody').empty().append($('<tr>').append($('<td colspan="4" class="text-center">').text(_text)));
            $('#fbxLan_names tbody').empty();
        }

        $.ajax({
            type: 'POST',
            url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
            data: {
                action: 'LanConfig',
                id: managementId
            },
            dataType: 'json',
            global: false,
            error: function(request, status, error) {
                message('{{Informations indisponibles}}');
            },
            success: function(data) {
                if (data.state != 'ok') {
                    message(data.result);
                    return;
                }
                var lan = data.result || {};
                routerIp = lan.ip || '';
                fill('#fbxLan_mode', [
                    ['{{Mode réseau}}', lan.mode],
                    ['{{Adresse IP du Freebox Server}}', lan.ip],
                    ['{{Domaine local}}', lan.local_domain]
                ]);
                fill('#fbxLan_names', [
                    ['{{Nom du Freebox Server}}', lan.name],
                    ['{{Nom DNS}}', lan.name_dns],
                    ['{{Nom mDNS}}', lan.name_mdns],
                    ['{{Nom Netbios}}', lan.name_netbios]
                ]);
                var dhcp = lan.dhcp;
                if (!dhcp) {
                    return;
                }
                $('#fbxLan_dhcp').show();
                var yesNo = function(_value) {
                    return _value ? '{{Oui}}' : '{{Non}}';
                };
                fill('#fbxLan_dhcpServer', [
                    ['{{Activer le serveur DHCP}}', yesNo(dhcp.enabled)],
                    ['{{Assignation fixe par machine}}', dhcpSwitch('sticky_assign', dhcp.sticky_assign, lan.admin == 1)],
                    ['{{Forcer la réponse en broadcast}}', dhcpSwitch('always_broadcast', dhcp.always_broadcast, lan.admin == 1)],
                    ['{{Ignorer les requêtes hors de la plage}}', dhcpSwitch('ignore_out_of_range_hint', dhcp.ignore_out_of_range_hint, lan.admin == 1)],
                    ['{{Début de la plage d adresses}}', dhcp.ip_range_start],
                    ['{{Fin de la plage d adresses}}', dhcp.ip_range_end]
                ]);
                // Serveurs DNS : 5 lignes comme dans Freebox OS (adresse de la box masquée par fill)
                var dns = [];
                for (var i = 0; i < 5; i++) {
                    var server = (dhcp.dns || [])[i] || '';
                    dns.push(['{{Serveur DNS}} ' + (i + 1), server]);
                }
                fill('#fbxLan_dns', dns);
                fill('#fbxLan_tftp', [
                    ['{{Serveur TFTP}}', dhcp.boot_server],
                    ['{{Fichier de démarrage}}', dhcp.boot_file]
                ]);
                var options = $('#fbxLan_options tbody').empty();
                if (!dhcp.options || dhcp.options.length == 0) {
                    options.append($('<tr>').append($('<td colspan="2" class="text-center">').text('{{Aucune option}}')));
                } else {
                    dhcp.options.forEach(function(option) {
                        var val = hasRouterIp(option.val) ? $('<td>').append(secretField(option.val)) : $('<td>').text(option.val);
                        options.append($('<tr>').append($('<td>').text(option.id), val));
                    });
                }
            }
        });
    })();
</script>
