progress(0);
eqLogic_id = null;

$('.bt_FreeboxOS_Next').off('click').on('click', function () {
    funNext();
});

$('.bt_FreeboxOS_Previous').off('click').on('click', function () {
    funPrev();
});

$('.bt_eqlogic_standard').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{recherche des équipements standards}} ◀︎───────────");
    runScan($(this), 'SearchArchi');
});

$('.bt_eqlogic_tiles').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{recherche des tiles}} ◀︎───────────");
    runScan($(this), 'SearchTile');
});

$('.bt_eqlogic_control_parental').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{recherche des contrôles parentaux}} ◀︎───────────");
    runScan($(this), 'SearchParental');
});

$('.bt_FreeboxOS_Save').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Sauvegarde des Paramètres}}:/fg: ◀︎───────────");
    ip = $('#input_freeboxIP').val();
    //VersionAPP = $('#input_freeAppVersion').val();
    VersionAPP = null;
    Categorie = $('#sel_object_default').val();
    Airmedia = $('#checkbox_freeboxAirmedia').is(':checked') ? 1 : 0;
    SetSetting(ip, VersionAPP, Categorie, Airmedia);
});

$('.bt_Freebox_Autorisation').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{Autorisation Freebox}} ◀︎───────────");
    autorisationFreebox();
});
$('.bt_FreeboxOS_resetAPI').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{Reset de la version API}} ◀︎───────────");
    ResetAPI();
    
});

$('.bt_FreeboxOS_droitVerif').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{vérification des droits}} ◀︎───────────");
    GetSessionData();
});
// Ouverture de l'interface Freebox (locale ou à distance) : on relance la vérification automatiquement
$('.bt_FreeboxOS, .bt_FreeboxOS_remote').on('click', function () {
    startRightsAutoCheck();
});
$('.bt_FreeboxOS_droitVerif_pass').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Ignorer la vérification des droits}}:/fg: ◀︎───────────");
    funNext();
});

$('.bt_FreeboxOS_ResetConfig').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Reset de la configuration}}:/fg: ◀︎───────────");
    SetDefaultSetting();
    //GetSetting();
    logs('info', "──────────▶︎ :fg-warning:{{Fin Reset de la configuration}}:/fg: ◀︎───────────");
    $('.bt_FreeboxOS_Next').show();
});

$('.bt_FreeboxOS_Room').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{Recherche des pièces}} ◀︎───────────");
    //SearchTile_room();
});

$('.bt_FreeboxOS_Save_room').on('click', function () {
    checkvalue = $('.checkbox_freeboxTiles:checked').val();
    if (checkvalue == null) {
        logs('info', "───▶︎ :fg-info:Cron Global Titles ::/fg: NOK");
        cron_tiles = '0';
    } else {
        logs('info', "───▶︎ :fg-info:Cron Global Titles ::/fg: OK:");
        cron_tiles = '1';
    };
    console.log('CRON TILES : ' + cron_tiles)
    SetSettingTiles(cron_tiles);
    logs('info', "──────────▶︎ :fg-warning:{{Sauvegarde des Pièces des Tiles}}:/fg: ◀︎───────────");
});


function updateMenu(objectclass) {
    $('.li_FreeboxOS_Summary.active').removeClass('active');
    $(objectclass).addClass('active');
    $('.FreeboxOS_Display').hide();
    $('.FreeboxOS_Display.' + $(objectclass).attr('data-href')).show();
}

function autorisationFreebox() {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "connect",
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {

            if (!data.result.success) {
                $('#div_alert').showAlert({
                    message: data.result.msg,
                    level: 'danger'
                });
                if (data.result.error_code == "new_apps_denied")
                    $('.textFreebox').text('{{L\'association de nouvelles applications est désactivée. Merci de modifier les réglages de votre Freebox et relancer ensuite l\'authentification}}');
                logs('error', "{{L\'association de nouvelles applications est désactivée ou la version du Freebox Server n'est pas correct}}");
                return;
            } else {
                sendToBdd(data.result);
                $('.textFreebox').text('{{Merci d\'appuyer sur le bouton V de votre Freebox, afin de confirmer l\'autorisation d\'accès à votre Freebox.}}');
                logs('info', '(' + data.result.error_code + ') ' + "{{Attente appuie sur le bouton V}}");
                $('.img-freeboxOS').attr('src', 'plugins/Freebox_OS/core/img/authentification.jpg');
                progress(40);
                setTimeout(AskTrackAuthorization, 3000);
            }
        }
    });
}

// Scans de l'étape « Scan des équipements » : la carte est grisée une fois le scan terminé
// et la barre avance de 5 % par scan effectué, quel que soit l'ordre (80 % → 95 %)
var scansDone = {};

function scanProgress() {
    return 80 + Object.keys(scansDone).length * 5;
}

function runScan(button, action) {
    var card = button.closest('.thumbnail');
    if (scansDone[action] || button.hasClass('disabled')) {
        return;
    }
    button.addClass('disabled');
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: action,
        },
        dataType: 'json',
        error: function (request, status, error) {
            button.removeClass('disabled');
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            if (data.state != 'ok') {
                button.removeClass('disabled');
                $.fn.showAlert({ message: data.result, level: 'danger' });
                return;
            }
            scansDone[action] = true;
            card.css({ opacity: 0.45, filter: 'grayscale(100%)' });
            button.html(button.text() + ' <i class="fas fa-check"></i>');
            progress(scanProgress());
        }
    });
}

function SearchTile_room() { // Ligne 148
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "SearchTile_group", //Ligne 153
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            pieces = data.result.piece;
            object = data.result.objects;
            $("#table_room tr").remove();
            $('#table_room thead').append("<tr><th style=\"width: 320px\">{{Pièces Freebox}}</th><th>{{Objects Jeedom}}</th></tr>");
            for (var i = 0; i < pieces; i++) { // Ligne 164
                var piece = pieces[i];
                var tr = '<tr class="piece">';
                tr += '<td>';
                tr += '<input class="titleRoomAttr form-control" data-l1key="PieceName" value="' + piece + '" disabled/>';
                tr += '</td>';
                tr += '<td><select id="' + piece + '" class="titleRoomAttr form-control" data-l1key="object_id">' + object + '</td>';
                tr += '</tr>';
                $('#table_room tbody').append(tr);
                value = data.result.config[piece];
                $('#' + piece).val(value);
            }
        }
    });
}

function sendToBdd(jsonParser) {
    var fbx_app_token = jsonParser.result.app_token;
    var fbx_track_id = jsonParser.result.track_id;
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "sendToBdd",
            app_token: fbx_app_token,
            track_id: fbx_track_id
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            if (!data) {
                $('#div_alert').showAlert({
                    message: '{{Erreur lors de l\'enregistrement du token Freebox}}',
                    level: 'danger'
                });
                logs('error', '{{Erreur lors de l\'enregistrement du token Freebox}}');
                return;
            }
        }
    });
}

function AskTrackAuthorization() {
    if ($('.li_FreeboxOS_Summary.active').attr('data-href') == "authentification") {

        $('.textFreebox').hide();
        $('.bt_FreeboxOS_Next').hide();
        $('.bt_FreeboxOS_Previous').hide();
        $('.FreeboxOS_OK').hide();
        $('.FreeboxOS_OK_NEXT').hide();

        $.ajax({
            type: "POST",
            url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
            data: {
                action: "ask_track_authorization",
            },
            dataType: 'json',
            error: function (request, status, error) {
                handleAjaxError(request, status, error);
            },
            success: function (data) {
                if (!data.result.success) {
                    $('#div_alert').showAlert({
                        message: data.result.msg,
                        level: 'danger'
                    });
                    logs('error', data.result.msg);
                } else {
                    $('.textFreebox').show();
                    $('.bt_FreeboxOS_Next').show();
                    $('.bt_FreeboxOS_Previous').show();
                    switch (data.result.result.status) {
                        case "unknown":
                            $('.textFreebox').text('{{L\'application a un token invalide ou a été révoqué, il faut relancer l\'authentification. Merci}}');
                            logs('error', "ERREUR : " + '(' + data.result.result.status + ') ' + "{{L\'application a un token invalide ou a été révoqué, il faut relancer l\'authentification}}");
                            //Good();
                            progress(-1);
                            break;
                        case "pending":
                            $('.textFreebox').text('{{Vous n\'avez pas encore validé l\'application sur la Freebox.}}');
                            setTimeout(AskTrackAuthorization, 3000);
                            break;
                        case "timeout":
                            $('.textFreebox').text('{{Vous n\'avez pas validé à temps, il faut relancer l\'authentification. Merci}}');
                            logs('error', "ERREUR : " + '(' + data.result.result.status + ') ' + "{{Vous n\'avez pas validé à temps, il faut relancer l\'authentification}}");
                            Good();
                            progress(-1);
                            break;
                        case "granted":
                            $('.textFreebox').text('{{Félicitation votre Freebox est maintenant reliée à Jeedom.}}');
                            logs('info', '(' + data.result.result.status + ') ' + "{{Félicitation votre Freebox est maintenant reliée à Jeedom}}");
                            $('.FreeboxOS_OK').show();
                            $('.FreeboxOS_OK_NEXT').show();
                            $('.FreeboxOS_Display.' + $(this).attr('rights')).show();
                            progress(45);
                            break;
                        case "denied":
                            $('.textFreebox').text('{{Vous avez refusé, il faut relancer l\'authentification. Merci}}');
                            logs('error', '(' + data.result.result.status + ') ' + "{{Vous avez refusé, il faut relancer l\'authentification}}");
                            progress(-1);
                            Good();
                            break;
                        default:
                            $('.textFreebox').text('{{REST OK : track_authorization -> Error 4 : Inconnue}}');
                            logs('error', '(' + data.result.result.status + ') ' + "{{REST OK : track_authorization -> Error 4 : Inconnue}}");
                            Good();
                            break;
                    }
                }
            }
        });
    } else {
        $('.textFreebox').show();
        $('.bt_FreeboxOS_Next').show();
        $('.bt_FreeboxOS_Previous').show();
        $('.FreeboxOS_OK').show();
        $('.FreeboxOS_OK_NEXT').show();
    }
}

function Good() {
    $('.bt_FreeboxOS_Previous').hide();
    $('.bt_FreeboxOS_Next').hide();
    $('.alert-info.FreeboxOS_OK').text('{{Authentification réussi}}');
    logs('info', "Authentification réussi");
}

function progress(ProgressPourcent) {
    if (ProgressPourcent == -1) {
        $('#div_progressbar').removeClass('progress-bar-success progress-bar-info progress-bar-warning');
        $('#div_progressbar').addClass('active progress-bar-danger');
        $('#div_progressbar').width('100%');
        $('#div_progressbar').attr('aria-valuenow', 100);
        $('#div_progressbar').html('N/A');
        return;
    }
    if (ProgressPourcent == 100) {
        $('#div_progressbar').removeClass('active progress-bar-animated progress-bar-info progress-bar-danger progress-bar-warning');
        $('#div_progressbar').addClass('progress-bar-success');
        $('#div_progressbar').width(ProgressPourcent + '%');
        $('#div_progressbar').attr('aria-valuenow', ProgressPourcent);
        $('#div_progressbar').html('{{FIN}}');
        return;
    }
    $('#div_progressbar').removeClass('active progress-bar-animated progress-bar-info progress-bar-danger progress-bar-warning');
    $('#div_progressbar').addClass('progress-bar-success');
    $('#div_progressbar').width(ProgressPourcent + '%');
    $('#div_progressbar').attr('aria-valuenow', ProgressPourcent);
    $('#div_progressbar').html(ProgressPourcent + '%');
}

function GetSetting() {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "GetSetting",
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            //logs('info', "───▶︎ :fg-success:{{Lecture des données}}:/fg: ");
            $('#input_freeboxIP').val(data.result.ip);
            logs('info', "───▶︎ :fg-info:IP ::/fg: " + data.result.ip);
            $('#input_freeNameAPP').val(data.result.NameAPP);
            logs('info', "───▶︎ :fg-info:{{Nom API}} ::/fg: " + data.result.NameAPP);
            $('#input_IdApp').val(data.result.IdApp);
            logs('info', "───▶︎ :fg-info:Id API ::/fg: " + data.result.IdApp);
            $('#input_DeviceName').val(data.result.DeviceName);
            logs('info', "───▶︎ :fg-info:{{Nom de votre Jeedom}} ::/fg: " + data.result.DeviceName);
            $('#sel_object_default').val(data.result.Categorie);
            logs('info', "───▶︎ :fg-info:{{Objet par défaut}} ::/fg: " + data.result.Categorie);
            $('#checkbox_freeboxAirmedia').prop('checked', data.result.Airmedia == 1);
            logs('info', "───▶︎ :fg-info:{{Création de l'équipement Air Média}} ::/fg: " + (data.result.Airmedia == 1 ? 'OK' : 'NOK'));
            logs('info', "───▶︎ :fg-info:{{Version API Freebox}} ::/fg: " + data.result.API);     
            $('#input_API').val(data.result.API);

            console.log('IP : ' + data.result.ip)
            console.log('Nom API : ' + data.result.DeviceName)
            console.log('Objet par défaut : ' + data.result.Categorie)
            console.log('Version API : ' + data.result.API)
            if (data.result.DeviceName == null || data.result.DeviceName == "") {
                $('.bt_FreeboxOS_Next').hide();
                $('.textFreebox').text('{{Votre Jeedom n\'a pas de Nom, il est impossible de continuer l\'appairage}}');
                logs('error', "ERREUR : " + "{{Votre Jeedom n\'a pas de Nom, il est impossible de continuer l\'appairage}}");
                $('#div_alert').showAlert({
                    message: '{{Votre Jeedom n\'a pas de Nom, il est impossible de continuer l\'appairage}}',
                    level: 'danger'
                });
            } else {
                $('.textFreebox').text('');
                $('.FreeboxOS_OK_NEXT').show();
            }
            if (data.result.LogLevel == 100) {
                var debugHides = document.getElementsByClassName('debugFreeOS');
                for (var i = 0; i < debugHides.length; i++) {
                    var debugHide = debugHides[i];
                    debugHide.classList.remove("debugHide");
                }
            } else {
                var debugShows = document.getElementsByClassName('debugFreeOS');
                for (var i = 0; i < debugShows.length; i++) {
                    var debugShow = debugShows[i];
                    debugShow.classList.add("debugHide");
                }
            }
        }
    });
}
function GetSettingTiles() {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "GetSettingTiles",
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            if (data.result.CronTiles == 0) {
                logs('info', "───▶︎ :fg-warning:Cron Global Titles ACTIVATION ::/fg: NOK");
                console.log('Cron Global Titles ACTIVATION - FALSE - : ' + data.result.CronTiles);
                $('.checkbox_freeboxTiles').prop('checked', false);
            } else {
                logs('info', "───▶︎ :fg-info:Cron Global Titles ACTIVATION ::/fg: OK");
                console.log('Cron Global Titles ACTIVATION - TRUE - : ' + data.result.CronTiles);
                $('.checkbox_freeboxTiles').prop('checked',true);
            };
        }
    });
}

function ResetAPI() {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "ResetAPI",
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            //GetSetting();
        }
    });
}

function SetSetting(ip, VersionAPP, Categorie, Airmedia) {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "SetSetting",
            ip: ip,
            Categorie: Categorie,
            Airmedia: Airmedia,
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            GetSetting();
        }
    });
}
function SetSettingTiles(CronTiles) {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "SetSettingTiles",
            cron_tiles: cron_tiles,
            //fCmdbyCmd: CmdbyCmd,
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            GetSetting();
            $('.FreeboxOS_OK_NEXT').show();
        }
    });
}

function SetDefaultSetting() {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "resetSetting",
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            GetSetting();
        }
    });
}

function GetSessionData(auto) {
    if (auto && rightsAutoCheck.busy) {
        return;
    }
    rightsAutoCheck.busy = true;

    $('.textFreebox').hide();
    $('.bt_FreeboxOS_Next').hide();
    $('.bt_FreeboxOS_Previous').hide();
    $('.FreeboxOS_OK').hide();
    $('.FreeboxOS_OK_NEXT').hide();
    $('.bt_FreeboxOS_droitVerif').show();
    $('.bt_Freebox').show();

    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "GetSessionData",
        },
        dataType: 'json',
        complete: function () {
            rightsAutoCheck.busy = false;
        },
        error: function (request, status, error) {
            // En vérification automatique, une erreur ponctuelle est ignorée : le prochain passage réessaiera
            if (!auto) {
                handleAjaxError(request, status, error);
            }
        },
        success: function (data) {
            if (!data.result || !data.result.success) {
                $('#rightsSummary').removeClass('alert-success alert-warning').addClass('alert-danger')
                    .html('<i class="fas fa-times-circle"></i> {{Impossible de lire les droits : la Freebox a refusé la connexion. Vérifiez l\'authentification puis relancez la vérification.}}').show();
            }
            if (data.result && data.result.success) {
                var permissions = data.result.result.permissions;
                UpdateStatus("calls", permissions.calls);
                UpdateStatus("camera", permissions.camera);
                UpdateStatus("contacts", permissions.contacts);
                UpdateStatus("downloader", permissions.downloader);
                UpdateStatus("explorer", permissions.explorer);
                UpdateStatus("home", permissions.home);
                UpdateStatus("parental", permissions.parental);
                UpdateStatus("player", permissions.player);
                UpdateStatus("profile", permissions.profile);
                UpdateStatus("pvr", permissions.pvr);
                UpdateStatus("settings", permissions.settings);
                UpdateStatus("tv", permissions.tv);
                UpdateStatus("vm", permissions.vm);
                UpdateStatus("wdo", permissions.wdo);

                if (showRightsSummary(permissions)) {
                    stopRightsAutoCheck();
                    logs('info', "───▶︎ :fg-info:{{Les droits sont}}:/fg: OK");
                    $('.textFreebox').show();
                    $('.bt_FreeboxOS_Next').show();
                    $('.bt_FreeboxOS_Previous').show();
                    $('.FreeboxOS_OK').show();
                    $('.FreeboxOS_OK_NEXT').show();
                    $('.bt_FreeboxOS_droitVerif').hide();
                    $('.bt_Freebox').hide();
                    progress(65);
                }
            }
        }
    });
}

// Vérification automatique des droits après ouverture de l'interface Freebox
// Intervalle de 5 s, arrêt de sécurité après 5 min (ou dès que les droits sont OK / qu'on quitte l'étape)
var RIGHTS_AUTOCHECK_INTERVAL = 5000;
var RIGHTS_AUTOCHECK_TIMEOUT = 5 * 60 * 1000;
var rightsAutoCheck = { timer: null, end: 0, busy: false };

function startRightsAutoCheck() {
    stopRightsAutoCheck();
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{vérification automatique des droits}} ◀︎───────────");
    rightsAutoCheck.end = Date.now() + RIGHTS_AUTOCHECK_TIMEOUT;
    updateRightsAutoCheckStatus();
    rightsAutoCheck.timer = setInterval(function () {
        // Modale fermée ou étape quittée : on arrête
        if (!$('.FreeboxOS_Display.rights').is(':visible')) {
            stopRightsAutoCheck();
            return;
        }
        if (Date.now() >= rightsAutoCheck.end) {
            stopRightsAutoCheck();
            logs('info', "───▶︎ :fg-warning:{{Vérification automatique des droits arrêtée (délai dépassé)}}:/fg:");
            $('#rightsAutoCheck').html('<i class="fas fa-hourglass-end"></i> {{Vérification automatique arrêtée après 5 minutes : cliquez sur Vérification des droits une fois les droits modifiés.}}').show();
            return;
        }
        updateRightsAutoCheckStatus();
        GetSessionData(true);
    }, RIGHTS_AUTOCHECK_INTERVAL);
}

function stopRightsAutoCheck() {
    if (rightsAutoCheck.timer) {
        clearInterval(rightsAutoCheck.timer);
        rightsAutoCheck.timer = null;
    }
    $('#rightsAutoCheck').hide().empty();
}

function updateRightsAutoCheckStatus() {
    var remaining = Math.max(0, Math.ceil((rightsAutoCheck.end - Date.now()) / 1000));
    var min = Math.floor(remaining / 60);
    var sec = ('0' + (remaining % 60)).slice(-2);
    $('#rightsAutoCheck').html('<i class="fas fa-sync fa-spin"></i> {{Vérification automatique des droits toutes les 5 secondes}} ({{arrêt dans}} ' + min + ':' + sec + ')').show();
}

// Bouton « Interface à distance » : affiché seulement si la Freebox expose un accès https à distance
function loadRemoteAccess() {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "GetRemoteAccess",
        },
        dataType: 'json',
        global: false,
        success: function (data) {
            if (data.state == 'ok' && data.result) {
                $('.bt_FreeboxOS_remote').attr('href', data.result).show();
            } else {
                $('.bt_FreeboxOS_remote').hide();
            }
        }
    });
}

// Droits nécessaires au fonctionnement du plugin (les autres sont facultatifs)
var requiredRights = {
    parental: '{{Accès au contrôle parental}}',
    profile: '{{Gestion des profils utilisateur}}',
    settings: '{{Modification des réglages de la Freebox}}',
    home: '{{Gestion de l\'alarme et maison connectée}}',
    vm: '{{Contrôle de la VM}}',
    camera: '{{Accès aux caméras}}',
    player: '{{Contrôle du Freebox Player}}',
    calls: '{{Accès au journal d\'appels}}',
    downloader: '{{Accès au gestionnaire de téléchargements}}'
};

// Affiche le résumé des droits obligatoires manquants ; renvoie true si tous sont accordés
function showRightsSummary(permissions) {
    var missing = [];
    $.each(requiredRights, function (key, label) {
        if (permissions[key] !== true) {
            missing.push(label);
        }
    });
    var summary = $('#rightsSummary').removeClass('alert-success alert-warning alert-danger');
    if (missing.length === 0) {
        summary.addClass('alert-success')
            .html('<i class="fas fa-check-circle"></i> {{Tous les droits nécessaires sont accordés, cliquez sur Suivant}}').show();
        return true;
    }
    var html = '<i class="fas fa-exclamation-triangle"></i> <b>' + missing.length + ' ' +
        (missing.length > 1 ? '{{droits obligatoires manquants}}' : '{{droit obligatoire manquant}}') + ' :</b><ul style="margin:5px 0 0 0;">';
    $.each(missing, function (i, label) {
        html += '<li>' + label + '</li>';
    });
    html += '</ul><small>{{Les droits facultatifs (TV, PVR, Contacts, Explorer, WDO) ne bloquent pas.}}</small>';
    summary.addClass('alert-warning').html(html).show();
    return false;
}

function getBox(type) {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "GetBox",
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            result = data.result.Type_box_tiles;

            if (result !== "OK") {
                if (type == "next") {
                    funNext();
                } else {
                    funPrev()
                }
                logs('info', "───▶︎ :fg-info:{{Compatibilité avec la partie domotique}} ::/fg: NOK");
            } else {
                logs('info', "───▶︎ :fg-info:{{Compatibilité avec la partie domotique}} ::/fg: OK");
                //SearchTile_room();
            }
        }
    });
}

function UpdateStatus(item, index) {

    if (index == true) {
        document.getElementById(item).classList.add('alert-success');
        document.getElementById(item).classList.remove('alert-danger');
        document.getElementById(item).innerHTML = "OK";
    } else {
        document.getElementById(item).classList.add('alert-danger');
        document.getElementById(item).classList.remove('alert-success');
        document.getElementById(item).innerHTML = "NOK";
    }
}

function SaveTitelRoom() {
    titelRoomArrays = $('#table_room').find('.piece').getValues('.titleRoomAttr');
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "setRoomID",
            data: titelRoomArrays
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            //SearchTile_room();
        }
    });
}

function funNext() {
    stopRightsAutoCheck();
    updateMenu($('.li_FreeboxOS_Summary.active').next());

    $('.bt_FreeboxOS_Next').show();
    $('.bt_FreeboxOS_Previous').show();

    logs('info', "──────────▶︎ :fg-warning:{{Étape}} ::/fg: " + $('.li_FreeboxOS_Summary.active').attr('data-href'));

    switch ($('.li_FreeboxOS_Summary.active').attr('data-href')) {
        case 'home':
            progress(0);
            break;
        case 'setting':
            progress(15);
            GetSetting();
            break;
        case 'authentification':
            progress(25);
            break;
        case 'rights':
            progress(50);
            GetSessionData();
            loadRemoteAccess();
            break;
        case 'room':
            progress(75);
            GetSettingTiles();
            getBox("next");
            break;
        case 'scan':
            progress(scanProgress());
            break;
        case 'end':
            progress(100);
            break;
    }
}

function funPrev() {
    stopRightsAutoCheck();
    updateMenu($('.li_FreeboxOS_Summary.active').prev());

    $('.bt_FreeboxOS_Next').show();
    $('.bt_FreeboxOS_Previous').show();

    switch ($('.li_FreeboxOS_Summary.active').attr('data-href')) {
        case 'home':
            progress(0);
            break;
        case 'setting':
            progress(15);
            GetSetting();
            break;
        case 'authentification':
            progress(25);
            break;
        case 'rights':
            progress(50);
            GetSessionData();
            loadRemoteAccess();
            break;
        case 'room':
            progress(75);
            getBox("prev");
            break;
        case 'scan':
            progress(scanProgress());
            break;
        case 'end':
            progress(100);
            break;
    }
}

function logs(loglevel, logText) {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "setLogs",
            loglevel: loglevel,
            logsText: logText
        },
        dataType: 'json',
        error: function (request, status, error) {},
        success: function (data) {}
    });
}