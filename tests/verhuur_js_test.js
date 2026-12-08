// Dependencyvrije gedragstest: node tests/verhuur_js_test.js
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function element(properties = {}) {
  const events = {};
  return Object.assign({
    addEventListener(name, callback) { events[name] = callback; },
    fire(name, event) { events[name](event); }
  }, properties);
}

const created = [];
const button = element({disabled: true});
const placeholder = {
  querySelector: () => button,
  dataset: { verhuurMap: 'https://www.google.com/maps?output=embed&q=Clubgebouw' },
  replaceWith(wrapper) { this.replacement = wrapper; }
};
const image = {};
const caption = {};
const status = {};
const photos = [
  {dataset: {foto: '0'}, querySelector: () => ({alt: 'Voorgevel', src: 'foto1.png'}), nextElementSibling: null},
  {dataset: {foto: '1'}, querySelector: () => ({alt: 'Zijgevel', src: 'foto2.png'}), nextElementSibling: {textContent: 'Zijaanzicht'}}
];
const previous = element({dataset: {fotoStap: '-1'}});
const modal = element({
  querySelector: selector => ({img: image, '[data-foto-onderschrift]': caption, '[data-foto-status]': status})[selector],
  querySelectorAll: () => [previous]
});
const document = {
  querySelector: () => null,
  querySelectorAll: selector => selector === '[data-verhuur-map]' ? [placeholder] : photos,
  getElementById: () => modal,
  createElement: tag => {
    const node = {tag, appendChild(child) { this.child = child; }, focus() { this.focused = true; }};
    created.push(node);
    return node;
  }
};
vm.runInNewContext(fs.readFileSync(__dirname + '/../assets/js/verhuur.js', 'utf8'), {document});
assert.deepEqual(created, [], 'initialisatie maakt geen iframe of andere externe kaartbron aan');
assert.equal(button.disabled, false);
button.fire('click');
assert.equal(placeholder.replacement.child.tag, 'iframe');
assert.equal(placeholder.replacement.child.src, placeholder.dataset.verhuurMap);
assert.equal(placeholder.replacement.child.focused, true);

modal.fire('show.bs.modal', {relatedTarget: photos[1]});
assert.equal(image.alt, 'Zijgevel');
assert.equal(caption.textContent, 'Zijaanzicht');
modal.fire('keydown', {key: 'ArrowRight', preventDefault() {}});
assert.equal(image.src, 'foto1.png');
assert.equal(caption.hidden, true);
previous.fire('click');
assert.equal(status.textContent, 'Foto 2 van 2');
assert.equal(image.src, 'foto2.png');
console.log('Verhuur-JavaScript: kaart na klik en galerijnavigatie geslaagd.');
