<?php
/* Copyright (C) 2018 Alice Adminson <testldr9@dolicloud.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * \file    captureserver/lib/captureserver.lib.php
 * \ingroup captureserver
 * \brief   Library files with common functions for CaptureServer
 */

dol_include_once('/captureserver/class/captureserver.class.php');


/**
 * Prepare admin pages header
 *
 * @return array
 */
function captureserverAdminPrepareHead()
{
	global $langs, $conf, $db;

	$langs->load("captureserver@captureserver");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/captureserver/admin/setup.php", 1);
	$head[$h][1] = $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;
	$head[$h][0] = dol_buildpath("/captureserver/admin/about.php", 1);
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	//$this->tabs = array(
	//	'entity:+tabname:Title:@captureserver:/captureserver/mypage.php?id=__ID__'
	//); // to add new tab
	//$this->tabs = array(
	//	'entity:-tabname:Title:@captureserver:/captureserver/mypage.php?id=__ID__'
	//); // to remove a tab
	$object = new CaptureServer($db);

	complete_head_from_modules($conf, $langs, $object, $head, $h, 'captureserver');

	return $head;
}


/**
 * Set the properties of a CaptureServer object from the data received, for each data whose key is the name of a column of the table.
 * Technical columns (rowid, ref, type, status, content...) are never set this way.
 *
 * @param	CaptureServer					$captureserver	Object to complete
 * @param	array<string,mixed>|null		$data			Array of data received (key => value)
 * @return	int												Number of properties set
 */
function captureserverSetFieldsFromReceivedData($captureserver, $data)
{
	$protectedfields = array('rowid', 'entity', 'ref', 'registerid', 'type', 'label', 'qty', 'ip', 'date_creation', 'tms', 'content', 'comment', 'import_key', 'status');

	if (!is_array($data)) {
		return 0;
	}

	$nbset = 0;
	foreach ($data as $key => $value) {
		if (!is_string($key) || empty($captureserver->fields[$key]) || in_array($key, $protectedfields) || !is_scalar($value)) {
			continue;
		}

		$value = (string) $value;
		$reg = array();
		if (preg_match('/^integer/', $captureserver->fields[$key]['type'])) {
			$value = (int) $value;
		} elseif (preg_match('/^varchar\((\d+)\)/', $captureserver->fields[$key]['type'], $reg)) {
			$value = dol_substr($value, 0, (int) $reg[1], 'UTF-8');	// Truncate to the size of the column
		}

		$captureserver->$key = $value;
		$nbset++;
	}

	return $nbset;
}
