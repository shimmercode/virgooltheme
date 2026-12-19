import { loadNodeRuntime, createNodeFsMountHandler } from '@php-wasm/node';
import { PHP } from '@php-wasm/universal';
import { writeFileSync } from 'node:fs';

const uris = process.argv.slice(2);
if (!uris.length) { console.error('no uris'); process.exit(2); }

for (const uri of uris) {
  writeFileSync('/tmp/harness/request.txt', uri);
  const id = await loadNodeRuntime('8.3', { emscriptenOptions: { processId: 1 } });
  const php = new PHP(id);
  await php.mount('/wp', createNodeFsMountHandler('/tmp/wp'));
  await php.mount('/h', createNodeFsMountHandler('/tmp/harness'));
  const r = await php.run({ scriptPath: '/h/scripts/front.php' });
  process.stdout.write('URI ' + uri + '\n' + (r.text || '').trim() + '\n');
  if (r.errors && String(r.errors).trim()) process.stdout.write('STDERR: ' + String(r.errors).slice(0, 600) + '\n');
}
process.exit(0);
