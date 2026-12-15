# Upgrade Guide: v7.10.0

Connectors now verify TLS certificates and host names by default; servers with self-signed or
internal-CA certificates fail where they previously succeeded. Provide the CA bundle via
`setConnectorsTLSCAFile()` or `setTLSCAFile()` (a missing CA file fails with code `339010`).
Alternatively disable verification per environment (`setConnectorsTLSVerify(false)`), per request
(`setTLSVerification(false)`), or immediately via the app setting `connectors_tls_verification_disabled`.

The legacy `Connectors_*` classes were renamed into the `Connectors` namespace, with no
compatibility aliases. A Rector config applies the whole map in one run:

```
vendor/bin/rector process <paths> --config vendor/mistralys/application_framework/tools/rector/connectors-v7.9-rename.php
```

| Legacy class | New class |
|---|---|
| `Connectors` | `Connectors\Connectors` |
| `Connectors_Request` | `Connectors\Request\BaseRequest` |
| `Connectors_Request_Method` | `Connectors\Request\MethodRequest` |
| `Connectors_Request_URL` | `Connectors\Request\URLRequest` |
| `Connectors_Request_Cache` | `Connectors\Request\RequestCache` |
| `Connectors_Response` | `Connectors\Response\ConnectorResponse` |
| `Connectors_ResponseCode` | `Connectors\Response\ResponseCode` |
| `Connectors_Connector_Method_Get` | `Connectors\Connector\Method\BaseGetMethod` |
| `Connectors_Connector_Method_Post` | `Connectors\Connector\Method\BasePostMethod` |
| `Connectors_Connector_Method_Put` | `Connectors\Connector\Method\BasePutMethod` |
| `Connectors_Connector_Method_Delete` | `Connectors\Connector\Method\BaseDeleteMethod` |

Other changes to adapt to:

- `BaseRequest::requireResponse()` and `BaseGetMethod::getValidResponseCodes()` were removed; use
  `requireSendAttempted()` and `getExpectedResponseCodes()` instead.
- `AppSettingDef` properties are now private; use `getName()`, `getType()`, `getDescription()`
  and `isWarnWhenEnabled()`.
- Transport failures now throw `ConnectorException` (code `339009`) instead of the raw PEAR
  exceptions; update any `catch` blocks around `BaseRequest::getData()`.
- The curl adapter is now the framework's own `CurlAdapter`, a drop-in subclass of the stock one.
- `DELETE` request bodies that were configured but silently dropped are now sent.
- Request cache keys changed (body, response codes, TLS settings), so entries miss once; stale
  serialized method requests are discarded on restore instead of calling the wrong endpoint.
- `composer analyze-save` was removed; use `composer analyze-baseline`.
