// Remembers the latest order so a buyer who closed the tab can get back to it.
const KEY = 'last-order'

export function rememberOrder(code) {
  try { localStorage.setItem(KEY, code) } catch { /* storage blocked: the feature is optional */ }
}
export function lastOrder() {
  try { return localStorage.getItem(KEY) } catch { return null }
}
export function forgetOrder() {
  try { localStorage.removeItem(KEY) } catch { /* see above */ }
}
