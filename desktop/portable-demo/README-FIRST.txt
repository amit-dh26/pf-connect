PFConnect - Portable Windows Demo - 0.6.3-demo (29 November 2026)

QUICK START
1. Copy this ZIP to a Windows 10/11 x64 PC and extract ALL files to a short,
   writable path, for example C:\PFConnectDemo. Do not run inside the ZIP.
2. Double-click Start-PFConnect.cmd. First startup initializes a private MySQL
   database, applies migrations, and adds fictional demo records. Allow a few
   minutes. Your default browser opens automatically when ready.
3. Login: demo@pfconnect.test
   Password: PFConnect-Demo-2026!
4. KEEP the startup window open. To finish, double-click Stop-PFConnect.cmd
   and wait until the startup window reports "PFConnect stopped".

If PHP or MySQL cannot load a Visual C++ DLL, use Install-Prerequisite.cmd.
This opens Microsoft's official x64 runtime download. Install it once, then
start PFConnect again. This prerequisite may need internet and administrator
approval. PHP, MySQL, Composer, Node, Electron and Chrome installations are
otherwise unnecessary. Application use is offline after setup.

CURRENT FEATURES
Company/employee forms, supporting master lists, employee CSV import,
manual monthly attendance/wages, standard capped PF review, approval/reopen,
local ECR validation/text export, and employee register print/CSV.
Employee editing includes Save & Continue Editing, Save & Close, named
previous/next links, tab preservation and unsaved-change warnings. Numeric
spinner arrows are hidden and mouse-wheel amount changes are blocked.
Demo ECR Export is the company with complete sample October 2026 inputs.
Approve its October PF review, then validate/download a TESTONLY ECR file.
Demo identifiers are fictional. Do not upload demo files to statutory portals.

DATA AND LOGS
Each Windows login has independent data in:
%LOCALAPPDATA%\PFConnect-Demo
Database passwords and the application encryption key are generated locally.
No Linux development database, account credentials, uploads or business data
are included. First-run sample data is seeded once; later starts preserve edits.

Do not delete settings.json: it contains the encryption key needed to read
employee personal details and ECR files. When the demo is stopped, copy the
ENTIRE PFConnect-Demo data folder to back it up, including storage and mysql.
Database safety dumps before subsequent migrations are in its backups folder;
these alone are not a complete photograph/upload backup.

When reporting a problem, send a screenshot and the error text from the
startup window or logs. Do not send settings.json or the full database.

TEST BUILD LIMITATIONS
This package was assembled on Linux. Windows binaries were downloaded from
PHP.net and MySQL.com and checked against their published checksums. Native
Windows first-run, permissions, antivirus and shutdown still need PC testing.
This is a portable browser demo, not the final Electron/NSIS installer.
The local demo web server binds to 127.0.0.1 only. Do not expose it to a LAN.
No portal filing, net-pay payroll, or automatic update/restore UI is included.
Close the browser tab and stop the demo before restarting Windows, replacing
application files, moving data, or copying a backup. Keep the original ZIP.
