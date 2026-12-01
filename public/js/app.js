const $ = (s) => document.querySelector(s);
const rupiah = (n) => "Rp " + n.toLocaleString("id-ID");

// ---- toast ----
let tt;
function toast(msg) {
  const t = $("#toast");
  if (!t) return;
  t.textContent = msg;
  t.classList.add("show");
  clearTimeout(tt);
  tt = setTimeout(() => t.classList.remove("show"), 3600);
}
if (window.FLASH) setTimeout(() => toast(window.FLASH), 250);

// ---- konfirmasi sebelum hapus/batal ----
const confirmDlg = $("#confirmDlg");
let pendingForm = null;
document.addEventListener("submit", (e) => {
  const form = e.target;
  const msg = form.dataset?.confirm;
  if (!msg || form.dataset.confirmed === "1") return;
  e.preventDefault();
  if (!confirmDlg) {
    if (confirm(msg)) {
      form.dataset.confirmed = "1";
      form.submit();
    }
    return;
  }
  pendingForm = form;
  document.querySelectorAll("details.user-menu[open], details.notif-menu[open]").forEach((d) => {
    d.open = false;
  });
  $("#confirmTitle").textContent = form.dataset.confirmTitle || "Konfirmasi";
  $("#confirmMsg").textContent = msg;
  const meta = form.dataset.confirmMeta;
  const metaEl = $("#confirmMeta");
  if (meta) {
    metaEl.textContent = meta;
    metaEl.hidden = false;
  } else {
    metaEl.hidden = true;
  }
  const okBtn = $("#confirmOkBtn");
  okBtn.textContent = form.dataset.confirmOk || "Ya, lanjutkan";
  const tone = form.dataset.confirmTone === "primary" ? "primary" : "danger";
  okBtn.classList.remove("danger", "primary");
  okBtn.classList.add(tone);
  confirmDlg.showModal();
});

if (confirmDlg) {
  confirmDlg.querySelectorAll("[data-confirm-cancel]").forEach((btn) =>
    btn.addEventListener("click", () => {
      pendingForm = null;
      confirmDlg.close();
    })
  );
  confirmDlg.addEventListener("click", (e) => {
    if (e.target === confirmDlg) {
      pendingForm = null;
      confirmDlg.close();
    }
  });
  confirmDlg.addEventListener("cancel", () => {
    pendingForm = null;
  });
  $("#confirmOkBtn").addEventListener("click", () => {
    const form = pendingForm;
    pendingForm = null;
    confirmDlg.close();
    if (form) {
      form.dataset.confirmed = "1";
      form.submit();
    }
  });
}

// ---- salin teks (kode booking) ----
document.addEventListener("click", async (e) => {
  const btn = e.target.closest("[data-copy]");
  if (!btn) return;
  try {
    await navigator.clipboard.writeText(btn.dataset.copy);
    toast(btn.dataset.copyMsg || "Disalin ke clipboard.");
  } catch {}
});

// ---- toggle lihat/sembunyikan password ----
document.addEventListener("click", (e) => {
  const btn = e.target.closest("[data-pw-toggle]");
  if (!btn) return;
  const input = document.getElementById(btn.dataset.pwToggle);
  if (!input) return;
  const show = input.type === "password";
  input.type = show ? "text" : "password";
  btn.setAttribute("aria-label", show ? "Sembunyikan password" : "Tampilkan password");
});

// ---- tutup menu akun & notifikasi saat klik di luar ----
document.addEventListener("click", (e) => {
  document.querySelectorAll("details.user-menu[open], details.notif-menu[open]").forEach((d) => {
    if (!d.contains(e.target)) d.open = false;
  });
});

// ---- filter area + pencarian bengkel ----
(() => {
  const filterWrap = $("#filters");
  const searchInput = $("#shopSearch");
  if (!filterWrap && !searchInput) return;

  let activeArea = "Semua";
  let query = "";

  function applyShopFilters() {
    let visible = 0;
    document.querySelectorAll(".card[data-area]").forEach((c) => {
      const areaMatch = activeArea === "Semua" || c.dataset.area === activeArea;
      const text = c.dataset.search || "";
      const queryMatch = !query || text.includes(query);
      const show = areaMatch && queryMatch;
      c.hidden = !show;
      if (show) visible++;
    });
    const emptyEl = $("#shopEmpty");
    if (emptyEl) emptyEl.hidden = visible > 0;
  }

  filterWrap?.addEventListener("click", (e) => {
    const a = e.target.dataset.a;
    if (!a) return;
    activeArea = a;
    document.querySelectorAll("#filters button").forEach((b) => b.setAttribute("aria-selected", b.dataset.a === a));
    applyShopFilters();
  });

  searchInput?.addEventListener("input", () => {
    query = searchInput.value.trim().toLowerCase();
    applyShopFilters();
  });
})();

// ---- filter riwayat ----
$("#historyFilters")?.addEventListener("click", (e) => {
  const btn = e.target.closest("button[data-hs]");
  if (!btn) return;
  const st = btn.dataset.hs;
  document.querySelectorAll("#historyFilters button").forEach((b) => b.setAttribute("aria-selected", b === btn));
  document.querySelectorAll("#historyList .bk[data-history-status]").forEach((row) => {
    row.hidden = st !== "all" && row.dataset.historyStatus !== st;
  });
});

// ---- booking dialog ----
const dlg = $("#bookDlg");
if (dlg && window.TIMES) {
  const form = $("#bookForm");
  const methodInput = $("#fMethod");
  const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
  const days = [...Array(7)].map((_, i) => { const d = new Date(); d.setDate(d.getDate() + i); return d; });
  let state = { dayIdx: 0, time: null, payment: "cash", taken: [], origDate: null, origTime: null };

  function render() {
    $("#dayOpts").innerHTML = days.map((d, i) =>
      `<button type="button" data-d="${i}" aria-pressed="${state.dayIdx === i}">${i === 0 ? "Hari ini" : d.toLocaleDateString("id-ID", { weekday: "short" })}<small>${d.getDate()} ${d.toLocaleDateString("id-ID", { month: "short" })}</small></button>`
    ).join("");

    const date = iso(days[state.dayIdx]);
    if (state.time && state.taken.includes(`${date} ${state.time}`)) state.time = null;

    const now = new Date();
    $("#timeOpts").innerHTML = window.TIMES.map((t) => {
      const [h, m] = t.split(":").map(Number);
      const past = state.dayIdx === 0 && (h < now.getHours() || (h === now.getHours() && m <= now.getMinutes()));
      const isOrig = date === state.origDate && t === state.origTime;
      const off = (!isOrig && past) || state.taken.includes(`${date} ${t}`);
      return `<button type="button" data-t="${t}" ${off ? "disabled" : ""} aria-pressed="${state.time === t}">${t.replace(":", ".")}</button>`;
    }).join("");

    document.querySelectorAll("#payOpts button").forEach((b) => {
      b.setAttribute("aria-pressed", b.dataset.p === state.payment ? "true" : "false");
    });

    const picked = [...document.querySelectorAll('#svcOpts [aria-pressed="true"]')];
    $("#svcInputs").innerHTML = picked.map((b) => `<input type="hidden" name="services[]" value="${b.dataset.s}">`).join("");
    const total = picked.reduce((a, b) => a + Number(b.dataset.price), 0);
    $("#sumPrice").textContent = total ? rupiah(total) : "—";

    $("#fDate").value = date;
    $("#fTime").value = state.time || "";
    if ($("#fPayment")) $("#fPayment").value = state.payment || "cash";
    $("#confirmBtn").disabled = !state.time || !picked.length || !state.payment;
  }

  async function openBookingDialog({ shopId, shopName, eyebrow, action, isEdit, services, motor, plate, notes, paymentMethod, dayIdx, time, ignoreId }) {
    form.action = action;
    methodInput.disabled = !isEdit;
    $("#fShop").value = shopId;
    $("#dlgShop").textContent = shopName;
    $("#dlgShopArea").textContent = eyebrow;
    $("#motor").value = motor;
    $("#plat").value = plate;
    if ($("#notes")) $("#notes").value = notes || "";
    $("#confirmBtn").textContent = isEdit ? "Simpan perubahan" : "Konfirmasi booking";

    document.querySelectorAll("#svcOpts button").forEach((b) => {
      b.setAttribute("aria-pressed", services.includes(b.dataset.s) ? "true" : "false");
    });

    state = {
      dayIdx,
      time,
      payment: paymentMethod || "cash",
      taken: [],
      origDate: isEdit ? iso(days[dayIdx] ?? days[0]) : null,
      origTime: isEdit ? time : null,
    };
    render();
    dlg.showModal();
    try {
      const q = ignoreId ? `?ignore=${ignoreId}` : "";
      state.taken = await (await fetch(`/shops/${shopId}/slots${q}`)).json();
      render();
    } catch {}
  }

  document.querySelectorAll("[data-book]").forEach((btn) =>
    btn.addEventListener("click", () => openBookingDialog({
      shopId: btn.dataset.book,
      shopName: btn.dataset.name,
      eyebrow: `${btn.dataset.area} · ★ ${btn.dataset.rating}`,
      action: form.dataset.storeAction,
      isEdit: false,
      services: ["rutin"],
      motor: "",
      plate: "",
      notes: "",
      paymentMethod: "cash",
      dayIdx: 0,
      time: null,
      ignoreId: null,
    }))
  );

  document.querySelectorAll("[data-edit-booking]").forEach((btn) =>
    btn.addEventListener("click", () => {
      const b = JSON.parse(btn.dataset.editBooking);
      const foundIdx = days.findIndex((d) => iso(d) === b.date);
      const dayIdx = foundIdx >= 0 ? foundIdx : 0;
      const time = foundIdx >= 0 ? b.time : null;
      openBookingDialog({
        shopId: b.shop_id,
        shopName: b.shop_name,
        eyebrow: `Edit #${b.code} · ${b.shop_area} · ★ ${b.shop_rating}`,
        action: b.action,
        isEdit: true,
        services: b.services || [],
        motor: b.motor || "",
        plate: b.plate || "",
        notes: b.notes || "",
        paymentMethod: b.payment_method || "cash",
        dayIdx,
        time,
        ignoreId: b.id,
      });
    })
  );

  document.querySelectorAll("[data-rebook]").forEach((btn) =>
    btn.addEventListener("click", () => {
      const b = JSON.parse(btn.dataset.rebook);
      openBookingDialog({
        shopId: b.shop_id,
        shopName: b.shop_name,
        eyebrow: `${b.shop_area} · ★ ${b.shop_rating}`,
        action: b.action,
        isEdit: false,
        services: b.services || ["rutin"],
        motor: b.motor || "",
        plate: b.plate || "",
        notes: b.notes || "",
        paymentMethod: b.payment_method || "cash",
        dayIdx: 0,
        time: null,
        ignoreId: null,
      });
    })
  );

  $("#svcOpts").addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!b) return;
    b.setAttribute("aria-pressed", b.getAttribute("aria-pressed") !== "true");
    render();
  });
  $("#dayOpts").addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!b) return;
    state.dayIdx = +b.dataset.d;
    state.time = null;
    render();
  });
  $("#timeOpts").addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!b || b.disabled) return;
    state.time = b.dataset.t;
    render();
  });
  $("#payOpts")?.addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!b) return;
    state.payment = b.dataset.p;
    render();
  });
}

// ---- halaman pembayaran (/bookings/{id}/bayar) ----
const payForm = $("#payForm");
if (payForm) {
  const payInput = $("#payMethodInput");
  const tabs = [...payForm.querySelectorAll("[data-pay-tab]")];
  const panels = [...payForm.querySelectorAll("[data-pay-panel]")];
  const debitFields = [...payForm.querySelectorAll("[data-debit-field]")];

  function selectPayTab(method) {
    payInput.value = method;
    tabs.forEach((t) => t.setAttribute("aria-selected", t.dataset.payTab === method ? "true" : "false"));
    panels.forEach((p) => (p.hidden = p.dataset.payPanel !== method));
    debitFields.forEach((el) => (el.disabled = method !== "debit"));
  }

  selectPayTab(payForm.dataset.selected || "cash");
  tabs.forEach((t) => t.addEventListener("click", () => selectPayTab(t.dataset.payTab)));

  const cardNum = $("#cardNumber");
  const cardHolder = $("#cardHolder");
  const cardExp = $("#cardExp");
  const pvNum = $("#pvCardNum");
  const pvName = $("#pvCardName");
  const pvExp = $("#pvCardExp");

  cardNum?.addEventListener("input", () => {
    const digits = cardNum.value.replace(/\D/g, "").slice(0, 19);
    cardNum.value = digits.replace(/(\d{4})(?=\d)/g, "$1 ");
    if (pvNum) pvNum.textContent = digits ? digits.replace(/\d(?=\d{4})/g, "•").replace(/(.{4})(?=.)/g, "$1 ") : "•••• •••• •••• ••••";
  });
  cardHolder?.addEventListener("input", () => {
    if (pvName) pvName.textContent = (cardHolder.value || "NAMA PEMILIK").toUpperCase();
  });
  cardExp?.addEventListener("input", () => {
    const d = cardExp.value.replace(/\D/g, "").slice(0, 4);
    cardExp.value = d.length > 2 ? `${d.slice(0, 2)}/${d.slice(2)}` : d;
    if (pvExp) pvExp.textContent = cardExp.value || "MM/YY";
  });
}

// ---- notifikasi pesanan real-time untuk admin ----
const notifMenu = $("#adminNotifMenu");
if (notifMenu) {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
  const listEl = $("#adminNotifList");
  const clearBtn = notifMenu.querySelector("[data-notif-read-all]");
  const badges = [...document.querySelectorAll("[data-notif-badge]")];
  const seenIds = new Set([...document.querySelectorAll("[data-notif-item]")].map((el) => el.dataset.notifItem));

  function playChime() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = "sine";
      osc.frequency.setValueAtTime(880, ctx.currentTime);
      osc.frequency.exponentialRampToValueAtTime(1174, ctx.currentTime + 0.12);
      gain.gain.setValueAtTime(0.06, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.28);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.28);
    } catch {}
  }

  function setUnreadCount(n) {
    badges.forEach((b) => {
      b.textContent = n;
      b.hidden = n <= 0;
    });
    if (clearBtn) clearBtn.hidden = n <= 0;
  }

  function buildNotifItem(item) {
    const a = document.createElement("a");
    a.href = item.url;
    a.className = `notif-item${item.unread ? " unread" : ""}`;
    a.dataset.notifItem = item.id;
    a.dataset.readUrl = item.read_url;

    const row = document.createElement("div");
    row.className = "notif-row";
    const code = document.createElement("b");
    code.className = "mono";
    code.textContent = `#${item.code}`;
    const ago = document.createElement("span");
    ago.className = "muted";
    ago.textContent = item.ago;
    row.append(code, ago);

    const p = document.createElement("p");
    p.append(document.createTextNode(`${item.customer} pesan di `));
    const shop = document.createElement("b");
    shop.textContent = item.shop;
    p.append(shop);

    const small = document.createElement("small");
    small.className = "muted";
    small.textContent = `${item.date}, ${item.time} · ${item.payment_method} · ${rupiah(Number(item.total || 0))}`;

    a.append(row, p, small);
    return a;
  }

  listEl?.addEventListener("click", (e) => {
    const item = e.target.closest("[data-notif-item]");
    if (!item || !item.classList.contains("unread")) return;
    fetch(item.dataset.readUrl, {
      method: "POST",
      headers: { "X-CSRF-TOKEN": csrf, Accept: "application/json" },
      keepalive: true,
    }).catch(() => {});
  });

  clearBtn?.addEventListener("click", async () => {
    try {
      await fetch(notifMenu.dataset.readAllUrl, {
        method: "POST",
        headers: { "X-CSRF-TOKEN": csrf, Accept: "application/json" },
      });
      setUnreadCount(0);
      listEl?.querySelectorAll(".notif-item.unread").forEach((el) => el.classList.remove("unread"));
    } catch {}
  });

  async function pollNotifs() {
    try {
      const res = await fetch(notifMenu.dataset.pollUrl, { headers: { Accept: "application/json" } });
      if (!res.ok) return;
      const data = await res.json();
      setUnreadCount(data.unread || 0);

      const newItems = (data.items || []).filter((it) => it.unread && !seenIds.has(it.id));
      (data.items || []).forEach((it) => seenIds.add(it.id));

      if (listEl) {
        listEl.innerHTML = "";
        if (!data.items || !data.items.length) {
          const empty = document.createElement("div");
          empty.className = "notif-empty muted";
          empty.textContent = "Belum ada notifikasi pesanan.";
          listEl.append(empty);
        } else {
          data.items.forEach((it) => listEl.append(buildNotifItem(it)));
        }
      }

      if (newItems.length) {
        const latest = newItems[0];
        toast(`Pesanan baru #${latest.code} · ${latest.customer} (${latest.shop})`);
        playChime();
      }
    } catch {}
  }

  setInterval(pollNotifs, 10000);
}
