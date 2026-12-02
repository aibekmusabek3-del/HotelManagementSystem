import axios from 'axios';
const base=import.meta.env.VITE_API_URL || '';
const config={withCredentials:true,withXSRFToken:true,headers:{Accept:'application/json'}};
export const api=axios.create({...config,baseURL:`${base}/api/v1`});
export const csrfClient=axios.create({...config,baseURL:base});
