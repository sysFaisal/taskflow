import axios from 'axios'

// Transport: base URL + token. Endpoint ditulis di api/*.js.
const api = axios.create({ baseURL: '/api/v1' })

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// Pesan error siap tampil: 422 → detail validasi, 5xx/jaringan → pesan umum.
export function pesanError(err) {
  const res = err.response
  if (!res) return 'Tidak bisa menghubungi server. Cek koneksi Anda.'
  if (res.status >= 500) return 'Server sedang bermasalah. Coba lagi nanti.'
  if (res.status === 401) return res.data?.message ?? 'Sesi habis, silakan login lagi.'

  const detail = res.data?.data ?? res.data?.errors
  if (detail && typeof detail === 'object' && !Array.isArray(detail)) {
    const first = Object.values(detail).flat()[0]
    if (first) return first
  }

  return res.data?.message ?? `Gagal (${res.status}).`
}

export default api
