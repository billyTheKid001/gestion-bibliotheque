// ================================================================
//  BIBLIOTHÈQUE — app.js
//  Tout le JS : navigation, appels API, rendu HTML
// ================================================================

const API = 'api.php';

// ── État global ─────────────────────────────────────────────────
let session = { loggedIn: false, nom: '', id: null };
let livreEnCours = null; // livre sélectionné pour l'emprunt

// ── Navigation ──────────────────────────────────────────────────
function showPage(name) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('page-' + name).classList.add('active');

    if (name === 'catalogue') chargerCatalogue();
    if (name === 'emprunts')  chargerEmprunts();
}

// ── Toast ────────────────────────────────────────────────────────
function toast(msg, duree = 3000) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), duree);
}

// ── Fetch helper ─────────────────────────────────────────────────
async function api(action, method = 'GET', body = null, params = '') {
    const url = `${API}?action=${action}${params}`;
    const opts = { method, headers: { 'Content-Type': 'application/json' } };
    if (body) opts.body = JSON.stringify(body);
    const res  = await fetch(url, opts);
    return res.json();
}

// ── Session ──────────────────────────────────────────────────────
async function checkSession() {
    const res = await api('session');
    if (res.success && res.data.loggedIn) {
        session = { loggedIn: true, nom: res.data.nom, id: res.data.id };
        updateNavbar();
    }
}

function updateNavbar() {
    const loggedIn = session.loggedIn;
    document.getElementById('btn-login').style.display    = loggedIn ? 'none'  : '';
    document.getElementById('btn-logout').style.display   = loggedIn ? ''      : 'none';
    document.getElementById('nav-user').style.display     = loggedIn ? 'flex'  : 'none';
    document.getElementById('link-emprunts').style.display= loggedIn ? ''      : 'none';

    if (loggedIn) {
        document.getElementById('nav-nom').textContent = session.nom;
        document.getElementById('nav-avatar').textContent = session.nom.charAt(0).toUpperCase();
    }
}

// ── Catalogue ────────────────────────────────────────────────────
async function chargerCatalogue(q = '') {
    const grid = document.getElementById('books-grid');
    grid.innerHTML = '<div class="loading">Chargement du catalogue...</div>';

    const params = q ? `&q=${encodeURIComponent(q)}` : '';
    const res = await api('catalogue', 'GET', null, params);

    if (!res.success) { grid.innerHTML = '<p>Erreur de chargement.</p>'; return; }

    const livres = res.data;
    document.getElementById('hero-count').textContent =
        livres.length + ' ouvrage' + (livres.length > 1 ? 's' : '');

    if (livres.length === 0) {
        grid.innerHTML = `
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <h3>Aucun livre trouvé</h3>
                <p>Essayez un autre mot-clé.</p>
            </div>`;
        return;
    }

    grid.innerHTML = livres.map((l, i) => `
        <div class="book-card ${!l.disponible ? 'indispo' : ''}" style="animation-delay:${i * 0.04}s">
            <div class="book-spine"></div>
            <div class="book-tag">${escHtml(l.genre || 'Général')}</div>
            <div class="book-body">
                <div class="book-title">${escHtml(l.titre)}</div>
                <div class="book-author">✍️ ${escHtml(l.auteur)}</div>
                ${l.annee_publication ? `<div class="book-year">📅 ${l.annee_publication}</div>` : ''}
            </div>
            <div class="book-footer">
                <span class="badge ${l.disponible ? 'badge-ok' : 'badge-ko'}">
                    ${l.disponible ? '✅ Disponible' : '❌ Emprunté'}
                </span>
                ${l.disponible && session.loggedIn
                    ? `<button class="btn btn-primary btn-sm" onclick="confirmerEmprunt(${l.id_livre}, '${escHtml(l.titre)}', '${escHtml(l.auteur)}', '${escHtml(l.genre || '')}')">Emprunter</button>`
                    : l.disponible
                    ? `<button class="btn btn-outline btn-sm" onclick="showPage('login')">Se connecter</button>`
                    : ''}
            </div>
        </div>
    `).join('');
}

function rechercher() {
    const q = document.getElementById('search-input').value.trim();
    document.getElementById('btn-clear').style.display = q ? '' : 'none';
    chargerCatalogue(q);
}

function clearSearch() {
    document.getElementById('search-input').value = '';
    document.getElementById('btn-clear').style.display = 'none';
    chargerCatalogue();
}

// Recherche en live (Enter)
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('search-input').addEventListener('keydown', e => {
        if (e.key === 'Enter') rechercher();
    });
});

// ── Login ─────────────────────────────────────────────────────────
async function login() {
    const email = document.getElementById('login-email').value.trim();
    const mdp   = document.getElementById('login-mdp').value;
    const errDiv = document.getElementById('login-error');
    errDiv.style.display = 'none';

    if (!email || !mdp) {
        errDiv.textContent = '⚠️ Veuillez remplir tous les champs.';
        errDiv.style.display = 'flex';
        return;
    }

    const res = await api('login', 'POST', { email, mot_de_passe: mdp });

    if (res.success) {
        session = { loggedIn: true, nom: res.data.nom, id: res.data.id };
        updateNavbar();
        document.getElementById('login-email').value = '';
        document.getElementById('login-mdp').value   = '';
        toast('✅ Bienvenue, ' + res.data.nom + ' !');
        showPage('catalogue');
    } else {
        errDiv.textContent = '⚠️ ' + res.error;
        errDiv.style.display = 'flex';
    }
}

function togglePwd() {
    const input = document.getElementById('login-mdp');
    const btn   = document.querySelector('.toggle-pwd');
    input.type  = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? '👁️' : '🙈';
}

// ── Logout ───────────────────────────────────────────────────────
async function logout() {
    await api('logout');
    session = { loggedIn: false, nom: '', id: null };
    updateNavbar();
    toast('👋 Déconnexion réussie.');
    showPage('catalogue');
}

// ── Emprunter ────────────────────────────────────────────────────
function confirmerEmprunt(id, titre, auteur, genre) {
    livreEnCours = { id, titre, auteur, genre };
    const box = document.getElementById('confirm-box');
    box.innerHTML = `
        <div class="confirm-icon">📖</div>
        <h2>Confirmer l'emprunt</h2>
        <div class="confirm-details">
            <div><strong>Titre :</strong> ${escHtml(titre)}</div>
            <div><strong>Auteur :</strong> ${escHtml(auteur)}</div>
            ${genre ? `<div><strong>Genre :</strong> ${escHtml(genre)}</div>` : ''}
            <div><strong>Durée :</strong> 14 jours</div>
        </div>
        <p>Confirmez-vous cet emprunt ?</p>
        <div class="confirm-actions">
            <button class="btn btn-primary" onclick="validerEmprunt()">✅ Confirmer</button>
            <button class="btn btn-outline" onclick="showPage('catalogue')">Annuler</button>
        </div>
    `;
    showPage('emprunter');
}

async function validerEmprunt() {
    if (!livreEnCours) return;
    const res = await api('emprunter', 'POST', { id_livre: livreEnCours.id });

    const box = document.getElementById('confirm-box');
    if (res.success) {
        box.innerHTML = `
            <div class="confirm-icon">🎉</div>
            <h2>Emprunt confirmé !</h2>
            <p>${escHtml(res.data.message)}</p>
            <div class="confirm-actions">
                <button class="btn btn-primary" onclick="showPage('emprunts')">Voir mes emprunts</button>
                <button class="btn btn-outline" onclick="showPage('catalogue')">Continuer</button>
            </div>
        `;
        livreEnCours = null;
    } else {
        box.innerHTML = `
            <div class="confirm-icon">⚠️</div>
            <h2>Erreur</h2>
            <p>${escHtml(res.error)}</p>
            <div class="confirm-actions">
                <button class="btn btn-outline" onclick="showPage('catalogue')">Retour au catalogue</button>
            </div>
        `;
    }
}

// ── Mes emprunts ─────────────────────────────────────────────────
async function chargerEmprunts() {
    if (!session.loggedIn) { showPage('login'); return; }

    const container = document.getElementById('emprunts-list');
    container.innerHTML = '<div class="loading">Chargement...</div>';

    const res = await api('mes_emprunts');
    if (!res.success) { container.innerHTML = '<p>Erreur de chargement.</p>'; return; }

    const emprunts = res.data;
    document.getElementById('emprunts-sub').textContent =
        emprunts.length + ' emprunt' + (emprunts.length > 1 ? 's' : '') + ' en cours';

    if (emprunts.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <div class="empty-icon">🎉</div>
                <h3>Aucun emprunt en cours</h3>
                <p>Parcourez le catalogue pour emprunter un livre.</p>
                <br>
                <button class="btn btn-primary" onclick="showPage('catalogue')">Voir le catalogue</button>
            </div>`;
        return;
    }

    container.innerHTML = `<div class="emprunts-list">` +
        emprunts.map((e, i) => {
            const j = parseInt(e.jours_restants);
            const retard = j < 0;
            const urgent = !retard && j <= 3;
            let badgeClass = 'badge-ok', badgeText = `✅ ${j}j restants`;
            if (retard) { badgeClass = 'badge-retard'; badgeText = `⚠️ ${Math.abs(j)}j de retard`; }
            else if (urgent) { badgeClass = 'badge-urgent'; badgeText = `⏰ ${j}j restant${j > 1 ? 's' : ''}`; }

            return `
            <div class="emprunt-card ${retard ? 'retard' : urgent ? 'urgent' : ''}" style="animation-delay:${i*0.06}s">
                <div class="emprunt-icon">📗</div>
                <div class="emprunt-body">
                    <div class="emprunt-titre">${escHtml(e.titre)}</div>
                    <div class="emprunt-auteur">✍️ ${escHtml(e.auteur)}</div>
                    <div class="emprunt-dates">
                        <span>📅 Emprunté le ${escHtml(e.date_emprunt)}</span>
                        <span>🔔 Retour le ${escHtml(e.date_retour_prevue)}</span>
                    </div>
                </div>
                <div class="emprunt-badge">
                    <span class="badge ${badgeClass}">${badgeText}</span>
                </div>
            </div>`;
        }).join('') + '</div>';
}

// ── Utilitaire XSS ───────────────────────────────────────────────
function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str || '';
    return d.innerHTML;
}

// ── Init ─────────────────────────────────────────────────────────
(async () => {
    await checkSession();
    showPage('catalogue');
})();
