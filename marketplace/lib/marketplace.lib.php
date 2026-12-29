<?php
/* Copyright (C) 2024 Alice Adminson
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
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    marketplace/lib/marketplace.lib.php
 * \ingroup marketplace
 * \brief   Library files with common functions for Marketplace
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php'; // For versioncompare() used by marketplaceValidationChecks()

// Max length of the reason of refusal / unpublication. Must match the size of the extrafield marketplace_reason_disabled (see modMarketplace.class.php)
if (!defined('MARKETPLACE_REASON_MAXLENGTH')) {
	define('MARKETPLACE_REASON_MAXLENGTH', 50000);
}

/**
 * Prepare admin pages header
 *
 * @return array
 */
function marketplaceAdminPrepareHead()
{
	global $langs, $conf;

	// global $db;
	// $extrafields = new ExtraFields($db);
	// $extrafields->fetch_name_optionals_label('myobject');

	$langs->load("marketplace@marketplace");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/marketplace/admin/setup.php", 1);
	$head[$h][1] = $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	/*
	$head[$h][0] = dol_buildpath("/marketplace/admin/myobject_extrafields.php", 1);
	$head[$h][1] = $langs->trans("ExtraFields");
	$nbExtrafields = is_countable($extrafields->attributes['myobject']['label']) ? count($extrafields->attributes['myobject']['label']) : 0;
	if ($nbExtrafields > 0) {
		$head[$h][1] .= ' <span class="badge">' . $nbExtrafields . '</span>';
	}
	$head[$h][2] = 'myobject_extrafields';
	$h++;
	*/

	$head[$h][0] = dol_buildpath("/marketplace/admin/setupcaptchagoogle.php", 1);
	$head[$h][1] = $langs->trans("MarketPlaceSetupRegistration");
	$head[$h][2] = 'setupcaptchagoogle';
	$h++;

	$head[$h][0] = dol_buildpath("/marketplace/admin/setuppayment.php", 1);
	$head[$h][1] = $langs->trans("MarketPlaceSetupPayment");
	$head[$h][2] = 'setuppayment';
	$h++;

	$head[$h][0] = dol_buildpath("/marketplace/admin/setupapi.php", 1);
	$head[$h][1] = $langs->trans("MarketPlaceSetupApi");
	$head[$h][2] = 'setupapi';
	$h++;

	$head[$h][0] = dol_buildpath("/marketplace/admin/setupmatomo.php", 1);
	$head[$h][1] = $langs->trans("MarketPlaceSetupMatomo");
	$head[$h][2] = 'setupmatomo';
	$h++;

	$head[$h][0] = dol_buildpath("/marketplace/admin/setupdolibarr.php", 1);
	$head[$h][1] = $langs->trans("DolibarrFeatureSetup");
	$head[$h][2] = 'dolibarr';
	$h++;

	$head[$h][0] = dol_buildpath("/marketplace/admin/setupvalidation.php", 1);
	$head[$h][1] = $langs->trans("MarketPlaceSetupValidation");
	$head[$h][2] = 'setupvalidation';
	$h++;

	if (getDolGlobalString('MARKETPLACE_SHOW_MIGRATION_FROM_PRESTASHOP')) {
		$head[$h][0] = dol_buildpath("/marketplace/admin/importtip.php", 1);
		$head[$h][1] = $langs->trans("ImportTip");
		$head[$h][2] = 'importtip';
		$h++;
	}

	$head[$h][0] = dol_buildpath("/marketplace/admin/about.php", 1);
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	//$this->tabs = array(
	//	'entity:+tabname:Title:@marketplace:/marketplace/mypage.php?id=__ID__'
	//); // to add new tab
	//$this->tabs = array(
	//	'entity:-tabname:Title:@marketplace:/marketplace/mypage.php?id=__ID__'
	//); // to remove a tab
	complete_head_from_modules($conf, $langs, null, $head, $h, 'marketplace@marketplace');

	complete_head_from_modules($conf, $langs, null, $head, $h, 'marketplace@marketplace', 'remove');

	return $head;
}

require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/images.lib.php';

/**
 * Map of aliases to extrafield names of the marketplace services.
 *
 * Values are the extrafield codes as stored in llx_product_extrafields (column name).
 * To read a value from a Product object, prefix the code with "options_" (see marketplaceExtra()).
 * Adapt this list if an extrafield is renamed: it is the only place to change.
 *
 * @return array<string,string> Alias => extrafield code
 */
function marketplaceValidationKeys()
{
	return array(
		'version' => 'marketplace_module_version',
		'moduleid' => 'marketplace_module_id',
		'dolmin' => 'marketplace_min_version',
		'dolmax' => 'marketplace_max_version',
		'phpmin' => 'marketplace_php_min_version',
		'phpmax' => 'marketplace_php_max_version',
		'keywords' => 'marketplace_module_keywords',
		'support' => 'marketplace_contact_support',
		'duration' => 'marketplace_validity_duration',
		'pricecomment' => 'marketplace_pricecomment',
		'compprice' => 'marketplace_complementary_price',
		'disclaimer' => 'marketplace_disclaimer_message',
		'submitted' => 'marketplace_submitted',
		'reason' => 'marketplace_reason_disabled',
		'duplicateofcore' => 'marketplace_duplicate_of_core',
		'duplicateof' => 'marketplace_duplicate_of',
		'forkof' => 'marketplace_fork_of',
		'law' => 'marketplace_law_violation',
		'stopearning' => 'marketplace_date_stop_earning',
		'coresource' => 'marketplace_allow_source_in_core',
		'aiscore' => 'marketplace_ai_control_score',
		'aidetail' => 'marketplace_ai_analysis_detail',
	);
}

/**
 * Get the SQL column of an extrafield, for queries using the alias "ef"
 * (llx_product_extrafields). The column has no "options_" prefix in the database.
 *
 * @param  string $alias Alias defined in marketplaceValidationKeys()
 * @return string        SQL column, for example "ef.marketplace_submitted"
 */
function marketplaceCol($alias)
{
	$keys = marketplaceValidationKeys();
	return 'ef.'.$keys[$alias];
}

/**
 * Get the SQL condition that is true when a module with a deactivation reason was submitted again for approval after
 * its last refusal or unpublication (event MKT_REFUSE or MKT_UNPUBLISH). For queries using the aliases "p" and "ef".
 * The reason is kept to help the validation of the new request. Never NULL, so it can be negated.
 *
 * @return string	SQL condition
 */
function marketplaceSqlResubmitted()
{
	$efSub = marketplaceCol('submitted');
	$sqlLastRefusal = "SELECT MAX(a.datep) FROM ".MAIN_DB_PREFIX."actioncomm as a";
	$sqlLastRefusal .= " WHERE a.fk_element = p.rowid AND a.elementtype = 'product' AND a.code IN ('MKT_REFUSE', 'MKT_UNPUBLISH')";
	// With no refusal event (refusal made before the events were recorded), the module stays refused
	return "(".$efSub." IS NOT NULL AND ".$efSub." > COALESCE((".$sqlLastRefusal."), ".$efSub."))";
}

/**
 * Get the SQL condition of the modules pending validation: not on sale, with a request date, and with no deactivation
 * reason or submitted again after their last refusal. For queries using the aliases "p" (product) and "ef" (extrafields).
 *
 * @return string	SQL condition
 */
function marketplaceSqlPending()
{
	$efSub = marketplaceCol('submitted');
	$efReason = marketplaceCol('reason');
	return "(p.tosell = 0 AND ".$efSub." IS NOT NULL AND (".$efReason." IS NULL OR ".$efReason." = '' OR ".marketplaceSqlResubmitted()."))";
}

/**
 * Get the SQL condition of the modules refused or unpublished: not on sale, with a deactivation reason, and not
 * submitted again since. For queries using the aliases "p" (product) and "ef" (extrafields).
 *
 * @return string	SQL condition
 */
function marketplaceSqlRefused()
{
	$efReason = marketplaceCol('reason');
	return "(p.tosell = 0 AND ".$efReason." IS NOT NULL AND ".$efReason." <> '' AND NOT ".marketplaceSqlResubmitted().")";
}

/**
 * Get the value of a marketplace extrafield from a loaded product.
 * The product must have been loaded with fetch() (which loads the extrafields).
 *
 * @param  Product $product Product (service) object
 * @param  string  $alias   Alias defined in marketplaceValidationKeys()
 * @return mixed            Extrafield value, or '' if not set
 */
function marketplaceExtra($product, $alias)
{
	$keys = marketplaceValidationKeys();
	$k = 'options_'.$keys[$alias];
	return isset($product->array_options[$k]) ? $product->array_options[$k] : '';
}

/**
 * Tell if a package file name is the package of a theme (theme_mytheme-VERSION.zip, with VERSION = x, x.y or x.y.z).
 * See rule C02 of doc/dolistore_rules.md.
 *
 * @param  string $filename File name of the package
 * @return bool             True if the file name is a theme package
 */
function marketplaceIsThemePackage($filename)
{
	if (!is_scalar($filename)) {
		return false;
	}

	return (bool) preg_match('/^theme_[a-z0-9_]+-[0-9]+(\.[0-9]+){0,2}\.zip$/i', (string) $filename);
}

/**
 * Read the Dolibarr module ID from the descriptor of a zip package.
 * The PHP files of the package are read as text, never executed.
 *
 * @param  string $zipfile Full path of the zip file
 * @return int|string      Module ID, or an empty string if it cannot be read
 */
function marketplaceGetModuleIdFromZip($zipfile)
{
	if (!class_exists('ZipArchive')) {
		return '';
	}

	$zip = new ZipArchive();
	if ($zip->open($zipfile) !== true) {
		return '';
	}

	$moduleId = '';
	for ($i = 0; $i < $zip->numFiles; $i++) {
		$filename = (string) $zip->getNameIndex($i);
		if (!preg_match('/(^|\/)core\/modules\/mod[^\/]*\.class\.php$/i', $filename)) {
			continue;
		}
		$content = $zip->getFromIndex($i);
		if ($content === false) {
			continue;
		}
		$matches = array();
		if (preg_match('/^\s*\$this\s*->\s*numero\s*=\s*([0-9]+)\s*;/m', $content, $matches)) {
			$moduleId = (int) $matches[1];
			break;
		}
	}
	$zip->close();

	return $moduleId;
}

/**
 * Check that a module ID is an integer in the range reserved for external modules.
 *
 * @param  mixed $moduleId Module ID to check
 * @return bool            True if the ID is between 100000 and 499999
 */
function marketplaceModuleIdIsValid($moduleId)
{
	if (!is_scalar($moduleId)) {
		return false;
	}
	$moduleId = (string) $moduleId;
	if (!preg_match('/^[0-9]+$/', $moduleId)) {
		return false;
	}
	$moduleId = (int) $moduleId;

	return $moduleId >= 100000 && $moduleId <= 499999;
}

/**
 * Get the IDs of the product categories that contain marketplace modules.
 * Starts from the root category (MARKETPLACE_ROOT_CATEGORY_ID), adds all its
 * sub-categories recursively, and removes the "versions" category.
 *
 * @param  DoliDB $db Database handler
 * @return int[]      Category IDs (empty array if the root category is not configured)
 */
function marketplaceGetCategoryIds($db)
{
	$root = getDolGlobalInt('MARKETPLACE_ROOT_CATEGORY_ID');
	if (!$root) {
		return array();
	}
	$ids = array($root);
	$toScan = array($root);
	while (!empty($toScan)) {
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."categorie WHERE type = 0 AND fk_parent IN (".implode(',', array_map('intval', $toScan)).")";
		$toScan = array();
		$resql = $db->query($sql);
		while ($resql && ($obj = $db->fetch_object($resql))) {
			if (!in_array((int) $obj->rowid, $ids)) {
				$ids[] = (int) $obj->rowid;
				$toScan[] = (int) $obj->rowid;
			}
		}
	}
	// Services of the "versions" category are not modules to validate
	$versions = getDolGlobalInt('MARKETPLACE_VERSIONS_CATEGORY_ID');
	return array_values(array_diff($ids, array($versions)));
}

/**
 * Filter a list of product IDs to keep only the marketplace modules
 * (products that belong to a marketplace category).
 *
 * @param  DoliDB $db     Database handler
 * @param  int[]  $catIds Category IDs from marketplaceGetCategoryIds()
 * @param  int[]  $ids    Product IDs to filter
 * @return int[]          Filtered product IDs
 */
function marketplaceFilterModuleIds($db, $catIds, $ids)
{
	if (empty($ids) || empty($catIds)) {
		return array();
	}
	$sql = "SELECT p.rowid FROM ".MAIN_DB_PREFIX."product as p";
	$sql .= " WHERE p.rowid IN (".implode(',', array_map('intval', $ids)).")";
	$sql .= " AND p.rowid IN (SELECT cp.fk_product FROM ".MAIN_DB_PREFIX."categorie_product as cp WHERE cp.fk_categorie IN (".implode(',', array_map('intval', $catIds))."))";
	$filtered = array();
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$filtered[] = (int) $obj->rowid;
	}
	return $filtered;
}

/**
 * Get the sellers linked to a service.
 * The link is made through the supplier prices (llx_product_fournisseur_price).
 *
 * @param  DoliDB    $db        Database handler
 * @param  int       $productid ID of the service
 * @return Societe[]            Loaded third parties (empty array if none)
 */
function marketplaceGetSellers($db, $productid)
{
	$sellers = array();
	$sql = "SELECT DISTINCT s.rowid FROM ".MAIN_DB_PREFIX."product_fournisseur_price as pfp";
	$sql .= " INNER JOIN ".MAIN_DB_PREFIX."societe as s ON s.rowid = pfp.fk_soc";
	$sql .= " WHERE pfp.fk_product = ".((int) $productid);
	$resql = $db->query($sql);
	if ($resql) {
		require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
		while ($obj = $db->fetch_object($resql)) {
			$soc = new Societe($db);
			if ($soc->fetch($obj->rowid) > 0) {
				$sellers[] = $soc;
			}
		}
	}
	return $sellers;
}

/**
 * Find and classify the files attached to a service (module zip, images, others).
 *
 * The storage folder depends on the Dolibarr configuration (service or product
 * output dir, with or without sub-directories, old photo path). Several candidate
 * folders are tested and the first one that contains files is used.
 *
 * @param  Product $product Product (service) object
 * @return array            Array with keys:
 *                          - 'dir'    (string)  folder where files were found ('' if none)
 *                          - 'tried'  (array)   all the folders tested (useful for debug)
 *                          - 'zips'   (array)   zip files
 *                          - 'images' (array)   image files supported by Dolibarr
 *                          - 'others' (array)   any other file
 *                          Each file is an array from dol_dir_list() plus the key 'rel',
 *                          the path relative to the base folder (for document.php / viewimage.php).
 */
function marketplaceGetFiles($product)
{
	global $conf;

	$entity = empty($product->entity) ? 1 : (int) $product->entity;
	$ref = dol_sanitizeFileName($product->ref);

	// Base folders: service module, product module, then default data folder
	$bases = array();
	foreach (array('service', 'product') as $m) {
		if (isset($conf->$m->multidir_output[$entity])) {
			$bases[] = $conf->$m->multidir_output[$entity];
		} elseif (isset($conf->$m->dir_output)) {
			$bases[] = $conf->$m->dir_output;
		}
	}
	$bases[] = DOL_DATA_ROOT.'/produit';
	$bases = array_values(array_unique($bases));

	// Candidate sub-folders for each base folder
	$candidates = array();
	foreach ($bases as $b) {
		$candidates[] = array($b, $ref);
		$candidates[] = array($b, get_exdir(0, 0, 0, 0, $product, 'product').$ref);
		$candidates[] = array($b, get_exdir($product->id, 2, 0, 0, $product, 'product').$product->id.'/photos');
	}

	$res = array('dir' => '', 'tried' => array(), 'zips' => array(), 'images' => array(), 'others' => array());
	foreach ($candidates as $cand) {
		$dir = rtrim($cand[0].'/'.ltrim($cand[1], '/'), '/');
		if (in_array($dir, $res['tried'])) {
			continue;
		}
		$res['tried'][] = $dir;

		// Ignore .meta files and generated previews, load date and size of files
		$files = dol_dir_list($dir, 'files', 0, '', '(\.meta|_preview.*\.png)$', 'name', SORT_ASC, 1);
		if (empty($files)) {
			continue;
		}

		$res['dir'] = $dir;
		foreach ($files as $f) {
			$f['rel'] = ltrim(ltrim(substr($dir, strlen($cand[0])), '/').'/'.$f['name'], '/');
			if (preg_match('/\.zip$/i', $f['name'])) {
				$res['zips'][] = $f;
			} elseif (image_format_supported($f['name']) > 0) {
				$res['images'][] = $f;
			} else {
				$res['others'][] = $f;
			}
		}
		break;
	}
	return $res;
}

/**
 * Get the name of the image used as cover of a module on the website.
 * Same rule as getCoverPhoto() of the website: among the public files of the module whose name contains
 * "image_cover", the one with the lowest position.
 *
 * @param  Product $product Product (service) object
 * @return string           File name of the cover image, '' if there is no cover image
 */
function marketplaceGetCoverFileName($product)
{
	require_once DOL_DOCUMENT_ROOT.'/core/lib/website.lib.php';

	$cover = '';
	$minPosition = 0;
	foreach (getPublicFilesOfObject($product) as $file) {
		if (strpos($file['filename'], 'image_cover') === false) {
			continue;
		}
		$position = is_numeric($file['position']) ? (int) $file['position'] : PHP_INT_MAX;
		if ($cover === '' || $position < $minPosition) {
			$cover = $file['filename'];
			$minPosition = $position;
		}
	}
	return $cover;
}

/**
 * Count external images in an HTML description.
 * External images have an HTTP, HTTPS or protocol-relative URL. Relative local images and embedded data URI are not counted.
 *
 * @param  string $html HTML description
 * @return int          Number of external images
 */
function marketplaceCountExternalImages($html)
{
	$count = 0;
	$imgmatches = array();
	preg_match_all('/<img\b[^>]*>/i', (string) $html, $imgmatches);
	foreach ($imgmatches[0] as $imgtag) {
		$srcmatches = array();
		if (preg_match('/\ssrc\s*=\s*["\']?([^"\'\s>]+)/i', $imgtag, $srcmatches)) {
			if (preg_match('#^(https?:)?//#i', trim($srcmatches[1]))) {
				$count++;
			}
		}
	}
	return $count;
}

/**
 * Run all the validation checks of a module (service).
 *
 * Levels:
 * - 'error'   : blocking, the module cannot be published
 * - 'warning' : to review, does not block the publication
 * - 'ok'      : check passed
 *
 * @param  DoliDB  $db      Database handler
 * @param  Product $product Product (service) loaded with fetch() and fetch_optionals()
 *                          (and getMultiLangs() for the translations check)
 * @return array            List of checks, each one is an array with keys:
 *                          'label' (translated), 'level' (ok|warning|error),
 *                          'detail' (short info shown on the right),
 *                          'reason' (English text proposed to the seller when the check fails),
 *                          'detailishtml' (1 if 'detail' contains safe HTML to output without dolPrintHTML, 0 otherwise)
 */
function marketplaceValidationChecks($db, $product)
{
	global $conf, $langs;
	$checks = array();
	$add = function ($label, $level, $detail = '', $reason = '', $detailishtml = 0) use (&$checks) {
		$checks[] = array('label' => $label, 'level' => $level, 'detail' => $detail, 'reason' => $reason, 'detailishtml' => $detailishtml);
	};

	$files = marketplaceGetFiles($product);
	$nbi = count($files['images']);
	$add($langs->trans('CheckImage'), $nbi > 0 ? 'ok' : 'error', $nbi.' image(s)', 'No image provided. Please add at least one image (logo or screenshot).');
	$nbz = count($files['zips']);
	if ($nbz == 1) {
		$add($langs->trans('CheckZip'), 'ok', $files['zips'][0]['name']);
	} elseif ($nbz > 1) {
		$add($langs->trans('CheckZip'), 'warning', $nbz.' zip', 'Several zip files were uploaded. Please keep only one zip file.');
	} else {
		$add($langs->trans('CheckZip'), 'error', '', 'The module zip file is missing.');
	}

	$descOk = dol_strlen(trim(strip_tags($product->description))) >= 30;
	$add($langs->trans('CheckDescription'), $descOk ? 'ok' : 'error', '', 'The description is missing or too short.');

	// Translations: label and description are expected in each language
	foreach (array('fr_FR', 'en_US', 'de_DE', 'it_IT', 'es_ES') as $code) {
		$ml = isset($product->multilangs[$code]) ? $product->multilangs[$code] : array();
		$has = !empty($ml['label']) && !empty($ml['description']);
		$add($langs->trans('CheckTranslation').' '.$code, $has ? 'ok' : 'warning', '', 'Missing translation: '.$code.'.');
	}

	// The reason is an English text for the seller, so the field name must be in English too
	$langsEn = $langs;
	if ($langs->defaultlang != 'en_US') {
		$langsEn = new Translate('', $conf);
		$langsEn->setDefaultLang('en_US');
		$langsEn->loadLangs(array('marketplace@marketplace'));
	}

	// Maximum number of external images into each long description (0 = no limit)
	$maxexternalimages = getDolGlobalInt('MARKETPLACE_MAX_EXTERNAL_IMAGES_IN_DESCRIPTION', 4);
	$longdescriptions = array();
	if (isset($product->multilangs) && is_array($product->multilangs)) {
		foreach ($product->multilangs as $code => $ml) {
			$longdescriptions[$code] = isset($ml['other']) ? $ml['other'] : (isset($ml['note']) ? $ml['note'] : '');
		}
	}
	if (isset($product->other)) {
		$currentlang = $langs->getDefaultLang();
		if (!isset($longdescriptions[$currentlang])) {
			$longdescriptions[$currentlang] = $product->other;
		}
	}
	$externalimagesdetail = array();
	$externalimageserrors = array();
	foreach ($longdescriptions as $code => $longdescription) {
		$nbimages = marketplaceCountExternalImages($longdescription);
		$externalimagesdetail[] = $code.' '.$nbimages.($maxexternalimages > 0 ? '/'.$maxexternalimages : '');
		if ($maxexternalimages > 0 && $nbimages > $maxexternalimages) {
			$externalimageserrors[] = $code.' ('.$nbimages.')';
		}
	}
	$externalimagesreason = empty($externalimageserrors) ? '' : $langsEn->transnoentitiesnoconv('CheckExternalImagesReason', $maxexternalimages, implode(', ', $externalimageserrors));
	$add($langs->trans('CheckExternalImages'), empty($externalimageserrors) ? 'ok' : 'error', implode(', ', $externalimagesdetail), $externalimagesreason);

	// Required extrafields
	$required = array('version' => 'ModuleVersion', 'dolmin' => 'DolibarrMin', 'support' => 'HowtoContactSupport', 'keywords' => 'ModuleKeywords');
	foreach ($required as $alias => $lab) {
		$add($langs->trans('CheckRequired').' '.$langs->trans($lab), marketplaceExtra($product, $alias) !== '' ? 'ok' : 'error', '', 'Required field missing: '.$langsEn->transnoentitiesnoconv($lab).'.');
	}

	// Module ID read from the package during submission. An unknown ID (not readable from the package) is a warning, not a blocking error.
	// The check does not apply to a theme package (rule C08 of doc/dolistore_rules.md): a theme contains no module descriptor.
	$moduleId = marketplaceExtra($product, 'moduleid');
	$moduleIdValue = is_scalar($moduleId) ? (string) $moduleId : '';
	$isThemePackage = !empty($files['zips']) && marketplaceIsThemePackage($files['zips'][0]['name']);
	if (!$isThemePackage) {
		if ($moduleIdValue === '') {
			$add($langs->trans('CheckModuleId'), 'warning', $langs->trans('Unknown'));
		} else {
			$add($langs->trans('CheckModuleId'), marketplaceModuleIdIsValid($moduleId) ? 'ok' : 'error', dol_escape_htmltag($moduleIdValue), 'The module ID must be between 100000 and 499999.');
		}
	}

	// Dolibarr versions: min must not be greater than max (letters like "V" are ignored)
	$dmin = marketplaceExtra($product, 'dolmin');
	$dmax = marketplaceExtra($product, 'dolmax');
	if ($dmin !== '' && $dmax !== '') {
		$ok = versioncompare(explode('.', preg_replace('/[^0-9.]/', '', $dmin)), explode('.', preg_replace('/[^0-9.]/', '', $dmax))) <= 0;
		$add($langs->trans('CheckDolVersions'), $ok ? 'ok' : 'error', $dmin.' -> '.$dmax, 'The Dolibarr min/max versions are inconsistent.');
	}

	// PHP versions: min must not be greater than max
	$pmin = marketplaceExtra($product, 'phpmin');
	$pmax = marketplaceExtra($product, 'phpmax');
	if ($pmin !== '' && $pmax !== '') {
		$ok = versioncompare(explode('.', $pmin), explode('.', $pmax)) <= 0;
		$add($langs->trans('CheckPhpVersions'), $ok ? 'ok' : 'error', $pmin.' -> '.$pmax, 'The PHP min/max versions are inconsistent.');
	}

	// Price and validity duration (a free module with a price of 0 is allowed)
	$add($langs->trans('CheckPrice'), (!is_null($product->price) || marketplaceExtra($product, 'compprice') !== '') ? 'ok' : 'warning', price($product->price), 'The price is missing.');
	// Validity duration (in days) is mandatory and must be a lifetime access (0) or at least the minimum of the setup (0 = no minimum)
	$duration = marketplaceExtra($product, 'duration');
	$hasDuration = !is_null($duration) && $duration !== '';
	$minDuration = getDolGlobalInt('MARKETPLACE_MIN_VALIDITY_DURATION', 365);
	$durationOk = ($hasDuration && ((int) $duration === 0 || (int) $duration >= $minDuration));
	$durationDetail = $hasDuration ? ((int) $duration === 0 ? $langs->trans('lifeTimeAccess') : ((int) $duration).' '.$langs->trans('days')) : '';
	if ($minDuration > 0) {
		$durationDetail .= ($durationDetail !== '' ? ' ' : '').'('.$langs->trans('ValidityMinimum', $minDuration.' '.$langs->trans('days')).')';
	}
	$add($langs->trans('CheckValidity'), $durationOk ? 'ok' : 'error', $durationDetail, $hasDuration ? 'The validity duration must be at least '.$minDuration.' days (or 0 for a lifetime access).' : 'The validity duration is missing.');

	$sellers = marketplaceGetSellers($db, $product->id);
	$add($langs->trans('CheckSeller'), count($sellers) == 1 ? 'ok' : (count($sellers) > 1 ? 'warning' : 'error'), count($sellers).' vendeur(s)');
	if (count($sellers) >= 1 && empty($sellers[0]->email)) {
		$add($langs->trans('CheckSellerEmail'), 'error');
	}

	// Seller: exactly one is expected, with an email to contact him
	// Original module when the service is declared as a copy or a fork
	$dupid = (int) marketplaceExtra($product, 'duplicateof');
	$forkid = (int) marketplaceExtra($product, 'forkof');
	if ($dupid > 0 || $forkid > 0) {
		require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
	}
	if ($dupid > 0) {
		$other = new Product($db);
		if ($other->fetch($dupid) > 0) {
			$add($langs->trans('CheckDuplicate'), 'warning', $other->getNomUrl(1), 'This module is declared as a copy of another module.', 1);
		}
	}
	if ($forkid > 0) {
		$other = new Product($db);
		if ($other->fetch($forkid) > 0) {
			$add($langs->trans('CheckFork'), 'warning', $other->getNomUrl(1), 'This module is declared as a fork of another module.', 1);
		}
	}
	if (marketplaceExtra($product, 'law') !== '') {
		$add($langs->trans('CheckLaw'), 'error', marketplaceExtra($product, 'law'), 'The module violates the marketplace rules or the law.');
	}

	// Another marketplace article with exactly the same label (possible duplicate).
	// The detail shows a clickable link to each other module with the same label (10 shown at most),
	// suffixed with (older) or (newer) depending on the creation date compared to the current module.
	// Level is 'error' (blocking) when at least one older module has the same label: the current module
	// is then potentially a copy of an existing one. It is 'warning' (not blocking) when all duplicates
	// are newer: the current module is the original and the newer ones may be copies of it.
	$catIds = marketplaceGetCategoryIds($db);
	if (!empty($catIds)) {
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."product WHERE rowid <> ".((int) $product->id);
		$sql .= " AND label = '".$db->escape($product->label)."'";
		$sql .= " AND rowid IN (SELECT cp.fk_product FROM ".MAIN_DB_PREFIX."categorie_product as cp WHERE cp.fk_categorie IN (".implode(',', array_map('intval', $catIds))."))";
		$sql .= " ORDER BY rowid";
		$resql = $db->query($sql);
		if ($resql) {
			$sameLabelIds = array();
			while ($obj = $db->fetch_object($resql)) {
				$sameLabelIds[] = (int) $obj->rowid;
			}
			if (count($sameLabelIds) > 0) {
				require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
				$sameLabelLinks = array();
				$hasOlderDuplicate = false;
				foreach (array_slice($sameLabelIds, 0, 10) as $sameLabelId) {
					$other = new Product($db);
					if ($other->fetch($sameLabelId) > 0) {
						$link = $other->getNomUrl(1);
						// Suffix with (older) or (newer) when creation dates can be compared.
						// Note: Product::fetch() loads the creation date into date_creation (not datec).
						if (!empty($other->date_creation) && !empty($product->date_creation)) {
							if ($other->date_creation < $product->date_creation) {
								$link .= ' ('.$langs->trans('Older').')';
								$hasOlderDuplicate = true;
							} elseif ($other->date_creation > $product->date_creation) {
								$link .= ' ('.$langs->trans('Newer').')';
							}
						}
						$sameLabelLinks[] = $link;
					}
				}
				$levelSameLabel = $hasOlderDuplicate ? 'error' : 'warning';
				$reasonSameLabel = $hasOlderDuplicate ? 'An older module already uses the same name: do not publish if you are a copy or change your name if it is an originale work' : 'Another module already uses the same name.';
				$add($langs->trans('CheckSameLabel'), $levelSameLabel, implode(', ', $sameLabelLinks).(count($sameLabelIds) > 10 ? ', ...' : ''), $reasonSameLabel, 1);
			}
		}
	}

	return $checks;
}

/**
 * Extract issues from a decoded AI analysis report.
 * Each issue contains a text ready to be added to a refusal reason, with the same level of detail as the
 * "See detail" popup: rule code, label, detail, reason and evidence (file:line, excerpt).
 * Duplicate rule IDs and unknown IDs are ignored.
 *
 * @param  mixed    $report Decoded AI analysis report
 * @param  string[] $levels Report sections to extract ('blocking' and/or 'warning')
 * @return array<int,array{id:string,level:string,label:string,detail:string,reason:string,text:string}> List of issues
 */
function marketplaceGetAiAnalysisIssues($report, $levels)
{
	$issues = array();
	if (!is_array($report) || empty($report['checks']) || !is_array($report['checks']) || !is_array($levels)) {
		return $issues;
	}

	$checks = array();
	foreach ($report['checks'] as $check) {
		if (is_array($check) && isset($check['id']) && is_scalar($check['id'])) {
			$checks[(string) $check['id']] = $check;
		}
	}

	// Rules with a penalty by anomaly (same regex as MarketplaceAiAnalysis::RULES_WITH_PENALTY_BY_ANOMALY_REGEX)
	$byanomalyregex = '/^[A-Z]99$/';

	$seen = array();
	foreach ($levels as $level) {
		if (empty($report[$level]) || !is_array($report[$level])) {
			continue;
		}
		foreach ($report[$level] as $id) {
			if (!is_scalar($id)) {
				continue;
			}
			$id = (string) $id;
			if ($id === '' || isset($seen[$id]) || !isset($checks[$id])) {
				continue;
			}
			$seen[$id] = true;
			$check = $checks[$id];
			$label = (isset($check['label']) && is_scalar($check['label'])) ? trim((string) $check['label']) : '';
			$detail = (isset($check['detail']) && is_scalar($check['detail'])) ? trim((string) $check['detail']) : '';
			$reason = (isset($check['reason']) && is_scalar($check['reason'])) ? trim((string) $check['reason']) : '';
			$byanomaly = (bool) preg_match($byanomalyregex, $id);

			// Build the complete text, mirroring MarketplaceAiAnalysis::formatCheck() but in plain text (without score points)
			$text = '- '.$id.($label !== '' ? ' '.$label : '');
			if ($detail !== '') {
				$text .= ' ('.$detail.')';
			}
			if ($reason !== '') {
				$text .= ': '.$reason;
			}
			// Evidence items (file:line or field, with excerpt), limited like the HTML report (3 per check, 50 for rules Other)
			$evidences = (isset($check['evidence']) && is_array($check['evidence'])) ? $check['evidence'] : array();
			$i = 0;
			foreach ($evidences as $ev) {
				if ($i++ >= ($byanomaly ? 50 : 3)) {
					break;
				}
				if (!is_array($ev)) {
					continue;
				}
				$where = '';
				if (!empty($ev['file']) && is_scalar($ev['file'])) {
					$where = (string) $ev['file'].((!empty($ev['line']) && is_scalar($ev['line'])) ? ':'.(string) $ev['line'] : '');
				} elseif (!empty($ev['field']) && is_scalar($ev['field'])) {
					$where = (string) $ev['field'].((!empty($ev['lang']) && is_scalar($ev['lang'])) ? ' ('.(string) $ev['lang'].')' : '');
				}
				$excerpt = (!empty($ev['excerpt']) && is_scalar($ev['excerpt'])) ? dol_substr((string) $ev['excerpt'], 0, 200) : '';
				if ($where === '' && $excerpt === '') {
					continue;
				}
				$text .= "\n    ".$where.($where !== '' && $excerpt !== '' ? ': ' : '').$excerpt;
			}
			$issues[] = array('id' => $id, 'level' => $level, 'label' => $label, 'detail' => $detail, 'reason' => $reason, 'text' => $text);
		}
	}
	return $issues;
}

/**
 * Tell if a list of checks has no blocking error.
 *
 * @param  array $checks List returned by marketplaceValidationChecks()
 * @return bool          True if no check is at the 'error' level (module can be published)
 */
function marketplaceChecksAreValid($checks)
{
	foreach ($checks as $c) {
		if ($c['level'] == 'error') {
			return false;
		}
	}
	return true;
}

/**
 * Tell if a list of checks has no blocking error.
 *
 * @return bool          True if no check is at the 'error' level (module can be published)
 */
function marketplaceGetQuickReasons()
{
	return array(
		'QuickReason_Image' => 'No image provided. Please add at least one image.',
		'QuickReason_Zip' => 'The module zip file is missing or invalid.',
		'QuickReason_Desc' => 'The description is missing or too short.',
		'QuickReason_Translations' => 'Translations are incomplete (FR, EN, DE, IT, ES).',
		'QuickReason_Versions' => 'The Dolibarr/PHP version information is missing or inconsistent.',
		'QuickReason_Duplicate' => 'This module is a duplicate of an existing module.',
		'QuickReason_Fork' => 'This module is a fork of an existing module.',
		'QuickReason_Quality' => 'The module does not meet our quality requirements.',
		'QuickReason_Legal' => 'The module violates the marketplace rules or the law.',
	);
}

/**
 * Get the IDs of the modules of a given list, from the oldest to the newest.
 * Used for the previous/next navigation of the validation card.
 *
 * Lists:
 * - pending : not on sale, with a request date, and no reason set or submitted again after the refusal (waiting for validation)
 * - refused : not on sale and a reason is set, and not submitted again since (refused or unpublished)
 * - online  : on sale
 *
 * @param  DoliDB $db   Database handler
 * @param  string $mode 'pending', 'refused' or 'online' (any other value means 'pending')
 * @return int[]        Product IDs sorted by submission date (only modules with a request date are 'pending')
 */
function marketplaceGetListIds($db, $mode)
{
	$efSub = marketplaceCol('submitted');
	$catIds = marketplaceGetCategoryIds($db);
	if (empty($catIds)) {
		return array();
	}
	$conds = array(
		'pending' => marketplaceSqlPending(),
		'refused' => marketplaceSqlRefused(),
		'online' => "p.tosell = 1",
	);
	$cond = isset($conds[$mode]) ? $conds[$mode] : $conds['pending'];
	$sql = "SELECT p.rowid FROM ".MAIN_DB_PREFIX."product as p";
	$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."product_extrafields as ef ON ef.fk_object = p.rowid";
	$sql .= " WHERE ".$cond;
	$sql .= " AND p.rowid IN (SELECT cp.fk_product FROM ".MAIN_DB_PREFIX."categorie_product as cp WHERE cp.fk_categorie IN (".implode(',', $catIds)."))";
	$sql .= " ORDER BY ".$efSub." ASC, p.rowid ASC";
	$ids = array();
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$ids[] = (int) $obj->rowid;
	}
	return $ids;
}

/**
 * Get the email template (subject and body) sent to the seller.
 * Values come from the module setup (tab "Validation"), with English defaults.
 *
 * Substitution keys available in subject and body:
 * __SELLER_NAME__, __MODULE_REF__, __MODULE_LABEL__, __REASON__
 *
 * @param  string $type 'validate', 'refuse' or 'unpublish'
 * @return array        Array with keys 'subject' and 'body'
 */
function marketplaceGetMailTemplate($type)
{
	$defaults = array(
		'validate' => array(
			'subject' => 'Your module __MODULE_REF__ has been validated and is online',
			'body' => "Hello __SELLER_NAME__,\n\nYour module \"__MODULE_LABEL__\" (__MODULE_REF__) has been validated and is online on dolistore. However, we want to inform you about errors or warnings our automatic control tool has reported to us, so you can fix them for the next version:\n\n__REASON__\n\nBest regards,\nThe marketplace team",
		),
		'refuse' => array(
			'subject' => 'Your module __MODULE_REF__ was not published',
			'body' => "Hello __SELLER_NAME__,\n\nThank you for submitting your module \"__MODULE_LABEL__\" (__MODULE_REF__).\nAfter review, we are unable to publish it for the following reason:\n\n__REASON__\n\nYou can fix this and submit it again.\n\nBest regards,\nThe marketplace team",
		),
		'unpublish' => array(
			'subject' => 'Your module __MODULE_REF__ was unpublished',
			'body' => "Hello __SELLER_NAME__,\n\nYour module \"__MODULE_LABEL__\" (__MODULE_REF__) has been removed from the marketplace for the following reason:\n\n__REASON__\n\nPlease contact us if you want to discuss it.\n\nBest regards,\nThe marketplace team",
		),
	);
	$prefix = 'MARKETPLACE_VALIDATION_MAIL_'.strtoupper($type);
	return array(
		'subject' => getDolGlobalString($prefix.'_SUBJECT', $defaults[$type]['subject']),
		'body' => getDolGlobalString($prefix.'_BODY', $defaults[$type]['body']),
	);
}

/**
 * Send the validation email to the seller of a module.
 * The recipient is the first seller linked to the service. The email is sent in plain text.
 *
 * @param  DoliDB  $db      Database handler
 * @param  Product $product Product (service) object
 * @param  string  $type    'validate', 'refuse' or 'unpublish' (selects the template)
 * @param  string  $reason  Reason inserted in the email (replaces __REASON__)
 * @return string           Empty string if the email was sent, error message otherwise
 */
function marketplaceSendValidationMail($db, $product, $type, $reason)
{
	require_once DOL_DOCUMENT_ROOT.'/core/class/CMailFile.class.php';
	$sellers = marketplaceGetSellers($db, $product->id);
	if (empty($sellers) || empty($sellers[0]->email)) {
		return 'No seller email found';
	}
	$seller = $sellers[0];
	$tpl = marketplaceGetMailTemplate($type);
	$subst = array(
		'__SELLER_NAME__' => $seller->name,
		'__MODULE_REF__' => $product->ref,
		'__MODULE_LABEL__' => $product->label,
		'__REASON__' => $reason,
	);
	$subject = strtr($tpl['subject'], $subst);
	$body = strtr($tpl['body'], $subst);
	$from = getDolGlobalString('MAIN_MAIL_EMAIL_FROM');

	$mail = new CMailFile($subject, $seller->email, $from, $body, array(), array(), array(), '', '', 0, 0);
	if (!$mail->sendfile()) {
		return $mail->error;
	}
	return '';
}

/**
 * Sort the columns of a list by the position saved by the user with the drag and drop of the column selector (Dolibarr 24+).
 * Use the core template arrayfield_object_position_fields.tpl.php, with a fallback for Dolibarr < 25: the template
 * does not exist before 24 and its version 24 generates PHP warnings with keys that have no table prefix.
 *
 * @param  array<string,array<string,mixed>> $arrayfields Definition of the columns
 * @param  string                            $contextpage Context page of the list
 * @return array<string,array<string,mixed>>              Columns sorted by position
 */
function marketplaceSortFieldsByUserPosition($arrayfields, $contextpage)
{
	global $user; // Used by the template

	if ((int) DOL_VERSION >= 25) {
		include DOL_DOCUMENT_ROOT.'/core/tpl/arrayfield_object_position_fields.tpl.php';
	} else {
		$positionfields = dolExplodeIntoArray(getDolUserString('MAIN_POSITIONFIELDS_'.$contextpage), ',', ':');
		foreach ($arrayfields as $key => $val) {
			if (isset($positionfields[$key])) {
				$arrayfields[$key]['position'] = (int) $positionfields[$key];
			}
		}
	}

	return dol_sort_array($arrayfields, 'position');
}

/**
 * Record a validation action in the agenda of the service.
 * These events are used by the dashboard KPI (actions per period, average processing time).
 *
 * @param  DoliDB  $db      Database handler
 * @param  User    $user    User who performs the action
 * @param  Product $product Product (service) concerned
 * @param  string  $code    Event code: MKT_VALIDATE, MKT_REFUSE or MKT_UNPUBLISH
 * @param  string  $label   Event label (truncated to 128 characters by ActionComm)
 * @param  string  $note    Full text to keep into the private note of the event
 * @return int              ID of the created event if > 0, <= 0 on error
 */
function marketplaceLogValidationAction($db, $user, $product, $code, $label, $note = '')
{
	require_once DOL_DOCUMENT_ROOT.'/comm/action/class/actioncomm.class.php';
	$ev = new ActionComm($db);
	$ev->type_code = 'AC_OTH_AUTO';
	$ev->code = $code; // MKT_VALIDATE | MKT_REFUSE | MKT_UNPUBLISH
	$ev->label = $label;
	$ev->note_private = $note;
	$ev->datep = dol_now();
	$ev->datef = dol_now();
	$ev->percentage = -1;
	$ev->userownerid = $user->id;
	$ev->elementtype = 'product';
	$ev->fk_element = $product->id;
	return $ev->create($user);
}
