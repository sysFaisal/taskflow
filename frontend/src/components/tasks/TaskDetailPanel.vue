<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { deleteTask, updateTask } from '../../api/task'
import { formatDueRelative, isOverdue } from '../../utils/taskDate'

const props = defineProps({
  // Task aktif bentuk normalisasi (utils/task.js normalizeTask).
  task: { type: Object, required: true },
})

const emit = defineEmits(['close', 'toggle', 'updated', 'deleted', 'set-status'])

// --- State form ---
const title = ref('')
const desc = ref('')
const due = ref('')
const error = ref('')
const saving = ref(false)
const savedAt = ref(null)
const baseline = ref({ title: '', description: '', due: '' })
const descRef = ref(null)
const titleInputRef = ref(null)

const setBaseline = () => {
  baseline.value = { title: title.value, description: desc.value, due: due.value }
}

const syncForm = (task) => {
  title.value = task.title ?? ''
  desc.value = task.description ?? ''
  due.value = task.dueDate ? String(task.dueDate).slice(0, 10) : ''
  error.value = ''
  savedAt.value = null
  setBaseline()
}

// True bila form berbeda dari nilai terakhir tersimpan/dimuat.
const isDirty = computed(
  () =>
    title.value !== baseline.value.title ||
    desc.value !== baseline.value.description ||
    due.value !== baseline.value.due
)

// Resync form hanya saat berpindah task (bukan saat parent mengganti
// objek task yang sama setelah simpan, agar status "Tersimpan" tidak hilang).
watch(
  () => props.task?.id,
  () => {
    if (props.task) syncForm(props.task)
  },
  { immediate: true }
)

// --- Resize lebar panel (320–640px) ---
const width = ref(360)
const MIN = 320
const MAX = 640
const resizing = ref(false)
const startX = ref(0)
const startW = ref(360)
let pointerId = null
let handleEl = null

const startResize = (event) => {
  if (event.button !== undefined && event.button !== 0) return
  resizing.value = true
  startX.value = event.clientX
  startW.value = width.value
  pointerId = event.pointerId
  handleEl = event.currentTarget
  try {
    event.currentTarget.setPointerCapture(event.pointerId)
  } catch {
    // Browser lama: fallback listener window.
  }
  document.body.style.cursor = 'col-resize'
  document.body.style.userSelect = 'none'
  event.preventDefault()
}

const onResizeMove = (event) => {
  if (!resizing.value) return
  if (pointerId !== null && event.pointerId !== undefined && event.pointerId !== pointerId) return
  const next = startW.value + (startX.value - event.clientX)
  width.value = Math.min(MAX, Math.max(MIN, next))
}

const endResize = (event) => {
  if (!resizing.value) return
  if (pointerId !== null && event?.pointerId !== undefined && event.pointerId !== pointerId) return
  resizing.value = false
  try {
    if (handleEl?.hasPointerCapture?.(pointerId)) {
      handleEl.releasePointerCapture(pointerId)
    }
  } catch {
    // Capture sudah lepas, abaikan.
  }
  pointerId = null
  handleEl = null
  document.body.style.cursor = ''
  document.body.style.userSelect = ''
}

// --- Simpan & hapus ---
const save = async () => {
  const task = props.task
  if (!task || saving.value) return false
  if (!isDirty.value) return true
  const trimmed = title.value.trim()
  if (!trimmed) {
    error.value = 'Judul tidak boleh kosong.'
    return false
  }
  const taskId = task.id
  const payload = {
    title: trimmed,
    description: desc.value.trim() || null,
    due_date: due.value || null,
  }
  saving.value = true
  error.value = ''
  try {
    const res = await updateTask(taskId, payload)
    const updated = res.data?.data
    emit('updated', {
      ...task,
      title: updated?.title ?? payload.title,
      description: updated?.description ?? payload.description,
      dueDate: updated?.due_date ?? payload.due_date,
    })
    // Hanya update baseline bila user masih di task yang sama.
    if (String(props.task?.id) === String(taskId)) {
      setBaseline()
      savedAt.value = new Date()
    }
    return true
  } catch (err) {
    if (String(props.task?.id) === String(taskId)) {
      error.value = err.response?.data?.message || 'Gagal menyimpan task. Coba lagi.'
    }
    return false
  } finally {
    saving.value = false
  }
}

const remove = async () => {
  const task = props.task
  if (!task) return
  try {
    await deleteTask(task.id)
    emit('deleted', task.id)
  } catch {
    error.value = 'Gagal menghapus task. Coba lagi.'
  }
}

// --- Menu status (Trash / Completed / Delete) di samping tanggal ---
const showStatusMenu = ref(false)

const setStatusFromMenu = (status) => {
  showStatusMenu.value = false
  emit('set-status', props.task, status)
}

const deleteFromMenu = () => {
  showStatusMenu.value = false
  remove()
}

// Autosize textarea deskripsi.
const autosize = () => {
  const el = descRef.value
  if (!el) return
  el.style.height = 'auto'
  el.style.height = `${Math.min(el.scrollHeight, 420)}px`
}

watch(desc, () => nextTick(autosize))

// --- Mobile: panel jadi fullscreen ---
const isMobile = ref(false)
let mediaQuery = null
const onMediaChange = (e) => {
  isMobile.value = e.matches
}

// Escape menutup menu status dulu, baru panel.
const handleKeydown = (e) => {
  if (e.key === 'Escape') {
    if (showStatusMenu.value) {
      showStatusMenu.value = false
      return
    }
    emit('close')
  }
}

onMounted(async () => {
  mediaQuery = window.matchMedia('(max-width: 768px)')
  isMobile.value = mediaQuery.matches
  mediaQuery.addEventListener('change', onMediaChange)
  window.addEventListener('keydown', handleKeydown)
  await nextTick()
  autosize()
  titleInputRef.value?.focus()
  titleInputRef.value?.select()
})

onBeforeUnmount(() => {
  mediaQuery?.removeEventListener('change', onMediaChange)
  window.removeEventListener('keydown', handleKeydown)
  endResize()
})
</script>

<template>
  <aside
    class="relative flex h-full shrink-0 flex-col overflow-hidden border-l border-line bg-white min-w-[320px] max-w-[640px] max-md:fixed max-md:inset-0 max-md:z-[70] max-md:w-screen max-md:min-w-0 max-md:max-w-none max-md:border-l-0"
    :style="isMobile ? undefined : { width: `${width}px` }"
    aria-label="Detail task"
  >
    <!-- Handle resize (desktop) -->
    <div
      class="group absolute bottom-0 left-0 top-0 z-[5] -ml-2 w-4 cursor-col-resize touch-none max-md:hidden"
      role="separator"
      aria-orientation="vertical"
      aria-label="Resize detail panel"
      tabindex="0"
      @pointerdown="startResize"
      @pointermove="onResizeMove"
      @pointerup="endResize"
      @pointercancel="endResize"
      @lostpointercapture="endResize"
      @keydown.left.prevent="width = Math.max(MIN, width - 16)"
      @keydown.right.prevent="width = Math.min(MAX, width + 16)"
    >
      <span
        class="absolute bottom-0 left-1/2 top-0 w-[3px] -translate-x-1/2 rounded-full bg-transparent transition-colors duration-150 group-hover:bg-[rgba(0,102,255,0.45)] group-focus-visible:bg-[rgba(0,102,255,0.45)]"
      ></span>
    </div>

    <!-- Topbar -->
    <div class="flex shrink-0 items-center gap-2.5 border-b border-line-soft px-4 py-3">
      <button
        type="button"
        class="hidden h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-[7px] border-0 bg-transparent p-0 text-muted hover:bg-line-soft hover:text-ink max-md:inline-flex"
        title="Kembali"
        aria-label="Kembali ke daftar task"
        @click="emit('close')"
      >
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="15 18 9 12 15 6" />
        </svg>
      </button>

      <button
        type="button"
        class="inline-flex h-[18px] w-[18px] shrink-0 cursor-pointer items-center justify-center rounded-[5px] border-[1.5px] border-cell-outside bg-white p-0 text-white hover:border-brand"
        :class="{ 'border-brand bg-brand': task.status === 'completed' }"
        :aria-label="task.status === 'completed' ? 'Mark as not completed' : 'Mark as completed'"
        @click="emit('toggle', task)"
      >
        <svg v-if="task.status === 'completed'" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 12.5l5 5L20 6.5" />
        </svg>
      </button>

      <span class="h-4 w-px shrink-0 bg-line" aria-hidden="true"></span>

      <label
        class="relative inline-flex cursor-pointer items-center gap-1.5 text-[13px] font-medium text-body"
        :class="{ 'text-rose': due && isOverdue(due) }"
      >
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
          <rect x="3" y="4" width="18" height="18" rx="3" />
          <line x1="16" y1="2" x2="16" y2="6" />
          <line x1="8" y1="2" x2="8" y2="6" />
          <line x1="3" y1="10" x2="21" y2="10" />
        </svg>
        <span>{{ due ? formatDueRelative(due) : 'No date' }}</span>
        <input v-model="due" type="date" class="absolute inset-0 h-full w-full cursor-pointer opacity-0" aria-label="Due date" @change="save" />
      </label>

      <span class="flex-1"></span>

      <!-- Menu status (di posisi icon hapus lama): trash / completed / delete -->
      <div class="relative">
        <button
          type="button"
          class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-[7px] border-0 bg-transparent p-0 text-muted hover:bg-line-soft hover:text-ink"
          :class="{ 'bg-line-soft text-ink': showStatusMenu }"
          title="Opsi task"
          aria-label="Opsi task"
          @click="showStatusMenu = !showStatusMenu"
        >
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="8" y1="6" x2="21" y2="6" />
            <line x1="8" y1="12" x2="21" y2="12" />
            <line x1="8" y1="18" x2="21" y2="18" />
            <line x1="3" y1="6" x2="3.01" y2="6" />
            <line x1="3" y1="12" x2="3.01" y2="12" />
            <line x1="3" y1="18" x2="3.01" y2="18" />
          </svg>
        </button>

        <template v-if="showStatusMenu">
          <div class="fixed inset-0 z-10" @click="showStatusMenu = false"></div>
          <div
            class="absolute right-0 top-9 z-20 flex w-52 flex-col rounded-[10px] border border-line bg-white p-1 shadow-[0_10px_24px_rgba(16,24,40,0.12)]"
            role="menu"
          >
            <button
              type="button"
              class="flex cursor-pointer items-center gap-2.5 rounded-[7px] border-0 bg-transparent px-2.5 py-2 text-left text-[13px] font-medium text-body hover:bg-line-soft hover:text-ink"
              role="menuitem"
              @click="setStatusFromMenu('trash')"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-muted">
                <path d="M3 6h18" />
                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
              </svg>
              Masukan ke Trash
            </button>
            <button
              type="button"
              class="flex cursor-pointer items-center gap-2.5 rounded-[7px] border-0 bg-transparent px-2.5 py-2 text-left text-[13px] font-medium text-body hover:bg-line-soft hover:text-ink"
              role="menuitem"
              @click="setStatusFromMenu('completed')"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-muted">
                <rect x="3" y="3" width="18" height="18" rx="4" />
                <path d="M8.5 12.5l2.5 2.5 4.5-5" />
              </svg>
              Masukan ke Completed
            </button>
            <button
              type="button"
              class="flex cursor-pointer items-center gap-2.5 rounded-[7px] border-0 bg-transparent px-2.5 py-2 text-left text-[13px] font-medium text-rose-600 hover:bg-rose-50"
              role="menuitem"
              @click="deleteFromMenu"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                <path d="M3 6h18" />
                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                <line x1="10" y1="11" x2="10" y2="17" />
                <line x1="14" y1="11" x2="14" y2="17" />
              </svg>
              Delete
            </button>
          </div>
        </template>
      </div>

      <button type="button" class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-[7px] border-0 bg-transparent p-0 text-muted hover:bg-line-soft hover:text-ink" title="Tutup (Esc)" aria-label="Tutup detail" @click="emit('close')">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
          <line x1="18" y1="6" x2="6" y2="18" />
          <line x1="6" y1="6" x2="18" y2="18" />
        </svg>
      </button>
    </div>

    <!-- Body -->
    <div class="min-h-0 flex-1 overflow-y-auto px-5 py-[18px]">
      <input
        ref="titleInputRef"
        v-model="title"
        type="text"
        class="w-full border-0 bg-transparent p-0 text-lg font-bold text-ink outline-none placeholder:text-subtle"
        placeholder="Task title"
        aria-label="Judul task"
        @blur="save"
        @keydown.enter.prevent="save(); $event.target.blur()"
      />
      <textarea
        ref="descRef"
        v-model="desc"
        class="mt-3 w-full resize-none overflow-y-auto border-0 bg-transparent p-0 text-sm leading-[1.55] text-body outline-none placeholder:text-disabled"
        placeholder="Write something or type / for commands"
        aria-label="Deskripsi task"
        rows="3"
        @blur="save"
      ></textarea>
      <p v-if="error" class="mt-3.5 text-[13px] text-danger" role="alert">{{ error }}</p>
      <p v-else-if="saving" class="mt-3.5 text-xs text-subtle">Menyimpan…</p>
      <p v-else-if="isDirty" class="mt-3.5 text-xs text-warn">Perubahan belum disimpan</p>
      <p v-else-if="savedAt" class="mt-3.5 text-xs text-success">Tersimpan</p>
    </div>

    <!-- Footer -->
    <div class="flex shrink-0 items-center justify-between gap-2.5 border-t border-line-soft px-4 py-3 text-[13px] font-medium text-body">
      <span class="inline-flex min-w-0 items-center gap-1.5 truncate" :title="task.categoryName || 'Tanpa kategori'">
        <span aria-hidden="true">👋</span> {{ task.categoryName || 'Tanpa kategori' }}
      </span>
      <span class="ml-auto inline-flex items-center gap-2.5">
        <span v-if="saving" class="whitespace-nowrap text-xs font-medium text-subtle">Menyimpan…</span>
        <span v-else-if="isDirty" class="whitespace-nowrap text-xs font-medium text-warn">Belum disimpan</span>
        <span v-else-if="savedAt" class="whitespace-nowrap text-xs font-medium text-success">✓ Tersimpan</span>
        <button
          type="button"
          class="h-8 cursor-pointer rounded-[9px] border-0 bg-brand px-4 text-[13px] font-semibold text-white hover:bg-brand-hover disabled:cursor-not-allowed disabled:bg-line-soft disabled:text-subtle"
          :disabled="saving || !isDirty"
          @mousedown.prevent
          @click="save"
        >Save</button>
      </span>
      <span class="inline-flex items-center gap-3.5 text-muted">
        <span class="inline-flex cursor-pointer items-center hover:text-ink" title="Text style">A</span>
        <span class="inline-flex cursor-pointer items-center hover:text-ink" title="Comments">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
          </svg>
        </span>
        <span class="inline-flex cursor-pointer items-center hover:text-ink" title="More">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
            <circle cx="5" cy="12" r="1.8" />
            <circle cx="12" cy="12" r="1.8" />
            <circle cx="19" cy="12" r="1.8" />
          </svg>
        </span>
      </span>
    </div>
  </aside>
</template>
