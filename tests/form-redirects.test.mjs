import {test} from 'node:test';
import assert from 'node:assert/strict';
import {preserve} from '../tools/form-attribution/redirects.mjs';
const origin='https://www.dogtrainingelite.com';
const tags='utm_source=meta&utm_medium=paid_social&utm_campaign=Form+Check&utm_term=x%2By&utm_content=A%26B&fbclid=qa';
function run(path,location,status=301,method='GET') {
    const req=new Request(new URL(path,origin),{method});
    const res=new Response(null,{status,headers:{location,'x-example':'unchanged'}});
    const next=preserve(req,res);
    assert.equal(next.status,status);
    assert.equal(next.headers.get('x-example'),'unchanged');
    return {next,res,url:next.headers.get('location')};
}
test('keeps all five UTMs and click evidence through canonical redirects',()=>{
    for(const s of [301,302,303,307,308]){
        const {next,url}=run('/albuquerque/?'+tags+'&email=omit','/albuquerque',s);
        assert.equal(url,origin+'/albuquerque?'+tags);
        assert.match(next.headers.get('cache-control'),/no-store/);
    }
});
test('preserves studio selection and fragments without duplicating supplied tags',()=>{
    const {url}=run('https://dogtrainingelite.com/chitown?'+tags,'/chicago?location=chitown&utm_source=meta#top');
    assert.equal(url,origin.replace('www.','')+'/chicago?location=chitown&'+tags+'#top');
});
test('leaves unrelated destinations, logins, conflicts, non-redirects and POST alone',()=>{
    for(const args of [['/a?'+tags,'https://example.org/b'],['/a?'+tags,'/wp-admin/'],['/a?'+tags,'/a'],
        ['/a?'+tags,'/b?utm_campaign=Other'],['/a','/b'],['/a?utm_source=a&utm_source=b','/b'],
        ['/a?utm_term=%0D%0A','/b'],['/a?'+tags,'/b',200],['/a?'+tags,'/b',302,'POST']]){
        const {next,res}=run(...args);assert.equal(next,res);
    }
});

test('Denver inquiry pages stay with the local site', async () => {
    const {readFileSync} = await import('node:fs');
    const theme = readFileSync(new URL('../inc/mirror.php',import.meta.url),'utf8');
    for (const page of ['contact','get-started']) {
        assert.equal(theme.includes("'/denver/"+page+"' => '/"+page+"'"),false);
    }
});
