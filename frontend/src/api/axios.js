import axios from 'axios';

const api = axios.create({
  baseURL: 'http://localhost:8000/api', // À adapter selon l'URL de ton backend
  withCredentials: true, // Utile si tu utilises des cookies pour l'auth
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
});

export default api; 