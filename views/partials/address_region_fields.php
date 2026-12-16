<?php
/**
 * Reusable normalized region & verified address fields partial.
 * Expects: $regionTree (from Region::frontendTree()), $addrValues (array),
 * optional $showRecipientFields (bool), $showDefaultToggle (bool).
 */
$showRecipientFields = $showRecipientFields ?? true;
$showDefaultToggle = $showDefaultToggle ?? true;
$addrValues = $addrValues ?? [];
$selectedLabel = (string) ($addrValues['label'] ?? 'Rumah');
$selectedProvinceId = (int) ($addrValues['province_id'] ?? 0);
$selectedCityId = (int) ($addrValues['city_id'] ?? 0);
$selectedDistrictId = (int) ($addrValues['district_id'] ?? 0);
$postalVal = (string) ($addrValues['postal_code'] ?? '');
$formIdPrefix = $formIdPrefix ?? 'addr';
?>

<div class="region-verify-box" id="<?= e($formIdPrefix) ?>_box">
    <?php if ($showRecipientFields): ?>
        <div class="form-row-2">
            <label>Label Alamat
                <select name="label" required>
                    <?php foreach (address_label_options() as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= $selectedLabel === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Nama Penerima
                <input type="text" name="recipient_name" value="<?= e($addrValues['recipient_name'] ?? '') ?>" minlength="3" maxlength="100" required placeholder="Nama lengkap penerima">
            </label>
        </div>

        <label>No HP Penerima (WhatsApp/Aktif)
            <input type="text" name="phone" value="<?= e($addrValues['phone'] ?? '') ?>" required placeholder="Contoh: 081234567890">
        </label>
    <?php else: ?>
        <label>Label Alamat
            <select name="address_label" required>
                <?php foreach (address_label_options() as $opt): ?>
                    <option value="<?= e($opt) ?>" <?= $selectedLabel === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endif; ?>

    <div class="form-row-2">
        <label>Provinsi
            <select name="province_id" id="<?= e($formIdPrefix) ?>_province" required>
                <option value="">-- Pilih Provinsi --</option>
                <?php foreach ($regionTree['provinces'] as $prov): ?>
                    <option value="<?= (int) $prov['id'] ?>" <?= $selectedProvinceId === (int) $prov['id'] ? 'selected' : '' ?>>
                        <?= e($prov['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Kota / Kabupaten
            <select name="city_id" id="<?= e($formIdPrefix) ?>_city" required>
                <option value="">-- Pilih Kota/Kabupaten --</option>
            </select>
        </label>
    </div>

    <div class="form-row-2">
        <label>Kecamatan / Daerah
            <select name="district_id" id="<?= e($formIdPrefix) ?>_district" required>
                <option value="">-- Pilih Kecamatan/Daerah --</option>
            </select>
        </label>

        <label>Kode Pos (5 Digit Unik per Daerah)
            <div class="postal-verify-row">
                <input
                    type="text"
                    name="postal_code"
                    id="<?= e($formIdPrefix) ?>_postal"
                    value="<?= e($postalVal) ?>"
                    maxlength="5"
                    pattern="\d{5}"
                    inputmode="numeric"
                    required
                    placeholder="Contoh: 69162"
                >
                <button type="button" class="btn btn-outline btn-sm" id="<?= e($formIdPrefix) ?>_verify_btn">
                    <i class="fa-solid fa-shield-check"></i> Verifikasi
                </button>
                <button type="button" class="btn btn-outline btn-sm" id="<?= e($formIdPrefix) ?>_lookup_btn" title="Cari Provinsi/Kota/Daerah berdasarkan kode pos">
                    <i class="fa-solid fa-magnifying-glass"></i> Cari Kode Pos
                </button>
            </div>
            <small style="color:#64748b;font-weight:400;">Ketik 5 digit kode pos untuk verifikasi otomatis, atau klik "Cari Kode Pos" untuk mengisi wilayah otomatis.</small>
        </label>
    </div>

    <div id="<?= e($formIdPrefix) ?>_verify_status" class="verify-status-banner" style="display:none;"></div>

    <label>Alamat Lengkap (Nama Jalan, No Rumah, RT/RW)
        <textarea name="address_line" id="<?= e($formIdPrefix) ?>_address_line" minlength="10" maxlength="500" required placeholder="Contoh: Jl. Raya Telang No. 12, RT 02 RW 03, Perumahan Telang Indah"><?= e($addrValues['address_line'] ?? '') ?></textarea>
    </label>

    <div class="form-row-2">
        <label>Patokan Lokasi (Opsional)
            <input type="text" name="landmark" value="<?= e($addrValues['landmark'] ?? '') ?>" maxlength="150" placeholder="Contoh: Dekat Masjid / Gerbang Kampus">
        </label>

        <label>Catatan Kurir (Opsional)
            <input type="text" name="notes" value="<?= e($addrValues['notes'] ?? '') ?>" maxlength="255" placeholder="Contoh: Titip ke satpam jika tidak ada orang">
        </label>
    </div>

    <?php if ($showDefaultToggle): ?>
        <label class="checkbox-inline">
            <input type="checkbox" name="is_default" value="1" <?= !empty($addrValues['is_default']) ? 'checked' : '' ?>>
            <span>Jadikan sebagai alamat utama (default)</span>
        </label>
    <?php endif; ?>

    <label class="checkbox-inline verify-confirm-check">
        <input type="checkbox" name="address_confirmed" id="<?= e($formIdPrefix) ?>_confirmed" value="1" required>
        <span>Saya memastikan data alamat, daerah, dan kode pos sudah sesuai untuk pengiriman.</span>
    </label>
</div>

<script>
(function() {
    const tree = <?= json_encode($regionTree, JSON_UNESCAPED_UNICODE) ?>;
    const prefix = <?= json_encode($formIdPrefix) ?>;
    const verifyEndpoint = <?= json_encode(BASE_URL . '/regions/verify') ?>;

    const provEl = document.getElementById(prefix + '_province');
    const cityEl = document.getElementById(prefix + '_city');
    const distEl = document.getElementById(prefix + '_district');
    const postalEl = document.getElementById(prefix + '_postal');
    const verifyBtn = document.getElementById(prefix + '_verify_btn');
    const lookupBtn = document.getElementById(prefix + '_lookup_btn');
    const statusBox = document.getElementById(prefix + '_verify_status');

    const initialCityId = <?= (int) $selectedCityId ?>;
    const initialDistId = <?= (int) $selectedDistrictId ?>;

    function showStatus(ok, text) {
        statusBox.style.display = 'block';
        statusBox.className = 'verify-status-banner ' + (ok ? 'verify-ok' : 'verify-err');
        statusBox.textContent = text;
    }

    function populateCities(provinceId, selectedCityId = 0) {
        cityEl.innerHTML = '<option value="">-- Pilih Kota/Kabupaten --</option>';
        distEl.innerHTML = '<option value="">-- Pilih Kecamatan/Daerah --</option>';
        const pid = parseInt(provinceId || 0, 10);
        if (!pid) return;

        tree.cities
            .filter(c => parseInt(c.province_id, 10) === pid)
            .forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.full_name;
                if (parseInt(selectedCityId, 10) === parseInt(c.id, 10)) {
                    opt.selected = true;
                }
                cityEl.appendChild(opt);
            });
    }

    function populateDistricts(cityId, selectedDistId = 0) {
        distEl.innerHTML = '<option value="">-- Pilih Kecamatan/Daerah --</option>';
        const cid = parseInt(cityId || 0, 10);
        if (!cid) return;

        tree.districts
            .filter(d => parseInt(d.city_id, 10) === cid)
            .forEach(d => {
                const opt = document.createElement('option');
                opt.value = d.id;
                opt.textContent = d.name;
                opt.dataset.postal = d.postal_code;
                if (parseInt(selectedDistId, 10) === parseInt(d.id, 10)) {
                    opt.selected = true;
                }
                distEl.appendChild(opt);
            });
    }

    provEl.addEventListener('change', function() {
        populateCities(this.value, 0);
        statusBox.style.display = 'none';
    });

    cityEl.addEventListener('change', function() {
        populateDistricts(this.value, 0);
        statusBox.style.display = 'none';
    });

    async function runVerification(silentWhenIncomplete = false) {
        const pid = provEl.value;
        const cid = cityEl.value;
        const did = distEl.value;
        const postal = postalEl.value.trim();

        if (!pid || !cid || !did || !/^\d{5}$/.test(postal)) {
            if (!silentWhenIncomplete) {
                showStatus(false, 'Pilih Provinsi, Kota/Kabupaten, Kecamatan/Daerah, dan isi 5 digit Kode Pos terlebih dahulu.');
            }
            return;
        }

        const qs = new URLSearchParams({
            mode: 'verify',
            province_id: pid,
            city_id: cid,
            district_id: did,
            postal_code: postal
        });

        try {
            const res = await fetch(verifyEndpoint + '?' + qs.toString());
            const data = await res.json();
            if (data.ok) {
                let extra = '';
                if (data.shipping_rates && data.shipping_rates.length > 0) {
                    extra = ' | Ongkir tersedia mulai Rp' + Number(data.shipping_rates[0].cost).toLocaleString('id-ID');
                } else {
                    extra = ' | Ongkir kota ini akan disesuaikan admin.';
                }
                showStatus(true, '✓ ' + data.message + extra);
            } else {
                showStatus(false, '✕ ' + (data.message || 'Verifikasi gagal.'));
            }
        } catch (err) {
            showStatus(false, 'Gagal menghubungi server verifikasi wilayah.');
        }
    }

    distEl.addEventListener('change', function() {
        statusBox.style.display = 'none';
        if (/^\d{5}$/.test(postalEl.value.trim())) {
            runVerification(true);
        }
    });

    postalEl.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 5);
        if (this.value.length === 5 && distEl.value) {
            runVerification(true);
        } else {
            statusBox.style.display = 'none';
        }
    });

    verifyBtn.addEventListener('click', function() {
        runVerification(false);
    });

    lookupBtn.addEventListener('click', async function() {
        const postal = postalEl.value.trim();
        if (!/^\d{5}$/.test(postal)) {
            showStatus(false, 'Masukkan 5 digit Kode Pos yang ingin dicari.');
            return;
        }

        const qs = new URLSearchParams({ mode: 'by_postal', postal_code: postal });
        try {
            const res = await fetch(verifyEndpoint + '?' + qs.toString());
            const data = await res.json();
            if (data.ok && data.region) {
                provEl.value = String(data.region.province_id);
                populateCities(data.region.province_id, data.region.city_id);
                populateDistricts(data.region.city_id, data.region.district_id);
                showStatus(true, '✓ ' + data.message);
            } else {
                showStatus(false, '✕ ' + (data.message || 'Kode pos tidak ditemukan.'));
            }
        } catch (err) {
            showStatus(false, 'Gagal mencari wilayah dari kode pos.');
        }
    });

    // Initialize existing selections
    if (provEl.value) {
        populateCities(provEl.value, initialCityId);
        if (initialCityId) {
            populateDistricts(initialCityId, initialDistId);
        }
    }
})();
</script>
