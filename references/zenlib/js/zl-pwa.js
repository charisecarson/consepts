(function () {
  'use strict';
  var prompt = document.querySelector('.zl-pwa-prompt');
  if (!prompt) return;
  var close = prompt.querySelector('.zl-pwa-prompt__close');
  close.addEventListener('click', function (event) {
    event.stopPropagation();
    prompt.style.display = 'none';
    document.cookie = 'pwaforwp_prompt_close=' + new Date().toString() + '; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  });
  prompt.addEventListener('click', function (event) {
    if (!event.target.closest('.zl-pwa-prompt__install')) event.stopImmediatePropagation();
  });
})();
