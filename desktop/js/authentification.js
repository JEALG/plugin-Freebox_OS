progress(0);
eqLogic_id = null;

// Appairage fait : vrai si le jeton d'application est présent (lu par GetSetting) ou obtenu pendant l'assistant.
// Tant qu'il est faux, on ne peut pas passer de l'étape Authentification à l'étape Droits.
var fbxPairDone = false;

// ───────── Mode test / captures documentation (harnais PERMANENT) ─────────
// Ces variables restent TOUJOURS dans le code. En production, les laisser à false.
// Passer une (ou plusieurs) à true FORCE l'affichage de l'état "problème" correspondant, de façon fidèle
// (champ vidé, message, cadenas...) mais SANS bloquer la navigation : le bouton Suivant reste disponible.
var fbxTestNoName  = false; // Jeedom sans nom      : champ Nom vidé + message + triangle danger (étape Réglages)
var fbxTestNoHttps = false; // Sécurité non active  : cadenas ouvert (HTTP) + case HTTPS décochée (étape Sécurité)
var fbxTestPairKO  = false; // Appairage pas OK     : triangle danger + résumé des droits en rouge (étape Droits)
var fbxTestDelta   = false; // Freebox Delta        : force l'affichage de l'étape même si la box n'est pas une Delta (étape Freebox Delta)

// "Sécurité non active" : l'en-tête est rendu FERMÉ par PHP si le HTTPS réel est actif. On force le cadenas
// ouvert dès l'ouverture pour que l'état soit visible sur toutes les étapes (sauf si un triangle danger le remplace).
if (fbxTestNoHttps) {
    $('#fbxPair .fbxPair-lock').removeClass('is-secure').attr('title', '{{Connexion non sécurisée (HTTP)}}')
        .find('i').removeClass('fa-lock').addClass('fa-lock-open');
}

// Hauteur de la fenêtre ajustée au contenu de l'étape affichée (haut de la fenêtre fixe, seul le bas bouge) :
// recalculée à chaque changement de taille du contenu (changement d'étape, messages, tableau des droits...)
(function () {
    var page = document.getElementById('fbxPair');
    if (!page || typeof ResizeObserver === 'undefined') return;
    var fit = function () {
        var dialog = jeeDialog.get(page, 'dialog');
        // Page retirée ou fenêtre d'une autre page : plus aucun ajustement
        if (!document.body.contains(page) || !dialog || dialog.id !== 'md_fbxPair') {
            observer.disconnect();
            return;
        }
        var content = jeeDialog.get(page, 'content');
        // Fenêtre pas encore affichée ou agrandie en plein écran : rien à ajuster
        if (!dialog || !content || page.offsetHeight === 0 || dialog.getAttribute('data-maximize') === '1') return;
        var style = getComputedStyle(content);
        var chrome = dialog.offsetHeight - content.clientHeight + parseFloat(style.paddingTop) + parseFloat(style.paddingBottom);
        var max = window.innerHeight - dialog.getBoundingClientRect().top - 20;
        var height = Math.max(300, Math.min(Math.ceil(page.offsetHeight + chrome), max));
        if (Math.abs(dialog.offsetHeight - height) > 2) dialog.style.height = height + 'px';
    };
    var observer = new ResizeObserver(function () {
        window.requestAnimationFrame(fit);
    });
    observer.observe(page);
    // Jeedom fixe la hauteur d'origine à l'ouverture de la fenêtre : nouvel ajustement juste après
    setTimeout(fit, 300);
})();

$('.bt_FreeboxOS_Next').off('click').on('click', function () {
    confirmLeaveStep(funNext);
});

$('.bt_FreeboxOS_Previous').off('click').on('click', function () {
    confirmLeaveStep(funPrev);
});

// Étape Sécurité : case modifiée sans Sauvegarder, confirmation avant de changer d'étape (le choix serait perdu)
var fbxPairHttpsSaved = null;
function confirmLeaveStep(_next) {
    var step = $('.li_FreeboxOS_Summary.active').attr('data-href');
    // Appairage obligatoire avant les Droits : vers l'avant, on ne quitte l'étape Authentification que si l'appairage est fait (token présent)
    if (_next === funNext && step === 'authentification' && !fbxPairDone) {
        logs('info', "───▶︎ :fg-warning:{{Appairage non effectué}} ::/fg: {{passage aux Droits bloqué}}");
        jeedomUtils.showAlert({ message: '{{Vous devez d\'abord réaliser l\'authentification sur la Freebox (bouton "Lancement de l\'authentification" puis le bouton de validation de la box) avant de passer à l\'étape Droits.}}', level: 'warning' });
        return;
    }
    var checked = $('#checkbox_freeboxHttps').is(':checked');
    if (step !== 'security' || fbxPairHttpsSaved === null || checked === fbxPairHttpsSaved) {
        _next();
        return;
    }
    jeeDialog.confirm('{{Connexion sécurisée (HTTPS) : modification non enregistrée.}}<br>{{Cliquez sur Annuler puis sur Sauvegarder pour la garder, ou sur OK pour continuer sans enregistrer.}}', function (result) {
        if (result) {
            logs('info', "───▶︎ :fg-warning:{{Connexion sécurisée}} ::/fg: {{modification non enregistrée}}");
            // Case remise sur la valeur enregistrée
            $('#checkbox_freeboxHttps').prop('checked', fbxPairHttpsSaved);
            _next();
        }
    });
}

// Fin de l'assistant : ferme la fenêtre d'appairage
$('.bt_FreeboxOS_Close').off('click').on('click', function () {
    var dialog = jeeDialog.get('#fbxPair');
    if (dialog) dialog.close();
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

// Carte de scan entièrement cliquable : un clic n'importe où sur la carte lance son scan
$('.fbxPair-card').on('click', function (event) {
    if ($(event.target).closest('.btn').length) return;
    $(this).find('.btn').first().trigger('click');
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

$('.bt_FreeboxOS_TestHttps').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{test de la connexion sécurisée}} ◀︎───────────");
    TestHttps();
});

$('.bt_FreeboxOS_SaveHttps').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Sauvegarde de la connexion sécurisée}}:/fg: ◀︎───────────");
    SetHttps($('#checkbox_freeboxHttps').is(':checked') ? 1 : 0);
});

$('.bt_FreeboxOS_SecurityAudit').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{diagnostic de sécurité}} ◀︎───────────");
    SecurityAudit();
});

// Panneau "Détails de la connexion sécurisée" : replié par défaut, l'en-tête l'ouvre/ferme
$('#fbxPair').on('click', '.fbxPair-infoHead', function () {
    $(this).closest('.fbxPair-info').toggleClass('is-open');
});

// Adresse de la Freebox : masquée par défaut (domaine d'accès distant / IP visibles en capture d'écran), l'oeil l'affiche/la masque
$('#fbxPair').on('click', '#fbxAddrEye', function () {
    var icon = $(this);
    var show = icon.hasClass('fa-eye');
    icon.toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show).attr('title', show ? '{{Masquer l\'adresse}}' : '{{Afficher l\'adresse}}');
    $('#input_freeboxHttpsIP').val(show ? fbxAddrReal : fbxAddrMask());
});

$('.bt_Freebox_Autorisation').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{Autorisation Freebox}} ◀︎───────────");
    autorisationFreebox();
});
$('.bt_FreeboxOS_droitVerif').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{vérification des droits}} ◀︎───────────");
    GetSessionData();
});
// Ouverture de l'interface Freebox : on relance la vérification automatiquement
$('.bt_FreeboxOS').on('click', function () {
    startRightsAutoCheck();
});
$('.bt_FreeboxOS_droitVerif_pass').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Ignorer la vérification des droits}}:/fg: ◀︎───────────");
    funNext();
});

$('.bt_FreeboxOS_ResetConfig').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Reset de la configuration}}:/fg: ◀︎───────────");
    SetDefaultSetting();
});

$('.bt_FreeboxOS_Room').on('click', function () {
    logs('info', "──────────▶︎ :fg-warning:{{Lancement}}:/fg: {{Recherche des pièces}} ◀︎───────────");
    //SearchTile_room();
});

$('.bt_FreeboxOS_Save_room').on('click', function () {
    checkvalue = $('.checkbox_freeboxTiles:checked').val();
    if (checkvalue == null) {
        logs('info', "───▶︎ :fg-info:Cron Global Titles ::/fg: " + okNok(false));
        cron_tiles = '0';
    } else {
        logs('info', "───▶︎ :fg-info:Cron Global Titles ::/fg: " + okNok(true));
        cron_tiles = '1';
    };
    console.log('CRON TILES : ' + cron_tiles)
    SetSettingTiles(cron_tiles);
    // Pièces enregistrées seulement si la liste a été chargée (sinon la liaison existante serait effacée)
    if ($('#table_room tbody tr.piece').length) {
        SaveTitelRoom();
    }
    logs('info', "──────────▶︎ :fg-warning:{{Sauvegarde des Pièces des Tiles}}:/fg: ◀︎───────────");
});


function updateMenu(objectclass) {
    $('.li_FreeboxOS_Summary.active').removeClass('active');
    $(objectclass).addClass('active');
    $('.FreeboxOS_Display').hide();
    var href = $(objectclass).attr('data-href');
    $('.FreeboxOS_Display.' + href).show();
    // Lancement automatique du diagnostic de sécurité dès l'ouverture de l'étape Sécurité
    if (href == 'security' && typeof SecurityAudit === 'function') {
        SecurityAudit();
    }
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
                jeedomUtils.showAlert({
                    message: data.result.msg,
                    level: 'danger'
                });
                if (data.result.error_code == "new_apps_denied")
                    $('.textFreebox').text('{{L\'association de nouvelles applications est désactivée. Merci de modifier les réglages de votre Freebox et relancer ensuite l\'authentification}}');
                logs('error', "{{L\'association de nouvelles applications est désactivée ou la version du Freebox Server n'est pas correcte}}");
                return;
            } else {
                sendToBdd(data.result);
                $('.textFreebox').text('{{Merci d\'appuyer sur le bouton V de votre Freebox, afin de confirmer l\'autorisation d\'accès à votre Freebox.}}');
                logs('info', '(' + data.result.error_code + ') ' + "{{Attente de l'appui sur le bouton V}}");
                $('.img-freeboxOS').attr('src', 'plugins/Freebox_OS/core/img/authentification.jpg');
                progress(40);
                setTimeout(AskTrackAuthorization, 3000);
            }
        }
    });
}

// Scans de l'étape "Scan des équipements" : la carte est grisée une fois le scan terminé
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
                jeedomUtils.showAlert({ message: data.result, level: 'danger' });
                return;
            }
            scansDone[action] = true;
            card.css({ opacity: 0.45, filter: 'grayscale(100%)' }).addClass('fbxPair-cardDone');
            button.html(button.text() + ' <i class="fas fa-check"></i>');
            progress(scanProgress());
        }
    });
}

// Étape Freebox Delta : une ligne par pièce de la Freebox, avec l'objet Jeedom où ranger ses équipements (Tiles)
// Liste des objets reprise de la liste "Ajouter automatiquement les équipements détectés dans" (étape Réglages)
function SearchTile_room() {
    var tbody = $('#table_room tbody');
    tbody.html('<tr><td colspan="2" class="text-muted"><i class="fas fa-spinner fa-spin"></i> {{Recherche des pièces}}</td></tr>');
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "SearchTile_group",
        },
        dataType: 'json',
        // Erreur : simple message dans le tableau et le log, l'assistant continue (Suivant reste disponible)
        error: function (request, status, error) {
            tbody.html('<tr><td colspan="2" class="text-warning">{{Liste des pièces indisponible}}</td></tr>');
            logs('info', "───▶︎ :fg-warning:{{Liste des pièces indisponible}} ::/fg: " + error);
        },
        success: function (data) {
            tbody.empty();
            if (!data || data.state != 'ok' || !data.result) {
                tbody.html('<tr><td colspan="2" class="text-warning">{{Liste des pièces indisponible}}</td></tr>');
                logs('info', "───▶︎ :fg-warning:{{Liste des pièces indisponible}} ::/fg: " + (data && data.result ? data.result : ''));
                return;
            }
            var pieces = data.result.piece || [];
            var config = data.result.config || {};
            if (!pieces.length) {
                tbody.append('<tr><td colspan="2" class="text-muted">{{Aucune pièce trouvée sur la Freebox}}</td></tr>');
                return;
            }
            var options = '<option value="">{{Objet par défaut du plugin}}</option>';
            $('#sel_object_default option').each(function () {
                if (this.value !== '') {
                    options += '<option value="' + this.value + '">' + this.innerHTML + '</option>';
                }
            });
            pieces.forEach(function (piece) {
                var tr = $('<tr class="piece"><td><input class="titleRoomAttr form-control" data-l1key="PieceName" readonly/></td>'
                    + '<td><select class="titleRoomAttr form-control" data-l1key="object_id">' + options + '</select></td></tr>');
                tr.find('[data-l1key="PieceName"]').val(piece);
                var select = tr.find('select');
                var value = (config[piece] !== undefined && config[piece] !== null) ? String(config[piece]) : '';
                // Objet supprimé depuis : retour à l'objet par défaut
                select.val(select.find('option[value="' + value + '"]').length ? value : '');
                tbody.append(tr);
            });
            logs('info', "───▶︎ :fg-info:{{Pièces Freebox}} ::/fg: " + pieces.join(', '));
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
                jeedomUtils.showAlert({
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
                    jeedomUtils.showAlert({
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
                            $('.textFreebox').text('{{L\'application a un token invalide ou révoqué, il faut relancer l\'authentification. Merci}}');
                            logs('error', "ERREUR : " + '(' + data.result.result.status + ') ' + "{{L\'application a un token invalide ou révoqué, il faut relancer l\'authentification}}");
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
                            fbxPairDone = true; // appairage réussi : le passage aux Droits est débloqué
                            $('.textFreebox').text('{{Félicitations, votre Freebox est maintenant reliée à Jeedom.}}');
                            logs('info', '(' + data.result.result.status + ') ' + "{{Félicitations, votre Freebox est maintenant reliée à Jeedom}}");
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
    // Comme la barre de la page Mises à jour du core : rayures animées (active) et bleu (info) pendant la progression, vert sans animation à la fin, rouge sans animation en cas d'erreur
    var bar = $('#div_progressbar');
    if (ProgressPourcent == -1) {
        bar.removeClass('active progress-bar-success progress-bar-info progress-bar-warning').addClass('progress-bar-danger');
        bar.width('100%').attr('aria-valuenow', 100).html('N/A');
        return;
    }
    if (ProgressPourcent == 100) {
        bar.removeClass('active progress-bar-info progress-bar-danger progress-bar-warning').addClass('progress-bar-success');
        bar.width('100%').attr('aria-valuenow', 100).html('{{FIN}}');
        return;
    }
    bar.removeClass('progress-bar-success progress-bar-danger progress-bar-warning').addClass('active progress-bar-info');
    bar.width(ProgressPourcent + '%').attr('aria-valuenow', ProgressPourcent).html(ProgressPourcent + '%');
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
            // Appairage fait ? (jeton présent en base) : conditionne le passage aux Droits
            fbxPairDone = (data.result.hasToken === true);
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
            logs('info', "───▶︎ :fg-info:{{Création de l'équipement Air Média}} ::/fg: " + okNok(data.result.Airmedia == 1));
            logs('info', "───▶︎ :fg-info:{{Version API Freebox}} ::/fg: " + data.result.API);     
            $('#input_API').val(data.result.API);

            console.log('IP : ' + data.result.ip)
            console.log('Nom API : ' + data.result.DeviceName)
            console.log('Objet par défaut : ' + data.result.Categorie)
            console.log('Version API : ' + data.result.API)
            // Jeedom sans nom : champ Nom vide, message d'alerte, triangle danger, et Suivant masqué (appairage bloqué).
            // En mode test (fbxTestNoName), le MÊME rendu est simulé (champ Nom vidé + message + triangle) mais SANS bloquer : Suivant reste actif.
            var noName = fbxTestNoName || data.result.DeviceName == null || data.result.DeviceName == "";
            if (fbxTestNoName) $('#input_DeviceName').val(''); // capture : simule un Jeedom sans nom (champ vidé)
            setDangerState('name', noName, '{{Jeedom sans nom : appairage impossible}}');
            if (noName) {
                $('.textFreebox').text('{{Votre Jeedom n\'a pas de Nom, il est impossible de continuer l\'appairage}}');
                logs('error', "ERREUR : " + "{{Votre Jeedom n\'a pas de Nom, il est impossible de continuer l\'appairage}}");
                jeedomUtils.showAlert({
                    message: '{{Votre Jeedom n\'a pas de Nom, il est impossible de continuer l\'appairage}}',
                    level: 'danger'
                });
                if (fbxTestNoName) {
                    $('.bt_FreeboxOS_Next').show(); // mode test : navigation conservée
                    $('.FreeboxOS_OK_NEXT').show();
                } else {
                    $('.bt_FreeboxOS_Next').hide(); // vrai cas : appairage bloqué
                }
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
                logs('info', "───▶︎ :fg-warning:Cron Global Titles ACTIVATION ::/fg: " + okNok(false));
                console.log('Cron Global Titles ACTIVATION - FALSE - : ' + data.result.CronTiles);
                $('.checkbox_freeboxTiles').prop('checked', false);
            } else {
                logs('info', "───▶︎ :fg-info:Cron Global Titles ACTIVATION ::/fg: " + okNok(true));
                console.log('Cron Global Titles ACTIVATION - TRUE - : ' + data.result.CronTiles);
                $('.checkbox_freeboxTiles').prop('checked',true);
            };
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
            if (data.state != 'ok') {
                jeedomUtils.showAlert({ message: data.result, level: 'danger' });
                return;
            }
            // Adresse incompatible avec la connexion sécurisée : le plugin est repassé en HTTP
            if (data.result && data.result.https_off) {
                setLockState(false);
                jeedomUtils.showAlert({
                    message: '{{Connexion sécurisée (HTTPS) désactivée, la Freebox ne répond pas en HTTPS avec cette adresse}} : ' + data.result.https_off,
                    level: 'warning'
                });
            }
            GetSetting();
        }
    });
}
// Étape Sécurité : connexion sécurisée (HTTPS)
// Adresse de la Freebox affichée dans la carte : masquée par défaut, conservée en clair pour l'oeil
var fbxAddrReal = '';
function fbxAddrMask() { return fbxAddrReal ? '••••••••••' : ''; }
function setFreeboxAddr(ip) {
    fbxAddrReal = ip || '';
    $('#fbxAddrEye').removeClass('fa-eye-slash').addClass('fa-eye').attr('title', '{{Afficher l\'adresse}}').toggle(!!fbxAddrReal);
    $('#input_freeboxHttpsIP').val(fbxAddrMask());
}

function GetHttps() {
    $('#table_https').removeClass('is-open').hide(); // détails repliés/masqués jusqu'au test (la zone de résultat, elle, reste en place)
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "GetHttps",
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            if (data.state != 'ok') {
                jeedomUtils.showAlert({ message: data.result, level: 'danger' });
                return;
            }
            setFreeboxAddr(data.result.ip);
            // Mode test (fbxTestNoHttps) : connexion forcée "non active" (case décochée, cadenas ouvert) pour capture
            var https = (!fbxTestNoHttps && data.result.https == 1);
            $('#checkbox_freeboxHttps').prop('checked', https);
            fbxPairHttpsSaved = https;
            setLockState(https);
            // Connexion sécurisée active : test lancé tout de suite, résultat et certificat affichés sans cliquer sur Tester
            if (https) {
                TestHttps();
            } else {
                // HTTP : zone de résultat conservée (pas de saut), état affiché en place à la place du test
                $('#httpsResult').removeClass('alert-success alert-danger alert-warning').addClass('alert-info')
                    .html('<i class="fas fa-info-circle"></i> {{Connexion non chiffrée (HTTP). Activez le chiffrement puis Sauvegarder pour sécuriser les échanges avec la Freebox ; le test s\'affichera alors ici.}}').show();
            }
            logs('info', "───▶︎ :fg-info:{{Connexion sécurisée}} ::/fg: " + okNok(data.result.https == 1));
        }
    });
}

// Cadenas de l'en-tête et de la fin : fermé et animé en HTTPS, ouvert en HTTP
var fbxPairHttps = $('#fbxPair .fbxPair-lock').first().hasClass('is-secure');
function setLockState(secure) {
    if (fbxTestNoHttps) secure = false; // mode test : cadenas ouvert (connexion non sécurisée) forcé
    fbxPairHttps = secure;
    // Jeedom sans nom : l'icône danger reste affichée à la place du cadenas
    if ($('#fbxPair .fbxPair-lock').first().hasClass('is-danger')) return;
    $('#fbxPair .fbxPair-lock').toggleClass('is-secure', secure).attr('title', secure ? '{{Connexion sécurisée (HTTPS)}}' : '{{Connexion non sécurisée (HTTP)}}');
    $('#fbxPair .fbxPair-lock i').toggleClass('fa-lock', secure).toggleClass('fa-lock-open', !secure);
}

// Problème bloquant (Jeedom sans nom, droits obligatoires manquants) : icône danger animée à la place du cadenas,
// cadenas remis une fois tous les problèmes réglés. Problèmes en cours : motif => texte affiché au survol
var fbxPairDanger = {};
function setDangerState(reason, active, title) {
    if (active) {
        fbxPairDanger[reason] = title;
    } else {
        delete fbxPairDanger[reason];
    }
    var locks = $('#fbxPair .fbxPair-lock');
    var titles = Object.values(fbxPairDanger);
    if (titles.length > 0) {
        locks.addClass('is-danger').removeClass('is-secure').attr('title', titles.join(' - '));
        locks.find('i').removeClass('fa-lock fa-lock-open').addClass('fa-exclamation-triangle');
    } else if (locks.first().hasClass('is-danger')) {
        locks.removeClass('is-danger');
        locks.find('i').removeClass('fa-exclamation-triangle');
        setLockState(fbxPairHttps);
    }
}

function showHttpsResult(result) {
    var message = result.success ? '{{Connexion sécurisée OK : certificat de la Freebox vérifié}}' : '{{Connexion sécurisée impossible}} : ' + result.error + (result.hint ? '<br>' + result.hint : '');
    $('#httpsResult').removeClass('alert-success alert-danger').addClass(result.success ? 'alert-success' : 'alert-danger').html(message).show();
    $.each(['url', 'subject', 'issuer', 'expire', 'box_model', 'time'], function (i, key) {
        var cell = $('#table_https .https_' + key);
        if ((key === 'url' || key === 'subject') && result[key] && httpsMask(result[key]) !== result[key]) {
            // Adresse testée et certificat : domaine d'accès à distance et IP masqués, oeil pour les afficher
            cell.empty().append(httpsSecret(result[key]));
        } else if ((key === 'expire' || key === 'box_model') && result[key]) {
            // Détails identifiants de la box (modèle, validité du certificat) : masqués par défaut, oeil pour les afficher
            cell.empty().append(httpsHidden(result[key]));
        } else {
            cell.text(result[key] || '-');
        }
    });
    $('#table_https').show();
}

// Données sensibles de la connexion sécurisée : domaine xxx.fbxos.fr / xxx.freeboxos.fr et adresse IP (3 premiers nombres)
function httpsMask(_text) {
    return String(_text).replace(/[a-z0-9-]+\.(fbxos|freeboxos)\.fr(:\d+)?/gi, '***.$1.fr').replace(/\b(\d{1,3}\.\d{1,3}\.\d{1,3})\.\d{1,3}\b/g, '$1.x');
}

function httpsSecret(_text) {
    var text = $('<span>').text(httpsMask(_text));
    var icon = $('<i class="fas fa-eye cursor" style="margin-left:6px;">').attr('title', '{{Afficher}}');
    icon.on('click', function () {
        var show = icon.hasClass('fa-eye');
        icon.toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show).attr('title', show ? '{{Masquer}}' : '{{Afficher}}');
        text.text(show ? _text : httpsMask(_text));
    });
    return $('<span>').append(text, icon);
}

// Valeur identifiante masquée en entier (modèle de box, validité du certificat), révélable par l'oeil
function httpsHidden(_text) {
    var hidden = '••••••';
    var text = $('<span>').text(hidden);
    var icon = $('<i class="fas fa-eye cursor" style="margin-left:6px;">').attr('title', '{{Afficher}}');
    icon.on('click', function () {
        var show = icon.hasClass('fa-eye');
        icon.toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show).attr('title', show ? '{{Masquer}}' : '{{Afficher}}');
        text.text(show ? _text : hidden);
    });
    return $('<span>').append(text, icon);
}

function TestHttps() {
    $('#httpsResult').removeClass('alert-success alert-danger').addClass('alert-info').html('<i class="fas fa-spinner fa-spin"></i> {{Test en cours}}').show();
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "TestHttps",
        },
        dataType: 'json',
        error: function (request, status, error) {
            // Zone de résultat conservée en place (pas de saut), état d'erreur affiché à la place du spinner
            $('#httpsResult').removeClass('alert-info alert-success').addClass('alert-danger').html('<i class="fas fa-times-circle"></i> {{Test de la connexion sécurisée impossible.}}');
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            $('#httpsResult').removeClass('alert-info');
            if (data.state != 'ok') {
                $('#httpsResult').removeClass('alert-success').addClass('alert-danger').html('<i class="fas fa-times-circle"></i> ' + (data.result || '{{Test de la connexion sécurisée impossible.}}'));
                jeedomUtils.showAlert({ message: data.result, level: 'danger' });
                return;
            }
            logs('info', "───▶︎ :fg-info:{{Test de la connexion sécurisée}} ::/fg: " + okNok(data.result.success) + (data.result.success ? '' : ' ' + data.result.error));
            showHttpsResult(data.result);
        }
    });
}

function SetHttps(https, onDone) {
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: {
            action: "SetHttps",
            https: https,
        },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            if (data.state != 'ok') {
                jeedomUtils.showAlert({ message: data.result, level: 'danger' });
                GetHttps();
                return;
            }
            jeedomUtils.showAlert({
                message: (data.result.https == 1 ? '{{Connexion sécurisée activée}}' : '{{Connexion sécurisée désactivée}}') + (data.result.restart ? ' - {{démon relancé}}' : ''),
                level: 'success'
            });
            GetHttps();
            if (typeof onDone === 'function') onDone(); // ex. relancer le diagnostic de sécurité
        }
    });
}

// Retour en arrière proposé après la dernière correction (null si aucun) : bouton ajouté directement sur la carte concernée (pas de bandeau séparé, donc aucun décalage)
var fbxSecurityUndo = null;

// Diagnostic de sécurité de la box : récupère les contrôles et les affiche
function SecurityAudit() {
    var box = $('#fbxSecurityChecks');
    // Spinner uniquement au tout premier diagnostic (grille vide) : lors d'un réaffichage (après une correction),
    // on garde les cartes en place et on les remplace d'un coup à l'arrivée des données, pour ne pas décaler la page.
    if (box.children('.fbxSec-item').length === 0) {
        box.html('<div class="text-center" style="padding:8px;"><i class="fas fa-spinner fa-spin"></i> {{Diagnostic en cours}}</div>');
    }
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: { action: "SecurityAudit" },
        dataType: 'json',
        error: function (request, status, error) {
            box.children(':not(.fbxSec-item)').remove(); // retire le spinner, garde les cartes déjà affichées
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            if (data.state != 'ok') {
                box.children(':not(.fbxSec-item)').remove();
                jeedomUtils.showAlert({ message: data.result, level: 'danger' });
                return;
            }
            renderSecurityChecks(data.result.checks || []);
        }
    });
}

// Bouton de correction d'un contrôle. Couleur selon l'effet de l'action (fix.tone), pas selon enable :
// vert (safe) = protège (fermer un port, activer le pare-feu) ; orange (risk) = ouvre un accès / baisse la sécurité ;
// gris (neutral) = action neutre pouvant couper un accès utile (ex. fermer un VPN).
function fbxFixButton(check, fix) {
    var toneClass = { safe: 'btn-success', risk: 'btn-warning', neutral: 'btn-default' };
    var level = toneClass[fix.tone] || (check.status === 'info' ? 'btn-default' : 'btn-warning');
    var button = $('<a class="btn btn-xs fbxSec-action ' + level + '">').html('<i class="fas fa-wrench"></i> ' + fix.label);
    button.on('click', function () { confirmSecurityFix({ label: check.label, key: check.key, fix: fix }); });
    return button;
}

// Liste de détail d'un contrôle (ex. ports ouverts par l'UPnP) : lien qui déplie/replie la liste dans la carte
function fbxDetailToggle(check) {
    var link = $('<a class="fbxSec-detailLink cursor">').html('<i class="fas fa-list-ul"></i> {{Voir la liste}} (' + check.detail.length + ')');
    var list = $('<ul class="fbxSec-detailList" style="display:none;">');
    check.detail.forEach(function (d) { list.append($('<li>').text(d)); });
    link.on('click', function () {
        var open = list.is(':visible');
        list.toggle(!open);
        link.toggleClass('is-open', !open);
    });
    return $('<div class="fbxSec-detailWrap">').append(link, list);
}

// Valeur standard conseillée par contrôle (repérée par une icône), clé = check.key
var fbxRecommended = {
    ipv6_firewall: '{{activé}}',
    ftp: '{{fermé}}',
    dmz: '{{désactivée}}',
    remote: '{{HTTPS uniquement, ou désactivé s\'il ne sert pas}}',
    bittorrent: '{{fermé s\'il ne sert pas}}',
    upnpigd: '{{désactivé, sauf besoin (consoles, jeux)}}',
    vpn: '{{un seul type ouvert, WireGuard de préférence}}',
    redir: '{{aucune, sauf besoin précis}}'
};

// Ligne "Conseillé : <valeur>" avec icône, pour marquer un réglage recommandé
function fbxReco(value) {
    return $('<div class="fbxSec-reco">')
        .append('<i class="fas fa-star" title="{{Réglage conseillé}}"></i> ')
        .append($('<span>').text('{{Conseillé :}} ' + value));
}

// Affichage des contrôles : une tuile par contrôle (grille multi-colonnes via CSS), icône selon le statut, libellé, message, bouton(s) de correction
function renderSecurityChecks(checks) {
    var box = $('#fbxSecurityChecks').empty();
    var statusIcons = { ok: 'fas fa-check-circle', warning: 'fas fa-exclamation-triangle', danger: 'fas fa-radiation', info: 'fas fa-info-circle', na: 'fas fa-question-circle' };
    // La carte VPN est large (2 colonnes) comme la carte "Accès HTTPS" : on la rend en premier pour qu'elle se place juste à côté, sur la même ligne (les 2 grosses cartes côte à côte).
    var vpnFirst = checks.filter(function (c) { return c.key === 'vpn'; });
    var rest = checks.filter(function (c) { return c.key !== 'vpn'; });
    checks = vpnFirst.concat(rest);
    checks.forEach(function (check) {
        // Le contrôle "Accès distant" est fusionné dans la carte "Accès distant & connexion sécurisée" (tout est lié : couper le HTTP distant impose Jeedom en HTTPS)
        if (check.key === 'remote') {
            renderRemoteStatus(check);
            return;
        }
        // Cartes larges (2 colonnes, comme "Accès HTTPS") : VPN (liste de serveurs) et UPnP IGD (texte conseillé long) — ça réduit leur hauteur.
        var wide = (check.key === 'vpn' || check.key === 'upnpigd') ? ' fbxSec-wide' : '';
        var item = $('<div class="fbxSec-item fbxSec-' + (check.status || 'na') + wide + '">');
        item.append($('<i class="fbxSec-icon">').addClass(check.icon || statusIcons[check.status] || 'fas fa-info-circle'));
        var body = $('<div class="fbxSec-body">');
        body.append($('<div class="fbxSec-label">').text(check.label || ''));
        body.append($('<div class="fbxSec-msg">').text(check.message || ''));
        // Réglage conseillé (valeur standard recommandée)
        if (fbxRecommended[check.key]) {
            body.append(fbxReco(fbxRecommended[check.key]));
        }
        // Liste de détail dépliable (ex. UPnP IGD : ports ouverts par appareil) ; liste présente mais vide => "Aucune"
        if (check.detail) {
            if (check.detail.length) {
                body.append(fbxDetailToggle(check));
            } else {
                body.append($('<div class="fbxSec-detailNone">').text(check.detailEmpty || '{{Aucune}}'));
            }
        }
        // Bouton unique, ou liste de boutons (ex. un VPN par serveur à fermer)
        if (check.fixList && check.fixList.length) {
            var actions = $('<div class="fbxSec-actions">');
            check.fixList.forEach(function (fix) { actions.append(fbxFixButton(check, fix)); });
            body.append(actions);
        } else if (check.fix && check.fix.label) {
            body.append(fbxFixButton(check, check.fix));
        }
        // PPTP : intégré dans la carte VPN (sous-bloc). État + conseil + bouton de fermeture quand il est ouvert (jamais d'ouverture proposée).
        if (check.key === 'vpn' && check.pptp && check.pptp.present) {
            var p = check.pptp;
            var sub = $('<div class="fbxSec-sub">');
            sub.append($('<div class="fbxSec-subLabel">').text('VPN PPTP'));
            if (p.open) {
                sub.append($('<div class="fbxSec-msg fbxSec-pptpWarn">').text(p.warn || ''));
            } else {
                sub.append($('<div class="fbxSec-msg">').text('{{Fermé.}}'));
            }
            sub.append(fbxReco(p.reco));
            if (p.closeFix) {
                sub.append(fbxFixButton(check, p.closeFix));
            }
            body.append(sub);
        }
        // Retour en arrière de la dernière correction : bouton ajouté sur la carte concernée (pas de bandeau séparé)
        if (fbxSecurityUndo && fbxSecurityUndo.key === check.key) {
            var undoBtn = $('<a class="btn btn-xs fbxSec-action btn-default fbxSec-undoBtn">').html('<i class="fas fa-undo"></i> ' + (fbxSecurityUndo.label || '{{Annuler}}'));
            undoBtn.on('click', function () { confirmSecurityFix({ label: check.label, key: check.key, fix: fbxSecurityUndo }); });
            body.append(undoBtn);
        }
        item.append(body);
        box.append(item);
    });
}

// Contrôle "Accès distant" rendu dans la carte fusionnée : couleur de bordure selon le statut, message et bouton de correction
function renderRemoteStatus(check) {
    $('#fbxRemoteCard').removeClass('fbxSec-ok fbxSec-warning fbxSec-danger fbxSec-info fbxSec-na').addClass('fbxSec-' + (check.status || 'na'));
    var zone = $('#fbxRemoteStatus').empty().text(check.message || '');
    if (check.fix && check.fix.label) {
        zone.append('<br>').append(fbxFixButton(check, check.fix));
    }
    zone.append(fbxReco(fbxRecommended.remote));
}

// Correction d'un contrôle : confirmation (modifie la Freebox, avec avertissement éventuel) puis application.
// Texte agrandi et couleur forcée sur celle du thème (contrastée en clair comme en sombre), le gris pâle par défaut du dialogue étant peu lisible.
function confirmSecurityFix(check) {
    var msg = '<div style="color:rgb(var(--contrast-color, 60, 60, 60));font-size:15px;line-height:1.6;">'
        + '<div style="font-weight:bold;font-size:17px;margin-bottom:4px;">' + $('<span>').text(check.label || '').html() + '</div>'
        + '<div>' + $('<span>').text((check.fix.label || '') + ' ?').html() + '</div>';
    if (check.fix.warn) msg += '<div style="margin-top:8px;"><span class="label label-warning">!</span> ' + $('<span>').text(check.fix.warn).html() + '</div>';
    msg += '<div style="margin-top:8px;opacity:.8;">{{Cette action modifie la configuration de votre Freebox.}}</div></div>';
    jeeDialog.confirm(msg, function (result) {
        if (!result) return;
        logs('info', "──────────▶︎ :fg-warning:{{Correction}}:/fg: " + (check.fix.label || '') + " ◀︎───────────");
        SecurityFix(check.fix, check.key);
    });
}

function SecurityFix(fix, key) {
    // Activation de la connexion sécurisée Jeedom↔Freebox : réutilise le flux HTTPS de la section du haut (test + enregistrement), puis relance le diagnostic
    if (fix.type == 'jeedom_https') {
        SetHttps(1, SecurityAudit);
        return;
    }
    var payload = { action: "SecurityFix", type: fix.type };
    if (fix.type == 'incoming') {
        payload.ids = fix.ids || [];
        payload.enable = fix.enable;
    } else if (fix.type == 'upnpigd' || fix.type == 'ipv6_firewall') {
        payload.enable = fix.enable;
    }
    $.ajax({
        type: "POST",
        url: "plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php",
        data: payload,
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            if (data.state != 'ok') {
                jeedomUtils.showAlert({ message: data.result, level: 'danger' });
                return;
            }
            jeedomUtils.showAlert({ message: '{{Correction appliquée}}', level: 'success' });
            // Chaque carte propose désormais l'action inverse en permanence (fermer/ouvrir, activer/désactiver) : plus besoin d'un bouton "Annuler" éphémère.
            fbxSecurityUndo = null;
            SecurityAudit(); // relance le diagnostic pour afficher le nouvel état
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
            // Réglages relus seulement une fois le reset fait sur le serveur
            GetSetting();
            // Reset : la connexion n'est plus établie/vérifiée → cadenas ouvert. Il se refermera après un test HTTPS réussi à l'étape Sécurité.
            setLockState(false);
            logs('info', "──────────▶︎ :fg-warning:{{Fin Reset de la configuration}}:/fg: ◀︎───────────");
            $('.bt_FreeboxOS_Next').show();
        }
    });
}

function GetSessionData(auto) {
    if (auto && rightsAutoCheck.busy) {
        return;
    }
    // Mode test (fbxTestPairKO) : appairage/droits forcés NOK pour capture (résumé rouge + triangle danger), sans blocage
    if (fbxTestPairKO) {
        showRightsSummary({});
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
                setDangerState('rights', true, '{{Droits non vérifiés : connexion refusée par la Freebox}}');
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
                    logs('info', "───▶︎ :fg-info:{{Les droits sont}}:/fg: " + okNok(true));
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
    setDangerState('rights', missing.length > 0, '{{Droits obligatoires manquants}}');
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

// Carte Scan des Tiles : grisée et inactive si la box n'est pas compatible avec la partie domotique (hors Freebox Delta)
function setTilesCard(compatible) {
    var button = $('.bt_eqlogic_tiles');
    var card = button.closest('.fbxPair-card');
    card.toggleClass('fbxPair-cardUnavailable', !compatible);
    if (!compatible) {
        button.addClass('disabled');
    } else if (!scansDone['SearchTile']) {
        button.removeClass('disabled');
    }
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
            setTilesCard(result === "OK");

            // Freebox Delta : en mode test (fbxTestDelta), l'étape est affichée même si la box n'est pas une Delta (capture de la doc)
            if (result === "OK" || fbxTestDelta) {
                SearchTile_room();
            }
            if (result !== "OK" && !fbxTestDelta) {
                if (type == "next") {
                    funNext();
                } else {
                    funPrev()
                }
                logs('info', "───▶︎ :fg-info:{{Compatibilité avec la partie domotique}} ::/fg: " + okNok(false));
            } else {
                logs('info', "───▶︎ :fg-info:{{Compatibilité avec la partie domotique}} ::/fg: " + okNok(true));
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
        // Erreur : avertissement seulement, sans bloquer l'assistant
        error: function (request, status, error) {
            logs('info', "───▶︎ :fg-warning:{{Sauvegarde des pièces impossible}} ::/fg: " + error);
            jeedomUtils.showAlert({ message: '{{Sauvegarde des pièces impossible}}', level: 'warning' });
        },
        success: function (data) {
            if (data.state != 'ok') {
                logs('info', "───▶︎ :fg-warning:{{Sauvegarde des pièces impossible}} ::/fg: " + data.result);
                jeedomUtils.showAlert({ message: '{{Sauvegarde des pièces impossible}}', level: 'warning' });
            }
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
        case 'security':
            // >= 65 (valeur atteinte quand les droits sont vérifiés) : évite que la barre recule en passant de Droits à Sécurité
            progress(70);
            GetHttps();
            break;
        case 'authentification':
            progress(25);
            // Suivant masqué tant que l'appairage n'est pas fait (token absent) : passage aux Droits impossible
            $('.bt_FreeboxOS_Next').toggle(fbxPairDone);
            break;
        case 'rights':
            progress(50);
            GetSessionData();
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
        case 'security':
            // >= 65 (valeur atteinte quand les droits sont vérifiés) : évite que la barre recule en passant de Droits à Sécurité
            progress(70);
            GetHttps();
            break;
        case 'authentification':
            progress(25);
            // Suivant masqué tant que l'appairage n'est pas fait (token absent) : passage aux Droits impossible
            $('.bt_FreeboxOS_Next').toggle(fbxPairDone);
            break;
        case 'rights':
            progress(50);
            GetSessionData();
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

// OK (vert) / NOK (rouge) dans les logs, comme Free_API::okNok côté PHP
function okNok(ok) {
    return ok ? ':fg-success:OK:/fg:' : ':fg-danger:NOK:/fg:';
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