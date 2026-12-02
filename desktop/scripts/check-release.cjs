'use strict';
// Do not generate an installer that cannot provision and preserve a local database.
console.error('Windows release is not ready: bundled runtimes, offline VC++ installation, MySQL first-run provisioning, production process supervision, and upgrade/restore validation remain to be implemented and tested on Windows.');
process.exitCode = 1;
