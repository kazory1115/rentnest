import { beforeEach, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import Pagination from '../../src/components/Pagination.vue';

beforeEach(() => {
  vi.useFakeTimers();
});

it('hides pagination when there is only one page', () => {
  const wrapper = mount(Pagination, { props: { currentPage: 1, lastPage: 1 } });
  expect(wrapper.find('nav').exists()).toBe(false);
});

it('disables previous navigation at the first page', async () => {
  const wrapper = mount(Pagination, { props: { currentPage: 1, lastPage: 3 } });
  expect(wrapper.get('[data-page="prev"]').element.disabled).toBe(true);
  await wrapper.get('[data-page="prev"]').trigger('click');
  expect(wrapper.emitted('goToPage')).toBeUndefined();
  await wrapper.get('[data-page="next"]').trigger('click');
  expect(wrapper.emitted('goToPage')).toEqual([[2]]);
});

it('disables next navigation at the last page', async () => {
  const wrapper = mount(Pagination, { props: { currentPage: 3, lastPage: 3 } });
  expect(wrapper.get('[data-page="next"]').element.disabled).toBe(true);
  await wrapper.get('[data-page="next"]').trigger('click');
  await wrapper.get('[data-page="3"]').trigger('click');
  expect(wrapper.emitted('goToPage')).toBeUndefined();
});

it('keeps both boundary pages visible and emits the selected page', async () => {
  const wrapper = mount(Pagination, {
    props: { currentPage: 10, lastPage: 20 },
  });
  expect(wrapper.find('[data-page="1"]').exists()).toBe(true);
  expect(wrapper.find('[data-page="20"]').exists()).toBe(true);
  expect(wrapper.text()).toContain('...');
  await wrapper.get('[data-page="11"]').trigger('click');
  expect(wrapper.emitted('goToPage')).toEqual([[11]]);
});
