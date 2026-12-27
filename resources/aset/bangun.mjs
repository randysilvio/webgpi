/*
 * Membangun gaya dan ikon situs ke public/aset, supaya halaman tidak bergantung pada server luar.
 *   npm run aset          sekali
 *   npm run aset:pantau   otomatis setiap tampilan diubah
 */
import { execFileSync, spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { build } from 'esbuild';
import { icons } from 'lucide';

const pantau = process.argv.includes('--pantau');
const cli = path.resolve('node_modules/tailwindcss/lib/cli.js');
const gaya = [['tailwind.config.js', 'gpi.css'], ['resources/aset/cetak.config.js', 'cetak.css']];

// Ikon: hanya nama ikon yang tertulis di kode yang diikutkan.
const nama = new Set();
const pascal = (n) => n.replace(/(^|-)([a-z0-9])/g, (_, __, h) => h.toUpperCase());
const baca = (dir) => fs.readdirSync(dir, { withFileTypes: true }).forEach((f) => {
    const p = path.join(dir, f.name);
    if (f.isDirectory()) return baca(p);
    if (! /\.(php|js)$/.test(f.name)) return;
    for (const [, n] of fs.readFileSync(p, 'utf8').matchAll(/['"]([a-z][a-z0-9-]*)['"]/g)) if (icons[pascal(n)]) nama.add(pascal(n));
});
['resources/views', 'app', 'public/js'].forEach(baca);
const daftar = [...nama].sort();
await build({
    stdin: { contents: `import { createIcons, ${daftar.join(', ')} } from 'lucide'; const icons = { ${daftar.join(', ')} }; window.lucide = { icons, createIcons: (o = {}) => createIcons({ icons, ...o }) };`, resolveDir: process.cwd() },
    bundle: true, minify: true, format: 'iife', target: 'es2018', legalComments: 'none', outfile: 'public/aset/js/ikon.js',
});
console.log(`ikon.js: ${daftar.length} ikon`);

for (const [konfig, berkas] of gaya) {
    const argumen = [cli, '-c', konfig, '-i', `resources/aset/${berkas}`, '-o', `public/aset/css/${berkas}`, '--minify'];
    if (pantau) spawn(process.execPath, [...argumen, '--watch'], { stdio: 'inherit' });
    else execFileSync(process.execPath, argumen, { stdio: 'inherit' });
}
