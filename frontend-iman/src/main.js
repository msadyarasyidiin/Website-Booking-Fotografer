import "bootstrap/dist/css/bootstrap-grid.min.css";
import "datatables.net-bs5/css/dataTables.bootstrap5.css";
import "sweetalert2/dist/sweetalert2.min.css";
import Chart from "chart.js/auto";
import DataTable from "datatables.net-bs5";
import Swal from "sweetalert2";
import "./style.css";

window.Chart = Chart;
window.DataTable = DataTable;
window.Swal = Swal;

// Flash notifications via SweetAlert2 toast (bottom-end so it never blocks navbar)
const mainEl = document.getElementById("utama");
if (mainEl) {
  const toastMsg = mainEl.dataset.flashToast || mainEl.dataset.flashOk;
  const errMsg = mainEl.dataset.flashError;
  if (toastMsg) {
    mainEl.querySelectorAll(".notice:not(.error)").forEach((el) => el.remove());
    Swal.fire({
      toast: true,
      position: "bottom-end",
      icon: "success",
      title: toastMsg,
      background: "#ffffff",
      showConfirmButton: false,
      timer: 3200,
      timerProgressBar: true,
    });
  } else if (errMsg) {
    Swal.fire({
      toast: true,
      position: "bottom-end",
      icon: "error",
      title: errMsg,
      background: "#ffffff",
      showConfirmButton: false,
      timer: 4200,
      timerProgressBar: true,
    });
  }
}

// Mobile navigation drawer toggle (Apple-style simple header)
const navToggle = document.querySelector("[data-nav-toggle]");
const mobileNav = document.getElementById("mobileNav");
if (navToggle && mobileNav) {
  navToggle.addEventListener("click", () => {
    const open = mobileNav.hidden;
    mobileNav.hidden = !open;
    navToggle.classList.toggle("is-open", open);
    navToggle.setAttribute("aria-expanded", String(open));
  });
}

// Hero gallery: auto-slide every 2.8s + touch/mouse swipe + dot navigation
const heroEl = document.querySelector("[data-hero-swipe]");
const slides = [...document.querySelectorAll("[data-slide]")];
const dots = [...document.querySelectorAll("[data-dot]")];
const captionEl = document.querySelector("[data-caption]");
if (heroEl && slides.length > 1) {
  let current = 0;
  let timer = null;

  const showSlide = (idx) => {
    current = (idx + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      const active = i === current;
      slide.classList.toggle("is-active", active);
      slide.setAttribute("aria-hidden", active ? "false" : "true");
    });
    dots.forEach((dot, i) => dot.classList.toggle("is-active", i === current));
    if (captionEl) {
      captionEl.textContent = slides[current].getAttribute("aria-label") || "";
    }
  };

  const resetAuto = () => {
    if (timer) clearInterval(timer);
    timer = setInterval(() => showSlide(current + 1), 2800);
  };

  dots.forEach((dot) =>
    dot.addEventListener("click", () => {
      showSlide(Number(dot.dataset.dot));
      resetAuto();
    }),
  );

  // Touch & pointer swipe support (ignore drags starting on links/buttons)
  let startX = null;
  const onStart = (x, target) => {
    if (target.closest("a, button")) return;
    startX = x;
    if (timer) clearInterval(timer);
  };
  const onEnd = (x) => {
    if (startX === null) return;
    const dx = x - startX;
    startX = null;
    if (Math.abs(dx) >= 40) {
      showSlide(dx < 0 ? current + 1 : current - 1);
    }
    resetAuto();
  };

  heroEl.addEventListener(
    "touchstart",
    (e) => onStart(e.touches[0].clientX, e.target),
    { passive: true },
  );
  heroEl.addEventListener(
    "touchend",
    (e) => onEnd(e.changedTouches[0].clientX),
    { passive: true },
  );
  heroEl.addEventListener("mousedown", (e) => onStart(e.clientX, e.target));
  window.addEventListener("mouseup", (e) => onEnd(e.clientX));

  resetAuto();
}

// Portfolio photo lightbox
document.querySelectorAll("[data-photo]").forEach((button) =>
  button.addEventListener("click", () => {
    Swal.fire({
      imageUrl: button.dataset.photo,
      imageAlt: button.dataset.title,
      titleText: button.dataset.title,
      background: "#ffffff",
      showConfirmButton: false,
      showCloseButton: true,
      width: "min(820px, 94vw)",
    });
  }),
);

// SweetAlert2 confirmation before sensitive form/button submissions
document.addEventListener("submit", async (event) => {
  const form = event.target;
  const msg = event.submitter?.dataset.confirm || form.dataset.confirm;
  if (!msg || form.dataset.accepted) return;
  event.preventDefault();
  const answer = await Swal.fire({
    titleText: msg,
    background: "#ffffff",
    showCancelButton: true,
    confirmButtonText: "Ya, lanjutkan",
    cancelButtonText: "Batal",
    focusCancel: true,
    confirmButtonColor: "#282820",
  });
  if (answer.isConfirmed) {
    form.dataset.accepted = "1";
    form.requestSubmit(event.submitter ?? undefined);
  }
});

// Booking form dynamic price & package specs summary
const pack = document.querySelector("[data-pack]");
function updatePrice() {
  const opt = pack.selectedOptions[0];
  const price = Number(opt?.dataset.price || 0);
  const format = (value) =>
    new Intl.NumberFormat("id-ID", {
      style: "currency",
      currency: "IDR",
      maximumFractionDigits: 0,
    }).format(value);
  const dp = Math.round(price * 0.3);
  const dpEl = document.querySelector("b[data-dp]");
  const balEl = document.querySelector("b[data-balance]");
  const durEl = document.querySelector("b[data-duration]");
  const outEl = document.querySelector("b[data-output]");
  const turnEl = document.querySelector("b[data-turnaround]");
  if (dpEl) dpEl.textContent = format(dp);
  if (balEl) balEl.textContent = format(price - dp);
  if (durEl) durEl.textContent = opt?.dataset.duration || "-";
  if (outEl) outEl.textContent = opt?.dataset.output || "-";
  if (turnEl) turnEl.textContent = opt?.dataset.turnaround || "-";
}
if (pack) {
  pack.addEventListener("change", updatePrice);
  updatePrice();
}

// Change request replacement slot visibility
const kind = document.querySelector("[data-change-kind]");
if (kind) {
  const row = document.querySelector("[data-replacement]");
  const refresh = () => {
    row.hidden = kind.value !== "Ubah jadwal";
    row.querySelector("select").disabled = row.hidden;
  };
  kind.addEventListener("change", refresh);
  refresh();
}

// DataTables server-side for studio & customer orders
const ordersTable = document.getElementById("imanOrdersTable");
if (ordersTable && ordersTable.dataset.ajax) {
  const isAdmin = ordersTable.dataset.admin === "1";
  const statusSelect = document.querySelector("[data-status-filter]");
  const cols = [
    { data: "id", name: "id", visible: false },
    { data: "code_link", name: "id", orderable: true, searchable: true },
  ];
  if (isAdmin) {
    cols.push({ data: "customer", name: "customer", orderable: false });
  }
  cols.push(
    { data: "name", name: "name" },
    { data: "schedule", name: "slot_id", orderable: false, searchable: false },
    { data: "price", name: "price" },
    { data: "state", name: "state" },
    { data: "actions", name: "actions", orderable: false, searchable: false },
  );

  const buildAjaxUrl = () => {
    const base = ordersTable.dataset.ajax;
    const st = statusSelect ? statusSelect.value : "";
    return st ? `${base}?status=${encodeURIComponent(st)}` : base;
  };

  const dt = new DataTable(ordersTable, {
    serverSide: true,
    processing: true,
    ajax: buildAjaxUrl(),
    columns: cols,
    order: [[0, "desc"]],
    pageLength: 10,
    lengthMenu: [10, 25, 50, 100],
    language: {
      search: "Cari:",
      lengthMenu: "Tampilkan _MENU_ data",
      info: "Menampilkan _START_–_END_ dari _TOTAL_ pesanan",
      infoEmpty: "Belum ada pesanan",
      emptyTable: "Belum ada pesanan yang sesuai.",
      zeroRecords: "Tidak ada pesanan yang cocok.",
      processing: "Memuat data...",
      paginate: { previous: "←", next: "→" },
    },
  });

  if (statusSelect) {
    statusSelect.addEventListener("change", () =>
      dt.ajax.url(buildAjaxUrl()).load(),
    );
  }
}

// Chart.js dashboard analytics
const chartGrid = document.querySelector("[data-chart-url]");
if (chartGrid) {
  fetch(chartGrid.dataset.chartUrl, {
    headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
  })
    .then((r) => (r.ok ? r.json() : null))
    .then((data) => {
      if (!data) return;
      const palette = [
        "#181917",
        "#ffcf04",
        "#556b4f",
        "#9d7d2f",
        "#4c5c68",
        "#b5654d",
        "#7d8471",
      ];
      const serviceCanvas = document.getElementById("imanServiceChart");
      if (serviceCanvas) {
        new Chart(serviceCanvas, {
          type: "bar",
          data: {
            labels: data.services.labels.length
              ? data.services.labels
              : ["Belum ada booking"],
            datasets: [
              {
                label: "Jumlah Booking",
                data: data.services.counts.length ? data.services.counts : [0],
                backgroundColor: "#ffcf04",
                borderColor: "#181917",
                borderWidth: 1,
                borderRadius: 6,
              },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            plugins: { legend: { display: false } },
          },
        });
      }
      const stateCanvas = document.getElementById("imanStateChart");
      if (stateCanvas) {
        new Chart(stateCanvas, {
          type: "doughnut",
          data: {
            labels: data.states.labels.length
              ? data.states.labels
              : ["Belum ada booking"],
            datasets: [
              {
                data: data.states.counts.length ? data.states.counts : [1],
                backgroundColor: palette,
                borderWidth: 2,
                borderColor: "#ffffff",
              },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: "bottom" } },
          },
        });
      }
    })
    .catch(() => {});
}
