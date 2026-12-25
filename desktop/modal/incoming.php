<?php
// Fenêtre "Connexions entrantes" de la box (fw/incoming), ouverte depuis le widget Gestion réseau : lecture seule pour les utilisateurs non administrateurs
// Ouverture : index.php?v=d&plugin=Freebox_OS&modal=incoming&id=<id de l'équipement Gestion réseau>
if (!isConnect()) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$readOnly = !isConnect('admin');
?>
<div id="fbxIncoming">
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> {{Services de la box joignables depuis Internet. L'interrupteur active ou désactive le service tout de suite. Les ports se modifient dans Freebox OS.}}
    </div>
    <table class="table table-bordered table-condensed" id="fbxIncoming_table">
        <thead>
            <tr>
                <th>{{Service}}</th>
                <th style="width:110px;">{{Protocole}}</th>
                <th style="width:90px;">{{Port}}</th>
                <th style="width:90px;text-align:center;" title="{{Service en cours d'utilisation sur la box}}">{{En service}}</th>
                <th style="width:90px;text-align:center;">{{Active}}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="5" class="text-center">{{Chargement...}}</td>
            </tr>
        </tbody>
    </table>
    <div class="fbx-muted" style="font-size:0.9em;">{{Dans un scénario : commandes "Activer connexion entrante" et "Désactiver connexion entrante" de l'équipement Gestion réseau.}}</div>
</div>

<script>
    (function() {
        var managementId = <?php echo json_encode((string) init('id')); ?>;
        // Utilisateur non administrateur : affichage seul (modification refusée aussi côté serveur)
        var readOnly = <?php echo $readOnly ? 'true' : 'false'; ?>;
        var tbody = $('#fbxIncoming_table tbody');

        function message(_text) {
            tbody.empty().append($('<tr>').append($('<td colspan="5" class="text-center">').text(_text)));
        }

        // Interrupteur d'un service : icône et état
        function paint(_button, _on) {
            _button.attr('data-on', _on ? '1' : '0').attr('aria-checked', _on ? 'true' : 'false').css('opacity', '')
                .find('i').attr('class', _on ? 'fas fa-toggle-on icon_green' : 'fas fa-toggle-off');
        }

        function fill(_services) {
            tbody.empty();
            if (!Array.isArray(_services) || _services.length == 0) {
                message('{{Aucune connexion entrante}}');
                return;
            }
            _services.forEach(function(service) {
                var button = $('<button type="button" class="btn btn-default btn-sm fbxIncoming_toggle" role="switch">').append($('<i>'))
                    .attr('data-service', service.id);
                paint(button, service.enabled);
                // Service non modifiable sur la box, ou utilisateur non administrateur : interrupteur grisé
                if (readOnly || service.readonly) {
                    button.addClass('disabled').attr('title', readOnly ? '{{Réservé aux administrateurs}}' : '{{Service non modifiable}}');
                }
                var name = $('<td>').text(service.name);
                // Nom technique de la box affiché sous un nom connu du plugin
                if (service.name !== service.id) {
                    name.append($('<div class="fbx-muted" style="font-size:0.85em;">').text(service.id));
                }
                tbody.append($('<tr>').append(
                    name,
                    $('<td>').text(service.proto || '-'),
                    $('<td>').text(service.port || '-'),
                    // En service : information de la box (service utilisé en ce moment), non modifiable
                    $('<td style="text-align:center;">').append(service.running ? $('<i class="fas fa-check icon_green">').attr('title', '{{Oui}}') : $('<span class="fbx-muted">').text('-')),
                    $('<td style="text-align:center;">').append(button)
                ));
            });
        }

        function load() {
            $.ajax({
                type: 'POST',
                url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                data: {
                    action: 'Incoming',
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
                    fill(data.result);
                }
            });
        }
        load();

        // Activation / désactivation envoyée tout de suite ; l'interrupteur bascule dès que la box accepte
        $('#fbxIncoming_table').on('click', '.fbxIncoming_toggle', function() {
            var button = $(this);
            if (button.hasClass('disabled')) {
                return;
            }
            var on = button.attr('data-on') == '1';
            button.css('opacity', '.5');
            $.ajax({
                type: 'POST',
                url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                data: {
                    action: 'UpdateIncoming',
                    id: managementId,
                    service: button.attr('data-service'),
                    enabled: on ? 0 : 1
                },
                dataType: 'json',
                global: false,
                error: function(request, status, error) {
                    button.css('opacity', '');
                    jeedomUtils.showAlert({
                        message: '{{Informations indisponibles}}',
                        level: 'danger'
                    });
                },
                success: function(data) {
                    if (data.state != 'ok') {
                        button.css('opacity', '');
                        jeedomUtils.showAlert({
                            message: data.result,
                            level: 'danger'
                        });
                        return;
                    }
                    paint(button, !on);
                    jeedomUtils.showAlert({
                        message: on ? '{{Connexion entrante désactivée}}' : '{{Connexion entrante activée}}',
                        level: 'success'
                    });
                }
            });
        });
    })();
</script>
