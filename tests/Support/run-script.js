// Runs a rendered chart script body twice in a stubbed browser environment.
// Usage: node run-script.js <file> [readyState]. Exits non-zero on a syntax
// error or when the second execution throws (e.g. "Identifier has already been
// declared"). Registered event listeners are fired at the end.
const fs = require('fs');
const vm = require('vm');

const listeners = [];
const addEventListener = (type, fn) => listeners.push([type, fn]);
const removeEventListener = () => {};
const context = vm.createContext({
    addEventListener,
    removeEventListener,
    document: {
        readyState: process.argv[3] || 'loading',
        getElementById: () => null,
        addEventListener,
    },
    fetch: () => new Promise(() => {}),
});
context.window = context;

const code = fs.readFileSync(process.argv[2], 'utf8');
new vm.Script(code, { filename: process.argv[2] });
vm.runInContext(code, context);
vm.runInContext(code, context);
listeners.forEach(([, fn]) => fn({}));
