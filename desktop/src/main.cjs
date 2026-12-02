'use strict';
const { app, BrowserWindow, dialog, Menu, session } = require('electron');
const path = require('node:path');
const { isApplicationUrl, startDevelopment } = require('./runtime.cjs');
let runtime;
let quitting = false;
let mainWindow;

if (!app.requestSingleInstanceLock()) app.quit();
else {
  app.on('second-instance', () => {
    if (mainWindow) { if (mainWindow.isMinimized()) mainWindow.restore(); mainWindow.focus(); }
  });
  app.whenReady().then(async () => {
    try {
      if (app.isPackaged) throw new Error('This foundation build has no Windows runtime provisioner yet. Use the development launcher.');
      runtime = await startDevelopment({
        appPath: path.resolve(__dirname, '../../app'),
        onFailure: () => { dialog.showErrorBox('PFConnect stopped', 'The local application process stopped. Reopen PFConnect to restart it.'); app.quit(); },
      });
      const localSession = session.fromPartition('pfconnect-local');
      localSession.setPermissionRequestHandler((_contents, _permission, callback) => callback(false));
      localSession.setPermissionCheckHandler(() => false);
      localSession.webRequest.onBeforeRequest((details, callback) => {
        callback({ cancel: !isApplicationUrl(details.url, runtime.origin) });
      });
      mainWindow = new BrowserWindow({
        title: 'PFConnect', width: 1360, height: 900, minWidth: 860, minHeight: 650,
        backgroundColor: '#f6f8f5', show: false, autoHideMenuBar: true,
        webPreferences: { session: localSession, nodeIntegration: false, contextIsolation: true, sandbox: true, webSecurity: true, devTools: !app.isPackaged },
      });
      Menu.setApplicationMenu(null);
      mainWindow.webContents.setWindowOpenHandler(() => ({ action: 'deny' }));
      mainWindow.webContents.on('will-navigate', (event, url) => { if (!isApplicationUrl(url, runtime.origin)) event.preventDefault(); });
      mainWindow.webContents.on('will-redirect', (event, url) => { if (!isApplicationUrl(url, runtime.origin)) event.preventDefault(); });
      mainWindow.webContents.on('will-attach-webview', event => event.preventDefault());
      mainWindow.once('ready-to-show', () => mainWindow.show());
      await mainWindow.loadURL(runtime.origin);
    } catch (error) {
      dialog.showErrorBox('Unable to start PFConnect', error.message);
      app.quit();
    }
  });
  app.on('window-all-closed', () => app.quit());
  app.on('before-quit', event => {
    if (quitting || !runtime) return;
    event.preventDefault();
    quitting = true;
    runtime.stop().finally(() => app.quit());
  });
}
