<?php
/**
 * @package Connectors
 * @see \Connectors\Request\TLSSettings
 */

declare(strict_types=1);

namespace Connectors\Request;

use Connectors\Connector\ConnectorException;
use Connectors\Connector\ConnectorInterface;
use HTTP_Request2;

/**
 * Holds the TLS verification policy of a single connector request.
 *
 * Both values are nullable per-request overrides: `null` means
 * "fall back to the defaults", supplied by a {@see TLSDefaultsInterface}
 * (by default {@see AppConfigTLSDefaults}, which reads the application
 * configuration). This class has no driver or database dependency.
 * One flag controls both peer and host verification, since verifying
 * only one of them is an insecure half-measure.
 *
 * @package Connectors
 * @subpackage Request
 */
class TLSSettings implements CacheHashSourceInterface
{
    public const string SOURCE_REQUEST = 'request override';
    public const string SOURCE_APP = 'app setting';
    public const string SOURCE_KILL_SWITCH = 'runtime kill switch';

    /**
     * Log warning written when verification is turned off for a request.
     */
    public const string WARNING_VERIFICATION_DISABLED = 'WARNING: TLS verification is DISABLED for this request. The server certificate is not validated.';

    public const string KEY_VERIFY = 'verify';
    public const string KEY_CA_FILE = 'caFile';

    private ?bool $verify;
    private ?string $caFile;
    private TLSDefaultsInterface $defaults;

    public function __construct(?bool $verify = null, ?string $caFile = null, ?TLSDefaultsInterface $defaults = null)
    {
        $this->verify = $verify;
        $this->caFile = $caFile;
        $this->defaults = $defaults ?? new AppConfigTLSDefaults();
    }

    public function getDefaults() : TLSDefaultsInterface
    {
        return $this->defaults;
    }

    public function setVerify(?bool $verify) : self
    {
        $this->verify = $verify;
        return $this;
    }

    public function setCAFile(?string $caFile) : self
    {
        $this->caFile = $caFile;
        return $this;
    }

    /**
     * The per-request verification override, if any.
     * @return bool|null
     */
    public function getVerifyOverride() : ?bool
    {
        return $this->verify;
    }

    /**
     * The per-request CA file override, if any.
     * @return string|null
     */
    public function getCAFileOverride() : ?string
    {
        return $this->caFile;
    }

    public function isVerificationEnabled() : bool
    {
        return $this->verify ?? $this->defaults->isVerifyEnabled();
    }

    /**
     * The effective CA file path, or `null` if none is configured.
     * @return string|null
     */
    public function getCAFile() : ?string
    {
        $file = $this->caFile ?? $this->defaults->getCAFile();

        if($file === '') {
            return null;
        }

        return $file;
    }

    /**
     * Human-readable origin of the effective verification flag.
     * @return string
     */
    public function getVerifySource() : string
    {
        if($this->verify !== null) {
            return self::SOURCE_REQUEST;
        }

        return $this->defaults->getVerifySource();
    }

    /**
     * Human-readable origin of the effective CA file.
     * @return string
     */
    public function getCAFileSource() : string
    {
        if($this->caFile !== null) {
            return self::SOURCE_REQUEST;
        }

        return $this->defaults->getCAFileSource();
    }

    /**
     * Human-readable description of the effective policy, including
     * the origin of each value. Used for the request log.
     *
     * @return string
     */
    public function describe() : string
    {
        return sprintf(
            'TLS verification: [%s] (source: %s), CA file: [%s] (source: %s).',
            bool2string($this->isVerificationEnabled()),
            $this->getVerifySource(),
            $this->getCAFile() ?? 'none',
            $this->getCAFileSource()
        );
    }

    /**
     * Applies the effective policy to the request's configuration.
     *
     * @param HTTP_Request2 $request
     * @param ConnectorInterface $connector Used for the exception context.
     * @return void
     *
     * @throws ConnectorException {@see BaseRequest::ERROR_TLS_CA_FILE_NOT_FOUND}
     *         (only with verification enabled)
     */
    public function applyTo(HTTP_Request2 $request, ConnectorInterface $connector) : void
    {
        $verify = $this->isVerificationEnabled();

        $request->setConfig('ssl_verify_peer', $verify);
        $request->setConfig('ssl_verify_host', $verify);

        // With verification disabled the CA file is irrelevant: neither
        // checked nor applied, so the kill switch and setTLSVerification(false)
        // can recover from a broken CA path.
        if(!$verify) {
            return;
        }

        $caFile = $this->getCAFile();

        if($caFile === null) {
            return;
        }

        if(!is_file($caFile) || !is_readable($caFile)) {
            throw new ConnectorException(
                $connector,
                'The configured TLS CA file does not exist or is not readable.',
                sprintf('The CA file [%s] could not be found or read.', $caFile),
                BaseRequest::ERROR_TLS_CA_FILE_NOT_FOUND
            );
        }

        $request->setConfig('ssl_cafile', $caFile);
    }

    /**
     * Data relevant for the request cache hash: the effective values,
     * including the app setting and kill switch state.
     *
     * @return array<string,mixed>
     */
    public function getHashData() : array
    {
        return array(
            self::KEY_VERIFY => $this->isVerificationEnabled(),
            self::KEY_CA_FILE => $this->getCAFile()
        );
    }

    /**
     * Only the per-request overrides are serialized, never the
     * effective values, so app setting changes still apply on restore.
     *
     * @return array{verify:bool|null,caFile:string|null}
     */
    public function toArray() : array
    {
        return array(
            self::KEY_VERIFY => $this->verify,
            self::KEY_CA_FILE => $this->caFile
        );
    }

    /**
     * @param array<string,mixed> $data
     * @return TLSSettings
     */
    public static function fromArray(array $data) : TLSSettings
    {
        $verify = $data[self::KEY_VERIFY] ?? null;
        $caFile = $data[self::KEY_CA_FILE] ?? null;

        return new TLSSettings(
            is_bool($verify) ? $verify : null,
            is_string($caFile) ? $caFile : null
        );
    }
}
