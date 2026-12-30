import api from './api'

// Response backend: { code, message, data: { user, token } }
export async function login(email, password) {
  const { data } = await api.post('/login', { email, password })
  return data.data
}

export async function register(username, email, password) {
  const { data } = await api.post('/register', { username, email, password })
  return data.data
}

export async function logout() {
  await api.post('/logout')
}
