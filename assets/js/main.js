// ============================================================
// 社團資訊整合平台 — 全站腳本（重寫版）
// ============================================================

// 自動隱藏提示訊息
document.addEventListener('DOMContentLoaded', function() {
    var alerts = document.querySelectorAll('.alert');
    for (var i = 0; i < alerts.length; i++) {
        (function(alert) {
            setTimeout(function() {
                alert.style.transition = 'opacity 0.3s ease';
                alert.style.opacity = '0';
                setTimeout(function() { alert.remove(); }, 300);
            }, 5000);
        })(alerts[i]);
    }

    // 確認對話框 - 表單
    var confirmForms = document.querySelectorAll('form[data-confirm]');
    for (var i = 0; i < confirmForms.length; i++) {
        (function(form) {
            form.addEventListener('submit', function(e) {
                if (!confirm(form.getAttribute('data-confirm'))) {
                    e.preventDefault();
                }
            });
        })(confirmForms[i]);
    }

    // 確認對話框 - 按鈕/連結
    var confirmEls = document.querySelectorAll('button[data-confirm], a[data-confirm]');
    for (var i = 0; i < confirmEls.length; i++) {
        (function(el) {
            el.addEventListener('click', function(e) {
                if (!confirm(el.getAttribute('data-confirm'))) {
                    e.preventDefault();
                }
            });
        })(confirmEls[i]);
    }
});
