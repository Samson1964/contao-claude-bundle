<?php

declare(strict_types=1);

/*
 * Claude-Bundle: Contao als MCP-Server für Claude — lauffähig unter
 * Contao 4.13 und Contao 5.7.
 *
 * @license LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoClaudeBundle\Write;

/**
 * Regeln für Isotope-Produkte (tl_iso_product) beim Schreiben über Claude.
 *
 * Isotope bearbeitet tl_iso_product mit eigenem Treiber (DC_ProductData, eine
 * Unterklasse von DC_Table), dessen Palette erst im onload_callback je nach
 * Produkttyp entsteht. Das Bundle schreibt über seine eigene DC_Table-Ableitung
 * (WriteDataContainer), nicht über diesen Treiber. Deshalb gilt hier ein enger
 * Rahmen: nur Textfelder und Meta-Felder, nur bestehende Hauptprodukte, kein
 * Anlegen und kein Löschen. Varianten und Sprachdatensätze bleiben gesperrt.
 *
 * Die Feldnamen stammen aus dem Issue #3 und sind gegen eine Isotope-Installation
 * noch nicht geprüft; Felder, die es nicht gibt, weist die Feldprüfung ohnehin ab.
 */
final class ProductTable
{
	/** Tabelle der Isotope-Produkte */
	public const TABLE = 'tl_iso_product';

	/**
	 * Werte von dataContainer, unter denen Isotope seinen Treiber einträgt.
	 * Contao setzt davor „DC_“ und lädt die Klasse; der volle Klassenname
	 * wird ebenfalls erkannt.
	 *
	 * @var array<int, string>
	 */
	private const DRIVERS = array('ProductData', 'DC_ProductData', 'Isotope\\DC_ProductData');

	/**
	 * Felder, die Claude bei Produkten setzen darf.
	 *
	 * @var array<int, string>
	 */
	public const WRITABLE_FIELDS = array('name', 'teaser', 'description', 'meta_title', 'meta_description', 'meta_keywords');

	/**
	 * Prüft, ob die Tabelle die Isotope-Produkte ist.
	 *
	 * @param string $table Tabellenname
	 *
	 * @return bool true für tl_iso_product, sonst false
	 */
	public static function isProductTable(string $table): bool
	{
		return self::TABLE === $table;
	}

	/**
	 * Erlaubt den Treiber von Isotope für die Produkttabelle und sonst niemanden.
	 *
	 * Andere Treiber als DC_Table bleiben in RecordWriter abgelehnt. Ein Treiber
	 * wird nur für tl_iso_product zugelassen, nicht für andere Tabellen mit
	 * ähnlichem Treiber.
	 *
	 * @param string $table  Tabellenname
	 * @param string $driver Wert von config.dataContainer aus der DCA
	 *
	 * @return bool true, wenn dieser Treiber für die Tabelle erlaubt ist
	 */
	public static function allowsDriver(string $table, string $driver): bool
	{
		return self::isProductTable($table) && \in_array($driver, self::DRIVERS, true);
	}

	/**
	 * Erlaubt Anlegen und Löschen nur für andere Tabellen.
	 *
	 * Neue Produkte braucht es Produkttyp, Attribute und Preise; das lässt Claude
	 * nicht anlegen. Gelöscht werden Produkte nur im Backend.
	 *
	 * @param string $table     Tabellenname
	 * @param string $operation „create“, „update“ oder „delete“
	 *
	 * @return bool false für Anlegen und Löschen bei Produkten
	 */
	public static function allowsOperation(string $table, string $operation): bool
	{
		return !self::isProductTable($table) || 'update' === $operation;
	}

	/**
	 * Erlaubt einen Datensatz nur, wenn er ein Hauptprodukt in der Originalsprache ist.
	 *
	 * Varianten haben eine pid auf das Hauptprodukt und erben Felder; Sprachdatensätze
	 * haben language gesetzt. Beide würde das Schreiben unbemerkt verfälschen.
	 *
	 * @param string               $table Tabellenname
	 * @param array<string, mixed> $row   Die geladene Zeile
	 *
	 * @return bool true, wenn der Datensatz bearbeitet werden darf
	 */
	public static function allowsRow(string $table, array $row): bool
	{
		if (!self::isProductTable($table)) {
			return true;
		}

		return 0 === (int) ($row['pid'] ?? 0) && '' === (string) ($row['language'] ?? '');
	}

	/**
	 * Erlaubt ein Feld; bei Produkten nur die Texte und Meta-Felder.
	 *
	 * @param string $table Tabellenname
	 * @param string $field Feldname
	 *
	 * @return bool true, wenn das Feld gesetzt werden darf
	 */
	public static function allowsField(string $table, string $field): bool
	{
		return !self::isProductTable($table) || \in_array($field, self::WRITABLE_FIELDS, true);
	}
}
