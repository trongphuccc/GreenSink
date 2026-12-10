/* gs-boot: chạy đồng bộ trong <head> trước khi vẽ – gắn class khả năng thiết bị để PHP/CSS chọn bố cục mà không giật layout. */
(function () {
  var d = document.documentElement, mq = window.matchMedia;
  var rm = mq('(prefers-reduced-motion: reduce)').matches;
  var wide = mq('(min-width: 768px)').matches;
  var c = navigator.connection, save = !!(c && c.saveData), mem = navigator.deviceMemory;
  d.classList.add('gs-js');
  if (rm) d.classList.add('gs-rm');
  if (wide && !rm && !save && 'WebGL2RenderingContext' in window && (!mem || mem >= 4)) d.classList.add('gs-3d');
})();
