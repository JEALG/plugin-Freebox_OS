progress(0);
eqLogic_id = null;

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
                jeedomUtils.showAlert({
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
            // Mettre à true pour simuler un Jeedom sans nom (capture de la documentation)
            var forceNoName = false;
            var noName = forceNoName || data.result.DeviceName == null || data.result.DeviceName == "";
            setDangerState('name', noName, '{{Jeedom sans nom : appairage impossible}}');
            if (noName) {
                $('.bt_FreeboxOS_Next').hide();
                $('.textFreebox').text('{{Votre Jeedom n\'a pas de Nom, il est impossible de continuer l\'appairage}}');
                logs('error', "ERREUR : " + "{{Votre Jeedom n\'a pas de Nom, il est impossible de continuer l\'appairage}}");
                jeedomUtils.showAlert({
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
function GetHttps() {
    $('#httpsResult').hide();
    $('#table_https').hide();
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
            $('#input_freeboxHttpsIP').val(data.result.ip);
            $('#checkbox_freeboxHttps').prop('checked', data.result.https == 1);
            fbxPairHttpsSaved = (data.result.https == 1);
            setLockState(data.result.https == 1);
            // Connexion sécurisée active : test lancé tout de suite, résultat et certificat affichés sans cliquer sur Tester
            if (data.result.https == 1) {
                TestHttps();
            }
            logs('info', "───▶︎ :fg-info:{{Connexion sécurisée}} ::/fg: " + okNok(data.result.https == 1));
        }
    });
}

// Cadenas de l'en-tête et de la fin : fermé et animé en HTTPS, ouvert en HTTP
var fbxPairHttps = $('#fbxPair .fbxPair-lock').first().hasClass('is-secure');
function setLockState(secure) {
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
        // Adresse testée et certificat : domaine d accès à distance et IP masqués, oeil pour les afficher
        if ((key === 'url' || key === 'subject') && result[key] && httpsMask(result[key]) !== result[key]) {
            cell.empty().append(httpsSecret(result[key]));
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
            $('#httpsResult').hide();
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            $('#httpsResult').removeClass('alert-info');
            if (data.state != 'ok') {
                $('#httpsResult').hide();
                jeedomUtils.showAlert({ message: data.result, level: 'danger' });
                return;
            }
            logs('info', "───▶︎ :fg-info:{{Test de la connexion sécurisée}} ::/fg: " + okNok(data.result.success) + (data.result.success ? '' : ' ' + data.result.error));
            showHttpsResult(data.result);
        }
    });
}

function SetHttps(https) {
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
            logs('info', "──────────▶︎ :fg-warning:{{Fin Reset de la configuration}}:/fg: ◀︎───────────");
            $('.bt_FreeboxOS_Next').show();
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

            // Mettre à true pour afficher l'étape Freebox Delta même si la box n'est pas compatible (capture de la documentation)
            var forceDelta = false;
            if (result === "OK" || forceDelta) {
                SearchTile_room();
            }
            if (result !== "OK" && !forceDelta) {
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
            progress(20);
            GetHttps();
            break;
        case 'authentification':
            progress(25);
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
            progress(20);
            GetHttps();
            break;
        case 'authentification':
            progress(25);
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