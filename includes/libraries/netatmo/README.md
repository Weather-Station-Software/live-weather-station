# Netatmo PHP SDK (bundled, modified)

This folder is a modified copy of the Netatmo PHP SDK, published by Netatmo at https://github.com/Netatmo/Netatmo-API-PHP (client and exception classes, `Clients/NAApiClient.php`, `Clients/NAWSApiClient.php`). The last upstream commit is 9694823 (27 February 2025, "fix: the server replies with http2"); the copy here was taken from an earlier state and modified since. The upstream repository declares no licence file. The SDK has been bundled with this plugin since its first versions, and the changes below were made by the plugin maintainers.

## Licence

The SDK exists to call the Netatmo APIs, and Netatmo's API terms of use (https://dev.netatmo.com/legal, section "LICENSE") grant this right:

> Netatmo grants you (the licensee) a limited, non-exclusive, revocable, non-sublicensable, non-transferable license to use the Netatmo APIs (Netatmo Smart Home API and Netatmo Weather API) in order to develop and distribute applications that interoperate with Netatmo's products and services.

Weather Station uses the Netatmo Weather API only for non-commercial purposes, as these terms require. These terms cover the use of the APIs. They do not replace a licence for the SDK source code itself, which Netatmo has not published: this plugin relies on the API licence above for distributing the SDK as part of an application that interoperates with Netatmo. The code of the rest of the plugin stays under GPLv2 or later.

## Changes made to the original code

- Requests go through the WordPress HTTP API (`wp_remote_get`, `wp_remote_post`) with a bounded timeout and no redirection, instead of the original cURL code.
- The OAuth `state` is random and checked (`verifyState()`), and the authorization code is never read from the request by the SDK.
- Handling of the Netatmo rate limit (`Retry-After`).
- Tokens renewed by one process at a time, from the tokens currently stored.
- `getData()` and `getHCData()` send named parameters, and the favorite stations are not requested by default.
- Compatibility with PHP 8.1 and later.
- Removed unused code, including the password grant (Netatmo no longer accepts it).

See the git history of this folder for the exact changes.
