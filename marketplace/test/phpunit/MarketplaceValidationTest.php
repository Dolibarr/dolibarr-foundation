<?php

use PHPUnit\Framework\TestCase;

/**
 * Tests for the marketplace module ID validation helpers.
 */
class MarketplaceValidationTest extends TestCase
{
	/**
	 * Load the marketplace library when the Dolibarr test environment is available.
	 *
	 * @return void
	 */
	public static function setUpBeforeClass(): void
	{
		if (!defined('DOL_DOCUMENT_ROOT')) {
			self::markTestSkipped('DOL_DOCUMENT_ROOT is required to load marketplace.lib.php');
		}
		require_once __DIR__.'/../../lib/marketplace.lib.php';
	}

	/**
	 * Test the accepted module ID range and invalid values.
	 *
	 * @return void
	 */
	public function testModuleIdValidation()
	{
		foreach (array(100000, 100001, 123456, 499999, '100000', '499999') as $value) {
			$this->assertTrue(marketplaceModuleIdIsValid($value), 'Valid module ID rejected: '.$value);
		}
		foreach (array(0, 99999, 500000, '', 'abc', '100000.5', null, array()) as $value) {
			$this->assertFalse(marketplaceModuleIdIsValid($value), 'Invalid module ID accepted');
		}
	}

	/**
	 * Test reading the module ID from a descriptor without executing it.
	 *
	 * @return void
	 */
	public function testGetModuleIdFromZip()
	{
		if (!class_exists('ZipArchive')) {
			$this->markTestSkipped('ZipArchive is required for this test');
		}

		$zipFile = tempnam(sys_get_temp_dir(), 'marketplace-module-id-');
		if ($zipFile === false) {
			$this->fail('Unable to create a temporary zip file');
		}

		try {
			$zip = new ZipArchive();
			$this->assertTrue($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
			$zip->addFromString('htdocs/mymodule/core/modules/modMyModule.class.php', "<?php\n// \$this->numero = 999999;\n\$this->numero = 123456;\n");
			$zip->close();

			$this->assertSame(123456, marketplaceGetModuleIdFromZip($zipFile));
		} finally {
			dol_delete_file($zipFile, 0, 0, 1, null, false, 0, 1);
		}
	}

	/**
	 * Test packages without a readable module ID.
	 *
	 * @return void
	 */
	public function testGetModuleIdFromZipReturnsEmptyStringWhenMissing()
	{
		$this->assertSame('', marketplaceGetModuleIdFromZip(__DIR__.'/../hurl/fixtures/module_hurltest-1.0.0.zip'));
		$this->assertSame('', marketplaceGetModuleIdFromZip(__DIR__.'/filenotfound.zip'));
	}

	/**
	 * Test counting images with an external URL.
	 *
	 * @return void
	 */
	public function testCountExternalImages()
	{
		$html = '<p><img src="https://example.com/1.png"><img alt="Two" src=\'http://example.com/2.png\'><img src=//example.com/3.png><img src="HTTPS://example.com/4.png"></p>';
		$this->assertSame(4, marketplaceCountExternalImages($html));
	}

	/**
	 * Test that local images, embedded data and data-src attributes are not counted.
	 *
	 * @return void
	 */
	public function testCountExternalImagesIgnoresLocalAndEmbeddedImages()
	{
		$html = '<img src="/local.png"><img src="images/local.png"><img src="data:image/png;base64,AAAA"><img data-src="https://example.com/not-counted.png"><a href="https://example.com">A link, not an image</a>';
		$this->assertSame(0, marketplaceCountExternalImages($html));
	}
}
