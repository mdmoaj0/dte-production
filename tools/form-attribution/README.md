# Form redirects

WordPress can receive a query with campaign fields already removed. The browser then follows a redirect without those fields. This Cloudflare Snippet adds missing campaign parameters on eligible redirects. It does not choose a destination or store tracking values.

The snippet lives in the dogtrainingelite.com Cloudflare zone as dte_form_redirects. Deploy redirects.mjs as its main module. The theme upload does not deploy it. Limit the rule to the expression below.

```
(http.host in {"dogtrainingelite.com" "www.dogtrainingelite.com"} and http.request.method in {"GET" "HEAD"} and http.request.uri.path matches "^/[A-Za-z0-9/_-]*$" and not starts_with(http.request.uri.path, "/wp-") and http.request.uri.query matches "(^|&)(utm_(source|medium|campaign|term|content)|gclid|gbraid|wbraid|msclkid|fbclid|ttclid|dclid|gad_source|gad_campaignid)=")
```

Run `node --test tests/form*.test.mjs`. Check a trailing slash, an alias with a location selector and an untagged page. To roll back the edge change, disable only this snippet rule. Leave the WordPress form collector and other redirect rules in place.
