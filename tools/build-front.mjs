import { createHash } from 'node:crypto';
import { readFile, writeFile } from 'node:fs/promises';
import { transform } from 'lightningcss';
import { minify } from 'rolldown/utils';

const assets = new URL('../public/assets/', import.meta.url);

async function build(source, target, compile) {
    const input = await readFile(new URL(source, assets));
    const hash = createHash('sha256').update(input).digest('hex').slice(0, 16);
    const output = '/*' + hash + '*/\n' + await compile(input.toString()) + '\n';
    await writeFile(new URL(target, assets), output);
    console.log(target, input.length, '->', Buffer.byteLength(output), 'bytes');
}

// Keep the shared responsive rules, the work viewer and every optional home section.
await build('css/main.css', 'css/home.min.css', (css) => {
    for (const [first, next] of [
        ['page hero', 'we are'],
        ['contact + forms', 'footer'],
        ['blog', 'back to top'],
        ['work page', 'services: list'],
    ]) {
        const start = css.indexOf('/* ---------- ' + first);
        const end = css.indexOf('/* ---------- ' + next, start);
        if (start < 0 || end <= start) throw new Error('Missing CSS section: ' + first);
        css = css.slice(0, start) + css.slice(end);
    }
    return transform({
        filename: 'home.css',
        code: Buffer.from(css),
        minify: true,
        targets: { chrome: 95 << 16, safari: 15 << 16, firefox: 100 << 16 },
    }).code.toString();
});

for (const name of ['main', 'tracking', 'work-viewer']) {
    const file = 'js/' + name + '.js';
    await build(file, 'js/' + name + '.min.js', async (js) => (await minify(file, js)).code);
}
