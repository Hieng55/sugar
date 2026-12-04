const fs = require('node:fs');
const path = require('node:path');

const root = __dirname;
const outputDirectories = ['dist', 'out'].map((directory) => path.join(root, directory));
const pages = ['index.html', 'about.html', 'services.html', 'gallery.html', 'gift-card.html', 'contact.html'];
const routes = {
  'index.html': '/',
  'about.html': '/about/',
  'services.html': '/services/',
  'gallery.html': '/gallery/',
  'gift-card.html': '/gift-card/',
  'contact.html': '/contact/',
};
const sharedFiles = [
  'contact-page.css',
  'discount-popup.css',
  'discount-popup.js',
  'font-floor.css',
  'gift-card-request.php',
  'mobile-menu.css',
  'robots.txt',
  'script.js',
  'scrollcraft.css',
  'scrollcraft.js',
  'services-menu.css',
  'services-menu.js',
  'sitemap.xml',
  'styles.css',
  'sugar-loader.css',
  'sugar-loader.js',
];

function escapeRegExp(value) {
  return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function publicHtml(source) {
  let html = source;

  for (const [file, route] of Object.entries(routes)) {
    html = html.replace(new RegExp(`href=["']${escapeRegExp(file)}(["'#])`, 'g'), `href="${route}$1`);
  }

  html = html.replace(/\b(src|href)=["']assets\//g, '$1="/assets/');
  html = html.replace(
    /src=["']node_modules\/sweetalert2\/dist\/sweetalert2\.all\.min\.js["']/g,
    'src="/sweetalert2.all.min.js"',
  );

  for (const file of sharedFiles.filter((name) => /\.(?:css|js)$/.test(name))) {
    html = html.replace(
      new RegExp(`\\b(src|href)=["']${escapeRegExp(file)}(["'#])`, 'g'),
      `$1="/${file}$2`,
    );
  }

  return html;
}

for (const outputDirectory of outputDirectories) {
  fs.mkdirSync(outputDirectory, { recursive: true });

  for (const page of pages) {
    const source = fs.readFileSync(path.join(root, page), 'utf8');
    fs.writeFileSync(path.join(outputDirectory, page), publicHtml(source));
  }

  for (const file of sharedFiles) {
    fs.copyFileSync(path.join(root, file), path.join(outputDirectory, file));
  }

  fs.cpSync(path.join(root, 'assets'), path.join(outputDirectory, 'assets'), { recursive: true, force: true });
  fs.copyFileSync(
    path.join(root, 'node_modules', 'sweetalert2', 'dist', 'sweetalert2.all.min.js'),
    path.join(outputDirectory, 'sweetalert2.all.min.js'),
  );
}

console.log(`Built ${pages.length} pages and synchronized shared assets in dist/ and out/.`);
