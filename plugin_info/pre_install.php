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

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

function Freebox_OS_pre_update()
{
    /** fonction exécutée automatiquement avant mise à jour du plugin. **/
    // Anciens widgets qui ne sont plus utilisés (AirMedia mobile, formulaires d'actions de scénario, widgets dédiés)
    $template = dirname(__FILE__) . '/../core/template/';
    $oldFiles = array(
        'mobile/cmd.info.string.AirMedia_Recever.html',
        'mobile/cmd.action.message.AirMedia_Stop.html',
        'mobile/cmd.action.message.AirMedia_Start.html',
        'scenario/cmd.dhcp.html',
        'scenario/cmd.mac_filter.html',
        'scenario/cmd.port_forwarding.html',
        'scenario/cmd.WakeonLAN.html'
    );
    // Widgets dédiés remplacés par le widget universel eqLogic_freebox.html,
    // et anciens noms des widgets d'équipement (renommés eqLogic_freebox, eqLogic_management, eqLogic_netshare)
    foreach (array('dashboard', 'mobile') as $version) {
        foreach (array('system', 'phone', 'downloads', 'connexion', 'wifi', 'lcd', 'disk', 'parental', 'freebox', 'management', 'netshare') as $name) {
            $oldFiles[] = $version . '/' . $name . '.html';
        }
    }
    foreach ($oldFiles as $oldFile) {
        if (file_exists($template . $oldFile)) {
            unlink($template . $oldFile);
        }
    }
    if (is_dir($template . 'scenario') && count(scandir($template . 'scenario')) == 2) {
        rmdir($template . 'scenario');
    }
    // Ancien nom de la feuille de style commune des widgets et fenêtres (renommée desktop/css/Freebox_OS.css)
    $oldCss = dirname(__FILE__) . '/../desktop/css/widget.css';
    if (file_exists($oldCss)) {
        unlink($oldCss);
    }
}
