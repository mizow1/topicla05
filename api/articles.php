<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class ArticlesAPI {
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
        
        $this->getArticles();
    }
    
    private function getArticles() {
        try {
            $proposalId = $_GET['proposal_id'] ?? null;
            $articleId = $_GET['article_id'] ?? null;
            
            if ($articleId) {
                $this->getArticle($articleId);
            } elseif ($proposalId) {
                $this->getArticlesByProposal($proposalId);
            } else {
                $this->getAllArticles();
            }
        } catch(Exception $e) {
            $this->sendError('記事の取得に失敗しました: ' . $e->getMessage());
        }
    }
    
    private function getArticle($articleId) {
        $query = "SELECT a.*, ap.title as proposal_title, ap.outline 
                  FROM articles a
                  JOIN article_proposals ap ON a.article_proposal_id = ap.id
                  WHERE a.id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$articleId]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$article) {
            $this->sendError('記事が見つかりません');
            return;
        }
        
        $article['outline'] = json_decode($article['outline'], true);
        $article['word_count'] = $this->countWords(strip_tags($article['content']));
        
        $this->sendSuccess($article);
    }
    
    private function getArticlesByProposal($proposalId) {
        $query = "SELECT * FROM articles WHERE article_proposal_id = ? ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$proposalId]);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($articles as &$article) {
            $article['word_count'] = $this->countWords(strip_tags($article['content']));
        }
        
        $this->sendSuccess($articles);
    }
    
    private function getAllArticles() {
        $query = "SELECT a.*, ap.title as proposal_title 
                  FROM articles a
                  JOIN article_proposals ap ON a.article_proposal_id = ap.id
                  ORDER BY a.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($articles as &$article) {
            $article['word_count'] = $this->countWords(strip_tags($article['content']));
        }
        
        $this->sendSuccess($articles);
    }
    
    private function countWords($text) {
        $text = preg_replace('/\s+/', ' ', trim($text));
        return mb_strlen(str_replace(' ', '', $text));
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

$api = new ArticlesAPI();
$api->handleRequest();
?>