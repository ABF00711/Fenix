import axios from 'axios'

// Automatically send cookies (session + XSRF-TOKEN)
axios.defaults.withCredentials = true

// Use Laravel's CSRF cookie name
axios.defaults.xsrfCookieName = 'XSRF-TOKEN'
axios.defaults.xsrfHeaderName = 'X-XSRF-TOKEN'

// Optional: JSON headers default
axios.defaults.headers.common['Accept'] = 'application/json'

//GLOBAL response interceptor (ADD THIS)
axios.interceptors.response.use(
  response => response,
  error => {
    const status = error.response?.status

    if (status === 401 || status === 419) {
      // Session expired or CSRF mismatch
      window.location.href = '/login'
    }

    return Promise.reject(error)
  }
)

export default axios
