<template>
  <form class="home-search" aria-label="搜尋房源" novalidate @submit.prevent="submit">
    <fieldset class="transactions">
      <legend class="sr-only">交易類型</legend>
      <label v-for="(transaction, slug) in transactions" :key="slug" class="transaction">
        <input type="radio" name="home-transaction" :value="slug" :checked="draft.slug === slug" @change="changeTransaction(slug)" />
        <span>{{ transaction.label }}</span>
      </label>
    </fieldset>

    <div class="search-fields">
      <div class="search-field">
        <label for="home-city">地區</label>
        <select id="home-city" v-model="draft.city">
          <option value="">不限縣市</option>
          <option v-for="city in taiwanLocations" :key="city.name" :value="city.name">{{ city.name }}</option>
        </select>
      </div>

      <fieldset class="search-field budget">
        <legend class="sr-only">{{ transaction.label }}預算（{{ transaction.unit }}）</legend>
        <div aria-hidden="true">{{ transaction.label }}預算 <span class="budget-unit">{{ transaction.unit }}</span></div>
        <div class="budget-inputs" @input="malformedPrice = false">
          <input v-model="draft.min" type="number" min="0" step="any" inputmode="decimal" placeholder="最低" aria-label="最低預算" :aria-invalid="hasPriceError || undefined" :aria-describedby="hasPriceError ? 'home-budget-error' : undefined" />
          <span aria-hidden="true">–</span>
          <input v-model="draft.max" type="number" min="0" step="any" inputmode="decimal" placeholder="最高" aria-label="最高預算" :aria-invalid="hasPriceError || undefined" :aria-describedby="hasPriceError ? 'home-budget-error' : undefined" />
        </div>
      </fieldset>

      <button class="search-submit" type="submit"><i class="fas fa-search" aria-hidden="true"></i>搜尋房源</button>
    </div>
    <p v-if="hasPriceError" id="home-budget-error" class="price-error" role="alert">{{ priceError }}</p>

    <div v-if="draft.city || budgetLabel" class="conditions" aria-label="已選條件">
      <button v-if="draft.city" type="button" class="condition" :aria-label="`移除地區 ${draft.city}`" @click="draft.city = ''">{{ draft.city }} <span aria-hidden="true">×</span></button>
      <button v-if="budgetLabel" type="button" class="condition" aria-label="移除預算" @click="clearBudget">{{ budgetLabel }} <span aria-hidden="true">×</span></button>
      <button type="button" class="clear" @click="clearConditions">清除條件</button>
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
  if (malformedPrice.value || [min, max].some((price) => price !== '' && (
    !Number.isSafeInteger(Math.round(price * transaction.value.multiplier * 100)) || price < 0
  ))) return '請輸入有效的預算金額。';
  if (min !== '' && max !== '' && min > max) return '最低預算須小於或等於最高預算。';
  return '';
});
const hasPriceError = computed(() => attempted.value && Boolean(priceError.value));
const budgetLabel = computed(() => {
  const { min, max } = draft;
  const { unit } = transaction.value;
  if (min !== '' && max !== '') return `${format.format(min)}–${format.format(max)} ${unit}`;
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
    (invalid ?? event.currentTarget.querySelector('[aria-label="最低預算"]'))?.focus();
    return;
  }

  const { slug, city, min, max } = draft;
  const { multiplier } = transaction.value;
  window.history.replaceState({ ...window.history.state, homeSearch: { slug, city, min, max } }, '');
  emit('search', slug, {
    cities: city ? [city] : [],
    min_price: min === '' ? undefined : Math.round(min * multiplier * 100) / 100,
    max_price: max === '' ? undefined : Math.round(max * multiplier * 100) / 100,
  });
}
</script>

<style scoped>
.home-search { padding: 0 1.25rem 1.25rem; background: #fff; border: 1px solid #e5ddeb; border-radius: 1.1rem; box-shadow: 0 16px 38px #2e193013; }
.transactions { display: flex; gap: .4rem; margin: 0 0 1rem; border-bottom: 1px solid #ebe5ee; }
.transaction { position: relative; cursor: pointer; }
.transaction input { position: absolute; width: 1px; height: 1px; opacity: 0; }
.transaction span { display: block; padding: .85rem 1.25rem .72rem; border-bottom: 3px solid transparent; color: #63586e; font-weight: 700; }
.transaction input:checked + span { border-color: #c69237; color: #4f2576; }
.transaction input:focus-visible + span { outline: 2px solid #6f3993; outline-offset: -3px; border-radius: .4rem; }
.search-fields { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) auto; gap: .75rem; }
.search-field { display: flex; flex-direction: column; justify-content: center; min-width: 0; padding: .55rem .75rem; border: 1px solid #ddd4e5; border-radius: .65rem; color: #43364c; font-size: .75rem; font-weight: 700; }
.search-field:focus-within { border-color: #6f3993; box-shadow: 0 0 0 1px #6f3993; }
.search-field select, .budget-inputs input { background: #fff; color: #2f193f; font-size: .875rem; font-weight: 500; line-height: 1.5; min-width: 0; }
.search-field select { width: 100%; }
.budget-unit { color: #6d5f78; font-weight: 500; white-space: nowrap; }
.budget-inputs { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: .35rem; }
.budget-inputs input { width: 100%; appearance: textfield; }
.budget-inputs input::-webkit-inner-spin-button, .budget-inputs input::-webkit-outer-spin-button { appearance: none; }
.budget:has([aria-invalid="true"]) { border-color: #a5253f; }
.search-submit { display: flex; align-items: center; justify-content: center; gap: .55rem; min-height: 2.85rem; padding: .65rem 1.2rem; border-radius: .65rem; background: #522578; color: #fff; font-size: .95rem; font-weight: 700; }
.search-submit:hover { background: #3c1859; }
.price-error { margin-top: .55rem; color: #9a2540; font-size: .825rem; }
.conditions { display: flex; align-items: center; flex-wrap: wrap; gap: .45rem .6rem; margin-top: .85rem; font-size: .8rem; }
.condition { display: inline-flex; align-items: center; gap: .45rem; border-radius: 1.5rem; padding: .35rem .65rem; background: #f2eaf7; color: #4f2576; }
.condition:hover { background: #eadcf4; }
.clear { color: #62516e; text-decoration: underline; text-underline-offset: 2px; }

@media (max-width: 639px) {
  .home-search { padding: 0 .75rem .75rem; }
  .transactions { margin-bottom: .7rem; }
  .transaction { flex: 1; text-align: center; }
  .transaction span { padding-inline: .45rem; }
  .search-fields { grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr); gap: .55rem; }
  .search-field { padding-inline: .55rem; }
  .search-submit { grid-column: 1 / -1; }
}
</style>
