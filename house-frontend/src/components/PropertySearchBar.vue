<template>
  <form
    class="property-search rn-interactive"
    aria-label="搜尋房源"
    novalidate
    @submit.prevent="submit"
    ref="form"
  >
    <fieldset class="transactions">
      <legend class="sr-only">交易類型</legend>
      <label
        v-for="(transaction, slug) in choices"
        :key="slug"
        class="transaction"
      >
        <input
          type="radio"
          name="property-transaction"
          :value="slug"
          :checked="category === slug"
          @change="changeCategory(slug)"
        />
        <span>{{ transaction.label }}</span>
      </label>
    </fieldset>

    <div class="search-fields">
      <div class="search-field region">
        <span>地區</span><slot name="region" />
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
            v-model="min"
            type="number"
            min="0"
            step="any"
            inputmode="decimal"
            placeholder="下限"
            aria-label="最低預算"
            :aria-invalid="hasPriceError || undefined"
            :aria-describedby="
              hasPriceError ? 'property-budget-error' : undefined
            "
          />
          <span aria-hidden="true">–</span>
          <input
            v-model="max"
            type="number"
            min="0"
            step="any"
            inputmode="decimal"
            placeholder="上限"
            aria-label="最高預算"
            :aria-invalid="hasPriceError || undefined"
            :aria-describedby="
              hasPriceError ? 'property-budget-error' : undefined
            "
          />
        </div>
      </fieldset>

      <slot name="advanced" />
      <button class="search-submit rn-primary" type="submit">
        <i class="fas fa-search" aria-hidden="true"></i>搜尋房源
      </button>
    </div>
    <p
      v-if="hasPriceError"
      id="property-budget-error"
      class="price-error"
      role="alert"
    >
      {{ priceError }}
    </p>

    <div
      v-if="!editing && (locationLabel || budgetLabel || count)"
      class="conditions"
      aria-label="已選條件"
    >
      <button
        v-if="locationLabel"
        type="button"
        class="condition"
        :aria-label="`移除地區 ${locationLabel}`"
        @click="emit('clear-location')"
      >
        {{ locationLabel }} <span aria-hidden="true">×</span>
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
      <slot name="conditions" />
      <button type="button" class="clear" @click="clearConditions">
        全部清除
      </button>
    </div>
  </form>
</template>

<script setup>
import { computed, ref, toRef } from 'vue';
import {
  budgetError,
  budgetUnit,
  transactions,
  useBudgetInputs,
} from '../utils/searchBudget';

const props = defineProps({
  category: String,
  locationLabel: String,
  count: Number,
  editing: Boolean,
  home: Boolean,
});
const emit = defineEmits(['search', 'category', 'clear-location', 'clear']);
const range = defineModel('range', { type: Array, required: true });
const [min, max] = useBudgetInputs(range, toRef(props, 'category'));
const choices = computed(() =>
  props.home ? transactions : { '': { label: '全部' }, ...transactions }
);
const transaction = computed(() => budgetUnit(props.category));
const form = ref(null);
const attempted = ref(false);
const malformedPrice = ref(false);
const priceError = computed(() =>
  malformedPrice.value ? '請輸入有效的預算金額。' : budgetError(range.value)
);
const hasPriceError = computed(
  () => attempted.value && Boolean(priceError.value)
);
const format = new Intl.NumberFormat('zh-TW', { maximumFractionDigits: 6 });
const budgetLabel = computed(() => {
  const { unit } = transaction.value;
  const low = min.value === '' ? '' : format.format(min.value);
  const high = max.value === '' ? '' : format.format(max.value);
  if (low && high) return low + '–' + high + ' ' + unit;
  if (low) return low + ' ' + unit + '以上';
  return high ? high + ' ' + unit + '以下' : '';
});
function clearBudget() {
  range.value = [0, null];
  attempted.value = malformedPrice.value = false;
}
function changeCategory(slug) {
  clearBudget();
  emit('category', slug);
}
function clearConditions() {
  clearBudget();
  emit('clear');
}
function submit() {
  attempted.value = true;
  const invalid = form.value.querySelector('.budget-inputs input:invalid');
  malformedPrice.value = Boolean(invalid);
  if (priceError.value) {
    (invalid ?? form.value.querySelector('[aria-label="最低預算"]'))?.focus();
    return;
  }
  emit('search');
}
</script>

<style scoped>
.property-search {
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
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) auto auto;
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
.region :deep(button[aria-expanded]),
.budget-inputs input {
  background: var(--color-surface);
  color: var(--color-text);
  font-size: 0.875rem;
  font-weight: 500;
  line-height: 1.5;
  min-width: 0;
}
.region :deep(button[aria-expanded]) {
  width: 100%;
  padding: 0;
  border: 0;
  box-shadow: none;
}
.region :deep(.location-options) {
  width: max(100%, 19rem);
  max-width: calc(100vw - 5rem);
  left: -0.6rem;
  font-size: 0.875rem;
  font-weight: 400;
}
.region :deep(button[aria-expanded]:focus-visible),
.budget-inputs input:focus-visible {
  outline: none;
}
.budget-inputs input:focus-visible {
  border-bottom: 2px solid var(--color-focus);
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
.condition,
:slotted(.condition) {
  max-width: 100%;
  overflow-wrap: anywhere;
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  border-radius: 1.5rem;
  padding: 0.35rem 0.65rem;
  background: var(--color-primary-soft);
  color: var(--color-primary-hover);
}
.condition:hover,
:slotted(.condition:hover) {
  background: #eadcf4;
}
.clear {
  color: var(--color-text-muted);
  text-decoration: underline;
  text-underline-offset: 2px;
}

@media (max-width: 780px) {
  .property-search {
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
    padding-inline: 0.1rem;
  }
  .search-fields {
    grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
    gap: 0.55rem;
  }
  .search-field {
    padding-inline: 0.55rem;
  }
  .search-submit {
    padding-inline: 0.45rem;
    grid-column: 2;
  }
}
</style>
