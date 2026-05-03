<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/layout.php';
initFlashFromCookie();
requireLogin();

$user = getCurrentUser();
$db   = db();
$success = '';
$error   = '';

$stmt = $db->prepare("SELECT * FROM apartments WHERE owner_user_id = ?");
$stmt->execute([$user['user_id']]);
$apartment = $stmt->fetch();
if (!$apartment && !hasRole('admin')) $error = 'Квартира не привязана к вашему аккаунту. Обратитесь к администратору.';

// Сохранение показаний
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $apartment && isset($_POST['submit_readings'])) {
    $readingDate  = $_POST['reading_date'];
    $readingMonth = date('Y-m', strtotime($readingDate));
    try {
        $db->beginTransaction();
        $stmt = $db->query("SELECT * FROM meter_types ORDER BY meter_type_id");
        $allTypes = $stmt->fetchAll();
        foreach ($allTypes as $type) {
            $fn = 'meter_' . $type['meter_type_id'];
            if (isset($_POST[$fn]) && $_POST[$fn] !== '') {
                $stmt = $db->prepare("INSERT INTO meter_readings
                    (apartment_id, meter_type_id, reading_value, reading_date, reading_month, created_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE reading_value=VALUES(reading_value), reading_date=VALUES(reading_date)");
                $stmt->execute([$apartment['apartment_id'], $type['meter_type_id'], floatval($_POST[$fn]), $readingDate, $readingMonth, $user['user_id']]);
            }
        }
        if (!empty($_FILES['photos']['name'][0])) {
            $photos = [];
            foreach ($_FILES['photos']['name'] as $k => $n) {
                if (!empty($n)) {
                    $r = uploadFile(['name'=>$n,'type'=>$_FILES['photos']['type'][$k],'tmp_name'=>$_FILES['photos']['tmp_name'][$k],'error'=>$_FILES['photos']['error'][$k],'size'=>$_FILES['photos']['size'][$k]], 'meters');
                    if ($r['success']) $photos[] = $r['path'];
                }
            }
            if ($photos) {
                $stmt = $db->prepare("UPDATE meter_readings SET photos_json=? WHERE apartment_id=? AND reading_month=? LIMIT 1");
                $stmt->execute([json_encode($photos), $apartment['apartment_id'], $readingMonth]);
            }
        }
        $db->commit();
        $success = 'Показания успешно сохранены!';
        sendNotification($user['user_id'], 'Показания приняты', 'Показания за ' . date('m.Y', strtotime($readingDate)) . ' приняты', 'success', 'meters.php');
    } catch (Exception $e) {
        $db->rollBack();
        $error = 'Ошибка: ' . $e->getMessage();
    }
}

// История показаний
$readingsByMonth = [];
if ($apartment) {
    $stmt = $db->prepare("SELECT mr.*, mt.type_name, mt.unit FROM meter_readings mr JOIN meter_types mt ON mr.meter_type_id = mt.meter_type_id WHERE mr.apartment_id = ? ORDER BY mr.reading_date DESC");
    $stmt->execute([$apartment['apartment_id']]);
    foreach ($stmt->fetchAll() as $r) {
        $m = $r['reading_month'];
        if (!isset($readingsByMonth[$m])) $readingsByMonth[$m] = ['date'=>$r['reading_date'],'status'=>$r['status'],'photos'=>$r['photos_json'],'meters'=>[]];
        $readingsByMonth[$m]['meters'][$r['type_name']] = ['value'=>$r['reading_value'],'unit'=>$r['unit'],'difference'=>$r['difference']];
    }
}

$stmt = $db->query("SELECT * FROM meter_types ORDER BY meter_type_id");
$meterTypes = $stmt->fetchAll();

$lastReadings = [];
if ($apartment) {
    foreach ($meterTypes as $type) {
        $stmt = $db->prepare("SELECT reading_value FROM meter_readings WHERE apartment_id=? AND meter_type_id=? ORDER BY reading_date DESC LIMIT 1");
        $stmt->execute([$apartment['apartment_id'], $type['meter_type_id']]);
        $last = $stmt->fetch();
        $lastReadings[$type['meter_type_id']] = $last ? $last['reading_value'] : 0;
    }
}

$meterColors = ['c1','c2','c3','c4'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Счётчики — ДомУчет</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?= pageStyles() ?>
    <style>
        .meter-card-icon-svg { width: 56px; height: 56px; margin-bottom: .75rem; }
        .meter-card-icon-svg svg { width: 56px; height: 56px; }
        .meter-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.75rem; }
    </style>
</head>
<body>
<?= renderHeader($user, 'meters') ?>

<section class="page-hero">
    <div class="page-hero-inner">
        <h1><svg viewBox="0 0 28 28" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:28px;height:28px;flex-shrink:0"><circle cx="14" cy="14" r="10"/><path d="M14 8v6l4 2"/><circle cx="14" cy="14" r="1.5" fill="white" stroke="none"/></svg> Счётчики</h1>
        <p>Передача и история показаний<?= $apartment ? ' — Квартира №' . escape($apartment['apartment_number']) : '' ?></p>
    </div>
</section>

<main class="main">
    <?php if ($success): ?><div class="alert alert-success"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px"><circle cx="10" cy="10" r="8"/><path d="M6 10l3 3 5-6"/></svg> <?= escape($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:18px;height:18px"><circle cx="10" cy="10" r="8"/><path d="M10 6v5M10 14v1"/></svg> <?= escape($error) ?></div><?php endif; ?>

    <?php if (hasRole('admin') && !$apartment): ?>
    <div style="background:#EEF4FF;border:1px solid #93C5FD;border-radius:12px;padding:1.5rem;text-align:center;margin-top:1rem;">
        <i class="fas fa-shield-alt" style="font-size:2.5rem;color:#2C6DB5;margin-bottom:1rem;display:block;"></i>
        <h3 style="color:#1A2540;margin-bottom:.5rem;">Вы вошли как администратор</h3>
        <p style="color:#475569;font-size:.9rem;margin-bottom:1.25rem;">Показания счётчиков всех жильцов доступны в панели администратора.</p>
        <a href="admin/index.php?tab=readings" style="background:#2C6DB5;color:#fff;padding:.65rem 1.5rem;border-radius:10px;text-decoration:none;font-weight:600;font-size:.9rem;">
            <i class="fas fa-tachometer-alt"></i> Открыть показания в панели
        </a>
    </div>
    <?php elseif ($apartment): ?>

    <!-- Последние показания -->
    <?php if (array_filter($lastReadings)): ?>
    <div class="meter-grid">
        <?php foreach ($meterTypes as $i => $type): ?>
        <div class="meter-card">
            <?php
            $mSvgs = [
                'fa-tint' => '<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M24 6C24 6 10 20 10 30a14 14 0 0028 0C38 20 24 6 24 6z" fill="#EEF4FF" stroke="#2C6DB5" stroke-width="2.5" stroke-linejoin="round"/><path d="M16 32c0 4.4 3.6 8 8 8" stroke="#93C5FD" stroke-width="2.5" stroke-linecap="round"/><path d="M14 36c1 1 2 1.5 3 2" stroke="#93C5FD" stroke-width="2" stroke-linecap="round"/></svg>',
                'fa-fire' => '<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M24 6C24 6 10 20 10 30a14 14 0 0028 0C38 20 24 6 24 6z" fill="#FEF3C7" stroke="#F97316" stroke-width="2.5" stroke-linejoin="round"/><path d="M22 20c0 0-4 4-2 8 1 2 3 3 5 3s5-2 5-5c0-2-1-3-2-4 0 2-1 3-2 3s-2-1-2-3c0-1 0-1.5 0-2z" fill="#F97316" stroke="none"/><path d="M16 34c0 3 3.6 6 8 6" stroke="#FDBA74" stroke-width="2" stroke-linecap="round"/></svg>',
                'fa-bolt' => '<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="24" cy="24" r="18" fill="#FEF9C3" stroke="#F5C518" stroke-width="2.5"/><path d="M27 10L16 26h10L21 40l14-18H24L27 10z" fill="#F5C518" stroke="#D97706" stroke-width="1.5" stroke-linejoin="round"/></svg>',
                'fa-temperature-high' => '<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="8" y="14" width="32" height="24" rx="4" fill="#FEE2E2" stroke="#EF4444" stroke-width="2.5"/><line x1="16" y1="14" x2="16" y2="38" stroke="#EF4444" stroke-width="2"/><line x1="24" y1="14" x2="24" y2="38" stroke="#EF4444" stroke-width="2"/><line x1="32" y1="14" x2="32" y2="38" stroke="#EF4444" stroke-width="2"/><path d="M14 8c0 0 2 2 2 4s-2 4-2 4" stroke="#F97316" stroke-width="2" stroke-linecap="round"/><path d="M22 6c0 0 2 3 2 5s-2 5-2 5" stroke="#F97316" stroke-width="2" stroke-linecap="round"/><path d="M30 8c0 0 2 2 2 4s-2 4-2 4" stroke="#F97316" stroke-width="2" stroke-linecap="round"/></svg>',
            ];
            $ic = $type['icon_class'];
            ?>
            <div class="meter-card-icon-svg"><?= $mSvgs[$ic] ?? '<i class="fas '.$ic.'"></i>' ?></div>
            <div class="meter-card-label"><?= escape($type['type_name']) ?></div>
            <div class="meter-card-value"><?= number_format($lastReadings[$type['meter_type_id']], 2, '.', ' ') ?> <span class="meter-card-unit"><?= escape($type['unit']) ?></span></div>
            <div class="meter-card-prev">Последнее показание</div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Форма -->
    <div class="card">
        <div class="card-title"><svg viewBox="0 0 22 22" fill="none" stroke="#2C6DB5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px"><path d="M11 4H4a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg> Передать показания за <?= date('F Y') ?></div>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <?php foreach ($meterTypes as $i => $type): ?>
                <div class="form-group">
                    <label>
                        <?php
                        $lblSvgs = [
                            'fa-tint' => '<svg viewBox="0 0 18 18" fill="none" stroke="#2C6DB5" stroke-width="1.8" stroke-linecap="round" style="width:16px;height:16px;flex-shrink:0"><path d="M9 2C9 2 3 8 3 12a6 6 0 0012 0C15 8 9 2 9 2z"/></svg>',
                            'fa-fire' => '<svg viewBox="0 0 18 18" fill="none" stroke="#F97316" stroke-width="1.8" stroke-linecap="round" style="width:16px;height:16px;flex-shrink:0"><path d="M9 2c0 0-5 5-5 9a5 5 0 0010 0C14 7 9 2 9 2z"/><path d="M8 9c0 0-1 2 0 3.5"/></svg>',
                            'fa-bolt' => '<svg viewBox="0 0 18 18" fill="none" stroke="#D97706" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;flex-shrink:0"><path d="M10 2L5 10h5l-2 6 8-9H11L10 2z"/></svg>',
                            'fa-temperature-high' => '<svg viewBox="0 0 18 18" fill="none" stroke="#EF4444" stroke-width="1.8" stroke-linecap="round" style="width:16px;height:16px;flex-shrink:0"><rect x="3" y="5" width="12" height="9" rx="2"/><line x1="6" y1="5" x2="6" y2="14"/><line x1="9" y1="5" x2="9" y2="14"/><line x1="12" y1="5" x2="12" y2="14"/></svg>',
                        ];
                        echo $lblSvgs[$type['icon_class']] ?? '';
                        ?>
                        <?= escape($type['type_name']) ?> (<?= escape($type['unit']) ?>)
                    </label>
                    <input type="number" name="meter_<?= $type['meter_type_id'] ?>" step="0.01" placeholder="Текущее показание" min="<?= $lastReadings[$type['meter_type_id']] ?>">
                    <small>Предыдущее: <?= number_format($lastReadings[$type['meter_type_id']], 2, '.', ' ') ?> <?= escape($type['unit']) ?></small>
                </div>
                <?php endforeach; ?>
                <div class="form-group">
                    <label><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px"><rect x="2" y="3" width="16" height="15" rx="2"/><path d="M2 8h16M7 1v4M13 1v4"/></svg> Дата снятия</label>
                    <input type="date" name="reading_date" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
            <div class="form-group" style="margin-top:1.25rem;">
                <label><svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;flex-shrink:0"><path d="M16 13a2 2 0 01-2 2H4a2 2 0 01-2-2V7a2 2 0 012-2h1l2-2h4l2 2h1a2 2 0 012 2v6z"/><circle cx="9" cy="10" r="2.5"/></svg> Фото счётчиков</label>
                <div class="upload-zone" id="uploadZone" onclick="document.getElementById('photos').click()"
                     ondragover="event.preventDefault();this.classList.add('dragover')"
                     ondragleave="this.classList.remove('dragover')"
                     ondrop="handleDrop(event)">
                    <svg viewBox="0 0 40 40" fill="none" stroke="#2C6DB5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:36px;height:36px;display:block;margin:0 auto .5rem"><path d="M28 28H30a8 8 0 000-16 7.9 7.9 0 00-1 .07A10 10 0 1012 22"/><path d="M20 24v10M16 28l4-4 4 4"/></svg>
                    <p><strong>Нажмите для загрузки</strong> или перетащите файлы</p>
                    <p style="font-size:.8rem;color:#9DAABF;margin-top:.3rem;">✨ УМКА распознает показания автоматически</p>
                </div>
                <input type="file" id="photos" name="photos[]" accept="image/*" multiple style="display:none;" onchange="handlePhotosChange(this)">
                <div id="aiRecognizeBlock" style="display:none;margin-top:.75rem;">
                    <div id="aiStatus" class="ai-status">
                        <span class="ai-spinner"></span>
                        <span id="aiStatusText">УМКА читает показания счётчика...</span>
                    </div>
                    <div id="aiProgressWrap" class="ai-progress-wrap">
                        <div id="aiProgressBar" class="ai-progress-bar"></div>
                    </div>
                </div>
                <div id="photoPreview" class="photo-preview"></div>
            </div>
            <div class="btn-row">
                <button type="submit" name="submit_readings" class="btn-primary"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px"><path d="M17 21H3a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><path d="M13 3v5H7V3M7 13h6"/></svg> Сохранить</button>
                <button type="reset" class="btn-secondary"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px"><path d="M1 4v6h6"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg> Сбросить</button>
            </div>
        </form>
    </div>

    <!-- История -->
    <div class="card">
        <div class="card-title"><svg viewBox="0 0 22 22" fill="none" stroke="#2C6DB5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px"><circle cx="11" cy="11" r="9"/><path d="M11 6v5l3 2"/><path d="M3.5 3.5l1.8 1.8"/></svg> История показаний</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Период</th>
                        <th>Дата</th>
                        <?php foreach ($meterTypes as $t): ?><th><?= escape($t['type_name']) ?></th><?php endforeach; ?>
                        <th>Статус</th>
                        <th>Фото</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($readingsByMonth)): ?>
                        <tr><td colspan="<?= count($meterTypes)+4 ?>" style="text-align:center;padding:2rem;color:var(--gray-400);">Нет данных о показаниях</td></tr>
                    <?php else: ?>
                        <?php foreach ($readingsByMonth as $month => $data): ?>
                        <tr>
                            <td><strong><?= date('m.Y', strtotime($month)) ?></strong></td>
                            <td><?= formatDate($data['date']) ?></td>
                            <?php foreach ($meterTypes as $t): ?>
                            <td>
                                <?php if (isset($data['meters'][$t['type_name']])): $m = $data['meters'][$t['type_name']]; ?>
                                    <strong><?= number_format($m['value'], 2, '.', ' ') ?></strong> <span style="color:var(--gray-400);font-size:.8rem;"><?= $m['unit'] ?></span>
                                    <?php if ($m['difference']): ?><br><span style="font-size:.78rem;color:var(--gray-600);">расход: <?= number_format($m['difference'], 2) ?></span><?php endif; ?>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <?php endforeach; ?>
                            <td>
                                <?php
                                $sBadge = ['pending'=>'badge-pending','approved'=>'badge-approved','rejected'=>'badge-rejected'];
                                $sText  = ['pending'=>'Ожидает','approved'=>'Принято','rejected'=>'Отклонено'];
                                ?>
                                <span class="badge <?= $sBadge[$data['status']] ?>"><?= $sText[$data['status']] ?></span>
                            </td>
                            <td>
                                <?php if ($data['photos']): $ph = json_decode($data['photos'], true); ?>
                                    <span class="badge badge-new"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" style="width:13px;height:13px"><rect x="2" y="3" width="12" height="10" rx="2"/><circle cx="6" cy="7" r="1.5"/><path d="M2 11l3-3 3 3 2-2 4 4"/></svg> <?= count($ph) ?></span>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php endif; ?>
</main>

<?= renderFooter() ?>

<!-- Tesseract.js с CDN -->
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>

<style>
/* ── Зона загрузки ── */
.upload-zone{cursor:pointer;border:2px dashed #C4D4E8;border-radius:10px;padding:1.5rem;text-align:center;transition:all .2s;background:#fafcff;}
.upload-zone:hover,.upload-zone.dragover{border-color:#2C6DB5;background:#EEF4FC;}
/* ── AI статус ── */
.ai-status{display:flex;align-items:center;gap:.75rem;background:#EEF4FC;border:1px solid #bfdbfe;border-radius:10px;padding:.85rem 1.1rem;font-size:.9rem;color:#1a4f8a;margin-top:.6rem;}
.ai-status.ai-success{background:#f0fdf4;border-color:#bbf7d0;color:#166534;}
.ai-status.ai-error{background:#fef2f2;border-color:#fecaca;color:#b91c1c;}
.ai-status.ai-warn{background:#fffbeb;border-color:#fde68a;color:#92400e;}
.ai-spinner{width:18px;height:18px;border:2.5px solid #bfdbfe;border-top-color:#2C6DB5;border-radius:50%;flex-shrink:0;animation:spin .7s linear infinite;}
.ai-status.ai-success .ai-spinner,.ai-status.ai-error .ai-spinner,.ai-status.ai-warn .ai-spinner{display:none;}
@keyframes spin{to{transform:rotate(360deg);}}
/* Прогресс-бар распознавания */
.ai-progress-wrap{height:4px;background:#dbeafe;border-radius:4px;margin-top:.5rem;overflow:hidden;display:none;}
.ai-progress-bar{height:100%;background:#2C6DB5;width:0%;transition:width .3s ease;border-radius:4px;}
/* Подсветка заполненного поля */
.ai-filled{animation:highlight .8s ease;}
@keyframes highlight{0%,100%{background:transparent;}40%{background:#d1fae5;border-color:#1DB954;box-shadow:0 0 0 3px rgba(29,185,84,.15);}}
/* Превью фото */
#photoPreview{display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.6rem;}
#photoPreview img{width:90px;height:70px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;}
/* Кнопка повтора */
.ai-retry{background:none;border:none;color:#2C6DB5;font-size:.85rem;cursor:pointer;text-decoration:underline;margin-left:.5rem;font-family:inherit;}
</style>

<script>
var METER_FIELDS = <?= json_encode(array_map(function($t){ return ['id'=>$t['meter_type_id'],'name'=>$t['type_name'],'unit'=>$t['unit']]; }, $meterTypes)) ?>;

/* ── Превью фото ── */
function previewPhotos(files) {
    var p = document.getElementById('photoPreview');
    p.innerHTML = '';
    Array.from(files).forEach(function(file) {
        var r = new FileReader();
        r.onload = function(e) {
            var img = document.createElement('img');
            img.src = e.target.result;
            p.appendChild(img);
        };
        r.readAsDataURL(file);
    });
}

/* ── Drag & Drop ── */
function handleDrop(e) {
    e.preventDefault();
    document.getElementById('uploadZone').classList.remove('dragover');
    var files = e.dataTransfer.files;
    if (!files.length) return;
    var dt = new DataTransfer();
    Array.from(files).forEach(function(f){ dt.items.add(f); });
    document.getElementById('photos').files = dt.files;
    handlePhotosChange(document.getElementById('photos'));
}

function handlePhotosChange(input) {
    if (!input.files.length) return;
    previewPhotos(input.files);
    recognizeWithTesseract(input.files[0]);
}

/* ── Предобработка изображения для лучшего OCR ── */
function preprocessImage(file, callback) {
    var img = new Image();
    var url = URL.createObjectURL(file);
    img.onload = function() {
        var canvas = document.createElement('canvas');
        // Увеличиваем масштаб для лучшего распознавания
        var scale = Math.min(3, 1200 / Math.max(img.width, img.height));
        canvas.width  = img.width  * scale;
        canvas.height = img.height * scale;
        var ctx = canvas.getContext('2d');

        // Рисуем масштабированное изображение
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        // Повышаем контраст: конвертируем в grayscale + повышаем яркость
        var imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        var d = imageData.data;
        for (var i = 0; i < d.length; i += 4) {
            // Grayscale
            var gray = 0.299 * d[i] + 0.587 * d[i+1] + 0.114 * d[i+2];
            // Повышаем контраст
            gray = Math.min(255, Math.max(0, (gray - 128) * 1.6 + 128));
            d[i] = d[i+1] = d[i+2] = gray;
        }
        ctx.putImageData(imageData, 0, 0);

        canvas.toBlob(function(blob) {
            URL.revokeObjectURL(url);
            callback(blob);
        }, 'image/png');
    };
    img.src = url;
}

/* ── Основная функция распознавания ── */
function recognizeWithTesseract(file, isRetry) {
    var block    = document.getElementById('aiRecognizeBlock');
    var status   = document.getElementById('aiStatus');
    var text     = document.getElementById('aiStatusText');
    var progWrap = document.getElementById('aiProgressWrap');
    var progBar  = document.getElementById('aiProgressBar');

    block.style.display = 'block';
    status.className = 'ai-status';
    progWrap.style.display = 'block';
    progBar.style.width = '5%';
    text.textContent = isRetry ? 'Повторная попытка...' : 'УМКА читает показания счётчика...';

    preprocessImage(file, function(processedBlob) {
        progBar.style.width = '20%';

        Tesseract.recognize(processedBlob, 'eng', {
            logger: function(m) {
                if (m.status === 'recognizing text') {
                    var pct = 20 + Math.round(m.progress * 70);
                    progBar.style.width = pct + '%';
                    text.textContent = 'Распознаём цифры... ' + Math.round(m.progress * 100) + '%';
                }
            }
        }).then(function(result) {
            progBar.style.width = '100%';

            var rawText = result.data.text;
            console.log('Tesseract raw:', rawText);

            // Извлекаем все числа из текста (целые и дробные)
            var numbers = extractNumbers(rawText);
            console.log('Extracted numbers:', numbers);

            if (!numbers.length) {
                showAiError(status, text, progWrap, 'Цифры не найдены. Сделайте чёткое фото вблизи.');
                if (window.showToast) showToast('Не удалось прочитать цифры. Попробуйте другое фото.', 'warning');
                return;
            }

            // Заполняем поля умно
            var filled = smartFill(numbers);

            setTimeout(function(){ progWrap.style.display = 'none'; }, 500);

            if (filled === 0) {
                showAiWarn(status, text, 'Числа найдены, но не совпали с диапазонами счётчиков. Заполните вручную.');
                if (window.showToast) showToast('Числа распознаны, но не подошли — заполните вручную.', 'warning');
            } else {
                status.className = 'ai-status ai-success';
                text.innerHTML = '✓ Распознано и заполнено <b>' + filled + '</b> ' +
                    (filled === 1 ? 'поле' : filled < 5 ? 'поля' : 'полей') +
                    '. Проверьте правильность.' +
                    '<button class="ai-retry" onclick="recognizeWithTesseract(currentFile, true)">Повторить</button>';
                if (window.showToast) showToast('УМКА заполнила ' + filled + ' ' + (filled===1?'поле':filled<5?'поля':'полей') + '! Проверьте данные.', 'success', 5000);
            }
        }).catch(function(err) {
            console.error('Tesseract error:', err);
            showAiError(status, text, progWrap, 'Ошибка распознавания. Попробуйте другое фото.');
            if (window.showToast) showToast('Ошибка распознавания. Введите показания вручную.', 'error');
        });
    });
}

/* ── Извлечение чисел из текста OCR ── */
function extractNumbers(text) {
    // Убираем мусор, оставляем цифры, точки, запятые
    var cleaned = text
        .replace(/[oOQD]/g, '0')   // частые ошибки OCR: O→0, Q→0 и т.д.
        .replace(/[lI|]/g, '1')    // l→1, I→1
        .replace(/,/g, '.');        // запятая → точка

    var matches = cleaned.match(/\d{1,6}(?:\.\d{1,3})?/g) || [];

    // Фильтруем числа в реальных диапазонах счётчиков
    return matches
        .map(function(n){ return parseFloat(n); })
        .filter(function(n){ return n > 0 && n < 999999; })
        .sort(function(a,b){ return b - a }); // от большего к меньшему
}

/* ── Умное заполнение полей ── */
var currentFile = null;
function smartFill(numbers) {
    var filled = 0;
    var usedNumbers = [];

    // Для каждого счётчика ищем подходящее число
    METER_FIELDS.forEach(function(field) {
        var inp = document.querySelector('[name="meter_' + field.id + '"]');
        if (!inp) return;

        var prev = parseFloat(inp.min) || 0; // предыдущее показание = min
        var bestNum = null;
        var bestScore = -1;

        numbers.forEach(function(num, idx) {
            if (usedNumbers.indexOf(idx) !== -1) return;

            // Число должно быть >= предыдущего
            if (num < prev) return;

            // Разница не должна быть слишком большой (макс. 10000 единиц за месяц)
            var diff = num - prev;
            if (diff > 10000) return;

            // Предпочитаем числа, близкие к предыдущему значению
            var score = 1 / (1 + Math.abs(diff - 10));
            if (score > bestScore) {
                bestScore = score;
                bestNum = { val: num, idx: idx };
            }
        });

        if (bestNum !== null) {
            inp.value = bestNum.val.toFixed(2);
            inp.classList.add('ai-filled');
            setTimeout(function(){ inp.classList.remove('ai-filled'); }, 900);
            usedNumbers.push(bestNum.idx);
            filled++;
        }
    });

    return filled;
}

function showAiError(status, text, progWrap, msg) {
    status.className = 'ai-status ai-error';
    text.innerHTML = '✗ ' + msg;
    progWrap.style.display = 'none';
}
function showAiWarn(status, text, msg) {
    status.className = 'ai-status ai-warn';
    text.innerHTML = '⚠ ' + msg;
}

// Сохраняем ссылку на текущий файл для повтора
document.addEventListener('DOMContentLoaded', function() {
    var inp = document.getElementById('photos');
    if (inp) {
        inp.addEventListener('change', function() {
            if (this.files[0]) currentFile = this.files[0];
        });
    }
});
</script>
<?php if ($success): ?>
<script>document.addEventListener('DOMContentLoaded',function(){ showToast(<?= json_encode($success) ?>, 'success'); });</script>
<?php endif; ?>
<?php if ($error && $error !== 'Квартира не привязана к вашему аккаунту. Обратитесь к администратором.'): ?>
<script>document.addEventListener('DOMContentLoaded',function(){ showToast(<?= json_encode($error) ?>, 'error'); });</script>
<?php endif; ?>
</body>
</html>