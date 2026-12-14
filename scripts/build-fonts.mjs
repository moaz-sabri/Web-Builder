// Copies the self-hosted font files (Latin + Arabic subsets) into public/fonts. Cross-platform (no cp/mkdir).
import { copyFileSync, mkdirSync } from 'node:fs';

const src = 'node_modules/@fontsource/ibm-plex-sans-arabic/files';
mkdirSync('public/fonts', { recursive: true });
for (const subset of ['arabic', 'latin']) {
  for (const w of [400, 600, 700]) {
    const f = `ibm-plex-sans-arabic-${subset}-${w}-normal.woff2`;
    copyFileSync(`${src}/${f}`, `public/fonts/${f}`);
  }
}
