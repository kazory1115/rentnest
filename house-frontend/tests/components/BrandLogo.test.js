import { mount } from '@vue/test-utils';
import { expect, it } from 'vitest';
import BrandLogo from '../../src/components/common/BrandLogo.vue';

it.each([
  [{}, 'wordmark', 42],
  [{ inverse: true, size: 38 }, 'wordmark-inverse', 38],
  [{ compact: true, decorative: true, size: 32 }, 'symbol', 32],
])(
  'renders the RN artwork with accessible fallback %s',
  (props, file, size) => {
    const logo = mount(BrandLogo, { props });
    const image = logo.get('img');
    expect(image.attributes('src')).toContain(`/brand/logo-${file}.png?v=`);
    expect(logo.get('source').attributes('srcset')).toContain(
      `/brand/logo-${file}.webp?v=`
    );
    expect(image.attributes('alt')).toBe(props.decorative ? '' : 'RentNest');
    expect(image.element.style.height).toBe(`${size}px`);
  }
);
