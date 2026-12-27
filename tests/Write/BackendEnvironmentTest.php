<?php

declare(strict_types=1);

/*
 * Claude-Bundle: Contao als MCP-Server für Claude — lauffähig unter
 * Contao 4.13 und Contao 5.7.
 *
 * @license LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoClaudeBundle\Tests\Write;

use Contao\CoreBundle\Csrf\ContaoCsrfTokenManager;
use PHPUnit\Framework\TestCase;
use Schachbulle\ContaoClaudeBundle\Write\BackendEnvironment;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Prüft, dass BackendEnvironment die GET-Werte auch in $request->query legt
 * und danach wieder entfernt (Regression zu Issue #2).
 */
class BackendEnvironmentTest extends TestCase
{
	/**
	 * Während der Aktion stehen act, id und do im Request-Query; danach ist der Ausgangszustand wieder da.
	 *
	 * contao-changelanguage liest genau diese Werte aus $request->query.
	 */
	public function testGetValuesAreVisibleInRequestQueryDuringAction(): void
	{
		$request = Request::create('/mcp?keep=yes', 'POST');
		$stack = new RequestStack();
		$stack->push($request);

		$environment = new BackendEnvironment($stack, $this->csrf());

		$seen = null;
		$environment->run(
			array('do' => 'page', 'act' => 'edit', 'id' => '7'),
			array(),
			'tl_page',
			null,
			function () use ($request, &$seen): void {
				$seen = $request->query->all();
			}
		);

		$this->assertSame('edit', $seen['act']);
		$this->assertSame('7', $seen['id']);
		$this->assertSame('page', $seen['do']);
		$this->assertArrayHasKey('rt', $seen);
		$this->assertSame(array('keep' => 'yes'), $request->query->all());
	}

	/**
	 * Auch wenn die Aktion wirft, wird der Request-Query zurückgesetzt.
	 */
	public function testQueryIsRestoredWhenActionThrows(): void
	{
		$request = Request::create('/mcp?keep=yes', 'POST');
		$stack = new RequestStack();
		$stack->push($request);

		$environment = new BackendEnvironment($stack, $this->csrf());

		try {
			$environment->run(array('act' => 'edit'), array(), 'tl_page', null, function (): void {
				throw new \RuntimeException('Abbruch');
			});
			$this->fail('Die Ausnahme hätte weitergereicht werden müssen.');
		} catch (\RuntimeException $exception) {
			$this->assertSame('Abbruch', $exception->getMessage());
		}

		$this->assertSame(array('keep' => 'yes'), $request->query->all());
	}

	/**
	 * Liefert einen CSRF-Manager, der ein festes Request-Token ausgibt.
	 *
	 * @return ContaoCsrfTokenManager Der Testdouble
	 */
	private function csrf(): ContaoCsrfTokenManager
	{
		$csrf = $this->createMock(ContaoCsrfTokenManager::class);
		$csrf->method('getDefaultTokenValue')->willReturn('test-token');

		return $csrf;
	}
}
