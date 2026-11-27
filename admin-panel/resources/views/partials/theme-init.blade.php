{{-- Terapkan tema tersimpan sebelum halaman digambar (mencegah kedipan terang/gelap). --}}
<script>
(function () {
  try {
    var m = localStorage.getItem('ad-theme') || 'system';
    var dark = m === 'dark' || (m === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    document.documentElement.setAttribute('data-ad-theme-mode', m);
  } catch (e) { document.documentElement.setAttribute('data-bs-theme', 'light'); }
})();
</script>
