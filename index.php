<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEO トピッククラスターツール</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .navbar-brand {
            font-weight: bold;
        }
        .card-header {
            background-color: #f8f9fa;
            font-weight: 500;
        }
        .btn-analyze {
            font-size: 0.875rem;
        }
        .status-badge {
            font-size: 0.75rem;
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="bi bi-graph-up"></i> SEO トピッククラスターツール</a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> サイト登録</h5>
                    </div>
                    <div class="card-body">
                        <form id="siteForm">
                            <div class="mb-3">
                                <label for="siteName" class="form-label">サイト名</label>
                                <input type="text" class="form-control" id="siteName" required>
                            </div>
                            <div class="mb-3">
                                <label for="siteUrl" class="form-label">サイトURL</label>
                                <input type="url" class="form-control" id="siteUrl" placeholder="https://example.com" required>
                            </div>
                            <div class="mb-3">
                                <label for="siteDescription" class="form-label">説明（任意）</label>
                                <textarea class="form-control" id="siteDescription" rows="3"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check2"></i> サイトを登録
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-list-ul"></i> 登録済みサイト</h5>
                        <button id="refreshSites" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-clockwise"></i> 更新
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="sitesList" class="mb-3">
                            <div class="text-center text-muted">
                                <i class="bi bi-info-circle"></i> サイトを登録してください
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-4" id="pagesCard" style="display: none;">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-file-text"></i> ページ一覧</h5>
                        <button id="crawlPages" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-search"></i> ページ取得
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="pagesList">
                            <div class="text-center text-muted">
                                <i class="bi bi-info-circle"></i> ページ取得ボタンをクリックしてください
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>