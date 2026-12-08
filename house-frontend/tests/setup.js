import { afterEach, vi } from 'vitest';
import { enableAutoUnmount } from '@vue/test-utils';

enableAutoUnmount(afterEach);

afterEach(() => {
  if (typeof localStorage !== 'undefined') localStorage.clear();
  vi.useRealTimers();
});
