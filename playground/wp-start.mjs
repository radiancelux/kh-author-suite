#!/usr/bin/env node
/**
 * Interactive WordPress Playground + Blocksy sandbox for manual QA.
 */
import { spawn } from 'node:child_process';
import { playgroundCliArgs } from './wp-cli-args.mjs';

const bin = process.platform === 'win32'
  ? 'npx.cmd'
  : 'npx';

const args = ['@wp-playground/cli@latest', ...playgroundCliArgs()];

console.log('Starting WordPress Playground (PHP 8.2, SQLite, Blocksy, seeded demo)…');
console.log('Mount:', playgroundCliArgs().find((a) => a.startsWith('--mount=')));

const child = spawn(bin, args, {
  stdio: 'inherit',
  env: { ...process.env },
  shell: process.platform === 'win32',
});

child.on('exit', (code) => process.exit(code ?? 0));