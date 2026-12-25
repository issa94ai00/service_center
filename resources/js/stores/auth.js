import { defineStore } from 'pinia';
import { authApi } from '../services/api';
import { forgetReads } from '../services/offline/readCache';
import { setOutboxUser } from '../services/offline/outbox';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        loading: false,
        initialized: false,
    }),

    getters: {
        isAuthenticated: (state) => Boolean(state.user),
        permissions: (state) => {
            if (!state.user) return [];
            return state.user.roles.flatMap((role) => role.permissions.map((p) => p.slug));
        },
        roles: (state) => (state.user ? state.user.roles.map((r) => r.slug) : []),
        isMaster: (state) => (state.user ? state.user.roles.some((r) => r.slug === 'master') : false),
    },

    actions: {
        async fetchUser() {
            try {
                const { user } = await authApi.me();
                this.user = user;
            } catch {
                this.user = null;
            } finally {
                setOutboxUser(this.user?.id);
                this.initialized = true;
            }
        },

        async login(credentials) {
            this.loading = true;
            try {
                const { user } = await authApi.login(credentials);
                // The offline copy of the last user's screens is not this user's to see.
                await forgetReads();
                this.user = user;
                setOutboxUser(user?.id);
                this.initialized = true;
            } finally {
                this.loading = false;
            }
        },

        async logout() {
            try {
                await authApi.logout();
            } finally {
                // Unsent entries stay on the device and go out at this user's next sign-in.
                await forgetReads();
                setOutboxUser(null);
                this.user = null;
                this.initialized = true;
            }
        },

        /** Replace the cached user after a profile save, without a round trip. */
        setUser(user) {
            if (user) this.user = user;
        },

        hasRole(slug) {
            return this.roles.includes(slug);
        },

        hasPermission(slug) {
            if (this.roles.includes('master')) return true;
            return this.permissions.includes(slug);
        },
    },
});