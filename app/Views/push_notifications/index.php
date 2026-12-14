<?php $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); ?>
<div id="pushPreferences" data-api="<?= $e(url('push_notification/')); ?>" data-worker="<?= $e(url('push-sw.js')); ?>" data-csrf="<?= $e($csrf); ?>">
  <div class="card"><div class="card-body">
    <h1 class="h4"><i class="bi bi-bell me-2"></i>Notificações</h1>
    <p>Receba avisos da administração neste aparelho, mesmo quando a página do Manager estiver fechada.</p>
    <p class="text-body-secondary">A ativação vale para sua conta e o tenant selecionado neste navegador. Ao ativar em outro tenant, este aparelho passa a receber os avisos dele. Ao sair da conta pelo menu, a inscrição deste navegador é desativada.</p>
    <div id="pushDeviceStatus" class="alert alert-info" role="status" aria-live="polite">Verificando disponibilidade…</div>
    <div class="d-flex gap-2 flex-wrap">
      <button type="button" class="btn btn-primary" id="pushEnable" disabled>Ativar notificações</button>
      <button type="button" class="btn btn-outline-secondary" id="pushDisable" disabled>Desativar neste aparelho</button>
    </div>
    <p class="small text-body-secondary mt-3 mb-0">No iPhone ou iPad (16.4 ou superior), adicione o Manager à tela inicial e abra pelo ícone antes de ativar. Se a permissão estiver bloqueada, altere-a nas configurações do navegador ou aparelho.</p>
  </div></div>
</div>
<script src="<?= $e(url('assets/js/push_notifications/preferences.js?v=1')); ?>" defer></script>
