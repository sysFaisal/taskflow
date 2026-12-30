import api from './api'

// GET /api/v1/tasks → semua task milik user login.
export function getTasks() {
  return api.get('/tasks')
}

// POST /api/v1/tasks → buat task baru (title, category_id wajib).
export function createTask(payload) {
  return api.post('/tasks', payload)
}

// PATCH /api/v1/tasks/{id} → update title/description/due_date/status.
export function updateTask(id, payload) {
  return api.patch(`/tasks/${id}`, payload)
}

// DELETE /api/v1/tasks/{id} → hapus task.
export function deleteTask(id) {
  return api.delete(`/tasks/${id}`)
}
