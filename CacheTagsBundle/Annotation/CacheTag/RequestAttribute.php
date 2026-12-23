<?php

namespace lbarulski\CacheTagsBundle\Annotation\CacheTag;

/** Tags the response of a controller method with the CacheTagInterface object stored in a request attribute. */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class RequestAttribute
{
	public const ALIAS = 'cache_tag_request_attribute';

	/** @var string */
	public $name;

	public function __construct(string $name)
	{
		$this->name = $name;
	}
}
