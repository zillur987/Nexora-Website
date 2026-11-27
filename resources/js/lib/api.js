import axios from 'axios';
const api=axios.create({baseURL:import.meta.env.VITE_API_BASE_URL||'/api/v1',withCredentials:true,withXSRFToken:true,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},timeout:20000});
export async function initializeCsrf(){await axios.get('/sanctum/csrf-cookie',{withCredentials:true,withXSRFToken:true});}
export default api;
