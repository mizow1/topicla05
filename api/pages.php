<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class PagesAPI {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->sendError('Method not allowed', 405);
            return;
        }
        
        $this->getPages();
    }
    
    private function getPages() {
        try {
            $siteId = $_GET['site_id'] ?? null;
            
            if (!$siteId) {
                $this->sendError('サイトIDが必要です');
                return;
            }
            
            $query = "SELECT * FROM pages WHERE site_id = ? ORDER BY created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$siteId]);
            
            $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $this->sendSuccess($pages);
        } catch(Exception $e) {
            $this->sendError('ページ取得に失敗しました: ' . $e->getMessage());
        }
    }
    
    private function sendSuccess($data = null, $message = 'Success') {
        echo json_encode([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);
    }
    
    private function sendError($message, $code = 400) {
        http_response_code($code);
        echo json_encode([
            'status' => 'error',
            'message' => $message
        ], JSON_UNESCAPED_UNICODE);
    }
}

$api = new PagesAPI();
$api->handleRequest();
?>