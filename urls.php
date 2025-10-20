<?php
header('Content-Type: application/json; charset=utf-8');
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$urlsFile = '/opt/raspberry-requests/urls.txt';
$logFile  = '/tmp/urls-php-actions.log'; // log de eventos

function logAction($mensagem) {
    global $logFile;
    $data = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$data] $mensagem\n", FILE_APPEND);
}

function restartFeh() {
    $bashPath = '/opt/raspberry-requests/reset.bash';
    shell_exec("sudo bash $bashPath > /dev/null 2>&1 &");
    logAction("🔁 feh reiniciado via reset.bash");
}

function restartApache() {
    shell_exec("sudo systemctl restart apache2 > /dev/null 2>&1 &");
    logAction("🔁 Apache reiniciado via urls.php");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // === AÇÃO: LIMPAR ===
    if (isset($_POST['action']) && $_POST['action'] === 'clear') {
        if (file_exists($urlsFile) || @touch($urlsFile)) {
            file_put_contents($urlsFile, "");
            restartFeh();
            restartApache();

            logAction("🧹 Todas as URLs foram removidas e serviços reiniciados.");

            echo json_encode([
                'success' => true,
                'msg' => '✅ Todas as URLs foram removidas, o feh e o Apache foram reiniciados.'
            ]);
            exit;
        } else {
            logAction("❌ Falha ao acessar o arquivo de URLs durante limpeza.");
            echo json_encode(['success' => false, 'msg' => '❌ Não foi possível acessar o arquivo de URLs.']);
            exit;
        }
    }

    // === AÇÃO: ATUALIZAR ===
    if (!isset($_POST['urls'])) {
        echo json_encode(['success' => false, 'msg' => '❌ Nenhum dado recebido.']);
        exit;
    }

    $urls = trim($_POST['urls']);
    $lines = explode("\n", $urls);
    $validUrls = [];

    foreach ($lines as $url) {
        $url = trim($url);
        if ($url && filter_var($url, FILTER_VALIDATE_URL)) {
            $validUrls[] = $url;
        }
    }

    if (empty($validUrls)) {
        logAction("⚠️ Nenhuma URL válida recebida.");
        echo json_encode(['success' => false, 'msg' => '❌ Nenhuma URL válida.']);
        exit;
    }

    if (!is_dir(dirname($urlsFile))) {
        @mkdir(dirname($urlsFile), 0755, true);
    }

    if (file_put_contents($urlsFile, implode(PHP_EOL, $validUrls) . PHP_EOL) === false) {
        logAction("❌ Falha ao salvar o arquivo de URLs.");
        echo json_encode(['success' => false, 'msg' => '❌ Falha ao salvar o arquivo de URLs.']);
        exit;
    }

    restartFeh();
    logAction("✅ URLs atualizadas com sucesso e feh reiniciado.");

    echo json_encode(['success' => true, 'msg' => '✅ URLs atualizadas e feh reiniciado com sucesso.']);
    exit;
}

// === GET: MOSTRAR CONTEÚDO ===
if (file_exists($urlsFile)) {
    clearstatcache(true, $urlsFile);
    $urls = file($urlsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo json_encode(['success' => true, 'urls' => $urls]);
} else {
    echo json_encode(['success' => false, 'msg' => '❌ Arquivo de URLs não encontrado.']);
    logAction("⚠️ GET sem sucesso — arquivo urls.txt não encontrado.");
}
?>