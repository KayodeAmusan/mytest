import { chromium } from 'playwright';
import { readFile, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const publicPath = join(root, 'public');
const svg = await readFile(join(publicPath, 'favicon.svg'), 'utf8');
const dataUrl = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
const browser = await chromium.launch({ headless: true });

async function render(size, filename) {
    const page = await browser.newPage({ viewport: { width: size, height: size } });
    await page.goto(dataUrl);
    await page.screenshot({ path: join(publicPath, filename), omitBackground: true });
    await page.close();
}

try {
    await render(32, 'favicon-32x32.png');
    await render(180, 'apple-touch-icon.png');
} finally {
    await browser.close();
}

const png = await readFile(join(publicPath, 'favicon-32x32.png'));
const header = Buffer.alloc(22);
header.writeUInt16LE(0, 0);
header.writeUInt16LE(1, 2);
header.writeUInt16LE(1, 4);
header.writeUInt8(32, 6);
header.writeUInt8(32, 7);
header.writeUInt8(0, 8);
header.writeUInt8(0, 9);
header.writeUInt16LE(1, 10);
header.writeUInt16LE(32, 12);
header.writeUInt32LE(png.length, 14);
header.writeUInt32LE(header.length, 18);
await writeFile(join(publicPath, 'favicon.ico'), Buffer.concat([header, png]));
