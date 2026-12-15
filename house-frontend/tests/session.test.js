import { beforeEach, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import App from '../src/App.vue';
import router from '../src/router';
import api from '../src/api';
import { useAuthStore } from '../src/stores/auth';

const { profileMounted } = vi.hoisted(() => ({ profileMounted: vi.fn() }));
vi.mock('../src/api', () => ({ default: { get: vi.fn(), post: vi.fn() } }));
vi.mock('../src/stores/favorite', () => ({
  useFavoriteStore: () => ({
    fetchFavorites: vi.fn(),
    clearFavorites: vi.fn(),
  }),
}));
vi.mock('../src/views/public/HomeView.vue', () => ({
  default: { template: '<p>Public home</p>' },
}));
vi.mock('../src/views/shared/UserProfileView.vue', () => ({
  default: {
    mounted: profileMounted,
    template: '<p>Private profile</p>',
  },
}));
vi.mock('../src/views/owner/UserDashboardView.vue', () => ({
  default: { template: '<p>Owner dashboard</p>' },
}));
vi.mock('../src/views/admin/PropertyManagementView.vue', () => ({
  default: { template: '<p>Admin dashboard</p>' },
}));

let pinia;
beforeEach(async () => {
  vi.resetAllMocks();
  pinia = createPinia();
  setActivePinia(pinia);
  await router.push('/');
});

function mountApp() {
  return mount(App, {
    global: { plugins: [pinia, router], stubs: { Header: true, Footer: true } },
  });
}

it('keeps protected content unmounted during a failed restore and retries on the same URL', async () => {
  localStorage.setItem('jwt_token', 'saved-token');
  let rejectRestore;
  api.get.mockReturnValueOnce(
    new Promise((_, reject) => {
      rejectRestore = reject;
    })
  );
  const auth = useAuthStore();
  const startup = auth.restoreSession();
  const wrapper = mountApp();
  const navigation = router.push('/profile?tab=contact#info');
  await flushPromises();
  expect(api.get).toHaveBeenCalledOnce();
  expect(profileMounted).not.toHaveBeenCalled();

  rejectRestore({ response: { status: 503 } });
  await Promise.all([navigation, startup]);
  expect(router.currentRoute.value.fullPath).toBe('/profile?tab=contact#info');
  expect(wrapper.get('[role="alert"]').text()).toContain(
    '目前無法驗證登入狀態'
  );
  expect(profileMounted).not.toHaveBeenCalled();

  api.get.mockResolvedValueOnce({ data: { id: 1, role: 'seeker' } });
  await wrapper.get('[role="alert"] button').trigger('click');
  await flushPromises();
  expect(router.currentRoute.value.fullPath).toBe('/profile?tab=contact#info');
  expect(wrapper.text()).toContain('Private profile');
  expect(profileMounted).toHaveBeenCalledOnce();
  expect(api.get).toHaveBeenCalledTimes(2);
});

it('redirects to Login when the retry returns 401 and preserves the requested page', async () => {
  localStorage.setItem('jwt_token', 'saved-token');
  api.get
    .mockRejectedValueOnce({ code: 'ERR_NETWORK' })
    .mockRejectedValueOnce({ response: { status: 401 } });
  const wrapper = mountApp();
  await router.push('/profile?tab=contact');
  await wrapper.get('[role="alert"] button').trigger('click');
  await vi.dynamicImportSettled();
  await flushPromises();
  expect(router.currentRoute.value.name).toBe('Login');
  expect(router.currentRoute.value.query.redirect).toBe('/profile?tab=contact');
  expect(localStorage.getItem('jwt_token')).toBeNull();
  expect(profileMounted).not.toHaveBeenCalled();

  api.post.mockResolvedValueOnce({
    data: { access_token: 'new-token', user: { id: 1, role: 'seeker' } },
  });
  await wrapper.get('#email').setValue('user@example.test');
  await wrapper.get('#password').setValue('password');
  await wrapper.get('form').trigger('submit');
  await flushPromises();
  expect(router.currentRoute.value.fullPath).toBe('/profile?tab=contact');
  expect(wrapper.text()).toContain('Private profile');
});

it.each([
  [null, '/admin', 'Login'],
  ['seeker', '/admin', 'Home'],
  ['owner', '/admin', 'Home'],
  ['admin', '/admin', 'AdminPropertyManagement'],
  ['seeker', '/dashboard', 'Home'],
  ['owner', '/dashboard', 'UserDashboard'],
  ['admin', '/dashboard', 'UserDashboard'],
])('applies role %s to %s', async (role, path, target) => {
  if (role) {
    localStorage.setItem('jwt_token', 'saved-token');
    api.get.mockResolvedValueOnce({ data: { id: 1, role } });
  }
  await router.push(path);
  expect(router.currentRoute.value.name).toBe(target);
});
