const messages = {
  401: 'Bạn cần đăng nhập để xem trang này.',
  404: 'Không tìm thấy nội dung này.',
  419: 'Phiên làm việc đã hết hạn, tải lại trang rồi thử lại.',
  409: 'Đơn hàng không còn chờ thanh toán.',
  429: 'Bạn thao tác hơi nhanh, chờ một phút rồi thử lại.',
}

// Laravel puts the forgery token in a readable cookie and expects it back in a header.
const xsrfToken = () => decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '')

async function request(path, options = {}) {
  let response
  try {
    response = await fetch(`/api${path}`, {
      ...options,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
    })
  } catch {
    throw new Error('Không kết nối được máy chủ. Kiểm tra mạng rồi thử lại.')
  }
  const body = await response.json().catch(() => ({}))
  if (!response.ok) {
    const firstError = Object.values(body.errors ?? {})[0]?.[0]
    const error = new Error(firstError ?? messages[response.status] ?? 'Hệ thống đang bận, vui lòng thử lại sau ít phút.')
    error.status = response.status
    throw error
  }
  return body
}

export const getEvents = () => request('/events').then((r) => r.data)
export const getEvent = (slug) => request(`/events/${encodeURIComponent(slug)}`).then((r) => r.data)
export const getOrder = (code) => request(`/orders/${encodeURIComponent(code)}`).then((r) => r.data)
export const createOrder = (payload) =>
  request('/orders', { method: 'POST', body: JSON.stringify(payload) }).then((r) => r.data)
export const payOrder = (code, method) =>
  request(`/orders/${encodeURIComponent(code)}/pay`, { method: 'POST', body: JSON.stringify({ method }) }).then((r) => r.payment_url)

const post = (path, body) => request(path, { method: 'POST', body: JSON.stringify(body ?? {}) }).then((r) => r.data)
export const getMe = () => request('/auth/me').then((r) => r.data)
export const register = (data) => post('/auth/register', data)
export const logIn = (data) => post('/auth/login', data)
export const logOut = () => post('/auth/logout')
export const getMyOrders = () => request('/my/orders').then((r) => r.data)

export const money = (value) => `${new Intl.NumberFormat('vi-VN').format(value)}đ`

const format = (options) => {
  const formatter = new Intl.DateTimeFormat('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh', ...options })
  return (iso) => formatter.format(new Date(iso))
}
export const dateTime = format({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' })
export const day = format({ day: '2-digit' })
export const month = format({ month: 'long' })
export const time = format({ hour: '2-digit', minute: '2-digit' })
