'use strict';
const { test } = require('node:test');
const assert = require('node:assert/strict');
const http = require('node:http');
const { localOrigin, isApplicationUrl, waitForApplication, startDevelopment } = require('../src/runtime.cjs');

test('only explicit IPv4 loopback HTTP origins are accepted', () => {
  assert.equal(localOrigin('http://127.0.0.1:8765'), 'http://127.0.0.1:8765');
  for (const value of ['https://example.com', 'http://0.0.0.0:8765', 'file:///tmp/test', 'http://127.0.0.1:8765/path', 'http://a:b@127.0.0.1:8765', 'http://127.0.0.1:8765/?x=1', 'http://127.0.0.1']) {
    assert.throws(() => localOrigin(value));
  }
});
test('navigation is limited to the same origin, not just a matching hostname', () => {
  const origin = 'http://127.0.0.1:8765';
  assert.ok(isApplicationUrl(`${origin}/companies/1/employees?q=abc`, origin));
  for (const url of ['http://127.0.0.1:8766/', 'https://example.com', 'javascript:alert(1)', 'file:///etc/passwd', 'http://127.0.0.1.evil.test:8765/']) assert.equal(isApplicationUrl(url, origin), false);
});
test('health check validates application identity instead of accepting another service', async t => {
  let identity = 'Other application';
  const server = http.createServer((_req, res) => { res.setHeader('Content-Type', 'application/json'); res.end(JSON.stringify({ application: identity })); });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  t.after(() => new Promise(resolve => server.close(resolve)));
  const origin = `http://127.0.0.1:${server.address().port}`;
  await assert.rejects(waitForApplication(origin, { timeout: 200 }));
  identity = 'PFConnect';
  await waitForApplication(origin);
});
test('startup aborts promptly if the child process exits', async () => {
  await assert.rejects(waitForApplication('http://127.0.0.1:12345', { exited: () => true }), /process stopped/);
});
test('missing Laravel dependencies produce an actionable error', async () => {
  await assert.rejects(startDevelopment({ appPath: '/path/that/does/not/exist' }), /composer install/);
});

test('development launcher serves Laravel and shuts down its own process', { skip: process.env.PFCONNECT_INTEGRATION !== '1' }, async () => {
  const path = require('node:path');
  const runtime = await startDevelopment({ appPath: path.resolve(__dirname, '../../app') });
  try {
    const health = await fetch(`${runtime.origin}/desktop-health`);
    assert.deepEqual(await health.json(), { application: 'PFConnect' });
    const page = await fetch(runtime.origin);
    assert.equal(page.status, 200);
    assert.match(await page.text(), /PFConnect/);
  } finally { await runtime.stop(); }
  await assert.rejects(fetch(runtime.origin, { signal: AbortSignal.timeout(1000) }));
});
