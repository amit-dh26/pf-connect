'use strict';
const net = require('node:net');
const path = require('node:path');
const fs = require('node:fs');
const { spawn } = require('node:child_process');

function localOrigin(value) {
  const url = new URL(value);
  if (url.protocol !== 'http:' || url.hostname !== '127.0.0.1' || !url.port || url.username || url.password || url.pathname !== '/' || url.search || url.hash) {
    throw new Error('PFConnect requires an HTTP origin on 127.0.0.1 with an explicit port.');
  }
  return url.origin;
}
function isApplicationUrl(value, origin) {
  try { return new URL(value).origin === localOrigin(origin); } catch { return false; }
}
function freePort() {
  return new Promise((resolve, reject) => {
    const server = net.createServer();
    server.once('error', reject);
    server.listen(0, '127.0.0.1', () => {
      const port = server.address().port;
      server.close(error => error ? reject(error) : resolve(port));
    });
  });
}
async function waitForApplication(origin, { timeout = 20000, exited = () => false } = {}) {
  const deadline = Date.now() + timeout;
  while (Date.now() < deadline) {
    if (exited()) throw new Error('The local PHP process stopped before PFConnect was ready.');
    try {
      const response = await fetch(`${localOrigin(origin)}/desktop-health`, { signal: AbortSignal.timeout(1000), redirect: 'error' });
      if (response.ok && (await response.json()).application === 'PFConnect') return;
    } catch { /* The server may still be starting. */ }
    await new Promise(resolve => setTimeout(resolve, 150));
  }
  throw new Error('PFConnect could not start. Check the local MySQL configuration and Laravel logs.');
}
async function stopProcess(child) {
  if (child.exitCode !== null || child.signalCode !== null) return;
  await new Promise(resolve => {
    const timer = setTimeout(() => { child.kill('SIGKILL'); resolve(); }, 5000);
    child.once('exit', () => { clearTimeout(timer); resolve(); });
    child.kill('SIGTERM');
  });
}
async function startDevelopment({ appPath, php = process.env.PFCONNECT_PHP || 'php', onFailure = () => {} }) {
  if (!fs.existsSync(path.join(appPath, 'vendor', 'autoload.php'))) throw new Error('Run composer install in app/ first.');
  if (!fs.existsSync(path.join(appPath, '.env'))) throw new Error('Configure app/.env and run the Laravel migrations first.');
  const port = await freePort();
  const origin = localOrigin(`http://127.0.0.1:${port}`);
  const router = path.join(appPath, 'vendor', 'laravel', 'framework', 'src', 'Illuminate', 'Foundation', 'resources', 'server.php');
  const child = spawn(php, ['-S', `127.0.0.1:${port}`, router], {
    cwd: path.join(appPath, 'public'), windowsHide: true,
    env: { ...process.env, APP_URL: origin, APP_ENV: 'local', APP_DEBUG: 'false' },
    stdio: ['ignore', 'ignore', 'pipe'],
  });
  let failed = false;
  let stopping = false;
  let ready = false;
  child.stderr.on('data', () => {});
  child.once('error', () => { failed = true; if (ready && !stopping) onFailure(); });
  child.once('exit', () => { failed = true; if (ready && !stopping) onFailure(); });
  try { await waitForApplication(origin, { exited: () => failed }); ready = true; }
  catch (error) { await stopProcess(child); throw error; }
  return { origin, stop: async () => { stopping = true; await stopProcess(child); } };
}
module.exports = { localOrigin, isApplicationUrl, freePort, waitForApplication, startDevelopment };
