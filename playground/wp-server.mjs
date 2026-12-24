#!/usr/bin/env node
/**
 * Headless Playground server for Playwright (prints base URL, handles SIGTERM).
 */
import { spawn } from 'node:child_process';
import { playgroundCliArgs } from './wp-cli-args.mjs';

const port = process.env.PLAYGROUND_PORT || '9400';
const baseURL = process.env.PLAYGROUND_URL || `http://127.0.0.1:${port}`;

const bin = process.platform === 'win32' ? 'npx.cmd' : 'npx';
const args = [
  '@wp-playground/cli@latest',
  ...playgroundCliArgs(),
  `--port=${port}`,
];

let child;
let shuttingDown = false;

function shutdown(signal) {
  if (shuttingDown) {
    return;
  }
  shuttingDown = true;
  if (child && !child.killed) {
    child.kill(signal);
  }
}

process.on('SIGINT', () => shutdown('SIGINT'));
process.on('SIGTERM', () => shutdown('SIGTERM'));

child = spawn(bin, args, {
  stdio: ['ignore', 'pipe', 'pipe'],
  env: { ...process.env },
  shell: process.platform === 'win32',
});

const readyPatterns = [/listening/i, /started/i, /available at/i, /http:\/\//i];
let announced = false;

function onData(chunk) {
  const text = chunk.toString();
  process.stderr.write(text);
  if (!announced && readyPatterns.some((re) => re.test(text))) {
    announced = true;
    process.stdout.write(`PLAYGROUND_READY ${baseURL}\n`);
  }
}

child.stdout.on('data', onData);
child.stderr.on('data', onData);

child.on('exit', (code) => {
  if (!shuttingDown) {
    process.exit(code ?? 1);
  }
  process.exit(0);
});

// Fallback readiness for CI when logs differ.
setTimeout(() => {
  if (!announced) {
    announced = true;
    process.stdout.write(`PLAYGROUND_READY ${baseURL}\n`);
  }
}, 120_000);