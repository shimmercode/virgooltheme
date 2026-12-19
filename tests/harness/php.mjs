// VIRGOL verification harness — runs real PHP (PHP-WASM 8.3) against a real
// WordPress tree using the official SQLite database drop-in.
// Usage: node php.mjs <script-relative-to-/tmp/harness> [max_seconds]
import { loadNodeRuntime, createNodeFsMountHandler } from '@php-wasm/node';
import { PHP } from '@php-wasm/universal';

const script = process.argv[2] || 'scripts/install.php';
const id = await loadNodeRuntime('8.3', { emscriptenOptions: { processId: 1 } });
const php = new PHP(id);

await php.mount('/wp', createNodeFsMountHandler('/tmp/wp'));
await php.mount('/h', createNodeFsMountHandler('/tmp/harness'));
await php.mount('/theme', createNodeFsMountHandler('/home/user/virgooltheme'));

const t0 = Date.now();
let r;
try {
	r = await php.run({ scriptPath: '/h/' + script });
} catch (e) {
	console.error('HARNESS ERROR:', e && e.message ? e.message : e);
	process.exit(2);
}
process.stdout.write(r.text || '');
if (r.errors) process.stderr.write('\n--- PHP stderr ---\n' + String(r.errors));
console.log('\n[exit=' + r.exitCode + ' in ' + (Date.now() - t0) + 'ms]');
process.exit(r.exitCode === 0 ? 0 : 1);
