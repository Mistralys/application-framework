# Connectors - Class File Structure
_SOURCE: Tree of PHP Class Files_
# Tree of PHP Class Files
###  
```
└── src/
    └── classes/
        └── Connectors/
            └── Connector/
                ├── BaseConnector.php
                ├── BaseConnectorMethod.php
                ├── ConnectorException.php
                ├── ConnectorInterface.php
                ├── Method/
                │   ├── BaseDeleteMethod.php
                │   ├── BaseGetMethod.php
                │   ├── BaseHeadMethod.php
                │   ├── BasePatchMethod.php
                │   ├── BasePostMethod.php
                │   ├── BasePutMethod.php
                ├── Stub/
                │   ├── Method/
                │   │   └── StubFailureMethod.php
                ├── StubConnector.php
            └── Connectors.php
            └── ConnectorsException.php
            └── Headers/
                ├── HTTPHeader.php
                ├── HTTPHeadersBasket.php
            └── MediaType.php
            └── ProxyConfiguration.php
            └── README.md
            └── Request/
                ├── Adapter/
                │   ├── CurlAdapter.php
                ├── AppConfigTLSDefaults.php
                ├── Attributes/
                │   ├── ExcludeFromCacheHash.php
                ├── BaseRequest.php
                ├── CacheHashSourceInterface.php
                ├── HTTPMethod.php
                ├── KillSwitchTLSDefaults.php
                ├── MethodRequest.php
                ├── RequestCache.php
                ├── RequestCacheIdentity.php
                ├── RequestSerializer.php
                ├── TLSDefaultsInterface.php
                ├── TLSSettings.php
                ├── URLRequest.php
            └── Response/
                ├── ConnectorResponse.php
                ├── ProblemDetail.php
                ├── ResponseCode.php
                ├── ResponseEndpointError.php
                ├── ResponseError.php
                ├── ResponseSerializer.php
            └── module-context.yaml

```