<script setup>
import { formatDueDate, isOverdue, todayKey } from '../../utils/taskDate'

const props = defineProps({
  // Task bentuk normalisasi: { id, title, dueDate, status, ... }
  task: { type: Object, required: true },
  selected: { type: Boolean, default: false },
})

const emit = defineEmits(['open', 'toggle'])

const completed = () => props.task.status === 'completed'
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
      :class="{ 'border-brand bg-brand': completed() }"
      :title="completed() ? 'Tandai belum selesai' : 'Tandai selesai'"
      :aria-label="completed() ? 'Mark as not completed' : 'Mark as completed'"
      @click.stop="emit('toggle', task)"
    >
      <svg v-if="completed()" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4 12.5l5 5L20 6.5" />
      </svg>
    </button>
    <span
      class="min-w-0 flex-1 overflow-hidden truncate text-sm font-normal text-ink-2"
      :class="{ 'text-subtle line-through': completed() }"
    >{{ task.title }}</span>
    <span
      v-if="task.dueDate"
      class="shrink-0 whitespace-nowrap text-xs font-medium text-muted"
      :class="{ 'text-rose': overdue() || todayDue() }"
    >{{ formatDueDate(task.dueDate) }}</span>
  </div>
</template>
