<?php

declare(strict_types=1);

/*
 * Claude-Bundle: Contao als MCP-Server für Claude — lauffähig unter
 * Contao 4.13 und Contao 5.7.
 *
 * @license LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoClaudeBundle\Security;

use Contao\BackendUser;

/**
 * Setzt die gemeinsame Instanz von BackendUser auf den angemeldeten Benutzer.
 *
 * BackendUser::getInstance() liefert eine statische Instanz zurück, sobald
 * sie einmal gesetzt ist, und prüft das Token erst danach. Ruft irgendein
 * Code den Aufruf vor der Anmeldung des Schlüssels auf (etwa eine config.php
 * oder ein Hook beim Start), entsteht eine leere Instanz ohne Rechte, die für
 * die ganze Anfrage gilt. Dann schlagen Schreibzugriffe fehl, obwohl das
 * Token den Administrator trägt (Issue #4). Diese Klasse überschreibt die
 * Instanz deshalb beim Anmelden und leert sie beim Abmelden.
 *
 * Das Feld BackendUser::$objInstance ist in Contao 4.13 und 5.7 gleich
 * benannt und geschützt; es ist kein öffentlicher Setter vorhanden, deshalb
 * wird der Zugriff über eine an BackendUser gebundene Closure hergestellt.
 */
final class BackendUserInstance
{
	/**
	 * Setzt die gemeinsame Instanz auf den übergebenen Benutzer oder leert sie.
	 *
	 * Danach liefert BackendUser::getInstance() genau diesen Benutzer, auch
	 * wenn zuvor schon eine leere Instanz bestand. Mit null wird die Instanz
	 * wieder zurückgesetzt, sodass der nächste Aufruf das Token neu liest.
	 *
	 * @param BackendUser|null $user Der angemeldete Benutzer oder null zum Leeren
	 */
	public static function publish(?BackendUser $user): void
	{
		self::accessor()($user);
	}

	/**
	 * Leert die gemeinsame Instanz, damit kein Benutzer über die Anfrage hinaus bleibt.
	 *
	 * Entspricht publish(null). Der Aufruf gehört in die Abmeldung, damit
	 * ein langlebiger Prozess (etwa im Test) keinen Benutzer weiterreicht.
	 */
	public static function clear(): void
	{
		self::publish(null);
	}

	/**
	 * Liefert die Closure, die Zugriff auf das geschützte Feld $objInstance hat.
	 *
	 * Die Closure ist statisch und an die Klasse BackendUser gebunden; sie
	 * hat damit dieselben Rechte wie Contaos eigener Code. Der Zugriff wird
	 * im Test BackendUserInstanceTest geprüft, damit eine Änderung am
	 * Feldnamen in einer künftigen Contao-Fassung sofort auffällt.
	 *
	 * @return \Closure Setzt die gemeinsame Instanz; nimmt ein BackendUser|null entgegen
	 */
	private static function accessor(): \Closure
	{
		return \Closure::bind(
			static function (?BackendUser $user): void {
				BackendUser::$objInstance = $user;
			},
			null,
			BackendUser::class
		);
	}
}
