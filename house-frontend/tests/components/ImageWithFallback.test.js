import { expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import ImageWithFallback from '../../src/components/common/ImageWithFallback.vue';

it('renders the supplied source and accessible alternative text', () => {
  const wrapper = mount(ImageWithFallback, {
    props: { src: '/storage/photo.jpg', alt: '房屋客廳' },
  });
  expect(wrapper.attributes('src')).toBe('/storage/photo.jpg');
  expect(wrapper.attributes('alt')).toBe('房屋客廳');
});

it('uses a root-relative placeholder after an image error', async () => {
  const wrapper = mount(ImageWithFallback, { props: { src: '/missing.jpg' } });
  await wrapper.trigger('error');
  expect(wrapper.attributes('src')).toBe('/placeholder.svg');
});

it('loads a changed source after the previous image failed', async () => {
  const wrapper = mount(ImageWithFallback, { props: { src: '/missing.jpg' } });
  await wrapper.trigger('error');
  await wrapper.setProps({ src: '/storage/new.jpg' });
  expect(wrapper.attributes('src')).toBe('/storage/new.jpg');
});
