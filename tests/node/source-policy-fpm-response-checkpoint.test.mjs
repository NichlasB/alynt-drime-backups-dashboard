import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import test from 'node:test';
import {classifyFirstResponse} from '../../scripts/ci/source-policy-fpm-response-checkpoint.mjs';

const privateMarker = 'DO NOT RETAIN BODY, COOKIES OR ERROR DETAILS';
const fail = code => { throw Object.assign(new Error(privateMarker), {code, rawPacket: privateMarker}); };
const cases = [
    ['completed response', true, 'none', o => { o.headers(); return {status: 200, html: privateMarker}; }],
    ['non-200 response', true, 'unexpected_response', o => { o.headers(); return {status: 502, html: privateMarker}; }],
    ['missing arrival callback', false, 'unexpected_response', () => ({status: 200})],
    ['header cap', false, 'header_limit', () => fail('HPE_HEADER_OVERFLOW')],
    ['body cap', true, 'body_limit', o => { o.headers(); o.bodyLimit(); fail(); }],
    ['socket error before response', false, 'socket_error', () => fail('ECONNRESET')],
    ['socket error after headers', true, 'premature_close', o => { o.headers(); fail('ECONNRESET'); }],
    ['unavailable local socket', false, 'socket_error', () => fail('ENOENT')],
    ['unknown code does not become output', false, 'other', () => fail(privateMarker)],
    ...[false, true].map(arrived => ['deadline with arrival=' + arrived, arrived, 'deadline', o => {
        if (arrived) o.headers();
        const controller = new AbortController();
        o.deadline(controller.signal);
        controller.abort();
        fail(arrived ? 'ECONNRESET' : 'ABORT_ERR');
    }]),
];

for (const [name, headers_arrived, failure_category, read] of cases) {
    test(name, async () => {
        let calls = 0;
        const receipt = await classifyFirstResponse(async observer => { calls++; return read(observer); });
        assert.deepEqual(receipt, {headers_arrived, failure_category});
        assert.equal(calls, 1);
        assert.ok(!JSON.stringify(receipt).includes(privateMarker));
    });
}

test('checkpoint uses one GET and returns before all form/save acceptance', () => {
    const source = readFileSync(new URL('../../scripts/ci/source-policy-fpm-http.mjs', import.meta.url), 'utf8');
    const checkpoint = source.match(/    if \(checkpoint\) \{\r?\n([\s\S]*?)\r?\n    \}/);
    assert.ok(checkpoint);
    assert.match(checkpoint[1], /classifyFirstResponse\(observer => request\(path\(1\), a, undefined, undefined, observer\)\)/);
    assert.equal((checkpoint[1].match(/\brequest\(/g) ?? []).length, 1);
    assert.match(checkpoint[1], /return;$/);
    assert.ok(checkpoint.index < source.indexOf('const a1 = await form('));
    assert.match(source, /AbortSignal\.timeout\(5000\)/);
    assert.match(source, /maxHeaderSize: 32768/);
    assert.match(source, /length > 65536/);
    assert.match(source, /if \(!observer\) chunks\.push\(chunk\)/);
    assert.match(source, /if \(observer\) return \{status: response\.statusCode\};/);
});
