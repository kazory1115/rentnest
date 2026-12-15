import { taiwanLocations } from './taiwan-locations';

const categoryRoutes = { rent: 'Rentals', buy: 'Sales', transfer: 'Transfers' };
const strings = [
  'keyword',
  'move_in_date',
  'lease_type',
  'gender_requirement',
  'area_range',
];
const integers = [
  'type_id',
  'bedrooms',
  'bathrooms',
  'construction_year_min',
  'construction_year_max',
  'floor_min',
  'floor_max',
];
const numbers = ['min_price', 'max_price'];
const locations = ['cities', 'districts'];
const ids = [
  'amenities',
  'furniture',
  'features',
  'living_conveniences',
  'transportation_options',
  'identity_requirement_ids',
];
export const districtSearchKey = (city, name) => `${city}/${name}`;
const districts = taiwanLocations.flatMap((city) =>
  city.districts.map(({ name }) => ({
    city: city.name,
    name,
    key: districtSearchKey(city.name, name),
  }))
);

const first = (value) => (Array.isArray(value) ? value[0] : value);
const list = (value) => [
  ...new Set(
    (Array.isArray(value) ? value : [value]).filter(
      (item) => item != null && item !== ''
    )
  ),
];
const number = (value) => {
  const item = first(value);
  if (item == null || item === '' || !/^-?\d+(?:\.\d+)?$/.test(String(item)))
    return undefined;
  const parsed = Number(item);
  return Number.isFinite(parsed) ? parsed : undefined;
};
const positiveInteger = (value) => {
  const parsed = number(value);
  return Number.isSafeInteger(parsed) && parsed > 0 ? parsed : undefined;
};

function normalizeFilters(input) {
  const output = {};
  for (const key of strings) {
    const value = first(input[key]);
    if (typeof value === 'string' && value.trim()) output[key] = value.trim();
  }
  for (const key of integers) {
    const value = number(input[key]);
    if (Number.isSafeInteger(value)) output[key] = value;
  }
  for (const key of numbers) {
    const value = number(input[key]);
    if (value !== undefined) output[key] = value;
  }
  for (const key of locations) {
    const values = list(input[key]).filter((item) => typeof item === 'string');
    if (values.length) output[key] = values;
  }
  for (const key of ids) {
    const values = [
      ...new Set(list(input[key]).map(positiveInteger).filter(Boolean)),
    ];
    if (values.length) output[key] = values;
  }
  const selectedKeys = new Set(list(input.district_keys));
  const selected = districts.filter((district) =>
    selectedKeys.has(district.key)
  );
  if (selected.length) {
    output.district_keys = selected.map((district) => district.key);
    output.cities = [...new Set(selected.map((district) => district.city))];
    output.districts = [...new Set(selected.map((district) => district.name))];
  }
  return output;
}

export function parseSearch(query, catalog, routeCategorySlug = '') {
  // Keep existing shared links usable while emitting one canonical query.
  const range =
    typeof query.price_range === 'string'
      ? query.price_range.split(',')
      : query.price_range;
  const compatible = {
    ...query,
    cities: query.cities ?? query.city,
    districts: query.districts ?? query.district,
    min_price: query.min_price ?? range?.[0],
    max_price: query.max_price ?? range?.[1],
  };
  const slug = routeCategorySlug || first(query.category) || '';
  const category = catalog.find((item) => item.slug === slug);
  return {
    filters: {
      ...normalizeFilters(compatible),
      category_id: category?.id ?? null,
    },
    page: positiveInteger(query.page) ?? 1,
    category,
    categoryNotFound: Boolean(slug && !category),
  };
}

export function serializeSearch(filters, page = 1) {
  const normalized = normalizeFilters(filters);
  if (normalized.district_keys) {
    delete normalized.cities;
    delete normalized.districts;
  }
  const pageNumber = positiveInteger(page);
  if (pageNumber > 1) normalized.page = pageNumber;
  return normalized;
}

export function buildSearchLocation(filters, catalog, page = 1) {
  const category = catalog.find(
    (item) => positiveInteger(item.id) === positiveInteger(filters.category_id)
  );
  const query = serializeSearch(filters, page);
  if (!category) return { name: 'All', query };
  if (Object.hasOwn(categoryRoutes, category.slug))
    return { name: categoryRoutes[category.slug], query };
  return { name: 'Category', params: { categorySlug: category.slug }, query };
}

export function districtKeysForSearch(filters) {
  if (filters.district_keys?.length) return filters.district_keys;
  return districts
    .filter(
      (district) =>
        filters.districts?.includes(district.name) &&
        (!filters.cities?.length || filters.cities.includes(district.city))
    )
    .map((district) => district.key);
}

export function searchApiParams(filters, page) {
  const params = normalizeFilters(filters);
  delete params.district_keys;
  if (filters.city && !params.cities) params.city = filters.city;
  if (filters.district && !params.districts) params.district = filters.district;
  return {
    ...params,
    category_id: positiveInteger(filters.category_id) ?? null,
    page,
  };
}
