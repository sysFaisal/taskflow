<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { logout } from '../api/auth'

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

// State modal Search
const isSearchOpen = ref(false)
const searchQuery = ref('')
const activeSearchFilter = ref('all') // 'all' | 'task' | 'list'
const searchInputRef = ref(null)

const listsData = ref([
  { id: 'welcome', name: 'Welcome', count: 3, colorClass: 'list-blue' },
  { id: 'study', name: 'Study', count: 1, colorClass: 'list-indigo' },
  { id: 'shopping', name: 'Shopping', count: 0, colorClass: 'list-emerald' },
  { id: 'work', name: 'Work', count: 0, colorClass: 'list-amber' },
])

// Format helper YYYY-MM-DD (lokal)
const toDateKey = (date) => {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const todayObj = new Date()
const todayKey = toDateKey(todayObj)

const currentMonthDate = ref(new Date(todayObj.getFullYear(), todayObj.getMonth(), 1))
const selectedDateKey = ref(todayKey)
const calendarViewMode = ref('Month')
const showViewDropdown = ref(false)

// State dropdown menu dummy pada tiap item Lists
const openListMenuId = ref(null)
const listMenuStyle = ref({})
const listMenuActions = ['Edit', 'Duplicate', 'Delete']

const closeListMenu = () => {
  openListMenuId.value = null
}

const toggleListMenu = (listId, event) => {
  if (openListMenuId.value === listId) {
    closeListMenu()
    return
  }
  const rect = event.currentTarget.getBoundingClientRect()
  openListMenuId.value = listId
  listMenuStyle.value = {
    top: `${rect.bottom + 4}px`,
    left: `${rect.left}px`,
  }
}

const handleDummyListAction = () => {
  // Dummy kosongan: sementara hanya menutup dropdown
  closeListMenu()
}

// Dikosongkan sesuai permintaan agar kotak jadwal tugas di kalender kosong
const tasksData = ref([])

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
  closeListMenu()
}

const openTasks = () => {
  activeTab.value = 'tasks'
  showViewDropdown.value = false
  closeListMenu()
}

const openSearch = async () => {
  isSearchOpen.value = true
  showViewDropdown.value = false
  closeListMenu()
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
    closeListMenu()
    if (isSearchOpen.value) closeSearch()
  }
}

const handleOutsideClick = (e) => {
  if (
    openListMenuId.value &&
    !e.target?.closest?.('.list-menu-trigger') &&
    !e.target?.closest?.('.list-dropdown-menu')
  ) {
    closeListMenu()
  }
}

watch(isSearchOpen, (open) => {
  if (!open) searchQuery.value = ''
})

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
  window.addEventListener('click', handleOutsideClick)
})
onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
  window.removeEventListener('click', handleOutsideClick)
})

const handleLogout = async () => {
  try {
    await logout()
  } catch {
    // Token mungkin sudah tidak valid; tetap bersihkan sesi lokal.
  } finally {
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    router.push('/login')
  }
}
</script>

<template>
  <div class="dashboard-mockup">
    <!-- 1. RAIL IKON PALING KIRI (GAYA TICKTICK) -->
    <aside class="icon-rail">
      <div class="rail-top">
        <!-- Avatar Profil User -->
        <div class="rail-avatar" :title="user?.username || 'Profile'">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="8" r="4" />
            <path d="M5 20c0-3.8 3.1-6.5 7-6.5s7 2.7 7 6.5" />
          </svg>
        </div>

        <!-- Ikon Tasks -->
        <button
          type="button"
          class="rail-icon rail-btn"
          :class="{ active: activeTab === 'tasks' && !isSearchOpen }"
          title="Tasks"
          aria-label="Tasks"
          @click="openTasks"
        >
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="18" height="18" rx="4" />
            <path d="M8 12.5l3 3 5.5-6" />
          </svg>
        </button>

        <!-- Ikon Kalender -->
        <button
          type="button"
          class="rail-icon rail-btn"
          :class="{ active: activeTab === 'calendar' && !isSearchOpen }"
          title="Calendar"
          aria-label="Calendar"
          @click="openCalendar"
        >
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="3" />
            <line x1="16" y1="2" x2="16" y2="6" />
            <line x1="8" y1="2" x2="8" y2="6" />
            <line x1="3" y1="10" x2="21" y2="10" />
          </svg>
        </button>

        <!-- Ikon Search (Kaca Pembesar) -->
        <button
          type="button"
          class="rail-icon rail-btn"
          :class="{ active: isSearchOpen }"
          title="Search"
          aria-label="Search"
          @click="openSearch"
        >
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="7" />
            <line x1="20" y1="20" x2="16.2" y2="16.2" />
          </svg>
        </button>

        <!-- Ikon About Us (Menuju halaman /about) -->
        <router-link
          to="/about"
          class="rail-icon rail-link"
          title="About Us"
          aria-label="About Us"
        >
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="9" />
            <line x1="12" y1="16" x2="12" y2="12" />
            <circle cx="12" cy="8" r="0.8" fill="currentColor" />
          </svg>
        </router-link>
      </div>

      <!-- Ikon Sync / Logout di Bawah -->
      <div class="rail-bottom">
        <div class="rail-icon" title="Sync">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 12a9 9 0 0 1-15.3 6.3L3 16" />
            <path d="M3 12a9 9 0 0 1 15.3-6.3L21 8" />
            <polyline points="21 3 21 8 16 8" />
            <polyline points="3 21 3 16 8 16" />
          </svg>
        </div>

        <button type="button" class="rail-icon rail-logout" title="Logout" @click="handleLogout">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <polyline points="16 17 21 12 16 7" />
            <line x1="21" y1="12" x2="9" y2="12" />
          </svg>
        </button>
      </div>
    </aside>

    <!-- 2. SIDEBAR NAVIGASI (TODAY, NEXT 7 DAYS, LISTS) -->
    <aside v-if="activeTab !== 'calendar'" class="nav-sidebar">
      <div class="sidebar-top">
        <!-- Menu Filter Waktu -->
        <div class="menu-group">
          <div class="menu-item" @click="openTasks">
            <span class="item-svg">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="3" />
                <line x1="3" y1="10" x2="21" y2="10" />
                <circle cx="12" cy="15" r="1.5" fill="currentColor" />
              </svg>
            </span>
            <span class="item-text">Today</span>
          </div>

          <div class="menu-item active" @click="openTasks">
            <span class="item-svg active-blue">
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
            class="menu-item list-menu-item"
            :class="{ 'is-menu-open': openListMenuId === list.id }"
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

            <button
              type="button"
              class="list-menu-trigger"
              title="List options"
              aria-label="List options"
              @click.stop="toggleListMenu(list.id, $event)"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                <circle cx="5" cy="12" r="1.8" />
                <circle cx="12" cy="12" r="1.8" />
                <circle cx="19" cy="12" r="1.8" />
              </svg>
            </button>
          </div>

          <div
            v-if="openListMenuId"
            class="list-dropdown-menu"
            :style="listMenuStyle"
            role="menu"
          >
            <button
              v-for="action in listMenuActions"
              :key="action"
              type="button"
              class="list-dropdown-item"
              role="menuitem"
              @click="handleDummyListAction"
            >
              {{ action }}
            </button>
          </div>
        </div>
      </div>

      <!-- Bagian Bawah Sidebar dengan Panah Kecil -->
      <div class="sidebar-footer">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#98a2b3" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="9 18 15 12 9 6" />
        </svg>
      </div>
    </aside>

    <!-- 3. AREA KONTEN UTAMA KANAN -->
    <main class="main-content" :class="{ 'is-calendar-mode': activeTab === 'calendar' }">
      <!-- MODE TASKS (NEXT 7 DAYS) -->
      <template v-if="activeTab === 'tasks'">
        <header class="content-header">
          <div class="header-left">
            <span class="header-menu-icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6" />
                <line x1="3" y1="12" x2="21" y2="12" />
                <line x1="3" y1="18" x2="21" y2="18" />
              </svg>
            </span>
            <h1>Next 7 Days</h1>
          </div>

          <div class="header-right">
            <span class="header-action-icon" title="Sort">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M7 15l5 5 5-5" />
                <path d="M7 9l5-5 5 5" />
              </svg>
            </span>
            <span class="header-action-icon" title="More options">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                <circle cx="5" cy="12" r="1.8" />
                <circle cx="12" cy="12" r="1.8" />
                <circle cx="19" cy="12" r="1.8" />
              </svg>
            </span>
          </div>
        </header>

        <div class="add-task-placeholder">
          <span class="placeholder-plus">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
              <line x1="12" y1="5" x2="12" y2="19" />
              <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
          </span>
          <span class="placeholder-text">Add task to "Inbox"</span>
        </div>

        <div class="empty-state">
          <div class="empty-illustration">
            <div class="soft-circle"></div>
            <div class="vivid-blue-card">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12.5l4.5 4.5L19 7.5" />
              </svg>
            </div>
          </div>
          <h2>No tasks for the next 7 days</h2>
          <p>Belum ada tugas terjadwal untuk 7 hari ke depan</p>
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

.menu-item:not(.active):hover {
  background-color: #eaecf0;
  color: #101828;
}

.menu-item.active {
  background-color: #e8f1ff;
  color: #0066ff;
  font-weight: 600;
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

.sidebar-footer {
  height: 44px;
  border-top: 1px solid #eaecf0;
  padding: 0 12px;
  display: flex;
  align-items: center;
  justify-content: flex-end;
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

.header-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.header-action-icon {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  color: #667085;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

/* Tasks Placeholder & Empty State */
.add-task-placeholder {
  width: 100%;
  height: 44px;
  background-color: #f2f4f7;
  border-radius: 10px;
  padding: 0 14px;
  display: flex;
  align-items: center;
  gap: 10px;
  color: #98a2b3;
  font-size: 13px;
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

/* Dropdown menu dummy pada item Lists */
.list-menu-item.is-menu-open {
  background-color: #eaecf0;
  color: #101828;
}

.list-menu-trigger {
  display: none;
  width: 24px;
  height: 24px;
  border: none;
  border-radius: 6px;
  background: transparent;
  color: #667085;
  align-items: center;
  justify-content: center;
  padding: 0;
  cursor: pointer;
  flex-shrink: 0;
}

.list-menu-trigger:hover {
  background-color: #d0d5dd;
  color: #101828;
}

.list-menu-item:hover .item-count,
.list-menu-item.is-menu-open .item-count {
  display: none;
}

.list-menu-item:hover .list-menu-trigger,
.list-menu-item.is-menu-open .list-menu-trigger {
  display: inline-flex;
}

.list-dropdown-menu {
  position: fixed;
  z-index: 50;
  min-width: 170px;
  background: #ffffff;
  border: 1px solid #e4e7ec;
  border-radius: 12px;
  box-shadow: 0 12px 28px rgba(16, 24, 40, 0.14);
  padding: 6px;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.list-dropdown-item {
  width: 100%;
  border: none;
  background: transparent;
  border-radius: 8px;
  padding: 8px 12px;
  text-align: left;
  font-size: 13px;
  font-weight: 500;
  color: #344054;
  cursor: pointer;
}

.list-dropdown-item:hover {
  background-color: #f2f4f7;
  color: #101828;
}
</style>