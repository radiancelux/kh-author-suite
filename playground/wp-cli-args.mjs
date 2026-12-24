import path from 'node:path';
import { fileURLToPath } from 'node:url';

const repoRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const blueprint = path.join(repoRoot, 'playground', 'blueprint.json');
const mountTarget = `${repoRoot}:/wordpress/wp-content/plugins/kh-author-suite`;

export const playgroundCliArgs = () => [
  'server',
  `--blueprint=${blueprint}`,
  `--mount=${mountTarget}`,
  '--blueprint-may-read-adjacent-files',
  '--php=8.2',
];

export const repoRootPath = repoRoot;