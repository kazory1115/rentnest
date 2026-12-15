import { expect, it, vi } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import api from '../src/api';
import UserForm from '../src/components/UserForm.vue';
import CheckboxGroup from '../src/components/CheckboxGroup.vue';

vi.mock('vue-router', () => ({
  useRouter: () => ({}),
  useRoute: () => ({ params: {} }),
}));
vi.mock('../src/api', () => ({ default: { post: vi.fn() } }));
vi.mock('../src/stores/notification', () => ({
  useNotificationStore: () => ({ showToastMessage: vi.fn() }),
}));

it('identifies server-rejected fields with an inline message in the admin user form', async () => {
  vi.spyOn(console, 'error').mockImplementation(() => {});
  api.post.mockRejectedValue({
    response: { data: { errors: { email: ['此 Email 已使用。'] } } },
  });
  const view = mount(UserForm);
  expect(view.get('#role').element.value).toBe('seeker');
  expect(view.get('#password').element.required).toBe(true);
  await view.get('#password').setValue('test-only-password');
  await view.get('#name').setValue('展示使用者');
  await view.get('#email').setValue('used@example.test');
  await view.get('form').trigger('submit');
  await flushPromises();
  expect(view.get('#email').attributes('aria-invalid')).toBe('true');
  expect(view.get('#email').attributes('aria-describedby')).toBe(
    'user-form-errors'
  );
  expect(view.get('[role="alert"]').text()).toContain('此 Email 已使用。');
  expect(view.get('[type="submit"]').element.disabled).toBe(false);
});

it('keeps property-option checkboxes focusable and emits the selection', async () => {
  const view = mount(CheckboxGroup, {
    attachTo: document.body,
    props: {
      title: '設備',
      icon: 'fas fa-check',
      items: [{ id: 31, name: '冷氣' }],
      modelValue: [],
    },
  });
  const option = view.get('input[type="checkbox"]');
  expect(option.classes()).not.toContain('hidden');
  option.element.focus();
  expect(document.activeElement).toBe(option.element);
  await option.setValue(true);
  expect(view.emitted('update:modelValue')).toEqual([[[31]]]);
});
