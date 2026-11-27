// js/api.js - Unified Client API & Auth Manager for CampusPass IBI Kosgoro 1957

(function (window) {
    'use strict';

    // Auto-detect base API URL (supports local PHP server, Apache subfolder, & Cloud HTTPS domains)
    // Priority: 1) Same origin/path as current page, 2) currentScript src, 3) fallback localhost:8000
    let API_BASE;
    if (window.location.protocol === 'file:') {
        // Dibuka langsung sebagai file — arahkan ke PHP built-in server lokal
        API_BASE = 'http://localhost:8000/api';
    } else {
        // Deteksi dari URL halaman saat ini (paling reliable)
        const loc = window.location;
        const pathParts = loc.pathname.split('/');
        // Cari apakah ada subfolder (misal /etiketing/) sebelum /pages/ atau /index.html
        const pagesIdx = pathParts.indexOf('pages');
        if (pagesIdx > 0) {
            // Berada di dalam /pages/xxx/xxx.html — naik ke root project
            const baseParts = pathParts.slice(0, pagesIdx);
            API_BASE = loc.origin + baseParts.join('/') + '/api';
        } else {
            // Berada di root (index.html) atau subfolder pertama
            const lastPart = pathParts[pathParts.length - 1];
            const basePath = lastPart.includes('.') 
                ? pathParts.slice(0, -1).join('/') 
                : pathParts.join('/').replace(/\/$/, '');
            API_BASE = loc.origin + basePath + '/api';
        }
    }

    const TOKEN_KEY = 'campuspass_jwt_token_v1';
    const USER_KEY = 'campuspass_user_v1';

    // Notification Toast Helper
    function showToast(message, type = 'info') {
        const existing = document.getElementById('cp-global-toast');
        if (existing) existing.remove();

        const palette = {
            success: 'bg-emerald-600 text-white border-emerald-700',
            error: 'bg-rose-600 text-white border-rose-700',
            info: 'bg-slate-900 text-white border-slate-800',
            warning: 'bg-amber-600 text-white border-amber-700'
        };

        const toast = document.createElement('div');
        toast.id = 'cp-global-toast';
        toast.className = `fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl border shadow-xl text-xs sm:text-sm font-semibold max-w-sm sm:max-w-md animate-fade-up ${palette[type] || palette.info}`;
        toast.innerText = message;
        document.body.appendChild(toast);

        setTimeout(() => {
            if (toast) toast.remove();
        }, 3800);
    }

    // Core HTTP Fetcher with Automatic JWT Injection
    async function request(endpoint, options = {}) {
        const url = `${API_BASE}${endpoint}`;
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            ...(options.headers || {})
        };

        const token = localStorage.getItem(TOKEN_KEY);
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }

        try {
            const res = await fetch(url, {
                ...options,
                headers
            });

            const data = await res.json().catch(() => null);

            if (!res.ok) {
                // If 401 Unauthorized, session has expired
                if (res.status === 401 && !endpoint.includes('/auth/login')) {
                    localStorage.removeItem(TOKEN_KEY);
                    localStorage.removeItem(USER_KEY);
                    showToast("Sesi Anda telah kedaluwarsa. Silakan login kembali.", "error");
                    setTimeout(() => {
                        window.location.href = window.location.pathname.includes('/pages/') ? '../../index.html' : 'index.html';
                    }, 1200);
                }
                const errorMsg = data?.message || `Terjadi kesalahan (Kode: ${res.status})`;
                const err = new Error(errorMsg);
                err.status = res.status;
                err.data = data;
                throw err;
            }

            return data;
        } catch (err) {
            if (err.name === 'TypeError' && err.message.includes('fetch')) {
                const connError = new Error("Gagal tersambung ke backend PHP. Pastikan server lokal 'php -S localhost:8000' sedang berjalan.");
                connError.status = 503;
                throw connError;
            }
            throw err;
        }
    }

    // API Client Definition
    const api = {
        baseUrl: API_BASE,
        showToast,

        // --- AUTHENTICATION & SESSION ---
        auth: {
            getToken() {
                return localStorage.getItem(TOKEN_KEY);
            },
            getUser() {
                try {
                    return JSON.parse(localStorage.getItem(USER_KEY)) || null;
                } catch {
                    return null;
                }
            },
            setSession(token, user) {
                localStorage.setItem(TOKEN_KEY, token);
                localStorage.setItem(USER_KEY, JSON.stringify(user));
            },
            logout(redirectUrl = null) {
                localStorage.removeItem(TOKEN_KEY);
                localStorage.removeItem(USER_KEY);
                showToast("Anda telah keluar dari sesi.", "info");
                setTimeout(() => {
                    const fallback = window.location.pathname.includes('/pages/') ? '../../index.html' : 'index.html';
                    window.location.href = redirectUrl || fallback;
                }, 600);
            },
            requireRole(allowedRoles = [], fallbackLogin = null) {
                const user = api.auth.getUser();
                const token = api.auth.getToken();
                const loginPath = fallbackLogin || (window.location.pathname.includes('/pages/') ? '../../index.html' : 'index.html');

                if (!token || !user) {
                    window.location.href = loginPath;
                    return null;
                }

                const roles = Array.isArray(allowedRoles) ? allowedRoles : [allowedRoles];
                if (roles.length > 0 && !roles.includes(user.role)) {
                    alert(`Akses dilarang. Halaman ini khusus untuk role [${roles.join(', ')}]. Akun Anda adalah [${user.role}].`);
                    window.location.href = loginPath;
                    return null;
                }

                return user;
            },
            async login(emailOrNim, password) {
                const res = await request('/auth/login', {
                    method: 'POST',
                    body: JSON.stringify({ email_or_nim: emailOrNim, password })
                });
                if (res.success && res.data) {
                    api.auth.setSession(res.data.token, res.data.user);
                }
                return res;
            },
            async register(payload) {
                const res = await request('/auth/register', {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
                if (res.success && res.data) {
                    api.auth.setSession(res.data.token, res.data.user);
                }
                return res;
            }
        },

        // --- EVENTS MANAGEMENT ---
        events: {
            async getAll(category = '', search = '') {
                const params = new URLSearchParams();
                if (category && category !== 'ALL') params.append('category', category);
                if (search) params.append('q', search);
                const query = params.toString() ? `?${params.toString()}` : '';
                return await request(`/events${query}`);
            },
            async getById(id) {
                return await request(`/events/${id}`);
            },
            async create(data) {
                return await request('/events', {
                    method: 'POST',
                    body: JSON.stringify(data)
                });
            },
            async updateStatus(id, newStatus) {
                return await request(`/events/${id}/status`, {
                    method: 'PATCH',
                    body: JSON.stringify({ status: newStatus })
                });
            }
        },

        // --- TICKETS & REGISTRATION (BR-01 s/d BR-04) ---
        tickets: {
            async claim(eventId, categoryTier = 'Reguler Mahasiswa') {
                return await request(`/events/${eventId}/register`, {
                    method: 'POST',
                    body: JSON.stringify({ category_tier: categoryTier })
                });
            },
            async getMyTickets() {
                return await request('/user/tickets');
            },
            async cancel(ticketId) {
                return await request(`/tickets/${ticketId}/cancel`, {
                    method: 'POST'
                });
            }
        },

        // --- GATE CHECK-IN & PANITIA (BR-05 s/d BR-07) ---
        gate: {
            async getAssignedEvents() {
                return await request('/gate/events');
            },
            async getAttendances(eventId) {
                return await request(`/gate/events/${eventId}/attendances`);
            },
            async checkin(ticketCode, eventId, gateName = 'Gate Utama') {
                return await request('/gate/checkin', {
                    method: 'POST',
                    body: JSON.stringify({
                        ticket_code: ticketCode,
                        event_id: Number(eventId),
                        gate_name: gateName
                    })
                });
            }
        },

        // --- ADMIN DIRECTORY & AUDIT ---
        admin: {
            async getOverview() {
                return await request('/admin/overview');
            }
        }
    };

    window.CampusAPI = api;
    window.showToast = showToast;

})(window);

