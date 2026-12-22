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
    // Rien ici : cette fonction est appelée avec le fichier de la version déjà installée, avant la copie des nouveaux fichiers.
    // Le nettoyage des anciens fichiers est fait dans Freebox_OS_update() (plugin_info/install.php), avec le code de la nouvelle version.
}
