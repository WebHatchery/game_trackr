import axios from "axios";
import { readFrontpageToken } from "@webhatchery/auth-react";

let tokenResolver: (() => string | null) | null = null;

export function registerAuthTokenResolver(resolver: (() => string | null) | null): void {
  tokenResolver = resolver;
}

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || "http://localhost:8000/api/v1",
  headers: {
    "Content-Type": "application/json",
  },
});

api.interceptors.request.use((config) => {
  const token = tokenResolver?.() ?? readFrontpageToken();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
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
