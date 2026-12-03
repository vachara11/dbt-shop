(function () {
  'use strict';

  /* ---------- Image Preview ก่อนอัปโหลด ---------- */
  var input   = document.getElementById('image');
  var preview = document.getElementById('imagePreview');

  if (input && preview) {
    input.addEventListener('change', function () {
      var file = this.files && this.files[0];
      if (!file) return;

      // ตรวจสอบฝั่ง Client เบื้องต้น
      if (file.size > 2 * 1024 * 1024) {
        alert('ไฟล์มีขนาดใหญ่เกิน 2 MB');
        this.value = '';
        return;
      }
      if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
        alert('ชนิดไฟล์ไม่ถูกต้อง');
        this.value = '';
        return;
      }
      preview.src = URL.createObjectURL(file);
    });
  }
})();