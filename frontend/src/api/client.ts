import axios from "axios";

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || "http://localhost:8000/api/v1",
  headers: {
    "Content-Type": "application/json",
  },
});

api.interceptors.request.use((config) => {
  const authStorage = localStorage.getItem("auth-storage");
  if (!authStorage) {
    return config;
  }

  try {
    const { state } = JSON.parse(authStorage) as {
      state?: { token?: string | null };
    };

    if (state?.token) {
      config.headers.Authorization = `Bearer ${state.token}`;
    }
  } catch (error) {
    console.error("Failed to parse auth-storage", error);
  }

  return config;
});

// A 401 must NEVER log the user out, clear the session, or redirect to login.
// The shared WebHatchery login owns identity — a single 401 can be an expired
// token, a server-side header issue (see standards-backend.md → Reading the
// Authorization Header), or a route the user simply lacks access to. Auto-logout
// on 401 has repeatedly caused "visiting the page logs me out" bugs. Propagate
// the error to the caller and let it show an error state.
api.interceptors.response.use(
  (response) => response,
  (error) => Promise.reject(error),
);

export default api;
