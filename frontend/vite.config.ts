import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath } from 'node:url';
import { readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import type { Plugin } from 'vite';

const outDir = fileURLToPath(new URL('../src/themes/greensink-child/assets/dist', import.meta.url));

/** XAMPP mặc định tắt mod_deflate → nén sẵn .js/.css thành .gz; assets/.htaccess trả bản .gz cho trình duyệt hỗ trợ. */
const precompress = (): Plugin => ({
  name: 'gs-precompress',
  apply: 'build',
  closeBundle() {
    for (const f of readdirSync(outDir, { recursive: true }) as string[]) {
      if (/\.(js|css)$/.test(f)) writeFileSync(`${outDir}/${f}.gz`, gzipSync(readFileSync(`${outDir}/${f}`), { level: 9 }));
    }
  },
});

const shim = (f: string) => fileURLToPath(new URL(`./src/shims/${f}`, import.meta.url));

// Build tĩnh vào theme; PHP đọc manifest.json để enqueue (không cần Node khi chấm trên XAMPP).
export default defineConfig({
  base: './',
  plugins: [react(), tailwindcss(), precompress()],
  resolve: {
    alias: { 'three-stdlib': shim('three-stdlib.ts'), '@monogrid/gainmap-js': shim('gainmap.ts') },
  },
  build: {
    outDir,
    emptyOutDir: true,
    manifest: 'manifest.json',
    target: 'es2020',
    assetsInlineLimit: 0,
    rollupOptions: { input: { main: 'src/main.ts' } },
  },
});
