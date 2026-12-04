/* Perpusku — interaksi kecil tanpa dependensi. Semua fitur tetap jalan tanpa JavaScript. */
(function () {
  "use strict";

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  /* ---------- Tema terang/gelap ---------- */
  $$("[data-theme-toggle]").forEach((btn) => {
    const sync = () => btn.setAttribute("aria-pressed", String(document.documentElement.dataset.theme === "dark"));
    sync();
    btn.addEventListener("click", () => {
      const next = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
      document.documentElement.setAttribute("data-theme", next);
      try { localStorage.setItem("perpusku-tema", next); } catch (e) { /* mode privat */ }
      $$("[data-theme-toggle]").forEach((b) => b.setAttribute("aria-pressed", String(next === "dark")));
    });
  });

  /* ---------- Toast ---------- */
  function closeToast(toast) {
    toast.classList.add("is-leaving");
    setTimeout(() => toast.remove(), 200);
  }
  $$(".toast").forEach((toast) => {
    const wait = toast.classList.contains("toast-error") ? 9000 : 5000;
    let timer = setTimeout(() => closeToast(toast), wait);
    toast.addEventListener("mouseenter", () => clearTimeout(timer));
    toast.addEventListener("mouseleave", () => { timer = setTimeout(() => closeToast(toast), 2500); });
    const btn = $("[data-dismiss]", toast);
    if (btn) btn.addEventListener("click", () => closeToast(toast));
  });

  /* ---------- Dialog konfirmasi untuk <form data-confirm> ---------- */
  const dialog = $("#confirm");
  document.addEventListener("submit", (e) => {
    const form = e.target;
    if (!form.matches("[data-confirm]") || form.dataset.confirmed === "1") return;
    e.preventDefault();
    if (!dialog || typeof dialog.showModal !== "function") {
      if (window.confirm(form.dataset.confirm)) { form.dataset.confirmed = "1"; form.requestSubmit(e.submitter); }
      return;
    }
    $("[data-confirm-title]", dialog).textContent = form.dataset.confirmTitle || "Lanjutkan?";
    $("[data-confirm-text]", dialog).textContent = form.dataset.confirm;
    const ok = $("[data-confirm-ok]", dialog);
    ok.textContent = form.dataset.confirmOk || "Ya, lanjutkan";
    ok.className = "btn " + (form.dataset.confirmTone === "danger" ? "btn-danger" : "btn-primary");
    dialog.returnValue = "";
    dialog.showModal();
    dialog.addEventListener("close", function onClose() {
      dialog.removeEventListener("close", onClose);
      if (dialog.returnValue === "ok") {
        form.dataset.confirmed = "1";
        form.requestSubmit(e.submitter);
      }
    });
  });
  if (dialog) dialog.addEventListener("click", (e) => { if (e.target === dialog) dialog.close(); });

  /* ---------- Tombol memuat & cegah kirim ganda ---------- */
  document.addEventListener("submit", (e) => {
    if (e.defaultPrevented) return;
    const form = e.target;
    if (form.dataset.sending === "1") { e.preventDefault(); return; }
    form.dataset.sending = "1";
    const btn = e.submitter && e.submitter.matches(".btn") ? e.submitter : $("button[type=submit].btn", form);
    if (btn && !form.hasAttribute("data-no-loading")) btn.classList.add("is-loading");
  });
  window.addEventListener("pageshow", () => {
    $$("form[data-sending]").forEach((f) => { delete f.dataset.sending; delete f.dataset.confirmed; });
    $$(".btn.is-loading").forEach((b) => b.classList.remove("is-loading"));
  });

  /* ---------- Filter otomatis & pintasan "/" untuk pencarian ---------- */
  $$("[data-autosubmit]").forEach((el) => el.addEventListener("change", () => el.form.requestSubmit()));
  document.addEventListener("keydown", (e) => {
    if (e.key !== "/" || e.ctrlKey || e.metaKey || e.altKey) return;
    const tag = document.activeElement ? document.activeElement.tagName : "";
    if (["INPUT", "TEXTAREA", "SELECT"].includes(tag)) return;
    const search = $("[data-search]");
    if (!search) return;
    e.preventDefault();
    search.focus();
    search.select();
  });

  /* ---------- Tampilkan/sembunyikan kata sandi ---------- */
  $$("[data-reveal]").forEach((btn) => {
    const input = document.getElementById(btn.dataset.reveal);
    btn.addEventListener("click", () => {
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.setAttribute("aria-pressed", String(show));
      btn.setAttribute("aria-label", show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
      $("use", btn).setAttribute("href", show ? "#i-eye-off" : "#i-eye");
    });
  });

  /* ---------- Isi akun demo ---------- */
  $$("[data-demo]").forEach((btn) => btn.addEventListener("click", () => {
    $("#username").value = btn.dataset.demo;
    $("#password").value = btn.dataset.password;
    $("#username").form.requestSubmit();
  }));

  /* ---------- Pratinjau sampul sebelum diunggah ---------- */
  const coverInput = $("[data-cover-input]");
  if (coverInput) {
    const preview = $("[data-cover-preview]");
    const maxBytes = Number(coverInput.dataset.maxMb || 2) * 1024 * 1024;
    const note = $("[data-cover-note]");
    coverInput.addEventListener("change", () => {
      const file = coverInput.files[0];
      if (!file) return;
      if (file.size > maxBytes) {
        note.textContent = "File terlalu besar (maks. " + coverInput.dataset.maxMb + " MB).";
        note.className = "field-error";
        coverInput.value = "";
        return;
      }
      note.textContent = file.name;
      note.className = "field-hint";
      const img = document.createElement("img");
      img.alt = "";
      img.src = URL.createObjectURL(file);
      img.onload = () => URL.revokeObjectURL(img.src);
      const box = preview.querySelector(".cover");
      const old = box.querySelector(".cover-art, img");
      if (old) old.remove();
      box.appendChild(img);
    });
  }

  /* ---------- Jatuh tempo mengikuti tanggal pinjam ---------- */
  const borrowed = $("[data-borrowed]");
  const due = $("[data-due]");
  if (borrowed && due) {
    const days = Number(due.dataset.days || 7);
    borrowed.addEventListener("change", () => {
      const d = new Date(borrowed.value + "T00:00:00");
      if (isNaN(d)) return;
      d.setDate(d.getDate() + days);
      const pad = (n) => String(n).padStart(2, "0");
      due.value = d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate());
      due.min = borrowed.value;
    });
  }

  /* ---------- Penghitung karakter ---------- */
  $$("[data-count]").forEach((el) => {
    const out = document.getElementById(el.dataset.count);
    const max = Number(el.getAttribute("maxlength"));
    const sync = () => { out.textContent = el.value.length + " / " + max.toLocaleString("id-ID"); };
    el.addEventListener("input", sync);
    sync();
  });
})();
