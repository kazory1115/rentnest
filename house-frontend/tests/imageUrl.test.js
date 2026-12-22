import { expect, it } from 'vitest';
import { useImageUrl } from '../src/composables/useImageUrl';

it.each([null, undefined, ''])(
  'uses the placeholder for a missing image (%s)',
  (path) => {
    expect(useImageUrl().getFullImageUrl(path)).toBe('/placeholder.svg');
  }
);

it.each(['http://images.test/photo.jpg', 'https://images.test/photo.jpg'])(
  'preserves an absolute image URL (%s)',
  (path) => {
    expect(useImageUrl().getFullImageUrl(path)).toBe(path);
  }
);

it('prefixes a relative path with the configured storage address', () => {
  expect(useImageUrl().getFullImageUrl('properties/photo.jpg')).toBe(
    'http://api.test/storage/properties/photo.jpg'
  );
});
