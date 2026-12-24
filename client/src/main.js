import { createApp } from 'vue'
import { createRouter, createWebHistory } from 'vue-router'
import App from './App.vue'
import { loadSession } from './session'
import EventDetail from './views/EventDetail.vue'
import EventList from './views/EventList.vue'
import AuthView from './views/AuthView.vue'
import MyOrders from './views/MyOrders.vue'
import OrderView from './views/OrderView.vue'
import './style.css'

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior: (to, from, saved) => saved ?? { top: 0 },
  routes: [
    { path: '/', component: EventList },
    { path: '/events/:slug', component: EventDetail, props: true },
    { path: '/orders/:code', component: OrderView, props: true },
    { path: '/login', component: AuthView, props: { mode: 'login' } },
    { path: '/register', component: AuthView, props: { mode: 'register' } },
    { path: '/my-orders', component: MyOrders },
    { path: '/:rest(.*)*', redirect: '/' },
  ],
})

loadSession()
createApp(App).use(router).mount('#app')
