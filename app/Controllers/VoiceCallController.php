<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\TenantContext;
use ManagerShared\VoiceCall\Endpoint;

class VoiceCallController extends Controller
{
    public function signal(): void
    {
        $this->requireAuth();
        $this->requireTenant();

        $assets = getenv('SHARED_ASSETS_PATH') ?: dirname(ROOT_PATH) . '/manager_assets';
        require_once $assets . '/voice_call/Endpoint.php';

        Endpoint::run(
            (int) ($_SESSION['manager']['user']['id'] ?? 0),
            (int) (TenantContext::tenant()['id'] ?? 0),
            (string) ($_SESSION['manager']['voice_call_csrf'] ?? '')
        );
    }
}
