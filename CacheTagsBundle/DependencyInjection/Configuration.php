<?php

namespace lbarulski\CacheTagsBundle\DependencyInjection;

use Symfony\Component\Config\Definition\BaseNode;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your app/config files
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
class Configuration implements ConfigurationInterface
{
	/** @var string */
	protected $alias;

	public function __construct($alias = 'cache_tags')
	{
		$this->alias = $alias;
	}

	/**
	 * {@inheritdoc}
	 */
	public function getConfigTreeBuilder(): TreeBuilder
	{
		$treeBuilder = new TreeBuilder($this->alias);

		$rootNode = method_exists($treeBuilder, 'getRootNode') ?
			$treeBuilder->getRootNode()
			:
			$treeBuilder->root($this->alias); // BC layer for symfony/config 4.1 and older

		$this->addResponseNode($rootNode);
		$this->addProxiesNode($rootNode);

		return $treeBuilder;
	}

	/**
	 * @param ArrayNodeDefinition|NodeDefinition $rootNode
	 */
	private function addResponseNode(NodeDefinition $rootNode)
	{
		$responseNode    = $rootNode->children()->arrayNode('response');

		$responseTagNode = $responseNode->children()->scalarNode('tag');
		$responseTagNode->defaultValue('X-CACHE-TAGS')->end();
	}

	/**
	 * @param ArrayNodeDefinition|NodeDefinition $rootNode
	 */
	private function addProxiesNode(NodeDefinition $rootNode)
	{
		$proxiesNode = $rootNode->children()->arrayNode('proxies');

		$this->addVarnishNode($proxiesNode);
	}

	/**
	 * @param ArrayNodeDefinition $proxiesNode
	 */
	private function addVarnishNode(ArrayNodeDefinition $proxiesNode)
	{
		$varnishNode = $proxiesNode->children()->arrayNode('varnish');

		/** @var ArrayNodeDefinition $varnishOptions */
		$varnishOptions = $varnishNode->prototype('array');

		$varnishOptions->addDefaultsIfNotSet();

		$varnishOptions->children()->scalarNode('host')->defaultValue('127.0.0.1')->end();
		$varnishOptions->children()->integerNode('port')->defaultValue(80)->end();
		$varnishOptions->children()->scalarNode('path')->defaultValue('/')->end();
		$varnishOptions->children()->integerNode('timeout')->defaultValue(1)->end();
		$varnishOptions->children()->scalarNode('header')->defaultValue('X-CACHE-TAG')->end();
		$hostHeaderNode = $varnishOptions->children()->scalarNode('host_header');
		$hostHeaderDeprecation = 'The child node "%node%" at path "%path%" is deprecated. Add "Host" header via "headers" instead';
		// Symfony 5.1 added the package and version arguments; 6.0 requires them
		if (method_exists(BaseNode::class, 'getDeprecation'))
		{
			$hostHeaderNode->setDeprecated('lbarulski/cache-tags-bundle', '2.0', $hostHeaderDeprecation);
		}
		else
		{
			$hostHeaderNode->setDeprecated($hostHeaderDeprecation);
		}
		$hostHeaderNode->defaultNull()->end();
		$varnishOptions->children()->booleanNode('ssl_verify_peer')->defaultFalse()->end();
		$varnishOptions->children()->arrayNode('headers')
			->prototype('array')
				->children()
					->scalarNode('name')->isRequired()->end()
					->scalarNode('value')->isRequired()->end()
				->end()
			->end();
	}
}
