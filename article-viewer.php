<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>記事内容 - SEO トピッククラスターツール</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .article-content {
            line-height: 1.8;
            font-size: 1.1rem;
        }
        .article-content h1 {
            color: #2c3e50;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        .article-content h2 {
            color: #34495e;
            margin-top: 40px;
            margin-bottom: 20px;
            padding-left: 15px;
            border-left: 4px solid #3498db;
        }
        .article-content h3 {
            color: #5a6c7d;
            margin-top: 30px;
            margin-bottom: 15px;
        }
        .article-content p {
            margin-bottom: 20px;
            text-align: justify;
        }
        .article-content ul, .article-content ol {
            margin-bottom: 20px;
            padding-left: 30px;
        }
        .article-content li {
            margin-bottom: 8px;
        }
        .meta-description {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            font-style: italic;
            color: #6c757d;
            margin-bottom: 30px;
        }
        .article-stats {
            background: #e8f4fd;
            border: 1px solid #bee5eb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .markdown-content {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            white-space: pre-wrap;
            max-height: 400px;
            overflow-y: auto;
        }
        .section {
            margin-bottom: 40px;
        }
        .content-section {
            background: #ffffff;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .article-conclusion {
            background: #f0f8ff;
            border: 1px solid #b3d9ff;
            border-radius: 8px;
            padding: 20px;
            margin-top: 30px;
        }
        .introduction {
            background: #f9f9f9;
            border-left: 4px solid #28a745;
            padding: 20px;
            margin: 20px 0;
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-graph-up"></i> SEO トピッククラスターツール
            </a>
            <span class="navbar-text">記事内容</span>
        </div>
    </nav>

    <div class="container mt-4">
        <div id="articleContainer">
            <div class="text-center">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">読み込み中...</span>
                </div>
                <p class="mt-2 text-muted">記事を読み込み中...</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        class ArticleViewer {
            constructor() {
                this.articleId = this.getUrlParameter('article_id');
                if (!this.articleId) {
                    this.showError('記事IDが指定されていません');
                    return;
                }
                this.loadArticle();
            }

            getUrlParameter(name) {
                const urlParams = new URLSearchParams(window.location.search);
                return urlParams.get(name);
            }

            async loadArticle() {
                try {
                    const response = await fetch(`api/articles.php?article_id=${this.articleId}`);
                    const result = await response.json();

                    if (result.status === 'success') {
                        this.displayArticle(result.data);
                    } else {
                        this.showError(result.message);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    this.showError('記事の読み込み中にエラーが発生しました');
                }
            }

            displayArticle(article) {
                document.title = `${article.title} - SEO トピッククラスターツール`;

                const container = document.getElementById('articleContainer');
                
                const html = `
                    <div class="row">
                        <div class="col-12">
                            <div class="article-stats">
                                <div class="row">
                                    <div class="col-md-3">
                                        <i class="bi bi-file-text text-primary"></i>
                                        <strong>文字数:</strong> ${article.word_count?.toLocaleString() || 0}
                                    </div>
                                    <div class="col-md-3">
                                        <i class="bi bi-calendar text-success"></i>
                                        <strong>作成日:</strong> ${new Date(article.created_at).toLocaleDateString('ja-JP')}
                                    </div>
                                    <div class="col-md-3">
                                        <i class="bi bi-check-circle text-success"></i>
                                        <strong>ステータス:</strong> ${article.status === 'completed' ? '完成' : 'ドラフト'}
                                    </div>
                                    <div class="col-md-3">
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewer.downloadMarkdown()">
                                            <i class="bi bi-download"></i> Markdown
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-file-richtext"></i> 記事内容 (HTML)
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="article-content">
                                        ${article.content}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-secondary text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-markdown"></i> Markdown形式
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="markdown-content" id="markdownContent">
                                        ${this.escapeHtml(article.markdown_content)}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    ${article.outline ? `
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-list-ul"></i> 記事構成 (参考)
                                    </h5>
                                </div>
                                <div class="card-body">
                                    ${this.renderOutline(article.outline)}
                                </div>
                            </div>
                        </div>
                    </div>
                    ` : ''}

                    <div class="row mt-4 mb-5">
                        <div class="col-12 text-center">
                            <button class="btn btn-outline-secondary me-2" onclick="history.back()">
                                <i class="bi bi-arrow-left"></i> 戻る
                            </button>
                            <button class="btn btn-primary me-2" onclick="viewer.copyToClipboard('html')">
                                <i class="bi bi-clipboard"></i> HTMLをコピー
                            </button>
                            <button class="btn btn-secondary" onclick="viewer.copyToClipboard('markdown')">
                                <i class="bi bi-clipboard"></i> Markdownをコピー
                            </button>
                        </div>
                    </div>
                `;

                container.innerHTML = html;
                this.currentArticle = article;
            }

            renderOutline(outline) {
                if (!outline || typeof outline !== 'object') return '';

                let html = '<div class="outline-preview">';
                
                if (outline.h1) {
                    html += `<h6 class="text-primary">${this.escapeHtml(outline.h1)}</h6>`;
                }

                if (outline.sections && Array.isArray(outline.sections)) {
                    outline.sections.forEach((section, index) => {
                        html += `<div class="mt-3">
                            <strong>${index + 1}. ${this.escapeHtml(section.h2)}</strong>
                        </div>`;
                        if (section.subsections && Array.isArray(section.subsections)) {
                            section.subsections.forEach((sub, subIndex) => {
                                html += `<div class="ms-3 text-muted">
                                    ${index + 1}.${subIndex + 1} ${this.escapeHtml(sub)}
                                </div>`;
                            });
                        }
                    });
                }

                html += '</div>';
                return html;
            }

            copyToClipboard(type) {
                if (!this.currentArticle) return;

                const content = type === 'html' ? this.currentArticle.content : this.currentArticle.markdown_content;
                
                navigator.clipboard.writeText(content).then(() => {
                    this.showAlert(`${type === 'html' ? 'HTML' : 'Markdown'}をクリップボードにコピーしました`, 'success');
                }).catch(err => {
                    console.error('コピーに失敗しました:', err);
                    this.showAlert('コピーに失敗しました', 'danger');
                });
            }

            downloadMarkdown() {
                if (!this.currentArticle) return;

                const blob = new Blob([this.currentArticle.markdown_content], { type: 'text/markdown' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `${this.currentArticle.title}.md`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
                
                this.showAlert('Markdownファイルをダウンロードしました', 'success');
            }

            escapeHtml(text) {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            showError(message) {
                document.getElementById('articleContainer').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> ${message}
                    </div>
                `;
            }

            showAlert(message, type = 'info') {
                const alertId = 'alert-' + Date.now();
                const alertHtml = `
                    <div id="${alertId}" class="alert alert-${type} alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
                        ${message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `;
                
                document.body.insertAdjacentHTML('beforeend', alertHtml);
                
                setTimeout(() => {
                    const alert = document.getElementById(alertId);
                    if (alert) {
                        alert.remove();
                    }
                }, 3000);
            }
        }

        const viewer = new ArticleViewer();
    </script>
</body>
</html>