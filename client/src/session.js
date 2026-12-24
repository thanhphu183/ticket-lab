import { reactive } from 'vue'
import { getMe, logIn, logOut, register } from './api'

// ready: false until the server has answered, so the header does not flash the wrong state.
export const session = reactive({ user: null, ready: false })

let loading
export function loadSession() {
  loading ??= getMe()
    .then((user) => (session.user = user))
    .catch(() => {}) // guests can still browse and buy
    .finally(() => (session.ready = true))
  return loading
}
export const signIn = async (data) => { session.user = await logIn(data) }
export const signUp = async (data) => { session.user = await register(data) }
export const signOut = async () => { session.user = await logOut() }
