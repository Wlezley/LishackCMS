const fs = require('fs');
const path = require('path');

const dirs = [
  'www/assets/admin/dist',
  'www/assets/tinymce-bundle/dist',
  'www/assets/website/dist',
];

for (const dir of dirs) {
  fs.rmSync(path.resolve(__dirname, dir), { recursive: true, force: true });
}
console.log('Dist folders dropped.');
