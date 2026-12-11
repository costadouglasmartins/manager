<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\TenantContext;
class ChatAudioController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $this->requireTenant();
        $assets = getenv('SHARED_ASSETS_PATH') ?: dirname(ROOT_PATH) . '/manager_assets';
        require_once $assets . '/chat_audio/Endpoint.php';
        \ManagerShared\ChatAudio\Endpoint::run(
            (int) ($_SESSION['manager']['user']['id'] ?? 0),
            (int) (TenantContext::tenant()['id'] ?? 0),
            (string) ($_SESSION['manager']['chat_audio_csrf'] ?? '')
        );
    }
}
