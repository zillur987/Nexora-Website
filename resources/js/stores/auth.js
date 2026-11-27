
import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import api, { initializeCsrf } from '../lib/api';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const permissions = ref([]);
    const initialized = ref(false);
    const loading = ref(false);

    const isAuthenticated = computed(() => Boolean(user.value));

    async function fetchUser() {
        try {
            const { data } = await api.get('/auth/me');

            user.value = data.user;
            permissions.value = data.permissions || [];

            return user.value;
        } catch (error) {
            if ([401, 419].includes(error.response?.status)) {
                user.value = null;
                permissions.value = [];
                return null;
            }

            throw error;
        } finally {
            initialized.value = true;
        }
    }

    async function login(credentials) {
        loading.value = true;

        try {
            await initializeCsrf();

            // Uses the configured /api/v1 base URL.
            await api.post('/auth/login', credentials);

            const currentUser = await fetchUser();

            if (!currentUser) {
                throw new Error('Login succeeded, but user session was not found.');
            }

            return currentUser;
        } catch (error) {
            console.error('Login error:', error.response?.data || error);

            throw error;
        } finally {
            loading.value = false;
        }
    }

    async function logout() {
        try {
            await initializeCsrf();
            await api.post('/auth/logout');
        } finally {
            user.value = null;
            permissions.value = [];
            initialized.value = true;
        }
    }

    const can = (permission) => permissions.value.includes(permission);

    return {
        user,
        permissions,
        initialized,
        loading,
        isAuthenticated,
        fetchUser,
        login,
        logout,
        can
    };
});
