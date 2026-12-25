<?php
// Fenêtre "Contacts de la Freebox" (API contact), ouverte depuis le widget Téléphone : lecture seule pour les utilisateurs non administrateurs
// Ouverture : index.php?v=d&plugin=Freebox_OS&modal=contacts&id=<id de l'équipement Téléphone>
if (!isConnect()) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$readOnly = !isConnect('admin');
?>
<div id="fbxContacts">
    <?php if (!$readOnly) { ?>
        <form class="form-inline" id="fbxContacts_form" style="margin-bottom:10px;" autocomplete="off">
            <input type="text" class="form-control input-sm" id="fbxContacts_first" placeholder="{{Prénom}}" style="width:130px;">
            <input type="text" class="form-control input-sm" id="fbxContacts_last" placeholder="{{Nom}}" style="width:130px;">
            <input type="text" class="form-control input-sm" id="fbxContacts_company" placeholder="{{Société}}" style="width:130px;">
            <input type="tel" class="form-control input-sm" id="fbxContacts_number" placeholder="{{Numéro}}" style="width:130px;">
            <select class="form-control input-sm" id="fbxContacts_type" style="width:100px;">
                <option value="mobile">{{Mobile}}</option>
                <option value="fixed">{{Fixe}}</option>
                <option value="work">{{Travail}}</option>
                <option value="fax">{{Fax}}</option>
                <option value="other">{{Autre}}</option>
            </select>
            <button type="submit" class="btn btn-success btn-sm" id="fbxContacts_add"><i class="fas fa-user-plus"></i> {{Ajouter}}</button>
        </form>
    <?php } ?>
    <div style="margin-bottom:6px;">
        <input type="search" class="form-control input-sm" id="fbxContacts_search" placeholder="{{Rechercher un nom ou un numéro}}" style="max-width:320px;display:inline-block;">
        <span class="fbx-muted" id="fbxContacts_count" style="margin-left:10px;"></span>
    </div>
    <table class="table table-bordered table-condensed" id="fbxContacts_table">
        <thead>
            <tr>
                <th>{{Nom}}</th>
                <th style="width:160px;">{{Société}}</th>
                <th>{{Numéros}}</th>
                <?php if (!$readOnly) { ?><th style="width:60px;text-align:center;">{{Supprimer}}</th><?php } ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="4" class="text-center">{{Chargement...}}</td>
            </tr>
        </tbody>
    </table>
</div>

<script>
    (function() {
        var phoneId = <?php echo json_encode((string) init('id')); ?>;
        // Utilisateur non administrateur : affichage seul (ajout et suppression refusés aussi côté serveur)
        var readOnly = <?php echo $readOnly ? 'true' : 'false'; ?>;
        var tbody = $('#fbxContacts_table tbody');
        var contacts = [];

        function message(_text) {
            tbody.empty().append($('<tr>').append($('<td colspan="4" class="text-center">').text(_text)));
            $('#fbxContacts_count').text('');
        }

        // Tableau filtré par la recherche (nom, société ou numéro)
        function fill() {
            var search = ($('#fbxContacts_search').val() || '').toLowerCase().replace(/\s/g, '');
            var shown = contacts.filter(function(contact) {
                if (search === '') return true;
                var text = (contact.name + contact.company + contact.numbers.map(function(number) {
                    return number.number;
                }).join('')).toLowerCase().replace(/\s/g, '');
                return text.indexOf(search) !== -1;
            });
            $('#fbxContacts_count').text(shown.length + ' / ' + contacts.length);
            tbody.empty();
            if (contacts.length == 0) {
                message('{{Aucun contact}}');
                return;
            }
            if (shown.length == 0) {
                tbody.append($('<tr>').append($('<td colspan="4" class="text-center">').text('{{Aucun contact ne correspond à la recherche}}')));
                return;
            }
            shown.forEach(function(contact) {
                var numbers = $('<td>');
                contact.numbers.forEach(function(number) {
                    numbers.append($('<div>').append($('<a>').attr('href', 'tel:' + number.number).text(number.number), $('<span class="fbx-muted">').text(' (' + number.label + ')')));
                });
                if (contact.numbers.length == 0) numbers.append($('<span class="fbx-muted">').text('-'));
                var row = $('<tr>').append($('<td>').text(contact.name), $('<td>').text(contact.company || '-'), numbers);
                if (!readOnly) {
                    row.append($('<td style="text-align:center;">').append(
                        $('<button type="button" class="btn btn-danger btn-xs fbxContacts_delete">').attr('data-id', contact.id).attr('data-name', contact.name).attr('title', '{{Supprimer}}').append($('<i class="fas fa-trash">'))
                    ));
                }
                tbody.append(row);
            });
        }

        // Requête au plugin : liste relue après chaque ajout / suppression (commandes du widget mises à jour par le plugin)
        function request(_data, _success) {
            $.ajax({
                type: 'POST',
                url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                data: $.extend({id: phoneId}, _data),
                dataType: 'json',
                global: false,
                error: function(request, status, error) {
                    jeedomUtils.showAlert({message: '{{Informations indisponibles}}', level: 'danger'});
                },
                success: function(data) {
                    if (data.state != 'ok') {
                        if (_data.action == 'Contacts') {
                            message(data.result);
                        } else {
                            jeedomUtils.showAlert({message: data.result, level: 'danger'});
                        }
                        return;
                    }
                    contacts = Array.isArray(data.result) ? data.result : [];
                    fill();
                    if (_success) _success();
                }
            });
        }
        request({action: 'Contacts'});

        $('#fbxContacts_search').on('input', fill);

        $('#fbxContacts_form').on('submit', function(event) {
            event.preventDefault();
            if (readOnly) return;
            var data = {
                action: 'AddContact',
                first_name: $('#fbxContacts_first').val().trim(),
                last_name: $('#fbxContacts_last').val().trim(),
                company: $('#fbxContacts_company').val().trim(),
                number: $('#fbxContacts_number').val().trim(),
                type: $('#fbxContacts_type').val()
            };
            if (data.first_name === '' && data.last_name === '' && data.company === '') {
                jeedomUtils.showAlert({message: '{{Saisir le prénom, le nom ou la société du contact}}', level: 'warning'});
                return;
            }
            var button = $('#fbxContacts_add').prop('disabled', true);
            request(data, function() {
                $('#fbxContacts_form')[0].reset();
                jeedomUtils.showAlert({message: '{{Contact ajouté sur la Freebox}}', level: 'success'});
            });
            setTimeout(function() {
                button.prop('disabled', false);
            }, 1500);
        });

        $('#fbxContacts_table').on('click', '.fbxContacts_delete', function() {
            var button = $(this);
            jeeDialog.confirm('{{Supprimer le contact}} "' + $('<div>').text(button.attr('data-name')).html() + '" {{de la Freebox ?}}', function(result) {
                if (!result) return;
                button.prop('disabled', true);
                request({action: 'DeleteContact', contact: button.attr('data-id')}, function() {
                    jeedomUtils.showAlert({message: '{{Contact supprimé}}', level: 'success'});
                });
            });
        });
    })();
</script>
