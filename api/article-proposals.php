<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class ArticleProposalsAPI {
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
        
        $this->getArticleProposals();
    }
    
    private function getArticleProposals() {
        try {
            $proposalId = $_GET['proposal_id'] ?? null;
            
            if (!$proposalId) {
                $this->sendError('提案IDが必要です');
                return;
            }
            
            $clusterProposalQuery = "SELECT * FROM topic_cluster_proposals WHERE id = ?";
            $clusterStmt = $this->conn->prepare($clusterProposalQuery);
            $clusterStmt->execute([$proposalId]);
            $clusterProposal = $clusterStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$clusterProposal) {
                $this->sendError('クラスター提案が見つかりません');
                return;
            }
            
            $articleProposalsQuery = "SELECT * FROM article_proposals WHERE cluster_proposal_id = ? ORDER BY is_recommended DESC, proposal_number ASC";
            $articleStmt = $this->conn->prepare($articleProposalsQuery);
            $articleStmt->execute([$proposalId]);
            $articleProposals = $articleStmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($articleProposals as &$proposal) {
                $proposal['outline'] = json_decode($proposal['outline'], true);
            }
            
            $data = [
                'cluster_proposal' => $clusterProposal,
                'article_proposals' => $articleProposals
            ];
            
            $this->sendSuccess($data);
            
        } catch(Exception $e) {
            $this->sendError('記事提案の取得に失敗しました: ' . $e->getMessage());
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

$api = new ArticleProposalsAPI();
$api->handleRequest();
?>