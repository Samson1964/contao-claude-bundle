<?php

declare(strict_types=1);

/*
 * Claude-Bundle: Contao als MCP-Server für Claude — lauffähig unter
 * Contao 4.13 und Contao 5.7.
 *
 * @license LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoClaudeBundle\Tests\Security;

use Contao\BackendUser;
use PHPUnit\Framework\TestCase;
use Schachbulle\ContaoClaudeBundle\Security\BackendUserInstance;

/**
 * Prüft, dass BackendUserInstance die gemeinsame Instanz von BackendUser
 * setzt und leert (Regression zu Issue #4).
 *
 * Die Tests brauchen keinen Container: Solange die statische Instanz gesetzt
 * ist, liefert BackendUser::getInstance() sie ohne Zugriff auf das Token.
 */
class BackendUserInstanceTest extends TestCase
{
	/**
	 * Setzt die statische Instanz nach jedem Test auf ihren Ausgangszustand zurück.
	 */
	protected function tearDown(): void
	{
		$this->setSharedInstance(null);
	}

	/**
	 * Ein früher, leerer Aufruf von getInstance() darf den angemeldeten Benutzer nicht verdecken.
	 *
	 * Simuliert Issue #4: Vor der Anmeldung entsteht eine leere Instanz,
	 * danach setzt publish() den Benutzer; getInstance() muss ihn liefern.
	 */
	public function testPublishReplacesEarlyEmptyInstance(): void
	{
		// Eine leere Instanz wie von getInstance() ohne Token erzeugt: keine Daten, keine Rechte
		$empty = (new \ReflectionClass(BackendUser::class))->newInstanceWithoutConstructor();
		$this->setSharedInstance($empty);
		$this->assertSame($empty, BackendUser::getInstance());

		$admin = $this->newUser(2, true);
		BackendUserInstance::publish($admin);

		$this->assertSame($admin, BackendUser::getInstance());
		$this->assertTrue(BackendUser::getInstance()->isAdmin);
		$this->assertSame(2, (int) BackendUser::getInstance()->id);
	}

	/**
	 * Mit null wird die gemeinsame Instanz wieder geleert.
	 *
	 * So liest der nächste Aufruf nach der Abmeldung wieder das Token neu,
	 * statt einen alten Benutzer weiterzureichen.
	 */
	public function testClearEmptiesSharedInstance(): void
	{
		BackendUserInstance::publish($this->newUser(2, true));

		BackendUserInstance::clear();

		$this->assertNull($this->sharedInstance());
	}

	/**
	 * Erzeugt einen BackendUser ohne Konstruktor, nur mit den nötigen Daten.
	 *
	 * Der Konstruktor von Contao lädt Daten aus der Datenbank; für den Test
	 * genügen die Felder, die die Assertions lesen.
	 *
	 * @param int  $id    Benutzer-ID
	 * @param bool $admin Ob der Benutzer Administrator ist
	 *
	 * @return BackendUser Der Benutzer
	 */
	private function newUser(int $id, bool $admin): BackendUser
	{
		$user = (new \ReflectionClass(BackendUser::class))->newInstanceWithoutConstructor();

		$data = new \ReflectionProperty(\Contao\User::class, 'arrData');
		$data->setAccessible(true);
		$data->setValue($user, array('id' => $id, 'admin' => $admin ? '1' : ''));

		return $user;
	}

	/**
	 * Liest das geschützte statische Feld BackendUser::$objInstance.
	 *
	 * @return BackendUser|null Die gemeinsame Instanz, sofern gesetzt
	 */
	private function sharedInstance(): ?BackendUser
	{
		$property = new \ReflectionProperty(BackendUser::class, 'objInstance');
		$property->setAccessible(true);

		return $property->getValue();
	}

	/**
	 * Setzt das geschützte statische Feld BackendUser::$objInstance direkt.
	 *
	 * Wird nur zum Vorbereiten des Ausgangszustands genutzt; das Setzen durch
	 * den Code selbst prüfen die Tests über BackendUserInstance.
	 *
	 * @param BackendUser|null $user Die Instanz oder null
	 */
	private function setSharedInstance(?BackendUser $user): void
	{
		$property = new \ReflectionProperty(BackendUser::class, 'objInstance');
		$property->setAccessible(true);
		$property->setValue(null, $user);
	}
}
