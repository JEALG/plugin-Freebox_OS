<?php

/* This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
 */

require_once __DIR__ . '/../../../../core/php/core.inc.php';
require_once dirname(__FILE__) . '/../../core/php/Freebox_OS.inc.php';

if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}

include_file('core', 'authentification', 'php');
// Assistant d'appairage : en-tête (logo Freebox, flèches animées dans les deux sens, logo Jeedom), étapes, contenu de l'étape, barre de progression en haut
// Étapes : pastilles .li_FreeboxOS_Summary (data-href = classe du contenu .FreeboxOS_Display), parcourues par desktop/js/authentification.js
// Ordre : la Sécurité (test HTTPS + diagnostic) interroge la box et nécessite une session authentifiée AVEC les droits accordés, elle est donc placée après Authentification et Droits.
$steps = array(
    'home' => array('fab fa-ello', '{{Accueil}}'),
    'setting' => array('fas fa-cogs', '{{Réglages}}'),
    'authentification' => array('fas fa-rss', '{{Authentification}}'),
    'rights' => array('fas fa-balance-scale-right', '{{Droits}}'),
    'security' => array('fas fa-lock', '{{Sécurité}}'),
    'room' => array('fas fa-bezier-curve', '{{Freebox Delta}}'),
    'scan' => array('fas fa-search-plus', '{{Scan des équipements}}'),
    'end' => array('fas fa-check', '{{Fin}}'),
);
$doc = 'https://jealg.github.io/documentation/plugin-freebox_os/fr_FR/appairage';
// Cadenas entre la Freebox et Jeedom : fermé et animé si la connexion sécurisée (HTTPS) est active, ouvert sinon (mis à jour par GetHttps)
$https = Free_API::isHttps();
$lock = '<span class="fbxPair-lock' . ($https ? ' is-secure' : '') . '" title="' . ($https ? '{{Connexion sécurisée (HTTPS)}}' : '{{Connexion non sécurisée (HTTP)}}') . '"><i class="fas ' . ($https ? 'fa-lock' : 'fa-lock-open') . '"></i></span>';
?>
<div id="fbxPair">
    <div class="fbxPair-progress">
        <div id="contenuTextSpan" class="progress">
            <div class="progress-bar progress-bar-striped" id="div_progressbar" role="progressbar" style="width: 0;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
        </div>
    </div>

    <div class="fbxPair-hero">
        <div class="fbxPair-logo fbxPair-freebox" title="Freebox">
            <img src="plugins/Freebox_OS/plugin_info/Freebox_OS_icon.png" alt="Freebox" />
            <span>Freebox</span>
        </div>
        <div class="fbxPair-link" id="fbxPair_link">
            <?php echo $lock; ?>
            <div class="fbxPair-arrows fbxPair-toJeedom">
                <i class="fas fa-chevron-right"></i><i class="fas fa-chevron-right"></i><i class="fas fa-chevron-right"></i><i class="fas fa-chevron-right"></i><i class="fas fa-chevron-right"></i>
            </div>
            <div class="fbxPair-arrows fbxPair-toFreebox">
                <i class="fas fa-chevron-left"></i><i class="fas fa-chevron-left"></i><i class="fas fa-chevron-left"></i><i class="fas fa-chevron-left"></i><i class="fas fa-chevron-left"></i>
            </div>
        </div>
        <div class="fbxPair-logo fbxPair-jeedom" title="<?php echo htmlspecialchars(config::byKey('name', 'core', 'Jeedom')); ?>">
            <img src="core/img/logo-jeedom-sans-nom-couleur.svg" alt="Jeedom" onerror="this.onerror=null;this.src='core/img/logo-jeedom-sans-nom-couleur-512x512.png';" />
            <span>Jeedom</span>
        </div>
    </div>

    <div class="fbxPair-steps">
        <?php
        $first = true;
        foreach ($steps as $key => $step) {
            echo '<span class="li_FreeboxOS_Summary fbxPair-step' . ($first ? ' active' : '') . '" data-href="' . $key . '" title="' . $step[1] . '"><i class="' . $step[0] . '"></i><span class="fbxPair-stepLabel">' . $step[1] . '</span></span>';
            $first = false;
        }
        ?>
    </div>

    <div class="fbxPair-body" id="div_Freebox_IncludeDisplay">

        <div class="FreeboxOS_Display home">
            <div class="fbxPair-tools">
                <div class="fbxPair-nav"></div>
                <div class="fbxPair-stepTools">
                    <a class="btn btn-primary fbxPair-doc" title="{{Documentation}}" target="_blank" href="<?php echo $doc; ?>"><i class="fas fa-book"></i><span class="hidden-xs"> {{Documentation}}</span></a>
                </div>
                <div class="fbxPair-nav fbxPair-navNext"><a class="btn btn-success bt_FreeboxOS_Next">{{Suivant}} <i class="fas fa-arrow-right"></i></a></div>
            </div>
            <div class="fbxPair-title"><i class="fab fa-ello"></i>
                <h3>{{Bienvenue}}</h3>
            </div>
            <div class="alert alert-info">{{Bienvenue, nous allons commencer l'authentification sur la Freebox}}</div>
            <p class="fbxPair-hint">{{Cliquez sur suivant pour commencer}}</p>
        </div>

        <div class="FreeboxOS_Display setting" style="display:none;">
            <div class="fbxPair-tools">
                <div class="fbxPair-nav"><a class="btn btn-default bt_FreeboxOS_Previous"><i class="fas fa-arrow-left"></i> {{Précédent}}</a></div>
                <div class="fbxPair-stepTools">
                    <a class="btn btn-danger bt_FreeboxOS_ResetConfig" title="{{Reset de la configuration}}"><i class="fas fa-trash"></i><span class="hidden-xs"> {{Reset de la configuration}}</span></a>
                    <a class="btn btn-primary fbxPair-doc" title="{{Documentation}}" target="_blank" href="<?php echo $doc; ?>"><i class="fas fa-book"></i><span class="hidden-xs"> {{Documentation}}</span></a>
                    <a class="btn btn-success bt_FreeboxOS_Save"><i class="fas fa-save"></i><span class="hidden-xs"> {{Sauvegarder}}</span></a>
                </div>
                <div class="fbxPair-nav fbxPair-navNext"><a class="btn btn-success bt_FreeboxOS_Next">{{Suivant}} <i class="fas fa-arrow-right"></i></a></div>
            </div>
            <div class="fbxPair-title"><i class="fas fa-cogs"></i>
                <h3>{{Réglages}}</h3>
            </div>
            <h4 class="textFreebox"></h4>
            <div class="alert alert-info">{{C'est parti, lançons-nous. Pour commencer, nous allons valider les réglages}}</div>
            <p class="fbxPair-legend"><span class="fbxPair-dot"></span>{{Les lignes en vert sont modifiables ; les autres champs sont en lecture seule.}}</p>
            <form class="form-horizontal fbxPair-form">
                <fieldset>
                    <div class="form-group fbxPair-editable">
                        <label class="col-sm-7 control-label">{{IP Freebox :}} <span class="label label-success fbxPair-editTag">{{Modifiable}}</span></label>
                        <div class="col-sm-5">
                            <input id="input_freeboxIP" type="text" class="configKey form-control" data-l1key="FREEBOX_SERVER_IP" />
                        </div>
                    </div>
                    <div class="form-group fbxPair-editable">
                        <label class="col-sm-7 control-label">{{Ajouter automatiquement les équipements détectés dans :}} <span class="label label-success fbxPair-editTag">{{Modifiable}}</span></label>
                        <div class="col-sm-5">
                            <select id="sel_object_default" class="configKey form-control" data-l1key="defaultParentObject">
                                <option value="">{{Aucune}}</option>
                                <?php
                                $options = '';
                                foreach ((jeeObject::buildTree(null, false)) as $object) {
                                    $options .= '<option value="' . $object->getId() . '">' . str_repeat('&nbsp;&nbsp;', $object->getConfiguration('parentNumber')) . $object->getName() . '</option>';
                                }
                                echo $options;
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group fbxPair-editable">
                        <label class="col-sm-7 control-label">{{Créer l'équipement Air Média :}}
                            <sup><i class="fas fa-question-circle" title="{{Si la case est cochée, l'équipement Air Média est créé lors de la recherche des équipements. Attention : le fonctionnement d'AirMedia est vraiment aléatoire, il dépend du player (beaucoup refusent l'envoi de la Freebox, en particulier les appareils Apple)}}"></i></sup>
                            <span class="label label-success fbxPair-editTag">{{Modifiable}}</span>
                        </label>
                        <div class="col-sm-5 fbxPair-check">
                            <label class="fbxPair-toggle">
                                <input id="checkbox_freeboxAirmedia" type="checkbox" class="configKey" data-l1key="FREEBOX_AIRMEDIA" />
                                <span class="fbxPair-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group debugFreeOS debugHide">
                        <label class="col-sm-7 control-label">{{Nom de l'application Freebox serveur :}}</label>
                        <div class="col-sm-5">
                            <input id="input_freeNameAPP" type="text" class="configKey form-control" data-l1key="FREEBOX_SERVER_APP_NAME" disabled />
                        </div>
                    </div>
                    <div class="form-group debugFreeOS debugHide">
                        <label class="col-sm-7 control-label">{{Id de l'application Freebox serveur :}}</label>
                        <div class="col-sm-5">
                            <input id="input_IdApp" type="text" class="configKey form-control" data-l1key="FREEBOX_SERVER_APP_ID" disabled />
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-7 control-label">{{Nom de l'équipement connecté :}}</label>
                        <div class="col-sm-5">
                            <input id="input_DeviceName" type="text" class="configKey form-control" data-l1key="FREEBOX_SERVER_DEVICE_NAME" disabled />
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-7 control-label">{{Version API de la Freebox :}}</label>
                        <div class="col-sm-5">
                            <input id="input_API" type="text" class="configKey form-control" data-l1key="FREEBOX_API" disabled />
                        </div>
                    </div>
                </fieldset>
            </form>
            <p class="fbxPair-hint">{{Une fois validé, cliquez sur le bouton Sauvegarder}}</p>
        </div>

        <div class="FreeboxOS_Display security" style="display:none;">
            <div class="fbxPair-tools">
                <div class="fbxPair-nav"><a class="btn btn-default bt_FreeboxOS_Previous"><i class="fas fa-arrow-left"></i> {{Précédent}}</a></div>
                <div class="fbxPair-stepTools">
                    <a class="btn btn-primary fbxPair-doc" title="{{Documentation}}" target="_blank" href="<?php echo $doc; ?>"><i class="fas fa-book"></i><span class="hidden-xs"> {{Documentation}}</span></a>
                    <a class="btn btn-warning bt_FreeboxOS_TestHttps" title="{{Tester la connexion sécurisée}}"><i class="fas fa-vial"></i><span class="hidden-xs"> {{Tester}}</span></a>
                    <a class="btn btn-success bt_FreeboxOS_SaveHttps"><i class="fas fa-save"></i><span class="hidden-xs"> {{Sauvegarder}}</span></a>
                    <a class="btn btn-primary bt_FreeboxOS_SecurityAudit" title="{{Lancer le diagnostic de sécurité}}"><i class="fas fa-stethoscope"></i><span class="hidden-xs"> {{Lancer Diagnostic}}</span></a>
                </div>
                <div class="fbxPair-nav fbxPair-navNext"><a class="btn btn-success bt_FreeboxOS_Next">{{Suivant}} <i class="fas fa-arrow-right"></i></a></div>
            </div>
            <div class="fbxPair-title"><i class="fas fa-lock"></i>
                <h3>{{Sécurité}}</h3>
            </div>
            <div class="alert alert-info">{{La connexion sécurisée (HTTPS) chiffre les échanges entre Jeedom et la Freebox : le jeton de session et les réglages envoyés ne circulent plus en clair sur le réseau. Le certificat de la box est vérifié avec les autorités de certification Freebox fournies avec le plugin.}}</div>
            <!-- Connexion sécurisée (carte) + diagnostic de sécurité : cartes alignées dans une même grille -->
            <div class="fbxPair-security">
                <div class="fbxSec-item fbxSec-wide" id="fbxRemoteCard">
                    <i class="fbxSec-icon fas fa-globe"></i>
                    <div class="fbxSec-body">
                        <div class="fbxSec-label">{{Accès distant & connexion sécurisée}}</div>
                        <!-- Statut de l'accès distant de la box (renseigné par le diagnostic) + bouton de correction éventuel -->
                        <div id="fbxRemoteStatus" class="fbxSec-msg"><i class="fas fa-spinner fa-spin"></i> {{Diagnostic en cours}}</div>
                        <div class="fbxPair-httpsField">
                            <label>{{Adresse de la Freebox :}}</label>
                            <input id="input_freeboxHttpsIP" type="text" class="form-control input-sm" disabled />
                            <i id="fbxAddrEye" class="fas fa-eye cursor fbxPair-addrEye" title="{{Afficher l'adresse}}"></i>
                        </div>
                        <div class="fbxPair-httpsField">
                            <label>{{Chiffrer les échanges}} <?php echo htmlspecialchars(config::byKey('name', 'core', 'Jeedom')) ?> ↔ Freebox : <sup><i class="fas fa-question-circle" title="{{Activez l'interrupteur puis cliquez sur Sauvegarder : la connexion est d'abord testée, elle n'est activée que si le test réussit. Couper l'accès HTTP distant de la box impose que Jeedom communique en HTTPS. Le chiffrement ajoute quelques millisecondes par requête sur le réseau local (temps de réponse affiché après le test).}}"></i></sup></label>
                            <label class="fbxPair-toggle">
                                <input id="checkbox_freeboxHttps" type="checkbox" />
                                <span class="fbxPair-toggle-slider"></span>
                            </label>
                        </div>
                        <div class="fbxSec-reco"><i class="fas fa-star" title="{{Réglage conseillé}}"></i> {{Conseillé : HTTPS activé}}</div>
                    </div>
                </div>
                <div id="fbxSecurityChecks" class="fbxPair-secContents"></div>
            </div>

            <!-- Zone de résultat toujours présente : l'activation ne décale plus la page, le contenu change en place -->
            <div id="httpsResult" class="alert alert-info"><i class="fas fa-info-circle"></i> {{Le résultat du test de la connexion sécurisée s'affiche ici.}}</div>
            <div id="table_https" class="fbxPair-info" style="display:none;">
                <div class="fbxPair-infoHead" title="{{Afficher / masquer les détails}}"><i class="fas fa-chevron-right fbxPair-infoChevron"></i><i class="fas fa-certificate"></i> {{Détails de la connexion sécurisée}}</div>
                <div class="fbxPair-infoBody">
                    <div class="fbxPair-infoRow"><span class="fbxPair-infoLabel"><i class="fas fa-link"></i> {{Adresse testée}}</span><span class="fbxPair-infoVal https_url"></span></div>
                    <div class="fbxPair-infoRow"><span class="fbxPair-infoLabel"><i class="fas fa-certificate"></i> {{Certificat de la box}}</span><span class="fbxPair-infoVal https_subject"></span></div>
                    <div class="fbxPair-infoRow"><span class="fbxPair-infoLabel"><i class="fas fa-building"></i> {{Émis par}}</span><span class="fbxPair-infoVal https_issuer"></span></div>
                    <div class="fbxPair-infoRow"><span class="fbxPair-infoLabel"><i class="far fa-calendar-check"></i> {{Valable jusqu'au}}</span><span class="fbxPair-infoVal https_expire"></span></div>
                    <div class="fbxPair-infoRow"><span class="fbxPair-infoLabel"><i class="fas fa-hdd"></i> {{Modèle de la box}}</span><span class="fbxPair-infoVal https_box_model"></span></div>
                    <div class="fbxPair-infoRow"><span class="fbxPair-infoLabel"><i class="fas fa-stopwatch"></i> {{Temps de réponse}}</span><span class="fbxPair-infoVal https_time"></span></div>
                </div>
            </div>
        </div>

        <div class="FreeboxOS_Display authentification" style="display:none;">
            <div class="fbxPair-tools">
                <div class="fbxPair-nav"><a class="btn btn-default bt_FreeboxOS_Previous"><i class="fas fa-arrow-left"></i> {{Précédent}}</a></div>
                <div class="fbxPair-stepTools">
                    <a class="btn btn-primary fbxPair-doc" title="{{Documentation}}" target="_blank" href="<?php echo $doc; ?>"><i class="fas fa-book"></i><span class="hidden-xs"> {{Documentation}}</span></a>
                    <a class="btn btn-warning bt_Freebox_Autorisation" title="{{Lancer la procédure d'authentification}}"><i class="fas fa-link"></i> {{Lancement de l'authentification}}</a>
                </div>
                <div class="fbxPair-nav fbxPair-navNext"><a class="btn btn-success bt_FreeboxOS_Next">{{Suivant}} <i class="fas fa-arrow-right"></i></a></div>
            </div>
            <div class="fbxPair-title"><i class="fas fa-rss"></i>
                <h3>{{Authentification}}</h3>
            </div>
            <div class="fbxPair-columns">
                <img class="img-freeboxOS fbxPair-photo hidden-xs" src="plugins/Freebox_OS/core/img/authentification.jpg" alt="" />
                <div class="fbxPair-column">
                    <h4 class="textFreebox"></h4>
                    <div class="alert alert-info Freebox_Autorisation">{{Si votre box n'est pas encore connectée, cliquez sur le bouton Lancement de l'authentification, sinon cliquez sur suivant}}</div>
                    <div class="alert alert-warning Freebox_Autorisation">{{Avertissement ! Le temps de validation sur la Freebox étant de quelques secondes positionnez vous ou une personne tiers devant la box afin de valider dans ce court délais !}}</div>
                </div>
            </div>
        </div>

        <div class="FreeboxOS_Display rights" style="display:none;">
            <div class="fbxPair-tools">
                <div class="fbxPair-nav"><a class="btn btn-default bt_FreeboxOS_Previous"><i class="fas fa-arrow-left"></i> {{Précédent}}</a></div>
                <div class="fbxPair-stepTools">
                    <a id="bt_FreeboxOS" class="btn btn-default bt_FreeboxOS" target="_blank" href="http://mafreebox.freebox.fr"><i class="far fa-hand-point-right"></i> {{Ouvrir Interface Freebox}}</a>
                    <a class="btn btn-primary fbxPair-doc" title="{{Documentation}}" target="_blank" href="<?php echo $doc; ?>"><i class="fas fa-book"></i><span class="hidden-xs"> {{Documentation}}</span></a>
                    <a id="bt_FreeboxOS_droitVerif" class="btn btn-warning bt_FreeboxOS_droitVerif" title="{{Lancer la vérification des droits}}"><i class="fas fa-balance-scale"></i> {{Vérification des droits}}</a>
                    <a class="btn btn-danger bt_FreeboxOS_droitVerif_pass" title="{{Ignorer la vérification des droits}}"><i class="fas fa-forward"></i><span class="hidden-xs"> {{Ignorer Vérification des droits}}</span></a>
                </div>
                <div class="fbxPair-nav fbxPair-navNext"><a class="btn btn-success bt_FreeboxOS_Next">{{Suivant}} <i class="fas fa-arrow-right"></i></a></div>
            </div>
            <div class="fbxPair-title"><i class="fas fa-balance-scale-right"></i>
                <h3>{{Droits}}</h3>
            </div>
            <div class="alert alert-info">
                <ol class="fbxPair-list">
                    <li>{{Se connecter à l’interface de la Freebox puis ouvrir les paramètres de la Freebox}}</li>
                    <li>{{Ensuite, ouvrir la gestion des accès de la Freebox (ce réglage se trouve dans le mode avancé)}}</li>
                    <li>{{Cliquer sur l’onglet Applications et dans la liste, choisir l’Application déclarée lors de l’installation du Plugin (par défaut : Jeedom Core)}}</li>
                    <li>{{Cocher les cases comme sur l'image et cliquer sur les boutons OK}}</li>
                    <li>{{Puis une fois les droits modifiés, cliquez sur le bouton Vérification des droits, si OK cliquez sur le bouton suivant}}</li>
                </ol>
            </div>
            <img class="fbxPair-photo fbxPair-rightsPhoto hidden-xs" src="plugins/Freebox_OS/core/img/modification_droit.png" alt="" />
            <div id="rightsSummary" class="alert" style="display:none;"></div>
            <div id="rightsAutoCheck" class="text-muted" style="display:none;"></div>
            <table id="table_packages" class="table table-condensed fbxPair-table">
                <thead>
                    <tr>
                        <th style="width: 95px">{{Nom}}</th>
                        <th style="width: 55px">{{Status}}</th>
                        <th>{{Description}}</th>
                        <th style="width: 95px">{{Nom}}</th>
                        <th style="width: 55px">{{Status}}</th>
                        <th>{{Description}}</th>
                        <th style="width: 95px">{{Nom}}</th>
                        <th style="width: 55px">{{Status}}</th>
                        <th>{{Description}}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><b>Parental</b> <sup class="text-danger" title="{{Droit obligatoire}}">*</sup></td>
                        <td id="parental" class="alert-danger">NOK</td>
                        <td>{{Accès au contrôle parental}}</td>
                        <td>TV</td>
                        <td id="tv" class="alert-danger">NOK</td>
                        <td>{{Accès au guide TV}}</td>
                        <td>Explorer</td>
                        <td id="explorer" class="alert-danger">NOK</td>
                        <td>{{Accès aux fichiers de la Freebox}}</td>
                    </tr>
                    <tr>
                        <td>Contacts</td>
                        <td id="contacts" class="alert-danger">NOK</td>
                        <td>{{Accès à la base de contacts de la Freebox}}</td>
                        <td>WDO</td>
                        <td id="wdo" class="alert-danger">NOK</td>
                        <td>{{Provisionnement des équipements}}</td>
                        <td><b>Camera</b> <sup class="text-danger" title="{{Droit obligatoire}}">*</sup></td>
                        <td id="camera" class="alert-danger">NOK</td>
                        <td>{{Accès aux caméras}}</td>
                    </tr>
                    <tr>
                        <td><b>Profile</b> <sup class="text-danger" title="{{Droit obligatoire}}">*</sup></td>
                        <td id="profile" class="alert-danger">NOK</td>
                        <td>{{Gestion des profils utilisateur}}</td>
                        <td><b>Player</b> <sup class="text-danger" title="{{Droit obligatoire}}">*</sup></td>
                        <td id="player" class="alert-danger">NOK</td>
                        <td>{{Contrôle du Freebox Player}}</td>
                        <td><b>Settings</b> <sup class="text-danger" title="{{Droit obligatoire}}">*</sup></td>
                        <td id="settings" class="alert-danger">NOK</td>
                        <td>{{Modification des réglages de la Freebox}}</td>
                    </tr>
                    <tr>
                        <td><b>Calls</b> <sup class="text-danger" title="{{Droit obligatoire}}">*</sup></td>
                        <td id="calls" class="alert-danger">NOK</td>
                        <td>{{Accès au journal d'appels}}</td>
                        <td><b>Home</b> <sup class="text-danger" title="{{Droit obligatoire}}">*</sup></td>
                        <td id="home" class="alert-danger">NOK</td>
                        <td>{{Gestion de l'alarme et maison connectée}}</td>
                        <td>PVR</td>
                        <td id="pvr" class="alert-danger">NOK</td>
                        <td>{{Programmation des enregistrements}}</td>
                    </tr>
                    <tr>
                        <td><b>VM</b> <sup class="text-danger" title="{{Droit obligatoire}}">*</sup></td>
                        <td id="vm" class="alert-danger">NOK</td>
                        <td>{{Contrôle de la VM}}</td>
                        <td><b>Download</b> <sup class="text-danger" title="{{Droit obligatoire}}">*</sup></td>
                        <td id="downloader" class="alert-danger">NOK</td>
                        <td>{{Accès au gestionnaire de téléchargements}}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
            <div class="text-left"><small><sup class="text-danger">*</sup> {{Droit obligatoire : nécessaire au fonctionnement du plugin. Les autres droits sont facultatifs.}}</small></div>
        </div>

        <div class="FreeboxOS_Display room" style="display:none;">
            <div class="fbxPair-tools">
                <div class="fbxPair-nav"><a class="btn btn-default bt_FreeboxOS_Previous"><i class="fas fa-arrow-left"></i> {{Précédent}}</a></div>
                <div class="fbxPair-stepTools">
                    <a class="btn btn-primary fbxPair-doc" title="{{Documentation}}" target="_blank" href="<?php echo $doc; ?>"><i class="fas fa-book"></i><span class="hidden-xs"> {{Documentation}}</span></a>
                    <a class="btn btn-success bt_FreeboxOS_Save_room"><i class="fas fa-save"></i><span class="hidden-xs"> {{Sauvegarder}}</span></a>
                </div>
                <div class="fbxPair-nav fbxPair-navNext"><a class="btn btn-success bt_FreeboxOS_Next">{{Suivant}} <i class="fas fa-arrow-right"></i></a></div>
            </div>
            <div class="fbxPair-title"><i class="fas fa-bezier-curve"></i>
                <h3>{{Freebox Delta}}</h3>
            </div>
            <div class="alert alert-info">{{Cette partie vous permet de paramétrer les options spécifiques}}<br><i>{{Uniquement sur la Freebox Delta}}</i></div>
            <div class="alert alert-danger">{{Il est conseillé de désactiver l'option "Actualisation Globale des Tiles", si vous avez des volets sous protocole IO}}</div>
            <form class="form-horizontal fbxPair-form">
                <fieldset>
                    <div class="form-group">
                        <label class="col-sm-6 control-label">{{Actualisation Globale des Tiles :}}
                            <sup><i class="fas fa-question-circle" title="{{si la case est cochée, l'actualisation des tiles est faite de façon globale}}"></i></sup>
                        </label>
                        <div class="col-sm-6 fbxPair-check">
                            <input id="checkbox_freeboxTiles" type="checkbox" class="configKey checkbox_freeboxTiles" data-l1key="FREEBOX_TILES_CRON" />
                        </div>
                    </div>
                </fieldset>
            </form>
            <table id="table_room" class="table table-condensed">
                <thead>
                    <tr>
                        <th style="width: 320px">{{Pièce Freebox}}</th>
                        <th>{{Objets Jeedom}}</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
            <p class="fbxPair-hint">{{Une fois les options choisies, cliquez sur le bouton Sauvegarder}}</p>
        </div>

        <div class="FreeboxOS_Display scan" style="display:none;">
            <div class="fbxPair-tools">
                <div class="fbxPair-nav"><a class="btn btn-default bt_FreeboxOS_Previous"><i class="fas fa-arrow-left"></i> {{Précédent}}</a></div>
                <div class="fbxPair-stepTools">
                    <a class="btn btn-primary fbxPair-doc" title="{{Documentation}}" target="_blank" href="<?php echo $doc; ?>"><i class="fas fa-book"></i><span class="hidden-xs"> {{Documentation}}</span></a>
                </div>
                <div class="fbxPair-nav fbxPair-navNext"><a class="btn btn-success bt_FreeboxOS_Next">{{Suivant}} <i class="fas fa-arrow-right"></i></a></div>
            </div>
            <div class="fbxPair-title"><i class="fas fa-search-plus"></i>
                <h3>{{Scan des équipements}}</h3>
            </div>
            <div class="alert alert-info">{{Cette partie vous permet de rechercher les différents équipements de votre Freebox}}</div>
            <div class="fbxPair-cards">
                <div class="thumbnail fbxPair-card">
                    <img src="plugins/Freebox_OS/core/img/system.png" alt="" />
                    <h4>{{Mes Équipements}}</h4>
                    <p>{{Ici vous scannez les équipements <b>systèmes</b> de la Freebox}}</p>
                    <a class="btn btn-primary bt_eqlogic_standard">{{Scan des équipements standards}} <i class="fas fa-bullseye"></i></a>
                </div>
                <div class="thumbnail fbxPair-card">
                    <img src="plugins/Freebox_OS/core/img/parental.png" alt="" />
                    <h4>{{Mes Contrôles parentaux}}</h4>
                    <p>{{Ici vous scannez les <b>contrôles parentaux</b> présents dans la Freebox}}</p>
                    <a class="btn btn-primary bt_eqlogic_control_parental">{{Scan des Contrôles parentaux}} <i class="fas fa-user-shield"></i></a>
                </div>
                <div class="thumbnail fbxPair-card">
                    <img src="plugins/Freebox_OS/core/img/homeadapters.png" alt="" />
                    <h4>{{Mes Équipements}} Home - Tiles</h4>
                    <p>{{Ici vous scannez les équipements de type <b>Home et Tiles</b> (Maison).}}<br><i>{{Uniquement sur la Freebox Delta}}</i></p>
                    <a class="btn btn-primary bt_eqlogic_tiles">{{Scan des Tiles}} <i class="fas fa-search"></i></a>
                </div>
            </div>
            <p class="fbxPair-hint">{{Une fois les scans effectués, cliquez simplement sur le bouton suivant}}</p>
        </div>

        <div class="FreeboxOS_Display end" style="display:none;">
            <div class="fbxPair-tools">
                <div class="fbxPair-nav"><a class="btn btn-default bt_FreeboxOS_Previous"><i class="fas fa-arrow-left"></i> {{Précédent}}</a></div>
                <div class="fbxPair-stepTools">
                    <a class="btn btn-primary fbxPair-doc" title="{{Documentation}}" target="_blank" href="<?php echo $doc; ?>"><i class="fas fa-book"></i><span class="hidden-xs"> {{Documentation}}</span></a>
                </div>
                <div class="fbxPair-nav fbxPair-navNext"><a class="btn btn-success bt_FreeboxOS_Close"><i class="fas fa-times"></i> {{Fermer}}</a></div>
            </div>
            <div class="fbxPair-title fbxPair-success"><i class="fas fa-check-circle"></i>
                <h3>{{Bravo}} !!!</h3>
            </div>
            <div class="fbxPair-linked">
                <div class="fbxPair-logo fbxPair-freebox">
                    <img src="plugins/Freebox_OS/plugin_info/Freebox_OS_icon.png" alt="Freebox" />
                    <span>Freebox</span>
                </div>
                <div class="fbxPair-equals">
                    <i class="fas fa-equals"></i><i class="fas fa-equals"></i><?php echo $lock; ?><i class="fas fa-equals"></i><i class="fas fa-equals"></i>
                </div>
                <div class="fbxPair-logo fbxPair-jeedom">
                    <img src="core/img/logo-jeedom-sans-nom-couleur.svg" alt="Jeedom" onerror="this.onerror=null;this.src='core/img/logo-jeedom-sans-nom-couleur-512x512.png';" />
                    <span>Jeedom</span>
                </div>
            </div>
            <div class="alert alert-success FreeboxOS_OK">{{Authentification réussie, vous pouvez fermer cette fenêtre}}</div>
        </div>
    </div>

</div>

<script>
    // Script intégré à la page (comme outil.reseau) : évite le chargement séparé par getResource.php,
    // qui mettait plusieurs secondes et bloquait l'ouverture de la fenêtre
    <?php echo file_get_contents(__DIR__ . '/../js/authentification.js'); ?>
</script>

<style>
    #fbxPair {
        --fbxPair-freebox: rgb(155, 53, 53);
        --fbxPair-jeedom: var(--logo-primary-color, rgb(148, 202, 2));
        display: flex;
        flex-direction: column;
        max-width: 1100px;
        margin: 0 auto;
        padding: 10px 15px;
        background-color: rgb(var(--panel-bg-color));
        border-radius: var(--border-radius, 10px);
    }

    /* En-tête : logo Freebox, flèches animées dans les deux sens, logo Jeedom */
    #fbxPair .fbxPair-hero {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 50px;
        padding: 4px 0 0 0;
    }

    /* Logos : même présentation que la carte d'un appareil (fenêtre outil réseau) : léger cadre arrondi, fond discret, bordure à la couleur de la marque */
    #fbxPair .fbxPair-logo {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        width: 100px;
        height: 88px;
        padding: 6px 6px 4px;
        box-sizing: border-box;
        border: 1px solid rgba(var(--contrast-color, 128, 128, 128), .18);
        border-radius: 12px;
        background-color: rgba(var(--contrast-color, 128, 128, 128), .07);
        font-weight: bold;
        transition: transform .3s;
    }

    #fbxPair .fbxPair-logo:hover {
        transform: scale(1.05);
    }

    #fbxPair .fbxPair-freebox {
        border-color: var(--fbxPair-freebox);
    }

    #fbxPair .fbxPair-jeedom {
        border-color: var(--fbxPair-jeedom);
    }

    #fbxPair .fbxPair-logo img {
        display: block;
        width: 52px;
        height: 52px;
        object-fit: contain;
    }

    #fbxPair .fbxPair-logo span {
        margin-top: 4px;
        line-height: 1.1;
    }

    #fbxPair .fbxPair-freebox span {
        color: var(--fbxPair-freebox);
    }

    #fbxPair .fbxPair-jeedom span {
        color: var(--fbxPair-jeedom);
    }

    #fbxPair .fbxPair-link {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 300px;
    }

    /* Cadenas : au milieu des flèches (en-tête) et entre les signes = (fin) ; ouvert et gris en HTTP,
       fermé en HTTPS avec une couleur qui passe du rouge (Freebox) au vert (Jeedom) */
    #fbxPair .fbxPair-lock {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        border: 2px solid rgba(var(--contrast-color, 128, 128, 128), .35);
        background: var(--bg-modal-color, rgb(40, 40, 40));
        color: rgba(var(--contrast-color, 128, 128, 128), .6);
        font-size: 18px;
        z-index: 1;
    }

    #fbxPair .fbxPair-link .fbxPair-lock {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
    }

    /* HTTP : cadenas ouvert qui clignote en orange et se balance (connexion à sécuriser) */
    #fbxPair .fbxPair-lock:not(.is-secure) {
        animation: fbxPair-lockOpen 2s infinite;
    }

    #fbxPair .fbxPair-lock:not(.is-secure) i {
        animation: fbxPair-lockShake 2s infinite;
    }

    #fbxPair .fbxPair-lock.is-secure {
        animation: fbxPair-lockColor 3s infinite;
    }

    /* Jeedom sans nom : triangle danger qui passe du rouge à l'orange et pulse */
    #fbxPair .fbxPair-lock.is-danger {
        animation: fbxPair-lockDanger 1.2s infinite;
    }

    #fbxPair .fbxPair-lock.is-danger i {
        animation: fbxPair-lockPulse 1.2s infinite;
    }

    #fbxPair .fbxPair-equals .fbxPair-lock {
        width: 52px;
        height: 52px;
        font-size: 24px;
        align-self: center;
    }

    @keyframes fbxPair-lockOpen {

        0%,
        100% {
            color: rgba(var(--contrast-color, 128, 128, 128), .6);
            border-color: rgba(var(--contrast-color, 128, 128, 128), .35);
        }

        50% {
            color: var(--al-warning-color, rgb(240, 150, 0));
            border-color: var(--al-warning-color, rgb(240, 150, 0));
        }
    }

    @keyframes fbxPair-lockShake {

        0%,
        40%,
        100% {
            transform: rotate(0);
        }

        10%,
        30% {
            transform: rotate(-12deg);
        }

        20% {
            transform: rotate(12deg);
        }
    }

    @keyframes fbxPair-lockDanger {

        0%,
        100% {
            color: var(--al-danger-color, rgb(190, 0, 0));
            border-color: var(--al-danger-color, rgb(190, 0, 0));
        }

        50% {
            color: var(--al-warning-color, rgb(240, 150, 0));
            border-color: var(--al-warning-color, rgb(240, 150, 0));
        }
    }

    @keyframes fbxPair-lockPulse {

        0%,
        100% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.2);
        }
    }

    @keyframes fbxPair-lockColor {

        0%,
        100% {
            color: var(--al-danger-color, rgb(190, 0, 0));
            border-color: var(--al-danger-color, rgb(190, 0, 0));
        }

        50% {
            color: var(--al-success-color, rgb(76, 168, 52));
            border-color: var(--al-success-color, rgb(76, 168, 52));
        }
    }

    #fbxPair .fbxPair-arrows {
        display: flex;
        justify-content: center;
        gap: 18px;
        font-size: 16px;
    }

    #fbxPair .fbxPair-arrows i {
        opacity: .15;
        animation: fbxPair-wave 1.5s infinite;
    }

    /* Flèches toujours animées : Freebox vers Jeedom en rouge, Jeedom vers Freebox en vert */
    #fbxPair .fbxPair-toJeedom i {
        color: var(--al-danger-color, rgb(190, 0, 0));
    }

    #fbxPair .fbxPair-toFreebox i {
        color: var(--al-success-color, rgb(76, 168, 52));
    }

    /* Vague : Freebox vers Jeedom de gauche à droite, Jeedom vers Freebox de droite à gauche */
    #fbxPair .fbxPair-toJeedom i:nth-child(1),
    #fbxPair .fbxPair-toFreebox i:nth-child(5) {
        animation-delay: 0s;
    }

    #fbxPair .fbxPair-toJeedom i:nth-child(2),
    #fbxPair .fbxPair-toFreebox i:nth-child(4) {
        animation-delay: .2s;
    }

    #fbxPair .fbxPair-toJeedom i:nth-child(3),
    #fbxPair .fbxPair-toFreebox i:nth-child(3) {
        animation-delay: .4s;
    }

    #fbxPair .fbxPair-toJeedom i:nth-child(4),
    #fbxPair .fbxPair-toFreebox i:nth-child(2) {
        animation-delay: .6s;
    }

    #fbxPair .fbxPair-toJeedom i:nth-child(5),
    #fbxPair .fbxPair-toFreebox i:nth-child(1) {
        animation-delay: .8s;
    }

    @keyframes fbxPair-wave {

        0%,
        60%,
        100% {
            opacity: .15;
            transform: scale(1);
        }

        20% {
            opacity: 1;
            transform: scale(1.3);
        }
    }

    /* Étapes : pastilles reliées, étape en cours agrandie, étapes passées en vert */
    #fbxPair .fbxPair-steps {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 8px;
        margin: 8px 0 12px 0;
        padding-bottom: 8px;
        border-bottom: 1px solid rgba(var(--contrast-color, 128, 128, 128), .15);
    }

    #fbxPair .fbxPair-step {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        color: #fff;
        background-color: rgba(var(--contrast-color, 128, 128, 128), .45);
        user-select: none;
        transition: transform .2s, background-color .2s;
    }

    #fbxPair .fbxPair-steps:has(.active) .fbxPair-step:not(.active):not(.active ~ .fbxPair-step) {
        background-color: var(--al-success-color, rgb(76, 168, 52));
    }

    #fbxPair .fbxPair-step.active {
        background-color: var(--fbxPair-freebox);
        transform: scale(1.12);
        box-shadow: 0 2px 8px rgba(0, 0, 0, .3);
    }

    /* Contenu de l'étape */
    #fbxPair .fbxPair-body {
        flex: 1 1 auto;
    }

    #fbxPair .FreeboxOS_Display {
        animation: fbxPair-fade .3s ease-out;
    }

    @keyframes fbxPair-fade {
        from {
            opacity: 0;
            transform: translateY(8px);
        }

        to {
            opacity: 1;
            transform: none;
        }
    }

    #fbxPair .fbxPair-title {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        margin-bottom: 15px;
    }

    #fbxPair .fbxPair-title i {
        font-size: 2.2em;
        color: var(--fbxPair-freebox);
    }

    #fbxPair .fbxPair-title h3 {
        margin: 0;
    }

    #fbxPair .fbxPair-success i {
        color: var(--al-success-color, rgb(76, 168, 52));
    }

    #fbxPair .textFreebox:empty {
        display: none;
    }

    #fbxPair .textFreebox {
        text-align: center;
        font-weight: bold;
    }

    #fbxPair .fbxPair-hint {
        text-align: center;
        opacity: .8;
        margin: 10px 0;
    }

    /* Largeur suffisante pour garder les libellés et le badge "Modifiable" sur une ligne (ex. "Ajouter automatiquement les équipements détectés dans :") */
    #fbxPair .fbxPair-form {
        max-width: 1040px;
        margin: 0 auto;
    }

    #fbxPair .fbxPair-check {
        padding-top: 7px;
    }

    /* Étape Réglages : lignes modifiables bien visibles (barre + fond verts) pour les distinguer des champs en lecture seule grisés */
    #fbxPair .FreeboxOS_Display.setting .fbxPair-editable {
        position: relative;
        background: rgba(76, 168, 52, .16);
        border: 1px solid rgba(76, 168, 52, .45);
        border-left: 5px solid var(--al-success-color, rgb(76, 168, 52));
        border-radius: 8px;
        padding: 8px 12px;
        margin: 0 0 10px !important;
    }

    #fbxPair .FreeboxOS_Display.setting .fbxPair-editable .control-label {
        color: inherit;
        font-weight: bold;
    }

    #fbxPair .FreeboxOS_Display.setting .fbxPair-editable .form-control:not([disabled]) {
        border: 2px solid var(--al-success-color, rgb(76, 168, 52)) !important;
    }

    /* Interrupteur (comme les widgets) : l'input réel est transparent au-dessus du slider, aucun rendu natif du thème ne s'affiche */
    #fbxPair .fbxPair-toggle {
        position: relative;
        display: inline-block;
        width: 46px;
        height: 24px;
        margin: 0;
        vertical-align: middle;
    }

    #fbxPair .fbxPair-toggle input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        margin: 0;
        opacity: 0;
        cursor: pointer;
        z-index: 2;
    }

    #fbxPair .fbxPair-toggle-slider {
        position: absolute;
        inset: 0;
        border-radius: 12px;
        background: rgba(var(--contrast-color, 128, 128, 128), .45);
        transition: background .2s;
    }

    #fbxPair .fbxPair-toggle-slider::before {
        content: "";
        position: absolute;
        top: 2px;
        left: 2px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 1px 2px rgba(0, 0, 0, .35);
        transition: left .2s;
    }

    #fbxPair .fbxPair-toggle input:checked + .fbxPair-toggle-slider {
        background: var(--al-success-color, rgb(76, 168, 52));
    }

    #fbxPair .fbxPair-toggle input:checked + .fbxPair-toggle-slider::before {
        left: 24px;
    }

    #fbxPair .fbxPair-editTag {
        margin-left: 6px;
        font-size: 10px;
        white-space: nowrap;
        vertical-align: middle;
    }

    #fbxPair .fbxPair-legend {
        text-align: center;
        font-size: 12px;
        margin: 0 auto 10px;
    }

    #fbxPair .fbxPair-legend .fbxPair-dot {
        display: inline-block;
        width: 11px;
        height: 11px;
        border-radius: 3px;
        vertical-align: -1px;
        margin-right: 4px;
        background: rgba(76, 168, 52, .25);
        border-left: 3px solid var(--al-success-color, rgb(76, 168, 52));
    }

    #fbxPair .fbxPair-columns {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 25px;
        margin-bottom: 10px;
    }

    #fbxPair .fbxPair-column {
        flex: 1 1 auto;
        text-align: center;
    }

    #fbxPair .fbxPair-photo {
        max-width: 280px;
        max-height: 320px;
        border-radius: 12px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, .3);
    }

    /* Image des droits (cases à cocher dans Freebox OS) : seule, centrée sous la liste des étapes */
    #fbxPair .fbxPair-rightsPhoto {
        display: block;
        height: 180px;
        width: auto;
        max-width: 100%;
        max-height: none;
        margin: 0 auto 12px auto;
    }

    /* Étapes des droits : sur toute la largeur, une ligne par étape */
    #fbxPair .fbxPair-list {
        text-align: left;
        margin: 0;
        padding-left: 20px;
        font-size: 13px;
    }

    #fbxPair .fbxPair-list li {
        white-space: nowrap;
    }

    #fbxPair #rightsSummary {
        text-align: left;
    }

    #fbxPair #rightsAutoCheck {
        text-align: left;
        margin: -10px 0 10px 0;
    }

    /* Tableau des droits : 3 droits par ligne, texte réduit pour limiter la hauteur */
    #fbxPair .fbxPair-table {
        font-size: 12px;
    }

    #fbxPair .fbxPair-table td[id] {
        text-align: center;
        font-weight: bold;
    }

    /* Scans : cartes côte à côte */
    #fbxPair .fbxPair-cards {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 20px;
    }

    #fbxPair .fbxPair-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        width: 280px;
        min-height: 290px;
        margin: 0;
        padding: 15px;
        text-align: center;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(135, 36, 40, .45);
        transition: transform .2s;
    }

    #fbxPair .fbxPair-card {
        cursor: pointer;
    }

    #fbxPair .fbxPair-card:hover {
        transform: translateY(-3px);
    }

    /* Scan terminé : carte grisée, plus cliquable */
    #fbxPair .fbxPair-card.fbxPair-cardDone {
        cursor: default;
    }

    #fbxPair .fbxPair-card.fbxPair-cardDone:hover {
        transform: none;
    }

    /* Box non compatible (Tiles hors Freebox Delta) : carte grisée, ni clic ni survol */
    #fbxPair .fbxPair-card.fbxPair-cardUnavailable {
        opacity: .45;
        filter: grayscale(100%);
        cursor: not-allowed;
        pointer-events: none;
    }

    #fbxPair .fbxPair-card img {
        width: 90px;
        height: 90px;
        border-radius: 12px;
    }

    #fbxPair .FreeboxOS_Display.end {
        text-align: center;
    }

    /* Fin : même présentation que l'en-tête, en plus grand, avec des signes = (box reliée) à la place des flèches */
    #fbxPair .fbxPair-linked {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 40px;
        margin: 20px 0 25px 0;
    }

    #fbxPair .fbxPair-linked .fbxPair-logo {
        width: 150px;
        height: 132px;
        padding: 12px 8px 8px;
        font-size: 16px;
    }

    #fbxPair .fbxPair-linked .fbxPair-logo img {
        width: 80px;
        height: 80px;
    }

    /* Signes = en alternance rouge (Freebox) et vert (Jeedom), comme les flèches de l'en-tête */
    #fbxPair .fbxPair-equals {
        display: flex;
        align-items: center;
        gap: 14px;
        font-size: 26px;
    }

    #fbxPair .fbxPair-equals > i:nth-of-type(odd) {
        color: var(--al-danger-color);
    }

    #fbxPair .fbxPair-equals > i:nth-of-type(even) {
        color: var(--al-success-color);
    }

    #fbxPair .fbxPair-equals > i {
        animation: fbxPair-wave 1.5s infinite;
    }

    #fbxPair .fbxPair-equals > i:nth-of-type(2) {
        animation-delay: .25s;
    }

    #fbxPair .fbxPair-equals > i:nth-of-type(3) {
        animation-delay: .5s;
    }

    #fbxPair .fbxPair-equals > i:nth-of-type(4) {
        animation-delay: .75s;
    }

    /* Barre de boutons sous les pastilles des étapes, toujours à la même position (hauteur fixe, même sans bouton) :
       Précédent à gauche, boutons propres à l'étape au centre, Suivant (ou Fermer) à droite */
    #fbxPair .fbxPair-tools {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        gap: 8px;
        min-height: 34px;
        margin-bottom: 12px;
    }

    #fbxPair .fbxPair-stepTools {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 8px;
    }

    #fbxPair .fbxPair-nav {
        display: flex;
        justify-content: flex-start;
    }

    #fbxPair .fbxPair-navNext {
        justify-content: flex-end;
    }

    /* Barre de progression : toujours en haut de l'assistant */
    #fbxPair .fbxPair-progress {
        margin-bottom: 10px;
    }

    #fbxPair .fbxPair-progress .progress {
        height: 20px;
        margin: 0;
        border-radius: 10px;
    }

    #fbxPair .debugHide {
        display: none;
        visibility: hidden;
    }

    /* Diagnostic de sécurité : séparateur et liste de contrôles (icône, libellé, message, bouton de correction), bordure et icône colorées selon le statut */
    /* Harmonisation de toutes les étapes de l'assistant : blocs d'information présentés en cartes (bordure gauche colorée, fond doux) comme le diagnostic de sécurité */
    #fbxPair .alert {
        position: relative;
        border: 0;
        border-left: 4px solid rgba(var(--contrast-color, 128, 128, 128), .4);
        border-radius: 10px;
        background: rgba(var(--contrast-color, 128, 128, 128), .07);
        color: inherit;
        /* Gouttière gauche : laisse la place à l'icône que le thème Jeedom ajoute en ::before (sinon elle se superpose au 2e caractère) */
        padding: 10px 14px 10px 42px;
        margin: 0 auto 10px;
        max-width: 1040px;
    }

    #fbxPair .alert-info {
        border-left-color: var(--al-info-color, rgb(70, 150, 220));
    }

    #fbxPair .alert-warning {
        border-left-color: var(--al-warning-color, rgb(240, 150, 0));
    }

    #fbxPair .alert-danger {
        border-left-color: var(--al-danger-color, rgb(217, 83, 79));
        background: rgba(217, 83, 79, .12);
    }

    #fbxPair .alert-success {
        border-left-color: var(--al-success-color, rgb(76, 168, 52));
    }

    /* Formulaires de réglages présentés dans une carte douce */
    #fbxPair .fbxPair-form fieldset {
        background: rgba(var(--contrast-color, 128, 128, 128), .07);
        border-radius: 10px;
        padding: 12px 14px;
    }

    /* Tableaux (droits, pièces, test HTTPS) arrondis et sur fond doux */
    #fbxPair .fbxPair-body .table {
        border-radius: 10px;
        overflow: hidden;
        max-width: 900px;
        margin: 0 auto 10px;
        background: rgba(var(--contrast-color, 128, 128, 128), .07);
    }

    /* Détails de la connexion sécurisée : panneau d'informations (icône + libellé à gauche, valeur à droite, séparateurs pointillés) */
    /* Écart avec la grille de cartes au-dessus */
    #fbxPair #httpsResult,
    #fbxPair .fbxPair-info {
        margin-top: 16px;
    }

    #fbxPair .fbxPair-info {
        max-width: 1040px;
        margin-left: auto;
        margin-right: auto;
        margin-bottom: 10px;
        border-radius: 10px;
        background: rgba(var(--contrast-color, 128, 128, 128), .07);
        padding: 4px 14px 8px;
    }

    /* Panneau repliable (comme METAR) : en-tête cliquable, corps masqué par défaut */
    #fbxPair .fbxPair-infoHead {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: bold;
        padding: 8px 0;
        cursor: pointer;
        user-select: none;
    }

    #fbxPair .fbxPair-info.is-open .fbxPair-infoHead {
        margin-bottom: 2px;
        border-bottom: 1px solid rgba(var(--contrast-color, 128, 128, 128), .18);
    }

    #fbxPair .fbxPair-infoHead i {
        color: var(--al-info-color, rgb(70, 150, 220));
    }

    #fbxPair .fbxPair-infoChevron {
        transition: transform .2s;
    }

    #fbxPair .fbxPair-info.is-open .fbxPair-infoChevron {
        transform: rotate(90deg);
    }

    #fbxPair .fbxPair-infoBody {
        display: none;
    }

    #fbxPair .fbxPair-info.is-open .fbxPair-infoBody {
        display: block;
    }

    #fbxPair .fbxPair-infoRow {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 8px 0;
        border-bottom: 1px dashed rgba(var(--contrast-color, 128, 128, 128), .3);
    }

    #fbxPair .fbxPair-infoRow:last-child {
        border-bottom: 0;
    }

    #fbxPair .fbxPair-infoLabel {
        flex: none;
        font-weight: 500;
    }

    #fbxPair .fbxPair-infoLabel i {
        width: 18px;
        text-align: center;
        margin-right: 6px;
        opacity: .7;
    }

    #fbxPair .fbxPair-infoVal {
        text-align: right;
        opacity: .8;
        word-break: break-word;
    }

    #fbxPair .fbxPair-sep {
        border: 0;
        border-top: 1px solid rgba(var(--contrast-color, 128, 128, 128), .2);
        margin: 18px 0 12px;
    }

    #fbxPair .fbxPair-security {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        align-items: stretch;
        gap: 8px;
        max-width: 1040px;
        margin: 0 auto;
    }

    /* Le conteneur du diagnostic ne forme pas de boîte : ses cartes tuilent directement dans la grille parente, alignées avec la carte Connexion sécurisée */
    #fbxPair .fbxPair-secContents {
        display: contents;
    }

    /* Carte Connexion sécurisée : plus large (2 colonnes) */
    #fbxPair .fbxSec-wide {
        grid-column: span 2;
    }

    #fbxPair .fbxPair-httpsField {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 8px;
        font-size: 13px;
    }

    #fbxPair .fbxPair-httpsField > label:first-child {
        margin: 0;
        font-weight: normal;
        opacity: .85;
        flex: none;
    }

    #fbxPair .fbxPair-httpsField .form-control {
        height: 28px;
        padding: 2px 8px;
        flex: 1 1 auto;
        min-width: 0;
    }

    #fbxPair .fbxPair-addrEye {
        flex: none;
        opacity: .7;
        padding: 4px;
    }

    #fbxPair .fbxPair-addrEye:hover {
        opacity: 1;
    }

    #fbxPair .fbxSec-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 8px 10px;
        border-radius: 10px;
        border-left: 4px solid rgba(var(--contrast-color, 128, 128, 128), .4);
        background: rgba(var(--contrast-color, 128, 128, 128), .07);
    }

    #fbxPair .fbxSec-icon {
        font-size: 18px;
        width: 22px;
        text-align: center;
        flex: none;
        margin-top: 2px;
    }

    #fbxPair .fbxSec-body {
        flex: 1 1 auto;
        min-width: 0;
    }

    #fbxPair .fbxSec-label {
        font-weight: bold;
    }

    #fbxPair .fbxSec-msg {
        font-size: 12px;
        opacity: .85;
    }

    #fbxPair .fbxSec-action {
        margin-top: 6px;
    }

    /* Plusieurs corrections possibles (ex. un VPN par serveur) : boutons en grille à colonnes égales pour un alignement net (bords droits alignés) */
    #fbxPair .fbxSec-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 6px;
        margin-top: 6px;
    }

    #fbxPair .fbxSec-actions .fbxSec-action {
        margin-top: 0;
        width: 100%;
        text-align: left;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Sous-bloc dans une carte (ex. PPTP intégré à la carte VPN) : séparé par un filet, avec son propre libellé */
    #fbxPair .fbxSec-sub {
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px dashed rgba(var(--contrast-color, 128, 128, 128), .25);
    }

    #fbxPair .fbxSec-subLabel {
        font-weight: bold;
        font-size: 13px;
    }

    #fbxPair .fbxSec-pptpWarn {
        color: var(--al-danger-color, rgb(217, 83, 79));
        font-weight: 600;
    }

    /* Liste de détail dépliable (ex. UPnP IGD) */
    #fbxPair .fbxSec-detailWrap {
        margin-top: 6px;
    }

    #fbxPair .fbxSec-detailLink {
        font-size: 12px;
    }

    #fbxPair .fbxSec-detailLink.is-open {
        font-weight: bold;
    }

    #fbxPair .fbxSec-detailList {
        margin: 4px 0 0;
        padding-left: 18px;
        font-size: 12px;
        opacity: .85;
    }

    #fbxPair .fbxSec-detailList li {
        word-break: break-word;
    }

    #fbxPair .fbxSec-detailNone {
        margin-top: 6px;
        font-size: 12px;
        font-style: italic;
        opacity: .6;
    }

    #fbxPair .fbxSec-reco {
        margin-top: 6px;
        font-size: 12px;
        opacity: .9;
    }

    #fbxPair .fbxSec-reco i {
        color: var(--al-warning-color, rgb(240, 173, 78));
        margin-right: 2px;
    }

    #fbxPair .fbxSec-ok {
        border-left-color: var(--al-success-color, rgb(76, 168, 52));
    }

    #fbxPair .fbxSec-ok .fbxSec-icon {
        color: var(--al-success-color, rgb(76, 168, 52));
    }

    #fbxPair .fbxSec-warning {
        border-left-color: var(--al-warning-color, rgb(240, 150, 0));
    }

    #fbxPair .fbxSec-warning .fbxSec-icon {
        color: var(--al-warning-color, rgb(240, 150, 0));
    }

    #fbxPair .fbxSec-danger {
        border-left-color: var(--al-danger-color, rgb(217, 83, 79));
        background: rgba(217, 83, 79, .12);
    }

    #fbxPair .fbxSec-danger .fbxSec-icon {
        color: var(--al-danger-color, rgb(217, 83, 79));
    }

    #fbxPair .fbxSec-info {
        border-left-color: var(--al-info-color, rgb(70, 150, 220));
    }

    #fbxPair .fbxSec-info .fbxSec-icon {
        color: var(--al-info-color, rgb(70, 150, 220));
    }

    #fbxPair .fbxSec-na {
        opacity: .7;
    }
</style>
