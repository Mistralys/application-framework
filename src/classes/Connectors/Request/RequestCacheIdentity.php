<?php
/**
 * @package Connectors
 * @subpackage Request
 */

declare(strict_types=1);

namespace Connectors\Request;

use Application\Composer\RequestCacheKeys\RequestCacheKeysGenerator;
use Application\Composer\RequestCacheKeys\RequestCachePropertyResolver;
use Closure;
use Connectors\ConnectorsException;
use Connectors\Request\Attributes\ExcludeFromCacheHash;
use UnitEnum;

/**
 * Collects the cache identity of a request.
 *
 * Which properties take part is decided at build time: every concrete
 * request class carries the generated constant {@see self::CONSTANT_PROPERTIES}
 * listing its hashed properties, written by the {@see RequestCacheKeysGenerator}
 * (see the {@see RequestCachePropertyResolver} for the rules). Every property
 * of the class chain is listed unless marked with {@see ExcludeFromCacheHash},
 * so a property that is forgotten in a subclass causes a cache miss instead of
 * a wrong cache hit. No reflection is used at runtime.
 *
 * A class that has no generated constants of its own - it was added or changed
 * without running `composer build` - cannot be hashed and throws
 * {@see self::ERROR_CACHE_KEYS_MISSING}. This includes anonymous classes.
 *
 * Property values can be scalars, null, arrays, enums and objects
 * implementing {@see CacheHashSourceInterface}. Any other object (also
 * inside an array) cannot be hashed reliably and throws
 * {@see self::ERROR_UNHASHABLE_PROPERTY}.
 *
 * @package Connectors
 * @subpackage Request
 */
class RequestCacheIdentity
{
    public const int ERROR_UNHASHABLE_PROPERTY = 339013;
    public const int ERROR_CACHE_KEYS_MISSING = 339014;

    /**
     * Name of the generated constant that holds the name of the class
     * it was generated for. Constants are inherited, so this tells apart
     * a class's own constants from those of its parent class.
     */
    public const string CONSTANT_OWNER = 'CACHE_HASH_OWNER';

    /**
     * Name of the generated constant that holds the hashed properties
     * in the format `Declaring\Class::propertyName`.
     */
    public const string CONSTANT_PROPERTIES = 'CACHE_HASH_PROPERTIES';

    /**
     * @var array<string,Closure> Property readers by the class that declares the properties.
     */
    private static array $readers = array();

    /**
     * @param object $request
     * @param array<string,mixed> $derivedFacts Facts derived from request methods that are
     *        appended to the property data, keyed by name.
     * @return array<string,mixed>
     * @throws ConnectorsException {@see self::ERROR_UNHASHABLE_PROPERTY}, {@see self::ERROR_CACHE_KEYS_MISSING}
     */
    public static function collect(object $request, array $derivedFacts = array()) : array
    {
        $properties = array();

        foreach(self::getPropertyKeys($request) as $key)
        {
            $pos = (int)strrpos($key, '::');
            $declaringClass = substr($key, 0, $pos);

            $properties[$key] = self::normalizeValue(
                self::readProperty($request, $declaringClass, substr($key, $pos + 2)),
                $key,
                $declaringClass
            );
        }

        ksort($properties);

        return array(
            'properties' => $properties,
            'derived' => $derivedFacts
        );
    }

    /**
     * @param object $request
     * @return string[]
     * @throws ConnectorsException
     */
    private static function getPropertyKeys(object $request) : array
    {
        $class = get_class($request);

        if(!defined($class.'::'.self::CONSTANT_OWNER) || constant($class.'::'.self::CONSTANT_OWNER) !== $class)
        {
            throw new ConnectorsException(
                sprintf(
                    'Cannot derive the cache identity: the request class [%s] has no generated cache hash properties of its own. '.
                    'Run `composer build` to generate them. Anonymous request classes cannot be hashed.',
                    $class
                ),
                sprintf('Request class: %s', $class),
                self::ERROR_CACHE_KEYS_MISSING
            );
        }

        /** @var string[] $keys */
        $keys = constant($class.'::'.self::CONSTANT_PROPERTIES);

        return $keys;
    }

    /**
     * Reads a property, whatever its visibility, using a closure
     * scoped to the class that declares it. An uninitialized
     * property reads as `null`.
     */
    private static function readProperty(object $request, string $declaringClass, string $name) : mixed
    {
        if(!isset(self::$readers[$declaringClass]))
        {
            $reader = Closure::bind(
                static fn(object $object, string $property) : mixed => $object->$property ?? null,
                null,
                $declaringClass
            );

            self::$readers[$declaringClass] = $reader;
        }

        return self::$readers[$declaringClass]($request, $name);
    }

    /**
     * @param mixed $value
     * @param string $key
     * @param string $declaringClass
     * @return mixed
     * @throws ConnectorsException
     */
    private static function normalizeValue(mixed $value, string $key, string $declaringClass) : mixed
    {
        if($value === null || is_scalar($value)) {
            return $value;
        }

        if(is_array($value))
        {
            $result = array();
            foreach($value as $subKey => $subValue) {
                $result[$subKey] = self::normalizeValue($subValue, $key, $declaringClass);
            }

            return $result;
        }

        if($value instanceof UnitEnum) {
            return array('enum' => get_class($value), 'case' => $value->name);
        }

        if($value instanceof CacheHashSourceInterface)
        {
            return array(
                'source' => get_class($value),
                'data' => self::normalizeValue($value->getHashData(), $key, $declaringClass)
            );
        }

        throw new ConnectorsException(
            sprintf(
                'Cannot derive the cache identity: the property [%s] holds an object of type [%s] that cannot be hashed. '.
                'Either mark the property with #[%s], or make the object implement %s so it can describe its identity.',
                $key,
                get_debug_type($value),
                ExcludeFromCacheHash::class,
                CacheHashSourceInterface::class
            ),
            sprintf('Request class: %s', $declaringClass),
            self::ERROR_UNHASHABLE_PROPERTY
        );
    }
}
