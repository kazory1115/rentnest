export function createPropertyDraft() {
  return {
    category_id: null,
    title: '',
    description: '',
    address: '',
    city: '',
    district: '',
    lat: null,
    lon: null,
    type_id: null,
    price: null,
    size: null,
    bedrooms: null,
    bathrooms: null,
    construction_year: null,
    floor: null,
    total_floors: null,
    lease_type: '',
    move_in_date: '',
    price_per_ping: null,
    monthly_rent: null,
    business_type: '',
    included_equipment: '',
    reason_for_transfer: '',
    identity_requirement_ids: [],
    gender_requirement: 'any',
    feature_ids: [],
    furniture_ids: [],
    amenity_ids: [],
    living_convenience_ids: [],
    transportation_option_ids: [],
  };
}

export function propertyToDraft(property) {
  const draft = createPropertyDraft();
  for (const field of Object.keys(draft)) {
    if (Object.hasOwn(property, field)) draft[field] = property[field];
  }
  return {
    ...draft,
    city: (property.city ?? '').replace('台', '臺'),
    feature_ids: property.features?.map((item) => item.id) ?? [],
    furniture_ids: property.furniture?.map((item) => item.id) ?? [],
    amenity_ids: property.amenities?.map((item) => item.id) ?? [],
    living_convenience_ids:
      property.living_conveniences?.map((item) => item.id) ?? [],
    transportation_option_ids:
      property.transportation_options?.map((item) => item.id) ?? [],
    identity_requirement_ids:
      property.identity_requirements?.map((item) => item.id) ?? [],
  };
}

export function propertyFormData(draft, images, deletedImages, isEdit) {
  const payload = new FormData();
  for (const [key, value] of Object.entries(draft)) {
    if (Array.isArray(value)) {
      value.forEach((item) => payload.append(`${key}[]`, item));
    } else if (value != null && value !== '') {
      payload.append(key, value);
    }
  }
  for (const image of images) {
    if (image.type === 'new') payload.append('images[]', image.file);
  }
  if (isEdit) {
    deletedImages.forEach((id) => payload.append('delete_images[]', id));
    payload.append('_method', 'PUT');
  }
  return payload;
}
