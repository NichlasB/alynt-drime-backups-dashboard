import assert from 'node:assert/strict';
import {execFileSync, spawn} from 'node:child_process';
import {once} from 'node:events';
import {readFileSync} from 'node:fs';
import {request as httpRequest} from 'node:http';
import {setTimeout as delay} from 'node:timers/promises';
import {performance} from 'node:perf_hooks';
import {classifyFirstResponse, dashboardFixturePath as path, fixtureResponseBodyLimit} from './source-policy-fpm-response-checkpoint.mjs';

const profile = process.env.ADB_PROFILE;
const checkpoint = process.env.ADB_LOGIN_FORM_CHECKPOINT === '1';
const fixture = process.env.ADB_FIXTURE;
const files = ['-f', 'scripts/ci/source-policy-fpm-compose.yml'];
if (profile === 'm') files.push('-f', 'scripts/ci/source-policy-fpm-mysql.yml');
const compose = ['compose', '--env-file', fixture + '/credentials', ...files];
const origin = 'http://127.0.0.1:18777';
const login = '/wp-login.php';
const option = 'alynt_drime_backups_dashboard_source_policies';
const expected = profile === 'l' ? '7.1.4/8.5.12/fpm-fcgi' : '6.0/7.4.30/fpm-fcgi';
let stage = 'setup';
let deadline = performance.now() + 60000;
let exchanges = 0;

function command(args, input, timeout = 5000) {
    try {
        return execFileSync('docker', [...compose, ...args], {input, encoding: 'utf8', timeout, maxBuffer: 65536, stdio: ['pipe', 'pipe', 'pipe']}).trim();
    } catch {
        throw new Error('owned fixture command failed');
    }
}
function sql(query) {
    const client = profile === 'l' ? 'mariadb' : 'mysql';
    return command(['exec', '-T', 'db', 'sh', '-ec', 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec ' + client + ' -uroot --protocol=socket -NB adb_owned'], query);
}
function readback() {
    const rows = sql("SELECT HEX(option_value) FROM wp_options WHERE option_name='" + option + "';");
    return Buffer.from(rows, 'hex').toString('utf8');
}
async function holdPolicyLock(callback) {
    const client = profile === 'l' ? 'mariadb' : 'mysql';
    const child = spawn('docker', [...compose, 'exec', '-T', 'db', 'sh', '-ec', 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec ' + client + ' -uroot --protocol=socket -NB --unbuffered adb_owned'], {stdio: ['pipe', 'pipe', 'ignore'], timeout: 5000});
    const done = once(child, 'close');
    let rows = '';
    let ready;
    const held = new Promise(resolve => { ready = resolve; });
    child.stdout.on('data', data => {
        rows += data;
        if (rows.includes('held\n')) ready(true);
    });
    child.stdin.end("START TRANSACTION; SELECT 'held' FROM wp_options WHERE option_name='" + option + "' FOR UPDATE; DO SLEEP(3); ROLLBACK;");
    try {
        assert.equal(await Promise.race([held, done.then(() => false), delay(1000, false)]), true);
        await callback();
    } finally {
        const [code] = await done;
        assert.equal(code, 0);
    }
}
function countEvents() {
    try { return readFileSync(fixture + '/evidence/commits', 'utf8').trimEnd().split('\n').length; }
    catch (error) { if (error.code === 'ENOENT') return 0; throw error; }
}
async function request(url, jar = new Map(), data, phase, observer) {
    assert.ok(++exchanges <= 64 && performance.now() < deadline);
    assert.ok(url.startsWith('/') && !url.startsWith('//'));
    const body = data ? new URLSearchParams(data).toString() : '';
    assert.ok(Buffer.byteLength(body) <= 16384);
    const headers = {host: '127.0.0.1:18777', cookie: Array.from(jar.values()).join('; ')};
    if (phase) headers['x-adb-fixture-phase'] = phase;
    if (data) Object.assign(headers, {'content-type': 'application/x-www-form-urlencoded', 'content-length': Buffer.byteLength(body)});
    const signal = AbortSignal.timeout(5000);
    observer?.deadline(signal);
    const response = await new Promise((resolve, reject) => {
        const client = httpRequest({socketPath: fixture + '/proxy/http.sock', path: url, method: data ? 'POST' : 'GET',
            headers, maxHeaderSize: 32768, signal}, message => {
            observer?.headers();
            resolve(message);
        });
        client.on('error', reject);
        client.end(body);
    });
    if (!observer) {
        for (const cookie of response.headers['set-cookie'] ?? []) {
            const pair = cookie.split(';', 1)[0];
            jar.set(pair.split('=', 1)[0], pair);
        }
    }
    const chunks = [];
    const bodyLimit = fixtureResponseBodyLimit(url, checkpoint);
    let length = 0;
    for await (const chunk of response) {
        length += chunk.length;
        if (length > bodyLimit) {
            observer?.bodyLimit();
            throw new Error('response bound');
        }
        if (!observer) chunks.push(chunk);
    }
    if (observer) return {status: response.statusCode};
    return {html: Buffer.concat(chunks).toString('utf8'), status: response.statusCode, runtime: response.headers['x-adb-fixture-profile'], otherNonce: response.headers['x-adb-fixture-wrong-action']};
}
async function session(user, mark = () => {}) {
    const jar = new Map();
    mark('login-get');
    await request(login, jar);
    mark('login-post');
    const signed = await request(login, jar, {
        log: user, pwd: process.env.ADB_ADMIN_PASSWORD, 'wp-submit': 'Log In', testcookie: '1',
        redirect_to: origin + path(1),
    });
    mark('login-redirect');
    assert.equal(signed.status, 302);
    mark('login-session-cookie');
    assert.ok([...jar.keys()].some(key => /^wordpress_logged_in_/.test(key)));
    return jar;
}
async function form(id, jar, mark = () => {}) {
    mark('dashboard-get');
    const response = await request(path(id), jar);
    mark('dashboard-status');
    assert.equal(response.status, 200);
    mark('dashboard-runtime');
    assert.equal(response.runtime, expected);
    mark('policy-form-present');
    const policy = [...response.html.matchAll(/<form\b[\s\S]*?<\/form>/g)].find(([html]) => html.includes('value="update_source_policy"'));
    assert.ok(policy, 'real revision form is unavailable');
    const data = Object.fromEntries([...policy[0].matchAll(/name="([a-z0-9_]+)" value="([^"]*)"/g)].map(([, key, value]) => [key, value]));
    mark('policy-form-revision');
    assert.match(data.source_policy_revision, /^[a-f0-9]{64}$/);
    mark('policy-form-nonce');
    assert.ok(data._wpnonce);
    mark('policy-form-site');
    assert.equal(data.dashboard_site_id, String(id));
    return data;
}
async function post(jar, payload, phase) {
    return request(path(Number(payload.dashboard_site_id) || 1), jar, payload, phase);
}
async function race(left, leftData, right, rightData, phase, count) {
    stage = phase;
    const [a, b] = await Promise.all([post(left, leftData, phase), post(right, rightData, phase)]);
    const outcomes = [a, b].map(row => {
        assert.equal(row.status, 200);
        return row.html.includes('Your change was not saved');
    });
    assert.equal(outcomes.filter(Boolean).length, 1);
    assert.equal(readFileSync(fixture + '/evidence/' + phase, 'utf8'), 'ready\nready\n');
    assert.equal(countEvents(), count);
    return outcomes[0] ? rightData : leftData;
}
async function run() {
    assert.ok(!checkpoint || profile === 'l');
    let ready = false;
    stage = 'private proxy and pre-install HTTP';
    const bootDeadline = deadline - 25000; // Preserve install time in the single setup budget.
    for (let i = 0; i < 10 && !ready && performance.now() + 5000 < bootDeadline; ++i) {
        try {
            const r = await request(login);
            ready = r.status === 302; // Empty WordPress redirects to its installer.
        } catch { /* Wait for the owned stack only; no qualification retry. */ }
        if (!ready) await delay(3000);
    }
    assert.ok(ready);
    stage = 'owned database version';
    assert.match(sql('SELECT VERSION();'), profile === 'l' ? /^10\.11\.18-MariaDB/ : /^8\.4\.8(?:$|[-+])/);
    stage = 'empty installation and seeded records';
    const seeded = command(['exec', '-T', '-e', 'ADB_ADMIN_PASSWORD', 'wordpress', 'php', '/var/www/html/wp-content/plugins/alynt-drime-backups-dashboard/scripts/ci/source-policy-fpm-seed.php'], '', 20000);
    stage = 'seed-completion-marker';
    assert.equal(seeded.split(/\r?\n/).at(-1), 'owned fixtures ready');
    stage = 'setup-time-budget';
    assert.ok(performance.now() < deadline);
    deadline = performance.now() + 60000;
    const mark = role => step => { stage = role + ':' + step; };
    const a = await session('fixture-admin', mark('first-admin'));
    const b = await session('fixture-second', mark('second-admin'));
    const viewer = await session('fixture-viewer', mark('viewer'));
    if (checkpoint) {
        const receipt = await classifyFirstResponse(observer => request(path(1), a, undefined, undefined, observer));
        console.log(JSON.stringify(receipt));
        if (receipt.failure_category !== 'none') process.exitCode = 1;
        return;
    }
    const a1 = await form(1, a, mark('first-admin'));
    const b1 = await form(1, b, mark('second-admin'));
    stage = 'shared-policy-revision';
    assert.equal(a1.source_policy_revision, b1.source_policy_revision);
    stage = 'initial-policy-row-absent';
    assert.equal(sql("SELECT COUNT(*) FROM wp_options WHERE option_name='" + option + "';"), '0');
    stage = 'auth and input denials';
    const wrongAction = (await request(path(1), a)).otherNonce;
    assert.match(wrongAction, /^[a-z0-9]{10}$/);
    const otherSession = await session('fixture-admin');
    for (const [jar, body, status] of [[new Map(), a1, 302], [viewer, a1, 403], [b, a1, 200], [otherSession, a1, 200], [a, {...a1, _wpnonce: wrongAction}, 200], [a, {...a1, source_policy_revision: 'invalid'}, 200], [a, {...a1, dashboard_site_id: '0'}, 200]]) {
        const denial = await post(jar, body);
        assert.equal(denial.status, status);
        assert.equal(readback(), '');
        assert.equal(countEvents(), 0);
    }
    await race(a, a1, b, b1, 'create', 1);
    const committed = readback();
    assert.match(committed, /i:1;a:1:\{s:7:"wpvivid";s:17:"external_optional";\}/);
    stage = 'stale-edit conflict';
    const stale = await post(a, a1);
    assert.equal(stale.status, 200);
    assert.ok(stale.html.includes('Your change was not saved'));
    assert.equal(readback(), committed);
    assert.equal(countEvents(), 1);
    console.log(JSON.stringify({profile, genuine_save: true, stale_edit_conflict: true}));
    stage = 'no-op';
    const fresh = await form(1, a);
    assert.notEqual(fresh.source_policy_revision, a1.source_policy_revision);
    const bytes = readback();
    await post(a, {...fresh, source_mode: 'external_optional'});
    assert.equal(readback(), bytes);
    assert.equal(countEvents(), 1);
    stage = 'unrelated policy';
    await post(a, await form(3, a));
    assert.match(readback(), /i:3;a:1:/);
    const actual1 = await form(1, a), actual2 = await form(2, b);
    const winner = await race(a, actual1, b, actual2, 'cross', 3);
    assert.match(readback(), /i:3;a:1:/);
    assert.equal(readback().includes('i:1;a:1:'), winner.dashboard_site_id === '2');
    assert.equal(readback().includes('i:2;a:1:'), winner.dashboard_site_id === '2');
    const s1 = await form(1, a), s2 = await form(1, b);
    await race(a, s1, b, s2, 'same', 4);
    stage = 'bounded physical row lock';
    const locked = await form(1, a);
    const lockedBefore = readback();
    await holdPolicyLock(async () => {
        const result = await post(a, locked);
        assert.equal(result.status, 200);
        assert.ok(result.html.includes('monitoring policy could not be saved safely'));
    });
    assert.equal(readback(), lockedBefore);
    assert.equal(countEvents(), 4);
    stage = 'honest post-acknowledgement uncertainty';
    const before = readback();
    const uncertain = await post(a, await form(1, a), 'uncertain');
    assert.ok(uncertain.html.includes('may have been saved'));
    assert.notEqual(readback(), before);
    assert.match(readback(), /i:3;a:1:/);
    assert.equal(countEvents(), 5);
    assert.equal(sql("SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE USER='adb_owned';"), '0');
    console.log(JSON.stringify({profile, runtime: expected, exchanges, receipts: 5, application_http: true, production_ready: false}));
}

try {
    await run();
} catch {
    console.error('Owned acceptance refused at ' + stage);
    process.exitCode = 1;
}
