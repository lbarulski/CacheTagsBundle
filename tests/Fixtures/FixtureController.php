<?php

namespace lbarulski\CacheTagsBundle\Tests\Fixtures;

use lbarulski\CacheTagsBundle\Annotation\CacheTag;
use Symfony\Component\HttpFoundation\Response;

class FixtureController
{
	#[CacheTag\Plain('article')]
	#[CacheTag\Plain('article-42')]
	public function tagged()
	{
		return new Response('tagged');
	}

	#[CacheTag\Plain('list')]
	#[CacheTag\RequestAttribute('author')]
	#[CacheTag\RequestAttribute('missing')]
	public function withRequestAttribute()
	{
		return new Response('withRequestAttribute');
	}

	#[CacheTag\Plain('invokable')]
	public function __invoke()
	{
		return new Response('invoked');
	}

	public function untagged()
	{
		return new Response('untagged');
	}
}
