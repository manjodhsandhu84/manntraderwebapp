// Banner form: preview the chosen image and warn when its shape means the edges will be cropped.
document.querySelectorAll('[data-banner-file]').forEach(function (f) {
  var r = f.dataset.bannerFile.split('/'), img = document.querySelector('[data-banner-preview="' + f.id + '"]'), warn = document.querySelector('[data-banner-warn="' + f.id + '"]');
  f.addEventListener('change', function () {
    warn.hidden = true; if (!f.files[0]) return;
    img.onload = function () { warn.hidden = Math.abs(img.naturalWidth / img.naturalHeight / (r[0] / r[1]) - 1) < 0.04; };
    img.src = URL.createObjectURL(f.files[0]); img.hidden = false;
  });
});
