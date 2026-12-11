import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { mkdir, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';

import XAUUSD from 'financial-flag-icons/icons/commodities/XAUUSD';
import USDSILVER from 'financial-flag-icons/icons/commodities/USDSILVER';
import EURUSD from 'financial-flag-icons/icons/forex/EURUSD';
import GBPUSD from 'financial-flag-icons/icons/forex/GBPUSD';
import USDJPY from 'financial-flag-icons/icons/forex/USDJPY';
import GBPJPY from 'financial-flag-icons/icons/forex/GBPJPY';
import BTCUSD from 'financial-flag-icons/icons/crypto/BTCUSD';
import ETHUSD from 'financial-flag-icons/icons/crypto/ETHUSD';

const icons = {
    xauusd: XAUUSD,
    xagusd: USDSILVER,
    eurusd: EURUSD,
    gbpusd: GBPUSD,
    usdjpy: USDJPY,
    gbpjpy: GBPJPY,
    btcusd: BTCUSD,
    ethusd: ETHUSD,
};

const outputDirectory = resolve('public/symbol-icons');
await mkdir(outputDirectory, { recursive: true });

for (const [key, component] of Object.entries(icons)) {
    const svg = renderToStaticMarkup(
        createElement(component, {
            style: { width: '32px', height: '32px' },
        }),
    )
        .replace('<svg ', '<svg width="32" height="32" ');

    await writeFile(resolve(outputDirectory, `${key}.svg`), `${svg}\n`);
}

console.log(`Generated ${Object.keys(icons).length} symbol icons.`);
