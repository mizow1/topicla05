<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class SiteAPI {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        
        switch($method) {
            case 'GET':
                $this->getSites();
                break;
            case 'POST':
                $this->createSite();
                break;
            case 'DELETE':
                $this->deleteSite();
                break;
            default:
                $this->sendError('Method not allowed', 405);
        }
    }
    
    private function getSites() {
        try {
            $query = "SELECT * FROM sites ORDER BY created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $sites = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($sites as &$site) {
                $pageQuery = "SELECT COUNT(*) as page_count FROM pages WHERE site_id = ?";
                $pageStmt = $this->conn->prepare($pageQuery);
                $pageStmt->execute([$site['id']]);
                $pageResult = $pageStmt->fetch(PDO::FETCH_ASSOC);
                $site['page_count'] = $pageResult['page_count'];
                
                $analyzedQuery = "SELECT COUNT(*) as analyzed_count FROM pages WHERE site_id = ? AND analyzed = 1";
                $analyzedStmt = $this->conn->prepare($analyzedQuery);
                $analyzedStmt->execute([$site['id']]);
                $analyzedResult = $analyzedStmt->fetch(PDO::FETCH_ASSOC);
                $site['analyzed_count'] = $analyzedResult['analyzed_count'];
            }
            
            $this->sendSuccess($sites);
        } catch(Exception $e) {
            $this->sendError('サイト取得に失敗しました: ' . $e->getMessage());
        }
    }
    
    private function createSite() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['name']) || empty($input['url'])) {
                $this->sendError('サイト名とURLは必須です');
                return;
            }
            
            $url = rtrim($input['url'], '/');
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                $this->sendError('有効なURLを入力してください');
                return;
            }
            
            $checkQuery = "SELECT id FROM sites WHERE url = ?";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute([$url]);
            
            if ($checkStmt->fetch()) {
                $this->sendError('このURLは既に登録されています');
                return;
            }
            
            $query = "INSERT INTO sites (name, url, description) VALUES (?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            
            $description = $input['description'] ?? '';
            
            if ($stmt->execute([$input['name'], $url, $description])) {
                $siteId = $this->conn->lastInsertId();
                
                $newSite = [
                    'id' => $siteId,
                    'name' => $input['name'],
                    'url' => $url,
                    'description' => $description,
                    'page_count' => 0,
                    'analyzed_count' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $this->sendSuccess($newSite, 'サイトが正常に登録されました');
            } else {
                $this->sendError('サイト登録に失敗しました');
            }
        } catch(Exception $e) {
            $this->sendError('サイト登録中にエラーが発生しました: ' . $e->getMessage());
        }
    }
    
    private function deleteSite() {
        try {
            $siteId = $_GET['id'] ?? null;
            
            if (empty($siteId)) {
                $this->sendError('サイトIDが必要です');
                return;
            }
            
            $query = "DELETE FROM sites WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            
            if ($stmt->execute([$siteId])) {
                $this->sendSuccess(null, 'サイトが削除されました');
            } else {
                $this->sendError('サイト削除に失敗しました');
            }
        } catch(Exception $e) {
            $this->sendError('サイト削除中にエラーが発生しました: ' . $e->getMessage());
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

$api = new SiteAPI();
$api->handleRequest();
?>