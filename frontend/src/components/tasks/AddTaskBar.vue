<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { createTask } from '../../api/task'
import { formatDueRelative, toDateKey, todayKey } from '../../utils/taskDate'

const props = defineProps({
  // Daftar kategori: [{ id, name }]
  categories: { type: Array, default: () => [] },
  // Kategori terpilih default (mis. view kategori); null = kategori pertama.
  defaultCategoryId: { type: [String, Number], default: null },
})

const emit = defineEmits(['created'])

// --- State form ---
const title = ref('')
const due = ref('') // YYYY-MM-DD
const time = ref('') // HH:mm
const categoryId = ref(props.defaultCategoryId ?? null)
const error = ref('')
const saving = ref(false)
const openPopover = ref(null) // null | 'date' | 'more'
const rootRef = ref(null)
const dateMonth = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1))

const selectedCategory = computed(() =>
  props.categories.find((c) => String(c.id) === String(categoryId.value)) ?? null
)

const categoryLabel = computed(
  () => selectedCategory.value?.name ?? props.categories[0]?.name ?? 'Inbox'
)

const dueLabel = computed(() => {
  if (!due.value) return ''
  return time.value
    ? `${formatDueRelative(due.value)}, ${time.value}`
    : formatDueRelative(due.value)
})

// --- Kalender popover ---
const dateCells = computed(() => {
  const year = dateMonth.value.getFullYear()
  const month = dateMonth.value.getMonth()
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

const monthLabel = computed(() =>
  dateMonth.value.toLocaleDateString('en-US', { month: 'long', year: 'numeric' })
)

const shiftMonth = (delta) => {
  dateMonth.value = new Date(dateMonth.value.getFullYear(), dateMonth.value.getMonth() + delta, 1)
}

const selectDate = (key) => {
  due.value = key
  const [y, m] = key.split('-').map(Number)
  dateMonth.value = new Date(y, m - 1, 1)
}

const clearDate = () => {
  due.value = ''
  time.value = ''
  openPopover.value = null
}

const togglePopover = (name) => {
  openPopover.value = openPopover.value === name ? null : name
  if (openPopover.value === 'date' && (due.value || time.value)) {
    const [y, m] = (due.value || todayKey).split('-').map(Number)
    dateMonth.value = new Date(y, m - 1, 1)
  }
}

const selectCategory = (id) => {
  categoryId.value = id
  openPopover.value = null
}

// --- Submit ---
const submit = async () => {
  const trimmed = title.value.trim()
  if (!trimmed || saving.value) return
  const catId = categoryId.value ?? props.categories[0]?.id
  if (!catId) {
    error.value = 'Belum ada kategori. Buat kategori dulu.'
    return
  }
  saving.value = true
  error.value = ''
  try {
    const dueDate = due.value ? `${due.value}T${time.value || '00:00'}:00` : null
    const res = await createTask({ title: trimmed, category_id: catId, due_date: dueDate })
    emit('created', res.data?.data ?? null)
    title.value = ''
    due.value = ''
    time.value = ''
    openPopover.value = null
  } catch (err) {
    error.value = err.response?.data?.message || 'Gagal menambah task. Coba lagi.'
  } finally {
    saving.value = false
  }
}

// --- Tutup popover: klik luar & Escape ---
const handleOutsideClick = (e) => {
  if (openPopover.value && rootRef.value && !rootRef.value.contains(e.target)) {
    openPopover.value = null
  }
}

const handleKeydown = (e) => {
  if (e.key === 'Escape' && openPopover.value) openPopover.value = null
}

watch(
  () => props.defaultCategoryId,
  (id) => {
    if (id != null) categoryId.value = id
  }
)

onMounted(() => {
  window.addEventListener('click', handleOutsideClick)
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('click', handleOutsideClick)
  window.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
  <div ref="rootRef" class="relative w-full">
    <form class="flex h-11 items-center gap-2 rounded-[10px] bg-fill pl-3.5 pr-2" @submit.prevent="submit">
      <span class="inline-flex shrink-0 items-center text-subtle" aria-hidden="true">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
          <line x1="12" y1="5" x2="12" y2="19" />
          <line x1="5" y1="12" x2="19" y2="12" />
        </svg>
      </span>
      <input
        v-model="title"
        type="text"
        class="min-w-0 flex-1 border-0 bg-transparent text-[13px] text-ink-2 outline-none placeholder:text-subtle"
        :placeholder="`Add task to &quot;${categoryLabel}&quot;`"
        aria-label="Judul task baru"
        maxlength="255"
        @keydown.enter.prevent="submit()"
      />
      <span v-if="dueLabel" class="max-w-[180px] shrink-0 truncate text-xs font-medium text-rose">{{ dueLabel }}</span>
      <span class="inline-flex shrink-0 items-center gap-0.5">
        <button
          type="button"
          class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent p-0 text-muted hover:bg-line-soft hover:text-ink"
          :class="{ 'text-brand': !!due, 'bg-line-soft text-ink': openPopover === 'date' }"
          title="Pilih tanggal"
          aria-label="Pilih tanggal"
          :aria-expanded="openPopover === 'date'"
          @click.stop="togglePopover('date')"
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
          class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent p-0 text-muted hover:bg-line-soft hover:text-ink"
          :class="{ 'bg-line-soft text-ink': openPopover === 'more' }"
          title="Pilihan lainnya"
          aria-label="Pilihan lainnya"
          :aria-expanded="openPopover === 'more'"
          @click.stop="togglePopover('more')"
        >
          <svg
            width="16"
            height="16"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.4"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="transition-transform duration-150"
            :class="{ 'rotate-180': openPopover === 'more' }"
          >
            <polyline points="6 9 12 15 18 9" />
          </svg>
        </button>
      </span>
    </form>

    <!-- Popover tanggal -->
    <div
      v-if="openPopover === 'date'"
      class="absolute right-0 top-full z-40 mt-2 w-[300px] max-w-[calc(100vw-32px)] rounded-[14px] border border-line-strong bg-white p-3.5 shadow-[0_16px_36px_rgba(16,24,40,0.14)]"
      role="dialog"
      aria-label="Pilih tanggal"
    >
      <div class="mb-2.5 flex items-center justify-between">
        <button
          type="button"
          class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-[7px] border-0 bg-transparent p-0 text-muted hover:bg-line-soft hover:text-ink"
          aria-label="Bulan sebelumnya"
          @click="shiftMonth(-1)"
        >
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6" /></svg>
        </button>
        <span class="text-sm font-semibold text-ink">{{ monthLabel }}</span>
        <button
          type="button"
          class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-[7px] border-0 bg-transparent p-0 text-muted hover:bg-line-soft hover:text-ink"
          aria-label="Bulan berikutnya"
          @click="shiftMonth(1)"
        >
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6" /></svg>
        </button>
      </div>
      <div class="grid grid-cols-7">
        <span v-for="(d, i) in ['S', 'M', 'T', 'W', 'T', 'F', 'S']" :key="i + d" class="py-1 text-center text-[11px] font-medium text-subtle">{{ d }}</span>
      </div>
      <div class="grid grid-cols-7">
        <button
          v-for="cell in dateCells"
          :key="cell.key"
          type="button"
          class="h-[34px] cursor-pointer rounded-full border-0 bg-transparent p-0 text-[13px] text-ink-2 hover:bg-fill"
          :class="{
            'text-cell-outside': !cell.inMonth,
            'bg-blue-soft font-semibold text-brand': cell.key === todayKey,
            'bg-brand font-semibold text-white': cell.key === due,
          }"
          @click="selectDate(cell.key)"
        >{{ cell.day }}</button>
      </div>
      <label class="mt-3 flex items-center justify-between gap-2.5 border-t border-line-soft pt-3">
        <span class="inline-flex items-center gap-2 text-[13px] font-medium text-body">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <polyline points="12 7 12 12 15.5 14" />
          </svg>
          Time
        </span>
        <input v-model="time" type="time" class="rounded-lg border border-line-input bg-white px-2 py-1.5 text-[13px] text-ink-2" aria-label="Jam task" />
      </label>
      <div class="mt-3.5 flex gap-2">
        <button type="button" class="h-9 flex-1 cursor-pointer rounded-[9px] border border-line-input bg-white text-[13px] font-medium text-body" @click="clearDate">Clear</button>
        <button type="button" class="h-9 flex-1 cursor-pointer rounded-[9px] border-0 bg-brand text-[13px] font-medium text-white hover:bg-brand-hover" @click="openPopover = null">OK</button>
      </div>
    </div>

    <!-- Menu kategori -->
    <div
      v-if="openPopover === 'more'"
      class="absolute right-0 top-full z-40 mt-2 w-[240px] max-w-[calc(100vw-32px)] rounded-[14px] border border-line-strong bg-white p-1.5 shadow-[0_16px_36px_rgba(16,24,40,0.14)]"
      role="menu"
      aria-label="Pilihan task"
    >
      <div class="px-2.5 pb-1.5 pt-2 text-[11px] font-semibold text-subtle">Category</div>
      <button
        v-for="cat in categories"
        :key="cat.id"
        type="button"
        class="flex min-h-[38px] w-full cursor-pointer items-center gap-2.5 rounded-[9px] border-0 bg-transparent px-2.5 py-[7px] text-left text-[13px] font-medium text-body hover:bg-line-soft"
        :class="{ 'text-brand': String(cat.id) === String(categoryId ?? categories[0]?.id) }"
        role="menuitemradio"
        :aria-checked="String(cat.id) === String(categoryId ?? categories[0]?.id)"
        @click="selectCategory(cat.id)"
      >
        <span class="shrink-0 text-[15px]" aria-hidden="true">👋</span>
        <span class="flex-1">{{ cat.name }}</span>
        <svg v-if="String(cat.id) === String(categoryId ?? categories[0]?.id)" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5" /></svg>
      </button>
      <p v-if="!categories.length" class="mx-2.5 mb-2 mt-1 text-xs text-subtle">Belum ada kategori.</p>
      <div class="mx-1 my-1.5 h-px bg-line-soft"></div>
      <button
        type="button"
        class="flex w-full cursor-pointer items-center gap-2.5 rounded-[9px] border-0 bg-transparent px-2.5 py-[7px] text-left text-[13px] font-medium text-body hover:bg-line-soft"
        role="menuitem"
        title="Pemilihan icon belum tersedia"
        aria-label="Icon (belum tersedia)"
        @click="error = 'Pemilihan icon belum tersedia.'"
      >
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
          <circle cx="12" cy="12" r="9" />
          <circle cx="12" cy="8" r="0.8" fill="currentColor" />
          <path d="M12 11v5" />
        </svg>
        <span class="flex-1">Icon</span>
        <span class="rounded-full bg-line-soft px-[7px] py-0.5 text-[10px] font-semibold text-subtle">Soon</span>
      </button>
    </div>

    <p v-if="error" class="mx-0.5 mt-2 text-xs text-danger" role="alert">{{ error }}</p>
  </div>
</template>
