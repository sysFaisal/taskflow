<script setup>
import { ref } from 'vue'
import { formatDueDate, isOverdue, todayKey } from '../../utils/taskDate'

const props = defineProps({
  // Task bentuk normalisasi: { id, title, dueDate, status, ... }
  task: { type: Object, required: true },
  selected: { type: Boolean, default: false },
  // View tempat task tampil: 'all' | 'completed' | 'trash'.
  view: { type: String, default: 'all' },
})

const emit = defineEmits(['open', 'toggle', 'status', 'delete'])

// Menu opsi di baris: masukan ke trash / completed / delete.
const showMenu = ref(false)

const setStatus = (status) => {
  showMenu.value = false
  emit('status', props.task, status)
}

const removeTask = () => {
  showMenu.value = false
  emit('delete', props.task.id)
}

const isTrashView = () => props.view === 'trash'
const completed = () => props.task.status === 'completed'

// Di view Trash, centang menandakan "sudah di-trash" (selalu tercentang),
// klik = pulihkan kembali ke daftar.
const marked = () => isTrashView() || completed()

const toggleTitle = () => {
  if (isTrashView()) return 'Pulihkan ke daftar'
  return completed() ? 'Tandai belum selesai' : 'Tandai selesai'
}
const toggleAria = () => {
  if (isTrashView()) return 'Restore to list'
  return completed() ? 'Mark as not completed' : 'Mark as completed'
}
const overdue = () => isOverdue(props.task.dueDate)
const todayDue = () => String(props.task.dueDate).slice(0, 10) === todayKey
</script>

<template>
  <div
    class="flex min-h-[42px] cursor-pointer items-center gap-2.5 border-b border-row-line bg-white px-2.5 pb-2.5 pt-[9px] transition-colors duration-150"
    :class="selected ? 'bg-fill' : 'hover:bg-row-hover'"
    role="button"
    tabindex="0"
    :aria-pressed="selected"
    @click="emit('open', task)"
    @keydown.enter.prevent="emit('open', task)"
    @keydown.space.prevent="emit('open', task)"
  >
    <button
      type="button"
      class="inline-flex h-[17px] w-[17px] shrink-0 cursor-pointer items-center justify-center rounded border-[1.5px] border-cell-outside bg-white p-0 text-white transition-colors duration-150 hover:border-brand"
      :class="{ 'border-brand bg-brand': marked() }"
      :title="toggleTitle()"
      :aria-label="toggleAria()"
      @click.stop="emit('toggle', task)"
    >
      <svg v-if="marked()" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4 12.5l5 5L20 6.5" />
      </svg>
    </button>
    <span
      class="min-w-0 flex-1 overflow-hidden truncate text-sm font-normal text-ink-2"
      :class="{ 'text-subtle line-through': marked() }"
    >{{ task.title }}</span>
    <span
      v-if="task.dueDate"
      class="shrink-0 whitespace-nowrap text-xs font-medium text-muted"
      :class="{ 'text-rose': overdue() || todayDue() }"
    >{{ formatDueDate(task.dueDate) }}</span>

    <!-- Menu opsi baris: trash / completed / delete -->
    <div class="relative shrink-0">
      <button
        type="button"
        class="inline-flex h-6 w-6 cursor-pointer items-center justify-center rounded-[6px] border-0 bg-transparent p-0 text-muted hover:bg-row-hover hover:text-ink"
        :class="{ 'bg-row-hover text-ink': showMenu }"
        title="Opsi task"
        aria-label="Opsi task"
        @click.stop="showMenu = !showMenu"
      >
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="8" y1="6" x2="21" y2="6" />
          <line x1="8" y1="12" x2="21" y2="12" />
          <line x1="8" y1="18" x2="21" y2="18" />
          <line x1="3" y1="6" x2="3.01" y2="6" />
          <line x1="3" y1="12" x2="3.01" y2="12" />
          <line x1="3" y1="18" x2="3.01" y2="18" />
        </svg>
      </button>

      <template v-if="showMenu">
        <div class="fixed inset-0 z-10" @click.stop="showMenu = false"></div>
        <div
          class="absolute right-0 top-7 z-20 flex w-48 flex-col rounded-[10px] border border-line bg-white p-1 shadow-[0_10px_24px_rgba(16,24,40,0.12)]"
          role="menu"
        >
          <button
            type="button"
            class="flex cursor-pointer items-center gap-2.5 rounded-[7px] border-0 bg-transparent px-2.5 py-2 text-left text-[13px] font-medium text-body hover:bg-line-soft hover:text-ink"
            role="menuitem"
            @click.stop="setStatus('trash')"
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
            @click.stop="setStatus('completed')"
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
            @click.stop="removeTask()"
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
  </div>
</template>
