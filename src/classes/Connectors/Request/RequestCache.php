<?php
/**
 * @package Connectors
 * @subpackage Request
 * @see RequestCache
 */

declare(strict_types=1);

namespace Connectors\Request;

use Application\Application;
use Application_Interfaces_Loggable;
use Application_Traits_Loggable;
use AppUtils\FileHelper;
use AppUtils\ConvertHelper\JSONConverter\JSONConverterException;
use AppUtils\FileHelper_Exception;
use Connectors\Response\ConnectorResponse;

/**
 * Handles caching information for a request.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class RequestCache implements Application_Interfaces_Loggable
{
    use Application_Traits_Loggable;

    private BaseRequest $request;
    private bool $enabled = false;
    private int $duration = 0;

    public function __construct(BaseRequest $request)
    {
        $this->request = $request;
    }

    public function getLogIdentifier(): string
    {
        return $this->request->getLogIdentifier().' | Cache';
    }

    public function isEnabled() : bool
    {
        return $this->enabled && $this->duration > 0;
    }

    public function isValid() : bool
    {
        if(!$this->isEnabled())
        {
            return false;
        }

        $file = $this->getCacheFile();

        if(!file_exists($file))
        {
            $this->log(sprintf('Validate | File [%s] does not exist.', basename($file)));
            return false;
        }

        $expiry = filemtime($file) + $this->duration;

        $this->log(sprintf(
            'Validate | File expiry: [%s] | Current time: [%s].',
            $expiry,
            time()
        ));

        return $expiry > time();
    }

    public function getCacheFile() : string
    {
        return Application::getTempFile(sprintf(
            'request-%s.cache',
            $this->request->getCacheHash()
        ));
    }

    /**
     * @param bool $enabled
     * @param int $durationSeconds
     * @return $this
     */
    public function setEnabled(bool $enabled, int $durationSeconds=0) : self
    {
        $this->enabled = $enabled;
        $this->duration = $durationSeconds;
        return $this;
    }

    /**
     * Stores the response in the cache.
     *
     * Uses an atomic write strategy: the serialized data is
     * first written to a temporary file, then renamed to the
     * target path. On POSIX systems, {@see rename()} is atomic,
     * which prevents concurrent readers from seeing partial writes.
     *
     * The cache is an optimization: a response that cannot be serialized
     * (e.g. non-UTF-8 header values) or written is logged and skipped,
     * which costs a cache miss but never fails the request.
     *
     * @param ConnectorResponse $response
     * @return $this
     */
    public function storeResponse(ConnectorResponse $response) : self
    {
        if(!$this->isEnabled())
        {
            $this->log('Store response | Ignoring, caching is not enabled.');
            return $this;
        }

        if($response->isError())
        {
            $this->log('Store response | Ignoring, the response has errors.');
            return $this;
        }

        $file = $this->getCacheFile();

        $this->log(sprintf('Store response | Saving to file [%s].', basename($file)));

        // Write to a temporary file first, then rename atomically
        // to prevent concurrent readers from seeing partial writes.
        $tempFile = $file.'.'.getmypid().'.tmp';

        try
        {
            FileHelper::saveFile($tempFile, $response->serialize());
        }
        catch (JSONConverterException|FileHelper_Exception $e)
        {
            $this->log(sprintf('Store response | Skipped, could not write the cache entry: %s', $e->getMessage()));
            @unlink($tempFile);
            return $this;
        }

        if(!rename($tempFile, $file))
        {
            $this->log(sprintf('Store response | Atomic rename failed for [%s], cleaning up temp file.', basename($file)));
            @unlink($tempFile);
        }

        return $this;
    }

    public function fetchResponse() : ?ConnectorResponse
    {
        $file = $this->getCacheFile();

        $this->log(sprintf('Fetch response | Loading the cache file [%s].', basename($file)));

        $response = ConnectorResponse::unserialize(FileHelper::readContents($file), $this->request);

        if($response === null)
        {
            $this->log(sprintf('Fetch response | Corrupt cache file [%s], deleting.', basename($file)));
            @unlink($file);
        }

        return $response;
    }
}
