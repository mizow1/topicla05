class SEOToolApp {
    constructor() {
        this.currentSiteId = null;
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadSites();
    }

    bindEvents() {
        document.getElementById('siteForm').addEventListener('submit', (e) => this.handleSiteSubmit(e));
        document.getElementById('refreshSites').addEventListener('click', () => this.loadSites());
        document.getElementById('crawlPages').addEventListener('click', () => this.crawlPages());
    }

    async handleSiteSubmit(e) {
        e.preventDefault();
        
        const formData = {
            name: document.getElementById('siteName').value.trim(),
            url: document.getElementById('siteUrl').value.trim(),
            description: document.getElementById('siteDescription').value.trim()
        };

        if (!formData.name || !formData.url) {
            this.showAlert('サイト名とURLは必須です', 'danger');
            return;
        }

        try {
            const response = await fetch('api/sites.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            });

            const result = await response.json();

            if (result.status === 'success') {
                this.showAlert(result.message, 'success');
                document.getElementById('siteForm').reset();
                this.loadSites();
            } else {
                this.showAlert(result.message, 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('サイト登録中にエラーが発生しました', 'danger');
        }
    }

    async loadSites() {
        try {
            const response = await fetch('api/sites.php');
            const result = await response.json();

            if (result.status === 'success') {
                this.displaySites(result.data);
            } else {
                this.showAlert('サイトの読み込みに失敗しました', 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('サイトの読み込み中にエラーが発生しました', 'danger');
        }
    }

    displaySites(sites) {
        const sitesList = document.getElementById('sitesList');
        
        if (!sites || sites.length === 0) {
            sitesList.innerHTML = `
                <div class="text-center text-muted">
                    <i class="bi bi-info-circle"></i> サイトを登録してください
                </div>
            `;
            return;
        }

        const sitesHtml = sites.map(site => `
            <div class="card mb-2" data-site-id="${site.id}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="card-title mb-1">
                                <i class="bi bi-globe"></i> ${this.escapeHtml(site.name)}
                            </h6>
                            <p class="card-text text-muted mb-1">
                                <a href="${site.url}" target="_blank" class="text-decoration-none">
                                    ${this.escapeHtml(site.url)}
                                </a>
                            </p>
                            ${site.description ? `<p class="card-text small text-secondary">${this.escapeHtml(site.description)}</p>` : ''}
                            <div class="d-flex gap-2 mt-2">
                                <span class="badge bg-info text-dark">
                                    <i class="bi bi-file-text"></i> ${site.page_count}ページ
                                </span>
                                <span class="badge bg-success">
                                    <i class="bi bi-check-circle"></i> ${site.analyzed_count}分析済み
                                </span>
                            </div>
                        </div>
                        <div class="btn-group-vertical" role="group">
                            <button class="btn btn-primary btn-sm" onclick="app.selectSite(${site.id})">
                                <i class="bi bi-eye"></i> 表示
                            </button>
                            <button class="btn btn-outline-danger btn-sm" onclick="app.deleteSite(${site.id})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');

        sitesList.innerHTML = sitesHtml;
    }

    selectSite(siteId) {
        this.currentSiteId = siteId;
        document.getElementById('pagesCard').style.display = 'block';
        this.loadPages();
        
        document.querySelectorAll('.card[data-site-id]').forEach(card => {
            card.classList.remove('border-primary');
        });
        document.querySelector(`[data-site-id="${siteId}"]`).classList.add('border-primary');
    }

    async deleteSite(siteId) {
        if (!confirm('このサイトとすべての関連データを削除しますか？')) {
            return;
        }

        try {
            const response = await fetch(`api/sites.php?id=${siteId}`, {
                method: 'DELETE'
            });

            const result = await response.json();

            if (result.status === 'success') {
                this.showAlert(result.message, 'success');
                this.loadSites();
                if (this.currentSiteId === siteId) {
                    this.currentSiteId = null;
                    document.getElementById('pagesCard').style.display = 'none';
                }
            } else {
                this.showAlert(result.message, 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('サイト削除中にエラーが発生しました', 'danger');
        }
    }

    async crawlPages() {
        if (!this.currentSiteId) return;

        const button = document.getElementById('crawlPages');
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> 取得中...';
        button.disabled = true;

        try {
            const response = await fetch('api/crawler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ site_id: this.currentSiteId })
            });

            const result = await response.json();

            if (result.status === 'success') {
                this.showAlert(`${result.data.pages_found}ページを取得しました`, 'success');
                this.loadPages();
                this.loadSites(); // ページ数更新のため
            } else {
                this.showAlert(result.message, 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('ページ取得中にエラーが発生しました', 'danger');
        } finally {
            button.innerHTML = '<i class="bi bi-search"></i> ページ取得';
            button.disabled = false;
        }
    }

    async loadPages() {
        if (!this.currentSiteId) return;

        try {
            const response = await fetch(`api/pages.php?site_id=${this.currentSiteId}`);
            const result = await response.json();

            if (result.status === 'success') {
                this.displayPages(result.data);
            } else {
                this.showAlert('ページの読み込みに失敗しました', 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('ページの読み込み中にエラーが発生しました', 'danger');
        }
    }

    displayPages(pages) {
        const pagesList = document.getElementById('pagesList');

        if (!pages || pages.length === 0) {
            pagesList.innerHTML = `
                <div class="text-center text-muted">
                    <i class="bi bi-info-circle"></i> ページ取得ボタンをクリックしてください
                </div>
            `;
            return;
        }

        const pagesHtml = pages.map(page => `
            <div class="card mb-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <h6 class="card-title mb-1">
                                ${page.title ? this.escapeHtml(page.title) : '無題'}
                            </h6>
                            <p class="card-text text-muted small mb-2">
                                <a href="${page.url}" target="_blank" class="text-decoration-none">
                                    ${this.escapeHtml(this.truncateUrl(page.url))}
                                </a>
                            </p>
                            <div class="d-flex gap-2">
                                ${page.analyzed ? 
                                    '<span class="badge bg-success status-badge"><i class="bi bi-check-circle"></i> 分析済み</span>' :
                                    '<span class="badge bg-secondary status-badge"><i class="bi bi-clock"></i> 未分析</span>'
                                }
                            </div>
                        </div>
                        <div class="btn-group">
                            ${page.analyzed ? 
                                `<button class="btn btn-outline-primary btn-analyze" onclick="app.viewAnalysis(${page.id})">
                                    <i class="bi bi-eye"></i> 分析結果
                                </button>` :
                                `<button class="btn btn-primary btn-analyze" onclick="app.analyzePage(${page.id})">
                                    <i class="bi bi-search"></i> 解析
                                </button>`
                            }
                        </div>
                    </div>
                </div>
            </div>
        `).join('');

        pagesList.innerHTML = pagesHtml;
    }

    async analyzePage(pageId) {
        const button = event.target;
        const originalHtml = button.innerHTML;
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> 分析中...';
        button.disabled = true;

        try {
            const response = await fetch('api/analyzer.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ page_id: pageId })
            });

            const result = await response.json();

            if (result.status === 'success') {
                this.showAlert('ページの分析が完了しました', 'success');
                this.loadPages();
                this.loadSites();
            } else {
                this.showAlert(result.message, 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('分析中にエラーが発生しました', 'danger');
        } finally {
            button.innerHTML = originalHtml;
            button.disabled = false;
        }
    }

    viewAnalysis(pageId) {
        window.open(`analysis.php?page_id=${pageId}`, '_blank');
    }

    truncateUrl(url, maxLength = 50) {
        return url.length > maxLength ? url.substring(0, maxLength) + '...' : url;
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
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
        }, 5000);
    }
}

const app = new SEOToolApp();