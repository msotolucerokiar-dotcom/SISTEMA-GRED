const { mkdirSync, readFileSync, writeFileSync } = require('node:fs');
const { resolve } = require('node:path');

const css = readFileSync(resolve(__dirname, '../src/Presentation/Assets/css/app.css'), 'utf8');
const tokens = Object.fromEntries(
  [...css.matchAll(/(--ds-[\w-]+)\s*:\s*([^;]+);/g)].map(([, name, value]) => [name, value.trim()]),
);

function colorFor(token, seen = new Set()) {
  if (!tokens[token]) throw new Error(`Missing token ${token}`);
  if (seen.has(token)) throw new Error(`Circular token reference ${token}`);
  seen.add(token);
  let value = tokens[token];
  const varMatch = value.match(/var\((--ds-[\w-]+)(?:\s*,[^)]*)?\)/);
  if (varMatch) {
    const reference = varMatch[1];
    if (reference.endsWith('-rgb')) {
      const channels = tokens[reference];
      if (!channels) throw new Error(`Missing RGB channel token ${reference}`);
      return channels.split(/\s+/).map(Number);
    }
    return colorFor(reference, seen);
  }
  const hex = value.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
  if (hex) {
    const raw = hex[1].length === 3 ? [...hex[1]].map((c) => c + c).join('') : hex[1];
    return raw.match(/../g).map((channel) => parseInt(channel, 16));
  }
  const rgb = value.match(/rgb\(\s*([\d.]+)\s+([\d.]+)\s+([\d.]+)/i);
  if (rgb) return rgb.slice(1).map(Number);
  throw new Error(`Unsupported color token ${token}: ${value}`);
}

function luminance(channels) {
  const linear = channels.map((channel) => {
    const value = channel / 255;
    return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];
}

function contrast(foreground, background) {
  const values = [luminance(colorFor(foreground)), luminance(colorFor(background))].sort((a, b) => b - a);
  return Number(((values[0] + 0.05) / (values[1] + 0.05)).toFixed(2));
}

const pairs = [
  ['--ds-color-text', '--ds-color-surface', 'primary text on white'],
  ['--ds-color-text-muted', '--ds-color-surface', 'secondary text on white'],
  ['--ds-color-action', '--ds-color-surface', 'interactive blue on white'],
  ['--ds-color-service', '--ds-color-surface', 'petroleum on white'],
  ['--ds-color-surface', '--ds-color-brand', 'white on institutional blue'],
  ['--ds-color-warning', '--ds-color-warning-soft', 'warning text on warning surface'],
];

const results = pairs.map(([foreground, background, use]) => ({
  foreground,
  background,
  use,
  ratio: contrast(foreground, background),
  passesNormalTextAA: contrast(foreground, background) >= 4.5,
}));
const failures = results.filter((item) => !item.passesNormalTextAA);
const report = { algorithm: 'WCAG relative luminance', results, failures };
const reportPath = resolve(__dirname, '../docs/evidence/v2-phase-2-design-system/contrast.json');
mkdirSync(resolve(__dirname, '../docs/evidence/v2-phase-2-design-system'), { recursive: true });
writeFileSync(reportPath, `${JSON.stringify(report, null, 2)}\n`);
console.log(JSON.stringify(report, null, 2));
if (failures.length) process.exitCode = 1;
