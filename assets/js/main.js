(function () {
  'use strict';

  var endpoint = (document.body && document.body.dataset.trackUrl) || 'track.php';

  /**
   * ส่งข้อมูลแบบ fire-and-forget
   * ใช้ sendBeacon ก่อน เพื่อให้ยิงสำเร็จแม้ผู้ใช้เปลี่ยนหน้าไปแล้ว
   */
  function track(payload) {
    var body = new URLSearchParams(payload).toString();

    if (navigator.sendBeacon) {
      try {
        navigator.sendBeacon(endpoint, new Blob([body], {
          type: 'application/x-www-form-urlencoded'
        }));
        return;
      } catch (err) { /* fallback */ }
    }

    if (window.fetch) {
      fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body,
        keepalive: true,
        credentials: 'same-origin'
      }).catch(function () {});
    }
  }

  /* ---------- Page View ---------- */
  window.addEventListener('load', function () {
    track({ type: 'view' });
  });

  /* ---------- Product Click ---------- */
  document.addEventListener('click', function (ev) {
    var el = ev.target.closest('[data-track-click]');
    if (!el) return;
    var id = el.getAttribute('data-product-id');
    if (id) {
      track({ type: 'click', product_id: id });
    }
  });

  /* ---------- Auto-dismiss Alert ---------- */
  document.querySelectorAll('.alert-dismissible').forEach(function (a) {
    setTimeout(function () {
      if (window.bootstrap && bootstrap.Alert) {
        bootstrap.Alert.getOrCreateInstance(a).close();
      }
    }, 6000);
  });
})();