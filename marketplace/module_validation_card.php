<?php
/* Copyright (C) 2026       Alexandre Spangaro      <alexandre@inovea-conseil.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    marketplace/module_validation_card.php
 * \ingroup marketplace
 * \brief   Validation card of a marketplace module: all the information on a
 *          single page, automatic checks, and actions (publish, refuse, unpublish).
 *
 * Parameters:
 * - id   : ID of the product
 * - mode : list used for the previous/next navigation (pending | refused | online)
 *
 * Actions (POST + CSRF token, permission marketplace->module->validate):
 * - validate  : sets the product on sale (blocked if a check is in error)
 * - refuse    : keeps the product off sale and stores the reason
 * - unpublish : sets an online product off sale and stores the reason
 * - resetaianalysis : clears the AI control score and detail, so the module is analyzed again by the scheduled job (GET + CSRF token)
 * - doaicontrol : runs now the AI control of the module and stores its score and detail (GET + CSRF token)
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}
/**
 * The main.inc.php has been included so the following variable are now defined:
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 * @var Societe $mysoc
 */
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/parsemd.lib.php';
dol_include_once('/marketplace/lib/marketplace.lib.php');

// Translations
$langs->loadLangs(array("marketplace@marketplace", "products", "other"));

// Access control
if (!$user->hasRight('marketplace', 'module', 'read')) {
	accessforbidden();
}

// Parameters
$id = GETPOSTINT('id');
$action = GETPOST('action', 'aZ09');
$reason = GETPOST('reason', 'alphanohtml');
$mode = GETPOST('mode', 'aZ09') ? GETPOST('mode', 'aZ09') : 'pending';
$attribute = GETPOST('attribute', 'aZ09');

// Load the product with its extrafields and translations
$object = new Product($db);
if ($object->fetch($id) <= 0) {
	accessforbidden('Product not found');
}
$object->fetch_optionals();
if (getDolGlobalInt('MAIN_MULTILANGS') && empty($object->multilangs)) {
	$object->getMultiLangs();
}

$canValidate = $user->hasRight('marketplace', 'module', 'validate');
$reasonKey = 'options_'.marketplaceValidationKeys()['reason'];

// Extrafields that can be edited from the card: original module of a copy or of a fork
$mktKeys = marketplaceValidationKeys();
$editableExtraKeys = array($mktKeys['duplicateofcore'], $mktKeys['duplicateof'], $mktKeys['forkof']);
$extrafields = new ExtraFields($db);
$extrafields->fetch_name_optionals_label($object->table_element);

// Navigation within the current list (previous / next module)
$ids = marketplaceGetListIds($db, $mode);
$pos = array_search((int) $object->id, $ids, true);
$prevId = ($pos !== false && $pos > 0) ? $ids[$pos - 1] : 0;
$nextId = ($pos !== false && isset($ids[$pos + 1])) ? $ids[$pos + 1] : 0;
$urlList = dol_buildpath('/marketplace/module_validation.php', 1).'?mode='.$mode.'&restore_lastsearch_values=1';
$urlCard = dol_buildpath('/marketplace/module_validation_card.php', 1).'?mode='.$mode.'&id=';

/*
 *  Actions
 */

// Jump directly to the module at the given position in the list (position input of the navigation bar)
$gotoPos = GETPOSTINT('goto');
if ($gotoPos > 0 && $gotoPos <= count($ids)) {
	header("Location: ".$urlCard.$ids[$gotoPos - 1]);
	exit;
}

if ($action == 'update_extras' && $_SERVER['REQUEST_METHOD'] == 'POST') {
	if (!$canValidate || !in_array($attribute, $editableExtraKeys, true)) {
		accessforbidden();
	}
	if (GETPOST('token') != newToken()) {
		accessforbidden('Bad token');
	}
	// Keep the old values for the triggers (the marketplace trigger compares the status)
	$object->oldcopy = dol_clone($object, 1);  // @phan-suppress-current-line PhanTypeMismatchProperty
	$result = $extrafields->setOptionalsFromPost(null, $object, $attribute);
	if ($result >= 0) {
		$result = $object->updateExtraField($attribute, 'PRODUCT_MODIFY');
	}
	if ($result < 0) {
		setEventMessages($object->error, $object->errors, 'errors');
		$action = 'edit_extras';
	} else {
		header("Location: ".$urlCard.$object->id);
		exit;
	}
}

// Reset the AI analysis (score and detail), so the scheduled job analyzes the module again
if ($action == 'resetaianalysis') {
	if (!$canValidate) {
		accessforbidden();
	}
	if (GETPOST('token') != currentToken()) {
		accessforbidden('Bad token');
	}
	$object->array_options['options_'.$mktKeys['aiscore']] = '';
	$object->array_options['options_'.$mktKeys['aidetail']] = '';
	$result = $object->updateExtraField($mktKeys['aiscore'], null, $user);
	if ($result >= 0) {
		$result = $object->updateExtraField($mktKeys['aidetail'], null, $user);
	}
	if ($result < 0) {
		setEventMessages($object->error, $object->errors, 'errors');
		$action = '';
	} else {
		dol_syslog("AI analysis of module id=".$object->id." reset by user ".$user->login);
		setEventMessages($langs->trans("AIAnalysisReset"), null, 'mesgs');
		header("Location: ".$urlCard.$object->id);
		exit;
	}
}

// Run now the AI control of the module (it may take several minutes, the page shows an hourglass meanwhile)
if ($action == 'doaicontrol') {
	if (!$canValidate || !isModEnabled('ai')) {
		accessforbidden();
	}
	if (GETPOST('token') != currentToken()) {
		accessforbidden('Bad token');
	}
	dol_include_once('/marketplace/class/marketplaceaianalysis.class.php');
	@set_time_limit(getDolGlobalInt('MARKETPLACE_AI_ANALYSIS_TIMEOUT', MarketplaceAiAnalysis::DEFAULT_TIMEOUT) + 120);
	$aiAnalysis = new MarketplaceAiAnalysis($db);
	$result = $aiAnalysis->analyzeOneModule($object);
	if ($result < 0) {
		setEventMessages($langs->trans("MarketplaceAIAnalysisModuleFailed", $object->ref, $object->id), array($aiAnalysis->error), 'errors');
	} else {
		setEventMessages($langs->trans("MarketplaceAIAnalysisModuleDone", $object->ref, $object->id, price(price2num($result, 2), 0, $langs, 0, 0, -2)), null, 'mesgs');
	}
	header("Location: ".$urlCard.$object->id);
	exit;
}

if (in_array($action, array('validate', 'refuse', 'unpublish')) && $_SERVER['REQUEST_METHOD'] == 'POST') {
	if (!$canValidate) {
		accessforbidden();
	}
	if (GETPOST('token') != newToken()) {
		accessforbidden('Bad token');
	}
	$error = 0;

	if ($action == 'validate') {
		// Publication is refused by the server if a blocking check fails
		$checks = marketplaceValidationChecks($db, $object);
		if (!marketplaceChecksAreValid($checks)) {
			setEventMessages($langs->trans("ValidationBlockedByErrors"), null, 'errors');
			$error++;
		} else {
			// Clear the previous reason, then put the service on sale
			$object->array_options[$reasonKey] = '';
			$result = $object->updateExtraField($mktKeys['reason'], null, $user);
			if ($result < 0) {
				setEventMessages($object->error, $object->errors, 'errors');
				$error++;
			} else {
				$object->setStatut(1, null, 'product', 'PRODUCT_MODIFY', 'tosell');
				marketplaceLogValidationAction($db, $user, $object, 'MKT_VALIDATE', 'Module published: '.$object->ref);
				if (GETPOSTINT('sendmail')) {
					$err = marketplaceSendValidationMail($db, $object, $action, $reason);
					if ($err) {
						setEventMessages($langs->trans("MailNotSent").' : '.$err, null, 'warnings');
					} else {
						setEventMessages($langs->trans("MailSent"), null, 'mesgs');
					}
				}
				setEventMessages($langs->trans("ModulePublished"), null, 'mesgs');
			}
		}
	} else {
		// Refuse or unpublish: a reason is mandatory
		if (dol_strlen(trim($reason)) < 5) {
			setEventMessages($langs->trans("ReasonRequired"), null, 'errors');
			$error++;
		} else {
			// The extrafield is limited to MARKETPLACE_REASON_MAXLENGTH characters, the email keeps the full text
			$object->array_options[$reasonKey] = dol_trunc($reason, MARKETPLACE_REASON_MAXLENGTH, 'right', 'UTF-8', 1);
			$result = $object->updateExtraField($mktKeys['reason'], null, $user);
			if ($result < 0) {
				setEventMessages($object->error, $object->errors, 'errors');
				$error++;
			} else {
				if ($object->status) {
					$object->setStatut(0, null, 'product', 'PRODUCT_MODIFY', 'tosell');
				}
				$code = ($action == 'refuse') ? 'MKT_REFUSE' : 'MKT_UNPUBLISH';
				marketplaceLogValidationAction($db, $user, $object, $code, ucfirst($action).': '.$object->ref.' - '.$reason, $reason);
				if (GETPOSTINT('sendmail')) {
					$err = marketplaceSendValidationMail($db, $object, $action, $reason);
					if ($err) {
						setEventMessages($langs->trans("MailNotSent").' : '.$err, null, 'warnings');
					} else {
						setEventMessages($langs->trans("MailSent"), null, 'mesgs');
					}
				}
			}
		}
	}
	if (!$error) {
		// Go to the next module of the list (or the previous one, or back to the list)
		$target = $nextId ? $nextId : $prevId;
		header("Location: ".($target ? $urlCard.$target : $urlList));
		exit;
	}
	$action = '';
}

/*
 * View
 */
$help_url = '';
$page_name = "ModuleValidation";

$checks = marketplaceValidationChecks($db, $object);
$valid = marketplaceChecksAreValid($checks);
$files = marketplaceGetFiles($object);
$sellers = marketplaceGetSellers($db, $object->id);

// Counters and texts used by the "set the reason" buttons
$nbErr = 0;
$nbWarn = 0;
$reasonsErr = array();
$reasonsWarn = array();
foreach ($checks as $c) {
	if ($c['level'] == 'error') {
		$nbErr++;
	} elseif ($c['level'] == 'warning') {
		$nbWarn++;
	}
	if ($c['level'] != 'ok' && $c['reason'] !== '') {
		// Include the detail (technical info like file name, count, versions) after the reason, stripped of HTML tags (it may contain links)
		$text = '- '.$c['reason'];
		if (isset($c['detail']) && trim((string) $c['detail']) !== '') {
			$text .= ' ('.trim(dol_string_nohtmltag((string) $c['detail'])).')';
		}
		if ($c['level'] == 'error') {
			$reasonsErr[] = $text;
		} elseif ($c['level'] == 'warning') {
			$reasonsWarn[] = $text;
		}
	}
}

// Add AI issues to the quick fill reasons
$aiDetail = (string) marketplaceExtra($object, 'aidetail');
$report = null;
if ($aiDetail !== '') {
	$report = json_decode($aiDetail, true);
	if (!is_array($report) || (!isset($report['checks']) && !isset($report['error']))) {
		$report = null;
	}
}
foreach (marketplaceGetAiAnalysisIssues($report, array('blocking', 'warning')) as $issue) {
	if ($issue['level'] == 'blocking') {
		$reasonsErr[] = $issue['text'];
	} else {
		$reasonsWarn[] = $issue['text'];
	}
}

// Build texts with section headers for the quick fill buttons
$textFillErrors = '';
if (count($reasonsErr)) {
	$textFillErrors = $langs->trans("FailedBlockingRules")."\n".implode("\n", $reasonsErr);
}
$textFillAll = '';
if (count($reasonsErr)) {
	$textFillAll .= $langs->trans("FailedBlockingRules")."\n".implode("\n", $reasonsErr);
}
if (count($reasonsWarn)) {
	if ($textFillAll !== '') {
		$textFillAll .= "\n\n";
	}
	$textFillAll .= $langs->trans("FailedWarningRules")."\n".implode("\n", $reasonsWarn);
}

/**
 * Get the escaped value of a marketplace extrafield of the current service.
 *
 * @param  string $alias Alias defined in marketplaceValidationKeys()
 * @return string        HTML-escaped value
 */
$e = function ($alias) use ($object) {
	return dol_escape_htmltag(marketplaceExtra($object, $alias));
};

/**
 * Build a row "label / value" of an information table.
 *
 * @param  string $label Label (already escaped)
 * @param  string $value Value (already escaped)
 * @return string        HTML of the row
 */
$row = function ($label, $value) {
	return '<tr class="oddeven"><td class="titlefieldmiddle">'.$label.'</td><td>'.$value.'</td></tr>';
};

llxHeader('', $langs->trans($page_name).' '.$object->ref, '', '', 0, 0, '', '', '', 'mod-marketplace page-validation-card');

// Subheader
$linkback = '<a href="'.$urlList.'">'.img_picto($langs->trans("BackToList"), 'back', 'class="pictofixedwidth"').'<span class="hideonsmartphone">'.$langs->trans("BackToList").'</span></a>';

print load_fiche_titre($langs->trans($page_name).' : '.$object->ref, $linkback, 'fa-puzzle-piece');

print '<style>
#mkt-nav{position:sticky;top:0;z-index:50;display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:6px 10px;margin-bottom:12px;background:var(--colorbacktitle1,#e9eaed);border:1px solid var(--colorbordertitle,#ccc);border-radius:4px}
#mkt-nav .sep{border-left:1px solid #bbb;height:20px}
#mkt-nav .mkt-navlink{margin:0 8px}
#mkt-nav #mkt-nav-goto{display:flex;align-items:center;gap:4px;margin:0}
#mkt-nav .mkt-nav-pos{width:55px;padding:1px 4px}
.mkt-anchor{scroll-margin-top:60px}
.mkt-cols{display:flex;flex-wrap:wrap;gap:20px;align-items:flex-start}
.mkt-cols > div{min-width:0}
.mkt-lvl-error td{background:#fde8e8 !important}
.mkt-lvl-warning td{background:#fff4e0 !important}
button.button.smallpaddingimp.mkt-fill{margin-left:0;margin-right:5px}
button.button.smallpaddingimp.mkt-reasonbtn{margin:2px 4px 2px 0;padding:2px 6px !important;min-width:0;font-size:0.8em}
.mkt-thumb{cursor:zoom-in;display:block;border:1px solid #ddd;border-radius:3px;overflow:hidden}
.mkt-thumb:hover{border-color:var(--colorbacktitle1,#263c5c);opacity:.9}
.mkt-thumb.mkt-cover{border:3px solid #25a580}
#mkt-scores td{padding:2px 8px 2px 0}
#mkt-lb{position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.86);display:none;flex-direction:column;align-items:center;justify-content:center;padding:16px}
#mkt-lb.open{display:flex}
#mkt-lb-stage{position:relative;display:flex;align-items:center;justify-content:center;width:100%;flex:1;min-height:0}
#mkt-lb-img{max-width:calc(100vw - 140px);max-height:calc(100vh - 110px);object-fit:contain;background:#fff;box-shadow:0 4px 24px rgba(0,0,0,.6);border-radius:3px}
#mkt-lb-prev,#mkt-lb-next,#mkt-lb-close{position:fixed;background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3);border-radius:4px;cursor:pointer;font-size:24px;line-height:1;padding:12px 16px;user-select:none}
#mkt-lb-prev:hover,#mkt-lb-next:hover,#mkt-lb-close:hover{background:rgba(255,255,255,.3)}
#mkt-lb-prev{left:16px;top:50%;transform:translateY(-50%)}
#mkt-lb-next{right:16px;top:50%;transform:translateY(-50%)}
#mkt-lb-close{top:16px;right:16px;font-size:20px;padding:8px 13px}
#mkt-lb-bar{color:#eee;margin-top:10px;text-align:center;font-size:13px;display:flex;gap:14px;align-items:center;flex-wrap:wrap;justify-content:center}
#mkt-lb-bar a{color:#8ecae6}
#mkt-rules table{border-collapse:collapse;margin-bottom:12px}
#mkt-rules th,#mkt-rules td{border:1px solid #ccc;padding:3px 6px;vertical-align:top;text-align:left}
#mkt-rules th{background:var(--colorbacktitle1,#e9eaed)}
#mkt-rules pre{white-space:pre-wrap;word-break:break-all}
</style>';

// Navigation bar: back to list, previous / next, anchors
print '<div id="mkt-nav">';
print '<a class="button smallpaddingimp" href="'.$urlList.'">'.img_picto('', 'back', 'class="pictofixedwidth"').$langs->trans("BackToList").'</a>';
print '<span class="sep"></span>';
print $prevId ? '<a class="button smallpaddingimp" href="'.$urlCard.$prevId.'">&laquo; '.$langs->trans("Previous").'</a>' : '<span class="button smallpaddingimp opacitymedium">&laquo; '.$langs->trans("Previous").'</span>';
// Position in the list into an input, to jump directly to another module of the list
if ($pos !== false) {
	print '<form method="GET" action="'.dolPrintHTMLForAttributeUrl(dol_buildpath('/marketplace/module_validation_card.php', 1)).'" id="mkt-nav-goto">';
	print '<input type="hidden" name="id" value="'.$object->id.'">';
	print '<input type="hidden" name="mode" value="'.dolPrintHTMLForAttribute($mode).'">';
	print '<input type="number" name="goto" class="mkt-nav-pos" min="1" max="'.count($ids).'" value="'.($pos + 1).'" title="'.dolPrintHTMLForAttribute($langs->trans("GoToModuleAtPosition")).'">';
	print '<span>/ '.count($ids).'</span>';
	print '<button type="submit" title="'.dolPrintHTMLForAttribute($langs->trans("GoToModuleAtPosition")).'">'.img_picto($langs->trans("GoToModuleAtPosition"), 'fa-arrow-right').'</button>';
	print '</form>';
} else {
	print '<b>-</b>';
}
print $nextId ? '<a class="button smallpaddingimp" href="'.$urlCard.$nextId.'">'.$langs->trans("Next").' &raquo;</a>' : '<span class="button smallpaddingimp opacitymedium">'.$langs->trans("Next").' &raquo;</span>';
print '<span class="sep"></span>';
foreach (array('mkt-infos' => 'Infos', 'mkt-files' => 'Files', 'mkt-desc' => 'Description', 'mkt-actions' => 'ModuleActions', 'mkt-checks' => 'ValidationChecks') as $anchor => $lab) {
	print '<a class="mkt-navlink" href="#'.$anchor.'">'.$langs->trans($lab).'</a>';
}
print '<span style="margin-left:auto"><b>'.dol_escape_htmltag($object->ref).'</b> - '.dol_escape_htmltag(dol_trunc($object->label, 40)).'</span>';
print '</div>';

print '<div class="mkt-cols">';

// Left column: information and descriptions
print '<div style="flex:3 1 560px">';

// Link to the product card in edit mode, for users allowed to edit it
$urlEditProduct = DOL_URL_ROOT.'/product/card.php?id='.$object->id.'&action=edit&token='.newToken();
$canEditProduct = $object->isService() ? $user->hasRight('service', 'creer') : $user->hasRight('produit', 'creer');
print '<table class="noborder centpercent"><tr class="liste_titre"><th id="mkt-infos" class="mkt-anchor">'.$langs->trans("Infos").'</th>';
print '<th class="right">'.($canEditProduct ? '<a href="'.dolPrintHTMLForAttributeUrl($urlEditProduct).'">'.img_picto($langs->trans("Modify"), 'edit').'</a>' : '').'</th></tr>';
// Link to the product card built explicitly: getNomUrl() can be overridden by hooks (getNomUrl hook of productdao context) which may remove the <a href>
$urlProductCard = dol_buildpath('/product/card.php', 1).'?id='.$object->id;
print $row($langs->trans("Ref"), '<a href="'.dolPrintHTMLForAttributeUrl($urlProductCard).'">'.img_object('', $object->isService() ? 'service' : 'product', 'class="pictofixedwidth"').dol_escape_htmltag($object->ref).'</a>');
print $row($langs->trans("Label"), dol_escape_htmltag($object->label));
print $row($langs->trans("Status"), $object->getLibStatut(5, 0));
$sellerHtml = '';
foreach ($sellers as $s) {
	$sellerHtml .= $s->getNomUrl(1, 'supplier').' <span class="marginleftonly">'.dol_print_email($s->email, 0, $s->id, 1).'</span><br>';
}
print $row($langs->trans("Seller"), $sellerHtml);
print $row($langs->trans("DateRequestToBeOnline"), dol_print_date(marketplaceExtra($object, 'submitted'), 'dayhour'));
print $row($langs->trans("ModuleVersion"), $e('version'));
print $row($langs->trans("ModuleId"), $e('moduleid'));
print $row('Dolibarr min / max', $e('dolmin').' / '.$e('dolmax'));
print $row('PHP min / max', $e('phpmin').' / '.$e('phpmax'));
print $row($langs->trans("ModuleKeywords"), $e('keywords'));
print $row($langs->trans("HowtoContactSupport"), $e('support'));
print $row($langs->trans("Price"), price($object->price, 0, $langs, 1, -1, -1, $conf->currency).' '.$e('pricecomment'));
print $row($langs->trans("ComplementaryPriceHT"), $e('compprice'));
$duration = marketplaceExtra($object, 'duration');
print $row($langs->trans("MarketplaceValidityDuration"), (!is_null($duration) && $duration !== '' && (int) $duration === 0) ? $langs->trans("lifeTimeAccess") : $e('duration'));
print $row($langs->trans("DisclaimerMessage"), $e('disclaimer'));
// Core feature or original module when the service is declared as a copy or a fork (editable by the validators)
foreach (array('duplicateofcore' => 'DuplicateOfCoreFeature', 'duplicateof' => 'DuplicateOf', 'forkof' => 'ForkOf') as $alias => $lab) {
	$extraKey = $mktKeys[$alias];
	$val = marketplaceExtra($object, $alias);
	$html = '';
	if ($canValidate && $action == 'edit_extras' && $attribute == $extraKey) {
		$html .= '<form method="POST" action="'.dolPrintHTMLForAttributeUrl($urlCard.$object->id).'">';
		$html .= '<input type="hidden" name="token" value="'.newToken().'">';
		$html .= '<input type="hidden" name="action" value="update_extras">';
		$html .= '<input type="hidden" name="attribute" value="'.dolPrintHTMLForAttribute($extraKey).'">';
		$html .= $extrafields->showInputField($extraKey, $val, '', '', '', '', $object, $object->table_element);
		$html .= ' <input type="submit" class="button smallpaddingimp" value="'.dolPrintHTMLForAttribute($langs->trans("Save")).'">';
		$html .= ' <a class="button button-cancel smallpaddingimp" href="'.dolPrintHTMLForAttributeUrl($urlCard.$object->id).'">'.$langs->trans("Cancel").'</a>';
		$html .= '</form>';
	} elseif ($alias == 'duplicateofcore') {
		$html .= dolPrintLabel($val);
		if ($canValidate) {
			$html .= ' <a class="editfielda" href="'.dolPrintHTMLForAttributeUrl($urlCard.$object->id.'&action=edit_extras&token='.newToken().'&attribute='.$extraKey).'">'.img_edit($langs->trans("Modify")).'</a>';
		}
	} else {
		if ($val !== '' && $val > 0) {
			$other = new Product($db);
			if ($other->fetch((int) $val) > 0) {
				$html .= $other->getNomUrl(1);
			}
		}
		if ($canValidate) {
			$html .= ' <a class="editfielda" href="'.dolPrintHTMLForAttributeUrl($urlCard.$object->id.'&action=edit_extras&token='.newToken().'&attribute='.$extraKey).'">'.img_edit($langs->trans("Modify")).'</a>';
		}
	}
	print $row($langs->trans($lab), $html);
}
print $row($langs->trans("LawViolation"), $e('law'));
print '</table><br>';

// Files attached to the service
$urlDocTab = DOL_URL_ROOT.'/product/document.php?id='.$object->id;
print '<table class="noborder centpercent"><tr class="liste_titre"><th colspan="2" id="mkt-files" class="mkt-anchor">'.$langs->trans("Files").'</th>';
print '<th class="right">'.($canEditProduct ? '<a href="'.dolPrintHTMLForAttributeUrl($urlDocTab).'">'.img_picto($langs->trans("Modify"), 'edit').'</a>' : '').'</th></tr>';
$urlDoc = DOL_URL_ROOT.'/document.php?modulepart=produit&entity='.((int) (empty($object->entity) ? 1 : $object->entity)).'&file=';
$urlImg = DOL_URL_ROOT.'/viewimage.php?modulepart=product&entity='.((int) (empty($object->entity) ? 1 : $object->entity)).'&file=';
if (empty($files['zips']) && empty($files['images']) && empty($files['others'])) {
	print '<tr><td colspan="3" class="opacitymedium">'.$langs->trans("None").'</td></tr>';
}
foreach ($files['zips'] as $f) {
	print '<tr class="oddeven"><td>ZIP</td><td><a href="'.$urlDoc.urlencode($f['rel']).'">'.img_mime($f['name']).' '.dol_escape_htmltag($f['name']).'</a></td><td class="right">'.dol_print_size($f['size'], 1, 1).'</td></tr>';
}
// Images are shown as a thumbnail gallery, opening in an integrated lightbox with prev/next navigation
if (!empty($files['images'])) {
	print '<tr class="oddeven"><td colspan="3"><div style="display:flex;flex-wrap:wrap;gap:6px">';
	// The image used as cover on the website is shown first and highlighted
	$coverName = marketplaceGetCoverFileName($object);
	$images = array();
	foreach ($files['images'] as $f) {
		if ($coverName !== '' && $f['name'] == $coverName) {
			array_unshift($images, $f);
		} else {
			$images[] = $f;
		}
	}
	foreach ($images as $idx => $f) {
		$u = $urlImg.urlencode($f['rel']);
		$meta = dol_print_size($f['size'], 1, 1).', '.dol_print_date((int) $f['date'], 'dayreduceformat');
		$isCover = ($coverName !== '' && $f['name'] == $coverName);
		print '<div style="max-width:120px">';
		print '<a href="'.$u.'" class="mkt-thumb mkt-lb-item'.($isCover ? ' mkt-cover' : '').'" data-idx="'.$idx.'" data-src="'.dol_escape_htmltag($u).'" data-name="'.dol_escape_htmltag($f['name']).'" data-meta="'.dol_escape_htmltag($meta).'">';
		print '<img src="'.$u.'" style="max-width:120px;max-height:80px;display:block">';
		print '</a>';
		print '<div class="small wordbreak">'.($isCover ? dolGetBadge($langs->trans("coverImage"), $langs->trans("coverImage"), 'success').' ' : '').'<span class="opacitymedium">'.dol_escape_htmltag($f['name']).' ('.$meta.')</span></div>';
		print '</div>';
	}
	print '</div></td></tr>';
}
foreach ($files['others'] as $f) {
	print '<tr class="oddeven"><td>-</td><td>'.dol_escape_htmltag($f['name']).'</td><td class="right">'.dol_print_size($f['size'], 1, 1).'</td></tr>';
}
print '</table><br>';

// Label, description and note in each language (the description is shown on a line below the language and the label)
$urlTrad = DOL_URL_ROOT.'/product/traduction.php?action=edit&token='.newToken().'&id='.$object->id;
print '<table class="noborder centpercent"><tr class="liste_titre"><th id="mkt-desc" class="mkt-anchor">'.$langs->trans("Language").'</th><th>'.$langs->trans("Label").'</th><th class="right"><a href="'.$urlTrad.'">'.img_picto($langs->trans("Modify"), 'edit').'</a></th></tr>';
print '<tr class="trforbreaknobg"><td class="tdtop">Default</td><td class="tdtop">'.dol_escape_htmltag($object->label).'</td><td></td></tr>';
print '<tr><td colspan="2" class="small">'.dolPrintHTML($object->description).(!empty($object->note_public) ? '<hr>'.dolPrintHTML($object->note_public) : '').'</td><td></td></tr>';
foreach (array('fr_FR', 'en_US', 'de_DE', 'it_IT', 'es_ES') as $code) {
	$ml = isset($object->multilangs[$code]) ? $object->multilangs[$code] : array();
	$note = isset($ml['note']) ? $ml['note'] : (isset($ml['other']) ? $ml['other'] : '');
	$flag = picto_from_langcode($code);
	print '<tr class="trforbreaknobg"><td class="tdtop">'.($flag ? $flag.' ' : '').$code.'</td><td class="tdtop">'.dol_escape_htmltag(isset($ml['label']) ? $ml['label'] : '').'</td><td></td></tr>';
	print '<tr><td colspan="2" class="small">'.dolPrintHTML(isset($ml['description']) ? $ml['description'] : '').(!empty($note) ? '<hr>'.dolPrintHTML($note) : '').'</td><td></td></tr>';
}
print '</table>';
print '</div>';

// Right column: files, checks and actions
print '<div style="flex:2 1 380px">';

// Actions: reason, quick buttons, publish / refuse / unpublish
if ($canValidate) {
	print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'&mode='.$mode.'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<table class="noborder centpercent"><tr class="liste_titre"><th id="mkt-actions" class="mkt-anchor">'.$langs->trans("ModuleActions").'</th></tr>';

	print '<tr class="oddeven"><td>';
	// AI control score of the module (a module with a score lower than or equal to 50 is not validated), with a "?" picto to show the validation rules (doc/dolistore_rules.md) in a popup
	$aiScore = marketplaceExtra($object, 'aiscore');
	$showAiDetail = (!is_null($aiScore) && $aiScore !== '' && $aiDetail !== '');
	$rulesFile = dol_buildpath('/marketplace/doc/dolistore_rules.md', 0);
	$rulesHtml = '';
	// Table of 3 columns (label, value, links), so the values of the 2 lines are aligned on the left
	print '<table id="mkt-scores" class="nobordernopadding marginbottomonly">';
	print '<tr><td class="nowraponall">';
	print '<span class="classfortooltip" title="'.dolPrintHTMLForAttribute($langs->trans("AIControlScoreHelp")).'">'.$langs->trans("AIControlScore").'</span>';
	if (dol_is_file($rulesFile)) {
		$rulesHtml = dolMd2Html((string) file_get_contents($rulesFile));
		$rulesHtml = str_replace('<a href=', '<a target="_blank" rel="noopener noreferrer" href=', $rulesHtml);
		print ' <a href="#" id="mkt-rules-link">'.img_picto($langs->trans("SeeFullListOfRules"), 'help').'</a>';
	}
	print '</td><td class="nowraponall">';
	if (is_null($aiScore) || $aiScore === '') {
		print '<span class="opacitymedium">'.$langs->trans("AIControlNotDoneYet").'</span>';
		if (isModEnabled('ai')) {
			print ' - <a id="mkt-aicontrol-link" href="'.dolPrintHTMLForAttributeUrl($urlCard.$object->id.'&action=doaicontrol&token='.newToken()).'">'.$langs->trans("DoAIControlNow").'</a>';
		}
		print '</td><td>';
	} else {
		// Badge color: red if the score is <= 50, orange (warning) if > 50 and < 75, green (success) if >= 75
		$aiScoreNum = (float) $aiScore;
		print dolGetBadge($langs->trans("AIControlScore"), price(price2num($aiScore, 2), 0, $langs, 0, 0, -2).' / 100', ($aiScoreNum <= 50 ? 'danger' : ($aiScoreNum < 75 ? 'warning' : 'success')));
		print ' <a class="reposition" href="'.dolPrintHTMLForAttributeUrl($urlCard.$object->id.'&action=resetaianalysis&token='.newToken()).'">'.img_picto($langs->trans("ResetAIAnalysis"), 'refresh').'</a>';
		print '</td><td class="nowraponall">';
		if ($showAiDetail) {
			print '<a href="#" id="mkt-aidetail-link">'.$langs->trans("SeeAIAnalysisDetail").'</a>';
		}
	}
	print '</td></tr>';
	// Number of errors and warnings of the automatic checks (same badges as the title bar)
	print '<tr><td class="nowraponall">';
	print '<span class="classfortooltip" title="'.dolPrintHTMLForAttribute($langs->trans("AutomaticChecksHelp")).'">'.$langs->trans("ValidationChecks").'</span>';
	print '</td><td class="nowraponall">';
	// Gray background when the count is 0, red (errors) / orange (warnings) otherwise (same colors as badge-status8 / badge-status1)
	print dolGetBadge($langs->trans("Errors"), $nbErr.' '.$langs->trans("Errors"), ($nbErr == 0 ? 'secondary' : 'danger')).' ';
	print dolGetBadge($langs->trans("Warnings"), $nbWarn.' '.$langs->trans("Warnings"), ($nbWarn == 0 ? 'secondary' : 'warning'));
	print '</td><td></td></tr>';
	// Last reason of refusal or unpublication, kept when the module is submitted again, to help the validation of the new request
	$lastReason = (string) marketplaceExtra($object, 'reason');
	print '<tr><td class="nowraponall tdtop">'.$langs->trans("LastReasonDisabled").'</td>';
	print '<td colspan="2" class="tdtop">';
	if (trim($lastReason) !== '') {
		$reasonLines = explode("\n", $lastReason);
		if (count($reasonLines) > 2) {
			$shortReason = implode("\n", array_slice($reasonLines, 0, 2));
			$fullReason = $lastReason;
			print '<div id="mkt-reason-short">'.dol_nl2br(dolPrintText($shortReason)).'</div>';
			print '<div id="mkt-reason-full" style="display:none">'.dol_nl2br(dolPrintText($fullReason)).'</div>';
			print '<a href="#" id="mkt-reason-toggle">'.img_picto('', 'view').' '.$langs->trans("SeeAll").'...</a>';
		} else {
			print dol_nl2br(dolPrintText($lastReason));
		}
	}
	print '</td></tr>';
	// Date of last refusal or unpublication
	$sqlLastRefusalDate = "SELECT MAX(a.datep) as last_date FROM ".MAIN_DB_PREFIX."actioncomm as a";
	$sqlLastRefusalDate .= " WHERE a.fk_element = ".((int) $object->id)." AND a.elementtype = 'product' AND a.code IN ('MKT_REFUSE', 'MKT_UNPUBLISH')";
	$resqlLastRefusalDate = $db->query($sqlLastRefusalDate);
	$lastRefusalDate = null;
	if ($resqlLastRefusalDate) {
		$objLastRefusalDate = $db->fetch_object($resqlLastRefusalDate);
		if ($objLastRefusalDate && $objLastRefusalDate->last_date) {
			$lastRefusalDate = $db->jdate($objLastRefusalDate->last_date);
		}
	}
	print '<tr><td class="nowraponall">'.$langs->trans("DateLastRefusalOrDeactivation").'</td>';
	print '<td colspan="2">'.($lastRefusalDate ? dol_print_date($lastRefusalDate, 'dayhour') : '').'</td></tr>';
	print '</table>';

	// Buttons that fill the reason (from the checks or from predefined texts)
	print '<br><div class="opacitymedium">'.$langs->trans("ReasonQuickFill").'</div>';
	print '<button type="button" class="button smallpaddingimp mkt-fill" data-mode="replace" data-text="'.dol_escape_htmltag($textFillAll, 0, 1).'">'.$langs->trans("FillFromAllIssues").' ('.(count($reasonsErr) + count($reasonsWarn)).')</button> ';
	print '<button type="button" class="button smallpaddingimp mkt-fill" data-mode="replace" data-text="'.dol_escape_htmltag($textFillErrors, 0, 1).'">'.$langs->trans("FillFromErrors").' ('.count($reasonsErr).')</button> ';
	print '<button type="button" class="button smallpaddingimp mkt-fill" data-mode="replace" data-text="">'.$langs->trans("Clear").'</button><br>';
	foreach (marketplaceGetQuickReasons() as $lab => $txt) {
		print '<button type="button" class="button smallpaddingimp nobold mkt-reasonbtn mkt-fill" data-mode="append" data-text="'.dol_escape_htmltag('- '.$txt).'">+ '.$langs->trans($lab).'</button>';
	}
	print '</td></tr>';

	// Reason (stored in an extrafield limited to MARKETPLACE_REASON_MAXLENGTH characters) and email option
	print '<tr class="oddeven"><td>';
	print '<textarea id="mkt-reason" name="reason" class="centpercent" rows="6" maxlength="'.MARKETPLACE_REASON_MAXLENGTH.'" placeholder="'.dol_escape_htmltag($langs->trans("ReasonPlaceholder")).'">'.dol_escape_htmltag($reason, 0, 1).'</textarea>';
	print '<div class="opacitymedium right"><span id="mkt-count">0</span>/'.MARKETPLACE_REASON_MAXLENGTH.'</div>';
	print '<label><input type="checkbox" id="mkt-sendmail" name="sendmail" value="1"> '.$langs->trans("SendEmailToSeller").'</label>';
	print '</td></tr>';

	// Submit buttons: publish is disabled while a check is in error
	print '<tr class="oddeven"><td class="center">';
	if (!$object->status) {
		print '<button type="submit" name="action" value="validate" class="butAction"'.($valid ? '' : ' disabled title="'.dol_escape_htmltag($langs->trans("ValidationBlockedByErrors")).'"').'>'.$langs->trans("PublishModule").'</button> ';
		print '<button type="submit" name="action" value="refuse" class="butActionDelete">'.$langs->trans("RefuseModule").'</button>';
	} else {
		print '<button type="submit" name="action" value="unpublish" class="butActionDelete">'.$langs->trans("UnpublishModule").'</button>';
	}
	print '</td></tr></table></form>';

	// Reason helpers: fill / append text and character counter
	print '<script>
(function(){
	var ta = document.getElementById("mkt-reason");
	var cnt = document.getElementById("mkt-count");
	var sendmail = document.getElementById("mkt-sendmail");
	function upd(){ cnt.textContent = ta.value.length; sendmail.checked = ta.value.trim() !== ""; }
	ta.addEventListener("input", upd); upd();
	document.querySelectorAll(".mkt-fill").forEach(function(b){
		b.addEventListener("click", function(){
			var t = b.getAttribute("data-text");
			if (b.getAttribute("data-mode") === "append" && ta.value.trim() !== "") { ta.value = ta.value.replace(/\s+$/, "") + "\n" + t; }
			else { ta.value = t; }
			ta.focus(); upd();
		});
	});
	var reasonToggle = document.getElementById("mkt-reason-toggle");
	if (reasonToggle) {
		reasonToggle.addEventListener("click", function(e){
			e.preventDefault();
			document.getElementById("mkt-reason-short").style.display = "none";
			document.getElementById("mkt-reason-full").style.display = "block";
			this.style.display = "none";
		});
	}
})();
</script>';

	// Popup with the validation rules, opened by the link under the quick reason buttons
	if ($rulesHtml !== '') {
		print '<div id="mkt-rules" style="display:none">'.$rulesHtml.'</div>';
		print '<script nonce="'.getNonce().'">
$(document).ready(function() {
	$("#mkt-rules-link").on("click", function(e) {
		e.preventDefault();
		$("#mkt-rules").dialog({modal: true, width: Math.min(1200, window.innerWidth - 40), height: window.innerHeight - 100, title: "'.dol_escape_js($langs->transnoentities("DoliStoreValidationRules")).'"});
	});
});
</script>';
	}

	// The AI control may take several minutes: show an hourglass and forbid a second click while the page is loading
	if (isModEnabled('ai')) {
		print '<script nonce="'.getNonce().'">
$(document).ready(function() {
	$("#mkt-aicontrol-link").on("click", function() {
		if ($(this).data("running")) { return false; }
		$(this).data("running", 1).css("pointer-events", "none");
		$(this).html("'.dol_escape_js(img_picto('', 'fa-hourglass-half', 'class="pictofixedwidth"').dol_escape_htmltag($langs->transnoentities("AIControlInProgress"))).'");
		$("body").css("cursor", "wait");
	});
});
</script>';
	}

	// Popup with the detail of the AI analysis, opened by the link at the right of the AI control score.
	// The detail is stored as JSON: the report is rendered in HTML (titles in bold and colored, rule codes in bold).
	// Legacy records (HTML or plain text) are output sanitized by dolPrintHTML().
	if ($showAiDetail) {
		if (is_array($report) && (isset($report['checks']) || isset($report['error']))) {
			dol_include_once('/marketplace/class/marketplaceaianalysis.class.php');
			print '<div id="mkt-aidetail" style="display:none">'.dolPrintHTML(MarketplaceAiAnalysis::renderReportHtml($report)).'</div>';
		} else {
			print '<div id="mkt-aidetail" style="display:none">'.dolPrintHTML($aiDetail).'</div>';
		}
		print '<script nonce="'.getNonce().'">
$(document).ready(function() {
	$("#mkt-aidetail-link").on("click", function(e) {
		e.preventDefault();
		$("#mkt-aidetail").dialog({modal: true, width: Math.min(1000, window.innerWidth - 40), height: window.innerHeight - 100, title: "'.dol_escape_js($langs->transnoentities("AIAnalysisDetail")).'"});
	});
});
</script>';
	}
} else {
	// The user can see the card but is not allowed to act
	print '<table class="noborder centpercent"><tr class="liste_titre"><th id="mkt-actions" class="mkt-anchor">'.$langs->trans("ModuleActions").'</th></tr>';
	print '<tr class="oddeven"><td class="opacitymedium">'.$langs->trans("NoRightToValidate").'</td></tr></table>';
}

// Validation checks
print '<table class="noborder centpercent"><tr class="liste_titre"><th id="mkt-checks" class="mkt-anchor">'.$langs->trans("ValidationChecks").'</th><th class="right">'.$langs->trans("Detail").'</th></tr>';
$icons = array('ok' => img_picto('', 'tick', 'class="pictofixedwidth"'), 'warning' => img_picto('', 'warning', 'class="pictofixedwidth"'), 'error' => img_picto('', 'error', 'class="pictofixedwidth"'));
foreach ($checks as $c) {
	print '<tr class="oddeven mkt-lvl-'.$c['level'].'"><td class="minwidth200">'.$icons[$c['level']].dol_escape_htmltag($c['label']).'</td><td class="right opacitymedium wordbreakall">'.dolPrintHTML($c['detail']).'</td></tr>';
}
print '</table>';

print '</div></div>';

// Lightbox modal for module screenshots
if (!empty($files['images'])) {
	print '<div id="mkt-lb" role="dialog" aria-modal="true">';
	print '<button type="button" id="mkt-lb-close" title="Fermer (Échap)">&times;</button>';
	print '<div id="mkt-lb-stage">';
	print '<button type="button" id="mkt-lb-prev" title="Précédente (&larr;)">&#10094;</button>';
	print '<img id="mkt-lb-img" src="" alt="">';
	print '<button type="button" id="mkt-lb-next" title="Suivante (&rarr;)">&#10095;</button>';
	print '</div>';
	print '<div id="mkt-lb-bar"><b id="mkt-lb-count"></b><span id="mkt-lb-name"></span><span id="mkt-lb-meta" class="opacitymedium"></span><a id="mkt-lb-open" href="#" target="_blank"><i class="fa fa-external-link-alt"></i></a></div>';
	print '</div>';
	print '<script>
(function(){
	var items = Array.prototype.slice.call(document.querySelectorAll(".mkt-lb-item"));
	if (!items.length) return;
	var lb = document.getElementById("mkt-lb");
	var img = document.getElementById("mkt-lb-img");
	var cnt = document.getElementById("mkt-lb-count");
	var nam = document.getElementById("mkt-lb-name");
	var met = document.getElementById("mkt-lb-meta");
	var opn = document.getElementById("mkt-lb-open");
	var btnPrev = document.getElementById("mkt-lb-prev");
	var btnNext = document.getElementById("mkt-lb-next");
	var cur = 0;

	if (items.length < 2) {
		btnPrev.style.display = "none";
		btnNext.style.display = "none";
	}

	function show(i) {
		cur = (i + items.length) % items.length;
		var el = items[cur];
		var src = el.getAttribute("data-src");
		img.src = src;
		opn.href = src;
		cnt.textContent = (cur + 1) + " / " + items.length;
		nam.textContent = el.getAttribute("data-name");
		met.textContent = "(" + el.getAttribute("data-meta") + ")";
		lb.classList.add("open");
	}
	function close() {
		lb.classList.remove("open");
		img.src = "";
	}

	items.forEach(function(el, i) {
		el.addEventListener("click", function(e) {
			if (e.ctrlKey || e.metaKey || e.button === 1) return;
			e.preventDefault();
			show(i);
		});
	});
	btnPrev.addEventListener("click", function(e) { e.stopPropagation(); show(cur - 1); });
	btnNext.addEventListener("click", function(e) { e.stopPropagation(); show(cur + 1); });
	document.getElementById("mkt-lb-close").addEventListener("click", close);
	lb.addEventListener("click", function(e) {
		if (e.target === lb || e.target.id === "mkt-lb-stage") close();
	});
	document.addEventListener("keydown", function(e) {
		if (!lb.classList.contains("open")) return;
		if (e.key === "Escape") close();
		else if (e.key === "ArrowLeft" && items.length > 1) show(cur - 1);
		else if (e.key === "ArrowRight" && items.length > 1) show(cur + 1);
	});
})();
</script>';
}

llxFooter();
$db->close();
