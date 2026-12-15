import { beforeEach, expect, it, vi } from 'vitest';
import { createPinia } from 'pinia';
import { flushPromises, mount } from '@vue/test-utils';
import PropertyFilter from '../src/components/PropertyFilter.vue';
import Pagination from '../src/components/Pagination.vue';
import LoginView from '../src/views/auth/LoginView.vue';
import { useAttributeStore } from '../src/stores/attributes';
import { useAuthStore } from '../src/stores/auth';

vi.mock('vue-router', () => ({
  useRouter: () => ({}),
  useRoute: () => ({ query: {} }),
}));

let pinia;
beforeEach(() => {
  pinia = createPinia();
});

it('moves keyboard focus into the filter and restores it when Escape closes the dialog', async () => {
  useAttributeStore(pinia).hasLoaded = true;
  const filter = mount(PropertyFilter, {
    attachTo: document.body,
    global: { plugins: [pinia], stubs: { Slider: true } },
  });
  const trigger = filter.get('button[aria-haspopup="dialog"]');
  await trigger.trigger('click');
  await flushPromises();
  const dialog = filter.get('[role="dialog"]');
  expect(dialog.attributes('aria-modal')).toBe('true');
  expect(document.activeElement).toBe(
    dialog.get('[aria-label="關閉篩選"]').element
  );
  await dialog.trigger('keydown', { key: 'Escape' });
  await flushPromises();
  expect(filter.find('[role="dialog"]').exists()).toBe(false);
  expect(document.activeElement).toBe(trigger.element);
});

it('identifies the current page and preserves disabled navigation', async () => {
  const pager = mount(Pagination, { props: { currentPage: 1, lastPage: 4 } });
  expect(pager.get('[aria-current="page"]').text()).toBe('1');
  expect(pager.get('[aria-label="上一頁"]').element.disabled).toBe(true);
  await pager.get('[aria-label="下一頁"]').trigger('click');
  expect(pager.emitted('goToPage')).toEqual([[2]]);
  await pager.setProps({ currentPage: 4 });
  expect(pager.get('[aria-current="page"]').text()).toBe('4');
  expect(pager.get('[aria-label="下一頁"]').element.disabled).toBe(true);
});

it('labels the pending login and returns an inline error after a failed submission', async () => {
  let rejectLogin;
  const login = vi.spyOn(useAuthStore(pinia), 'login').mockImplementation(
    () =>
      new Promise((resolve, reject) => {
        rejectLogin = reject;
      })
  );
  const view = mount(LoginView, {
    global: { plugins: [pinia], stubs: { RouterLink: true } },
  });
  await view.get('#email').setValue('someone@example.test');
  await view.get('#password').setValue('sample-password');
  await view.get('form').trigger('submit');
  expect(view.get('[type="submit"]').text()).toBe('登入中…');
  expect(view.get('[type="submit"]').element.disabled).toBe(true);
  await view.get('form').trigger('submit');
  expect(login).toHaveBeenCalledTimes(1);

  rejectLogin(new Error('帳號或密碼錯誤'));
  await flushPromises();
  expect(view.get('[role="alert"]').text()).toContain('帳號或密碼錯誤');
  expect(view.get('[type="submit"]').text()).toBe('登入');
  expect(view.get('[type="submit"]').element.disabled).toBe(false);
});
