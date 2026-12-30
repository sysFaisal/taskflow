// Helper tanggal task: format & perbandingan tanpa geser zona waktu.

export const toDateKey = (date) => {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

export const todayKey = toDateKey(new Date())

// Format due date API ("YYYY-MM-DD...") jadi "Dec 23".
export const formatDueDate = (value) => {
  if (!value) return ''
  const parsed = new Date(`${String(value).slice(0, 10)}T00:00:00`)
  if (Number.isNaN(parsed.getTime())) return String(value)
  return parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

export const isOverdue = (value) => String(value).slice(0, 10) < todayKey

// Label relatif: "Today, Dec 23" / "Tomorrow, Dec 24" / "5 days ago, Dec 20".
export const formatDueRelative = (value) => {
  if (!value) return ''
  const key = String(value).slice(0, 10)
  const parsed = new Date(`${key}T00:00:00`)
  if (Number.isNaN(parsed.getTime())) return String(value)
  const diffDays = Math.round((parsed - new Date(`${todayKey}T00:00:00`)) / 86400000)
  const label = formatDueDate(value)
  if (diffDays === 0) return `Today, ${label}`
  if (diffDays === 1) return `Tomorrow, ${label}`
  if (diffDays === -1) return `Yesterday, ${label}`
  if (diffDays < 0) return `${Math.abs(diffDays)} days ago, ${label}`
  return `${diffDays} days left, ${label}`
}
