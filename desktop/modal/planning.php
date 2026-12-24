<?php
// Fenêtre planning en grille (mode de veille de la box, Wifi, téléchargements, bandeau LED de l'afficheur) : lecture seule pour les utilisateurs non administrateurs
// Ouverture : index.php?v=d&plugin=Freebox_OS&modal=planning&type=system|wifi|downloads|LCD&id=<id de l'équipement>
// Contrôle parental : pauses planifiées dans desktop/modal/planning.parental.php
if (!isConnect()) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$readOnly = !isConnect('admin');
?>
<div id="fbxPlanning">
    <div id="fbxPlanning_alert"></div>
    <legend style="padding-left:0;margin-left:0;"><i class="fas fa-calendar-alt icon_blue"></i> <span id="fbxPlanning_title">{{Planning}}</span></legend>
    <div id="fbxPlanning_controls"></div>
    <div id="fbxPlanning_legend"></div>
    <div id="fbxPlanning_grid">
        <div class="text-center">{{Chargement...}}</div>
    </div>
    <div id="fbxPlanning_info"></div>
    <div id="fbxPlanning_actions">
        <a class="btn btn-sm btn-default" data-action="reload"><i class="fas fa-times"></i> {{Annuler}}</a>
        <a class="btn btn-sm btn-success" data-action="apply"><i class="fas fa-check"></i> {{Appliquer}}</a>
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
        var planningType = <?php echo json_encode((string) init('type')); ?>;
        var planningId = <?php echo json_encode((string) init('id')); ?>;
        var readOnly = <?php echo $readOnly ? 'true' : 'false'; ?>;
        var days = ['{{Lun}}', '{{Mar}}', '{{Mer}}', '{{Jeu}}', '{{Ven}}', '{{Sam}}', '{{Dim}}'];
        var root = document.getElementById('fbxPlanning');
        var alertBox = $('#fbxPlanning_alert');
        var data = null; // planning reçu : resolution, states, mapping
        var mapping = []; // grille en cours de modification
        var brush = null; // état appliqué au clic / glisser
        var colors = {};

        // Titre de la fenêtre (seul le texte, l'icône du core est conservée)
        var setTitle = function(_text) {
            try {
                var titleBar = jeeDialog.get('#jee_modal', 'title');
                var titleSpan = titleBar.querySelector('span.title');
                if (titleSpan) {
                    titleSpan.textContent = _text;
                }
            } catch (e) {}
        };
        setTitle('{{Planning}}');

        var ajax = function(_action, _params, _success) {
            $.ajax({
                type: 'POST',
                url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                data: $.extend({
                    action: _action,
                    type: planningType,
                    id: planningId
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

        // Heure d'un créneau (ex. 7:30)
        var slotTime = function(_slot) {
            var minutes = Math.round(_slot * 1440 / data.resolution);
            return Math.floor(minutes / 60) + ':' + ('0' + (minutes % 60)).slice(-2);
        };

        var paintCell = function(_cell) {
            var index = parseInt(_cell.getAttribute('data-index'), 10);
            if (isNaN(index) || brush === null || mapping[index] === brush) return;
            mapping[index] = brush;
            _cell.style.background = colors[brush];
            root.classList.add('fbxPlanning_changed');
        };

        // Réglages au-dessus de la grille (ex. Wifi : Planification, Type de mise en veille), exécutés par les commandes de l'équipement
        var execCmd = function(_id, _value, _success) {
            jeedom.cmd.execute({
                id: _id,
                value: _value || {},
                error: function(_error) {
                    jeedomUtils.showAlert({
                        message: _error.message,
                        level: 'danger'
                    });
                    buildControls();
                },
                success: _success
            });
        };
        // Informations sous la grille : état du planning puis aide (le planning reste modifiable même s'il n'est pas activé)
        var setInfo = function() {
            var box = document.getElementById('fbxPlanning_info');
            box.innerHTML = '';
            [data.info || '', readOnly ? '' : '{{Choisissez un état dans la légende puis cliquez ou glissez sur la grille. Le planning peut être modifié même s\'il n\'est pas activé.}}'].forEach(function(text) {
                if (text === '') return;
                var line = document.createElement('div');
                line.textContent = text;
                box.appendChild(line);
            });
        };
        var buildControls = function() {
            var box = document.getElementById('fbxPlanning_controls');
            box.innerHTML = '';
            var controls = data.controls || [];
            controls.forEach(function(control) {
                var line = document.createElement('label');
                line.className = 'fbxPlanning_control';
                var icon = document.createElement('i');
                icon.className = control.icon || '';
                line.appendChild(icon);
                line.appendChild(document.createTextNode(' ' + control.label));
                var input;
                if (control.type === 'toggle') {
                    input = document.createElement('input');
                    input.type = 'checkbox';
                    input.checked = !!control.value;
                    input.addEventListener('change', function() {
                        var value = input.checked;
                        execCmd(value ? control.on : control.off, null, function() {
                            control.value = value;
                            data.info = value ? '{{Planning activé}}' : '{{Planning désactivé : il ne sera pris en compte qu\'une fois activé}}';
                            setInfo();
                            buildControls();
                        });
                    });
                } else {
                    input = document.createElement('select');
                    input.className = 'form-control input-sm';
                    control.list.forEach(function(item) {
                        var option = document.createElement('option');
                        option.value = item.value;
                        option.textContent = item.label;
                        input.appendChild(option);
                    });
                    input.value = control.value;
                    input.addEventListener('change', function() {
                        var value = input.value;
                        execCmd(control.id, {
                            select: value
                        }, function() {
                            control.value = value;
                            // "Désactiver la planification" choisi dans la liste : interrupteur mis à jour
                            if (value === 'off') {
                                load();
                            }
                        });
                    });
                }
                input.disabled = input.disabled || readOnly;
                line.appendChild(input);
                box.appendChild(line);
            });
        };

        var build = function() {
            colors = {};
            data.states.forEach(function(state) {
                colors[state.value] = state.color;
            });
            mapping = data.mapping.slice();
            brush = readOnly ? null : data.states[data.states.length > 1 ? 1 : 0].value;
            root.classList.remove('fbxPlanning_changed');
            document.getElementById('fbxPlanning_title').textContent = '{{Planning}} - ' + data.name;
            setTitle('{{Planning}} - ' + data.name);
            setInfo();
            buildControls();

            // Légende : un clic choisit l'état à appliquer sur la grille
            var legend = document.getElementById('fbxPlanning_legend');
            legend.innerHTML = '';
            data.states.forEach(function(state) {
                var item = document.createElement('a');
                item.className = 'fbxPlanning_state' + (state.value === brush ? ' fbxPlanning_active' : '');
                item.setAttribute('data-value', state.value);
                var swatch = document.createElement('span');
                swatch.style.background = state.color;
                item.appendChild(swatch);
                item.appendChild(document.createTextNode(state.label));
                legend.appendChild(item);
            });

            // Grille : une ligne par jour, une colonne par créneau, heures en en-tête
            var grid = document.getElementById('fbxPlanning_grid');
            grid.innerHTML = '';
            grid.style.gridTemplateColumns = '40px repeat(' + data.resolution + ', minmax(6px, 1fr))';
            var perHour = data.resolution / 24;
            grid.appendChild(document.createElement('span'));
            for (var hour = 0; hour < 24; hour++) {
                var head = document.createElement('span');
                head.className = 'fbxPlanning_hour';
                head.style.gridColumn = 'span ' + perHour;
                head.textContent = (hour % 2 === 0) ? hour : '';
                grid.appendChild(head);
            }
            days.forEach(function(day, dayIndex) {
                var label = document.createElement('span');
                label.className = 'fbxPlanning_day';
                label.textContent = day;
                grid.appendChild(label);
                for (var slot = 0; slot < data.resolution; slot++) {
                    var index = dayIndex * data.resolution + slot;
                    var cell = document.createElement('span');
                    cell.className = 'fbxPlanning_cell' + ((slot % perHour === 0) ? ' fbxPlanning_hourStart' : '');
                    cell.setAttribute('data-index', index);
                    cell.style.background = colors[mapping[index]] || 'transparent';
                    cell.title = day + ' ' + slotTime(slot) + ' - ' + slotTime(slot + 1);
                    grid.appendChild(cell);
                }
            });
            root.classList.toggle('fbxPlanning_readOnly', readOnly);
        };

        var load = function() {
            alertBox.hide();
            ajax('GetPlanning', null, function(_result) {
                data = _result;
                build();
            });
        };

        // Choix de l'état
        $('#fbxPlanning_legend').on('click', '.fbxPlanning_state', function() {
            if (readOnly) return;
            brush = this.getAttribute('data-value');
            $('#fbxPlanning_legend .fbxPlanning_state').removeClass('fbxPlanning_active');
            this.classList.add('fbxPlanning_active');
        });

        // Clic ou glisser sur la grille (souris et écran tactile)
        var painting = false;
        var grid = document.getElementById('fbxPlanning_grid');
        grid.addEventListener('pointerdown', function(_event) {
            if (readOnly || !_event.target.classList.contains('fbxPlanning_cell')) return;
            painting = true;
            _event.preventDefault();
            paintCell(_event.target);
        });
        grid.addEventListener('pointermove', function(_event) {
            if (!painting) return;
            var target = document.elementFromPoint(_event.clientX, _event.clientY);
            if (target && target.classList.contains('fbxPlanning_cell') && grid.contains(target)) {
                paintCell(target);
            }
        });
        document.addEventListener('pointerup', function() {
            painting = false;
        });

        $('#fbxPlanning_actions').on('click', '[data-action=reload]', function() {
            if (!root.classList.contains('fbxPlanning_changed')) return;
            load();
        });
        $('#fbxPlanning_actions').on('click', '[data-action=apply]', function() {
            if (readOnly || data === null) return;
            var send = function() {
                ajax('SetPlanning', {
                    mapping: JSON.stringify(mapping)
                }, function() {
                    jeedomUtils.showAlert({
                        message: '{{Planning enregistré}}',
                        level: 'success'
                    });
                    load();
                });
            };
            send();
        });

        if (readOnly) {
            $('#fbxPlanning').prepend($('<div class="alert alert-info">').append($('<i class="fas fa-lock">'), ' {{Lecture seule : les modifications sont réservées aux administrateurs}}'));
            $('#fbxPlanning_actions .btn').addClass('disabled').attr('title', '{{Réservé aux administrateurs}}');
        }
        load();
    })();
</script>
