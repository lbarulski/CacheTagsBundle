<?php

namespace lbarulski\CacheTagsBundle\Tests;

use lbarulski\CacheTagsBundle\Invalidator\Proxy\Manager;
use lbarulski\CacheTagsBundle\Invalidator\Proxy\ProxyInterface;
use PHPUnit\Framework\TestCase;

class ManagerTest extends TestCase
{
	public function testProxiesAreKeptOnceInTheOrderTheyWereAdded()
	{
		$first   = $this->createMock(ProxyInterface::class);
		$second  = $this->createMock(ProxyInterface::class);
		$manager = new Manager();

		$manager->addProxy($first);
		$manager->addProxy($second);
		$manager->addProxy($first);

		$this->assertSame([$first, $second], iterator_to_array($manager->getProxies(), false));
	}

	public function testAddingAProxyRaisesNoDeprecation()
	{
		$deprecations = [];
		set_error_handler(static function ($level, $message) use (&$deprecations) {
			$deprecations[] = $message;

			return true;
		}, E_DEPRECATED);

		try
		{
			(new Manager())->addProxy($this->createMock(ProxyInterface::class));
		}
		finally
		{
			restore_error_handler();
		}

		$this->assertSame([], $deprecations);
	}
}
