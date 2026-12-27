<?php

declare(strict_types=1);

/*
 * Claude-Bundle: Contao als MCP-Server für Claude — lauffähig unter
 * Contao 4.13 und Contao 5.7.
 *
 * @license LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoClaudeBundle\Tests\Write;

use PHPUnit\Framework\TestCase;
use Schachbulle\ContaoClaudeBundle\Write\ProductTable;

/**
 * Prüft die Regeln für Isotope-Produkte (Issue #3).
 */
class ProductTableTest extends TestCase
{
	/**
	 * Nur tl_iso_product und nur der Isotope-Treiber werden zugelassen; andere Tabellen nicht.
	 */
	public function testDriverIsAllowedOnlyForProducts(): void
	{
		$this->assertTrue(ProductTable::allowsDriver('tl_iso_product', 'ProductData'));
		$this->assertTrue(ProductTable::allowsDriver('tl_iso_product', 'DC_ProductData'));
		$this->assertFalse(ProductTable::allowsDriver('tl_news', 'ProductData'));
		$this->assertFalse(ProductTable::allowsDriver('tl_iso_product', 'File'));
	}

	/**
	 * Anlegen und Löschen bleiben bei Produkten gesperrt, Ändern nicht.
	 */
	public function testOnlyUpdateIsAllowedForProducts(): void
	{
		$this->assertTrue(ProductTable::allowsOperation('tl_iso_product', 'update'));
		$this->assertFalse(ProductTable::allowsOperation('tl_iso_product', 'create'));
		$this->assertFalse(ProductTable::allowsOperation('tl_iso_product', 'delete'));
		$this->assertTrue(ProductTable::allowsOperation('tl_news', 'create'));
	}

	/**
	 * Varianten (pid > 0) und Sprachdatensätze (language gesetzt) sind gesperrt.
	 */
	public function testVariantsAndLanguageRecordsAreRefused(): void
	{
		$this->assertTrue(ProductTable::allowsRow('tl_iso_product', array('id' => 3182, 'pid' => 0, 'language' => '')));
		$this->assertFalse(ProductTable::allowsRow('tl_iso_product', array('id' => 4000, 'pid' => 3182, 'language' => '')));
		$this->assertFalse(ProductTable::allowsRow('tl_iso_product', array('id' => 3183, 'pid' => 3182, 'language' => 'en')));
		$this->assertFalse(ProductTable::allowsRow('tl_iso_product', array('id' => 3183, 'pid' => 0, 'language' => 'en')));
	}

	/**
	 * Bei Produkten sind nur Textfelder und Meta-Felder erlaubt, andere Tabellen unberührt.
	 */
	public function testOnlyTextAndMetaFieldsAreWritableForProducts(): void
	{
		foreach (array('name', 'teaser', 'description', 'meta_title', 'meta_description', 'meta_keywords') as $field) {
			$this->assertTrue(ProductTable::allowsField('tl_iso_product', $field), $field);
		}

		$this->assertFalse(ProductTable::allowsField('tl_iso_product', 'published'));
		$this->assertFalse(ProductTable::allowsField('tl_iso_product', 'price'));
		$this->assertFalse(ProductTable::allowsField('tl_iso_product', 'type'));
		$this->assertTrue(ProductTable::allowsField('tl_news', 'price'));
	}
}
