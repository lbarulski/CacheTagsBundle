<?php

namespace lbarulski\CacheTagsBundle\Tests;

use lbarulski\CacheTagsBundle\Tag\Plain;
use lbarulski\CacheTagsBundle\Tests\Fixtures\FixtureController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

class ListenerTest extends KernelTestCase
{
	public function testPlainAttributeTagsTheResponse()
	{
		$response = $this->kernel->handle($this->request('tagged'));

		$this->assertSame('tagged', $response->getContent());
		$this->assertSame('article,article-42', $response->headers->get('X-CACHE-TAGS'));
	}

	public function testPlainAttributeFillsTheTaggerRepository()
	{
		$this->kernel->handle($this->request('tagged'));

		$tags = $this->kernel->getContainer()->get('cache_tags.tagger.repository')->getTags();
		$this->assertSame(['article', 'article-42'], array_keys($tags));
	}

	public function testResponseWithoutAttributeHasNoTagHeader()
	{
		$response = $this->kernel->handle($this->request('untagged'));

		$this->assertFalse($response->headers->has('X-CACHE-TAGS'));
	}

	public function testSubRequestIsNotTagged()
	{
		$this->kernel->handle($this->request('tagged'));

		$sub      = $this->request('untagged');
		$response = $this->kernel->handle($sub, HttpKernelInterface::SUB_REQUEST);

		$this->assertFalse($response->headers->has('X-CACHE-TAGS'));
	}

	public function testRequestAttributeTagsTheResponseBeforePlainTags()
	{
		// The object is written during kernel.controller, as a converter does
		$this->onController(function ($event) {
			$event->getRequest()->attributes->set('author', new Plain('author-7'));
		}, 0);

		$response = $this->kernel->handle($this->request('withRequestAttribute'));

		$this->assertSame('author-7,list', $response->headers->get('X-CACHE-TAGS'));
	}

	public function testInvokableControllerIsTagged()
	{
		$request = Request::create('/');
		$request->attributes->set('_controller', FixtureController::class);

		$this->assertSame('invokable', $this->kernel->handle($request)->headers->get('X-CACHE-TAGS'));
	}

	public function testClosureControllerIsNotTagged()
	{
		$request = Request::create('/');
		$request->attributes->set('_controller', function () {
			return new Response('closure');
		});

		$this->assertFalse($this->kernel->handle($request)->headers->has('X-CACHE-TAGS'));
	}

	public function testReplacedControllerKeepsTheTagsOfTheRoutedOne()
	{
		$this->onController(function ($event) {
			$event->setController([new FixtureController(), 'withRequestAttribute']);
		}, -10);

		$tagged = $this->kernel->handle($this->request('tagged'));

		$this->assertSame('withRequestAttribute', $tagged->getContent());
		$this->assertSame('article,article-42', $tagged->headers->get('X-CACHE-TAGS'));
	}

	public function testReplacedControllerDoesNotAddTags()
	{
		$this->onController(function ($event) {
			$event->setController([new FixtureController(), 'tagged']);
		}, -10);

		$untagged = $this->kernel->handle($this->request('untagged'));

		$this->assertSame('tagged', $untagged->getContent());
		$this->assertFalse($untagged->headers->has('X-CACHE-TAGS'));
	}

	private function onController(callable $listener, $priority)
	{
		$this->kernel->getContainer()->get('event_dispatcher')->addListener(KernelEvents::CONTROLLER, $listener, $priority);
	}

	private function request($action)
	{
		$request = Request::create('/');
		$request->attributes->set('_controller', FixtureController::class . '::' . $action);

		return $request;
	}
}
