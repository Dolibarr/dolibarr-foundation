#!/usr/bin/env php
<?php
/**
 * \file    marketplace/scripts/update_moduleid.php
 * \ingroup marketplace
 * \brief   Update the missing module ID of marketplace modules from their most recent zip package.
 */

if (PHP_SAPI !== 'cli') {
	print "Error: This script must be run from the command line.\n";
	exit(1);
}

if (!defined('NOSESSION')) {
	define('NOSESSION', '1');
}
if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', '1');
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', '1');
}

@set_time_limit(0);
define('EVEN_IF_ONLY_LOGIN_ALLOWED', 1);

// Load Dolibarr from the custom module directory, a standard module directory or the current working directory.
// Resolve relative calls against the logical working directory to preserve symlinked module paths.
$scriptFilename = !empty($_SERVER['SCRIPT_FILENAME']) ? (string) $_SERVER['SCRIPT_FILENAME'] : __FILE__;
$scriptFilename = str_replace('\\', '/', $scriptFilename);
$scriptDir = dirname($scriptFilename);
if (strpos($scriptFilename, '/') !== 0 && !preg_match('/^[a-zA-Z]:\//', $scriptFilename)) {
	$workingDir = str_replace('\\', '/', (string) getcwd());
	$logicalWorkingDir = isset($_SERVER['PWD']) ? str_replace('\\', '/', (string) $_SERVER['PWD']) : '';
	$workingDirRealpath = realpath($workingDir);
	$logicalWorkingDirRealpath = $logicalWorkingDir !== '' ? realpath($logicalWorkingDir) : false;
	if ($logicalWorkingDirRealpath !== false && $logicalWorkingDirRealpath === $workingDirRealpath) {
		$workingDir = $logicalWorkingDir;
	}
	$scriptDir = $scriptDir === '.' ? $workingDir : $workingDir.'/'.$scriptDir;
}
$masterLoaded = false;
$masterCandidates = array();
foreach (array(3, 2, 4) as $level) {
	$masterCandidates[] = dirname($scriptDir, $level).'/master.inc.php';
}
$masterCandidates[] = './master.inc.php';
$masterCandidates[] = '../master.inc.php';
$masterCandidates[] = '../../master.inc.php';
$masterCandidates[] = '../../../master.inc.php';
foreach ($masterCandidates as $masterCandidate) {
	@include_once $masterCandidate;
	if (defined('DOL_DOCUMENT_ROOT')) {
		$masterLoaded = true;
		break;
	}
}
if (!$masterLoaded) {
	print "Error: Include of master.inc.php failed. Try to call the script with its full path from the Dolibarr htdocs directory.\n";
	exit(1);
}

require_once __DIR__.'/../lib/marketplace.lib.php';

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 */

$scriptFile = dol_basename(__FILE__);
$version = '1.0';

$result = $user->fetch(0, 'admin');
if ($result <= 0) {
	print "Error: Failed to load the admin user: ".$user->error."\n";
	$db->close();
	exit(1);
}
$user->loadRights();
$hookmanager->initHooks(array('cli'));

print "***** ".$scriptFile." (".$version.") pid=".dol_getmypid()." *****\n";

$catIds = marketplaceGetCategoryIds($db);
if (empty($catIds)) {
	print "Error: MARKETPLACE_ROOT_CATEGORY_ID is not defined or contains no module category.\n";
	$db->close();
	exit(1);
}

$sql = "SELECT DISTINCT p.rowid";
$sql .= " FROM ".$db->prefix()."product as p";
$sql .= " INNER JOIN ".$db->prefix()."categorie_product as cp ON cp.fk_product = p.rowid";
$sql .= " LEFT JOIN ".$db->prefix()."product_extrafields as ef ON ef.fk_object = p.rowid";
$sql .= " WHERE cp.fk_categorie IN (".implode(',', array_map('intval', $catIds)).")";
$sql .= " AND p.entity IN (".getEntity('product').")";
$sql .= " AND ef.marketplace_module_id IS NULL";
$sql .= " ORDER BY p.rowid ASC";

$resql = $db->query($sql);
if (!$resql) {
	print "Error: Failed to list marketplace modules: ".$db->lasterror()."\n";
	$db->close();
	exit(1);
}

$productIds = array();
while ($obj = $db->fetch_object($resql)) {
	$productIds[] = (int) $obj->rowid;
}
$db->free($resql);

$keys = marketplaceValidationKeys();
$moduleIdField = $keys['moduleid'];
$moduleIdOption = 'options_'.$moduleIdField;
$updated = 0;
$unchanged = 0;
$skipped = 0;
$errors = 0;

foreach ($productIds as $productId) {
	$product = new Product($db);
	if ($product->fetch($productId) <= 0) {
		$errors++;
		print "Error: Failed to load product ID ".$productId.": ".$product->error."\n";
		continue;
	}

	$currentModuleId = marketplaceExtra($product, 'moduleid');
	if ((string) $currentModuleId !== '') {
		$unchanged++;
		print "Unchanged ".$product->ref.": module ID already set to ".$currentModuleId."\n";
		continue;
	}

	$files = marketplaceGetFiles($product);
	if (empty($files['zips'])) {
		$skipped++;
		print "Skipped ".$product->ref.": no zip package found.\n";
		continue;
	}

	$zipFiles = $files['zips'];
	$latestZip = $zipFiles[0];
	foreach ($zipFiles as $zipFile) {
		$zipDate = isset($zipFile['date']) ? (int) $zipFile['date'] : 0;
		$latestZipDate = isset($latestZip['date']) ? (int) $latestZip['date'] : 0;
		if ($zipDate > $latestZipDate) {
			$latestZip = $zipFile;
		}
	}

	$moduleId = marketplaceGetModuleIdFromZip($latestZip['fullname']);
	if ($moduleId === '') {
		$skipped++;
		print "Skipped ".$product->ref.": no module ID found in ".$latestZip['name'].".\n";
		continue;
	}

	$product->array_options[$moduleIdOption] = $moduleId;
	// updateExtraField() manages its own transaction and creates the extrafields line when missing.
	$result = $product->updateExtraField($moduleIdField, null, $user);
	if ($result <= 0) {
		$errors++;
		print "Error: Failed to update ".$product->ref.": ".$product->error." ".implode('; ', $product->errors)."\n";
		continue;
	}

	$updated++;
	print "Updated ".$product->ref.": module ID ".$moduleId." from ".$latestZip['name']."\n";
}

print "Summary: ".$updated." updated, ".$unchanged." unchanged, ".$skipped." skipped, ".$errors." error(s).\n";

$db->close();
exit($errors > 0 ? 1 : 0);
