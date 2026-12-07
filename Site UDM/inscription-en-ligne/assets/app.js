(function () {
  // Aperçu et contrôle du fichier PDF côté navigateur (le serveur revérifie tout)
  var form = document.getElementById('form-inscription');
  if (form) {
    var input = document.getElementById('bulletin');
    var info = document.getElementById('bulletin-info');
    var max = parseInt(form.dataset.maxMo || '5', 10) * 1024 * 1024;
    input.addEventListener('change', function () {
      var f = input.files[0];
      if (!f) { info.textContent = 'Aucun fichier choisi.'; return; }
      var mo = (f.size / 1048576).toFixed(1).replace('.', ',');
      if (f.type !== 'application/pdf' && !/\.pdf$/i.test(f.name)) {
        input.value = ''; info.textContent = 'Ce fichier n’est pas un PDF. Choisissez votre bulletin au format PDF.'; return;
      }
      if (f.size > max) {
        input.value = ''; info.textContent = 'Fichier trop volumineux (' + mo + ' Mo). Maximum : ' + (max / 1048576) + ' Mo.'; return;
      }
      info.textContent = f.name + ' (' + mo + ' Mo) prêt à être envoyé.';
    });
    form.addEventListener('submit', function () {
      var b = form.querySelector('button[type=submit]');
      b.disabled = true; b.textContent = 'Envoi en cours…';
    });
  }
  // Confirmation avant décision / renvoi d'e-mail
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.dataset.confirm)) e.preventDefault(); });
  });
})();
