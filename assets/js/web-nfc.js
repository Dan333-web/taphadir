(function () {
  'use strict';

  function readTextRecord(record) {
    if (record.recordType !== 'text' || !record.data || record.data.byteLength < 1) return '';
    var bytes = new Uint8Array(record.data.buffer, record.data.byteOffset, record.data.byteLength);
    var languageLength = bytes[0] & 0x3f;
    if (languageLength + 1 > bytes.length) return '';
    var encoding = (bytes[0] & 0x80) ? 'utf-16be' : 'utf-8';
    return new TextDecoder(encoding).decode(bytes.subarray(languageLength + 1)).trim();
  }

  function messageForError(error) {
    if (error && error.name === 'NotAllowedError') return 'Izin NFC ditolak. Izinkan akses NFC di browser lalu coba lagi.';
    if (error && error.name === 'NotSupportedError') return 'Browser atau perangkat ini tidak mendukung Web NFC.';
    return 'NFC gagal dimulai. Pastikan NFC aktif, halaman memakai HTTPS, lalu coba lagi.';
  }

  document.querySelectorAll('[data-nfc-scan]').forEach(function (button) {
    var input = document.getElementById(button.dataset.nfcInput);
    var status = document.getElementById(button.dataset.nfcStatus);
    var controller = null;
    var scanTimer = null;

    button.addEventListener('click', function () {
      if (!window.isSecureContext) {
        status.textContent = 'Web NFC memerlukan koneksi aman HTTPS (kecuali localhost).';
        return;
      }
      if (typeof window.NDEFReader !== 'function') {
        status.textContent = 'Web NFC tidak tersedia. Gunakan Android Chrome, reader USB, atau masukkan UID manual.';
        return;
      }
      if (controller) controller.abort();
      clearTimeout(scanTimer);
      controller = new AbortController();
      button.disabled = true;
      status.textContent = 'Izinkan akses NFC bila diminta, lalu dekatkan kartu.';

      try {
        var reader = new window.NDEFReader();
        reader.addEventListener('reading', function (event) {
          var text = '';
          for (var i = 0; i < event.message.records.length; i++) {
            text = readTextRecord(event.message.records[i]);
            if (text) break;
          }
          if (!text) {
            status.textContent = 'Kartu terbaca, tetapi tidak ada NDEF Text berisi UID. Coba kartu lain atau masukkan UID manual.';
            return;
          }

          input.value = text;
          input.dispatchEvent(new Event('input', { bubbles: true }));
          status.textContent = 'Teks NDEF terbaca: ' + text;
          var form = button.dataset.nfcSubmit ? document.getElementById(button.dataset.nfcSubmit) : null;
          if (form) form.requestSubmit();
          clearTimeout(scanTimer);
          var completedController = controller;
          controller = null;
          completedController.abort();
          button.disabled = false;
        }, { signal: controller.signal });

        reader.addEventListener('readingerror', function () {
          status.textContent = 'Kartu tidak terbaca. NFC tetap aktif; dekatkan kartu NDEF lain.';
        }, { signal: controller.signal });

        reader.scan({ signal: controller.signal }).then(function () {
          if (!controller) return;
          status.textContent = 'Siap memindai. Dekatkan kartu NDEF ke area NFC HP.';
          scanTimer = setTimeout(function () {
            if (!controller) return;
            controller.abort();
            controller = null;
            button.disabled = false;
            status.textContent = 'Waktu pemindaian habis. Tekan tombol untuk mencoba lagi.';
          }, 30000);
        }).catch(function (error) {
          if (!controller) return;
          clearTimeout(scanTimer);
          status.textContent = messageForError(error);
          controller = null;
          button.disabled = false;
        });
      } catch (error) {
        status.textContent = messageForError(error);
        controller = null;
        button.disabled = false;
      }
    });
  });
})();
