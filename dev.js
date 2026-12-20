'use strict';

const net = require('net');
const fs = require('fs');
const path = require('path');
const { spawn, execFileSync } = require('child_process');

const PHP_EXE = fs.existsSync('C:\\xampp\\php\\php.exe') ? 'C:\\xampp\\php\\php.exe' : 'php';
const MYSQLD_EXE = 'C:\\xampp\\mysql\\bin\\mysqld.exe';
const MYSQL_INI = 'C:\\xampp\\mysql\\bin\\my.ini';
const MYSQLADMIN_EXE = 'C:\\xampp\\mysql\\bin\\mysqladmin.exe';
const DB_PORT = Number(process.env.BAGHUB_DB_PORT || 3306);
const APP_HOST = process.env.BAGHUB_HOST || 'localhost';
const APP_PORT = Number(process.env.BAGHUB_PORT || 8000);
const PROJECT_DIR = path.resolve(__dirname);

function isPortOpen(port, host = '127.0.0.1', timeout = 500) {
  return new Promise((resolve) => {
    const socket = new net.Socket();
    let settled = false;
    const finish = (ok) => {
      if (settled) return;
      settled = true;
      socket.destroy();
      resolve(ok);
    };
    socket.setTimeout(timeout);
    socket.once('connect', () => finish(true));
    socket.once('timeout', () => finish(false));
    socket.once('error', () => finish(false));
    socket.connect(port, host);
  });
}

function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

async function ensureMySQL() {
  if (await isPortOpen(DB_PORT)) {
    console.log(`[BagHub] MySQL is already running on port ${DB_PORT}.`);
    return null;
  }

  if (!fs.existsSync(MYSQLD_EXE)) {
    console.log(`[BagHub] Warning: MySQL not running on port ${DB_PORT} and ${MYSQLD_EXE} was not found.`);
    console.log('[BagHub] Please start MySQL manually before using the site.');
    return null;
  }

  console.log('[BagHub] Starting XAMPP MySQL...');
  const args = fs.existsSync(MYSQL_INI)
    ? [`--defaults-file=${MYSQL_INI}`, '--console']
    : ['--console'];

  const mysqld = spawn(MYSQLD_EXE, args, {
    stdio: 'ignore',
    windowsHide: true,
  });

  mysqld.on('error', (err) => {
    console.error(`[BagHub] Failed to start MySQL: ${err.message}`);
  });

  for (let i = 0; i < 30; i++) {
    if (await isPortOpen(DB_PORT)) {
      console.log(`[BagHub] MySQL is ready on port ${DB_PORT}.`);
      return mysqld;
    }
    await sleep(500);
  }

  console.warn('[BagHub] MySQL did not respond in time on port 3306.');
  return mysqld;
}

async function main() {
  const startedMySQL = await ensureMySQL();

  console.log('');
  console.log('==============================================');
  console.log('  BagHub (PHP + MySQL) is starting...');
  console.log(`  Storefront : http://${APP_HOST}:${APP_PORT}/`);
  console.log(`  Admin Panel: http://${APP_HOST}:${APP_PORT}/admin/login.php`);
  console.log('  Admin Login: admin@baghub.in / Admin@123');
  console.log('  Press Ctrl+C to stop.');
  console.log('==============================================');
  console.log('');

  const php = spawn(PHP_EXE, ['-S', `${APP_HOST}:${APP_PORT}`, '-t', PROJECT_DIR], {
    cwd: PROJECT_DIR,
    stdio: 'inherit',
  });

  let shuttingDown = false;
  const shutdown = () => {
    if (shuttingDown) return;
    shuttingDown = true;
    console.log('\n[BagHub] Shutting down...');
    if (php && !php.killed) {
      php.kill('SIGTERM');
    }
    if (startedMySQL && !startedMySQL.killed) {
      try {
        if (fs.existsSync(MYSQLADMIN_EXE)) {
          execFileSync(MYSQLADMIN_EXE, ['-u', 'root', 'shutdown'], {
            stdio: 'ignore',
            windowsHide: true,
          });
        } else {
          startedMySQL.kill('SIGTERM');
        }
      } catch {
        try {
          startedMySQL.kill('SIGTERM');
        } catch {}
      }
    }
    process.exit(0);
  };

  process.on('SIGINT', shutdown);
  process.on('SIGTERM', shutdown);

  php.on('error', (err) => {
    console.error(`[BagHub] Failed to start PHP server (${PHP_EXE}): ${err.message}`);
    shutdown();
  });

  php.on('exit', (code) => {
    if (!shuttingDown) {
      if (startedMySQL && !startedMySQL.killed) {
        try {
          execFileSync(MYSQLADMIN_EXE, ['-u', 'root', 'shutdown'], {
            stdio: 'ignore',
            windowsHide: true,
          });
        } catch {}
      }
      process.exit(code ?? 0);
    }
  });
}

main().catch((err) => {
  console.error('[BagHub] Error:', err);
  process.exit(1);
});
