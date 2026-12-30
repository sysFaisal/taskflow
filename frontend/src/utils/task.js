// Bentuk task yang dipakai komponen UI (camelCase), hasil normalisasi
// response API (snake_case).
export const normalizeTask = (t) => ({
  id: t.id,
  title: t.title,
  description: t.description,
  dueDate: t.due_date ?? null,
  status: t.status ?? 'pending',
  categoryId: t.category_id ?? t.category?.id ?? null,
  categoryName: t.category?.name ?? null,
})
