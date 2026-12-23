<?php

namespace lbarulski\CacheTagsBundle\Listener;

use lbarulski\CacheTagsBundle\Annotation\CacheTag\Plain;
use lbarulski\CacheTagsBundle\Annotation\CacheTag\RequestAttribute;
use lbarulski\CacheTagsBundle\Service\Repository;
use lbarulski\CacheTagsBundle\Tag\Plain as PlainTag;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\FilterControllerEvent;

class CacheTagListener
{
	/** @var Repository */
	private $repository;

	/**
	 * Constructor.
	 *
	 * @param Repository $repository
	 */
	public function __construct(Repository $repository)
	{
		$this->repository = $repository;
	}

	/**
	 * Stores the cache tag attributes of the controller in the request.
	 *
	 * This runs before requestAttribute() and plain(): a listener in between may replace the controller,
	 * and the tags stay those of the controller that the request was routed to.
	 *
	 * @param FilterControllerEvent|ControllerEvent $event
	 */
	public function readAttributes($event)
	{
		$controller = $event->getController();

		if (is_object($controller) && method_exists($controller, '__invoke'))
		{
			$controller = [$controller, '__invoke'];
		}

		if (!is_array($controller) || !method_exists($controller[0], $controller[1]))
		{
			return;
		}

		$method = new \ReflectionMethod($controller[0], $controller[1]);
		foreach ([RequestAttribute::class, Plain::class] as $class)
		{
			$configurations = [];
			foreach ($method->getAttributes($class, \ReflectionAttribute::IS_INSTANCEOF) as $attribute)
			{
				$configurations[] = $attribute->newInstance();
			}

			if ($configurations)
			{
				$event->getRequest()->attributes->set($this->getAliasName($class::ALIAS), $configurations);
			}
		}
	}

	/**
	 * @param FilterControllerEvent|ControllerEvent $event
	 */
	public function requestAttribute($event)
	{
		$request = $event->getRequest();
		$aliasName = $this->getAliasName(RequestAttribute::ALIAS);

		/** @var RequestAttribute[] $configurations */
		$configurations = $request->attributes->get($aliasName);
		if (!$configurations)
		{
			return;
		}

		foreach ($configurations as $configuration)
		{
			$object = $request->attributes->get($configuration->name);
			if (null !== $object)
			{
				$this->repository->add($object);
			}
		}

	}

	/**
	 * @param FilterControllerEvent|ControllerEvent $event
	 */
	public function plain($event)
	{
		$request = $event->getRequest();
		$aliasName = $this->getAliasName(Plain::ALIAS);

		/** @var Plain[] $configurations */
		$configurations = $request->attributes->get($aliasName);
		if (!$configurations)
		{
			return;
		}

		foreach ($configurations as $configuration)
		{
			$object = new PlainTag($configuration->name);
			$this->repository->add($object);
		}

	}

	/**
	 * @param string $value
	 *
	 * @return string
	 */
	private function getAliasName($value)
	{
		return '_' . $value;
	}
}
