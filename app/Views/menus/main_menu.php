<?php
// Keeps only the menu entries the current user may open; guests get no module menus.
$mainMenuItems = [];
$systemMenuItems = [];
if ($isAuthenticated)
  {
  $menuDefinition = require __DIR__ . '/main_menu_definition.php';
  $mainMenuService = new \App\Services\MainMenuService();
  $mainMenuItems = $mainMenuService->visibleItems($menuDefinition['main']);
  $systemMenuItems = $mainMenuService->visibleItems($menuDefinition['system']);
  }

// Each call renders one menu level in its own scope, so nested levels keep their loop variables.
$renderMenuItems = static function (array $menuItems) use (&$renderMenuItems): void
  {
  require __DIR__ . '/main_menu_items.php';
  };
?>
<nav class="navbar navbar-expand-lg fixed-top app-navbar">
  <div class="container-fluid app-navbar-container">
    <a class="navbar-brand app-brand d-flex align-items-center" href="<?= url('/'); ?>">
      <!--<i class="bi bi-boxes me-2"></i>-->
      <span class="app-brand-mark"><img src="/manager_assets/bootstrap/v5.3.8/images/favicon-32x32.png" alt=""></span>
      <!--<span class="app-brand-text">Manager</span>-->
    </a>

    <!-- Botão toggle mobile -->
    <button class="navbar-toggler app-navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
      aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Itens -->
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav app-navbar-nav me-auto mb-2 mb-lg-0">
        <?php foreach ($mainMenuItems as $menuItem): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="<?= htmlspecialchars((string) $menuItem['id'], ENT_QUOTES, 'UTF-8'); ?>" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi <?= htmlspecialchars((string) ($menuItem['icon'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> me-1"></i> <?= htmlspecialchars((string) ($menuItem['label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
            </a>
            <ul class="dropdown-menu" aria-labelledby="<?= htmlspecialchars((string) $menuItem['id'], ENT_QUOTES, 'UTF-8'); ?>">
              <?php $renderMenuItems($menuItem['children']); ?>
            </ul>
          </li>
        <?php endforeach; ?>
      </ul>
      <!-- Sistema -->
      <ul class="navbar-nav app-navbar-nav mb-2 mb-lg-0">
      <?php if ($systemMenuItems !== []): ?>
        <li class="nav-item dropdown me-lg-3">
          <a class="nav-link dropdown-toggle app-nav-link d-flex align-items-center" href="#" id="systemMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-gear-fill"></i>&nbsp;
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="systemMenu">
            <?php $renderMenuItems($systemMenuItems); ?>
          </ul>
        </li>
      <?php endif; ?>
      </ul>
      <!-- Usuário -->
      <ul class="navbar-nav app-navbar-nav mb-2 mb-lg-0">
        <li class="nav-item dropdown me-lg-3">
          <a class="nav-link dropdown-toggle app-nav-link d-flex align-items-center" href="#" id="accountMenu" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Menu da conta">
            <i class="bi bi-person-circle me-2" aria-hidden="true"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end app-account-menu" aria-labelledby="accountMenu">
            <?php if ($isAuthenticated): ?>
              <li class="app-account-identity">
                <strong><?= htmlspecialchars((string) ($managerUser['name'] ?? $managerUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
              </li>
              <li><hr class="dropdown-divider app-account-divider" /></li>
              <?php
              $presenceOptions = [
                'online' => ['label' => 'Disponível', 'description' => 'Pronto para atender'],
                'away' => ['label' => 'Ausente', 'description' => 'Volto em breve'],
                'busy' => ['label' => 'Ocupado', 'description' => 'Evitar novas interrupções'],
                'offline' => ['label' => 'Offline', 'description' => 'Fora de atendimento'],
              ];
              $presenceStatuses = \App\Services\UserPresenceService::statuses();
              $currentPresenceStatus = (string) ($userPresence['status'] ?? 'offline');
              $currentPresenceLabel = $presenceOptions[$currentPresenceStatus]['label'] ?? $presenceOptions['offline']['label'];
              ?>
              <li class="app-presence-panel" data-user-presence data-status-url="<?= url('user_presence/status'); ?>" aria-busy="false">
                <div class="app-presence-header">
                  <div>
                    <span class="app-presence-title">Presença</span>
                    <strong data-user-presence-label><?= htmlspecialchars($currentPresenceLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <span class="badge app-presence-current <?= htmlspecialchars((string) ($userPresence['class'] ?? 'text-bg-secondary'), ENT_QUOTES, 'UTF-8'); ?>" data-user-presence-badge aria-hidden="true">
                    <i class="bi <?= htmlspecialchars((string) ($userPresence['icon'] ?? 'bi-circle'), ENT_QUOTES, 'UTF-8'); ?> app-presence-current-icon" data-user-presence-icon></i>
                  </span>
                </div>
                <div class="app-presence-options" role="group" aria-label="Alterar status de presença">
                  <?php foreach ($presenceOptions as $status => $option): ?>
                    <?php
                    $isActivePresence = $currentPresenceStatus === $status;
                    $statusKey = htmlspecialchars($status, ENT_QUOTES, 'UTF-8');
                    $optionLabel = htmlspecialchars($option['label'], ENT_QUOTES, 'UTF-8');
                    $optionIcon = htmlspecialchars($presenceStatuses[$status]['icon'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <button class="app-presence-option app-presence-option-<?= $statusKey; ?><?= $isActivePresence ? ' is-active' : ''; ?>" type="button" aria-pressed="<?= $isActivePresence ? 'true' : 'false'; ?>" data-user-presence-status="<?= $statusKey; ?>" data-user-presence-name="<?= $optionLabel; ?>">
                      <span class="app-presence-option-icon"><i class="bi <?= $optionIcon; ?>" aria-hidden="true"></i></span>
                      <span class="app-presence-option-copy">
                        <strong><?= $optionLabel; ?></strong>
                        <small><?= htmlspecialchars($option['description'], ENT_QUOTES, 'UTF-8'); ?></small>
                      </span>
                      <i class="bi bi-check2 app-presence-option-check" aria-hidden="true"></i>
                    </button>
                  <?php endforeach; ?>
                </div>
                <span class="app-presence-feedback" data-user-presence-feedback role="status" aria-live="polite"></span>
              </li>
              <li><hr class="dropdown-divider app-account-divider" /></li>
              <li><a class="dropdown-item app-account-action" href="<?= url('user/edit/' . (int) ($managerUser['id'] ?? 0)); ?>"><i class="bi bi-person-lines-fill" aria-hidden="true"></i>Meus dados</a></li>
              <li><hr class="dropdown-divider app-account-divider" /></li>
              <?php if ($hasTenantContext): ?>
                <li><a class="dropdown-item app-account-action" href="<?= url('push_notification'); ?>"><i class="bi bi-bell" aria-hidden="true"></i>Notificações</a></li>
                <li><hr class="dropdown-divider app-account-divider" /></li>
              <?php endif; ?>
              <li><a class="dropdown-item app-account-action" href="<?= url('user/logout'); ?>" onclick="return confirm('Tem certeza que deseja sair?');"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Sair da conta</a></li>
            <?php else: ?>
              <li><a class="dropdown-item app-account-action" href="<?= url('user/login'); ?>">Entrar</a></li>
            <?php endif; ?>
          </ul>
        </li>

        <!-- Botão de tema -->
        <li class="nav-item">
          <button id="themeToggle" class="btn-theme" type="button" title="Alternar tema" aria-label="Alternar tema claro ou escuro">
            <i class="bi bi-moon-fill"></i>
          </button>
        </li>
      </ul>
    </div>
  </div>
</nav>
