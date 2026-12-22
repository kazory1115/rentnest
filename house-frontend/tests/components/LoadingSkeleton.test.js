import { expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import LoadingSkeleton from '../../src/components/common/LoadingSkeleton.vue';
import LoadError from '../../src/components/common/LoadError.vue';

it.each([
  'cards',
  'listing',
  'home',
  'table',
  'detail',
  'profile',
  'form',
  'navigation',
  'map',
])(
  'renders an accessible %s loading state without interactive placeholders',
  (variant) => {
    const wrapper = mount(LoadingSkeleton, {
      props: { variant, label: '資料載入中' },
    });
    expect(wrapper.attributes('role')).toBe('status');
    expect(wrapper.attributes('aria-busy')).toBe('true');
    expect(wrapper.attributes('aria-label')).toBe('資料載入中');
    expect(wrapper.find('[aria-hidden="true"]').exists()).toBe(true);
    expect(wrapper.findAll('button, input, a')).toHaveLength(0);
  }
);

it('offers a retry after failure instead of continuing to announce loading', async () => {
  const wrapper = mount(LoadError, { props: { message: '資料載入失敗' } });
  expect(wrapper.attributes('role')).toBe('alert');
  expect(wrapper.text()).toContain('資料載入失敗');
  expect(wrapper.find('[aria-busy]').exists()).toBe(false);
  await wrapper.get('button').trigger('click');
  expect(wrapper.emitted('retry')).toHaveLength(1);
});
