import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import api from '../../src/api';
import { useAuthStore } from '../../src/stores/auth';

const { favorites } = vi.hoisted(() => ({
  favorites: { fetchFavorites: vi.fn(), clearFavorites: vi.fn() },
}));
vi.mock('../../src/api', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn() },
}));
vi.mock('../../src/stores/favorite', () => ({
  useFavoriteStore: () => favorites,
}));

beforeEach(() => {
  vi.resetAllMocks();
  setActivePinia(createPinia());
  vi.spyOn(console, 'error').mockImplementation(() => {});
});

describe('authentication state', () => {
  it('shares one user request across simultaneous initialization and navigation', async () => {
    localStorage.setItem('jwt_token', 'saved-token');
    let resolveUser;
    api.get.mockReturnValue(
      new Promise((resolve) => {
        resolveUser = resolve;
      })
    );
    const auth = useAuthStore();
    const startup = auth.initializeAuth();
    const navigation = auth.fetchUser();
    resolveUser({ data: { id: 1, role: 'owner' } });
    await Promise.all([startup, navigation]);
    expect(api.get).toHaveBeenCalledOnce();
  });

  it('shares the pending restoration between separate Pinia action proxies', async () => {
    localStorage.setItem('jwt_token', 'saved-token');
    let resolveUser;
    api.get.mockReturnValue(
      new Promise((resolve) => {
        resolveUser = resolve;
      })
    );
    const auth = useAuthStore();
    const startup = new Proxy(auth, {}).restoreSession();
    const navigation = new Proxy(auth, {}).restoreSession();
    resolveUser({ data: { id: 1, role: 'seeker' } });
    await expect(Promise.all([startup, navigation])).resolves.toEqual([
      'verified',
      'verified',
    ]);
    expect(api.get).toHaveBeenCalledOnce();
  });

  it('invalidates a pending restoration when another Pinia action proxy logs out', async () => {
    localStorage.setItem('jwt_token', 'saved-token');
    let resolveUser;
    api.get.mockReturnValue(
      new Promise((resolve) => {
        resolveUser = resolve;
      })
    );
    api.post.mockResolvedValue({});
    const auth = useAuthStore();
    const startup = new Proxy(auth, {}).restoreSession();
    await new Proxy(auth, {}).logout();
    resolveUser({ data: { id: 1, role: 'admin' } });
    await expect(startup).resolves.toBe('anonymous');
    expect(auth.user).toBeNull();
    expect(favorites.clearFavorites).toHaveBeenCalledOnce();
    expect(favorites.fetchFavorites).not.toHaveBeenCalled();
  });

  it.each([
    ['503', { response: { status: 503 } }],
    ['403', { response: { status: 403 } }],
    ['offline', { code: 'ERR_NETWORK' }],
    ['timeout', { code: 'ECONNABORTED' }],
  ])(
    'preserves the saved token after %s and only retries on request',
    async (_, error) => {
      localStorage.setItem('jwt_token', 'saved-token');
      api.get.mockRejectedValueOnce(error);
      const auth = useAuthStore();
      await expect(auth.restoreSession()).resolves.toBe('retryable');
      expect(auth.isAuthenticated).toBe(false);
      expect(localStorage.getItem('jwt_token')).toBe('saved-token');
      await expect(auth.restoreSession()).resolves.toBe('retryable');
      expect(api.get).toHaveBeenCalledOnce();
      api.get.mockResolvedValueOnce({ data: { id: 1, role: 'seeker' } });
      await expect(auth.restoreSession({ retry: true })).resolves.toBe(
        'verified'
      );
      expect(api.get).toHaveBeenCalledTimes(2);
    }
  );

  it('ignores a restoration response that arrives after logout', async () => {
    localStorage.setItem('jwt_token', 'saved-token');
    let resolveUser;
    let resolveLogout;
    api.get.mockReturnValue(
      new Promise((resolve) => {
        resolveUser = resolve;
      })
    );
    api.post.mockReturnValue(
      new Promise((resolve) => {
        resolveLogout = resolve;
      })
    );
    const auth = useAuthStore();
    const startup = auth.initializeAuth();
    const logout = auth.logout();
    expect(localStorage.getItem('jwt_token')).toBeNull();
    expect(api.post).toHaveBeenCalledWith('/logout', undefined, {
      headers: { Authorization: 'Bearer saved-token' },
    });
    resolveUser({ data: { id: 1, role: 'admin' } });
    await startup;
    expect(auth.isAuthenticated).toBe(false);
    expect(auth.user).toBeNull();
    expect(favorites.fetchFavorites).not.toHaveBeenCalled();
    resolveLogout();
    await logout;
  });

  it('keeps a new login when the previous restoration and logout complete', async () => {
    localStorage.setItem('jwt_token', 'old-token');
    let rejectUser;
    let resolveLogout;
    api.get.mockReturnValue(
      new Promise((_, reject) => {
        rejectUser = reject;
      })
    );
    api.post.mockReturnValueOnce(
      new Promise((resolve) => {
        resolveLogout = resolve;
      })
    );
    const newUser = { id: 2, role: 'owner' };
    api.post.mockResolvedValueOnce({
      data: { user: newUser, access_token: 'new-token' },
    });
    const auth = useAuthStore();
    const startup = auth.restoreSession();
    const logout = auth.logout();
    await auth.login('user@example.test', 'password');
    rejectUser({ response: { status: 401 } });
    resolveLogout();
    await Promise.all([startup, logout]);
    expect(auth.user).toEqual(newUser);
    expect(localStorage.getItem('jwt_token')).toBe('new-token');
    expect(auth.sessionStatus).toBe('verified');
  });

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
    const payload = {
      access_token: 'new-token',
      user: { id: 2, role: 'owner' },
    };
    api.post.mockResolvedValue({ data: payload });
    const auth = useAuthStore();
    await expect(auth.login('user@example.test', 'password')).resolves.toEqual(
      payload
    );
    expect(api.post).toHaveBeenCalledWith('/login', {
      email: 'user@example.test',
      password: 'password',
    });
    expect(auth.isLoggedIn).toBe(true);
    expect(auth.user).toEqual(payload.user);
    expect(localStorage.getItem('jwt_token')).toBe('new-token');
    expect(favorites.fetchFavorites).toHaveBeenCalledOnce();
  });

  it('submits the registration role and signs in the new user', async () => {
    api.post.mockResolvedValue({
      data: { access_token: 'registration-token', user: { role: 'seeker' } },
    });
    const auth = useAuthStore();
    await auth.register(
      'User',
      'user@example.test',
      'password',
      'password',
      'seeker'
    );
    expect(api.post).toHaveBeenCalledWith('/register', {
      name: 'User',
      email: 'user@example.test',
      password: 'password',
      password_confirmation: 'password',
      role: 'seeker',
    });
    expect(auth.isAuthenticated).toBe(true);
    expect(localStorage.getItem('jwt_token')).toBe('registration-token');
  });

  it('clears stale authentication when login fails', async () => {
    localStorage.setItem('jwt_token', 'stale-token');
    api.post.mockRejectedValue({
      response: { data: { message: 'Invalid credentials' } },
    });
    const auth = useAuthStore();
    await expect(
      auth.login('user@example.test', 'wrong-password')
    ).rejects.toBe('Invalid credentials');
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
    api.put.mockRejectedValue({
      response: { data: { message: 'Email already used' } },
    });
    await expect(auth.updateUser({ name: 'Changed' })).rejects.toBe(
      'Email already used'
    );
    expect(auth.user.name).toBe('Original');
  });

  it('updates a verified profile from the PUT response without another user query', async () => {
    const auth = useAuthStore();
    auth.$patch({
      sessionStatus: 'verified',
      user: { id: 1, name: 'Original', role: 'owner' },
    });
    const updatedProfile = { id: 1, name: 'Changed', role: 'owner' };
    api.put.mockResolvedValue({ data: { user: updatedProfile } });
    await auth.updateUser({ name: 'Changed' });
    expect(auth.user).toEqual(updatedProfile);
    expect(auth.isAuthenticated).toBe(true);
    expect(api.get).not.toHaveBeenCalled();
  });
});
