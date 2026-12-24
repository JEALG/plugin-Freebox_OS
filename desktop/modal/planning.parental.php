<?php
// Fenêtre des pauses planifiées d'un profil du contrôle parental (comme dans Freebox OS) : lecture seule pour les utilisateurs non administrateurs
// Ouverture : index.php?v=d&plugin=Freebox_OS&modal=planning.parental&id=<id de l'équipement du profil>
if (!isConnect()) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$readOnly = !isConnect('admin');
?>
<div id="fbxPauses">
    <div id="fbxPauses_alert"></div>
    <legend style="padding-left:0;margin-left:0;"><i class="fas fa-umbrella-beach icon_blue"></i> {{Vacances associées au profil}}</legend>
    <div class="fbxPauses_holidaysRow">
        <div id="fbxPauses_holidays"></div>
        <a class="btn btn-sm btn-success" data-action="holidays"><i class="fas fa-check"></i> {{Appliquer}}</a>
    </div>
    <legend style="padding-left:0;margin-left:0;"><i class="fas fa-calendar-alt icon_blue"></i> <span id="fbxPauses_title">{{Pauses planifiées}}</span></legend>
    <table class="table table-bordered table-condensed" id="fbxPauses_table">
        <thead>
            <tr>
                <th>{{Nom}}</th>
                <th>{{Horaires}}</th>
                <th>{{Jours}}</th>
                <th style="width:80px;">{{Active}}</th>
                <th style="width:110px;"></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="5" class="text-center">{{Chargement...}}</td>
            </tr>
        </tbody>
    </table>
    <div class="text-right">
        <a class="btn btn-sm btn-success" data-action="add"><i class="fas fa-plus-circle"></i> {{Ajouter une pause}}</a>
    </div>

    <!-- Ajout / modification d'une pause -->
    <div id="fbxPauses_form" style="display:none;">
        <legend style="padding-left:0;margin-left:0;"><i class="fas fa-user-clock icon_blue"></i> <span id="fbxPauses_formTitle"></span></legend>
        <div class="fbxPauses_grid">
            <label for="fbxPauses_name">{{Nom de la pause}}</label>
            <div>
                <input type="text" class="form-control input-sm" id="fbxPauses_name" maxlength="64" />
                <div id="fbxPauses_nameWarning"><i class="fas fa-exclamation-triangle"></i> <span></span></div>
            </div>
            <label for="fbxPauses_start">{{Horaires}}</label>
            <div class="fbxPauses_hours">
                <input type="time" class="form-control input-sm" id="fbxPauses_start" step="300" />
                <span>{{à}}</span>
                <input type="time" class="form-control input-sm" id="fbxPauses_end" step="300" />
            </div>
            <label>{{Jours}}</label>
            <div id="fbxPauses_days"></div>
            <label for="fbxPauses_enabled">{{Activée}}</label>
            <div><input type="checkbox" id="fbxPauses_enabled" /></div>
            <span></span>
            <div id="fbxPauses_summary"></div>
        </div>
        <div id="fbxPauses_actions">
            <a class="btn btn-sm btn-default" data-action="cancel"><i class="fas fa-times"></i> {{Annuler}}</a>
            <a class="btn btn-sm btn-success" data-action="save"><i class="fas fa-check"></i> {{Appliquer}}</a>
        </div>
    </div>
</div>

<script>
    // Styles communs des widgets et des fenêtres du plugin (desktop/css/Freebox_OS.css), chargés une seule fois par page
    if (!document.getElementById('fbx-widget-css')) {
        var fbxCss = document.createElement('link');
        fbxCss.id = 'fbx-widget-css';
        fbxCss.rel = 'stylesheet';
        fbxCss.href = 'plugins/Freebox_OS/desktop/css/Freebox_OS.css?v=<?php echo (int) @filemtime(__DIR__ . '/../css/Freebox_OS.css'); ?>'; // version = date du fichier : nouveau style chargé après une mise à jour
        document.head.appendChild(fbxCss);
    }
    (function() {
        var profileEqId = <?php echo json_encode((string) init('id')); ?>;
        var readOnly = <?php echo $readOnly ? 'true' : 'false'; ?>;
        // weekdays[0..6] = lundi..dimanche, weekdays[7] = vacances / jours particuliers du profil
        var dayNames = ['{{Lundi}}', '{{Mardi}}', '{{Mercredi}}', '{{Jeudi}}', '{{Vendredi}}', '{{Samedi}}', '{{Dimanche}}', '{{Vacances scolaires}}'];
        var dayShort = ['{{Lun}}', '{{Mar}}', '{{Mer}}', '{{Jeu}}', '{{Ven}}', '{{Sam}}', '{{Dim}}'];
        var alertBox = $('#fbxPauses_alert');
        var data = null; // nom du profil, pauses, jours particuliers
        var editing = null; // pause en cours de modification (null = ajout)

        // Titre de la fenêtre (seul le texte, l'icône du core est conservée)
        var setTitle = function(_text) {
            try {
                var titleSpan = jeeDialog.get('#jee_modal', 'title').querySelector('span.title');
                if (titleSpan) titleSpan.textContent = _text;
            } catch (e) {}
        };
        setTitle('{{Pauses planifiées}}');

        var ajax = function(_action, _params, _success) {
            $.ajax({
                type: 'POST',
                url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                data: $.extend({
                    action: _action,
                    id: profileEqId
                }, _params || {}),
                dataType: 'json',
                global: false,
                error: function(request, status, error) {
                    handleAjaxError(request, status, error, alertBox);
                },
                success: function(_data) {
                    if (_data.state != 'ok') {
                        jeedomUtils.showAlert({
                            message: _data.result,
                            level: 'danger'
                        });
                        return;
                    }
                    _success(_data.result);
                }
            });
        };

        // Secondes depuis minuit <-> "HH:MM" (champ heure) et "20h00" (affichage)
        var toInput = function(_seconds) {
            var minutes = Math.floor((parseInt(_seconds, 10) || 0) / 60) % 1440;
            return ('0' + Math.floor(minutes / 60)).slice(-2) + ':' + ('0' + (minutes % 60)).slice(-2);
        };
        var toText = function(_seconds) {
            return toInput(_seconds).replace(':', 'h');
        };
        var fromInput = function(_value) {
            var part = String(_value || '').split(':');
            if (part.length < 2) return null;
            return (parseInt(part[0], 10) * 60 + parseInt(part[1], 10)) * 60;
        };

        // Jours d'une pause en texte court
        var daysText = function(_weekdays) {
            var days = (_weekdays || []).slice(0, 7);
            var selected = days.map(function(day, index) { return day ? index : null; }).filter(function(index) { return index !== null; });
            var text;
            if (selected.length === 7) {
                text = '{{Tous les jours}}';
            } else if (selected.join() === '0,1,2,3,4') {
                text = '{{Du lundi au vendredi}}';
            } else if (selected.join() === '5,6') {
                text = '{{Le week-end}}';
            } else {
                text = selected.map(function(index) { return dayShort[index]; }).join(', ');
            }
            if ((_weekdays || [])[7]) {
                text += (text ? ' + ' : '') + '{{vacances scolaires}}';
            }
            return text;
        };

        // Nom déjà utilisé par une autre pause (sans tenir compte des majuscules) : contrôlé à l'ajout et quand le nom est modifié
        var nameTaken = function() {
            var nameKey = String($('#fbxPauses_name').val() || '').trim().toLowerCase();
            if (nameKey === '' || (editing && String(editing.name || '').trim().toLowerCase() === nameKey)) return null;
            return data.rules.find(function(rule) {
                return (!editing || String(rule.id) !== String(editing.id)) && String(rule.name || '').trim().toLowerCase() === nameKey;
            }) || null;
        };
        // Alerte sous le champ pendant la saisie, bouton "Appliquer" bloqué tant que le nom est en double
        var checkName = function() {
            var rule = nameTaken();
            var warning = $('#fbxPauses_nameWarning');
            warning.find('span').text(rule ? '{{Une autre pause porte déjà ce nom}} (' + toText(rule.start_time) + ' - ' + toText(rule.end_time) + ', ' + daysText(rule.weekdays) + ')' : '');
            warning.toggle(!!rule);
            $('#fbxPauses_name').closest('div').toggleClass('has-error', !!rule);
            $('#fbxPauses_actions [data-action=save]').toggleClass('disabled', !!rule);
            return !rule;
        };

        // Phrase de résumé, comme dans Freebox OS
        var summary = function() {
            var start = fromInput($('#fbxPauses_start').val());
            var end = fromInput($('#fbxPauses_end').val());
            var box = $('#fbxPauses_summary');
            if (start === null || end === null) {
                box.text('');
                return;
            }
            if (start === end) {
                box.text('{{L\'heure de fin doit être différente de l\'heure de début}}');
            } else if (end < start) {
                box.text('{{La pause commencera chaque jour sélectionné à}} ' + toText(start) + ' {{et finira le jour suivant à}} ' + toText(end));
            } else {
                box.text('{{La pause commencera chaque jour sélectionné à}} ' + toText(start) + ' {{et finira à}} ' + toText(end));
            }
        };

        var fillTable = function() {
            var tbody = $('#fbxPauses_table tbody').empty();
            if (data.rules.length === 0) {
                tbody.append($('<tr>').append($('<td colspan="5" class="text-center">').text('{{Aucune pause planifiée}}')));
                return;
            }
            data.rules.forEach(function(rule) {
                var hours = toText(rule.start_time) + ' - ' + toText(rule.end_time) + ((parseInt(rule.end_time, 10) <= parseInt(rule.start_time, 10)) ? ' {{(lendemain)}}' : '');
                var actions = $('<td class="text-right">').append(
                    $('<a class="btn btn-xs btn-danger" data-action="delete">').attr('data-id', rule.id).append($('<i class="fas fa-trash">'), ' {{Supprimer}}')
                );
                // Clic sur la ligne : description de la pause ouverte
                tbody.append($('<tr class="fbxPauses_row">').attr('data-id', rule.id).attr('title', readOnly ? '{{Voir la pause}}' : '{{Modifier la pause}}')
                    .toggleClass('fbxPauses_disabled', !rule.enabled).toggleClass('fbxPauses_selected', !!editing && String(editing.id) === String(rule.id)).append(
                    $('<td>').text(rule.name || ''),
                    $('<td>').text(hours),
                    $('<td>').text(daysText(rule.weekdays)),
                    $('<td class="text-center fbxPauses_state">').append($('<i>').addClass(rule.enabled ? 'fas fa-check fbxPauses_ok' : 'fas fa-times icon_red')),
                    actions
                ));
            });
            if (readOnly) {
                tbody.find('.btn').addClass('disabled').attr('title', '{{Réservé aux administrateurs}}');
            }
        };

        // Vacances scolaires du profil : une zone ou aucune, enregistrée avec le bouton "Appliquer" (actif seulement si le choix a changé)
        var holidaysChoice = '';
        var holidayZones = [
            ['a', '{{Zone A}}'],
            ['b', '{{Zone B}}'],
            ['c', '{{Zone C}}'],
            ['corse', '{{Corse}}'],
            ['', '{{Aucune}}']
        ];
        var paintHolidays = function() {
            $('#fbxPauses_holidays .fbxPauses_zone').each(function() {
                $(this).toggleClass('fbxPauses_on', String($(this).attr('data-zone')) === holidaysChoice);
            });
            $('#fbxPauses [data-action=holidays]').toggleClass('disabled', readOnly || holidaysChoice === (data.holidays || ''));
        };
        var fillHolidays = function() {
            holidaysChoice = data.holidays || '';
            var box = $('#fbxPauses_holidays').empty();
            holidayZones.forEach(function(zone) {
                box.append($('<a class="fbxPauses_day fbxPauses_zone">').attr('data-zone', zone[0])
                    .attr('title', zone[0] ? '{{Vacances scolaires}} - ' + zone[1] : '{{Aucune période de vacances}}')
                    .toggleClass('fbxPauses_on', (data.holidays || '') === zone[0]).toggleClass('fbxPauses_off', readOnly && (data.holidays || '') !== zone[0])
                    .append($('<span>').text(zone[1])));
            });
            paintHolidays();
        };
        $('#fbxPauses_holidays').on('click', '.fbxPauses_zone', function() {
            if (readOnly || data === null) return;
            holidaysChoice = String($(this).attr('data-zone'));
            paintHolidays();
        });
        $('#fbxPauses').on('click', '[data-action=holidays]', function() {
            if (readOnly || data === null || holidaysChoice === (data.holidays || '')) return;
            ajax('ParentalHolidays', {
                holidays: holidaysChoice
            }, function() {
                jeedomUtils.showAlert({
                    message: '{{Vacances du profil modifiées}}',
                    level: 'success'
                });
                load();
            });
        });

        var load = function() {
            ajax('ParentalRules', null, function(_result) {
                data = _result;
                $('#fbxPauses_title').text('{{Pauses planifiées}} - ' + data.name);
                setTitle('{{Pauses planifiées}} - ' + data.name);
                fillHolidays();
                fillTable();
            });
        };

        // Formulaire d'ajout (_rule absent) ou de modification
        var openForm = function(_rule) {
            editing = _rule || null;
            var rule = _rule || {
                name: '',
                start_time: 72000,
                end_time: 25200,
                weekdays: [true, true, true, true, true, true, true, false],
                enabled: true
            };
            $('#fbxPauses_formTitle').text(_rule ? (readOnly ? '{{Pause planifiée}}' : '{{Modifier la pause planifiée}}') : '{{Ajouter une pause planifiée}}');
            $('#fbxPauses_table .fbxPauses_row').each(function() {
                $(this).toggleClass('fbxPauses_selected', !!_rule && String($(this).attr('data-id')) === String(_rule.id));
            });
            $('#fbxPauses_name').val(rule.name || '');
            $('#fbxPauses_start').val(toInput(rule.start_time));
            $('#fbxPauses_end').val(toInput(rule.end_time));
            $('#fbxPauses_enabled').prop('checked', !!rule.enabled);
            var days = $('#fbxPauses_days').empty();
            dayNames.forEach(function(name, index) {
                var input = $('<input type="checkbox">').attr('data-day', index).prop('checked', !!(rule.weekdays || [])[index]);
                // Vacances scolaires : seulement si le profil a des jours particuliers (déjà cochée : laissée modifiable)
                var disabled = (index === 7 && !data.cdayranges && !input.prop('checked'));
                input.prop('disabled', disabled || readOnly);
                var chip = $('<label class="fbxPauses_day">').attr('title', name).toggleClass('fbxPauses_holidays', index === 7)
                    .toggleClass('fbxPauses_on', input.prop('checked')).toggleClass('fbxPauses_off', disabled)
                    .append(input, $('<span>').text(index === 7 ? name : dayShort[index]));
                if (disabled) chip.attr('title', '{{Aucune période de vacances associée au profil}}');
                days.append(chip);
            });
            summary();
            checkName();
            // Lecture seule : description affichée sans modification possible
            $('#fbxPauses_name, #fbxPauses_start, #fbxPauses_end, #fbxPauses_enabled').prop('disabled', readOnly);
            $('#fbxPauses_actions [data-action=save]').toggle(!readOnly);
            $('#fbxPauses_form').toggleClass('fbxPauses_readOnly', readOnly).show();
            if (!readOnly) $('#fbxPauses_name').focus();
        };

        $('#fbxPauses').on('click', '[data-action=add]', function() {
            if (readOnly || data === null) return;
            openForm(null);
        });
        $('#fbxPauses_table').on('click', '.fbxPauses_row', function(_event) {
            if ($(_event.target).closest('[data-action=delete]').length) return;
            var id = String($(this).attr('data-id'));
            openForm(data.rules.find(function(rule) { return String(rule.id) === id; }));
        });
        $('#fbxPauses_table').on('click', '[data-action=delete]', function() {
            if (readOnly) return;
            var id = String($(this).attr('data-id'));
            var rule = data.rules.find(function(_rule) { return String(_rule.id) === id; }) || {};
            jeeDialog.confirm('{{Supprimer la pause}} "' + (rule.name || id) + '" ?', function(result) {
                if (!result) return;
                ajax('ParentalRuleDelete', {
                    rule_id: id
                }, function() {
                    jeedomUtils.showAlert({
                        message: '{{Pause supprimée}}',
                        level: 'success'
                    });
                    if (editing && String(editing.id) === id) {
                        $('#fbxPauses_form').hide();
                        editing = null;
                    }
                    load();
                });
            });
        });
        $('#fbxPauses_start, #fbxPauses_end').on('change input', summary);
        $('#fbxPauses_name').on('input change', checkName);
        $('#fbxPauses_days').on('change', 'input', function() {
            $(this).closest('.fbxPauses_day').toggleClass('fbxPauses_on', this.checked);
        });
        $('#fbxPauses_actions').on('click', '[data-action=cancel]', function() {
            $('#fbxPauses_form').hide();
            editing = null;
            $('#fbxPauses_table .fbxPauses_row').removeClass('fbxPauses_selected');
        });
        $('#fbxPauses_actions').on('click', '[data-action=save]', function() {
            if (readOnly) return;
            // Noms en double interdits (aussi vérifié côté serveur)
            if (!checkName()) {
                $('#fbxPauses_name').focus();
                return;
            }
            var weekdays = [];
            $('#fbxPauses_days input').each(function() {
                weekdays[parseInt($(this).attr('data-day'), 10)] = $(this).prop('checked');
            });
            var start = fromInput($('#fbxPauses_start').val());
            var end = fromInput($('#fbxPauses_end').val());
            ajax('ParentalRuleSave', {
                rule_id: editing ? editing.id : '',
                name: $('#fbxPauses_name').val(),
                start_time: start === null ? '' : start,
                end_time: end === null ? '' : end,
                weekdays: JSON.stringify(weekdays),
                enabled: $('#fbxPauses_enabled').prop('checked') ? 1 : 0
            }, function() {
                jeedomUtils.showAlert({
                    message: editing ? '{{Pause modifiée}}' : '{{Pause ajoutée}}',
                    level: 'success'
                });
                $('#fbxPauses_form').hide();
                editing = null;
                load();
            });
        });

        if (readOnly) {
            $('#fbxPauses').prepend($('<div class="alert alert-info">').append($('<i class="fas fa-lock">'), ' {{Lecture seule : les modifications sont réservées aux administrateurs}}'));
            $('#fbxPauses [data-action=add]').addClass('disabled').attr('title', '{{Réservé aux administrateurs}}');
        }
        load();
    })();
</script>
