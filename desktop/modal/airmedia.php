<?php
// Fenêtre AirMedia "Choisir un fichier" (bouton du champ URL du widget Air Média, Dashboard) : administrateurs uniquement
// Ouverture : index.php?v=d&plugin=Freebox_OS&modal=airmedia&id=<id de l'équipement>&type=photo|video
// - Disque de la Freebox : dossiers et fichiers (photos ou vidéos selon le type), un clic sur un fichier le choisit
// - Depuis cet appareil : envoi du fichier sur la Freebox (dossier "Jeedom AirMedia", supprimé à l'Arrêt, au fichier suivant ou après 3 h)
// Le chemin du fichier sur la Freebox est mis dans le champ URL du widget (choix local, envoyé au clic sur Lecture)
if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$eqLogic = eqLogic::byId(init('id'));
$maxSize = is_object($eqLogic) ? max(1, (int) $eqLogic->getConfiguration('airmediaMaxSize', 200)) : 200;
$type = in_array(init('type'), array('photo', 'video'), true) ? init('type') : '';
?>
<div id="fbxAirMedia">
    <div id="fbxAirMedia_alert"></div>
    <ul class="nav nav-tabs" role="tablist">
        <li role="presentation" class="active"><a href="#fbxAirMedia_disk" role="tab" data-toggle="tab"><i class="fas fa-hdd"></i> {{Disque de la Freebox}}</a></li>
        <li role="presentation"><a href="#fbxAirMedia_upload" role="tab" data-toggle="tab"><i class="fas fa-upload"></i> {{Depuis cet appareil}}</a></li>
    </ul>
    <div class="tab-content">
        <div role="tabpanel" class="tab-pane active" id="fbxAirMedia_disk">
            <div class="fbxAir-path">
                <a class="btn btn-default btn-xs" data-action="up" title="{{Dossier parent}}"><i class="fas fa-level-up-alt"></i></a>
                <span id="fbxAirMedia_path">/</span>
            </div>
            <div class="fbxAir-list" id="fbxAirMedia_list">
                <div class="text-center">{{Chargement...}}</div>
            </div>
        </div>
        <div role="tabpanel" class="tab-pane" id="fbxAirMedia_upload">
            <p style="margin-top:10px;">{{Le fichier est envoyé sur le disque de la Freebox (dossier "Jeedom AirMedia"), puis supprimé au clic sur Arrêt, à l'envoi d'un autre fichier ou après 3 heures.}}</p>
            <p>{{Taille maximale}} : <b><?php echo $maxSize; ?> Mo</b></p>
            <input type="file" id="fbxAirMedia_file" class="form-control" accept="<?php echo ($type === 'photo') ? 'image/*' : (($type === 'video') ? 'video/*' : 'image/*,video/*'); ?>" />
            <progress id="fbxAirMedia_progress" max="100" value="0" style="display:none;"></progress>
            <div style="margin-top:10px;">
                <a class="btn btn-sm btn-success" data-action="send"><i class="fas fa-upload"></i> {{Envoyer}}</a>
            </div>
        </div>
    </div>
</div>

<script>
    // Styles communs des widgets et des fenêtres du plugin (desktop/css/Freebox_OS.css), chargés une seule fois par page
    if (!document.getElementById('fbx-widget-css')) {
        var fbxCss = document.createElement('link');
        fbxCss.id = 'fbx-widget-css';
        fbxCss.rel = 'stylesheet';
        fbxCss.href = 'plugins/Freebox_OS/desktop/css/Freebox_OS.css?v=<?php echo (int) @filemtime(__DIR__ . '/../css/Freebox_OS.css'); ?>';
        document.head.appendChild(fbxCss);
    }
    (function() {
        var eqId = <?php echo json_encode((string) init('id')); ?>;
        var mediaType = <?php echo json_encode($type); ?>;
        var maxSize = <?php echo (int) $maxSize; ?>;
        var alertBox = $('#fbxAirMedia_alert');
        var list = document.getElementById('fbxAirMedia_list');
        var stack = []; // dossiers parcourus (chemins en base64) : retour au dossier parent
        var current = '';

        var showError = function(_message) {
            jeedomUtils.showAlert({message: _message, level: 'danger'});
        };
        // Chemin choisi (en clair) mis dans le champ URL du widget, fenêtre fermée
        var choose = function(_clear) {
            var input = document.querySelector('.eqLogic[data-eqLogic_id="' + eqId + '"] input[data-fbx-local="media"]');
            if (input) {
                input.value = _clear;
                input.dispatchEvent(new Event('change'));
            }
            var dialog = jeeDialog.get('#fbxAirMedia');
            if (dialog) dialog.close();
        };
        var size = function(_bytes) {
            if (_bytes >= 1073741824) return (_bytes / 1073741824).toFixed(1) + ' Go';
            if (_bytes >= 1048576) return (_bytes / 1048576).toFixed(1) + ' Mo';
            return Math.max(1, Math.round(_bytes / 1024)) + ' Ko';
        };
        // Contenu d'un dossier du disque de la Freebox ('' : racine, les disques)
        var load = function(_path) {
            list.innerHTML = '<div class="text-center">{{Chargement...}}</div>';
            $.ajax({
                type: 'POST',
                url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                data: {action: 'AirMediaLs', id: eqId, path: _path, type: mediaType},
                dataType: 'json',
                global: false,
                error: function(request, status, error) {
                    handleAjaxError(request, status, error, alertBox);
                },
                success: function(_data) {
                    if (_data.state != 'ok') {
                        list.innerHTML = '';
                        return showError(_data.result);
                    }
                    current = _data.result.path;
                    document.getElementById('fbxAirMedia_path').textContent = _data.result.clear;
                    list.innerHTML = '';
                    if (!_data.result.items.length) {
                        list.innerHTML = '<div class="text-center text-muted" style="padding:8px;">{{Aucun dossier ni fichier compatible}}</div>';
                    }
                    _data.result.items.forEach(function(_item) {
                        var row = document.createElement('div');
                        row.className = 'fbxAir-item';
                        var name = document.createElement('span');
                        name.innerHTML = '<i class="' + (_item.dir ? 'fas fa-folder icon_orange' : 'far fa-file') + '"></i>';
                        name.appendChild(document.createTextNode(_item.name));
                        row.appendChild(name);
                        var info = document.createElement('span');
                        info.className = 'fbxAir-size';
                        info.textContent = _item.dir ? '' : size(_item.size);
                        row.appendChild(info);
                        row.addEventListener('click', function() {
                            if (_item.dir) {
                                stack.push(current);
                                load(_item.path);
                            } else {
                                choose(_item.clear);
                            }
                        });
                        list.appendChild(row);
                    });
                }
            });
        };
        document.querySelector('#fbxAirMedia [data-action="up"]').addEventListener('click', function() {
            if (stack.length) load(stack.pop());
        });
        // Envoi depuis cet appareil : taille contrôlée avant l'envoi, progression affichée
        document.querySelector('#fbxAirMedia [data-action="send"]').addEventListener('click', function() {
            var file = document.getElementById('fbxAirMedia_file').files[0];
            if (!file) return showError('{{Choisir un fichier}}');
            if (file.size > maxSize * 1048576) return showError('{{Fichier trop volumineux}} : ' + size(file.size) + ' ({{maximum}} ' + maxSize + ' Mo)');
            var button = this;
            var progress = document.getElementById('fbxAirMedia_progress');
            var form = new FormData();
            form.append('action', 'AirMediaUpload');
            form.append('id', eqId);
            form.append('file', file);
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php');
            xhr.upload.addEventListener('progress', function(_event) {
                if (_event.lengthComputable) progress.value = Math.round(_event.loaded / _event.total * 100);
            });
            xhr.onload = function() {
                button.classList.remove('disabled');
                progress.style.display = 'none';
                var data = null;
                try { data = JSON.parse(xhr.responseText); } catch (e) {}
                if (!data || data.state != 'ok') return showError(data ? data.result : '{{Envoi impossible}}');
                choose(data.result.path);
            };
            xhr.onerror = function() {
                button.classList.remove('disabled');
                progress.style.display = 'none';
                showError('{{Envoi impossible}}');
            };
            button.classList.add('disabled');
            progress.value = 0;
            progress.style.display = '';
            xhr.send(form);
        });
        load('');
    })();
</script>
