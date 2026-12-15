import { computed } from 'vue';

export const transactions = {
  rent: { label: '租屋', unit: '元／月', multiplier: 1 },
  buy: { label: '買屋', unit: '萬元', multiplier: 10000 },
  transfer: { label: '頂讓', unit: '萬元', multiplier: 10000 },
};

export function budgetUnit(slug) {
  return transactions[slug] ?? { label: '價格', unit: '元', multiplier: 1 };
}

export function budgetError([min, max]) {
  if (
    [min, max].some(
      (value) =>
        value != null &&
        (value < 0 || !Number.isSafeInteger(Math.round(value * 100)))
    )
  )
    return '請輸入有效的預算金額。';
  if (max != null && min > max) return '最低預算須小於或等於最高預算。';
  return '';
}

// The draft and API always use dollars. Only the input controls display 萬元.
export function useBudgetInputs(range, slug) {
  const bound = (index) =>
    computed({
      get() {
        const value = range.value[index];
        return value == null || (!index && !value)
          ? ''
          : value / budgetUnit(slug.value).multiplier;
      },
      set(value) {
        const next = [...range.value];
        next[index] =
          value === ''
            ? index
              ? null
              : 0
            : Math.round(
                Number(value) * budgetUnit(slug.value).multiplier * 100
              ) / 100;
        range.value = next;
      },
    });
  return [bound(0), bound(1)];
}
