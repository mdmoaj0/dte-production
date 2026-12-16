<?php

/**
 * Preserve inquiry attribution in the browser and give Vendasta a same-origin
 * form URL carrying the selected values. The public page URL stays untouched.
 */
function dte_attribution_prepare_page($html, $path) {
    if (strpos($html, 'id="dte-form-attribution"') !== false ||
        !preg_match('#</head\s*>#i', $html) ||
        !preg_match('#<body\b[^>]*>#i', $html, $body, PREG_OFFSET_CAPTURE)) {
        return $html;
    }

    $scope = '';
    if (function_exists('dte_match_location_prefix') && dte_match_location_prefix($path)) {
        $scope = explode('/', trim($path, '/'))[0];
    }

    $script = <<<'DTE_ATTRIBUTION'
(function () {
    const script = document.currentScript;
    const origin = location.origin;
    const scope = script.dataset.scope || '';
    const key = 'dte.inquiry-attribution.v1:' + scope;
    const lifetime = 30 * 60 * 1000;
    const fields = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
    const clickKeys = ['gclid', 'gbraid', 'wbraid', 'msclkid', 'fbclid', 'ttclid', 'dclid', 'gad_source', 'gad_campaignid'];
    const searchHosts = new Set(['google.com', 'google.ca', 'google.co.uk', 'bing.com', 'duckduckgo.com',
        'ecosia.org', 'search.yahoo.com', 'search.brave.com']);

    function mayStore() {
        if (navigator.globalPrivacyControl === true) return false;
        let consent;
        for (const entry of Array.isArray(window.dataLayer) ? window.dataLayer : []) {
            if (entry?.[0] === 'consent' && ['default', 'update'].includes(entry[1])) {
                consent = entry[2]?.analytics_storage ?? consent;
            }
        }
        return consent !== 'denied';
    }

    function storage(name, action) {
        try { return action(window[name]); }
        catch { return undefined; }
    }

    function utms(params) {
        const result = {};
        for (const name of fields) {
            const values = params.getAll(name);
            const value = values[0]?.trim();
            if (values.length === 1 && value && value.length <= 500 && !/[\x00-\x1f\x7f]/.test(value)) {
                result[name] = value;
            }
        }
        return result;
    }

    function hasCampaign(params) {
        return fields.some(name => params.has(name)) || clickKeys.some(name => params.has(name));
    }

    function fromStorage(name, storageKey = key) {
        return storage(name, area => {
            const record = JSON.parse(area.getItem(storageKey) || 'null');
            const age = Date.now() - record?.time;
            if (!Number.isFinite(age) || age < 0 || age >= lifetime || !record.values ||
                typeof record.values !== 'object' || Array.isArray(record.values)) {
                area.removeItem(storageKey);
                return undefined;
            }
            const values = utms(new URLSearchParams(record.values));
            if (!Object.keys(values).length && searchHosts.has(record.values.referrer_host)) {
                values.referrer_host = record.values.referrer_host;
            }
            return { time: record.time, values };
        });
    }

    const page = new URL(location.href);
    let referrer;
    try { referrer = new URL(document.referrer); } catch { /* Direct or restricted referrer. */ }

    // Only hand a national touch to a studio on an actual same-site navigation.
    // No visitor, form or click identifiers are created. Vendasta records originUrl
    // and assigns the submission ID used by the delivery webhook.
    const nationalKey = 'dte.inquiry-attribution.v1:';
    const lastScopeKey = 'dte.inquiry-last-scope.v1';
    const previousScope = mayStore() && storage('sessionStorage', area => area.getItem(lastScopeKey));
    const fromNational = scope && referrer?.origin === origin &&
        (referrer.pathname === '/' || previousScope === '');
    function forget() {
        for (const name of ['sessionStorage', 'localStorage']) {
            storage(name, area => {
                const remove = [key, nationalKey, lastScopeKey];
                for (let i = 0; i < area.length; i++) {
                    const item = area.key(i);
                    if (item?.startsWith(nationalKey)) remove.push(item);
                }
                for (const item of remove) area.removeItem(item);
            });
        }
    }

    function capture() {
        if (!mayStore()) {
            forget();
            return {};
        }

        storage('sessionStorage', area => area.setItem(lastScopeKey, scope));
        let values;
        if (hasCampaign(page.searchParams)) {
            // Campaign and click-only arrivals both supersede an earlier touch.
            values = utms(page.searchParams);
        } else if (referrer && /^https?:$/.test(referrer.protocol) && referrer.origin !== origin) {
            const host = referrer.hostname.replace(/^www\./, '');
            values = searchHosts.has(host) ? { referrer_host: host } : {};
        }

        if (values) {
            const record = JSON.stringify({ time: Date.now(), values });
            storage('sessionStorage', area => area.setItem(key, record));
            storage('localStorage', area => area.setItem(key, record));
            return values;
        }

        if (fromNational) {
            // The referring home page is more specific than shared storage across tabs.
            const national = referrer.pathname === '/' && hasCampaign(referrer.searchParams)
                ? { time: Date.now(), values: utms(referrer.searchParams) }
                : fromStorage('sessionStorage', nationalKey) ||
                    (referrer.pathname === '/' && fromStorage('localStorage', nationalKey));
            if (national) {
                const encoded = JSON.stringify(national);
                storage('sessionStorage', area => area.setItem(key, encoded));
                storage('localStorage', area => area.setItem(key, encoded));
                return national.values;
            }
        }

        const tab = fromStorage('sessionStorage');
        if (tab) return tab.values;

        // A same-location tagged referrer can identify the new tab's source more precisely
        // than the shared last touch. The referrer's path and raw click IDs are never stored.
        if (referrer?.origin === origin && hasCampaign(referrer.searchParams) &&
            (scope ? referrer.pathname.split('/')[1] === scope : referrer.pathname === '/')) {
            const evidence = utms(referrer.searchParams);
            storage('sessionStorage', area => area.setItem(key, JSON.stringify({ time: Date.now(), values: evidence })));
            return evidence;
        }

        const shared = fromStorage('localStorage');
        if (!shared) return {};
        storage('sessionStorage', area => area.setItem(key, JSON.stringify(shared)));
        return shared.values;
    }

    let current = capture();
    window.addEventListener('dte:analytics-consent', () => { current = capture(); });
    // A consent manager may publish an update after this script runs.
    window.addEventListener('pagehide', () => {
        if (!mayStore() || (!Object.keys(current).length && hasCampaign(page.searchParams))) capture();
    });

    function restoreEmbed(template, source) {
        const embed = document.createElement('script');
        for (const attr of source.attributes) embed.setAttribute(attr.name, attr.value);
        template.replaceWith(embed);
    }

    window.dteMountAttributionForm = function (template) {
        const source = template?.content?.querySelector('script[data-crm-form-widget][data]');
        if (!source) return;
        if (!mayStore()) current = capture();
        if (!mayStore() || hasCampaign(page.searchParams) || !Object.keys(current).length) {
            restoreEmbed(template, source);
            return;
        }

        const frame = document.createElement('iframe');
        const frameUrl = new URL('/dte-vendasta-form-frame/', origin);
        frameUrl.search = new URLSearchParams(current).toString();
        frame.title = 'Dog training inquiry form';
        frame.style.cssText = 'display:block;width:100%;height:28rem;border:0';
        frame.src = frameUrl.href;
        frame.addEventListener('load', () => {
            frame.contentWindow?.postMessage({
                type: 'dte-attribution-form-mount',
                data: source.getAttribute('data'),
                hideSubmit: source.getAttribute('hide-submit') === 'true',
            }, origin);
        }, { once: true });

        const stop = window.setTimeout(() => {
            window.removeEventListener('message', onMessage);
            frame.remove();
            restoreEmbed(template, source);
        }, 10000);
        function onMessage(event) {
            if (event.origin !== origin || event.source !== frame.contentWindow ||
                event.data?.type !== 'dte-attribution-form-size') return;
            const height = Number(event.data.height);
            // A ready widget in a hidden popup reports zero until the popup opens.
            if (!Number.isFinite(height) || height < 0) return;
            window.clearTimeout(stop);
            if (height === 0) return;
            frame.style.height = Math.ceil(height) + 'px';
        }
        window.addEventListener('message', onMessage);
        template.before(frame);
    };
})();
DTE_ATTRIBUTION;

    $scope_attr = esc_attr($scope);
    $head = '<script id="dte-form-attribution" data-version="2" data-scope="' . $scope_attr . '" nitro-exclude>' .
        $script . '</script>';
    $offset = $body[0][1] + strlen($body[0][0]);
    $document_head = preg_replace_callback('#</head\s*>#i', static function ($match) use ($head) {
        return $head . $match[0];
    }, substr($html, 0, $offset), 1);

    return $document_head . preg_replace_callback('#<script\b[^>]*>\s*</script\s*>#i', static function ($match) {
        $tag = $match[0];
        if (!preg_match('#\sdata-crm-form-widget(?:\s|=|>)#i', $tag) ||
            !preg_match('#\ssrc=["\x27]https://www\.cdnstyles\.com/static/custom_form_widget/v1/custom_form\.widget\.js["\x27]#i', $tag) ||
            !preg_match('#\sdata=["\x27][A-Za-z0-9+/=]{1,8192}["\x27]#', $tag)) {
            return $tag;
        }

        // A collector error must never hide the only copy of the form.
        return '<template>' . $tag . '</template>' .
            '<script nitro-exclude>(function(t){try{window.dteMountAttributionForm(t);}' .
            'catch(e){if(t.isConnected){var s=t.content.querySelector("script"),n=document.createElement("script");' .
            'for(var i=0;i<s.attributes.length;i++){var a=s.attributes[i];n.setAttribute(a.name,a.value);}' .
            't.replaceWith(n);}}})(document.currentScript.previousElementSibling);</script>';
    }, substr($html, $offset));
}

function dte_attribution_form_frame($path) {
    if ($path !== '/dte-vendasta-form-frame') {
        return;
    }
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    status_header(200);
    nocache_headers();
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Frame-Options: SAMEORIGIN');
    echo <<<'DTE_ATTRIBUTION_FRAME'
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dog training inquiry form</title>
<style>body{margin:0;display:flow-root}</style>
</head>
<body>
<script>
(function () {
    if (window.parent === window) return;
    const origin = location.origin;
    function mount(event) {
        const message = event.data;
        if (event.origin !== origin || event.source !== window.parent ||
            message?.type !== 'dte-attribution-form-mount' ||
            typeof message.data !== 'string' || !/^[A-Za-z0-9+/=]{1,8192}$/.test(message.data)) return;
        try {
            const config = JSON.parse(atob(message.data));
            if (!/^FormConfigID-[a-z0-9-]+$/i.test(config.formId ?? '') ||
                (config.baseURL && new URL(config.baseURL).origin !== 'https://forms-prod.apigateway.co')) return;
        } catch {
            return;
        }

        window.removeEventListener('message', mount);
        const embed = document.createElement('script');
        embed.setAttribute('data-crm-form-widget', '');
        embed.setAttribute('data', message.data);
        if (message.hideSubmit === true) embed.setAttribute('hide-submit', 'true');
        embed.src = 'https://www.cdnstyles.com/static/custom_form_widget/v1/custom_form.widget.js';

        function resize() {
            window.parent.postMessage({
                type: 'dte-attribution-form-size',
                height: document.body.getBoundingClientRect().height,
            }, origin);
        }

        const observer = new MutationObserver(() => {
            const root = document.querySelector('.crm-form-host')?.shadowRoot;
            if (!root?.querySelector('form')) return;
            observer.disconnect();
            new ResizeObserver(resize).observe(document.body);
            resize();

            let succeeded = false;
            new MutationObserver(() => {
                const success = Boolean(root.querySelector('.success-page'));
                if (success && !succeeded) {
                    window.parent.postMessage({ event: 'dte_vendasta_form_success' }, origin);
                }
                succeeded = success;
            }).observe(root, { childList: true, subtree: true });
        });
        observer.observe(document.body, { childList: true });
        document.body.append(embed);
    }
    window.addEventListener('message', mount);
})();
</script>
</body>
</html>
DTE_ATTRIBUTION_FRAME;
    exit;
}
