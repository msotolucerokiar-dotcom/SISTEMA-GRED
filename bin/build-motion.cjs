const { copyFileSync, mkdirSync, readFileSync } = require('node:fs');
const { join } = require('node:path');

const output = join(__dirname, '..', 'public', 'assets');
const project = JSON.parse(readFileSync(join(__dirname, '..', 'package.json'), 'utf8'));
const installed = require('gsap/package.json').version;
if (project.dependencies?.gsap !== installed) {
  throw new Error(`GSAP version mismatch: package.json requires ${project.dependencies?.gsap}, installed package is ${installed}. Run npm ci before building assets.`);
}

mkdirSync(output, { recursive: true });

for (const [source, destination] of [
  ['gsap.min.js', 'gsap.min.js'],
  ['ScrollTrigger.min.js', 'ScrollTrigger.min.js'],
]) {
  const packageFile = require.resolve(`gsap/dist/${source}`);
  copyFileSync(packageFile, join(output, destination));
}

console.log('GSAP browser assets copied to public/assets.');
