<template>
  <form
    class="home-search rn-interactive"
    aria-label="搜尋房源"
    novalidate
    @submit.prevent="submit"
  >
    <fieldset class="transactions">
      <legend class="sr-only">交易類型</legend>
      <label
        v-for="(transaction, slug) in transactions"
        :key="slug"
        class="transaction"
      >
        <input
          type="radio"
          name="home-transaction"
          :value="slug"
          :checked="draft.slug === slug"
          @change="changeTransaction(slug)"
        />
        <span>{{ transaction.label }}</span>
      </label>
    </fieldset>

    <div class="search-fields">
      <div class="search-field">
        <label for="home-city">地區</label>
        <select id="home-city" v-model="draft.city">
          <option value="">不限縣市</option>
          <option
            v-for="city in taiwanLocations"
            :key="city.name"
            :value="city.name"
          >
            {{ city.name }}
          </option>
        </select>
      </div>

      <fieldset class="search-field budget">
        <legend class="sr-only">
          {{ transaction.label }}預算（{{ transaction.unit }}）
        </legend>
        <div aria-hidden="true">
          {{ transaction.label }}預算
          <span class="budget-unit">{{ transaction.unit }}</span>
        </div>
        <div class="budget-inputs" @input="malformedPrice = false">
          <input
            v-model="draft.min"
            type="number"
            min="0"
            step="any"
            inputmode="decimal"
            placeholder="最低"
            aria-label="最低預算"
            :aria-invalid="hasPriceError || undefined"
            :aria-describedby="hasPriceError ? 'home-budget-error' : undefined"
          />
          <span aria-hidden="true">–</span>
          <input
            v-model="draft.max"
            type="number"
            min="0"
            step="any"
            inputmode="decimal"
            placeholder="最高"
            aria-label="最高預算"
            :aria-invalid="hasPriceError || undefined"
            :aria-describedby="hasPriceError ? 'home-budget-error' : undefined"
          />
        </div>
      </fieldset>

      <button class="search-submit rn-primary" type="submit">
        <i class="fas fa-search" aria-hidden="true"></i>搜尋房源
      </button>
    </div>
    <p
      v-if="hasPriceError"
      id="home-budget-error"
      class="price-error"
      role="alert"
    >
      {{ priceError }}
    </p>

    <div
      v-if="draft.city || budgetLabel"
      class="conditions"
      aria-label="已選條件"
    >
      <button
        v-if="draft.city"
        type="button"
        class="condition"
        :aria-label="`移除地區 ${draft.city}`"
        @click="draft.city = ''"
      >
        {{ draft.city }} <span aria-hidden="true">×</span>
      </button>
      <button
        v-if="budgetLabel"
        type="button"
        class="condition"
        aria-label="移除預算"
        @click="clearBudget"
      >
        {{ budgetLabel }} <span aria-hidden="true">×</span>
      </button>
      <button type="button" class="clear" @click="clearConditions">
        清除條件
      </button>
    </div>
  </form>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { taiwanLocations } from '../utils/taiwan-locations';

const transactions = {
  rent: { label: '租屋', unit: '元／月', multiplier: 1 },
  buy: { label: '買屋', unit: '萬元', multiplier: 10000 },
  transfer: { label: '頂讓', unit: '萬元', multiplier: 10000 },
};
const emit = defineEmits(['search']);
const saved = window.history.state?.homeSearch;
const draft = reactive({ slug: 'rent', city: '', min: '', max: '', ...saved });
const attempted = ref(false);
const malformedPrice = ref(false);
const transaction = computed(() => transactions[draft.slug]);
const format = new Intl.NumberFormat('zh-TW');

const priceError = computed(() => {
  const { min, max } = draft;
  if (
    malformedPrice.value ||
    [min, max].some(
      (price) =>
        price !== '' &&
        (!Number.isSafeInteger(
          Math.round(price * transaction.value.multiplier * 100)
        ) ||
          price < 0)
    )
  )
    return '請輸入有效的預算金額。';
  if (min !== '' && max !== '' && min > max)
    return '最低預算須小於或等於最高預算。';
  return '';
});
const hasPriceError = computed(
  () => attempted.value && Boolean(priceError.value)
);
const budgetLabel = computed(() => {
  const { min, max } = draft;
  const { unit } = transaction.value;
  if (min !== '' && max !== '')
    return `${format.format(min)}–${format.format(max)} ${unit}`;
  if (min !== '') return `${format.format(min)} ${unit}以上`;
  if (max !== '') return `${format.format(max)} ${unit}以下`;
  return '';
});

function clearBudget() {
  draft.min = '';
  draft.max = '';
  attempted.value = false;
  malformedPrice.value = false;
}

function changeTransaction(slug) {
  draft.slug = slug;
  clearBudget();
}

function clearConditions() {
  draft.city = '';
  clearBudget();
}

function submit(event) {
  attempted.value = true;
  const invalid = event.currentTarget.querySelector('input:invalid');
  malformedPrice.value = Boolean(invalid);
  if (priceError.value) {
    (
      invalid ?? event.currentTarget.querySelector('[aria-label="最低預算"]')
    )?.focus();
    return;
  }

  const { slug, city, min, max } = draft;
  const { multiplier } = transaction.value;
  window.history.replaceState(
    { ...window.history.state, homeSearch: { slug, city, min, max } },
    ''
  );
  emit('search', slug, {
    cities: city ? [city] : [],
    min_price:
      min === '' ? undefined : Math.round(min * multiplier * 100) / 100,
    max_price:
      max === '' ? undefined : Math.round(max * multiplier * 100) / 100,
  });
}
</script>

<style scoped>
.home-search {
  padding: 0 1.25rem 1.25rem;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 1.1rem;
  box-shadow: 0 16px 38px #2e193013;
}
.transactions {
  display: flex;
  gap: 0.4rem;
  margin: 0 0 1rem;
  border-bottom: 1px solid var(--color-border);
}
.transaction {
  position: relative;
  cursor: pointer;
}
.transaction input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
}
.transaction span {
  display: block;
  padding: 0.85rem 1.25rem 0.72rem;
  border-bottom: 3px solid transparent;
  color: var(--color-text-muted);
  font-weight: 700;
}
.transaction input:checked + span {
  border-color: var(--color-accent);
  color: var(--color-primary-hover);
}
.transaction input:focus-visible + span {
  outline: 2px solid var(--color-focus);
  outline-offset: -3px;
  border-radius: 0.4rem;
}
.search-fields {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) auto;
  gap: 0.75rem;
}
.search-field {
  display: flex;
  flex-direction: column;
  justify-content: center;
  min-width: 0;
  padding: 0.55rem 0.75rem;
  border: 1px solid var(--color-control-border);
  border-radius: 0.65rem;
  color: var(--color-text);
  font-size: 0.75rem;
  font-weight: 700;
}
.search-field:focus-within {
  border-color: var(--color-focus);
  box-shadow: 0 0 0 1px var(--color-focus);
}
.search-field select,
.budget-inputs input {
  background: var(--color-surface);
  color: var(--color-text);
  font-size: 0.875rem;
  font-weight: 500;
  line-height: 1.5;
  min-width: 0;
}
.search-field select {
  width: 100%;
}
.budget-unit {
  color: var(--color-text-muted);
  font-weight: 500;
  white-space: nowrap;
}
.budget-inputs {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
  align-items: center;
  gap: 0.35rem;
}
.budget-inputs input {
  width: 100%;
  appearance: textfield;
}
.budget-inputs input::-webkit-inner-spin-button,
.budget-inputs input::-webkit-outer-spin-button {
  appearance: none;
}
.budget:has([aria-invalid='true']) {
  border-color: var(--color-error);
}
.search-submit {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.55rem;
  min-height: 2.85rem;
  padding: 0.65rem 1.2rem;
  border-radius: 0.65rem;
  font-size: 0.95rem;
  font-weight: 700;
}
.price-error {
  margin-top: 0.55rem;
  color: var(--color-error);
  font-size: 0.825rem;
}
.conditions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.45rem 0.6rem;
  margin-top: 0.85rem;
  font-size: 0.8rem;
}
.condition {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  border-radius: 1.5rem;
  padding: 0.35rem 0.65rem;
  background: var(--color-primary-soft);
  color: var(--color-primary-hover);
}
.condition:hover {
  background: #eadcf4;
}
.clear {
  color: var(--color-text-muted);
  text-decoration: underline;
  text-underline-offset: 2px;
}

@media (max-width: 639px) {
  .home-search {
    padding: 0 0.75rem 0.75rem;
  }
  .transactions {
    margin-bottom: 0.7rem;
  }
  .transaction {
    flex: 1;
    text-align: center;
  }
  .transaction span {
    padding-inline: 0.45rem;
  }
  .search-fields {
    grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
    gap: 0.55rem;
  }
  .search-field {
    padding-inline: 0.55rem;
  }
  .search-submit {
    grid-column: 1 / -1;
  }
}
</style>
