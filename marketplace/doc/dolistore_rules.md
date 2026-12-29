# DoliStore module validation rules

This document lists the checks a module must pass to be published (and to stay published) on DoliStore.

Sources:
- [DoliStore terms of use for module sellers](https://www.dolistore.com/conditions-generales-dutilisation_vendeurs-de-modules.php) (rules S1 to S5, abbreviated as ToU below)
- [Wiki - Modules - Packaging rules and Dolistore validation rules](https://wiki.dolibarr.org/index.php/Modules_-_Packaging_rules_and_Dolistore_validation_rules)
- Automatic checks of the marketplace module: function `marketplaceValidationChecks()` of `marketplace/lib/marketplace.lib.php`, shown in the *Validation* tab (`module_validation_card.php`)

Legend of the **Severity** column:
- **Blocking**: the module cannot be published while the rule is not respected (level `error` of a check).
- **Warning**: to be reviewed, does not block the publication (level `warning` of a check).

Legend of the **Verif.** column:
- **Auto**: algorithmic check done by the module validation page (function `marketplaceValidationChecks()`).
- **AI**: check done by the analysis of an AI (JSON responses described below). A result of level `manual` means the AI cannot conclude and the rule must be checked by the DoliStore reviewer.
- **Manual**: to be checked by the DoliStore reviewer.

If a blocking rule is not respected, the module is not validated, or it is disabled with the reason shown on its page. After 3 deactivations of the same module, it is permanently disabled or its price is forced to zero (ToU S3-D).

Score of the AI control (computed by the scheduled job of the marketplace module and stored in the fields *AI control score* and *AI analysis detail* of the module):
- Only the rules with **AI** in the **Verif.** column are evaluated.
- The score starts at 100. Each rule of severity **Warning** that is not respected removes 5 points, then each rule of severity **Blocking** that is not respected divides the score by 2.
- Exception for the rules *Other* (`F99`, `I99`, `C99`): each anomaly of level `warning` removes from 1 (minor) to 5 (serious) points according to its gravity, as evaluated by the AI (field `penalty` of the `evidence` item of the anomaly, 5 if not given), instead of 5 points once for the rule. The points removed for each rule and each anomaly are shown in the detail of the analysis.
- For a rule of severity *Blocking / Warning*, the level returned by the AI decides (`error` = Blocking, `warning` = Warning). The levels `ok`, `na` and `manual` do not change the score.
- The score is a decimal number between 0 (bad) and 100 (no failed rule). Example: 2 warnings and 1 blocking failure give (100 - 2 × 5) / 2 = 45. With in addition 2 anomalies of level `warning` in `C99` evaluated at 1 and 3 points: (100 - 2 × 5 - 1 - 3) / 2 = 43.
- The modules waiting for validation are controlled first, then the modules on sale. A module with a blocking error of the automatic checks (rules with **Auto** in the **Verif.** column) is not controlled by the scheduled job, since it can't be published anyway: it is controlled once these errors are fixed. The score is reset when a module is submitted again for approval, so it is computed again on the new version.
- **A module with a score lower than or equal to 50 is not validated.**

JSON response format of an automated check (one response per section, see the example at the end of each section):
- `section`: `module_page`, `images` or `code`.
- `module`: `ref` and `version` of the checked module. `date`: date of the check (ISO 8601, UTC).
- `status`: `error` if at least one check is `error`, `warning` if at least one check is `warning` or `manual`, otherwise `ok`.
- `publishable`: `false` if at least one check is `error` (same rule as `marketplaceValidationChecksOk()`).
- `summary`: number of checks per level.
- `data`: values extracted by the tool, specific to each section.
- `checks`: one entry per ID of the tables below, all the rules of the section must be present. Each entry contains `id`, `label` (English), `level` (`ok`, `warning`, `error`, `manual` = the tool cannot conclude and a human review is required, `na` = not applicable), `detail` (short info), `reason` (English text proposed to the seller, empty if `ok` or `na`) and `evidence` (optional: field, file, line or excerpt that justifies the result).
- Any anomaly noticed that is not covered by a rule of the section must be reported into the dedicated rule *Other* of the section (`F99`, `I99` or `C99`), with one `evidence` item per anomaly. Its `level` is the most severe level of these anomalies (`ok` if no anomaly was found).

Report format of the AI analysis (stored as structured JSON into the field *AI analysis detail* of the module, rendered in HTML into the *See detail* popup of the validation card):
- The report is stored as a **structured JSON** into the extrafield `marketplace_ai_analysis_detail` (column widened to MEDIUMTEXT at module activation, see `sql/maintenance.md`). It is built by `buildReportArray()` and encoded by `encodeReport()` of `marketplace/class/marketplaceaianalysis.class.php`. The JSON is encoded with `JSON_HEX_TAG|JSON_HEX_AMP` so the stored string contains no real tag char (safe for any output); `json_decode()` restores the values intact.
- Structure of the JSON report:
  - `module`: `id`, `ref` and `version` of the checked module. `date`: date of the analysis (ISO 8601, UTC). `ai`: label of the AI service and model. `zip`: `name` and `size` of the analyzed zip file.
  - `score`: the score (0 to 100, float). `publishable`: `false` if at least one check is `error`. `status`: `error` if at least one check is `error`, `warning` if at least one check is `warning` or `manual`, otherwise `ok`.
  - `summary`: number of checks per level (`ok`, `warning`, `error`, `manual`, `na`).
  - `synthesis`: synthesis written by the AI.
  - `blocking`, `warning`, `manual`: IDs of the rules of each section of the report (failed blocking rules, failed warning rules, rules not concluded by the AI).
  - `checks`: one entry per rule, with `id`, `label`, `level`, `points` (points removed from the score), `detail`, `reason` and `evidence` (list of items with `file`, `line`, `field`, `lang`, `excerpt`, `level`, `penalty`).
  - A failed analysis (no zip file, AI error) is stored as a record with `module`, `date`, `status` = `error` and an `error` message (see `saveErrorResult()`).
- The human-readable report is rendered in HTML from this JSON by `renderReportHtml()` and shown into the *See detail* popup of `module_validation_card.php`:
  - A header line (date, AI service and model, zip file name, module version) and a *Score* line (score, number of failed blocking rules, failed warning rules and rules not concluded).
  - The section titles **Synthesis**, **Failed blocking rules**, **Failed warning rules** and **Rules not concluded by the AI (to check manually)**, each rendered in **bold and blue** (`<span style="color:#0000CC;font-weight:bold;">`).
  - For each rule of a section: its code rendered in **bold** (`<b>C11</b>`) when it is a letter followed by digits (e.g. `F01`, `F99`, `I05`, `C21`, `C99`), then its label, the points removed, the detail, the reason, and the evidence (file:line and excerpt, indented).
- If the JSON exceeds the size limit (`MAX_DETAIL_SIZE`, 1 MB), the synthesis is shortened first, then the evidence items are removed one by one, then the detail and reason fields are shortened, keeping a valid JSON.


## 1. Module page content

| # | Check | Criterion | Severity | Verif. | Source |
|---|-------|-----------|----------|--------|--------|
| F01 | Description filled in | Short description that clearly states what the module adds. At least 30 characters, HTML tags excluded. | Blocking | Auto | ToU S3-A, `CheckDescription` |
| F02 | English description | The English description is mandatory. Other languages that are not filled in fall back to English. | Blocking | AI | Wiki *Language* |
| F03 | Translations fr_FR, en_US, de_DE, it_IT, es_ES | Label **and** description filled in for each of these languages. For a paid module, a description is required in each available language (a copy of the English description is accepted). The seller may state that support is only provided in one language. | Warning | Auto | ToU S3-A, `CheckTranslation` |
| F06 | Consistent Dolibarr versions | Dolibarr min ≤ Dolibarr max (letters such as `V` are ignored). | Blocking | Auto | `CheckDolVersions` |
| F07 | Consistent PHP versions | PHP min mandatory, PHP max optional. If PHP max is filled in, PHP min ≤ PHP max.  | Blocking | Auto | `CheckPhpVersions` |
| F08 | Recent enough compatibility | A module "best supported" by a Dolibarr version more than 10 major versions behind, or compatible only with versions older than 10 years, may be disabled. If a module is not made compatible within 8 months after a new Dolibarr release, a similar module from another seller may be accepted. | Warning | Manual | ToU S3-D, S4 |
| F09 | Required field *How to contact support* | State whether support is available and through which channel. Paid module: a valid contact is mandatory (working email or support page on the seller's website). Free module: the mention "No support available" is allowed. | Blocking | Auto | ToU S3-A, Wiki *Support*, `CheckRequired` |
| F10 | Required field *Keywords* | Keywords filled in. | Blocking | Auto | `CheckRequired` |
| F12 | Categories | Categories strictly related to the function of the module, 3 at most. The categories added automatically by the website are not counted: the version categories `V*` (e.g. V16, V17...) and their parent category (`MARKETPLACE_VERSIONS_CATEGORY_ID`), the root category of the marketplace (`MARKETPLACE_ROOT_CATEGORY_ID`) and the category of the promotions (`MARKETPLACE_SPECIAL_CATEGORY_ID`). | Blocking | Auto | ToU S3-A |
| F13 | Price filled in | Price filled in (0 is accepted for a free module). | Warning | Auto | `CheckPrice` |
| F14 | Validity duration | Validity duration of the access to updates and downloads filled in, and equal to 0 (lifetime access) or at least N days, where N is the value of the parameter `MARKETPLACE_MIN_VALIDITY_DURATION` of the marketplace module (365 by default or if the value is not known, 0 = no minimum). This minimum is also checked by the website when the module is created or updated. | Blocking | Auto | DoliStore internal rule, `CheckValidity` |
| F15 | Seller linked | Exactly one seller linked to the module (none = blocking, several = warning). | Blocking / Warning | Auto | `CheckSeller` |
| F16 | Seller email | The linked seller has an email address. | Blocking | Auto | `CheckSellerEmail` |
| F18 | Allowed external links | Into the description fields, links are allowed only in the long description, N at most for each language, where N is the value of the parameter `MARKETPLACE_MAX_EXTERNAL_LINKS_IN_DESCRIPTION` of the marketplace module (8 by default or if the value is not known, 0 = no limit). External links are the links to another website and the email links. This limit is checked by the website when the module is created or updated. The dedicated field *How to contact support* is exempt from this restriction: it is intended to hold the support contact required by rule F09, and the links it contains are allowed and not counted into the limit N, provided their targets comply with the allowed targets of this rule and the forbidden targets of rule F19. Exclusively allowed targets: demo site, documentation or tutorial, contact page, home page of the company, forum, bug tracker or feature requests, contact email, social network, download of a complementary component that cannot be separated from the product, source code of the module. | Blocking | AI | ToU S3-B |
| F19 | Forbidden external links | No link to the same downloadable file outside DoliStore, nor to another shop or page selling the module (or other Dolibarr modules), nor to a 404 or error page, nor to a product or service that can be separated from the module. An inseparable complementary product sold on DoliStore must be linked through its DoliStore page. The landing page of a link, even if it is an allowed target such as a demo site, must not offer the module or other Dolibarr modules or themes for sale or download outside DoliStore, directly or through a link or button (e.g. "Buy", "Download"). | Blocking | AI | ToU S3-B |
| F20 | Quality / quantity logos and claims | Only the *Preferred Partner* logo is allowed by default. Logos of recognized certification bodies (Qualiopi, NF...) are accepted case by case. No other logo, nor any unverifiable superlative or quality or quantity claim. | Warning | AI | ToU S3-E |
| F21 | Unique label | No other module of the marketplace has exactly the same label. | Blocking | Auto | `CheckSameLabel` |
| F22 | Declared copy / fork | If the module is declared as a copy (`duplicateof`) or a fork (`forkof`) of another module, check rule S4 (see C20). A second free module with a significant added value may be accepted case by case, never less than 1 year after the submission of the first one. | Warning | Auto | ToU S4, `CheckDuplicate`, `CheckFork` |
| F23 | Violation of the law or of the rules | No critical violation of the law or of the marketplace rules is reported on the module (field `law`). | Blocking | Auto | ToU, `CheckLaw` |
| F24 | No "virtual" service module | Selling only an online service, an installation or a training as a "virtual" module is forbidden. | Blocking | AI | ToU S5 |
| F25 | Quota of new modules on 30 days | A seller may submit at most N new modules during the last 30 rolling days (based on the creation date of the modules), where N is the value of the parameter `MARKETPLACE_MAX_NEW_MODULES_ON_30_DAYS` of the marketplace module (0 = no limit). If the value of this parameter is not known, take N = 5 (5 new modules per 30 days). There is no limit for the modification of modules already published (new version, description, images, price...). When the quota is reached, the submission form of the website shows a message instead of the form. | Blocking | Auto | DoliStore internal rule blocked on the submission page |
| F26 | Quota of pending modules | A seller may have at most N modules submitted for approval and waiting for validation, where N is the value of the parameter `MARKETPLACE_MAX_MODULES_PENDING_APPROVAL` of the marketplace module (0 = no limit, and this is the default). A module is pending when it is not yet on sale (`tosell = 0`), has a submission date and no refusal reason. The quota also applies when the seller of an existing module with status "Disabled" chooses to submit it again for approval. When the quota is reached, the seller must wait until his pending modules are accepted or refused before submitting new modules, and the submission form of the website shows a message instead of the form. | Blocking | Auto | DoliStore internal rule blocked on the submission page |
| F27 | Maximum external images in long description | N external images at most for each language in the long description, where N is the value of the parameter `MARKETPLACE_MAX_EXTERNAL_IMAGES_IN_DESCRIPTION` of the marketplace module (4 by default, 0 = no limit). External images are images with an HTTP, HTTPS or protocol-relative URL; embedded `data:image/...` and relative local images are not counted. This limit is checked when the module is created or updated and by the automatic validation checks. | Blocking | Auto | DoliStore internal rule, `marketplaceValidationChecks()` |
| F28 | No screenshot link in descriptions | Links in the short or long descriptions must never point to a screenshot. Screenshots must be published in the dedicated section for attached images, not linked from a description. | Blocking | AI | DoliStore internal rule |
| F99 | Other | Any other anomaly noticed on the module page that is not covered by the rules above. One `evidence` item per anomaly, with its `level` and, for a warning, its `penalty`: 1 (minor) to 5 (serious) points removed from the score according to its gravity. | Blocking / Warning | AI / Manual | DoliStore internal rule |

### JSON response

```json
{
	"section": "module_page",
	"module": {"ref": "mymodule", "version": "1.3.6"},
	"date": "2026-12-02T10:00:00Z",
	"status": "warning",
	"publishable": true,
	"summary": {"ok": 23, "warning": 2, "error": 0, "manual": 1, "na": 1},
	"data": {
		"version": "1.3.6",
		"dolibarr_min": "V19",
		"dolibarr_max": "V24",
		"php_min": "7.4",
		"php_max": "8.4",
		"price": 0,
		"validity_duration": 0,
		"support": "support@example.com",
		"keywords": ["invoice", "e-invoicing"],
		"categories": 2,
		"languages": ["fr_FR", "en_US", "de_DE", "it_IT", "es_ES"],
		"external_links": 3,
		"sellers": 1
	},
	"checks": [
		{"id": "F01", "label": "Description filled in", "level": "ok", "detail": "412 characters", "reason": ""},
		{"id": "F02", "label": "English description", "level": "ok", "detail": "en_US", "reason": ""},
		{"id": "F03", "label": "Translations", "level": "ok", "detail": "fr_FR, en_US, de_DE, it_IT, es_ES", "reason": ""},
		{"id": "F04", "label": "Required field Version", "level": "ok", "detail": "1.3.6", "reason": ""},
		{"id": "F05", "label": "Required field Dolibarr min", "level": "warning", "detail": "V19 -> V24", "reason": "Dolibarr versions must use the format x.y.z (x.y.* is allowed, dev is not allowed).", "evidence": [{"field": "dolmin", "value": "V19"}, {"field": "dolmax", "value": "V24"}]},
		{"id": "F06", "label": "Consistent Dolibarr versions", "level": "ok", "detail": "V19 -> V24", "reason": ""},
		{"id": "F07", "label": "Consistent PHP versions", "level": "ok", "detail": "7.4 -> 8.4", "reason": ""},
		{"id": "F08", "label": "Recent Dolibarr compatibility", "level": "ok", "detail": "V24", "reason": ""},
		{"id": "F09", "label": "Required field How to contact support", "level": "ok", "detail": "support@example.com", "reason": ""},
		{"id": "F10", "label": "Required field Keywords", "level": "ok", "detail": "2 keywords", "reason": ""},
		{"id": "F12", "label": "Categories", "level": "ok", "detail": "2 categories", "reason": ""},
		{"id": "F13", "label": "Price filled in", "level": "ok", "detail": "0,00", "reason": ""},
		{"id": "F14", "label": "Validity duration", "level": "ok", "detail": "Lifetime access (minimum: 365 days)", "reason": ""},
		{"id": "F15", "label": "Seller linked", "level": "ok", "detail": "1 seller", "reason": ""},
		{"id": "F16", "label": "Seller email", "level": "ok", "detail": "", "reason": ""},
		{"id": "F17", "label": "Demo site", "level": "warning", "detail": "No demo link", "reason": "A link to a demo site is strongly recommended."},
		{"id": "F18", "label": "Allowed external links", "level": "ok", "detail": "3 links", "reason": ""},
		{"id": "F19", "label": "Forbidden external links", "level": "ok", "detail": "", "reason": ""},
		{"id": "F20", "label": "Quality logos and claims", "level": "manual", "detail": "1 logo in description", "reason": "Only the Preferred Partner logo and recognized certification logos are allowed.", "evidence": [{"field": "description", "lang": "en_US", "excerpt": "<img src=\"certified.png\">"}]},
		{"id": "F21", "label": "Unique label", "level": "ok", "detail": "", "reason": ""},
		{"id": "F22", "label": "Declared copy or fork", "level": "na", "detail": "", "reason": ""},
		{"id": "F23", "label": "Critical law violation", "level": "ok", "detail": "", "reason": ""},
		{"id": "F24", "label": "No virtual service module", "level": "ok", "detail": "", "reason": ""},
		{"id": "F25", "label": "Quota of new modules on 30 days", "level": "ok", "detail": "1 new module submitted by the seller in the last 30 days (quota: 5)", "reason": ""},
		{"id": "F26", "label": "Quota of pending modules", "level": "ok", "detail": "1 module submitted by the seller waiting for approval (quota: 5)", "reason": ""},
		{"id": "F99", "label": "Other", "level": "ok", "detail": "No other anomaly", "reason": ""}
	]
}
```


## 2. Images

| # | Check | Criterion | Severity | Verif. | Source |
|---|-------|-----------|----------|--------|--------|
| I01 | At least one image | At least one image (logo or screenshot) attached to the module. Only files in a format recognized by Dolibarr are counted (`image_format_supported()`: gif, jpg, jpeg, png, bmp, webp, xpm, xbm, avif; svg only if `MAIN_ALLOW_SVG_FILES_AS_IMAGES` is enabled). | Blocking | Auto | ToU S3-A, `CheckImage` |
| I02 | Screenshot of the feature | At least one screenshot of the feature provided by the module. Recommended: a cover image and several screenshots. | Blocking | Manual | ToU S3-A |
| I03 | Logos and claims in images | The rules of F20 also apply to images: only the *Preferred Partner* logo by default, recognized certification logos case by case, no superlative or unverifiable claim. | Warning | AI | ToU S3-E |
| I04 | Use of the Dolibarr / DoliStore brand | Compliance with the rules for using the Dolibarr / DoliStore name and brand. | Blocking | AI | ToU S3-B, S3-D |
| I05 | Readability of the cover text | On the cover image, no text with a character height lower than 5% of the image height except if cover image is a screenshot (e.g. 32 px minimum for an image 630 px high). | Blocking | AI | DoliStore internal rule |
| I06 | No price or promotion in images | No image, including the cover image, may mention a price or a promotion. | Blocking | AI | DoliStore internal rule |
| I99 | Other | Any other anomaly noticed on the images that is not covered by the rules above. One `evidence` item per anomaly, with its `level` and, for a warning, its `penalty`: 1 (minor) to 5 (serious) points removed from the score according to its gravity. | Blocking / Warning | AI / Manual | DoliStore internal rule |

The current rules set no constraint on the size, the dimensions or the maximum number of images.

### JSON response

```json
{
	"section": "images",
	"module": {"ref": "mymodule", "version": "1.3.6"},
	"date": "2026-12-02T10:00:00Z",
	"status": "warning",
	"publishable": true,
	"summary": {"ok": 5, "warning": 0, "error": 0, "manual": 1, "na": 0},
	"data": {
		"images": [
			{"name": "mymodule_cover.png", "type": "cover", "format": "png", "size": 184320, "width": 1200, "height": 630, "min_text_height": 48},
			{"name": "screenshot_setup.png", "type": "screenshot", "format": "png", "size": 95232, "width": 1280, "height": 800},
			{"name": "screenshot_list.png", "type": "screenshot", "format": "png", "size": 101376, "width": 1280, "height": 800},
			{"name": "screenshot_card.png", "type": "screenshot", "format": "png", "size": 99328, "width": 1280, "height": 800},
			{"name": "screenshot_pdf.jpg", "type": "screenshot", "format": "jpg", "size": 143360, "width": 1280, "height": 800},
			{"name": "logo.png", "type": "logo", "format": "png", "size": 8192, "width": 128, "height": 128}
		],
		"ignored_files": []
	},
	"checks": [
		{"id": "I01", "label": "At least one image", "level": "ok", "detail": "6 image(s)", "reason": ""},
		{"id": "I02", "label": "Screenshot of the feature", "level": "ok", "detail": "1 cover, 4 screenshots", "reason": ""},
		{"id": "I03", "label": "Quality logos and claims in images", "level": "manual", "detail": "1 badge detected", "reason": "Only the Preferred Partner logo and recognized certification logos are allowed.", "evidence": [{"file": "mymodule_cover.png", "excerpt": "Badge \"Best module\" in the top right corner"}]},
		{"id": "I04", "label": "Dolibarr and DoliStore brand usage", "level": "ok", "detail": "", "reason": ""},
		{"id": "I05", "label": "Cover text readability", "level": "ok", "detail": "Smallest text: 48 px (7.6% of 630 px)", "reason": ""},
		{"id": "I99", "label": "Other", "level": "ok", "detail": "No other anomaly", "reason": ""}
	]
}
```


## 3. Code

A theme package (zip file named `theme_mytheme-VERSION.zip`, see rule C02) is accepted like a module package, but the rules C03 to C09 do not apply to it: they are marked `na` by the AI checks and ignored by the automatic and manual checks.

### 3.1 Package (zip file)

| # | Check | Criterion | Severity | Verif. | Source |
|---|-------|-----------|----------|--------|--------|
| C02 | Name of the zip file | `module_mymodule-VERSION.zip`, where VERSION is `x`, `x.y` or `x.y.z`. For a theme: `theme_mytheme-VERSION.zip` (e.g. `theme_cupertino-1.0.zip`), with the same VERSION format. For a module of another software: `moduleothersoftware_mymodule-VERSION.zip` (e.g. `moduleprestashop_mymodule-1.0.zip`). Android apps, PDF and ODx documents may have any name, with an extension matching the file type. | Blocking | AI | Wiki *Name of package file* |
| C03 | Root of the zip | The root of the zip contains the directory of the module itself (`mymodule/`). Not applicable to a theme package (zip file named `theme_...`): use the level `na`. | Blocking | AI | Wiki §1 |
| C04 | Deployment | The module must be installable with *Home > Setup > Modules > Deploy an external module*. Otherwise it is refused. Not applicable to a theme package (zip file named `theme_...`). | Blocking | Manual | Wiki *Publishing to DoliStore* |
| C05 | Metapackage | A metapackage contains a `metapackage.conf` file at its root, listing one module per line, starting with the name of the metapackage (lines starting with `#` are comments). Online deployment is possible from Dolibarr v11. Not applicable to a theme package (zip file named `theme_...`): use the level `na`. | Blocking | AI | Wiki *MetaPackages* |

### 3.2 Structure and descriptor

| # | Check | Criterion | Severity | Verif. | Source |
|---|-------|-----------|----------|--------|--------|
| C06 | Directory tree | Structure compliant with `htdocs/modulebuilder/template`: descriptor in `core/modules/modMyModule.class.php`, triggers in `core/triggers/`, widgets in `core/boxes/`, templates in `core/tpl/`, `tpl/` or `templates/`, setup pages in `admin/`, classes in `class/`, then `ajax/`, `css/`, `js/`, `img/`, `lib/`, `public/` (public pages, reachable without login), `sql/` (tables and indexes), `scripts/`, `stats/`, `doc/` or `docs/` (documentation and license), `langs/xx_XX/`, `test/`, `theme/mytheme/` (only if the module provides its own theme), `build/` (packaging scripts). A module only needs the directories it uses: a missing directory is not an anomaly and must not be reported. The rule fails only if the root of the module or its `core/` directory contains a directory that is not in this list. Not applicable to a theme package (zip file named `theme_...`): use the level `na`. | Warning | AI | Wiki §1 |
| C07 | Command line scripts | The PHP scripts of `scripts/` start with `#!/usr/bin/env php`. Not applicable to a theme package (zip file named `theme_...`): use the level `na`. | Warning | AI | Wiki §1 |
| C08 | Module ID | The ID (number) of the module is between 100000 and 499999, and is taken from the range reserved by the author on the wiki page [List of modules id](https://wiki.dolibarr.org/index.php?title=List_of_modules_id). Not applicable to a theme package (zip file named `theme_...`), which contains no module descriptor. | Blocking | Auto | Wiki *ID of module* |

### 3.3 Coding rules

| # | Check | Criterion | Severity | Verif. | Source |
|---|-------|-----------|----------|--------|--------|
| C09 | Custom directory | The module works in `htdocs/custom/mymodule` (default) as well as in `htdocs/mymodule`. The loading of `main.inc.php` reuses the `$res` block of the examples of `htdocs/modulebuilder/`. Command line scripts may use `master.inc.php`. Not applicable to a theme package (zip file named `theme_...`): use the level `na`. | Blocking | AI | Wiki §2 |
| C10 | Inclusion of PHP files | Core files: `require_once DOL_DOCUMENT_ROOT.'/path'` or `include_once DOL_DOCUMENT_ROOT.'/path'`. Files of the module: relative path or `__DIR__.'/../...'` or `dol_include_once('/module/...')`. Files of another external module: `dol_include_once('/othermodule/...')`. Report an include path as invalid only after verifying that the exact target file is absent from the declared Dolibarr version; do not infer invalidity from a similarly named directory. For WebPortal in Dolibarr 24.x, PHP classes and controllers are under DOL_DOCUMENT_ROOT.'/webportal/', while DOL_DOCUMENT_ROOT.'/public/webportal/' contains public entry points, templates, assets and some libraries. In particular, DOL_DOCUMENT_ROOT.'/webportal/controllers/orderlist.controller.class.php' and DOL_DOCUMENT_ROOT.'/webportal/class/html.formwebportal.class.php' are valid and must not be rewritten with /public/. | Warning | AI | Wiki §3 |
| C11 | Links to core objects | Links to standard objects (invoice, order, bank account...) use the `getNomUrl()` method of the class of the object. | Warning | AI | Wiki §4 |
| C12 | No writing in the program tree | No writing under `DOL_DOCUMENT_ROOT`, including temporary files. Write only into `documents` (`DOL_DATA_ROOT`) or, for temporary files, into the system temporary directory returned by `sys_get_temp_dir()`. | Blocking | AI | Wiki §5 |
| C13 | No core modification | The module does not modify or overwrite any file of the standard Dolibarr distribution. A need for a core change (hook, trigger, optional parameter...) must be proposed to the core team, preferably on the `develop` branch on GitHub. | Blocking | AI | Wiki §6 |
| C14 | External communications | Allowed only for the features of the module itself (synchronization, notification...) or to collect statistics for the author, provided that an option allows to disable them. The contacted servers must not use a domain name that breaks the rules for using the Dolibarr brand. | Blocking | AI | Wiki §7 |
| C15 | Code quality | Compliance with the [Dolibarr language and development rules](https://wiki.dolibarr.org/index.php/Language_and_development_rules). | Warning | AI | Wiki §8 |
| C16 | Language files | If the module is available in a language other than English, `langs/en_US/mymodule.lang` must exist. The English file is complete: no key present in another language may be missing in English. | Warning | AI | Wiki §9 |
| C17 | Legal compliance | The features do not break the law of the country of sale nor European law, GDPR included. | Blocking | AI | Wiki §10 |
| C18 | Code license | License declared in the package: license file (e.g. `COPYING`, `LICENSE` or in `docs/`) and/or headers of the PHP files. License approved by the OSI, and compatible with GPL v3+ as soon as the module uses code, functions or methods of Dolibarr (except the API). Without any stated license: refused. License not approved by the OSI or not compatible with GPL v3+: refused. | Blocking | AI | ToU S1, Wiki §1, §11 |
| C19 | Copyright of the original authors | If the module reuses the code of another module, the copyright notices of the original authors must not be removed (serious GPL violation, leading to the deactivation of the module, and of the account in case of repeat offence). | Blocking | Manual | ToU S4 |
| C20 | Too similar or conflicting module | For the same Dolibarr version, a module whose code is more than 50% identical to another one, or that conflicts with it (same file names, triggers, hooks or tables), may be refused or disabled. | Blocking | Manual | ToU S4 |
| C21 | Quick check of absence of critical security vulnerabilities | Quick review of the code (not a full audit) to detect obvious critical vulnerabilities: SQL injection (user input put into SQL without `$db->escape()` or a cast to `(int)`/`(float)`), XSS (user input printed without escaping), pages or ajax endpoints reachable without login or without permission check (no `restrictedArea()`, `$user->hasRight()` or `accessforbidden()`, unless the page is explicitly public), data modified without CSRF token (`newToken()`), code or command execution from user input (`eval()`, `exec()`, `system()`, `shell_exec()`, `passthru()`, `unserialize()`, `include` of a user-provided path), file upload or file access without control of the name and path (`dol_sanitizeFileName()`, path traversal with `../`), backdoor, hardcoded credentials or obfuscated code (e.g. `eval(base64_decode(...))`). A critical vulnerability leads to the refusal of the module. Do not flag `$_SERVER['PHP_SELF']` printed without additional HTML escaping into `href`, `src`, `action` or other HTML attributes: the Dolibarr firewall initialized in `main.inc.php` sanitizes it before module code runs. | Blocking | AI | DoliStore internal rule, Wiki §8 |
| C22 | No license number requirement | A license number (license key, activation code, subscription key...) must not be required for the use or the update of the module, unless a legal obligation makes it unavoidable. Any mechanism that blocks or limits the features of the module, or the access to its updates, until a license number is provided is forbidden. | Blocking | AI | DoliStore internal rule |
| C99 | Other | Any other anomaly noticed on the package or the code that is not covered by the rules above. One `evidence` item per anomaly, with its `level` and, for a warning, its `penalty`: 1 (minor) to 5 (serious) points removed from the score according to its gravity. Include-path anomalies covered by C10 must be reported under C10, not C99. If the target Dolibarr tree is unavailable, use level manual for an unverified include path. Never propose a replacement path unless the exact replacement file exists in the declared target version. | Blocking / Warning | AI / Manual | DoliStore internal rule |

### Known false positives for rule C21

The following patterns are known false positives of the C21 quick security check. They must not be reported as critical vulnerabilities:

- **`backtopage` (and other parameters matching `/^backto/i` or `/^urlfrom/i`: `backtopageforcancel`, `backtopagejs`, `backtolist`, `backtourl`, `urlfrom`...) printed into an `href` or `src` attribute without additional HTML escaping.** When the parameter is read with `GETPOST('backtopage', 'alpha')` (or `alphanohtml`, the default check), the value goes through two layers of sanitization: the `alpha`/`alphanohtml` filter of `sanitizeVal()` (removes HTML tags, `"` and its entity variants `&#34;`/`&#x22;`/`&quot;`, `../` and `..\`, `&#38`, `&#47`, `&#92`...) and a specific filter applied to any parameter whose name matches `/^backto/i` or `/^urlfrom/i` (removes `\` replaced by `/`, `:`, `;`, `@`, spaces, tabs, `javascript`, `vbscript`, `&colon`, `&#`, `%` before `?`, and external URL schemas `xxx://`). The combination makes XSS and open redirect via this parameter impossible. This is the standard pattern used throughout Dolibarr core admin pages (e.g. `htdocs/admin/website.php`, `htdocs/admin/webhook.php`, `htdocs/admin/hrm.php`): `$backtopage = GETPOST('backtopage', 'alpha');` then `$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php').'">...';`. Do not flag this pattern. Note: reading the parameter without `GETPOST` (e.g. directly from `$_GET`/`$_POST`) or with the `none` check remains a valid finding.
- **`$_SERVER['PHP_SELF']` printed without HTML escaping.** The Dolibarr firewall (initialized in `main.inc.php`) already sanitizes `$_SERVER['PHP_SELF']` automatically before any module code runs. The value is cleaned from dangerous characters (HTML tags, quotes, `javascript:`, etc.), so printing it directly into `href`, `src`, `action` or any HTML attribute does not require additional escaping. Do not flag this pattern.

### JSON response

```json
{
	"section": "code",
	"module": {"ref": "mymodule", "version": "1.3.6"},
	"date": "2026-12-02T10:00:00Z",
	"status": "error",
	"publishable": false,
	"summary": {"ok": 18, "warning": 1, "error": 1, "manual": 1, "na": 1},
	"data": {
		"zip": {"name": "module_mymodule-1.3.6.zip", "size": 1048576, "root_dirs": ["mymodule"]},
		"descriptor": {"file": "mymodule/core/modules/modMyModule.class.php", "numero": 104200, "version": "1.3.6", "need_dolibarr_version": [19, 0], "phpmin": [7, 4]},
		"metapackage": false,
		"langs": ["en_US", "fr_FR", "de_DE"],
		"license": {"spdx": "GPL-3.0-or-later", "file": "mymodule/COPYING", "osi_approved": true, "gpl3_compatible": true},
		"external_hosts": ["api.example.com"]
	},
	"checks": [
		{"id": "C02", "label": "Zip file name", "level": "ok", "detail": "module_mymodule-1.3.6.zip", "reason": ""},
		{"id": "C03", "label": "Zip root directory", "level": "ok", "detail": "mymodule/", "reason": ""},
		{"id": "C04", "label": "Deployment with the external module deployer", "level": "ok", "detail": "", "reason": ""},
		{"id": "C05", "label": "Metapackage", "level": "na", "detail": "Not a metapackage", "reason": ""},
		{"id": "C06", "label": "Directory structure", "level": "ok", "detail": "", "reason": ""},
		{"id": "C07", "label": "Command line scripts", "level": "ok", "detail": "2 scripts", "reason": ""},
		{"id": "C08", "label": "Module ID", "level": "ok", "detail": "104200", "reason": ""},
		{"id": "C09", "label": "Custom directory", "level": "ok", "detail": "", "reason": ""},
		{"id": "C10", "label": "Inclusion of PHP files", "level": "ok", "detail": "", "reason": ""},
		{"id": "C11", "label": "Links to core objects", "level": "ok", "detail": "", "reason": ""},
		{"id": "C12", "label": "No writing in program tree", "level": "error", "detail": "1 occurrence", "reason": "The module writes into DOL_DOCUMENT_ROOT. Files must be written into DOL_DATA_ROOT. Temporary files may also be written into the directory returned by sys_get_temp_dir().", "evidence": [{"file": "mymodule/class/myobject.class.php", "line": 412, "excerpt": "file_put_contents(DOL_DOCUMENT_ROOT.'/custom/mymodule/tmp/export.csv', $content);"}]},
		{"id": "C13", "label": "No core file modification", "level": "ok", "detail": "", "reason": ""},
		{"id": "C14", "label": "External communications", "level": "ok", "detail": "api.example.com", "reason": ""},
		{"id": "C15", "label": "Code quality", "level": "ok", "detail": "", "reason": ""},
		{"id": "C16", "label": "Language files", "level": "warning", "detail": "2 keys missing in en_US", "reason": "Some language keys exist in other languages but not in langs/en_US/mymodule.lang.", "evidence": [{"file": "mymodule/langs/fr_FR/mymodule.lang", "line": 18, "excerpt": "MyModuleExportDone"}, {"file": "mymodule/langs/fr_FR/mymodule.lang", "line": 19, "excerpt": "MyModuleExportFailed"}]},
		{"id": "C17", "label": "Legal compliance", "level": "manual", "detail": "Personal data stored", "reason": "Please check the GDPR compliance of the storage of personal data.", "evidence": [{"file": "mymodule/sql/llx_mymodule_myobject.sql", "line": 7, "excerpt": "birth_date date"}]},
		{"id": "C18", "label": "Code license", "level": "ok", "detail": "GPL-3.0-or-later", "reason": "", "evidence": [{"file": "mymodule/COPYING", "excerpt": "GNU GENERAL PUBLIC LICENSE Version 3"}]},
		{"id": "C19", "label": "Original copyright notices", "level": "ok", "detail": "", "reason": ""},
		{"id": "C20", "label": "Similar or conflicting module", "level": "ok", "detail": "No similar module found", "reason": ""},
		{"id": "C21", "label": "Critical security vulnerabilities", "level": "ok", "detail": "No critical vulnerability found by the quick check", "reason": ""},
		{"id": "C22", "label": "No license number requirement", "level": "ok", "detail": "", "reason": ""},
		{"id": "C99", "label": "Other", "level": "ok", "detail": "No other anomaly", "reason": ""}
	]
}
```
