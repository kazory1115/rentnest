import api from '../api.js';

export async function getProperty(id) {
  const { data } = await api.get(`/properties/${id}`);
  return data;
}

export async function recordView(id) {
  const { data } = await api.post(`/properties/${id}/view`);
  return data?.view_count;
}
