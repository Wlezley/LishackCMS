const fs = require('fs');
const path = require('path');

fs.rmSync(path.resolve(__dirname, 'temp/cache'), { recursive: true, force: true });
console.log('Cache dropped.');
