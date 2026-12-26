// Generate the demonstration icons from original geometry. No input images.
import { chromium } from 'playwright';
import { writeFileSync } from 'node:fs';

const device = '<rect width="64" height="64" fill="#1743a5"/><path fill="#fff" fill-rule="evenodd" d="M13 16h38v28H13zM17 20v20h30V20zM9 46h46l-3 4H12z"/><path fill="#96efdf" d="M30 23h4v5h5v4h-5v5h-4v-5h-5v-4h5z"/>';
const svg = (size, content) => `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="64" viewBox="0 0 ${size} 64">${content}</svg>\n`;
writeFileSync('public/favicon.svg', svg(64, device));
writeFileSync('public/images/logo.svg', svg(320, device + '<text x="76" y="42" font-family="sans-serif" font-size="28" font-weight="bold" fill="#1743a5">mydeviceservice</text>'));

const browser = await chromium.launch();
try {
    const page = await browser.newPage();
    for (const width of [32, 192, 512]) {
        for (const mask of width === 32 ? [false] : [false, true]) {
            const encoded = await page.evaluate(async ({ width, source }) => {
                const image = new Image();
                image.src = 'data:image/svg+xml,' + encodeURIComponent(source);
                await image.decode();
                const canvas = document.createElement('canvas');
                canvas.width = canvas.height = width;
                canvas.getContext('2d').drawImage(image, 0, 0, width, width);
                return canvas.toDataURL().split(',')[1];
            }, { width, source: svg(64, mask ? '<rect width="64" height="64" fill="#1743a5"/><g transform="translate(8 8) scale(.75)">' + device + '</g>' : device) });
            const png = Buffer.from(encoded, 'base64');
            if (width === 32) {
                const header = Buffer.from('00000100010020200000010020000000000016000000', 'hex');
                header.writeUInt32LE(png.length, 14);
                writeFileSync('public/favicon.ico', Buffer.concat([header, png]));
            } else {
                writeFileSync(`public/icons/icon-${mask ? 'maskable-' : ''}${width}.png`, png);
            }
        }
    }
} finally {
    await browser.close();
}
