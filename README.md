# CacheTagsBundle

CacheTagsBundle is simple Cache Tag and Cache Invalidation for Varnish Cache

[![Total Downloads](https://poser.pugx.org/lbarulski/cache-tags-bundle/downloads.png)](https://packagist.org/packages/lbarulski/cache-tags-bundle)

# Varnish VCL
```
sub vcl_recv {
    if (req.request == "BAN") {
        if (req.http.X-CACHE-TAG) {
            ban("obj.http.X-CACHE-TAGS ~ " + req.http.X-CACHE-TAG);
        } else {
            error 400 "Tag not given";
        }

        error 200 "Banned";
    }
}
```

## Installation

The CacheTagsBundle library is available on [Packagist](https://packagist.org/packages/lbarulski/cache-tags-bundle). You can install it using [Composer] (http://getcomposer.org):

#### Method 1

Simply run assuming you have installed composer.phar or composer binary:

```bash
$ composer require lbarulski/cache-tags-bundle
```

#### Method 2

1. Add the following lines in your composer.json:

```json
{
  "require": {
    "lbarulski/cache-tags-bundle": "^3.0"
  }
}
```

2. Run the composer to download the bundle

```bash
$ composer require 'lbarulski/cache-tags-bundle:^3.0'
```

### Add this bundle to your application's kernel

```php
// app/ApplicationKernel.php
public function registerBundles()
{
    return array(
        // ...
        new lbarulski\CacheTagsBundle\CacheTagsBundle(),
        // ...
    );
}
```

### Configuration config.yml example

```yaml
# app/config/config.yml
cache_tags:
    response:
        tag: X-CACHE-TAGS
    proxies:
        varnish:
            - host: host.tld
              port: 80
              path: /
              timeout: 1
              header: X-CACHE-TAG
              host_header: my.site.com # deprecated, add `Host` header instead
              headers:
                - name: Host
                  value: my.site.com
            # For SSL 
            - host: ssl://host.tld
              port: 443
              path: /
              timeout: 1
              header: X-CACHE-TAG
              host_header: my.site.com # deprecated, add `Host` header instead
              headers:
                - name: Host
                  value: my.site.com
              ssl_verify_peer: true
            
```

`host_header` Allows to spoof request host header; Optional, defaults to `host` value

### Upgrade from 2.x

- PHP 8.0 or later and Symfony 5.4 or later are required. Symfony 7 is supported. Applications on Symfony 3.4 or 4.4 can
  stay on version 2 of this bundle.
- The docblock form is not read any more. Change `@CacheTag\Plain("name")` to `#[CacheTag\Plain('name')]` and
  `@CacheTag\RequestAttribute("name")` to `#[CacheTag\RequestAttribute('name')]`. Search for the short form too, for
  example `@Plain("name")`: **a docblock that you miss can mean a missing tag with no error.**
- This bundle does not require `sensio/framework-extra-bundle` and `doctrine/annotations` any more. If your application
  uses one of them itself, require it in the `composer.json` of the application.
- `Plain` and `RequestAttribute` no longer have `getAliasName()` and `allowArray()`, and they cannot be created without
  a name: use `new Plain('name')`.
- Generated proxy classes of controllers (`__CG__` in the class name) are no longer resolved to the real class.

### Usage examples:

#### Controller: plain cache tag

```php
// Acme\MainBundle\Controller\ArticleController.php

use lbarulski\CacheTagsBundle\Annotation\CacheTag\Plain;
...

#[Plain('article_name')]
public function articleAction(Request $request)
{
    ...
    
    $response = new Response('...');
    $response->setPublic();
    $response->setTtl(3600);
    
    return $response;
}
```

#### Controller: request attribute tag

```php
// Acme\MainBundle\Entity\Article.php

use lbarulski\CacheTagsBundle\Tag\CacheTagInterface;

class Article implements CacheTagInterface
{
    ...
    
    public function getCacheTag()
	{
		return 'article_'.$this->getId();
	}
}
```

```php
// Acme\MainBundle\Controller\ArticleController.php

use lbarulski\CacheTagsBundle\Annotation\CacheTag\RequestAttribute;
...

#[RequestAttribute('article')]
public function articleAction(Article $article)
{
    ...
    
    $response = new Response('...');
    $response->setPublic();
    $response->setTtl(3600);
    
    return $response;
}
```

The object must be in the request attributes (`$request->attributes`) before the listener of this bundle runs on
`kernel.controller` with priority -255. Your own `kernel.controller` listener can write it, for example.

**`RequestAttribute` does not work with `#[MapEntity]` and other value resolvers.** They run after `kernel.controller`
and do not write the object to the request attributes. The attribute then holds nothing, or only the raw route value,
which is not a `CacheTagInterface`.

#### View Template: use esi controller

```twig
{{ render_esi(controller('MainBundle:Article:article', { article: article.id })}}
```

### Invalidate

#### Command invalidate TAG:

```bash
$ ./app/console cache_tags:invalidate tag
```

#### Invalidate TAG:

```php
// Acme\MainBundle\Controller\ArticleController.php

use lbarulski\CacheTagsBundle\Tag\Plain;
...

public function updateArticleAction(Article $article)
{
    ...
    $tag = 'article_name';
    $this->get('cache_tags.invalidator')->invalidate(new Plain($tag));
    ...
}
```

Presentation
------------

http://www.slideshare.net/chylek/cachetagsbundle

License
-------

This library is released under the MIT license. See the included
[LICENSE](LICENSE) file for more information.
