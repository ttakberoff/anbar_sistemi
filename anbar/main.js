// ===== ANBAR SİSTEMİ - ANA JS =====

// Modal idarəetmə
function modalAc(id) {
    document.getElementById(id).classList.add('open');
}
function modalBag(id) {
    document.getElementById(id).classList.remove('open');
}

// Overlay-ə klik ilə bağla
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.classList.remove('open');
        });
    });

    // Auto-hide alerts
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => { alert.style.opacity = '0'; alert.style.transition = 'opacity .5s'; setTimeout(() => alert.remove(), 500); }, 4000);
    });
});

// Silinmə təsdiqi
function silmeTesd(mesaj) {
    return confirm(mesaj || 'Bu qeydi silmək istədiyinizə əminsiniz?');
}

// Əməliyyat sətiri əlavə et (Alış/Satış formalarında)
let setrSayisi = 0;
function yeniSetrElave(mehsullar) {
    setrSayisi++;
    const konteyner = document.getElementById('setr-konteyner');
    if (!konteyner) return;

    const div = document.createElement('div');
    div.className = 'emel-row';
    div.id = 'setr-' + setrSayisi;

    let options = '<option value="">-- Məhsul seçin --</option>';
    mehsullar.forEach(m => {
        options += `<option value="${m.id}" data-qiymet="${m.default_qiymet}" data-stok="${m.stok_miqdar}">${m.ad} (stok: ${m.stok_miqdar})</option>`;
    });

    div.innerHTML = `
        <div>
            <select name="mehsul_id[]" class="mehsul-select" onchange="qiymetDoldur(this)" required>
                ${options}
            </select>
        </div>
        <div>
            <input type="number" name="miqdar[]" class="miqdar-input" placeholder="Miqdar"
                   step="0.001" min="0.001" required onchange="cemuHesabla()" oninput="cemuHesabla()">
        </div>
        <div>
            <input type="number" name="qiymet[]" class="qiymet-input" placeholder="Qiymət"
                   step="0.01" min="0" required onchange="cemuHesabla()" oninput="cemuHesabla()">
        </div>
        <div>
            <input type="text" class="cem-goster" placeholder="0.00 ₼" readonly
                   style="background:#f3f4f6; font-weight:600; color:var(--primary);">
        </div>
        <div>
            <button type="button" class="btn btn-danger btn-sm" onclick="setriSil(${setrSayisi})">✕</button>
        </div>
    `;
    konteyner.appendChild(div);
}

function qiymetDoldur(sel) {
    const row = sel.closest('.emel-row');
    const qiymetInput = row.querySelector('.qiymet-input');
    if (sel.selectedOptions[0]) {
        const q = sel.selectedOptions[0].dataset.qiymet;
        if (q) qiymetInput.value = parseFloat(q).toFixed(2);
    }
    cemuHesabla();
}

function setriSil(id) {
    const el = document.getElementById('setr-' + id);
    if (el) el.remove();
    cemuHesabla();
}

function cemuHesabla() {
    let cem = 0;
    document.querySelectorAll('.emel-row').forEach(row => {
        const miqdar = parseFloat(row.querySelector('.miqdar-input')?.value) || 0;
        const qiymet = parseFloat(row.querySelector('.qiymet-input')?.value) || 0;
        const sat    = miqdar * qiymet;
        cem += sat;
        const goster = row.querySelector('.cem-goster');
        if (goster) goster.value = sat.toFixed(2) + ' ₼';
    });
    const el = document.getElementById('umumi-cem');
    if (el) el.textContent = cem.toFixed(2) + ' ₼';
}

// Axtarış filter (cədvəl üçün)
function cedvelAxtar(inputId, cedvelId) {
    const q = document.getElementById(inputId).value.toLowerCase();
    document.querySelectorAll('#' + cedvelId + ' tbody tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
