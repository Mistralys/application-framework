# Session & Authentication

How a request becomes an authenticated user, and where the SSO (CAS) specifics live.

## Class Map

| Class | Role |
|---|---|
| `Application_Session_Base` (`src/classes/Application/Session/Base.php`) | Authentication flow, return-URI handling, user loading. |
| `Application_Session_Native` / `Application\Session\NativeCASSession` | Native PHP session storage; the CAS variant mixes in the CAS trait. |
| `Application_Session_AuthTypes_*` (`.../Session/AuthTypes/`) | Auth-type traits and interfaces: `None`, `OAuth`, `CAS`. |

Applications extend one of the concrete session base classes (for example `NativeCASSession`) and supply the auth-type configuration (the CAS field names, for instance).

## Authentication Flow

`authenticate()` is final and runs once per request. If the session holds no user ID, `runAuthentication()` does the following:

1. If auth is disabled, use the system user.
2. Otherwise `captureReturnURI()` stores the requested URI, then the auth type's `sendAuthenticationCallbacks()` authenticates the user (for CAS: redirect to the SSO, or validate the returned ticket).
3. On success the user ID is stored and `redirectToReturnURI()` sends the user to the page they originally requested.

The return URI is only a path and query: `unpackTargetURL()` rebuilds the target on the fixed `APP_URL` host, so it cannot cause an open redirect.

## Return-URI Capture

`captureReturnURI()` skips storing (and keeps the existing value) when either protected predicate says so:

| Predicate | Skips when | Default |
|---|---|---|
| `isAuthenticationCallbackRequest()` | The request is the auth provider's callback. The CAS trait detects a `ticket` parameter in `REQUEST_URI`. | `false` |
| `isNavigationRequest()` | The request is a background request: `X-Requested-With: XMLHttpRequest`, or a `Sec-Fetch-Mode` other than `navigate`. | `true` |

Without these, the callback URL or a keep-alive ping would overwrite the page the user asked for.

The stored URI is the raw request value. Only the copy written to the session log has control characters stripped (`sanitizeURIForLog()`), to prevent log-line forging.

## CAS Specifics

- **Fixed service URL.** `getServiceURL()` returns the application root, derived from `APP_URL` (never from the request `Host` header). The SSO matches this URL exactly, so each environment's `{APP_URL}/` must be registered at the SSO **before** deployment; a mismatch fails closed. Applications may override `getServiceURL()`.
- **Ticket detection reads `REQUEST_URI`, not `$_GET`.** phpCAS's client constructor unsets `$_GET['ticket']`, so `$_GET` depends on call order.
- **`setNoClearTicketsFromUrl()` is required.** Otherwise phpCAS's ticket-clearing redirect lands on the root and loses the requested page.
- **Host.** `APP_CAS_HOST` / `APP_CAS_PORT` configure the server; keep it HTTPS-only. Errors during login are logged with their message.
- **Known debt:** the trait still calls `SetNoCasServerValidation()` (TLS certificate validation of the CAS server is off).

## Testing

- `tests/AppFrameworkTests/SessionTests/CASServiceURLTest.php` covers the capture seam, ticket detection and service URL, using the stubs in `AppFrameworkTestClasses\Stubs\Session\`.
- Applications can pin inherited behaviour with a reflection check that their session class declares no override (`getDeclaringClass()`).
- CAS test configuration is described in the README, section "CAS authentication mode".
