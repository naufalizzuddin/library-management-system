/* Dimuat di <head> tanpa defer agar tema terpasang sebelum halaman tergambar (tidak berkedip). */
(function () {
  var tema = null;
  try { tema = localStorage.getItem("perpusku-tema"); } catch (e) { /* mode privat */ }
  if (tema !== "light" && tema !== "dark") {
    tema = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
  }
  document.documentElement.setAttribute("data-theme", tema);
})();
