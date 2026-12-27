<?php
// Fenêtre "Configuration IPv6", ouverte depuis le widget Gestion réseau : onglets Général (firewall, délégation de préfixe), DHCPv6 et DNS IPv6, comme dans Freebox OS
// Lecture : tout utilisateur ayant les droits sur l'équipement ; modification (administrateurs seulement) : interrupteurs envoyés au clic, Next Hop et serveurs DNS avec le bouton Appliquer
// Adresse IPv6 lien local et préfixes IPv6 masqués par défaut, oeil pour les afficher
// Ouverture : index.php?v=d&plugin=Freebox_OS&modal=ipv6&id=<id de l'équipement Gestion réseau>
if (!isConnect()) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
?>
<div id="fbxIpv6">
    <style>
        #fbxIpv6 .fbxIpv6-row { display: flex; align-items: center; gap: 10px; margin: 6px 0; }
        #fbxIpv6 .fbxIpv6-row > label { flex: 0 0 45%; margin: 0; font-weight: bold; }
        #fbxIpv6 .fbxIpv6-row > .fbxIpv6-value { flex: 1 1 auto; min-width: 0; overflow-wrap: anywhere; }
        #fbxIpv6 .fbxIpv6-row.fbxIpv6-off > label { opacity: .5; }
        /* Délégation de préfixe : un bloc compact par préfixe, plusieurs blocs par ligne selon la largeur de la fenêtre */
        #fbxIpv6 #fbxIpv6_delegations { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 8px; }
        #fbxIpv6 .fbxIpv6-delegation { display: grid; grid-template-columns: auto minmax(0, 1fr); align-items: center; gap: 4px 8px; padding: 6px 8px; border: 1px solid rgba(128, 128, 128, .4); border-radius: 4px; }
        #fbxIpv6 .fbxIpv6-delegation > label { margin: 0; font-weight: bold; font-size: 12px; }
        #fbxIpv6 .fbxIpv6-delegation > span { min-width: 0; overflow-wrap: anywhere; }
        #fbxIpv6 .fbxIpv6-delegation .form-control { height: 26px; padding: 2px 6px; }
        #fbxIpv6 .fbxIpv6-text { margin: 6px 0 10px; }
        #fbxIpv6 .tab-content { padding-top: 10px; }
        /* Interrupteur comme dans les autres fenêtres du plugin (verte activée, grise désactivée) */
        #fbxIpv6 .fbxIpv6-switch { font-size: 20px; line-height: 1; }
        #fbxIpv6 .fbxIpv6-switch.disabled { opacity: .5; cursor: not-allowed; }
        #fbxIpv6 .fbxIpv6-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 15px; }
    </style>
    <div id="fbxIpv6_message" class="text-center">{{Chargement...}}</div>
    <div id="fbxIpv6_form" style="display:none;">
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="active"><a href="#fbxIpv6_general" role="tab" data-toggle="tab">{{Général}}</a></li>
            <li role="presentation" id="fbxIpv6_tabDhcp"><a href="#fbxIpv6_dhcpv6" role="tab" data-toggle="tab">{{DHCPv6}}</a></li>
            <li role="presentation" id="fbxIpv6_tabDns"><a href="#fbxIpv6_dns" role="tab" data-toggle="tab">{{DNS IPv6}}</a></li>
        </ul>
        <div class="tab-content">
            <div role="tabpanel" class="tab-pane active" id="fbxIpv6_general">
                <div id="fbxIpv6_generalBox">
                    <legend><i class="fas fa-globe icon_blue"></i> {{IPv6}}</legend>
                    <div class="fbxIpv6-row">
                        <label>{{Adresse IPv6 lien local}}</label>
                        <span class="fbxIpv6-value" id="fbxIpv6_ll"></span>
                    </div>
                    <legend><i class="fas fa-shield-alt icon_blue"></i> {{Firewall}}</legend>
                    <div class="fbxIpv6-row">
                        <label>{{Activer le firewall IPv6}}
                            <sup><i class="fas fa-question-circle" title="{{Bloque les connexions entrantes vers les appareils du réseau local en IPv6}}"></i></sup>
                        </label>
                        <span class="fbxIpv6-value"><a class="fbxIpv6-switch cursor" role="switch" id="fbxIpv6_firewall" data-on="0"><i class="fas fa-toggle-off"></i></a></span>
                    </div>
                    <div class="fbxIpv6-row" id="fbxIpv6_prefixFirewallRow">
                        <label>{{Firewall sur les préfixes secondaires}}
                            <sup><i class="fas fa-question-circle" title="{{Applique aussi le firewall aux préfixes secondaires (délégation de préfixe). Nécessite le firewall IPv6}}"></i></sup>
                        </label>
                        <span class="fbxIpv6-value"><a class="fbxIpv6-switch cursor" role="switch" id="fbxIpv6_prefixFirewall" data-on="0"><i class="fas fa-toggle-off"></i></a></span>
                    </div>
                    <legend><i class="fas fa-sitemap icon_blue"></i> {{Délégation de préfixe}}</legend>
                    <div class="fbxIpv6-text alert alert-warning">{{Attention si vous configurez un Next Hop pour le premier préfixe, il ne sera plus annoncé par la Freebox sur votre réseau. Cela empêchera les appareils dépendant d'IPv6 de fonctionner sans un routeur tiers qui gère ce préfixe.}}</div>
                    <div id="fbxIpv6_delegations"></div>
                </div>
                <div id="fbxIpv6_generalNone" class="text-center" style="display:none;">{{Informations indisponibles}}</div>
            </div>
            <div role="tabpanel" class="tab-pane" id="fbxIpv6_dhcpv6">
                <div class="fbxIpv6-text alert alert-warning">{{Attention si vous activez le serveur DHCPv6, certains appareils Android risquent de ne plus avoir de connectivité IPv6.}}</div>
                <div class="fbxIpv6-row">
                    <label>{{Activer le serveur DHCPv6}}</label>
                    <span class="fbxIpv6-value"><a class="fbxIpv6-switch cursor" role="switch" id="fbxIpv6_dhcpv6Enabled" data-on="0"><i class="fas fa-toggle-off"></i></a></span>
                </div>
            </div>
            <div role="tabpanel" class="tab-pane" id="fbxIpv6_dns">
                <div class="fbxIpv6-row">
                    <label>{{Forcer l'utilisation de serveurs DNS IPv6 personnalisés}}</label>
                    <span class="fbxIpv6-value"><a class="fbxIpv6-switch cursor" role="switch" id="fbxIpv6_customDns" data-on="0"><i class="fas fa-toggle-off"></i></a></span>
                </div>
                <div class="fbxIpv6-row fbxIpv6-dnsRow">
                    <label for="fbxIpv6_dns1">{{Serveur DNS IPv6 primaire}}</label>
                    <span class="fbxIpv6-value"><input type="text" class="form-control input-sm" id="fbxIpv6_dns1" autocomplete="off" /></span>
                </div>
                <div class="fbxIpv6-row fbxIpv6-dnsRow">
                    <label for="fbxIpv6_dns2">{{Serveur DNS IPv6 secondaire}}</label>
                    <span class="fbxIpv6-value"><input type="text" class="form-control input-sm" id="fbxIpv6_dns2" autocomplete="off" /></span>
                </div>
            </div>
        </div>
        <div class="fbxIpv6-footer">
            <a class="btn btn-success btn-sm" id="fbxIpv6_apply"><i class="fas fa-check"></i> {{Appliquer}}</a>
        </div>
    </div>
</div>

<script>
    (function() {
        var managementId = <?php echo json_encode((string) init('id')); ?>;
        var root = $('#fbxIpv6');
        var admin = false;
        var hasDhcpv6 = false;

        // Adresse masquée (lien local, préfixe) : 4 premiers caractères puis *, oeil pour afficher ou masquer l'adresse complète
        function secretMask(_text) {
            _text = String(_text);
            return _text.substr(0, 4) + new Array(Math.max(_text.length - 4, 3) + 1).join('*');
        }

        function secretField(_text) {
            var text = $('<span>').text(secretMask(_text));
            var icon = $('<i class="fas fa-eye cursor" style="margin-left:6px;">').attr('title', "{{Afficher}}");
            icon.on('click', function() {
                var show = icon.hasClass('fa-eye');
                icon.toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show).attr('title', show ? "{{Masquer}}" : "{{Afficher}}");
                text.text(show ? _text : secretMask(_text));
            });
            return $('<span>').append(text, icon);
        }

        // Interrupteurs : état dans data-on, icône verte activée / grise désactivée
        function setSwitch(_id, _on) {
            root.find(_id).attr('data-on', _on ? '1' : '0').attr('aria-checked', _on ? 'true' : 'false')
                .find('i').attr('class', _on ? 'fas fa-toggle-on icon_green' : 'fas fa-toggle-off');
        }

        function isOn(_id) {
            return root.find(_id).attr('data-on') == '1';
        }

        function lockSwitch(_id, _locked) {
            root.find(_id).toggleClass('disabled', _locked).toggleClass('cursor', !_locked);
        }

        // Options liées : "Firewall sur les préfixes secondaires" demande le firewall, serveurs DNS saisis seulement s'ils sont forcés
        function linked() {
            var firewall = isOn('#fbxIpv6_firewall');
            lockSwitch('#fbxIpv6_prefixFirewall', !admin || !firewall);
            root.find('#fbxIpv6_prefixFirewallRow').toggleClass('fbxIpv6-off', !firewall);
            if (!firewall) {
                setSwitch('#fbxIpv6_prefixFirewall', false);
            }
            var customDns = isOn('#fbxIpv6_customDns');
            root.find('#fbxIpv6_dns1, #fbxIpv6_dns2').prop('disabled', !admin || !customDns);
            root.find('.fbxIpv6-dnsRow').toggleClass('fbxIpv6-off', !customDns);
        }

        function fill(_config) {
            admin = (_config.admin == 1);
            var ipv6 = _config.ipv6;
            var dhcpv6 = _config.dhcpv6;
            root.find('#fbxIpv6_generalBox').toggle(!!ipv6);
            root.find('#fbxIpv6_generalNone').toggle(!ipv6);
            if (ipv6) {
                var ll = root.find('#fbxIpv6_ll').empty();
                if (ipv6.ll) {
                    ll.append(secretField(ipv6.ll));
                } else {
                    ll.text('-');
                }
                setSwitch('#fbxIpv6_firewall', !!ipv6.firewall);
                // Option absente de cette box (null) : ligne masquée
                root.find('#fbxIpv6_prefixFirewallRow').toggle(ipv6.prefix_firewall !== null);
                setSwitch('#fbxIpv6_prefixFirewall', !!ipv6.prefix_firewall);
                var list = root.find('#fbxIpv6_delegations').empty();
                if (!ipv6.delegations.length) {
                    list.append($('<div class="text-center" style="grid-column:1/-1;">').text("{{Aucun préfixe}}"));
                }
                ipv6.delegations.forEach(function(delegation, index) {
                    // Bloc : préfixe (masqué) sur la première ligne, Next Hop sur la seconde
                    var input = $('<input type="text" class="form-control input-sm fbxIpv6-nextHop" autocomplete="off">').val(delegation.next_hop).attr('data-index', index);
                    list.append($('<div class="fbxIpv6-delegation">').append(
                        $('<label>').text(index == 0 ? "{{Préfixe principal}}" : "{{Préfixe secondaire}}"),
                        $('<span>').append(secretField(delegation.prefix)),
                        $('<label>').text("{{Next Hop}}"),
                        $('<span>').append(input)
                    ));
                });
            }
            // DHCPv6 et DNS IPv6 : onglets masqués si la box ne répond pas ou ne propose pas l'option
            hasDhcpv6 = !!dhcpv6;
            root.find('#fbxIpv6_tabDhcp').toggle(hasDhcpv6 && dhcpv6.enabled !== null);
            root.find('#fbxIpv6_tabDns').toggle(hasDhcpv6 && dhcpv6.custom_dns !== null);
            if (hasDhcpv6) {
                setSwitch('#fbxIpv6_dhcpv6Enabled', !!dhcpv6.enabled);
                setSwitch('#fbxIpv6_customDns', !!dhcpv6.custom_dns);
                root.find('#fbxIpv6_dns1').val((dhcpv6.dns || [])[0] || '');
                root.find('#fbxIpv6_dns2').val((dhcpv6.dns || [])[1] || '');
            }
            // Non-administrateur : lecture seule
            root.find('input').prop('disabled', !admin);
            lockSwitch('.fbxIpv6-switch', !admin);
            root.find('#fbxIpv6_apply').toggle(admin);
            if (!admin) {
                root.find('input, .fbxIpv6-switch').attr('title', "{{Réservé aux administrateurs}}");
            }
            linked();
            root.find('#fbxIpv6_message').hide();
            root.find('#fbxIpv6_form').show();
        }

        function request(_action, _data, _done) {
            $.ajax({
                type: 'POST',
                url: 'plugins/Freebox_OS/core/ajax/FreeboxOS.ajax.php',
                data: $.extend({action: _action, id: managementId}, _data || {}),
                dataType: 'json',
                global: false,
                error: function() {
                    _done("{{Erreur de communication avec Jeedom}}", null);
                },
                success: function(data) {
                    if (data.state != 'ok') {
                        _done(data.result, null);
                        return;
                    }
                    _done(null, data.result || {});
                }
            });
        }

        // Interrupteurs relus dans la réponse de la box (sans toucher aux champs Next Hop / DNS en cours de saisie)
        function paintSwitches(_config) {
            if (_config.ipv6) {
                setSwitch('#fbxIpv6_firewall', !!_config.ipv6.firewall);
                setSwitch('#fbxIpv6_prefixFirewall', !!_config.ipv6.prefix_firewall);
            }
            if (_config.dhcpv6) {
                setSwitch('#fbxIpv6_dhcpv6Enabled', !!_config.dhcpv6.enabled);
                setSwitch('#fbxIpv6_customDns', !!_config.dhcpv6.custom_dns);
            }
            linked();
        }

        // Interrupteur : envoyé à la Freebox au clic, comme dans les autres fenêtres du plugin (seul son réglage est envoyé)
        // Sauf "Forcer l'utilisation de serveurs DNS IPv6 personnalisés" à l'activation : serveurs à saisir puis bouton Appliquer
        var switchParams = {
            fbxIpv6_firewall: 'firewall',
            fbxIpv6_prefixFirewall: 'prefix_firewall',
            fbxIpv6_dhcpv6Enabled: 'dhcpv6',
            fbxIpv6_customDns: 'custom_dns'
        };
        root.on('click', '.fbxIpv6-switch', function() {
            var button = $(this);
            if (button.hasClass('disabled') || button.hasClass('fbx-wait')) {
                return;
            }
            var id = '#' + this.id;
            var on = !isOn(id);
            setSwitch(id, on);
            linked();
            if (this.id == 'fbxIpv6_customDns' && on) {
                root.find('#fbxIpv6_dns1').focus();
                return;
            }
            var data = {};
            data[switchParams[this.id]] = on ? 1 : 0;
            button.addClass('fbx-wait').css('opacity', .5);
            request('UpdateIpv6', data, function(_error, _config) {
                button.removeClass('fbx-wait').css('opacity', '');
                if (_error !== null) {
                    setSwitch(id, !on); // refusé : état d'avant
                    linked();
                    jeedomUtils.showAlert({message: _error, level: 'danger'});
                    return;
                }
                paintSwitches(_config); // valeurs relues sur la box
            });
        });

        root.find('#fbxIpv6_apply').on('click', function() {
            var button = $(this);
            if (button.hasClass('disabled')) {
                return;
            }
            var data = {
                firewall: isOn('#fbxIpv6_firewall') ? 1 : 0,
                prefix_firewall: isOn('#fbxIpv6_prefixFirewall') ? 1 : 0,
                next_hop: root.find('.fbxIpv6-nextHop').map(function() {
                    return $.trim($(this).val());
                }).get()
            };
            if (hasDhcpv6) {
                data.dhcpv6 = isOn('#fbxIpv6_dhcpv6Enabled') ? 1 : 0;
                data.custom_dns = isOn('#fbxIpv6_customDns') ? 1 : 0;
                data.dns1 = $.trim(root.find('#fbxIpv6_dns1').val());
                data.dns2 = $.trim(root.find('#fbxIpv6_dns2').val());
            }
            button.addClass('disabled');
            request('UpdateIpv6', data, function(_error, _config) {
                button.removeClass('disabled');
                if (_error !== null) {
                    jeedomUtils.showAlert({message: _error, level: 'danger'});
                    return;
                }
                fill(_config); // valeurs relues sur la box
                jeedomUtils.showAlert({message: "{{Configuration IPv6 envoyée à la Freebox}}", level: 'success'});
            });
        });

        request('Ipv6Config', null, function(_error, _config) {
            if (_error !== null) {
                root.find('#fbxIpv6_message').text(_error);
                return;
            }
            fill(_config);
        });
    })();
</script>
