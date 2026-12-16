const fs = require('node:fs');
const path = require('node:path');

const packageRoot = path.resolve(__dirname, '../node_modules/@fontsource-variable/inter');
const manropePackageRoot = path.resolve(__dirname, '../node_modules/@fontsource-variable/manrope');
const outputRoot = path.resolve(__dirname, '../public/assets/fonts');

fs.mkdirSync(outputRoot, { recursive: true });
fs.copyFileSync(
  path.join(packageRoot, 'files/inter-latin-wght-normal.woff2'),
  path.join(outputRoot, 'inter-latin-wght-normal.woff2'),
);
fs.copyFileSync(path.join(packageRoot, 'LICENSE'), path.join(outputRoot, 'OFL.txt'));
fs.copyFileSync(
  path.join(manropePackageRoot, 'files/manrope-latin-wght-normal.woff2'),
  path.join(outputRoot, 'manrope-latin-wght-normal.woff2'),
);
fs.copyFileSync(path.join(manropePackageRoot, 'LICENSE'), path.join(outputRoot, 'MANROPE-OFL.txt'));
