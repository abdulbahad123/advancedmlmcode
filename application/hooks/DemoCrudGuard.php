<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class DemoCrudGuard {
    /**
     * Block CRUD mutations in DEMO mode while allowing login/logout/read-only browsing.
     */
    public function restrictCrud() {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = strtolower(trim($_SERVER['REQUEST_URI'] ?? '', '/'));

        $isWriteMethod = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
        $isDestructiveGet = ($method === 'GET') && (
            preg_match('#/(delete|remove|destroy|milestone_delete|milestone_toggle|deleteuser|deleteproduct)(/|\?|$)#i', '/' . $uri)
        );

        if (!$isWriteMethod && !$isDestructiveGet) {
            return;
        }

        // Allow login, logout, registration, language/currency switch, and read-only AJAX endpoints
        $allowedPatterns = [
            'auth/',
            'user/login',
            'user/logout',
            'user/auth',
            'admin/login',
            'admincontrol/logout',
            'usercontrol/logout',
            'store/ajax_login',
            'store/logout',
            'store/change_language',
            'store/change_currency',
            'store/checkout-cart',
            'store/checkout_cart',
            'store/get_payment_mothods',
            'store/load_product',
            'usercontrol/change_language',
            'usercontrol/change_currency',
            'usercontrol/myreferal_ajax',
            'usercontrol/listproduct_ajax',
            'admincontrol/dashboard',
            'admincontrol/userslist',
            'admincontrol/listorders',
            'admincontrol/listproduct',
            'admincontrol/listclients',
            'admincontrol/wallet',
            'admincontrol/all_transaction',
            'admincontrol/incomereport',
            'admincontrol/report',
            'admincontrol/analytics',
            'admincontrol/get_',
            'usercontrol/get_',
            'usercontrol/dashboard',
            'usercontrol/store_orders',
            'usercontrol/store_logs',
            'usercontrol/mywallet',
        ];

        $postAction = strtolower((string)($_POST['action'] ?? ''));
        $isDestructivePostAction = in_array($postAction, ['process_approval', 'delete', 'remove', 'update', 'create', 'save'], true);

        if (!$isDestructivePostAction) {
            foreach ($allowedPatterns as $pat) {
                if (strpos($uri, $pat) !== false) {
                    return;
                }
            }
            if ($method === 'POST' && preg_match('#/(list|get_|fetch|search|filter|datatable|chart|analytics|stats|load_|preview)#i', '/' . $uri)) {
                return;
            }
        }

        // Allow login form posts to root / or /login or /admin
        $pathOnly = strtolower(trim((string)parse_url($uri, PHP_URL_PATH), '/'));
        if ($isWriteMethod && ($pathOnly === '' || preg_match('#(^|/)(login|admin|user/login|authcontroller/login)$#', $pathOnly))) {
            return;
        }

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

        if ($isAjax) {
            header('HTTP/1.1 200 OK');
            header('Content-Type: application/json');
            echo json_encode([
                'status'          => 'error',
                'demo_restricted' => true,
                'message'         => 'This actions are not allowed in DEMO Software',
            ]);
            exit;
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['demo_restricted_flag'] = 1;
        $ref = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '/';
        header('Location: ' . $ref);
        exit;
    }

    public static function getPopupMarkup() {
        $flash = false;
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (!empty($_SESSION['demo_restricted_flag'])) {
            $flash = true;
            unset($_SESSION['demo_restricted_flag']);
        }

        $flashJs = $flash ? 'document.addEventListener("DOMContentLoaded", function(){ window.showDemoRestrictionPopups(); });' : '';

        return <<<HTML
<style>
#demo-toast-right{position:fixed;top:24px;right:24px;z-index:999998;min-width:320px;max-width:400px;background:#1e293b;color:#fff;border-left:5px solid #ef4444;border-radius:12px;padding:16px 18px;box-shadow:0 18px 40px rgba(15,23,42,.35);font-family:system-ui,-apple-system,sans-serif;display:none;animation:demoSlideIn .28s ease-out}
#demo-toast-right .demo-toast-title{font-weight:700;font-size:14px;color:#fca5a5;margin-bottom:4px}
#demo-toast-right .demo-toast-msg{font-size:14px;line-height:1.45}
#demo-toast-right .demo-toast-bar{height:3px;background:#ef4444;margin-top:10px;border-radius:3px;width:100%;transition:width 3.2s linear}
#demo-onboard-modal{position:fixed;inset:0;z-index:999999;background:rgba(15,23,42,.65);backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;padding:16px;font-family:system-ui,-apple-system,sans-serif}
#demo-onboard-modal .demo-modal-card{background:#fff;color:#0f172a;border-radius:18px;max-width:460px;width:100%;padding:28px 26px;box-shadow:0 25px 60px rgba(15,23,42,.35);text-align:center}
#demo-onboard-modal .demo-modal-badge{display:inline-block;background:#eef2ff;color:#4f46e5;font-weight:700;font-size:12px;padding:6px 14px;border-radius:999px;margin-bottom:14px}
#demo-onboard-modal h3{font-size:20px;font-weight:700;margin:0 0 10px;color:#0f172a}
#demo-onboard-modal p{font-size:14px;color:#475569;margin:0 0 22px;line-height:1.55}
#demo-onboard-modal .demo-modal-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
#demo-onboard-modal .demo-btn-primary{background:linear-gradient(135deg,#4f46e5,#6366f1);color:#fff;border:0;padding:11px 20px;border-radius:10px;font-weight:600;font-size:14px;cursor:pointer;text-decoration:none}
#demo-onboard-modal .demo-btn-secondary{background:#f1f5f9;color:#334155;border:0;padding:11px 18px;border-radius:10px;font-weight:600;font-size:14px;cursor:pointer}
@keyframes demoSlideIn{from{opacity:0;transform:translateX(30px)}to{opacity:1;transform:translateX(0)}}
</style>
<div id="demo-toast-right" role="alert">
  <div class="demo-toast-title">DEMO Software Notice</div>
  <div class="demo-toast-msg">This actions are not allowed in DEMO Software</div>
  <div class="demo-toast-bar" id="demo-toast-bar"></div>
</div>
<div id="demo-onboard-modal" role="dialog" aria-modal="true">
  <div class="demo-modal-card">
    <span class="demo-modal-badge">Live Testing &amp; Full Access</span>
    <h3>Confirm Now For live testing and Get your own software</h3>
    <p>You are currently exploring a protected DEMO environment. Confirm now to unlock full live testing or launch your own dedicated software.</p>
    <div class="demo-modal-actions">
      <a href="https://wa.me/916374913298?text=Hi%2C%20I%20want%20to%20Confirm%20Now%20For%20live%20testing%20and%20Get%20my%20own%20software" target="_blank" class="demo-btn-primary">Confirm Now</a>
      <button type="button" class="demo-btn-secondary" onclick="document.getElementById('demo-onboard-modal').style.display='none'">Close</button>
    </div>
  </div>
</div>
<script>
(function(){
  var t=null;
  window.showDemoRestrictionPopups=function(){
    var toast=document.getElementById('demo-toast-right'),bar=document.getElementById('demo-toast-bar'),modal=document.getElementById('demo-onboard-modal');
    if(!toast||!modal)return;
    if(t)clearTimeout(t);
    modal.style.display='none';toast.style.display='block';
    if(bar){bar.style.transition='none';bar.style.width='100%';void bar.offsetWidth;bar.style.transition='width 3.2s linear';bar.style.width='0%';}
    t=setTimeout(function(){toast.style.display='none';modal.style.display='flex';},3200);
  };
  var of=window.fetch;
  if(of){window.fetch=function(){return of.apply(this,arguments).then(function(r){if(r&&(r.status===403||r.status===200)){r.clone().json().then(function(d){if(d&&d.demo_restricted)window.showDemoRestrictionPopups();}).catch(function(){});}return r;});};}
  var os=XMLHttpRequest.prototype.send;
  XMLHttpRequest.prototype.send=function(){this.addEventListener('load',function(){if(this.status===403||this.status===200){try{var d=JSON.parse(this.responseText||'{}');if(d&&d.demo_restricted)window.showDemoRestrictionPopups();}catch(e){}}});return os.apply(this,arguments);};
  {$flashJs}
})();
</script>
HTML;
    }
}
