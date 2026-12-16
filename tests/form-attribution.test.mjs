import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const php = readFileSync(new URL('../inc/form-attribution.php', import.meta.url), 'utf8');
const script = php.split("<<<'DTE_ATTRIBUTION'\n")[1].split('\nDTE_ATTRIBUTION;')[0];
const site = 'https://www.dogtrainingelite.com';
const tags = 'utm_source=Meta&utm_medium=paid_social&utm_campaign=Dog+Training&utm_term=Sit%2BStay&utm_content=Ad%26A';
function storage() {
    const map = new Map();
    return { getItem: k => map.get(k) ?? null, setItem: (k,v) => map.set(k,v),
        removeItem: k => map.delete(k), key: i => [...map.keys()][i], get length(){return map.size;} };
}

function visit({ localStorage = storage(), sessionStorage = storage(), time = 1 } = {}) {
    const state = {localStorage,sessionStorage,time};
    function load(path, scope = '', referrer = '', extra = {}) {
        let frame, embed;
        const listeners = {};
        const window = {localStorage, sessionStorage, addEventListener: (k,v)=>listeners[k]=v,
            removeEventListener: k=>delete listeners[k], setTimeout: f=>listeners.timeout=f,
            clearTimeout: ()=>delete listeners.timeout, ...extra.window};
        const document = {currentScript:{dataset:{scope}},referrer:referrer && new URL(referrer,site).href,
            createElement: tag => ({tag,style:{},contentWindow:{},addEventListener(){},remove(){frame=null;}})};
        vm.runInNewContext(script, { document,window,location:new URL(path,site),URL,URLSearchParams,
            Date:{now:()=>state.time}, navigator:extra.navigator || {} });
        window.dteMountAttributionForm({content:{querySelector:()=>({attributes:[]})},
            before: f=>frame=f, replaceWith:s=>embed=s});
        return {url:frame?.src, frame, get native(){return embed?.tag==='script';},listeners};
    }
    return Object.assign(state,{load});
}

test('all five UTMs survive national home, native template and location selection',()=>{
    const t=visit();
    t.load('/?'+tags+'&email=ignore&fbclid=private');
    t.load('/about','','/');
    t.load('/albuquerque','albuquerque','/about');
    const {url}=t.load('/albuquerque/contact','albuquerque','/albuquerque');
    assert.equal(url,site+'/dte-vendasta-form-frame/?'+tags);
});
test('a new tab can inherit a national homepage visit without sharing another studio',()=>{
    const t=visit();
    t.load('/?'+tags);
    const tab=visit({localStorage:t.localStorage});
    assert.ok(tab.load('/albuquerque/contact','albuquerque','/').url.endsWith(tags));
    assert.ok(tab.load('/denver/contact','denver','/albuquerque/contact?'+tags).native);
    assert.ok(tab.load('/contact','','/albuquerque/contact?'+tags).url.endsWith(tags));
});
test('studio campaign cannot become the national campaign',()=>{
    const t=visit();
    t.load('/albuquerque?'+tags,'albuquerque');
    assert.ok(t.load('/contact','','/albuquerque?'+tags).native);
});
test('a tagged studio or click-only arrival supersedes prior evidence',()=>{
    const t=visit();
    t.load('/?'+tags);
    assert.ok(t.load('/albuquerque?utm_source=google','albuquerque','/').native);
    assert.ok(t.load('/albuquerque/contact','albuquerque','/albuquerque').url.endsWith('?utm_source=google'));
    t.load('/albuquerque?gclid=private','albuquerque','https://google.com/');
    assert.ok(t.load('/albuquerque/contact','albuquerque','/albuquerque').native);
});
test('organic referrer carries only the allowlisted host and expires',()=>{
    const t=visit();
    t.load('/','','https://www.google.com/search?q=private');
    assert.ok(t.load('/albuquerque','albuquerque','/').url.endsWith('?referrer_host=google.com'));
    t.time+=1800000;
    assert.ok(t.load('/albuquerque/contact','albuquerque','/albuquerque').native);
    assert.ok(t.load('/','','https://google.com.example.org/').native);
});
test('denial clears DTE data across scopes and preserves unrelated storage',()=>{
    for(const extra of [{navigator:{globalPrivacyControl:true}},
        {window:{dataLayer:[['consent','update',{analytics_storage:'denied'}]]}}]){
        const t=visit();
        t.localStorage.setItem('other','safe');
        t.load('/?'+tags);
        t.load('/albuquerque','albuquerque','/');
        assert.ok(t.load('/contact','','/',extra).native);
        assert.equal(t.localStorage.length,1);
        assert.equal(t.localStorage.getItem('other'),'safe');
        assert.equal(t.sessionStorage.length,0);
    }
});
test('bad storage, duplicate tags and a failed frame all leave a native widget',()=>{
    assert.ok(visit({localStorage:null,sessionStorage:null}).load('/').native);
    const t=visit();
    t.load('/?utm_source=x&utm_source=y');
    assert.ok(t.load('/contact').native);
    t.load('/?'+tags);
    const result=t.load('/contact');
    result.listeners.timeout();
    assert.ok(result.native);
});
test('a ready widget inside a hidden modal survives the timeout and resizes on open',()=>{
    const t=visit();
    t.load('/?'+tags);
    const {frame,listeners}=t.load('/contact');
    const resize=(height,origin=site)=>listeners.message({origin,source:frame.contentWindow,
        data:{type:'dte-attribution-form-size',height}});
    resize(0,'https://example.org');
    assert.ok(listeners.timeout);
    resize(0);
    assert.equal(listeners.timeout,undefined);
    resize(451.1);
    assert.equal(frame.style.height,'452px');
});
test('an unclassified click on the national site clears an older studio campaign',()=>{
    const t=visit();
    t.load('/albuquerque?'+tags,'albuquerque');
    t.load('/?gclid=private');
    assert.ok(t.load('/albuquerque','albuquerque','/?gclid=private').native);
});
test('a tagged national link beats a newer, unrelated campaign in another tab',()=>{
    const t=visit();
    t.load('/?utm_source=other');
    const tab=visit({localStorage:t.localStorage});
    assert.ok(tab.load('/albuquerque/contact','albuquerque','/?'+tags).url.endsWith(tags));
});
