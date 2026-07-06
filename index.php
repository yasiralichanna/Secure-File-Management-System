<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Secure File Management System - Upload, manage and share files with token-based access control">
    <title>SecureVault - File Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- Header -->
<header class="header">
    <div class="logo">🔒</div>
    <h1>SecureVault</h1>
    <div class="stats">
        <div class="stat"><div class="stat-val" id="totalFiles">0</div><div class="stat-lbl">Files</div></div>
        <div class="stat"><div class="stat-val" id="totalDownloads">0</div><div class="stat-lbl">Downloads</div></div>
        <div class="stat"><div class="stat-val" id="totalSize">0 B</div><div class="stat-lbl">Storage</div></div>
    </div>
</header>

<div class="container">
    <!-- Upload Zone -->
    <div class="dropzone" id="dropzone">
        <span class="icon">📁</span>
        <h3>Drop files here or click to browse</h3>
        <p>PDF, Images, Documents • Max 10MB per file • Bulk upload supported</p>
        <input type="file" id="fileInput" multiple accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx,.txt,.csv">
    </div>
    <div class="upload-options" id="uploadControls" style="display:none">
        <label>Expiry: </label>
        <input type="datetime-local" id="expiryInput">
        <button class="btn btn-primary" id="uploadBtn" onclick="performUpload(event)">⬆ Upload Files</button>
    </div>
    <div class="progress-bar" id="progressBar"><div class="fill" id="progressFill"></div></div>

    <!-- File Table -->
    <div class="table-wrap">
        <div class="table-header">
            <h2>📂 Managed Files</h2>
            <input type="text" class="search-box" id="searchBox" placeholder="🔍 Search files...">
        </div>
        <table>
            <thead>
                <tr>
                    <th>File</th>
                    <th>Size</th>
                    <th>Downloads</th>
                    <th>Status</th>
                    <th>Secure Link</th>
                    <th>Uploaded</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="fileList"></tbody>
        </table>
        <div class="empty-state" id="emptyState">
            <div class="icon">📭</div>
            <p>No files uploaded yet. Drop some files above to get started.</p>
        </div>
    </div>
</div>

<!-- Expiry Modal -->
<div class="modal-overlay" id="expiryModal">
    <div class="modal">
        <h3>⏰ Set Expiration</h3>
        <input type="datetime-local" id="modalExpiry">
        <input type="hidden" id="modalFileId">
        <div class="modal-actions">
            <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
            <button class="btn btn-danger btn-sm" onclick="clearExpiry()">Remove Expiry</button>
            <button class="btn btn-primary" onclick="saveExpiry()">Save</button>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<script>
const dropzone = document.getElementById('dropzone');
const fileInput = document.getElementById('fileInput');
const uploadBtn = document.getElementById('uploadBtn');
const fileList = document.getElementById('fileList');
const searchBox = document.getElementById('searchBox');
const progressBar = document.getElementById('progressBar');
const progressFill = document.getElementById('progressFill');
const emptyState = document.getElementById('emptyState');

let selectedFiles = [];

// === Drag & Drop ===
dropzone.addEventListener('click', () => fileInput.click());
dropzone.addEventListener('dragover', e => { e.preventDefault(); dropzone.classList.add('dragover'); });
dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
dropzone.addEventListener('drop', e => {
    e.preventDefault();
    dropzone.classList.remove('dragover');
    handleFiles(e.dataTransfer.files);
});
fileInput.addEventListener('change', () => handleFiles(fileInput.files));

function handleFiles(files) {
    if (!files.length) return;
    selectedFiles = Array.from(files);
    document.getElementById('uploadControls').style.display = 'flex';
    uploadBtn.textContent = `⬆ Upload ${selectedFiles.length} file(s)`;
}

// === Upload ===
window.performUpload = async function(event) {
    if (event) { event.preventDefault(); event.stopPropagation(); }
    if (!selectedFiles.length) return;
    
    const fd = new FormData();
    fd.append('action', 'upload');
    selectedFiles.forEach(f => fd.append('files[]', f));
    const expiry = document.getElementById('expiryInput').value;
    if (expiry) fd.append('expiry', expiry);

    uploadBtn.disabled = true;
    uploadBtn.textContent = 'Uploading...';
    progressBar.classList.add('active');
    progressFill.style.width = '50%'; // Fake progress for fetch

    try {
        const res = await fetch('api.php', {
            method: 'POST',
            body: fd
        });
        
        if (!res.ok) {
            throw new Error('Server returned ' + res.status);
        }
        
        const data = await res.json();
        if (data.error) throw new Error(data.error);
        
        const ok = data.results.filter(r => r.success).length;
        const fail = data.results.filter(r => r.error).length;
        const errors = data.results.filter(r => r.error).map(r => r.error).join(', ');
        
        toast(ok ? `${ok} file(s) uploaded${fail ? `, ${fail} failed` : ''}` : `Upload failed: ${errors}`, ok ? 'success' : 'error');
        resetUpload();
        loadFiles();
    } catch (e) { 
        alert('JavaScript Error during upload: ' + e.message);
        toast('Upload error', 'error'); 
        resetUpload(); 
    }
};

function resetUpload() {
    selectedFiles = [];
    fileInput.value = '';
    document.getElementById('uploadControls').style.display = 'none';
    uploadBtn.disabled = false;
    setTimeout(() => { progressBar.classList.remove('active'); progressFill.style.width = '0%'; }, 500);
}

// === Load Files ===
async function loadFiles() {
    const fd = new FormData();
    fd.append('action', 'list');
    const res = await fetch('api.php', { method: 'POST', body: fd });
    const data = await res.json();
    renderFiles(data.files);
    updateStats(data.files);
}

function renderFiles(files) {
    const q = searchBox.value.toLowerCase();
    const filtered = q ? files.filter(f => f.original_name.toLowerCase().includes(q)) : files;

    if (!filtered.length) {
        fileList.innerHTML = '';
        emptyState.style.display = 'block';
        return;
    }
    emptyState.style.display = 'none';

    fileList.innerHTML = filtered.map(f => {
        const ext = f.original_name.split('.').pop().toLowerCase();
        const iconClass = ['pdf'].includes(ext) ? 'pdf' : ['jpg','jpeg','png','gif','webp'].includes(ext) ? 'img' : ['doc','docx','xls','xlsx'].includes(ext) ? 'doc' : 'other';
        const icons = { pdf: '📄', img: '🖼️', doc: '📝', other: '📎' };
        const link = `download.php?token=${f.token}`;
        const date = new Date(f.created_at).toLocaleDateString();

        return `<tr>
            <td><div class="file-name"><div class="file-icon ${iconClass}">${icons[iconClass]}</div><span>${esc(f.original_name)}</span></div></td>
            <td>${f.size_fmt}</td>
            <td>${f.downloads}</td>
            <td><span class="badge ${f.expired ? 'badge-expired' : 'badge-active'}">${f.expired ? 'Expired' : (f.expires_at ? 'Active' : 'Permanent')}</span></td>
            <td><span class="token-link" title="Click to copy" onclick="copyLink('${link}')">${f.token.substring(0,12)}…</span></td>
            <td>${date}</td>
            <td class="actions">
                <a href="${link}" class="btn btn-ghost btn-sm" ${f.expired ? 'style="pointer-events:none;opacity:0.4"' : ''}>⬇</a>
                <button class="btn btn-ghost btn-sm" onclick="openExpiry(${f.id},'${f.expires_at||''}')">⏰</button>
                <button class="btn btn-danger btn-sm" onclick="deleteFile(${f.id})">✕</button>
            </td>
        </tr>`;
    }).join('');
}

function updateStats(files) {
    document.getElementById('totalFiles').textContent = files.length;
    document.getElementById('totalDownloads').textContent = files.reduce((s, f) => s + f.downloads, 0);
    const total = files.reduce((s, f) => s + f.size, 0);
    const u = ['B','KB','MB','GB']; let i = 0; let t = total;
    while (t >= 1024 && i < 3) { t /= 1024; i++; }
    document.getElementById('totalSize').textContent = t.toFixed(1) + ' ' + u[i];
}

// === Actions ===
async function deleteFile(id) {
    if (!confirm('Delete this file permanently?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    await fetch('api.php', { method: 'POST', body: fd });
    toast('File deleted', 'success');
    loadFiles();
}

function copyLink(path) {
    const url = window.location.origin + window.location.pathname.replace('index.php', '') + path;
    navigator.clipboard.writeText(url);
    toast('Secure link copied!', 'success');
}

function openExpiry(id, current) {
    document.getElementById('modalFileId').value = id;
    document.getElementById('modalExpiry').value = current ? current.replace(' ', 'T') : '';
    document.getElementById('expiryModal').classList.add('active');
}
function closeModal() { document.getElementById('expiryModal').classList.remove('active'); }

async function saveExpiry() {
    const fd = new FormData();
    fd.append('action', 'set_expiry');
    fd.append('id', document.getElementById('modalFileId').value);
    fd.append('expires_at', document.getElementById('modalExpiry').value);
    await fetch('api.php', { method: 'POST', body: fd });
    closeModal();
    toast('Expiry updated', 'success');
    loadFiles();
}

async function clearExpiry() {
    const fd = new FormData();
    fd.append('action', 'set_expiry');
    fd.append('id', document.getElementById('modalFileId').value);
    fd.append('expires_at', '');
    await fetch('api.php', { method: 'POST', body: fd });
    closeModal();
    toast('Expiry removed', 'success');
    loadFiles();
}

// === Utilities ===
function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

function toast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast ' + type + ' show';
    setTimeout(() => t.classList.remove('show'), 3000);
}

searchBox.addEventListener('input', loadFiles);

// Init
loadFiles();
</script>
</body>
</html>
