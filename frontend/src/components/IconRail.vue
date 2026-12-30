<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { logout } from '../api/auth'

const props = defineProps({
  activeTab: { type: String, default: 'tasks' },
  isSearchOpen: { type: Boolean, default: false },
})

const emit = defineEmits(['open-tasks', 'open-calendar', 'open-search'])

const router = useRouter()
const route = useRoute()

const user = computed(() => {
  try {
    return JSON.parse(localStorage.getItem('user') || 'null')
  } catch {
    return null
  }
})

const isAboutActive = computed(() => route.path === '/about')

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
  <aside class="icon-rail">
    <div class="rail-top">
      <div class="rail-avatar" :title="user?.username || 'Profile'">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="8" r="4" />
          <path d="M5 20c0-3.8 3.1-6.5 7-6.5s7 2.7 7 6.5" />
        </svg>
      </div>

      <button
        type="button"
        class="rail-icon rail-btn"
        :class="{ active: !isAboutActive && activeTab === 'tasks' && !isSearchOpen }"
        title="Tasks"
        aria-label="Tasks"
        @click="emit('open-tasks')"
      >
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="18" height="18" rx="4" />
          <path d="M8 12.5l3 3 5.5-6" />
        </svg>
      </button>

      <button
        type="button"
        class="rail-icon rail-btn"
        :class="{ active: !isAboutActive && activeTab === 'calendar' && !isSearchOpen }"
        title="Calendar"
        aria-label="Calendar"
        @click="emit('open-calendar')"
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
        class="rail-icon rail-btn"
        :class="{ active: isSearchOpen }"
        title="Search"
        aria-label="Search"
        @click="emit('open-search')"
      >
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="7" />
          <line x1="20" y1="20" x2="16.2" y2="16.2" />
        </svg>
      </button>

      <router-link
        to="/about"
        class="rail-icon rail-link"
        :class="{ active: isAboutActive }"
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
</template>

<style scoped>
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
</style>
