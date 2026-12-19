const fs = require('fs');
const path = require('path');

class WebpackPluginSprite {
  constructor(options) {
    this.iconsDir = path.resolve(options.iconsDir);
    this.outFile = path.resolve(options.outFile);
  }

  apply(compiler) {
    compiler.hooks.afterCompile.tap('SvgSpritePlugin', (compilation) => {
      compilation.contextDependencies.add(this.iconsDir);
    });

    compiler.hooks.beforeRun.tap('SvgSpritePlugin', () => this.build());
    compiler.hooks.watchRun.tap('SvgSpritePlugin', () => this.build());
  }

  build() {
    const files = fs.readdirSync(this.iconsDir, { recursive: true })
      .filter(f => f.endsWith('.svg'));

    const symbols = files.map(file => {
      const id = path.basename(file, '.svg');
      const svg = fs.readFileSync(path.join(this.iconsDir, file), 'utf8');
      const viewBox = svg.match(/viewBox="([^"]+)"/)?.[1] || '0 0 24 24';
      const inner = svg
        .replace(/<svg[^>]*>/i, '')
        .replace(/<\/svg>/i, '')
        .replace(/<title>[\s\S]*?<\/title>/gi, '')
        .trim();
      return `<symbol id="${id}" viewBox="${viewBox}">${inner}</symbol>`;
    });

    const output = `<svg xmlns="http://w3.org" style="display:none">${symbols.join('')}</svg>`;
    fs.mkdirSync(path.dirname(this.outFile), { recursive: true });
    fs.writeFileSync(this.outFile, output);
  }
}

module.exports = WebpackPluginSprite;
