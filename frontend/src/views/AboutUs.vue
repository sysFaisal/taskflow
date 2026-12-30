<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import IconRail from '../components/IconRail.vue';
import faisalPhoto from './faisal.jpeg';
import lukmanPhoto from './lukman.jpeg';
import rizalPhoto from './rizal.jpeg';
import fahmiPhoto from './fahmi.jpeg';

const router = useRouter();
const goToDashboard = (tab = 'tasks') => {
  if (tab === 'calendar') {
    sessionStorage.setItem('dashboardTab', 'calendar');
  } else {
    sessionStorage.removeItem('dashboardTab');
  }
  router.push('/');
};

const teamMembers = ref([
  {
    name: 'Fahmi Sugiharto',
    nim: '2550081091',
    role: 'Frontend Developer',
    photo: fahmiPhoto,
    socials: {
      github: 'https://github.com/',
      linkedin: 'https://linkedin.com/',
      instagram: 'https://instagram.com/',
      portfolio: 'https://portfolio-example.com',
    },
  },
  {
    name: 'Faisal Fajari',
    nim: '2550081098',
    role: 'Tech Lead & Backend',
    photo: faisalPhoto,
    socials: {
      github: 'https://github.com/',
      linkedin: 'https://linkedin.com/',
      instagram: 'https://instagram.com/',
      portfolio: 'https://portfolio-example.com',
    },
  },
  {
    name: 'Rizal Fathan M.R',
    nim: '2550081103',
    role: 'Backend Developer',
    photo: rizalPhoto,
    socials: {
      github: 'https://github.com/',
      linkedin: 'https://linkedin.com/',
      instagram: 'https://instagram.com/',
      portfolio: 'https://portfolio-example.com',
    },
  },
  {
    name: 'Lukman Nur Hakim',
    nim: '2550081113',
    role: 'Frontend Developer',
    photo: lukmanPhoto,
    socials: {
      github: 'https://github.com/',
      linkedin: 'https://linkedin.com/',
      instagram: 'https://instagram.com/',
      portfolio: 'https://portfolio-example.com',
    },
  },
]);
</script>

<template>
  <div class="about-shell">
    <IconRail
      active-tab="tasks"
      @open-tasks="goToDashboard('tasks')"
      @open-calendar="goToDashboard('calendar')"
      @open-search="goToDashboard('tasks')"
    />
    <main class="about-page">
      <div class="about-container">
      <header class="about-header">
        <p class="about-subtitle">About Us</p>
        <h1 class="about-title">Meet Our Core Team</h1>
      </header>

      <section class="team-grid">
        <article
          v-for="member in teamMembers"
          :key="member.nim"
          class="member-card"
        >
          <div class="avatar-box">
            <img
              v-if="member.photo"
              :src="member.photo"
              :alt="member.name"
              class="avatar-img"
            />
            <svg
              v-else
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="currentColor"
              class="avatar-icon"
            >
              <path
                fill-rule="evenodd"
                d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z"
                clip-rule="evenodd"
              />
            </svg>
          </div>

          <h2 class="member-name">{{ member.name }}</h2>
          <p class="member-nim">NIM: {{ member.nim }}</p>

          <div class="social-row">
            <a
              :href="member.socials.github"
              target="_blank"
              rel="noopener noreferrer"
              title="GitHub"
              class="social-btn"
            >
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path
                  fill-rule="evenodd"
                  clip-rule="evenodd"
                  d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"
                />
              </svg>
            </a>

            <a
              :href="member.socials.linkedin"
              target="_blank"
              rel="noopener noreferrer"
              title="LinkedIn"
              class="social-btn"
            >
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path
                  d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"
                />
              </svg>
            </a>

            <a
              :href="member.socials.instagram"
              target="_blank"
              rel="noopener noreferrer"
              title="Instagram"
              class="social-btn"
            >
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path
                  d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2m-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6m9.65 1.5a1.25 1.25 0 0 1 1.25 1.25A1.25 1.25 0 0 1 17.25 8 1.25 1.25 0 0 1 16 6.75a1.25 1.25 0 0 1 1.25-1.25M12 7a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3z"
                />
              </svg>
            </a>

            <a
              :href="member.socials.portfolio"
              target="_blank"
              rel="noopener noreferrer"
              title="Portfolio"
              class="social-btn"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418"
                />
              </svg>
            </a>
          </div>

          <div class="role-badge">
            {{ member.role }}
          </div>
        </article>
      </section>
      </div>
    </main>
  </div>
</template>

<style scoped>
.about-shell {
  display: flex;
  width: 100%;
  min-height: 100vh;
  background: #ffffff;
  overflow: hidden;
}

.about-shell :deep(.icon-rail) {
  height: 100vh;
  position: sticky;
  top: 0;
}

.about-page {
  flex: 1;
  min-width: 0;
  min-height: 100vh;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 48px 24px;
  box-sizing: border-box;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  overflow-y: auto;
}

@media (max-width: 768px) {
  .about-shell :deep(.icon-rail) {
    width: 54px;
  }

  .about-page {
    padding: 32px 16px;
  }
}

.about-container {
  width: 100%;
  max-width: 1160px;
  margin: 0 auto;
}

.about-header {
  text-align: center;
  margin-bottom: 44px;
}

.about-subtitle {
  margin: 0 0 6px;
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.about-title {
  margin: 0;
  font-size: 36px;
  font-weight: 700;
  color: #111827;
  letter-spacing: -0.02em;
}

.team-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 24px;
}

.member-card {
  background: #ffffff;
  border: 1px solid #f1f5f9;
  border-radius: 18px;
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
  padding: 20px;
  display: flex;
  flex-direction: column;
  align-items: center;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.member-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 16px 36px rgba(15, 23, 42, 0.09);
}

.avatar-box {
  width: 100%;
  aspect-ratio: 4 / 4.5;
  border-radius: 14px;
  background: #eaf2ff;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  margin-bottom: 20px;
}

.avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-icon {
  width: 84px;
  height: 84px;
  color: #0066ff;
}

.member-name {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
  color: #111827;
  text-align: center;
}

.member-nim {
  margin: 6px 0 16px;
  font-size: 12px;
  font-weight: 500;
  color: #9ca3af;
}

.social-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  margin-bottom: 16px;
}

.social-btn {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #f3f4f6;
  border: 1px solid #e5e7eb;
  color: #6b7280;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}

.social-btn svg {
  width: 16px;
  height: 16px;
}

.social-btn:hover {
  background: #0066ff;
  border-color: #0066ff;
  color: #ffffff;
}

.role-badge {
  width: 100%;
  padding: 10px 12px;
  border-radius: 10px;
  background: #f3f4f6;
  border: 1px solid #e5e7eb;
  color: #6b7280;
  font-size: 12px;
  font-weight: 600;
  text-align: center;
  box-sizing: border-box;
}

@media (max-width: 1024px) {
  .team-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .team-grid {
    grid-template-columns: 1fr;
  }

  .about-title {
    font-size: 28px;
  }
}
</style>