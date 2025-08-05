import { createRouter, createWebHistory } from 'vue-router';

import HotelSearch   from '../components/user/HotelSearch.vue';
import HotelResults  from '../components/user/HotelResults.vue';
import HotelDetails  from '../components/user/HotelDetails.vue';
import BookingForm   from '../components/user/BookingForm.vue';       // for logged‑in users
import BookingFormGuest   from '../components/user/BookingFormGuest.vue'; 
// import GuestBooking  from '../components/user/GuestBooking.vue';     // for guests
import BookingSuccess from '../components/user/BookingSuccess.vue';

import Login from '../components/auth/Login.vue';
import Register from '../components/auth/Register.vue';
import PrivilegedRegister from '../components/auth/PrivilegedRegister.vue';
import Dashboard from '../components/Dashboard.vue';
import PropertyForm from '../components/PropertyForm.vue';
import PropertyList from '../components/PropertyList.vue';
import PropertyDetails from '../components/PropertyDetails.vue';
import RoomDetails from '../components/RoomDetails.vue';
import RoomImages from '../components/RoomImages.vue';
import UserList from '../components/UserList.vue';
import ThirdPartyBookingList from '../components/ThirdPartyBookingList.vue';

const routes = [

  /* ---------- PUBLIC BOOKING FLOW ---------- */
  { path: '/',              name: 'HotelSearch',   component: HotelSearch },
  { path: '/hotels/results',name: 'HotelResults',  component: HotelResults },
  { path: '/hotels/:id',    name: 'HotelDetails',  component: HotelDetails },
  { path: '/hotels/:id/book',   name: 'BookingForm',   component: BookingForm },   // logged‑in flow
  { path: '/hotels/related-hotel-book-now',   name: 'BookingFormGuest',   component: BookingFormGuest },   // logged‑in flow
  // { path: '/guest-booking/:id', name: 'GuestBooking', component: GuestBooking }, // guest flow
  { path: '/booking-success',   name: 'BookingSuccess', component: BookingSuccess },

  /* ---------- AUTH / ADMIN ROUTES ---------- */

  { path: '/login', name: 'Login', component: Login },
  { path: '/register', name: 'Register', component: Register },
  { path: '/admin-register/:slug', name: 'PrivilegedRegister', component: PrivilegedRegister },
  {
    path: '/dashboard',
    name: 'Dashboard',
    component: Dashboard,
    meta: { requiresAuth: true , roleRestricted: [1, 2, 4]}
  },
  {
    path: '/third-party-booking',
    name: 'ThirdPartyBookingList',
    component: ThirdPartyBookingList,
    meta: { requiresAuth: true , roleRestricted: [1, 4]}
  },
  {
    path: '/users',
    name: 'UserList',
    component: UserList,
    meta: { requiresAuth: true, roleRestricted: [1, 4] } // 👈 restrict to admin & superadmin
  },
  {
    path: '/properties/create',
    component: PropertyForm,
    meta: { requiresAuth: true , roleRestricted: [1, 2, 4] }
  },
  {
    path: '/room/create',
    component: RoomDetails,
    meta: { requiresAuth: true , roleRestricted: [1, 2, 4]}
  },
  {
    path: '/room/images/create',
    component: RoomImages,
    meta: { requiresAuth: true , roleRestricted: [1, 2, 4]}
  },
  {
    path: '/properties',
    name: 'PropertyList',
    component: PropertyList,
    meta: { requiresAuth: true , roleRestricted: [1, 2, 4]}
  },
  {
    path: '/properties/:id',
    name: 'PropertyDetails',
    component: PropertyDetails,
    meta: { requiresAuth: true , roleRestricted: [1, 2, 4]}
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach((to, from, next) => {
  const token = localStorage.getItem('token');
  const role = +localStorage.getItem('userRole'); // Make sure this is set during login

  if (to.meta.requiresAuth && !token) {
    // Auth required but no token
    return next({ path: '/login' });
  }

  if ((to.path === '/login' || to.path === '/register') && token) {
    // Logged in users can't visit login/register
    return next({ path: '/dashboard' });
  }

  // 👇 Role-based restriction
  if (to.meta.roleRestricted && !to.meta.roleRestricted.includes(role)) {
    alert('Access denied: Unauthorized');
    return next({ path: '/' });
  }

  next();
});

export default router;