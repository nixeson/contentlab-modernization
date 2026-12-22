// js/common.js

// 1. Безопасный вывод текста (защита от XSS)
window.escapeHTML = function(str) {
  if (str === null || str === undefined) return '';
  return String(str).replace(/[&<>'"]/g, tag => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
  }[tag] || tag));
};

// 2. Всплывающие уведомления (Toast)
window.showToast = function(message, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px;';
    document.body.appendChild(container);
  }
  
  const toast = document.createElement('div');
  const bgColor = type === 'success' ? '#2ecc71' : type === 'error' ? '#e63946' : '#121216';
  const borderColor = type === 'success' ? '#27ae60' : type === 'error' ? '#c0392b' : 'rgba(255,255,255,.1)';
  
  toast.style.cssText = `
    background: ${bgColor}; color: #fff; padding: 1rem 1.5rem; border-radius: 12px;
    font-family: 'Inter', sans-serif; font-weight: 600; font-size: 0.95rem;
    box-shadow: 0 10px 30px rgba(0,0,0,.5); border: 1px solid ${borderColor};
    transform: translateY(20px); opacity: 0; transition: all 0.3s ease;
  `;
  toast.textContent = message;
  container.appendChild(toast);
  
  requestAnimationFrame(() => {
    toast.style.transform = 'translateY(0)';
    toast.style.opacity = '1';
  });
  
  setTimeout(() => {
    toast.style.transform = 'translateY(20px)';
    toast.style.opacity = '0';
    setTimeout(() => toast.remove(), 300);
  }, 3500);
};

// 3. Красивое окно подтверждения (Да/Нет)
window.showConfirm = function(message, onConfirm) {
  const overlay = document.createElement('div');
  overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.8);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;z-index:9999;opacity:0;transition:opacity 0.2s;';
  
  overlay.innerHTML = `
    <div style="background:#121216;border:1px solid rgba(255,255,255,.1);border-radius:20px;padding:2rem;width:min(400px, 90vw);color:#f0f0f5;font-family:'Inter',sans-serif;">
      <h3 style="margin-top:0;font-size:1.4rem;font-weight:900;letter-spacing:-.5px;">Подтвердите действие</h3>
      <p style="color:#86868b;margin-bottom:1.5rem;font-size:0.95rem;">${escapeHTML(message)}</p>
      <div style="display:flex;justify-content:flex-end;gap:1rem;">
        <button id="confCancel" style="padding:.6rem 1.2rem;border-radius:999px;border:1px solid rgba(255,255,255,.1);background:transparent;color:#f0f0f5;cursor:pointer;font-family:inherit;font-weight:600;">Отмена</button>
        <button id="confOk" style="padding:.6rem 1.2rem;border-radius:999px;border:none;background:#e63946;color:#fff;cursor:pointer;font-family:inherit;font-weight:600;">Да, продолжить</button>
      </div>
    </div>
  `;
  
  document.body.appendChild(overlay);
  requestAnimationFrame(() => overlay.style.opacity = '1');
  
  overlay.querySelector('#confCancel').onclick = () => {
    overlay.style.opacity = '0';
    setTimeout(() => overlay.remove(), 200);
  };
  overlay.querySelector('#confOk').onclick = () => {
    overlay.style.opacity = '0';
    setTimeout(() => overlay.remove(), 200);
    if (onConfirm) onConfirm();
  };
};