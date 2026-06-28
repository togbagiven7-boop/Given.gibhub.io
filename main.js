// SkillSphere Academy - global JS
document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.getElementById('navToggle');
  var nav = document.getElementById('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      nav.classList.toggle('open');
    });
  }

  var dashToggle = document.getElementById('dashMenuToggle');
  var sidebar = document.getElementById('dashSidebar');
  if (dashToggle && sidebar) {
    dashToggle.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });
  }
});

function ssaApi(url, method, body) {
  return fetch(url, {
    method: method || 'GET',
    headers: { 'Content-Type': 'application/json' },
    body: body ? JSON.stringify(body) : undefined
  }).then(function (r) { return r.json(); });
}
