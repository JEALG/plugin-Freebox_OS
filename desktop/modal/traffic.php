<?php
// Fenêtre "Trafic des appareils", ouverte depuis le widget Gestion réseau : données reçues / envoyées par chaque appareil (compteurs de la box, lecture seule)
// Ouverture : index.php?v=d&plugin=Freebox_OS&modal=traffic&id=<id de l'équipement Gestion réseau>
if (!isConnect()) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
?>
<div id="fbxTraffic">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <input type="text" class="form-control input-sm" id="fbxTraffic_search" style="max-width:260px;" placeholder="{{Rechercher : nom ou adresse IP}}" />
        <label class="checkbox-inline" style="margin:0;"><input type="checkbox" id="fbxTraffic_activeOnly" /> {{Appareils connectés seulement}}</label>
        <a class="btn btn-sm btn-default" id="fbxTraffic_refresh" title="{{Actualiser}}" style="margin-left:auto;"><i class="fas fa-sync"></i></a>
    </div>
    <table class="table table-bordered table-condensed" id="fbxTraffic_table">
        <thead>
            <tr>
                <th data-sort="name" style="cursor:pointer;">{{Appareil}} <i class="fas"></i></th>
                <th data-sort="connection" style="cursor:pointer;width:110px;">{{Connexion}} <i class="fas"></i></th>
                <th data-sort="received" style="cursor:pointer;width:120px;text-align:right;">{{Reçu}} <i class="fas"></i></th>
                <th data-sort="sent" style="cursor:pointer;width:120px;text-align:right;">{{Envoyé}} <i class="fas"></i></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="4" class="text-center">{{Chargement...}}</td>
            </tr>
        </tbody>
    </table>
    <div class="fbx-muted" style="font-size:0.9em;">{{Compteurs de la box : ils repartent de zéro quand un appareil se reconnecte ou change de point d'accès. Cliquer sur un titre de colonne pour trier.}}</div>
</div>

<script>
    (function() {
        var managementId = <?php echo json_encode((string) init('id')); ?>;
        var devices = [];
        var sortKey = 'received';
        var sortDesc = true;
        var tbody = $('#fbxTraffic_table tbody');

        function message(_text) {
            tbody.empty().append($('<tr>').append($('<td colspan="4" class="text-center">').text(_text)));
        }

        // Octets en o / ko / Mo / Go / To (base 1000, virgule décimale)
        function formatBytes(_bytes) {
            var units = ['o', 'ko', 'Mo', 'Go', 'To'];
            var value = Number(_bytes) || 0;
            var unit = 0;
            while (value >= 1000 && unit < units.length - 1) {
                value /= 1000;
                unit++;
            }
            return String(unit > 0 ? Math.round(value * 10) / 10 : Math.round(value)).replace('.', ',') + ' ' + units[unit];
        }

        function draw() {
            var search = String($('#fbxTraffic_search').val() || '').trim().toLowerCase();
            var activeOnly = $('#fbxTraffic_activeOnly').is(':checked');
            var list = devices.filter(function(device) {
                if (activeOnly && !device.active) {
                    return false;
                }
                return search === '' || String(device.name).toLowerCase().indexOf(search) >= 0 || String(device.ip).indexOf(search) >= 0;
            });
            list.sort(function(_a, _b) {
                var a = _a[sortKey], b = _b[sortKey];
                var result = (typeof a === 'number') ? a - b : String(a).localeCompare(String(b), undefined, {sensitivity: 'base', numeric: true});
                return sortDesc ? -result : result;
            });
            // Flèche de tri sur la colonne choisie
            $('#fbxTraffic_table th[data-sort] i').attr('class', 'fas');
            $('#fbxTraffic_table th[data-sort="' + sortKey + '"] i').attr('class', sortDesc ? 'fas fa-sort-amount-down' : 'fas fa-sort-amount-up');
            tbody.empty();
            if (list.length == 0) {
                message('{{Aucun appareil}}');
                return;
            }
            list.forEach(function(device) {
                var name = $('<td>').text(device.name);
                if (device.ip) {
                    name.append($('<span class="fbx-muted" style="font-size:0.85em;margin-left:6px;">').text(device.ip));
                }
                var tr = $('<tr>').append(
                    name,
                    $('<td>').text(device.connection + (device.guest ? ' ({{invité}})' : '')),
                    $('<td style="text-align:right;white-space:nowrap;">').text(formatBytes(device.received)),
                    $('<td style="text-align:right;white-space:nowrap;">').text(formatBytes(device.sent))
                );
                // Appareil déconnecté : ligne estompée
                if (!device.active) {
                    tr.css('opacity', '.55').attr('title', '{{Déconnecté}}');
                }
                tbody.append(tr);
            });
        }

        function load() {
            message('{{Chargement...}}');
            $.ajax({
                type: 'POST',
                url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                data: {
                    action: 'Traffic',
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
                    devices = Array.isArray(data.result) ? data.result : [];
                    draw();
                }
            });
        }
        load();

        // Tri : clic sur un titre de colonne (second clic = ordre inverse) ; nombres du plus grand au plus petit au premier clic
        $('#fbxTraffic_table').on('click', 'th[data-sort]', function() {
            var key = $(this).attr('data-sort');
            if (key == sortKey) {
                sortDesc = !sortDesc;
            } else {
                sortKey = key;
                sortDesc = (key == 'received' || key == 'sent');
            }
            draw();
        });
        $('#fbxTraffic_search').on('input', draw);
        $('#fbxTraffic_activeOnly').on('change', draw);
        $('#fbxTraffic_refresh').on('click', load);
    })();
</script>
