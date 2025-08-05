import { createApp } from 'vue';
import router from './router/index';
import App from './components/app.vue';  // import root component

import axios from 'axios';
axios.defaults.baseURL = 'http://localhost:8000/api';

const app = createApp(App); // <-- pass the root component here

app.use(router);

app.mount('#app');
