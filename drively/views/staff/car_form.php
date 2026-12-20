<div class="staff-title-row">
  <div>
    <span class="eyebrow">New vehicle</span>
    <h1 class="staff-title" style="margin-top:10px">Add a car to the fleet.</h1>
    <p class="staff-sub">The plate must be unique. An initial status entry is written to the audit log automatically.</p>
  </div>
  <a class="btn btn-ghost" href="<?= url('staff/cars') ?>"><?= icon('arrow-left', 15) ?> Back to fleet</a>
</div>

<div class="detail-cols">
  <form method="post" enctype="multipart/form-data" class="form-card">
    <div class="form-card-head">
      <h3>Vehicle identity</h3>
      <p>Model, plate and production details.</p>
    </div>
    <div class="form-grid">
      <div class="field">
        <label for="plate">Plate ID</label>
        <input class="input" id="plate" name="plate" value="<?= h($_POST['plate'] ?? '') ?>" placeholder="ALX-106" required>
        <p class="help">Unique across every office.</p>
      </div>
      <div class="field">
        <label for="model_id">Model</label>
        <select class="select" id="model_id" name="model_id" required>
          <option value="">Choose a model</option>
          <?php foreach ($models as $m): ?>
            <option value="<?= (int) $m['ModelID'] ?>" <?= (int) ($_POST['model_id'] ?? 0) === (int) $m['ModelID'] ? 'selected' : '' ?>>
              <?= h($m['Manufacturer'] . ' ' . $m['ModelName'] . ' · ' . $m['Category'] . ' · ' . egp($m['DailyRate']) . '/day') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="year">Production year</label>
        <input class="input" id="year" name="year" type="number" min="1950" max="2100" value="<?= h($_POST['year'] ?? 2024) ?>" required>
      </div>
      <div class="field">
        <label for="color">Colour</label>
        <input class="input" id="color" name="color" value="<?= h($_POST['color'] ?? '') ?>" placeholder="Pearl White" required>
      </div>
      <div class="field">
        <label for="odometer">Current odometer (km)</label>
        <input class="input" id="odometer" name="odometer" type="number" min="0" value="<?= h($_POST['odometer'] ?? 0) ?>">
      </div>
      <div class="field">
        <label for="office_id">Home office</label>
        <select class="select" id="office_id" name="office_id" required>
          <?php foreach ($offices as $o): ?>
            <option value="<?= (int) $o['OfficeID'] ?>" <?= (int) ($_POST['office_id'] ?? 0) === (int) $o['OfficeID'] ? 'selected' : '' ?>><?= h($o['OfficeName']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field span-2">
        <label for="status">Initial status</label>
        <select class="select" id="status" name="status">
          <option value="ACTIVE" <?= ($_POST['status'] ?? 'ACTIVE') === 'ACTIVE' ? 'selected' : '' ?>>Active — available for rental</option>
          <option value="OUT_OF_SERVICE" <?= ($_POST['status'] ?? '') === 'OUT_OF_SERVICE' ? 'selected' : '' ?>>Out of service — maintenance or damage</option>
        </select>
        <p class="help">A car cannot be registered directly as rented.</p>
      </div>
      <div class="field span-2">
        <label for="image">Car photo <span class="optional">optional</span></label>
        <input class="input" id="image" name="image" type="file" accept="image/jpeg,image/png" data-image-input>
        <p class="help">JPG or PNG, up to 5 MB. We resize it to a 1400 px PNG. If you leave this empty, a category illustration is used.</p>
        <img id="car-image-preview" alt="" style="display:none;max-width:100%;max-height:220px;border:1px solid #ddd;border-radius:10px;margin-top:10px;background:#fff">
      </div>
    </div>
    <div class="form-actions">
      <a class="btn btn-ghost" href="<?= url('staff/cars') ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= icon('plus', 15) ?> Register car</button>
    </div>
  </form>

  <aside>
    <div class="panel">
      <div class="panel-head">
        <div>
          <h3 class="panel-title">Before you register</h3>
          <p class="panel-sub">A quick checklist</p>
        </div>
        <?= icon('clipboard', 18) ?>
      </div>
      <div class="detail-list">
        <div class="detail-row"><span>Plate unique?</span><strong>Required</strong></div>
        <div class="detail-row"><span>Model priced?</span><strong>Set in the model table</strong></div>
        <div class="detail-row"><span>Status log</span><strong>Written automatically</strong></div>
        <div class="detail-row"><span>Home office</span><strong>Determines pick-up</strong></div>
        <div class="detail-row"><span>Photo</span><strong>Optional · stored on disk</strong></div>
      </div>
      <div class="note-box"><?= icon('shield', 14) ?> Once registered, the car appears in availability search only when its status is <strong>Active</strong> and no reservation overlaps the requested dates.</div>
    </div>
    <div class="panel" style="background:linear-gradient(145deg,#f0ebdf,#e7e1d3);border-style:dashed">
      <img src="<?= asset('img/cars/sedan.svg') ?>" alt="" style="margin:-10px auto;max-width:320px">
    </div>
  </aside>
</div>

<script>
  (function () {
    var input = document.querySelector('[data-image-input]');
    var preview = document.getElementById('car-image-preview');
    if (!input || !preview) return;
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) { preview.style.display = 'none'; preview.removeAttribute('src'); return; }
      var url = URL.createObjectURL(file);
      preview.src = url;
      preview.style.display = 'block';
      preview.onload = function () { URL.revokeObjectURL(url); };
    });
  })();
</script>
