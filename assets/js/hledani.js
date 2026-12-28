(function () {
  var pole = document.getElementById('hledani-pole'), vysledky = document.getElementById('hledani-vysledky'), data = [];
  function bez(s) { return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, ' '); }
  function hledej() {
    var slova = bez(pole.value).trim().split(' ').filter(Boolean);
    vysledky.textContent = '';
    if (!slova.length) return;
    var nalezene = data.map(function (c) {
      var body = 0;
      for (var i = 0; i < slova.length; i++) {
        var t = c.t.indexOf(slova[i]) >= 0, o = c.o.indexOf(slova[i]) >= 0;
        if (!t && !o) return null;
        body += t ? 10 : 1;
      }
      return { c: c, body: body };
    }).filter(Boolean).sort(function (a, b) { return b.body - a.body; });
    if (!nalezene.length) { vysledky.innerHTML = '<p>Nic nenalezeno</p>'; return; }
    var ul = document.createElement('ul');
    nalezene.forEach(function (n) {
      var li = document.createElement('li'), a = document.createElement('a');
      a.href = n.c.adresa; a.textContent = n.c.titulek; li.appendChild(a); ul.appendChild(li);
    });
    vysledky.appendChild(ul);
  }
  var q = new URLSearchParams(location.search).get('q');
  if (q) pole.value = q;
  fetch(pole.dataset.index).then(function (r) { return r.json(); }).then(function (j) {
    data = j.map(function (c) { return { titulek: c.titulek, adresa: c.adresa, t: bez(c.titulek), o: bez(c.obsah) }; });
    hledej();
  });
  pole.addEventListener('input', hledej);
  pole.form.addEventListener('submit', function (e) { e.preventDefault(); hledej(); });
})();
