import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import api from '../../src/api';
import { useAuthStore } from '../../src/stores/auth';

const { favorites } = vi.hoisted(() => ({
  favorites: { fetchFavorites: vi.fn(), clearFavorites: vi.fn() },
}));
vi.mock('../../src/api', () => ({ default: { get: vi.fn(), post: vi.fn(), put: vi.fn() } }));
vi.mock('../../src/stores/favorite', () => ({ useFavoriteStore: () => favorites }));

beforeEach(() => {
  vi.resetAllMocks();
  setActivePinia(createPinia());
  vi.spyOn(console, 'error').mockImplementation(() => {});
});

describe('authentication state', () => {
  it('finishes initialization without a token or an API request', async () => {
    const auth = useAuthStore();
    await auth.initializeAuth();
    expect(auth.isAuthReady).toBe(true);
    expect(auth.isAuthenticated).toBe(false);
    expect(api.get).not.toHaveBeenCalled();
  });

  it('restores a saved token and loads the user and favorites', async () => {
    localStorage.setItem('jwt_token', 'saved-token');
    const user = { id: 1, role: 'admin' };
    api.get.mockResolvedValue({ data: user });
    const auth = useAuthStore();
    await auth.initializeAuth();
    expect(api.get).toHaveBeenCalledWith('/user');
    expect(auth.user).toEqual(user);
    expect(auth.isAdmin).toBe(true);
    expect(auth.isAuthReady).toBe(true);
    expect(favorites.fetchFavorites).toHaveBeenCalledOnce();
  });

  it('removes an expired token and completes initialization', async () => {
    localStorage.setItem('jwt_token', 'expired-token');
    api.get.mockRejectedValue({ response: { status: 401 } });
    const auth = useAuthStore();
    await auth.initializeAuth();
    expect(auth.isAuthReady).toBe(true);
    expect(auth.isAuthenticated).toBe(false);
    expect(auth.user).toBeNull();
    expect(localStorage.getItem('jwt_token')).toBeNull();
    expect(favorites.clearFavorites).toHaveBeenCalledOnce();
  });

  it('persists the login token and refreshes favorites', async () => {
    const payload = { access_token: 'new-token', user: { id: 2, role: 'owner' } };
    api.post.mockResolvedValue({ data: payload });
    const auth = useAuthStore();
    await expect(auth.login('user@example.test', 'password')).resolves.toEqual(payload);
    expect(api.post).toHaveBeenCalledWith('/login', { email: 'user@example.test', password: 'password' });
    expect(auth.isLoggedIn).toBe(true);
    expect(auth.user).toEqual(payload.user);
    expect(localStorage.getItem('jwt_token')).toBe('new-token');
    expect(favorites.fetchFavorites).toHaveBeenCalledOnce();
  });

  it('submits the registration role and signs in the new user', async () => {
    api.post.mockResolvedValue({ data: { access_token: 'registration-token', user: { role: 'seeker' } } });
    const auth = useAuthStore();
    await auth.register('User', 'user@example.test', 'password', 'password', 'seeker');
    expect(api.post).toHaveBeenCalledWith('/register', {
      name: 'User', email: 'user@example.test', password: 'password', password_confirmation: 'password', role: 'seeker',
    });
    expect(auth.isAuthenticated).toBe(true);
    expect(localStorage.getItem('jwt_token')).toBe('registration-token');
  });

  it('clears stale authentication when login fails', async () => {
    localStorage.setItem('jwt_token', 'stale-token');
    api.post.mockRejectedValue({ response: { data: { message: 'Invalid credentials' } } });
    const auth = useAuthStore();
    await expect(auth.login('user@example.test', 'wrong-password')).rejects.toBe('Invalid credentials');
    expect(auth.token).toBeNull();
    expect(auth.isAuthenticated).toBe(false);
    expect(localStorage.getItem('jwt_token')).toBeNull();
  });

  it('logs out locally even when the server is unreachable', async () => {
    localStorage.setItem('jwt_token', 'saved-token');
    api.post.mockRejectedValue(new Error('Network unavailable'));
    const auth = useAuthStore();
    await auth.logout();
    expect(auth.token).toBeNull();
    expect(auth.user).toBeNull();
    expect(auth.isLoggedIn).toBe(false);
    expect(favorites.clearFavorites).toHaveBeenCalledOnce();
  });

  it('keeps the existing profile when an update fails', async () => {
    const auth = useAuthStore();
    auth.user = { name: 'Original' };
    api.put.mockRejectedValue({ response: { data: { message: 'Email already used' } } });
    await expect(auth.updateUser({ name: 'Changed' })).rejects.toBe('Email already used');
    expect(auth.user.name).toBe('Original');
  });
});
