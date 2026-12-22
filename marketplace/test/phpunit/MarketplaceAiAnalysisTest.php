<?php
/* Copyright (C) 2026 Laurent Destailleur <eldy@users.sourceforge.net>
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
 * or see https://www.gnu.org/
 */

/**
 *      \file       test/phpunit/MarketplaceAiAnalysisTest.php
 *		\ingroup    test
 *      \brief      PHPUnit test of the functions of the AI control of the modules that do not need a database
 *		\remarks	To run this script as CLI:  phpunit filename.php
 */

require_once __DIR__.'/../../class/marketplaceaianalysis.class.php';

use PHPUnit\Framework\TestCase;


/**
 * Class for PHPUnit tests
 *
 * @backupGlobals disabled
 * @backupStaticAttributes enabled
 * @remarks	backupGlobals must be disabled to have db,conf,user and lang not erased.
 */
class MarketplaceAiAnalysisTest extends TestCase
{
	/**
	 * Return a set of rules for the tests of the score
	 *
	 * @return array<string,array{label:string,criterion:string,severity:string,verif:string}>
	 */
	private function getTestRules()
	{
		return array(
			'B01' => array('label' => 'Blocking rule 1', 'criterion' => '', 'severity' => 'Blocking', 'verif' => 'AI'),
			'B02' => array('label' => 'Blocking rule 2', 'criterion' => '', 'severity' => 'Blocking', 'verif' => 'AI'),
			'W01' => array('label' => 'Warning rule 1', 'criterion' => '', 'severity' => 'Warning', 'verif' => 'AI'),
			'W02' => array('label' => 'Warning rule 2', 'criterion' => '', 'severity' => 'Warning', 'verif' => 'AI'),
			'X99' => array('label' => 'Other', 'criterion' => '', 'severity' => 'Blocking / Warning', 'verif' => 'AI / Manual'),
		);
	}

	/**
	 * Return checks with the given levels
	 *
	 * @param	array<string,string>	$levels		Level for each rule ID
	 * @return	array<string,array{level:string}>
	 */
	private function getTestChecks($levels)
	{
		$checks = array();
		foreach ($levels as $id => $level) {
			$checks[$id] = array('level' => $level);
		}
		return $checks;
	}

	/**
	 * Test the reading of the rules of the file doc/dolistore_rules.md
	 *
	 * @return	void
	 */
	public function testParseRulesFile()
	{
		$file = __DIR__.'/../../doc/dolistore_rules.md';

		$rules = MarketplaceAiAnalysis::parseRulesFile($file, 'AI');
		$this->assertNotEmpty($rules);
		// Rules with Verif. = AI, and rules "Other" with Verif. = "AI / Manual"
		$this->assertArrayHasKey('F02', $rules);
		$this->assertArrayHasKey('C21', $rules);
		$this->assertArrayHasKey('C99', $rules);
		// Rules with Verif. = Auto or Manual are excluded
		$this->assertArrayNotHasKey('F01', $rules);
		$this->assertArrayNotHasKey('C04', $rules);
		foreach ($rules as $id => $rule) {
			$this->assertMatchesRegularExpression('/AI/', $rule['verif'], 'Bad verif for rule '.$id);
			$this->assertMatchesRegularExpression('/^(Blocking|Warning|Blocking \/ Warning)$/', $rule['severity'], 'Bad severity for rule '.$id);
			$this->assertNotEmpty($rule['label']);
			$this->assertNotEmpty($rule['criterion']);
		}
		$this->assertEquals('Blocking', $rules['C12']['severity']);
		$this->assertEquals('Warning', $rules['C15']['severity']);

		$rules = MarketplaceAiAnalysis::parseRulesFile($file, 'Auto');
		$this->assertArrayHasKey('F01', $rules);
		$this->assertArrayNotHasKey('F02', $rules);

		$rules = MarketplaceAiAnalysis::parseRulesFile(__DIR__.'/filenotfound.md', 'AI');
		$this->assertSame(array(), $rules);
	}

	/**
	 * Test the computation of the score
	 *
	 * @return	void
	 */
	public function testComputeScore()
	{
		$rules = $this->getTestRules();

		// All ok, or not applicable, or not concluded: no penalty
		$res = MarketplaceAiAnalysis::computeScore($rules, $this->getTestChecks(array('B01' => 'ok', 'B02' => 'na', 'W01' => 'ok', 'W02' => 'manual', 'X99' => 'ok')));
		$this->assertSame(100.0, $res['score']);
		$this->assertSame(array('W02'), $res['manual']);

		// A rule without answer is not concluded
		$res = MarketplaceAiAnalysis::computeScore($rules, array());
		$this->assertSame(100.0, $res['score']);
		$this->assertCount(5, $res['manual']);

		// Each failed warning rule removes 5 points, whatever the level returned
		$res = MarketplaceAiAnalysis::computeScore($rules, $this->getTestChecks(array('B01' => 'ok', 'B02' => 'ok', 'W01' => 'warning', 'W02' => 'error', 'X99' => 'ok')));
		$this->assertSame(90.0, $res['score']);
		$this->assertSame(array('W01', 'W02'), $res['warning']);

		// Each failed blocking rule divides the score by 2, whatever the level returned
		$res = MarketplaceAiAnalysis::computeScore($rules, $this->getTestChecks(array('B01' => 'error', 'B02' => 'warning', 'W01' => 'ok', 'W02' => 'ok', 'X99' => 'ok')));
		$this->assertSame(25.0, $res['score']);
		$this->assertSame(array('B01', 'B02'), $res['blocking']);

		// Rule "Blocking / Warning": the level decides
		$res = MarketplaceAiAnalysis::computeScore($rules, $this->getTestChecks(array('X99' => 'warning')));
		$this->assertSame(array('X99'), $res['warning']);
		$res = MarketplaceAiAnalysis::computeScore($rules, $this->getTestChecks(array('X99' => 'error')));
		$this->assertSame(array('X99'), $res['blocking']);

		// Warnings are removed first, then the score is divided: (100 - 2 * 5) / 2 = 45, and without rounding: (100 - 3 * 5) / 4 = 21.25
		$res = MarketplaceAiAnalysis::computeScore($rules, $this->getTestChecks(array('B01' => 'error', 'B02' => 'ok', 'W01' => 'warning', 'W02' => 'warning', 'X99' => 'ok')));
		$this->assertSame(45.0, $res['score']);
		$res = MarketplaceAiAnalysis::computeScore($rules, $this->getTestChecks(array('B01' => 'error', 'B02' => 'error', 'W01' => 'warning', 'W02' => 'warning', 'X99' => 'warning')));
		$this->assertSame(21.25, $res['score']);

		// The score is never negative
		$manyrules = array();
		$manychecks = array();
		for ($i = 1; $i <= 30; $i++) {
			$manyrules['W'.$i] = array('label' => 'Warning '.$i, 'criterion' => '', 'severity' => 'Warning', 'verif' => 'AI');
			$manychecks['W'.$i] = array('level' => 'warning');
		}
		$res = MarketplaceAiAnalysis::computeScore($manyrules, $manychecks);
		$this->assertSame(0.0, $res['score']);
	}

	/**
	 * Test the points removed by anomaly for the rules Other F99, I99, C99... (1 to 5 points for each anomaly of level warning)
	 *
	 * @return	void
	 */
	public function testComputeScoreByAnomaly()
	{
		$rules = $this->getTestRules();
		$rules['C99'] = array('label' => 'Other', 'criterion' => '', 'severity' => 'Blocking / Warning', 'verif' => 'AI / Manual');

		// Warning: sum of the penalties of the anomalies, limited from 1 to 5 each, 5 if not given: 100 - (1 + 3 + 5 + 1 + 5) = 85
		$evidence = array(array('level' => 'warning', 'penalty' => 1), array('penalty' => '3'), array('penalty' => 9), array('penalty' => 0), array('excerpt' => 'no penalty'));
		$res = MarketplaceAiAnalysis::computeScore($rules, array('C99' => array('level' => 'warning', 'evidence' => $evidence)));
		$this->assertSame(85.0, $res['score']);
		$this->assertSame(array('C99' => 15), $res['points']);

		// Warning without anomaly detail: 5 points as for another warning rule, and other rules remove 5 points
		$res = MarketplaceAiAnalysis::computeScore($rules, array('C99' => array('level' => 'warning', 'evidence' => array()), 'W01' => array('level' => 'warning')));
		$this->assertSame(90.0, $res['score']);
		$this->assertSame(array('W01' => 5, 'C99' => 5), $res['points']);

		// Error: divided by 2, and only the anomalies explicitly at level warning remove points: (100 - 2) / 2 = 49
		$evidence = array(array('level' => 'error', 'penalty' => 5), array('excerpt' => 'no level'), array('level' => 'warning', 'penalty' => 2));
		$res = MarketplaceAiAnalysis::computeScore($rules, array('C99' => array('level' => 'error', 'evidence' => $evidence)));
		$this->assertSame(49.0, $res['score']);
		$this->assertSame(array('C99'), $res['blocking']);
		$this->assertSame(array('C99' => 2), $res['points']);

		// All the rules Other (ID ending with 99) remove points by anomaly, the other rules remove 5 points once
		$res = MarketplaceAiAnalysis::computeScore($rules, array('X99' => array('level' => 'warning', 'evidence' => array(array('penalty' => 1), array('penalty' => 1)))));
		$this->assertSame(98.0, $res['score']);
		$this->assertTrue(MarketplaceAiAnalysis::hasPenaltyByAnomaly('F99'));
		$this->assertTrue(MarketplaceAiAnalysis::hasPenaltyByAnomaly('I99'));
		$this->assertTrue(MarketplaceAiAnalysis::hasPenaltyByAnomaly('C99'));
		$this->assertFalse(MarketplaceAiAnalysis::hasPenaltyByAnomaly('C21'));
		$this->assertFalse(MarketplaceAiAnalysis::hasPenaltyByAnomaly('C199'));
	}

	/**
	 * Test the extraction of the JSON of the answer of the AI
	 *
	 * @return	void
	 */
	public function testExtractJson()
	{
		$this->assertSame(array('checks' => array()), MarketplaceAiAnalysis::extractJson('{"checks": []}'));
		$this->assertSame(array('a' => 1), MarketplaceAiAnalysis::extractJson("```json\n{\"a\": 1}\n```"));
		$this->assertSame(array('a' => 1), MarketplaceAiAnalysis::extractJson("Here is the result: {\"a\": 1} Bye"));
		$this->assertNull(MarketplaceAiAnalysis::extractJson('No JSON here'));
		$this->assertNull(MarketplaceAiAnalysis::extractJson('{bad json}'));
	}

	/**
	 * Test the priority of the files of a package
	 *
	 * @return	void
	 */
	public function testGetFilePriority()
	{
		$this->assertSame(1, MarketplaceAiAnalysis::getFilePriority('mymodule/COPYING'));
		$this->assertSame(1, MarketplaceAiAnalysis::getFilePriority('metapackage.conf'));
		$this->assertSame(2, MarketplaceAiAnalysis::getFilePriority('mymodule/core/modules/modMyModule.class.php'));
		$this->assertSame(3, MarketplaceAiAnalysis::getFilePriority('mymodule/class/myobject.class.php'));
		$this->assertSame(4, MarketplaceAiAnalysis::getFilePriority('mymodule/sql/llx_mymodule.sql'));
		$this->assertSame(5, MarketplaceAiAnalysis::getFilePriority('mymodule/langs/en_US/mymodule.lang'));
		$this->assertSame(6, MarketplaceAiAnalysis::getFilePriority('mymodule/vendor/lib/file.php'));
		$this->assertSame(0, MarketplaceAiAnalysis::getFilePriority('mymodule/js/lib.min.js'));
		$this->assertSame(0, MarketplaceAiAnalysis::getFilePriority('mymodule/img/logo.png'));
	}

	/**
	 * Test the HTML formatting of a check line of the report: rule code in bold and dynamic values escaped
	 *
	 * @return	void
	 */
	public function testFormatCheckHtml()
	{
		if (!function_exists('dol_escape_htmltag')) {
			$this->markTestSkipped('The Dolibarr functions.lib.php is required to test the HTML report format');
		}

		$analysis = new MarketplaceAiAnalysis(null);
		$method = new ReflectionMethod('MarketplaceAiAnalysis', 'formatCheck');
		if (PHP_VERSION_ID < 80100) {
			$method->setAccessible(true); // No effect since PHP 8.1 (and deprecated since PHP 8.5)
		}

		$check = array(
			'id' => 'C12',
			'label' => 'Label with <b>html</b>',
			'level' => 'error',
			'detail' => 'Detail <script>alert(1)</script>',
			'reason' => 'Reason with <tags>',
			'evidence' => array(
				array('file' => 'mymodule/file.php', 'line' => 42, 'excerpt' => 'echo "<script>";'),
			),
		);
		$html = $method->invoke($analysis, $check, 0);

		// The rule code (a letter followed by digits) is shown in bold
		$this->assertStringContainsString('- <b>C12</b> ', $html);
		// The dynamic values (label, detail, reason, evidence) are escaped: no raw tag can come from the AI or the seller
		$this->assertStringContainsString('Label with &lt;b&gt;html&lt;/b&gt;', $html);
		$this->assertStringContainsString('&lt;script&gt;', $html);
		$this->assertStringNotContainsString('<script>', $html);
		$this->assertStringNotContainsString('<tags>', $html);
		// The evidence is on a new line, indented
		$this->assertStringContainsString('<br>', $html);
		$this->assertStringContainsString('&nbsp;&nbsp;&nbsp;&nbsp;mymodule/file.php:42', $html);

		// A value that is not a rule code (no digit) is not shown in bold
		$check['id'] = 'UNKNOWN';
		$html = $method->invoke($analysis, $check, 0);
		$this->assertStringContainsString('- UNKNOWN ', $html);
		$this->assertStringNotContainsString('<b>UNKNOWN</b>', $html);
	}
}
