<?php
$roleOptions = ['employee' => 'Funcionário', 'customer' => 'Cliente', 'user' => 'Usuário comum'];
$roleValue = $roleValue ?? '';
$selectedRoles = is_array($roleValue) ? $roleValue : explode(',', (string) $roleValue);
$selectedRoles = array_map(static fn($role): string => trim((string) $role), $selectedRoles);
?>
<fieldset class="person-role-field">
  <legend class="form-label fs-6">Papel</legend>
  <div class="d-flex flex-wrap gap-3">
    <?php foreach ($roleOptions as $roleKey => $roleLabel): ?>
      <div class="form-check">
        <input class="form-check-input js-person-role" id="personRole<?= ucfirst($roleKey); ?>" name="person[role][]" type="checkbox" value="<?= htmlspecialchars($roleKey, ENT_QUOTES, 'UTF-8'); ?>" <?= in_array($roleKey, $selectedRoles, true) ? 'checked' : ''; ?>>
        <label class="form-check-label" for="personRole<?= ucfirst($roleKey); ?>"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?></label>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="form-text">Nenhum marcado significa que não se aplica.</div>
</fieldset>
