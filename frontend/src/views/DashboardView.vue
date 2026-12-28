<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { getCategories } from '../api/category'
import { createTask, deleteTask, getTasks, updateTask } from '../api/task'
import IconRail from '../components/IconRail.vue'

const router = useRouter()

// Data user disimpan saat login (localStorage), dibaca sekali di sini.
const user = computed(() => {
  try {
    return JSON.parse(localStorage.getItem('user') || 'null')
  } catch {
    return null
  }
})

// Navigasi tab aktif di rail kiri ('tasks' | 'calendar')
const activeTab = ref('tasks')

// View aktif hanya 'all'. Today/Next7/Completed dan Lists (kategori)
// dinonaktifkan dulu, bukan bagian implementasi ini.
const taskView = ref('all')

const selectAllView = () => {
  taskView.value = 'all'
}

// State modal Search
const isSearchOpen = ref(false)
const searchQuery = ref('')
const activeSearchFilter = ref('all') // 'all' | 'task' | 'list'
const searchInputRef = ref(null)

// Warna list dirotasi karena API tidak mengirim info warna
const colorClasses = ['list-blue', 'list-indigo', 'list-emerald', 'list-amber']

const listsData = ref([])
const listsLoading = ref(false)

// Ambil daftar kategori dari GET /api/v1/category
const fetchCategories = async () => {
  listsLoading.value = true
  try {
    const res = await getCategories()
    const items = res.data?.data ?? []
    listsData.value = items.map((cat, i) => ({
      id: cat.id,
      name: cat.name,
      count: 0,
      colorClass: colorClasses[i % colorClasses.length],
    }))
  } catch {
    // Biarkan list kosong bila gagal (token kedaluwarsa ditangani interceptor)
    listsData.value = []
  } finally {
    listsLoading.value = false
  }
}

onMounted(fetchCategories)

// Format helper YYYY-MM-DD (lokal)
const toDateKey = (date) => {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const todayObj = new Date()
const todayKey = toDateKey(todayObj)

// Format due date API ("YYYY-MM-DD") jadi "Dec 23", lokal tanpa geser zona waktu.
const formatDueDate = (value) => {
  if (!value) return ''
  const parsed = new Date(`${String(value).slice(0, 10)}T00:00:00`)
  if (Number.isNaN(parsed.getTime())) return String(value)
  return parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

const isOverdue = (value) => String(value).slice(0, 10) < todayKey

// Label relatif due date untuk panel detail: "5 days ago, Dec 23" / "Today" / "Tomorrow".
const formatDueRelative = (value) => {
  if (!value) return ''
  const key = String(value).slice(0, 10)
  const parsed = new Date(`${key}T00:00:00`)
  if (Number.isNaN(parsed.getTime())) return String(value)
  const diffDays = Math.round((parsed - todayObj) / 86400000)
  const label = formatDueDate(value)
  if (diffDays === 0) return `Today, ${label}`
  if (diffDays === 1) return `Tomorrow, ${label}`
  if (diffDays === -1) return `Yesterday, ${label}`
  if (diffDays < 0) return `${Math.abs(diffDays)} days ago, ${label}`
  return `${diffDays} days left, ${label}`
}

const currentMonthDate = ref(new Date(todayObj.getFullYear(), todayObj.getMonth(), 1))
const selectedDateKey = ref(todayKey)
const calendarViewMode = ref('Month')
const showViewDropdown = ref(false)

// --- Bar Add Task: input + popover tanggal + menu kategori + placeholder icon ---
const newTaskTitle = ref('')
const newTaskDue = ref('') // YYYY-MM-DD
const newTaskTime = ref('') // HH:mm, digabung ke due_date saat submit
const newTaskCategoryId = ref(null)
const newTaskError = ref('')
const newTaskSaving = ref(false)
const openAddPopover = ref(null) // null | 'date' | 'more'
const addDateMonth = ref(new Date(todayObj.getFullYear(), todayObj.getMonth(), 1))

const selectedNewCategory = computed(() =>
  listsData.value.find((c) => String(c.id) === String(newTaskCategoryId.value)) ?? null
)
const newTaskCategoryLabel = computed(
  () => selectedNewCategory.value?.name ?? listsData.value[0]?.name ?? 'Inbox'
)
const newTaskDueLabel = computed(() => {
  if (!newTaskDue.value) return ''
  return newTaskTime.value
    ? `${formatDueRelative(newTaskDue.value)}, ${newTaskTime.value}`
    : formatDueRelative(newTaskDue.value)
})

const addDateCells = computed(() => {
  const year = addDateMonth.value.getFullYear()
  const month = addDateMonth.value.getMonth()
  const firstDay = new Date(year, month, 1).getDay()
  const daysInMonth = new Date(year, month + 1, 0).getDate()
  const prevDays = new Date(year, month, 0).getDate()
  const cells = []
  for (let i = firstDay - 1; i >= 0; i--) {
    const d = new Date(year, month - 1, prevDays - i)
    cells.push({ key: toDateKey(d), day: d.getDate(), inMonth: false })
  }
  for (let dayNum = 1; dayNum <= daysInMonth; dayNum++) {
    const d = new Date(year, month, dayNum)
    cells.push({ key: toDateKey(d), day: dayNum, inMonth: true })
  }
  while (cells.length % 7 !== 0) {
    const d = new Date(year, month + 1, cells.length - firstDay - daysInMonth + 1)
    cells.push({ key: toDateKey(d), day: d.getDate(), inMonth: false })
  }
  return cells
})

const addDateMonthLabel = computed(() =>
  addDateMonth.value.toLocaleDateString('en-US', { month: 'long', year: 'numeric' })
)

const shiftAddDateMonth = (delta) => {
  addDateMonth.value = new Date(
    addDateMonth.value.getFullYear(),
    addDateMonth.value.getMonth() + delta,
    1
  )
}

const selectAddDate = (key) => {
  newTaskDue.value = key
  const [y, m] = key.split('-').map(Number)
  addDateMonth.value = new Date(y, m - 1, 1)
}

const clearAddDate = () => {
  newTaskDue.value = ''
  newTaskTime.value = ''
  openAddPopover.value = null
}

const toggleAddPopover = (name) => {
  openAddPopover.value = openAddPopover.value === name ? null : name
  if (openAddPopover.value === 'date' && (newTaskDue.value || newTaskTime.value)) {
    const [y, m] = (newTaskDue.value || todayKey).split('-').map(Number)
    addDateMonth.value = new Date(y, m - 1, 1)
  }
}

const selectNewCategory = (id) => {
  newTaskCategoryId.value = id
  openAddPopover.value = null
}

const submitNewTask = async () => {
  const title = newTaskTitle.value.trim()
  if (!title || newTaskSaving.value) return
  const categoryId = newTaskCategoryId.value ?? listsData.value[0]?.id
  if (!categoryId) {
    newTaskError.value = 'Belum ada kategori. Buat kategori dulu.'
    return
  }
  newTaskSaving.value = true
  newTaskError.value = ''
  try {
    const dueDate = newTaskDue.value
      ? `${newTaskDue.value}T${newTaskTime.value || '00:00'}:00`
      : null
    const res = await createTask({ title, category_id: categoryId, due_date: dueDate })
    const created = res.data?.data
    tasksData.value.unshift({
      id: created?.id ?? `local-${Date.now()}`,
      title: created?.title ?? title,
      description: created?.description ?? null,
      dueDate: created?.due_date ?? dueDate,
      status: created?.status ?? 'pending',
      categoryId: created?.category_id ?? categoryId,
      categoryName: created?.category?.name ?? selectedNewCategory.value?.name ?? null,
    })
    newTaskTitle.value = ''
    newTaskDue.value = ''
    newTaskTime.value = ''
    openAddPopover.value = null
  } catch (err) {
    newTaskError.value = err.response?.data?.message || 'Gagal menambah task. Coba lagi.'
  } finally {
    newTaskSaving.value = false
  }
}

// Semua task user (view All)
const tasksData = ref([])
const tasksLoading = ref(false)

const fetchTasks = async () => {
  tasksLoading.value = true
  try {
    const res = await getTasks()
    const items = res.data?.data ?? []
    tasksData.value = items.map((t) => ({
      id: t.id,
      title: t.title,
      description: t.description,
      dueDate: t.due_date,
      status: t.status,
      categoryId: t.category_id ?? t.category?.id ?? null,
      categoryName: t.category?.name ?? null,
    }))
  } catch {
    tasksData.value = []
  } finally {
    tasksLoading.value = false
  }
}

// Hanya All yang berfungsi: semua task aktif (completed disembunyikan).
const visibleTasks = computed(() =>
  tasksData.value.filter((t) => t.status !== 'completed')
)

const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']

const monthNameLabel = computed(() =>
  currentMonthDate.value.toLocaleDateString('en-US', {
    month: 'long',
  })
)

const monthShortLabel = computed(() =>
  currentMonthDate.value.toLocaleDateString('en-US', {
    month: 'short',
  })
)

const calendarCells = computed(() => {
  const year = currentMonthDate.value.getFullYear()
  const month = currentMonthDate.value.getMonth()
  const firstDayOfMonth = new Date(year, month, 1)
  const startWeekday = firstDayOfMonth.getDay()
  const daysInMonth = new Date(year, month + 1, 0).getDate()
  const prevMonthDays = new Date(year, month, 0).getDate()

  const cells = []

  // Hari dari bulan sebelumnya
  for (let i = startWeekday - 1; i >= 0; i--) {
    const dayNum = prevMonthDays - i
    const dt = new Date(year, month - 1, dayNum)
    const key = toDateKey(dt)
    cells.push({
      key,
      day: dayNum,
      isFirstOfMonth: dayNum === 1,
      monthShort: dt.toLocaleDateString('en-US', { month: 'short' }),
      inMonth: false,
      isToday: key === todayKey,
    })
  }

  // Hari di bulan aktif
  for (let dayNum = 1; dayNum <= daysInMonth; dayNum++) {
    const dt = new Date(year, month, dayNum)
    const key = toDateKey(dt)
    cells.push({
      key,
      day: dayNum,
      isFirstOfMonth: dayNum === 1,
      monthShort: monthShortLabel.value,
      inMonth: true,
      isToday: key === todayKey,
    })
  }

  // Sisa sel agar genap 42 (6 baris)
  const remainder = 42 - cells.length
  for (let dayNum = 1; dayNum <= remainder; dayNum++) {
    const dt = new Date(year, month + 1, dayNum)
    const key = toDateKey(dt)
    cells.push({
      key,
      day: dayNum,
      isFirstOfMonth: dayNum === 1,
      monthShort: dt.toLocaleDateString('en-US', { month: 'short' }),
      inMonth: false,
      isToday: key === todayKey,
    })
  }

  return cells
})

const prevMonth = () => {
  currentMonthDate.value = new Date(
    currentMonthDate.value.getFullYear(),
    currentMonthDate.value.getMonth() - 1,
    1
  )
}

const nextMonth = () => {
  currentMonthDate.value = new Date(
    currentMonthDate.value.getFullYear(),
    currentMonthDate.value.getMonth() + 1,
    1
  )
}

const goToToday = () => {
  currentMonthDate.value = new Date(todayObj.getFullYear(), todayObj.getMonth(), 1)
  selectedDateKey.value = todayKey
}

const selectCalendarDay = (cell) => {
  selectedDateKey.value = cell.key
  if (!cell.inMonth) {
    const [y, m] = cell.key.split('-').map(Number)
    currentMonthDate.value = new Date(y, m - 1, 1)
  }
}

const handleQuickCalendarAdd = () => {
  selectedDateKey.value = todayKey
  currentMonthDate.value = new Date(todayObj.getFullYear(), todayObj.getMonth(), 1)
}

const openCalendar = () => {
  activeTab.value = 'calendar'
  showViewDropdown.value = false
}

const openTasks = () => {
  activeTab.value = 'tasks'
  showViewDropdown.value = false
}

const openSearch = async () => {
  isSearchOpen.value = true
  showViewDropdown.value = false
  await nextTick()
  searchInputRef.value?.focus()
}

const closeSearch = () => {
  isSearchOpen.value = false
  searchQuery.value = ''
  activeSearchFilter.value = 'all'
}

const handleClearOrClose = () => {
  if (searchQuery.value.trim()) {
    searchQuery.value = ''
    nextTick(() => searchInputRef.value?.focus())
  } else {
    closeSearch()
  }
}

const trimmedQuery = computed(() => searchQuery.value.trim().toLowerCase())

const filteredTasks = computed(() => {
  if (!trimmedQuery.value) return []
  return tasksData.value.filter(
    (item) =>
      item.title.toLowerCase().includes(trimmedQuery.value) ||
      item.listName.toLowerCase().includes(trimmedQuery.value)
  )
})

const filteredLists = computed(() => {
  if (!trimmedQuery.value) return []
  return listsData.value.filter((item) =>
    item.name.toLowerCase().includes(trimmedQuery.value)
  )
})

const hasSearchResults = computed(() => {
  if (activeSearchFilter.value === 'task') return filteredTasks.value.length > 0
  if (activeSearchFilter.value === 'list') return filteredLists.value.length > 0
  return filteredTasks.value.length > 0 || filteredLists.value.length > 0
})

const handleKeydown = (e) => {
  if (e.key === 'Escape') {
    showViewDropdown.value = false
    if (openAddPopover.value) openAddPopover.value = null
    else if (isSearchOpen.value) closeSearch()
    else if (isDetailOpen.value) closeTaskDetail()
  }
}

const handleOutsideClick = (e) => {
  if (openAddPopover.value && !e.target?.closest?.('.add-task-wrap')) {
    openAddPopover.value = null
  }
}

watch(isSearchOpen, (open) => {
  if (!open) searchQuery.value = ''
})

onMounted(() => {
  fetchCategories()
  fetchTasks()
  window.addEventListener('keydown', handleKeydown)
  window.addEventListener('click', handleOutsideClick)
})
onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
  window.removeEventListener('click', handleOutsideClick)
  endResizeDetail()
})

// --- Panel detail task (kanan, bisa ditarik melebar ke kiri) ---
const selectedTaskId = ref(null)
const detailWidth = ref(360)
const DETAIL_MIN = 320
const DETAIL_MAX = 640
const detailResizing = ref(false)
const detailTitle = ref('')
const detailDesc = ref('')
const detailDue = ref('')
const detailError = ref('')
const detailSaving = ref(false)
const detailSavedAt = ref(null) // timestamp simpan terakhir untuk label "Tersimpan"
const detailBaseline = ref({ title: '', description: '', due: '' })
const detailPanelRef = ref(null)
const detailTitleInputRef = ref(null)
const detailDescRef = ref(null)
const detailResizeStartX = ref(0)
const detailResizeStartW = ref(360)
let detailResizePointerId = null
let detailResizeHandleEl = null

// Menu mobile: rail + sidebar disembunyikan, ditampilkan lewat tombol menu.
const isMobileMenuOpen = ref(false)
const toggleMobileMenu = () => {
  isMobileMenuOpen.value = !isMobileMenuOpen.value
}
const closeMobileMenu = () => {
  isMobileMenuOpen.value = false
}

const selectedTask = computed(
  () => tasksData.value.find((t) => String(t.id) === String(selectedTaskId.value)) ?? null
)
const isDetailOpen = computed(() => activeTab.value === 'tasks' && selectedTask.value !== null)

const setDetailBaseline = () => {
  detailBaseline.value = {
    title: detailTitle.value,
    description: detailDesc.value,
    due: detailDue.value,
  }
}

const syncDetailForm = (task) => {
  detailTitle.value = task.title ?? ''
  detailDesc.value = task.description ?? ''
  detailDue.value = task.dueDate ? String(task.dueDate).slice(0, 10) : ''
  detailError.value = ''
  detailSavedAt.value = null
  setDetailBaseline()
}

// True bila form berbeda dari nilai terakhir tersimpan/dimuat.
const isDetailDirty = computed(() =>
  detailTitle.value !== detailBaseline.value.title ||
  detailDesc.value !== detailBaseline.value.description ||
  detailDue.value !== detailBaseline.value.due
)

const openTaskDetail = async (task) => {
  // Sinkronkan dulu sebelum pindah agar blur nanti tidak menimpa task baru.
  selectedTaskId.value = task.id
  syncDetailForm(task)
  await nextTick()
  detailTitleInputRef.value?.focus()
  detailTitleInputRef.value?.select()
}

const closeTaskDetail = () => {
  selectedTaskId.value = null
}

const startResizeDetail = (event) => {
  if (event.button !== undefined && event.button !== 0) return
  detailResizing.value = true
  detailResizeStartX.value = event.clientX
  detailResizeStartW.value = detailWidth.value
  detailResizePointerId = event.pointerId
  detailResizeHandleEl = event.currentTarget
  // Tekan-tahan lalu geser: pointer capture menjaga move/up tetap diterima
  // di handle meski kursor bergerak cepat keluar dari area handle.
  try {
    event.currentTarget.setPointerCapture(event.pointerId)
  } catch {
    // Browser lama: fallback tetap jalan lewat listener window.
  }
  document.body.style.cursor = 'col-resize'
  document.body.style.userSelect = 'none'
  event.preventDefault()
}

const onDetailResizeMove = (event) => {
  if (!detailResizing.value) return
  if (detailResizePointerId !== null && event.pointerId !== undefined && event.pointerId !== detailResizePointerId) return
  const next = detailResizeStartW.value + (detailResizeStartX.value - event.clientX)
  detailWidth.value = Math.min(DETAIL_MAX, Math.max(DETAIL_MIN, next))
}

const endResizeDetail = (event) => {
  if (!detailResizing.value) return
  if (detailResizePointerId !== null && event?.pointerId !== undefined && event.pointerId !== detailResizePointerId) return
  detailResizing.value = false
  try {
    if (detailResizeHandleEl?.hasPointerCapture?.(detailResizePointerId)) {
      detailResizeHandleEl.releasePointerCapture(detailResizePointerId)
    }
  } catch {
    // Capture sudah lepas, abaikan.
  }
  detailResizePointerId = null
  detailResizeHandleEl = null
  document.body.style.cursor = ''
  document.body.style.userSelect = ''
}

const saveTaskDetail = async () => {
  const task = selectedTask.value
  if (!task || detailSaving.value) return false
  if (!isDetailDirty.value) return true
  const title = detailTitle.value.trim()
  if (!title) {
    detailError.value = 'Judul tidak boleh kosong.'
    return false
  }
  const taskId = task.id
  const payload = {
    title,
    description: detailDesc.value.trim() || null,
    due_date: detailDue.value || null,
  }
  detailSaving.value = true
  detailError.value = ''
  try {
    const res = await updateTask(taskId, payload)
    const updated = res.data?.data
    const idx = tasksData.value.findIndex((t) => String(t.id) === String(taskId))
    if (idx >= 0) {
      tasksData.value[idx] = {
        ...tasksData.value[idx],
        title: updated?.title ?? payload.title,
        description: updated?.description ?? payload.description,
        dueDate: updated?.due_date ?? payload.due_date,
      }
    }
    // Hanya update baseline bila user masih di task yang sama.
    if (String(selectedTaskId.value) === String(taskId)) {
      setDetailBaseline()
      detailSavedAt.value = new Date()
    }
    return true
  } catch (err) {
    if (String(selectedTaskId.value) === String(taskId)) {
      detailError.value = err.response?.data?.message || 'Gagal menyimpan task. Coba lagi.'
    }
    return false
  } finally {
    detailSaving.value = false
  }
}

// Autosize textarea deskripsi mengikuti isi, dibatasi tinggi maksimum panel.
const autosizeDetailDesc = () => {
  const el = detailDescRef.value
  if (!el) return
  el.style.height = 'auto'
  el.style.height = `${Math.min(el.scrollHeight, 420)}px`
}

watch(detailDesc, () => nextTick(autosizeDetailDesc))

const toggleTaskComplete = async (task) => {
  const nextStatus = task.status === 'completed' ? 'pending' : 'completed'
  const idx = tasksData.value.findIndex((t) => String(t.id) === String(task.id))
  if (idx < 0) return
  const prev = tasksData.value[idx].status
  tasksData.value[idx] = { ...tasksData.value[idx], status: nextStatus }
  try {
    await updateTask(task.id, { status: nextStatus })
  } catch {
    tasksData.value[idx] = { ...tasksData.value[idx], status: prev }
  }
}

const removeSelectedTask = async () => {
  const task = selectedTask.value
  if (!task) return
  try {
    await deleteTask(task.id)
    tasksData.value = tasksData.value.filter((t) => String(t.id) !== String(task.id))
    closeTaskDetail()
  } catch {
    detailError.value = 'Gagal menghapus task. Coba lagi.'
  }
}

</script>

<template>
  <div class="dashboard-mockup" :class="{ 'is-mobile-menu-open': isMobileMenuOpen }">
    <div v-if="isMobileMenuOpen" class="mobile-menu-backdrop" @click="closeMobileMenu"></div>
    <!-- 1. RAIL IKON PALING KIRI (GAYA TICKTICK) -->
    <IconRail
      :active-tab="activeTab"
      :is-search-open="isSearchOpen"
      @open-tasks="openTasks"
      @open-calendar="openCalendar"
      @open-search="openSearch"
    />

    <!-- 2. SIDEBAR NAVIGASI (TODAY, NEXT 7 DAYS, LISTS) -->
    <aside v-if="activeTab !== 'calendar'" class="nav-sidebar">
      <div class="sidebar-top">
        <!-- Menu Filter Waktu -->
        <div class="menu-group">
          <button
            type="button"
            class="menu-item menu-btn"
            :class="{ active: taskView === 'all', 'active-blue': taskView === 'all' }"
            @click="selectAllView"
          >
            <span class="item-svg" :class="{ 'active-blue': taskView === 'all' }">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </span>
            <span class="item-text">All</span>
          </button>

          <div class="menu-item is-disabled" aria-disabled="true" title="Belum tersedia">
            <span class="item-svg">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="3" />
                <line x1="3" y1="10" x2="21" y2="10" />
                <circle cx="12" cy="15" r="1.5" fill="currentColor" />
              </svg>
            </span>
            <span class="item-text">Today</span>
          </div>

          <div class="menu-item is-disabled" aria-disabled="true" title="Belum tersedia">
            <span class="item-svg">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="3" />
                <line x1="8" y1="2" x2="8" y2="6" />
                <line x1="16" y1="2" x2="16" y2="6" />
                <line x1="3" y1="10" x2="21" y2="10" />
                <path d="M8 14h8M8 18h5" />
              </svg>
            </span>
            <span class="item-text">Next 7 Days</span>
          </div>
        </div>

        <!-- Bagian Lists -->
        <div class="lists-section">
          <div class="lists-title">Lists</div>

          <div
            v-for="list in listsData"
            :key="list.id"
            class="menu-item list-menu-item is-disabled"
            :aria-disabled="true"
            title="Belum tersedia"
          >
            <span class="item-svg" :class="list.colorClass">
              <svg v-if="list.id === 'welcome'" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="4" y1="7" x2="20" y2="7" />
                <line x1="4" y1="12" x2="20" y2="12" />
                <line x1="4" y1="17" x2="14" y2="17" />
              </svg>
              <svg v-else-if="list.id === 'study'" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
              </svg>
              <svg v-else-if="list.id === 'shopping'" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
                <line x1="3" y1="6" x2="21" y2="6" />
                <path d="M16 10a4 4 0 0 1-8 0" />
              </svg>
              <svg v-else width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="7" width="20" height="14" rx="2" />
                <path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2" />
              </svg>
            </span>
            <span class="item-text">{{ list.name }}</span>
            <span v-if="list.count" class="item-count">{{ list.count }}</span>
          </div>

          <div class="other-title">Other</div>

          <div class="menu-item completed-menu-item is-disabled" aria-disabled="true" title="Belum tersedia">
            <span class="item-svg">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="4" />
                <path d="M8.5 12.5l2.5 2.5 4.5-5" />
              </svg>
            </span>
            <span class="item-text">Completed</span>
          </div>
        </div>
      </div>

    </aside>

    <!-- 3. AREA KONTEN UTAMA KANAN -->
    <main class="main-content" :class="{ 'is-calendar-mode': activeTab === 'calendar' }">
      <!-- MODE TASKS (NEXT 7 DAYS) -->
      <template v-if="activeTab === 'tasks'">
        <header class="content-header">
          <div class="header-left">
            <button
              type="button"
              class="header-menu-icon"
              title="Menu"
              aria-label="Menu"
              :aria-expanded="isMobileMenuOpen"
              @click.stop="toggleMobileMenu"
            >
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6" />
                <line x1="3" y1="12" x2="21" y2="12" />
                <line x1="3" y1="18" x2="21" y2="18" />
              </svg>
            </button>
            <h1>All Tasks</h1>
          </div>

        </header>

        <div class="add-task-wrap">
          <form class="add-task-bar" @submit.prevent="submitNewTask">
            <span class="placeholder-plus" aria-hidden="true">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
              </svg>
            </span>
            <input
              v-model="newTaskTitle"
              type="text"
              class="add-task-input"
              :placeholder="`Add task to &quot;${newTaskCategoryLabel}&quot;`"
              aria-label="Judul task baru"
              maxlength="255"
            />
            <span v-if="newTaskDueLabel" class="add-task-due-chip">{{ newTaskDueLabel }}</span>
            <span class="add-task-actions">
              <button
                type="button"
                class="add-task-icon-btn"
                :class="{ 'is-active': !!newTaskDue, 'is-open': openAddPopover === 'date' }"
                title="Pilih tanggal"
                aria-label="Pilih tanggal"
                :aria-expanded="openAddPopover === 'date'"
                @click.stop="toggleAddPopover('date')"
              >
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="4" width="18" height="18" rx="3" />
                  <line x1="16" y1="2" x2="16" y2="6" />
                  <line x1="8" y1="2" x2="8" y2="6" />
                  <line x1="3" y1="10" x2="21" y2="10" />
                </svg>
              </button>
              <button
                type="button"
                class="add-task-icon-btn add-task-chevron"
                :class="{ 'is-open': openAddPopover === 'more' }"
                title="Pilihan lainnya"
                aria-label="Pilihan lainnya"
                :aria-expanded="openAddPopover === 'more'"
                @click.stop="toggleAddPopover('more')"
              >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9" />
                </svg>
              </button>
            </span>
          </form>

          <!-- Popover tanggal: hanya Date + Time, tanpa Duration/Reminder/Repeat -->
          <div v-if="openAddPopover === 'date'" class="add-date-popover" role="dialog" aria-label="Pilih tanggal">
            <div class="add-date-head">
              <button type="button" class="add-date-nav" aria-label="Bulan sebelumnya" @click="shiftAddDateMonth(-1)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6" /></svg>
              </button>
              <span class="add-date-title">{{ addDateMonthLabel }}</span>
              <button type="button" class="add-date-nav" aria-label="Bulan berikutnya" @click="shiftAddDateMonth(1)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6" /></svg>
              </button>
            </div>
            <div class="add-date-weekdays">
              <span v-for="d in ['S', 'M', 'T', 'W', 'T', 'F', 'S']" :key="d + Math.random()">{{ d }}</span>
            </div>
            <div class="add-date-grid">
              <button
                v-for="cell in addDateCells"
                :key="cell.key"
                type="button"
                class="add-date-cell"
                :class="{
                  'is-outside': !cell.inMonth,
                  'is-today': cell.key === todayKey,
                  'is-selected': cell.key === newTaskDue,
                }"
                @click="selectAddDate(cell.key)"
              >{{ cell.day }}</button>
            </div>
            <label class="add-time-row">
              <span class="add-time-label">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="9" />
                  <polyline points="12 7 12 12 15.5 14" />
                </svg>
                Time
              </span>
              <input v-model="newTaskTime" type="time" class="add-time-input" aria-label="Jam task" />
            </label>
            <div class="add-date-actions">
              <button type="button" class="add-date-clear" @click="clearAddDate">Clear</button>
              <button type="button" class="add-date-ok" @click="openAddPopover = null">OK</button>
            </div>
          </div>

          <!-- Menu lainnya: hanya pilih kategori + icon placeholder -->
          <div v-if="openAddPopover === 'more'" class="add-more-menu" role="menu" aria-label="Pilihan task">
            <div class="add-more-section-title">Category</div>
            <button
              v-for="cat in listsData"
              :key="cat.id"
              type="button"
              class="add-more-item"
              :class="{ 'is-active': String(cat.id) === String(newTaskCategoryId ?? listsData[0]?.id) }"
              role="menuitemradio"
              :aria-checked="String(cat.id) === String(newTaskCategoryId ?? listsData[0]?.id)"
              @click="selectNewCategory(cat.id)"
            >
              <span class="add-more-icon" aria-hidden="true">👋</span>
              <span class="add-more-text">{{ cat.name }}</span>
              <svg v-if="String(cat.id) === String(newTaskCategoryId ?? listsData[0]?.id)" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5" /></svg>
            </button>
            <p v-if="!listsData.length" class="add-more-empty">Belum ada kategori.</p>
            <div class="add-more-divider"></div>
            <button
              type="button"
              class="add-more-item is-placeholder"
              role="menuitem"
              title="Pemilihan icon belum tersedia"
              aria-label="Icon (belum tersedia)"
              @click="newTaskError = 'Pemilihan icon belum tersedia.'"
            >
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <circle cx="12" cy="8" r="0.8" fill="currentColor" />
                <path d="M12 11v5" />
              </svg>
              <span class="add-more-text">Icon</span>
              <span class="add-more-badge">Soon</span>
            </button>
          </div>

          <p v-if="newTaskError" class="add-task-error" role="alert">{{ newTaskError }}</p>
        </div>

        <div v-if="tasksLoading" class="empty-state">
          <p>Memuat tugas…</p>
        </div>

        <div v-else-if="visibleTasks.length" class="task-list">
          <div
            v-for="task in visibleTasks"
            :key="task.id"
            class="task-row"
            :class="{
              'is-selected': String(task.id) === String(selectedTaskId),
              'is-completed': task.status === 'completed',
            }"
            role="button"
            tabindex="0"
            :aria-pressed="String(task.id) === String(selectedTaskId)"
            @click="openTaskDetail(task)"
            @keydown.enter.prevent="openTaskDetail(task)"
            @keydown.space.prevent="openTaskDetail(task)"
          >
            <button
              type="button"
              class="task-check"
              :class="{ 'is-checked': task.status === 'completed' }"
              :title="task.status === 'completed' ? 'Tandai belum selesai' : 'Tandai selesai'"
              :aria-label="task.status === 'completed' ? 'Mark as not completed' : 'Mark as completed'"
              @click.stop="toggleTaskComplete(task)"
            >
              <svg v-if="task.status === 'completed'" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 12.5l5 5L20 6.5" />
              </svg>
            </button>
            <span class="task-title">{{ task.title }}</span>
            <span
              v-if="task.dueDate"
              class="task-due"
              :class="{ 'is-overdue': isOverdue(task.dueDate), 'is-today-due': String(task.dueDate).slice(0, 10) === todayKey }"
            >{{ formatDueDate(task.dueDate) }}</span>
          </div>
        </div>

        <div v-else class="empty-state">
          <div class="empty-illustration">
            <div class="soft-circle"></div>
            <div class="vivid-blue-card">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12.5l4.5 4.5L19 7.5" />
              </svg>
            </div>
          </div>
          <h2>No tasks yet</h2>
          <p>Belum ada tugas. Tambah task pertamamu.</p>
        </div>

        <div class="fab-circle" @click="openCalendar" title="Open Calendar">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0066ff" stroke-width="2.6" stroke-linecap="round">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
        </div>
      </template>

      <!-- MODE CALENDAR MONTH VIEW (KOSONG PADA KOTAK JADWAL) -->
      <template v-else>
        <header class="cal-topbar">
          <div class="cal-title-group">
            <span class="cal-title-badge" aria-hidden="true"></span>
            <h1 class="cal-month-title">{{ monthNameLabel }}</h1>
          </div>

          <div class="cal-actions">
            <button type="button" class="cal-icon-btn" title="New" aria-label="New" @click="handleQuickCalendarAdd">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
              </svg>
            </button>

            <div class="cal-dropdown-wrap">
              <button
                type="button"
                class="cal-dropdown-btn"
                @click="showViewDropdown = !showViewDropdown"
              >
                <span>{{ calendarViewMode }}</span>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9" />
                </svg>
              </button>

              <div v-if="showViewDropdown" class="cal-dropdown-menu">
                <button
                  type="button"
                  class="cal-dropdown-item"
                  :class="{ 'is-active': calendarViewMode === 'Month' }"
                  @click="calendarViewMode = 'Month'; showViewDropdown = false"
                >
                  Month
                </button>
                <button
                  type="button"
                  class="cal-dropdown-item"
                  @click="openTasks"
                >
                  Tasks View
                </button>
              </div>
            </div>

            <div class="cal-stepper">
              <button type="button" class="cal-stepper-btn" @click="prevMonth" aria-label="Previous month">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="15 18 9 12 15 6" />
                </svg>
              </button>
              <button type="button" class="cal-stepper-today" @click="goToToday">Today</button>
              <button type="button" class="cal-stepper-btn" @click="nextMonth" aria-label="Next month">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="9 18 15 12 9 6" />
                </svg>
              </button>
            </div>

            <button type="button" class="cal-icon-btn" title="More" aria-label="More" @click="openTasks">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                <circle cx="5" cy="12" r="1.8" />
                <circle cx="12" cy="12" r="1.8" />
                <circle cx="19" cy="12" r="1.8" />
              </svg>
            </button>
          </div>
        </header>

        <section class="cal-month-board">
          <div class="cal-weekdays">
            <div v-for="day in dayNames" :key="day" class="cal-weekday">
              {{ day }}
            </div>
          </div>

          <div class="cal-grid">
            <button
              v-for="cell in calendarCells"
              :key="cell.key"
              type="button"
              class="cal-cell"
              :class="{
                'is-outside': !cell.inMonth,
                'is-today': cell.isToday,
                'is-selected': cell.key === selectedDateKey,
              }"
              @click="selectCalendarDay(cell)"
            >
              <span class="cal-date-label">
                <template v-if="cell.isFirstOfMonth">{{ cell.monthShort }} {{ cell.day }}</template>
                <template v-else>{{ cell.day }}</template>
              </span>
            </button>
          </div>
        </section>

        <button type="button" class="cal-fab" title="Back to Tasks" aria-label="Back to Tasks" @click="openTasks">
          <span class="cal-fab-inner"></span>
        </button>
      </template>
    </main>

    <!-- Panel detail task: muncul di kanan saat task diklik, lebar bisa ditarik (320–640px) -->
    <aside
      v-if="isDetailOpen"
      ref="detailPanelRef"
      class="task-detail-panel"
      :style="{ width: `${detailWidth}px` }"
      aria-label="Detail task"
    >
      <div
        class="detail-resize-handle"
        title="Tarik untuk mengubah lebar"
        role="separator"
        aria-orientation="vertical"
        aria-label="Resize detail panel"
        tabindex="0"
        @pointerdown="startResizeDetail"
        @pointermove="onDetailResizeMove"
        @pointerup="endResizeDetail"
        @pointercancel="endResizeDetail"
        @lostpointercapture="endResizeDetail"
        @keydown.left.prevent="detailWidth = Math.max(DETAIL_MIN, detailWidth - 16)"
        @keydown.right.prevent="detailWidth = Math.min(DETAIL_MAX, detailWidth + 16)"
      ></div>

      <div class="detail-topbar">
        <button
          type="button"
          class="detail-icon-btn detail-back-btn"
          title="Kembali"
          aria-label="Kembali ke daftar task"
          @click="closeTaskDetail"
        >
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="15 18 9 12 15 6" />
          </svg>
        </button>

        <button
          type="button"
          class="detail-check"
          :class="{ 'is-checked': selectedTask.status === 'completed' }"
          :aria-label="selectedTask.status === 'completed' ? 'Mark as not completed' : 'Mark as completed'"
          @click="toggleTaskComplete(selectedTask)"
        >
          <svg v-if="selectedTask.status === 'completed'" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 12.5l5 5L20 6.5" />
          </svg>
        </button>

        <span class="detail-sep" aria-hidden="true"></span>

        <label class="detail-due-label" :class="{ 'is-overdue': detailDue && isOverdue(detailDue) }">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="3" />
            <line x1="16" y1="2" x2="16" y2="6" />
            <line x1="8" y1="2" x2="8" y2="6" />
            <line x1="3" y1="10" x2="21" y2="10" />
          </svg>
          <span>{{ detailDue ? formatDueRelative(detailDue) : 'No date' }}</span>
          <input
            v-model="detailDue"
            type="date"
            class="detail-date-input"
            aria-label="Due date"
            @change="saveTaskDetail"
          />
        </label>

        <span class="detail-spacer"></span>

        <button type="button" class="detail-icon-btn" title="Hapus task" aria-label="Hapus task" @click="removeSelectedTask">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 6h18" />
            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
          </svg>
        </button>
        <button type="button" class="detail-icon-btn" title="Tutup (Esc)" aria-label="Tutup detail" @click="closeTaskDetail">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>

      <div class="detail-body">
        <input
          ref="detailTitleInputRef"
          v-model="detailTitle"
          type="text"
          class="detail-title-input"
          placeholder="Task title"
          aria-label="Judul task"
          @blur="saveTaskDetail"
          @keydown.enter.prevent="saveTaskDetail(); $event.target.blur()"
        />
        <textarea
          ref="detailDescRef"
          v-model="detailDesc"
          class="detail-desc-input"
          placeholder="Write something or type / for commands"
          aria-label="Deskripsi task"
          rows="3"
          @blur="saveTaskDetail"
        ></textarea>
        <p v-if="detailError" class="detail-error" role="alert">{{ detailError }}</p>
        <p v-else-if="detailSaving" class="detail-status">Menyimpan…</p>
        <p v-else-if="isDetailDirty" class="detail-status is-dirty">Perubahan belum disimpan</p>
        <p v-else-if="detailSavedAt" class="detail-status is-saved">Tersimpan</p>
      </div>

      <div class="detail-footer">
        <span class="detail-footer-left" :title="selectedTask.categoryName || 'Tanpa kategori'">
          <span aria-hidden="true">👋</span> {{ selectedTask.categoryName || 'Tanpa kategori' }}
        </span>
        <span class="detail-footer-mid">
          <span v-if="detailSaving" class="detail-save-state">Menyimpan…</span>
          <span v-else-if="isDetailDirty" class="detail-save-state is-dirty">Belum disimpan</span>
          <span v-else-if="detailSavedAt" class="detail-save-state is-saved">✓ Tersimpan</span>
          <button
            type="button"
            class="detail-save-btn"
            :disabled="detailSaving || !isDetailDirty"
            @mousedown.prevent
            @click="saveTaskDetail"
          >Save</button>
        </span>
        <span class="detail-footer-actions">
          <span class="detail-footer-icon" title="Text style">A</span>
          <span class="detail-footer-icon" title="Comments">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
            </svg>
          </span>
          <span class="detail-footer-icon" title="More">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
              <circle cx="5" cy="12" r="1.8" />
              <circle cx="12" cy="12" r="1.8" />
              <circle cx="19" cy="12" r="1.8" />
            </svg>
          </span>
        </span>
      </div>
    </aside>

    <!-- MODAL SEARCH (TEPAT DI TENGAH LAYAR) -->
    <div
      v-if="isSearchOpen"
      class="search-backdrop"
      @click.self="closeSearch"
    >
      <div class="search-modal" role="dialog" aria-modal="true" aria-label="Search">
        <div class="search-input-wrap">
          <svg class="search-leading-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="7" />
            <line x1="20" y1="20" x2="16.2" y2="16.2" />
          </svg>

          <input
            ref="searchInputRef"
            v-model="searchQuery"
            type="text"
            class="search-input"
            placeholder="Search tasks or lists..."
          />

          <button
            type="button"
            class="search-close-btn"
            :title="searchQuery ? 'Clear keyword' : 'Close search'"
            aria-label="Clear or close search"
            @click="handleClearOrClose"
          >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </div>

        <div class="search-filters">
          <button
            type="button"
            class="filter-chip"
            :class="{ 'is-active': activeSearchFilter === 'all' }"
            @click="activeSearchFilter = 'all'"
          >
            All
          </button>
          <button
            type="button"
            class="filter-chip"
            :class="{ 'is-active': activeSearchFilter === 'task' }"
            @click="activeSearchFilter = 'task'"
          >
            Task
          </button>
          <button
            type="button"
            class="filter-chip"
            :class="{ 'is-active': activeSearchFilter === 'list' }"
            @click="activeSearchFilter = 'list'"
          >
            List
          </button>
        </div>

        <div class="search-body">
          <div v-if="!trimmedQuery" class="search-empty">
            <div class="search-illustration">
              <div class="search-blob"></div>
              <svg class="search-art-svg" width="128" height="96" viewBox="0 0 128 96" fill="none">
                <rect x="24" y="16" width="54" height="62" rx="10" fill="#eff6ff" stroke="#93c5fd" stroke-width="2" />
                <line x1="34" y1="30" x2="64" y2="30" stroke="#bfdbfe" stroke-width="3" stroke-linecap="round" />
                <line x1="34" y1="42" x2="58" y2="42" stroke="#bfdbfe" stroke-width="3" stroke-linecap="round" />
                <line x1="34" y1="54" x2="50" y2="54" stroke="#bfdbfe" stroke-width="3" stroke-linecap="round" />
                <circle cx="72" cy="48" r="21" fill="#ffffff" stroke="#1e3a8a" stroke-width="3" />
                <circle cx="72" cy="48" r="14" fill="#dbeafe" />
                <path d="M64 44a9 9 0 0 1 11-5" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" />
                <line x1="87" y1="63" x2="102" y2="78" stroke="#0066ff" stroke-width="6" stroke-linecap="round" />
                <path d="M98 20l2 5 5 2-5 2-2 5-2-5-5-2 5-2 2-5z" fill="#60a5fa" />
                <circle cx="22" cy="68" r="3" fill="#0066ff" />
                <circle cx="104" cy="42" r="2.5" fill="#93c5fd" />
              </svg>
            </div>
            <p class="search-empty-title">Enter keywords to search</p>
            <span class="search-empty-hint">Tekan <kbd>ESC</kbd> untuk menutup panel pencarian</span>
          </div>

          <div v-else-if="!hasSearchResults" class="search-empty">
            <p class="search-empty-title">No matching results</p>
            <span class="search-empty-hint">Tidak ditemukan hasil untuk "{{ searchQuery }}"</span>
          </div>

          <div v-else class="search-results">
            <template v-if="activeSearchFilter !== 'list' && filteredTasks.length">
              <div class="result-group-title">Tasks</div>
              <div v-for="task in filteredTasks" :key="task.id" class="result-row">
                <span class="result-dot"></span>
                <div class="result-meta">
                  <strong>{{ task.title }}</strong>
                  <small>{{ task.listName }} · {{ task.due }}</small>
                </div>
              </div>
            </template>

            <template v-if="activeSearchFilter !== 'task' && filteredLists.length">
              <div class="result-group-title">Lists</div>
              <div v-for="list in filteredLists" :key="list.id" class="result-row">
                <span class="result-pill">{{ list.count }}</span>
                <div class="result-meta">
                  <strong>{{ list.name }}</strong>
                  <small>List</small>
                </div>
              </div>
            </template>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Wadah utama 1 layar penuh tanpa scrollbar */
.dashboard-mockup {
  display: flex;
  width: 100%;
  height: 100vh;
  overflow: hidden;
  background-color: #ffffff;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  user-select: none;
}

/* 1. RAIL IKON PALING KIRI */
.icon-rail {
  width: 54px;
  height: 100%;
  background-color: #f2f4f7;
  border-right: 1px solid #eaecf0;
  padding: 16px 0;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  align-items: center;
  flex-shrink: 0;
}

.rail-top {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.rail-avatar {
  width: 32px;
  height: 32px;
  border-radius: 9px;
  background-color: #1f242d;
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 4px;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.rail-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  color: #667085;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background-color 0.15s ease, color 0.15s ease, transform 0.1s ease;
}

.rail-btn {
  background: none;
  border: none;
  padding: 0;
}

.rail-link {
  text-decoration: none;
}

.rail-icon:not(.active):not(.rail-logout):hover {
  background-color: #e4e7ec;
  color: #101828;
}

.rail-icon.active {
  background-color: #0066ff;
  color: #ffffff;
}

.rail-icon.active:hover {
  background-color: #0052cc;
}

.rail-bottom {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.rail-logout {
  background: none;
  border: none;
  padding: 0;
  cursor: pointer;
}

.rail-logout:hover {
  background-color: #fef2f2;
  color: #dc2626;
}

/* 2. SIDEBAR NAVIGASI */
.nav-sidebar {
  width: 220px;
  height: 100%;
  background-color: #f9fafb;
  border-right: 1px solid #eaecf0;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  flex-shrink: 0;
}

.sidebar-top {
  padding: 16px 12px;
}

.menu-group {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.lists-section {
  margin-top: 24px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.lists-title {
  font-size: 11px;
  font-weight: 600;
  color: #98a2b3;
  padding: 0 10px 6px 10px;
}

.menu-item {
  height: 36px;
  padding: 0 10px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  font-weight: 500;
  color: #344054;
  cursor: pointer;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.menu-item:not(.active):not(.is-disabled):hover {
  background-color: #eaecf0;
  color: #101828;
}

.menu-btn {
  width: 100%;
  border: none;
  background: transparent;
  font: inherit;
  text-align: left;
}

.menu-item.is-disabled {
  color: #b8c0cc;
  cursor: not-allowed;
  pointer-events: none;
  user-select: none;
}

.menu-item.active {
  background-color: #e8f1ff;
  color: #0066ff;
  font-weight: 600;
}

.other-title {
  margin-top: 18px;
  font-size: 11px;
  font-weight: 600;
  color: #98a2b3;
  padding: 0 10px 6px 10px;
}

.completed-menu-item {
  margin-top: 4px;
}

.item-svg {
  display: flex;
  align-items: center;
  justify-content: center;
  color: #667085;
  flex-shrink: 0;
}

.item-svg.active-blue { color: #0066ff; }
.item-svg.list-blue { color: #0066ff; }
.item-svg.list-indigo { color: #6366f1; }
.item-svg.list-emerald { color: #10b981; }
.item-svg.list-amber { color: #f59e0b; }

.item-text { flex: 1; }

.item-count {
  font-size: 12px;
  color: #98a2b3;
  font-weight: 500;
}

/* 3. AREA KONTEN UTAMA KANAN */
.main-content {
  flex: 1;
  height: 100%;
  background-color: #ffffff;
  padding: 20px 28px;
  display: flex;
  flex-direction: column;
  position: relative;
  overflow: hidden;
}

.main-content.is-calendar-mode {
  padding: 18px 24px 16px;
}

.content-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 18px;
  flex-shrink: 0;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 10px;
}

.header-menu-icon {
  width: 28px;
  height: 28px;
  margin-left: -5px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #667085;
  cursor: pointer;
}

.header-menu-icon:hover {
  background-color: #f2f4f7;
  color: #101828;
}

.content-header h1 {
  font-size: 19px;
  font-weight: 700;
  color: #101828;
  margin: 0;
}

/* Bar Add Task + popover tanggal + menu kategori */
.add-task-wrap {
  position: relative;
  width: 100%;
}

.add-task-bar {
  width: 100%;
  height: 44px;
  background-color: #f2f4f7;
  border-radius: 10px;
  padding: 0 8px 0 14px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.placeholder-plus {
  display: inline-flex;
  align-items: center;
  color: #98a2b3;
  flex: none;
}

.add-task-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  font-size: 13px;
  color: #1d2939;
}

.add-task-input::placeholder {
  color: #98a2b3;
}

.add-task-due-chip {
  flex: none;
  max-width: 180px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 12px;
  font-weight: 500;
  color: #e11d48;
}

.add-task-actions {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  flex: none;
}

.add-task-icon-btn {
  width: 32px;
  height: 32px;
  padding: 0;
  border: none;
  border-radius: 8px;
  background: transparent;
  color: #667085;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.add-task-icon-btn:hover {
  background: #eaecf0;
  color: #101828;
}

.add-task-icon-btn.is-active {
  color: #0066ff;
}

.add-task-icon-btn.is-open {
  background: #eaecf0;
  color: #101828;
}

.add-task-chevron svg {
  transition: transform 0.15s ease;
}

.add-task-chevron.is-open svg {
  transform: rotate(180deg);
}

.add-task-error {
  margin: 8px 2px 0;
  font-size: 12px;
  color: #dc2626;
}

.add-date-popover {
  position: absolute;
  right: 0;
  top: calc(100% + 8px);
  z-index: 40;
  width: 300px;
  max-width: calc(100vw - 32px);
  background: #ffffff;
  border: 1px solid #e4e7ec;
  border-radius: 14px;
  box-shadow: 0 16px 36px rgba(16, 24, 40, 0.14);
  padding: 14px;
}

.add-date-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 10px;
}

.add-date-title {
  font-size: 14px;
  font-weight: 600;
  color: #101828;
}

.add-date-nav {
  width: 28px;
  height: 28px;
  padding: 0;
  border: none;
  border-radius: 7px;
  background: transparent;
  color: #667085;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.add-date-nav:hover {
  background: #f2f4f7;
  color: #101828;
}

.add-date-weekdays,
.add-date-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
}

.add-date-weekdays span {
  padding: 4px 0;
  text-align: center;
  font-size: 11px;
  font-weight: 500;
  color: #98a2b3;
}

.add-date-cell {
  height: 34px;
  padding: 0;
  border: none;
  background: transparent;
  border-radius: 50%;
  font-size: 13px;
  color: #1d2939;
  cursor: pointer;
}

.add-date-cell:hover {
  background: #f2f4f7;
}

.add-date-cell.is-outside {
  color: #c4ccd6;
}

.add-date-cell.is-today {
  background: #dbeafe;
  color: #0066ff;
  font-weight: 600;
}

.add-date-cell.is-selected {
  background: #0066ff;
  color: #ffffff;
  font-weight: 600;
}

.add-time-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px solid #f2f4f7;
}

.add-time-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  font-weight: 500;
  color: #344054;
}

.add-time-input {
  border: 1px solid #d0d5dd;
  border-radius: 8px;
  padding: 6px 8px;
  font-size: 13px;
  color: #1d2939;
  background: #ffffff;
}

.add-date-actions {
  display: flex;
  gap: 8px;
  margin-top: 14px;
}

.add-date-clear,
.add-date-ok {
  flex: 1;
  height: 36px;
  border-radius: 9px;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
}

.add-date-clear {
  border: 1px solid #d0d5dd;
  background: #ffffff;
  color: #344054;
}

.add-date-ok {
  border: none;
  background: #0066ff;
  color: #ffffff;
}

.add-date-ok:hover { background: #0052cc; }

.add-more-menu {
  position: absolute;
  right: 0;
  top: calc(100% + 8px);
  z-index: 40;
  width: 240px;
  max-width: calc(100vw - 32px);
  background: #ffffff;
  border: 1px solid #e4e7ec;
  border-radius: 14px;
  box-shadow: 0 16px 36px rgba(16, 24, 40, 0.14);
  padding: 6px;
}

.add-more-section-title {
  padding: 8px 10px 6px;
  font-size: 11px;
  font-weight: 600;
  color: #98a2b3;
}

.add-more-item {
  width: 100%;
  min-height: 38px;
  padding: 7px 10px;
  border: none;
  border-radius: 9px;
  background: transparent;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  font-weight: 500;
  color: #344054;
  text-align: left;
  cursor: pointer;
}

.add-more-item:hover {
  background: #f2f4f7;
}

.add-more-item.is-active {
  color: #0066ff;
}

.add-more-icon {
  flex: none;
  font-size: 15px;
}

.add-more-text {
  flex: 1;
}

.add-more-badge {
  font-size: 10px;
  font-weight: 600;
  color: #98a2b3;
  background: #f2f4f7;
  border-radius: 999px;
  padding: 2px 7px;
}

.add-more-empty {
  margin: 4px 10px 8px;
  font-size: 12px;
  color: #98a2b3;
}

.add-more-divider {
  height: 1px;
  background: #f2f4f7;
  margin: 6px 4px;
}

.task-list {
  width: 100%;
  margin-top: 20px;
}

.task-row {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 42px;
  padding: 9px 10px 10px;
  background: #ffffff;
  border-bottom: 1px solid #f0f2f5;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.task-row:hover {
  background: #f8f9fb;
}

.task-row.is-selected {
  background: #f2f4f7;
}

.task-row.is-completed .task-title {
  color: #98a2b3;
  text-decoration: line-through;
}

.task-check {
  width: 17px;
  height: 17px;
  flex: none;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #ffffff;
  border: 1.5px solid #c4ccd6;
  border-radius: 4px;
  color: #ffffff;
  cursor: pointer;
  transition: border-color 0.15s ease, background-color 0.15s ease;
}

.task-check:hover {
  border-color: #0066ff;
}

.task-check.is-checked {
  background: #0066ff;
  border-color: #0066ff;
}

/* Panel detail task (kanan, resize 320–640px) */
.task-detail-panel {
  position: relative;
  height: 100%;
  flex-shrink: 0;
  background: #ffffff;
  border-left: 1px solid #eaecf0;
  display: flex;
  flex-direction: column;
  min-width: 320px;
  max-width: 640px;
  overflow: hidden;
}

.detail-resize-handle {
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 16px;
  margin-left: -8px;
  cursor: col-resize;
  z-index: 5;
  touch-action: none;
}

.detail-resize-handle::after {
  content: '';
  position: absolute;
  left: 50%;
  top: 0;
  bottom: 0;
  width: 3px;
  transform: translateX(-50%);
  border-radius: 999px;
  background: transparent;
  transition: background-color 0.15s ease;
}

.detail-resize-handle:hover::after,
.detail-resize-handle:focus-visible::after {
  background: rgba(0, 102, 255, 0.45);
}

.detail-resize-handle:focus-visible {
  outline: none;
}

.mobile-menu-backdrop {
  display: none;
}

.header-menu-icon {
  border: none;
  background: transparent;
  font: inherit;
}

@media (max-width: 768px) {
  .dashboard-mockup {
    position: relative;
  }

  .icon-rail {
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    z-index: 60;
    transform: translateX(-100%);
    transition: transform 0.22s ease;
    box-shadow: none;
  }

  .nav-sidebar {
    position: fixed;
    left: 54px;
    top: 0;
    bottom: 0;
    z-index: 59;
    width: min(240px, calc(100vw - 54px));
    transform: translateX(calc(-100% - 54px));
    transition: transform 0.22s ease;
    box-shadow: none;
  }

  .dashboard-mockup.is-mobile-menu-open .icon-rail {
    transform: translateX(0);
    box-shadow: none;
  }

  .dashboard-mockup.is-mobile-menu-open .nav-sidebar {
    transform: translateX(0);
    box-shadow: none;
  }

  .dashboard-mockup.is-mobile-menu-open .mobile-menu-backdrop {
    display: block;
    position: fixed;
    inset: 0;
    z-index: 58;
    background: rgba(16, 24, 40, 0.32);
  }

  .main-content {
    padding: 16px 16px 20px;
  }

  .task-detail-panel {
    position: fixed;
    inset: 0;
    z-index: 70;
    width: 100vw !important;
    min-width: 0;
    max-width: none;
    border-left: none;
    box-shadow: none;
  }

  .detail-resize-handle {
    display: none;
  }

  .detail-back-btn {
    display: inline-flex;
  }
}

.detail-back-btn {
  display: none;
}

.detail-topbar {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-bottom: 1px solid #f2f4f7;
  flex-shrink: 0;
}

.detail-check {
  width: 18px;
  height: 18px;
  flex: none;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #ffffff;
  border: 1.5px solid #c4ccd6;
  border-radius: 5px;
  color: #ffffff;
  cursor: pointer;
}

.detail-check:hover { border-color: #0066ff; }
.detail-check.is-checked { background: #0066ff; border-color: #0066ff; }

.detail-sep {
  width: 1px;
  height: 16px;
  background: #eaecf0;
  flex: none;
}

.detail-due-label {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 500;
  color: #344054;
  cursor: pointer;
}

.detail-due-label.is-overdue { color: #e11d48; }

.detail-date-input {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
}

.detail-spacer { flex: 1; }

.detail-icon-btn {
  width: 28px;
  height: 28px;
  flex: none;
  padding: 0;
  border: none;
  border-radius: 7px;
  background: transparent;
  color: #667085;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.detail-icon-btn:hover { background: #f2f4f7; color: #101828; }

.detail-body {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  padding: 18px 20px;
}

.detail-title-input {
  width: 100%;
  border: none;
  outline: none;
  padding: 0;
  font-size: 18px;
  font-weight: 700;
  color: #101828;
  background: transparent;
}

.detail-title-input::placeholder { color: #98a2b3; }

.detail-desc-input {
  width: 100%;
  margin-top: 12px;
  border: none;
  outline: none;
  resize: none;
  overflow-y: auto;
  padding: 0;
  font-size: 14px;
  line-height: 1.55;
  color: #344054;
  background: transparent;
}

.detail-desc-input::placeholder { color: #b8c0cc; }

.detail-error {
  margin: 14px 0 0;
  font-size: 13px;
  color: #dc2626;
}

.detail-status {
  margin: 14px 0 0;
  font-size: 12px;
  color: #98a2b3;
}

.detail-status.is-dirty { color: #b54708; }
.detail-status.is-saved { color: #067647; }

.detail-footer {
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 12px 16px;
  border-top: 1px solid #f2f4f7;
  font-size: 13px;
  font-weight: 500;
  color: #344054;
}

.detail-footer-left { display: inline-flex; align-items: center; gap: 6px; min-width: 0; }
.detail-footer-mid { display: inline-flex; align-items: center; gap: 10px; margin-left: auto; }
.detail-footer-actions { display: inline-flex; align-items: center; gap: 14px; color: #667085; }
.detail-footer-icon { display: inline-flex; align-items: center; cursor: pointer; }
.detail-footer-icon:hover { color: #101828; }

.detail-save-state {
  font-size: 12px;
  font-weight: 500;
  color: #98a2b3;
  white-space: nowrap;
}

.detail-save-state.is-dirty { color: #b54708; }
.detail-save-state.is-saved { color: #067647; }

.detail-save-btn {
  height: 32px;
  padding: 0 16px;
  border: none;
  border-radius: 9px;
  background: #0066ff;
  color: #ffffff;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.detail-save-btn:hover:not(:disabled) { background: #0052cc; }

.detail-save-btn:disabled {
  background: #eaecf0;
  color: #98a2b3;
  cursor: not-allowed;
}

.task-title {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  font-size: 14px;
  font-weight: 400;
  color: #1d2939;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.task-due {
  flex: none;
  font-size: 12px;
  font-weight: 500;
  color: #667085;
  white-space: nowrap;
}

.task-due.is-overdue,
.task-due.is-today-due {
  color: #e11d48;
}

.empty-state {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
}

.empty-illustration {
  width: 104px;
  height: 104px;
  border-radius: 22px;
  background-color: #eff6ff;
  position: relative;
  margin-bottom: 18px;
}

.soft-circle {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background-color: #dbeafe;
  position: absolute;
  top: 20px;
  left: 20px;
}

.vivid-blue-card {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background-color: #0066ff;
  position: absolute;
  bottom: 22px;
  right: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.empty-state h2 {
  font-size: 15px;
  font-weight: 700;
  color: #101828;
  margin: 0 0 6px 0;
}

.empty-state p {
  font-size: 12px;
  color: #98a2b3;
  margin: 0;
}

.fab-circle {
  position: absolute;
  right: 26px;
  bottom: 24px;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background-color: #ffffff;
  border: 1px solid #f2f4f7;
  box-shadow: 0 6px 18px rgba(16, 24, 40, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

/* CALENDAR MONTH VIEW (SESUAI REFERENSI, KOTAK KOSONG) */
.cal-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
  flex-shrink: 0;
}

.cal-title-group {
  display: flex;
  align-items: center;
  gap: 10px;
}

.cal-title-badge {
  width: 16px;
  height: 16px;
  border-radius: 4px;
  background: #d0d5dd;
}

.cal-month-title {
  margin: 0;
  font-size: 20px;
  font-weight: 700;
  color: #101828;
  letter-spacing: -0.02em;
}

.cal-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.cal-icon-btn {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: 1px solid #eaecf0;
  background: #f9fafb;
  color: #344054;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.cal-icon-btn:hover {
  background: #eef2f6;
}

.cal-dropdown-wrap {
  position: relative;
}

.cal-dropdown-btn {
  height: 32px;
  padding: 0 11px;
  border-radius: 8px;
  border: 1px solid #eaecf0;
  background: #f9fafb;
  color: #344054;
  font-size: 12px;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
}

.cal-dropdown-menu {
  position: absolute;
  right: 0;
  top: 38px;
  z-index: 20;
  min-width: 132px;
  background: #ffffff;
  border: 1px solid #e4e7ec;
  border-radius: 10px;
  box-shadow: 0 10px 24px rgba(16, 24, 40, 0.12);
  padding: 4px;
  display: flex;
  flex-direction: column;
}

.cal-dropdown-item {
  border: none;
  background: transparent;
  border-radius: 7px;
  padding: 7px 10px;
  text-align: left;
  font-size: 12px;
  font-weight: 500;
  color: #344054;
  cursor: pointer;
}

.cal-dropdown-item:hover,
.cal-dropdown-item.is-active {
  background: #eff6ff;
  color: #0066ff;
}

.cal-stepper {
  height: 32px;
  border-radius: 8px;
  border: 1px solid #eaecf0;
  background: #f9fafb;
  display: inline-flex;
  align-items: center;
  overflow: hidden;
}

.cal-stepper-btn,
.cal-stepper-today {
  height: 100%;
  border: none;
  background: transparent;
  color: #344054;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.cal-stepper-btn {
  width: 28px;
}

.cal-stepper-today {
  padding: 0 10px;
}

.cal-stepper-btn:hover,
.cal-stepper-today:hover {
  background: #eef2f6;
}

.cal-month-board {
  flex: 1;
  min-height: 0;
  display: flex;
  flex-direction: column;
  border-top: 1px solid #eaecf0;
}

.cal-weekdays {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  border-bottom: 1px solid #eaecf0;
}

.cal-weekday {
  padding: 10px 0 8px;
  text-align: center;
  font-size: 11px;
  font-weight: 500;
  color: #667085;
}

.cal-grid {
  flex: 1;
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  grid-template-rows: repeat(6, 1fr);
}

.cal-cell {
  border: none;
  border-bottom: 1px solid #f2f4f7;
  background: #ffffff;
  padding: 8px 10px;
  display: flex;
  align-items: flex-start;
  justify-content: flex-start;
  text-align: left;
  cursor: pointer;
  transition: background-color 0.12s ease;
}

.cal-cell:hover {
  background: #f9fbff;
}

.cal-cell.is-selected {
  background: #f5f9ff;
}

.cal-date-label {
  min-width: 22px;
  height: 22px;
  padding: 0 4px;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 500;
  color: #101828;
}

.cal-cell.is-outside .cal-date-label {
  color: #b8c0cc;
  font-weight: 400;
}

.cal-cell.is-today .cal-date-label {
  background: #0066ff;
  color: #ffffff;
  font-weight: 600;
}

.cal-fab {
  position: fixed;
  right: 26px;
  bottom: 24px;
  width: 52px;
  height: 52px;
  border-radius: 50%;
  border: 1px solid #eaecf0;
  background: #ffffff;
  box-shadow: 0 8px 24px rgba(16, 24, 40, 0.12);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 15;
}

.cal-fab-inner {
  width: 18px;
  height: 18px;
  border-radius: 4px;
  background: #0066ff;
}

/* MODAL SEARCH (DI TENGAH LAYAR) */
.search-backdrop {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(16, 24, 40, 0.32);
  backdrop-filter: blur(3px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.search-modal {
  width: 100%;
  max-width: 720px;
  min-height: 460px;
  max-height: 82vh;
  background: #ffffff;
  border-radius: 18px;
  box-shadow: 0 24px 60px rgba(16, 24, 40, 0.2);
  border: 1px solid #eaecf0;
  padding: 24px 28px;
  display: flex;
  flex-direction: column;
}

.search-input-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 6px 4px 12px;
  border-bottom: 2px solid #0066ff;
}

.search-leading-icon { color: #667085; flex-shrink: 0; }

.search-input {
  flex: 1;
  border: none;
  outline: none;
  font-size: 16px;
  color: #101828;
  background: transparent;
}

.search-close-btn {
  width: 32px;
  height: 32px;
  border: none;
  border-radius: 8px;
  background: transparent;
  color: #667085;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.search-close-btn:hover { background: #f2f4f7; color: #101828; }

.search-filters {
  display: flex;
  gap: 8px;
  margin-top: 16px;
}

.filter-chip {
  height: 32px;
  padding: 0 14px;
  border-radius: 9px;
  border: 1px solid #e4e7ec;
  background: #ffffff;
  color: #344054;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
}

.filter-chip.is-active {
  background: #eff6ff;
  border-color: #93c5fd;
  color: #0066ff;
  font-weight: 600;
}

.search-body {
  flex: 1;
  overflow-y: auto;
  margin-top: 20px;
  display: flex;
  flex-direction: column;
}

.search-empty {
  flex: 1;
  min-height: 280px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  gap: 8px;
}

.search-illustration {
  position: relative;
  width: 148px;
  height: 108px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 6px;
}

.search-blob {
  position: absolute;
  width: 124px;
  height: 86px;
  border-radius: 46% 54% 48% 52% / 55% 42% 58% 45%;
  background: #f2f6ff;
  z-index: 0;
}

.search-art-svg { position: relative; z-index: 1; }

.search-empty-title { margin: 0; font-size: 14px; font-weight: 600; color: #344054; }
.search-empty-hint { font-size: 12px; color: #98a2b3; }
.search-empty-hint kbd {
  padding: 1px 6px;
  border-radius: 5px;
  border: 1px solid #d0d5dd;
  background: #f9fafb;
  font-size: 11px;
  color: #344054;
}

.search-results { display: flex; flex-direction: column; gap: 6px; }

.result-group-title {
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #98a2b3;
  margin: 10px 0 4px;
}

.result-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid #f2f4f7;
  background: #fcfcfd;
}

.result-dot { width: 8px; height: 8px; border-radius: 50%; background: #0066ff; }

.result-pill {
  min-width: 24px;
  height: 24px;
  padding: 0 6px;
  border-radius: 999px;
  background: #eff6ff;
  color: #0066ff;
  font-size: 12px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.result-meta { display: flex; flex-direction: column; }
.result-meta strong { font-size: 13px; color: #101828; }
.result-meta small { font-size: 12px; color: #667085; }

</style>
