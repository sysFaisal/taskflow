<script setup>
import { computed } from 'vue'
import AddTaskBar from './AddTaskBar.vue'
import TaskRow from './TaskRow.vue'

const props = defineProps({
  // Judul view, tampil di header ("All Tasks", "Today", dst).
  title: { type: String, default: 'All Tasks' },
  // Daftar task bentuk normalisasi (hasil utils/task.js normalizeTask).
  tasks: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  // Daftar kategori: [{ id, name }]
  categories: { type: Array, default: () => [] },
  // Id task yang sedang terbuka di panel detail.
  selectedTaskId: { type: [String, Number], default: null },
  // Sembunyikan bar add task (mis. untuk view Completed/Trash).
  showAddTask: { type: Boolean, default: true },
  // Kategori default saat menambah task (untuk view kategori).
  defaultCategoryId: { type: [String, Number], default: null },
  // View aktif: 'all' | 'completed' | 'trash' (diteruskan ke TaskRow).
  view: { type: String, default: 'all' },
})

const emit = defineEmits(['open', 'toggle', 'created', 'menu', 'status', 'delete'])

// Teruskan event opsi baris (task, status) / (id) ke parent.
const onRowStatus = (task, status) => emit('status', task, status)
const onRowDelete = (id) => emit('delete', id)

// Teks empty state mengikuti view aktif.
const emptyTitle = computed(() => {
  if (props.view === 'completed') return 'No completed tasks'
  if (props.view === 'trash') return 'Trash is empty'
  return 'No tasks yet'
})
const emptyHint = computed(() => {
  if (props.view === 'completed') return 'Tugas yang kamu tandai selesai akan tampil di sini.'
  if (props.view === 'trash') return 'Tugas yang kamu hapus akan tampil di sini.'
  return 'Belum ada tugas. Tambah task pertamamu.'
})
</script>

<template>
  <div class="flex min-h-0 flex-1 flex-col">
    <header class="mb-[18px] flex shrink-0 items-center justify-between">
      <div class="flex items-center gap-2.5">
        <button
          type="button"
          class="-ml-[5px] flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border-0 bg-transparent text-muted hover:bg-line-soft hover:text-ink"
          title="Menu"
          aria-label="Menu"
          @click="emit('menu')"
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
            <line x1="3" y1="6" x2="21" y2="6" />
            <line x1="3" y1="12" x2="21" y2="12" />
            <line x1="3" y1="18" x2="21" y2="18" />
          </svg>
        </button>
        <h1 class="m-0 text-[19px] font-bold text-ink">{{ title }}</h1>
      </div>
    </header>

    <AddTaskBar
      v-if="showAddTask"
      :categories="categories"
      :default-category-id="defaultCategoryId"
      @created="emit('created', $event)"
    />

    <div v-if="loading" class="flex flex-1 flex-col items-center justify-center text-center">
      <p class="m-0 text-xs text-subtle">Memuat tugas…</p>
    </div>

    <div v-else-if="tasks.length" class="mt-5 w-full">
      <TaskRow
        v-for="task in tasks"
        :key="task.id"
        :task="task"
        :selected="String(task.id) === String(selectedTaskId)"
        :view="view"
        @open="emit('open', $event)"
        @toggle="emit('toggle', $event)"
        @status="onRowStatus"
        @delete="onRowDelete"
      />
    </div>

    <div v-else class="flex flex-1 flex-col items-center justify-center text-center">
      <div class="relative mb-[18px] h-[104px] w-[104px] rounded-[22px] bg-blue-faint">
        <div class="absolute left-5 top-5 h-7 w-7 rounded-full bg-blue-soft"></div>
        <div class="absolute bottom-[22px] right-5 flex h-11 w-11 items-center justify-center rounded-xl bg-brand">
          <svg v-if="view !== 'trash'" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M5 12.5l4.5 4.5L19 7.5" />
          </svg>
          <svg v-else width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 6h18" />
            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
          </svg>
        </div>
      </div>
      <h2 class="mb-1.5 text-[15px] font-bold text-ink">{{ emptyTitle }}</h2>
      <p class="m-0 text-xs text-subtle">{{ emptyHint }}</p>
    </div>
  </div>
</template>
