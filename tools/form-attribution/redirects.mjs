// Cloudflare Snippet, deployed separately from WordPress.
// Keep acquisition parameters through same-site canonical and legacy redirects.
const names = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
    'gclid', 'gbraid', 'wbraid', 'msclkid', 'fbclid', 'ttclid', 'dclid', 'gad_source', 'gad_campaignid'];

function publicPage(url) {
    return ['dogtrainingelite.com', 'www.dogtrainingelite.com'].includes(url.hostname) &&
        !url.port && !url.username && !url.password && /^\/[a-z0-9/_-]*$/i.test(url.pathname) &&
        !/^\/(?:wp-|admin(?:\/|$)|api(?:\/|$)|oauth|login|logout|account(?:\/|$)|dte-vendasta-form-frame)/i.test(url.pathname);
}

export function preserve(request, response) {
    if (!['GET', 'HEAD'].includes(request.method) || ![301,302,303,307,308].includes(response.status)) return response;
    const location = response.headers.get('Location');
    if (!location || request.url.length > 8192) return response;
    const from = new URL(request.url);
    const to = new URL(location, from);
    if (!publicPage(from) || !publicPage(to) || to.protocol !== 'https:') return response;
    const incoming = from.searchParams;
    const additions = new URLSearchParams();
    for (const name of names) {
        const values = incoming.getAll(name);
        // Never mix conflicting campaigns or pass ambiguous values.
        if (to.searchParams.has(name)) {
            if (values.length !== 1 || to.searchParams.get(name) !== values[0]) return response;
            continue;
        }
        if (values.length === 1 && values[0].trim() && values[0].length <= 500 &&
            !/[\x00-\x1f\x7f]/.test(values[0])) additions.append(name, values[0]);
    }
    const query = additions.toString();
    if (!query) return response;
    to.search += (to.search ? '&' : '?') + query;
    if (to.href.length > 8192 || (from.origin === to.origin && from.pathname === to.pathname)) return response;
    const updated = new Response(response.body, response);
    updated.headers.set('Location', to.href);
    updated.headers.set('Cache-Control', 'private, no-store, max-age=0');
    return updated;
}

export default {
    async fetch(request) {
        const response = await fetch(request, { redirect: 'manual' });
        try { return preserve(request, response); }
        catch { return response; }
    }
};
