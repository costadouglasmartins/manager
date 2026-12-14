<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\TenantAwareController;
use App\Core\TenantContext;
use ManagerPush\PushSupport;
use PDO;

require_once (getenv('SHARED_ASSETS_PATH') ?: dirname(__DIR__,3) . '/manager_assets') . '/push/PushSupport.php';

class PushNotificationController extends TenantAwareController
{
    public function index(): void
    {
        $this->view('push_notifications/index',['title'=>'Notificações','csrf'=>PushSupport::csrf('manager')]);
    }

    public function config(): void
    {
        $db=Database::getManagerConnection();
        if (!PushSupport::ready($db)) $this->json(['message'=>'As notificações ainda não foram configuradas.'],503);
        $settings=$db->query('SELECT public_key FROM push_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        if (!$settings) $this->json(['message'=>'As notificações ainda não foram configuradas pela administração.'],503);
        $this->json(['publicKey'=>$settings['public_key']]);
    }

    public function device(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->json(['message'=>'Use POST.'],405,['Allow'=>'POST']);
        if (!PushSupport::validCsrf('manager',(string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) $this->json(['message'=>'Sessão expirada. Recarregue a página.'],403);
        $db=Database::getManagerConnection();
        if (!PushSupport::ready($db) || !$db->query('SELECT 1 FROM push_settings WHERE id=1')->fetchColumn()) $this->json(['message'=>'Serviço ainda não configurado.'],503);
        try {
            $raw=file_get_contents('php://input',false,null,0,8193);
            if (strlen($raw)>8192) throw new \InvalidArgumentException('Requisição muito grande.');
            $input=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
            if (!is_array($input)) throw new \InvalidArgumentException('Dados inválidos.');
            $tenantId=(int)TenantContext::tenant()['id'];$userId=(int)$_SESSION['manager']['user']['id'];
            $endpoint=(string)($input['subscription']['endpoint'] ?? $input['endpoint'] ?? '');
            switch ($input['action'] ?? '') {
                case 'subscribe':
                    if (!is_array($input['subscription'] ?? null)) throw new \InvalidArgumentException('Inscrição inválida.');
                    PushSupport::subscribe($db,$tenantId,$userId,$input['subscription'],(string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
                    $this->rememberDevice($endpoint);
                    $this->json(['enabled'=>true,'message'=>'Notificações ativadas para esta conta e este tenant neste navegador.']);
                case 'unsubscribe': PushSupport::unsubscribe($db,$tenantId,$userId,$endpoint);unset($_SESSION['manager']['push_endpoint_hash']);$this->json(['enabled'=>false,'message'=>'Notificações desativadas.']);
                case 'status':
                    $stmt=$db->prepare('SELECT 1 FROM push_subscriptions WHERE endpoint_hash=? AND user_id=? AND tenant_id=? AND active=1');
                    $stmt->execute([hash('sha256',$endpoint),$userId,$tenantId]);$enabled=(bool)$stmt->fetchColumn();
                    if ($enabled) $this->rememberDevice($endpoint);
                    $this->json(['enabled'=>$enabled]);
                default: throw new \InvalidArgumentException('Ação inválida.');
            }
        } catch (\InvalidArgumentException|\JsonException $e) { $this->json(['message'=>$e->getMessage()],422); }
        catch (\Throwable $e) { error_log('Push device failure: ' . get_class($e));$this->json(['message'=>'Não foi possível atualizar a inscrição.'],500); }
    }

    private function rememberDevice(string $endpoint): void
    {
        $hash=hash('sha256',$endpoint);
        $_SESSION['manager']['push_endpoint_hash']=$hash;
        setcookie('manager_push_device',$hash,['expires'=>time()+31536000,'path'=>parse_url(BASE_URL,PHP_URL_PATH) ?: '/',
            'secure'=>parse_url(BASE_URL,PHP_URL_SCHEME)==='https','httponly'=>true,'samesite'=>'Lax']);
    }

    public function open($id = 0): void
    {
        $db=Database::getManagerConnection();
        $stmt=$db->prepare("SELECT c.target_path FROM push_deliveries d JOIN push_campaigns c ON c.id=d.campaign_id
            WHERE d.id=? AND d.tenant_id=? AND d.user_id=? AND d.status='accepted'");
        $params=[(int)$id,(int)TenantContext::tenant()['id'],(int)$_SESSION['manager']['user']['id']];$stmt->execute($params);$path=$stmt->fetchColumn();
        if ($path===false) { http_response_code(403);$this->view('push_notifications/denied',['title'=>'Notificação indisponível']);return; }
        $stmt=$db->prepare('UPDATE push_deliveries SET clicked_at=COALESCE(clicked_at,NOW()) WHERE id=? AND tenant_id=? AND user_id=?');$stmt->execute($params);
        $this->redirect(PushSupport::targetPath((string)$path));
    }
}
