// Assigned as a function expression: a function declaration named CustomEvent inside the block becomes a module-wide
// binding in the Vite build, which then shadows window.CustomEvent in every other module (undefined in browsers that
// skip this block).
if(typeof window.CustomEvent !== 'function') {
  const CustomEventPolyfill = function(event, params) {
    params = params || { bubbles: false, cancelable: false, detail: undefined };
    var evt = document.createEvent('CustomEvent');
    evt.initCustomEvent(event, params.bubbles, params.cancelable, params.detail);
    return evt;
  };

  CustomEventPolyfill.prototype = window.Event.prototype;

  window.CustomEvent = CustomEventPolyfill;
}
