import api from './api'

// GET /api/v1/category → daftar kategori milik user login.
export function getCategories() {
  return api.get('/category')
}
