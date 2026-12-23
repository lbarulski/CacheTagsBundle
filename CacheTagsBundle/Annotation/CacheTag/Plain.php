<?php

namespace lbarulski\CacheTagsBundle\Annotation\CacheTag;

/** Tags the response of a controller method with a fixed name. */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class Plain
{
	public const ALIAS = 'cache_tag_plain';

	/** @var string */
	public $name;

	public function __construct(string $name)
	{
		$this->name = $name;
	}
}
