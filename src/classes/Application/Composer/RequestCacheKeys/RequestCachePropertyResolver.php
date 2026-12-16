<?php
/**
 * @package Application
 * @subpackage Composer
 */

declare(strict_types=1);

namespace Application\Composer\RequestCacheKeys;

use Connectors\Request\Attributes\ExcludeFromCacheHash;
use ReflectionClass;
use ReflectionProperty;

/**
 * Resolves which properties of a request class are part of its cache
 * identity. This is the reflection step of the build-time extraction:
 * the result is written into the class by {@see RequestCacheKeysGenerator},
 * so the runtime never needs to reflect.
 *
 * Every non-static property declared anywhere in the class chain is part
 * of the identity, unless it is marked with {@see ExcludeFromCacheHash}.
 * A property that is forgotten in a subclass therefore causes a cache
 * miss instead of a wrong cache hit.
 *
 * Properties contributed by traits are skipped, as are static ones.
 * A non-private property that is redeclared in a subclass is counted
 * once, and excluded if any of its declarations says so.
 *
 * @package Application
 * @subpackage Composer
 * @see RequestCacheKeysGenerator
 */
class RequestCachePropertyResolver
{
    /**
     * @param class-string $class
     * @return string[] Sorted property keys in the format `Declaring\Class::propertyName`.
     */
    public function resolve(string $class) : array
    {
        /** @var array<string,ReflectionProperty> $included */
        $included = array();
        /** @var array<string,string> $nonPrivateKeys Property name => identity key of its first (most derived) declaration */
        $nonPrivateKeys = array();
        /** @var array<string,true> $excluded */
        $excluded = array();

        $reflection = new ReflectionClass($class);

        while($reflection !== false)
        {
            $traitProperties = $this->getTraitPropertyNames($reflection);

            foreach($reflection->getProperties() as $property)
            {
                if($property->isStatic() || $property->getDeclaringClass()->getName() !== $reflection->getName()) {
                    continue;
                }

                $name = $property->getName();

                if(isset($traitProperties[$name])) {
                    continue;
                }

                $isExcluded = $property->getAttributes(ExcludeFromCacheHash::class) !== array();

                if(!$property->isPrivate() && isset($nonPrivateKeys[$name]))
                {
                    // A redeclaration: counted once, excluded if any declaration says so.
                    if($isExcluded) {
                        $excluded[$nonPrivateKeys[$name]] = true;
                    }

                    continue;
                }

                $key = $reflection->getName().'::'.$name;

                if(!$property->isPrivate()) {
                    $nonPrivateKeys[$name] = $key;
                }

                if($isExcluded) {
                    $excluded[$key] = true;
                }

                $included[$key] = $property;
            }

            $reflection = $reflection->getParentClass();
        }

        $keys = array();

        foreach(array_keys($included) as $key)
        {
            if(!isset($excluded[$key])) {
                $keys[] = $key;
            }
        }

        sort($keys);

        return $keys;
    }

    /**
     * @param ReflectionClass<object> $class
     * @return array<string,true>
     */
    private function getTraitPropertyNames(ReflectionClass $class) : array
    {
        $names = array();

        foreach($class->getTraits() as $trait)
        {
            foreach($trait->getProperties() as $property) {
                $names[$property->getName()] = true;
            }

            $names = array_merge($names, $this->getTraitPropertyNames($trait));
        }

        return $names;
    }
}
