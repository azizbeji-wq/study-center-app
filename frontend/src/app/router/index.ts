// src/app/router/index.ts
import { createRouter, createWebHistory } from 'vue-router';
import LoginPage from '../components/LoginPage.vue';
import DashboardOverview from '../components/DashboardOverview.vue';
const routes = [
  { path: '/', redirect: '/dashboard' },
  { path: '/login', name: 'Login', component: LoginPage },
  { path: '/dashboard', name: 'Dashboard', component: DashboardOverview, meta: { requiresAuth: true } },
  { path: '/students', name: 'Students', component: () => import('../components/StudentsManagement.vue'), meta: { requiresAuth: true } },
  { path: '/teachers', name: 'Teachers', component: () => import('../components/TeachersManagement.vue'), meta: { requiresAuth: true } },
  { path: '/payments', name: 'Payments', component: () => import('../components/PaymentsManagement.vue'), meta: { requiresAuth: true } },
  { path: '/attendance', name: 'Attendance', component: () => import('../components/AttendanceManagement.vue'), meta: { requiresAuth: true } },
  { path: '/teacher', name: 'Teacher', component: () => import('../components/TeacherDashboard.vue'), meta: { requiresAuth: true } },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

export default router;
