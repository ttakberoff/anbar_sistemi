<?php
// Məhsullar Modulu

// Əlavə et / Yenilə
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id             = intval($_POST['id'] ?? 0);
    $ad             = trim($_POST['ad'] ?? '');
    $kateqoriya_id  = intval($_POST['kateqoriya_id'] ?? 0) ?: null;
    $barkod         = trim($_POST['barkod'] ?? '') ?: null;
    $vahid          = trim($_POST['vahid'] ?? 'ədəd');
    $alis_q         = floatval($_POST['alis_qiymeti'] ?? 0);
    $satis_q        = floatval($_POST['satis_qiymeti'] ?? 0);
    $min_stok       = floatval($_POST['min_stok'] ?? 0);
    $qeyd           = trim($_POST['qeyd'] ?? '');
    $status         = $_POST['status'] ?? 'aktiv';

    if ($ad) {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE mehsullar SET kateqoriya_id=?,ad=?,barkod=?,vahid=?,alis_qiymeti=?,satis_qiymeti=?,min_stok=?,qeyd=?,status=? WHERE id=?");
            $stmt->execute([$kateqoriya_id,$ad,$barkod,$vahid,$alis_q,$satis_q,$min_stok,$qeyd,$status,$id]);
            audit($pdo,'mehsullar','UPDATE',"ID=$id məhsul yeniləndi: $ad");
            $msg = ['type'=>'success','text'=>'✅ Məhsul uğurla yeniləndi!'];
        } else {
            // İlkin stok da daxil edilə bilər
            $ilkin_stok = floatval($_POST['ilkin_stok'] ?? 0);
            $stmt = $pdo->prepare("INSERT INTO mehsullar (kateqoriya_id,ad,barkod,vahid,alis_qiymeti,satis_qiymeti,stok_miqdar,min_stok,qeyd) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$kateqoriya_id,$ad,$barkod,$vahid,$alis_q,$satis_q,$ilkin_stok,$min_stok,$qeyd]);
            $yeni_id = $pdo->lastInsertId();
            if ($ilkin_stok > 0) {
                $pdo->prepare("INSERT INTO stok_hereketler (mehsul_id,nov,miqdar_deyisim,kohne_miqdar,yeni_miqdar,qeyd) VALUES (?,?,?,?,?,?)")
                    ->execute([$yeni_id,'ilkin',$ilkin_stok,0,$ilkin_stok,'İlkin stok girişi']);
            }
            audit($pdo,'mehsullar','INSERT',"Yeni məhsul: $ad");
            $msg = ['type'=>'success','text'=>'✅ Məhsul uğurla əlavə edildi!'];
        }
    }
}

// Sil
if (isset($_GET['sil']) && intval($_GET['sil']) > 0) {
    $sil_id = intval($_GET['sil']);
    $stmt = $pdo->prepare("SELECT ad FROM mehsullar WHERE id=?");
    $stmt->execute([$sil_id]);
    $sil_ad = $stmt->fetchColumn();
    $pdo->prepare("UPDATE mehsullar SET status='deaktiv' WHERE id=?")->execute([$sil_id]);
    audit($pdo,'mehsullar','DELETE',"Məhsul deaktiv edildi: $sil_ad (ID=$sil_id)");
    $msg = ['type'=>'success','text'=>'✅ Məhsul deaktiv edildi.'];
}

// Stok Düzəltmə
if (isset($_POST['stok_duzel'])) {
    $stok_id   = intval($_POST['stok_mehsul_id']);
    $yeni_miqdar = floatval($_POST['yeni_miqdar']);
    $qeyd_s    = trim($_POST['stok_qeyd'] ?? '');

    $stmt = $pdo->prepare("SELECT stok_miqdar FROM mehsullar WHERE id=?");
    $stmt->execute([$stok_id]);
    $kohne = $stmt->fetchColumn();

    $pdo->prepare("UPDATE mehsullar SET stok_miqdar=? WHERE id=?")->execute([$yeni_miqdar, $stok_id]);
    $pdo->prepare("INSERT INTO stok_hereketler (mehsul_id,nov,miqdar_deyisim,kohne_miqdar,yeni_miqdar,qeyd) VALUES (?,?,?,?,?,?)")
        ->execute([$stok_id, 'duzeltme', $yeni_miqdar - $kohne, $kohne, $yeni_miqdar, $qeyd_s ?: 'Manuel stok düzəltmə']);
    audit($pdo,'mehsullar','UPDATE',"Stok düzəltmə: ID=$stok_id, $kohne → $yeni_miqdar");
    $msg = ['type'=>'success','text'=>'✅ Stok yeniləndi!'];
}

// Kateqoriyalar (seçim üçün)
$kateqoriyalar = $pdo->query("SELECT id,ad FROM kateqoriyalar ORDER BY ad")->fetchAll();

// Məhsul siyahısı
$filter = $_GET['filter'] ?? '';
$where  = "WHERE m.status='aktiv'";
if ($filter === 'az_stok') $where .= " AND m.stok_miqdar <= m.min_stok";

$mehsullar = $pdo->query("
    SELECT m.*, k.ad AS kateqoriya
    FROM mehsullar m
    LEFT JOIN kateqoriyalar k ON k.id = m.kateqoriya_id
    $where
    ORDER BY m.ad
")->fetchAll();

// Düzəlt üçün
$duzel_mehsul = null;
if (isset($_GET['duzel'])) {
    $stmt = $pdo->prepare("SELECT * FROM mehsullar WHERE id=?");
    $stmt->execute([intval($_GET['duzel'])]);
    $duzel_mehsul = $stmt->fetch();
}
?>

<?php if (isset($msg)): ?>
<div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
<?php endif; ?>

<?php if ($filter === 'az_stok'): ?>
<div class="alert alert-warning">⚠️ Minimal stok həddini keçmiş məhsullar göstərilir. <a href="?sehife=mehsullar">Hamısını göstər</a></div>
<?php endif; ?>

<div class="flex-between mb-16">
    <div style="display:flex;gap:8px;align-items:center;">
        <input type="text" id="axtar-inp" placeholder="🔍 Məhsul axtar..." oninput="cedvelAxtar('axtar-inp','mehsul-cedvel')" style="width:250px;">
        <a href="?sehife=mehsullar&filter=az_stok" class="btn btn-outline btn-sm">⚠️ Az Stoklar</a>
    </div>
    <button class="btn btn-primary" onclick="modalAc('mehsul-modal')">+ Yeni Məhsul</button>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="mehsul-cedvel">
            <thead><tr>
                <th>#</th>
                <th>Ad</th>
                <th>Kateqoriya</th>
                <th>Barkod</th>
                <th>Alış ₼</th>
                <th>Satış ₼</th>
                <th>Stok</th>
                <th>Min Stok</th>
                <th>Vəziyyət</th>
                <th></th>
            </tr></thead>
            <tbody>
            <?php if ($mehsullar): ?>
            <?php foreach ($mehsullar as $m): ?>
            <?php
                $faiz = $m['min_stok'] > 0 ? min(100, ($m['stok_miqdar'] / $m['min_stok']) * 100) : 100;
                $az_stok = $m['stok_miqdar'] <= $m['min_stok'];
                $stok_renk = $faiz <= 30 ? '#ef4444' : ($faiz <= 70 ? '#f59e0b' : '#10b981');
            ?>
            <tr <?= $az_stok ? 'style="background:#fff7ed"' : '' ?>>
                <td class="text-sm mono"><?= $m['id'] ?></td>
                <td><strong><?= htmlspecialchars($m['ad']) ?></strong></td>
                <td><?= htmlspecialchars($m['kateqoriya'] ?? '—') ?></td>
                <td class="mono text-sm"><?= htmlspecialchars($m['barkod'] ?? '—') ?></td>
                <td class="mono"><?= format_qiymet($m['alis_qiymeti']) ?></td>
                <td class="mono"><?= format_qiymet($m['satis_qiymeti']) ?></td>
                <td>
                    <div class="stok-bar-wrap">
                        <div class="stok-bar">
                            <div class="stok-bar-fill" style="width:<?= $faiz ?>%; background:<?= $stok_renk ?>"></div>
                        </div>
                        <span class="stok-label"><?= format_miqdar($m['stok_miqdar']) ?> <?= htmlspecialchars($m['vahid']) ?></span>
                    </div>
                </td>
                <td class="text-sm"><?= format_miqdar($m['min_stok']) ?> <?= htmlspecialchars($m['vahid']) ?></td>
                <td>
                    <?php if ($az_stok): ?>
                    <span class="badge badge-red">⚠️ Az Stok</span>
                    <?php else: ?>
                    <span class="badge badge-green">✅ Normal</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:4px;justify-content:flex-end;">
                        <button class="btn btn-outline btn-xs"
                            onclick="stokDuzelModalAc(<?= $m['id'] ?>, '<?= addslashes(htmlspecialchars($m['ad'])) ?>', <?= $m['stok_miqdar'] ?>)">
                            📊 Stok
                        </button>
                        <a href="?sehife=mehsullar&duzel=<?= $m['id'] ?>" class="btn btn-outline btn-xs">✏️</a>
                        <a href="?sehife=mehsullar&sil=<?= $m['id'] ?>" class="btn btn-danger btn-xs"
                           onclick="return silmeTesd('\"<?= addslashes(htmlspecialchars($m['ad'])) ?>\" məhsulunu deaktiv etmək istəyirsiniz?')">🗑️</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr><td colspan="10" class="empty-state"><div class="empty-icon">🛒</div>Məhsul tapılmadı</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Yeni / Düzəlt Modal -->
<div class="modal-overlay" id="mehsul-modal">
    <div class="modal">
        <div class="modal-header">
            <h3><?= $duzel_mehsul ? '✏️ Məhsulu Düzəlt' : '+ Yeni Məhsul' ?></h3>
            <button class="modal-close" onclick="modalBag('mehsul-modal')">×</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="id" value="<?= $duzel_mehsul['id'] ?? 0 ?>">
                <div class="form-grid form-grid-2" style="margin-bottom:12px;">
                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Məhsul adı *</label>
                        <input type="text" name="ad" required value="<?= htmlspecialchars($duzel_mehsul['ad'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Kateqoriya</label>
                        <select name="kateqoriya_id">
                            <option value="">-- Seçin --</option>
                            <?php foreach ($kateqoriyalar as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= ($duzel_mehsul['kateqoriya_id'] ?? '') == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['ad']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Barkod</label>
                        <input type="text" name="barkod" value="<?= htmlspecialchars($duzel_mehsul['barkod'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Ölçü vahidi</label>
                        <input type="text" name="vahid" value="<?= htmlspecialchars($duzel_mehsul['vahid'] ?? 'ədəd') ?>" placeholder="ədəd, litr, kq...">
                    </div>
                    <div class="form-group">
                        <label>Alış qiyməti (₼)</label>
                        <input type="number" name="alis_qiymeti" step="0.01" min="0" value="<?= $duzel_mehsul['alis_qiymeti'] ?? '0' ?>">
                    </div>
                    <div class="form-group">
                        <label>Satış qiyməti (₼)</label>
                        <input type="number" name="satis_qiymeti" step="0.01" min="0" value="<?= $duzel_mehsul['satis_qiymeti'] ?? '0' ?>">
                    </div>
                    <?php if (!$duzel_mehsul): ?>
                    <div class="form-group">
                        <label>İlkin stok miqdarı</label>
                        <input type="number" name="ilkin_stok" step="0.001" min="0" value="0">
                    </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Minimal stok (xəbərdarlıq)</label>
                        <input type="number" name="min_stok" step="0.001" min="0" value="<?= $duzel_mehsul['min_stok'] ?? '5' ?>">
                    </div>
                    <?php if ($duzel_mehsul): ?>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="aktiv" <?= $duzel_mehsul['status'] === 'aktiv' ? 'selected' : '' ?>>Aktiv</option>
                            <option value="deaktiv" <?= $duzel_mehsul['status'] === 'deaktiv' ? 'selected' : '' ?>>Deaktiv</option>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Qeyd</label>
                        <textarea name="qeyd"><?= htmlspecialchars($duzel_mehsul['qeyd'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="modalBag('mehsul-modal')">Ləğv et</button>
                <button type="submit" class="btn btn-primary">💾 Yadda saxla</button>
            </div>
        </form>
    </div>
</div>

<!-- Stok Düzəltmə Modal -->
<div class="modal-overlay" id="stok-modal">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <h3>📊 Stok Düzəltmə</h3>
            <button class="modal-close" onclick="modalBag('stok-modal')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="stok_duzel" value="1">
            <input type="hidden" name="stok_mehsul_id" id="stok-mehsul-id">
            <div class="modal-body">
                <p class="mb-16" id="stok-mehsul-ad" style="font-weight:600;font-size:15px;"></p>
                <div class="form-group mb-16">
                    <label>Mövcud Stok</label>
                    <input type="text" id="stok-kohne" readonly style="background:#f3f4f6;">
                </div>
                <div class="form-group mb-16">
                    <label>Yeni Stok Miqdarı *</label>
                    <input type="number" name="yeni_miqdar" id="stok-yeni" step="0.001" min="0" required>
                </div>
                <div class="form-group">
                    <label>Qeyd (səbəb)</label>
                    <input type="text" name="stok_qeyd" placeholder="Düzəltmə səbəbi...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="modalBag('stok-modal')">Ləğv et</button>
                <button type="submit" class="btn btn-success">✅ Yenilə</button>
            </div>
        </form>
    </div>
</div>

<script>
function stokDuzelModalAc(id, ad, stok) {
    document.getElementById('stok-mehsul-id').value = id;
    document.getElementById('stok-mehsul-ad').textContent = ad;
    document.getElementById('stok-kohne').value = stok;
    document.getElementById('stok-yeni').value = stok;
    modalAc('stok-modal');
}
<?php if ($duzel_mehsul): ?>
window.addEventListener('DOMContentLoaded', () => modalAc('mehsul-modal'));
<?php endif; ?>
</script>
